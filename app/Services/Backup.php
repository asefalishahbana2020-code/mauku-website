<?php

namespace App\Services;

use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * Backup database (cara CRM Fastpro): salinan harian di server + salinan luar server ke Cloudflare R2.
 * Hosting tidak punya cron → dijalankan setelah halaman terkirim (middleware RunBackground).
 * Foto tidak ikut (besar & sudah ada di folder hosting); yang dicadangkan semua data di database.
 */
class Backup
{
    /** Tabel sementara yang tidak perlu dicadangkan. */
    private const SKIP = ['sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs'];

    public const KEEP_DAYS = 14;

    public const EVERY = [30 => 'Tiap 30 menit', 60 => 'Tiap 1 jam', 180 => 'Tiap 3 jam', 360 => 'Tiap 6 jam', 1440 => 'Sekali sehari'];

    private const R2_PREFIX = 'mauku/';

    public static function dir(): string
    {
        return storage_path('app/private/backup');
    }

    public static function validName(string $name): bool
    {
        return (bool) preg_match('/^mauku-\d{8}-\d{6}-[a-z0-9-]+\.sql\.gz$/', $name);
    }

    /** Buat file backup baru (.sql.gz). */
    public static function make(string $reason = 'manual'): array
    {
        @set_time_limit(300);
        if (! is_dir($dir = self::dir())) {
            mkdir($dir, 0775, true);
        }
        $name = 'mauku-'.now('Asia/Jakarta')->format('Ymd-His').'-'.$reason.'.sql.gz';
        $file = $dir.'/'.$name;
        $gz = gzopen($file.'.part', 'wb6');
        if (! $gz) {
            throw new RuntimeException('Folder backup tidak bisa ditulis.');
        }
        try {
            self::dump($gz);
        } catch (Throwable $e) {
            gzclose($gz);
            @unlink($file.'.part');
            throw $e;
        }
        gzclose($gz);
        rename($file.'.part', $file);
        self::cleanup();

        return ['name' => $name, 'size' => filesize($file)];
    }

    /** Tulis struktur + isi semua tabel sebagai perintah SQL (bisa diimpor lewat phpMyAdmin). */
    private static function dump($gz): void
    {
        $db = DB::connection();
        $pdo = $db->getPdo();
        $mysql = $db->getDriverName() === 'mysql';
        gzwrite($gz, '-- Backup Mauku Salon & Spa '.now('Asia/Jakarta')->format('Y-m-d H:i:s')." WIB\n");
        gzwrite($gz, $mysql ? "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n" : "PRAGMA foreign_keys=OFF;\n\n");

        $tables = $mysql
            ? array_map(fn ($r) => array_values((array) $r)[0], $db->select('SHOW TABLES'))
            : array_map(fn ($r) => $r->name, $db->select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name"));

        foreach ($tables as $t) {
            if (in_array($t, self::SKIP, true)) {
                continue;
            }
            $q = $mysql ? '`'.$t.'`' : '"'.$t.'"';
            $create = $mysql
                ? array_values((array) $db->selectOne("SHOW CREATE TABLE $q"))[1]
                : $db->selectOne('SELECT sql FROM sqlite_master WHERE name = ?', [$t])->sql;
            gzwrite($gz, "DROP TABLE IF EXISTS $q;\n$create;\n");

            $stmt = $pdo->query("SELECT * FROM $q");
            $stmt->setFetchMode(\PDO::FETCH_NUM);
            $batch = [];
            foreach ($stmt as $row) {
                $batch[] = '('.implode(',', array_map(fn ($v) => $v === null ? 'NULL' : (is_int($v) || is_float($v) ? $v : $pdo->quote((string) $v)), $row)).')';
                if (count($batch) >= 200) {
                    gzwrite($gz, "INSERT INTO $q VALUES ".implode(",\n", $batch).";\n");
                    $batch = [];
                }
            }
            if ($batch) {
                gzwrite($gz, "INSERT INTO $q VALUES ".implode(",\n", $batch).";\n");
            }
            gzwrite($gz, "\n");
        }
        gzwrite($gz, $mysql ? "SET FOREIGN_KEY_CHECKS=1;\n" : "PRAGMA foreign_keys=ON;\n");
    }

    public static function list(): array
    {
        $out = [];
        foreach (glob(self::dir().'/mauku-*.sql.gz') ?: [] as $f) {
            if (self::validName($n = basename($f))) {
                $out[] = ['name' => $n, 'size' => filesize($f), 'at' => filemtime($f)];
            }
        }
        usort($out, fn ($a, $b) => strcmp($b['name'], $a['name']));

        return $out;
    }

    public static function path(string $name): ?string
    {
        return self::validName($name) && is_file($f = self::dir().'/'.$name) ? $f : null;
    }

    /** Hapus file lebih lama dari 14 hari, tapi selalu sisakan 7 terbaru. */
    public static function cleanup(): void
    {
        $limit = now()->subDays(self::KEEP_DAYS)->getTimestamp();
        foreach (array_slice(self::list(), 7) as $b) {
            if ($b['at'] < $limit) {
                @unlink(self::dir().'/'.$b['name']);
            }
        }
    }

    // ---------- otomatis ----------

    /** Dipanggil setelah halaman terkirim: backup harian di server + salinan ke R2 sesuai jadwal. */
    public static function maybeRun(): void
    {
        $today = now('Asia/Jakarta')->toDateString();
        $daily = Setting::get('backup_last_daily') !== $today;
        $r2 = self::r2Ready() && now()->getTimestamp() - (int) (Setting::get('backup_r2_last')['at'] ?? 0) >= 60 * max(30, (int) Setting::get('backup_r2_every', 60));
        if (! $daily && ! $r2) {
            return;
        }
        if (! Cache::add('backup_running', 1, 600)) {
            return;
        }
        try {
            $b = self::make($daily ? 'harian' : 'otomatis');
            if ($daily) {
                Setting::putMany(['backup_last_daily' => $today]);
            }
            if ($r2) {
                self::uploadR2($b['name']);
            }
            if (! $daily) {
                // salinan antar-jadwal hanya untuk R2, tidak perlu menumpuk di server
                @unlink(self::dir().'/'.$b['name']);
            }
        } catch (Throwable $e) {
            report($e);
        } finally {
            Cache::forget('backup_running');
        }
    }

    // ---------- Cloudflare R2 (API S3, tanda tangan AWS V4) ----------

    public static function r2Conf(): array
    {
        $acc = trim((string) Setting::get('backup_r2_account'));
        if (preg_match('/([a-f0-9]{32})/i', $acc, $m)) {
            $acc = strtolower($m[1]);
        }

        return [
            'account' => $acc,
            'bucket' => trim((string) Setting::get('backup_r2_bucket')),
            'id' => trim((string) Setting::get('backup_r2_key_id')),
            'secret' => trim((string) Setting::get('backup_r2_secret')),
        ];
    }

    public static function r2Ready(): bool
    {
        return ! in_array('', self::r2Conf(), true);
    }

    /** Unggah file backup ke R2, catat hasilnya, lalu rapikan file lama di R2. */
    public static function uploadR2(string $name): void
    {
        try {
            $file = self::path($name) ?? throw new RuntimeException('File backup tidak ditemukan.');
            self::r2('PUT', self::R2_PREFIX.$name, body: file_get_contents($file));
            Setting::putMany(['backup_r2_last' => ['at' => now()->getTimestamp(), 'ok' => true, 'name' => $name]]);
        } catch (Throwable $e) {
            Setting::putMany(['backup_r2_last' => ['at' => now()->getTimestamp(), 'ok' => false, 'error' => $e->getMessage()]]);
            throw $e;
        }
        try {
            self::pruneR2();
        } catch (Throwable $e) {
            report($e);
        }
    }

    /** Di R2: 2 hari terakhir semua file disimpan; s/d 30 hari 1 file per hari (yang terakhir); lebih lama dihapus. */
    public static function pruneR2(): void
    {
        $items = self::r2List();
        $now = now('Asia/Jakarta');
        $keepPerDay = [];
        usort($items, fn ($a, $b) => strcmp($b['key'], $a['key']));
        foreach ($items as $it) {
            if (! preg_match('/mauku-(\d{8})-/', $it['key'], $m)) {
                continue;
            }
            $day = Carbon::createFromFormat('Ymd', $m[1], 'Asia/Jakarta')->startOfDay();
            $age = $day->diffInDays($now->copy()->startOfDay());
            if ($age < 2) {
                continue;
            }
            if ($age <= 30 && ! isset($keepPerDay[$m[1]])) {
                $keepPerDay[$m[1]] = true;

                continue;
            }
            self::r2('DELETE', $it['key']);
        }
    }

    public static function r2List(): array
    {
        $x = self::r2('GET', '', ['list-type' => '2', 'prefix' => self::R2_PREFIX]);
        preg_match_all('/<Contents>(.*?)<\/Contents>/s', $x, $mm);
        $out = [];
        foreach ($mm[1] as $c) {
            preg_match('/<Key>([^<]+)/', $c, $k);
            preg_match('/<Size>(\d+)/', $c, $s);
            if ($k) {
                $out[] = ['key' => $k[1], 'size' => (int) ($s[1] ?? 0)];
            }
        }

        return $out;
    }

    /** Cek kunci R2: tulis & hapus file kecil. */
    public static function testR2(): void
    {
        $key = self::R2_PREFIX.'cek-koneksi.txt';
        self::r2('PUT', $key, body: 'ok');
        self::r2('DELETE', $key);
    }

    private static function r2(string $method, string $key, array $query = [], string $body = ''): string
    {
        $c = self::r2Conf();
        if (in_array('', $c, true)) {
            throw new RuntimeException('Kunci R2 belum lengkap.');
        }
        $enc = fn ($s) => str_replace('%7E', '~', rawurlencode($s));
        $host = $c['account'].'.r2.cloudflarestorage.com';
        $uri = '/'.$enc($c['bucket']).($key !== '' ? '/'.implode('/', array_map($enc, explode('/', $key))) : '');
        ksort($query);
        $qs = implode('&', array_map(fn ($k, $v) => $enc($k).'='.$enc($v), array_keys($query), $query));
        $now = gmdate('Ymd\THis\Z');
        $day = substr($now, 0, 8);
        $hash = hash('sha256', $body);
        $canon = implode("\n", [$method, $uri, $qs, "host:$host\nx-amz-content-sha256:$hash\nx-amz-date:$now\n", 'host;x-amz-content-sha256;x-amz-date', $hash]);
        $scope = "$day/auto/s3/aws4_request";
        $toSign = implode("\n", ['AWS4-HMAC-SHA256', $now, $scope, hash('sha256', $canon)]);
        $k = hash_hmac('sha256', 'aws4_request', hash_hmac('sha256', 's3', hash_hmac('sha256', 'auto', hash_hmac('sha256', $day, 'AWS4'.$c['secret'], true), true), true), true);
        $sig = hash_hmac('sha256', $toSign, $k);

        try {
            $res = Http::timeout(300)->withHeaders([
                'x-amz-content-sha256' => $hash,
                'x-amz-date' => $now,
                'Authorization' => "AWS4-HMAC-SHA256 Credential={$c['id']}/$scope, SignedHeaders=host;x-amz-content-sha256;x-amz-date, Signature=$sig",
            ])->withBody($body, 'application/octet-stream')->send($method, "https://$host$uri".($qs ? "?$qs" : ''));
        } catch (ConnectionException) {
            throw new RuntimeException('R2: tidak bisa terhubung — cek Account ID.');
        }

        if ($res->failed()) {
            preg_match('/<Code>([^<]+)/', $res->body(), $m);
            $code = $m[1] ?? 'HTTP '.$res->status();
            $arti = ['AccessDenied' => 'kunci tidak punya izin tulis ke bucket ini', 'NoSuchBucket' => 'nama bucket tidak ditemukan',
                'InvalidAccessKeyId' => 'Access Key ID salah', 'SignatureDoesNotMatch' => 'Secret Access Key salah'][$code] ?? null;
            throw new RuntimeException('R2: '.$code.($arti ? ' — '.$arti : ''));
        }

        return $res->body();
    }
}
