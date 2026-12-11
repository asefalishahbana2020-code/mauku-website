<?php
/**
 * Instalasi Mauku tanpa SSH (cPanel / File Manager).
 * Buka: https://domainanda/install.php?key=KUNCI  — file ini menghapus dirinya sendiri setelah berhasil.
 */
const INSTALL_KEY = '__INSTALL_KEY__';
define('APP_DIR', is_file(__DIR__.'/../mauku/artisan') ? __DIR__.'/../mauku' : __DIR__.'/../../mauku');

error_reporting(E_ALL);
ini_set('display_errors', '1');
@set_time_limit(300);

if (! hash_equals(INSTALL_KEY, (string) ($_GET['key'] ?? ''))) {
    http_response_code(404);
    exit('Not found');
}
if (file_exists(APP_DIR.'/storage/installed')) {
    exit('Mauku sudah terpasang. Hapus file install.php ini dari public_html.');
}

$h = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES);
$checks = [
    'PHP 8.3 atau lebih baru (sekarang '.PHP_VERSION.')' => version_compare(PHP_VERSION, '8.3.0', '>='),
    'Folder aplikasi "mauku" ditemukan' => is_file(APP_DIR.'/artisan'),
    'Folder "mauku" tidak berada di dalam folder publik' => ! str_starts_with(realpath(APP_DIR) ?: '', realpath(__DIR__).DIRECTORY_SEPARATOR),
    'Folder mauku/storage bisa ditulis' => is_writable(APP_DIR.'/storage'),
    'Folder mauku/bootstrap/cache bisa ditulis' => is_writable(APP_DIR.'/bootstrap/cache'),
];
foreach (['pdo_mysql', 'mbstring', 'openssl', 'intl', 'fileinfo', 'gd', 'zip', 'ctype', 'curl', 'dom', 'xml'] as $ext) {
    $checks["Ekstensi PHP: $ext"] = extension_loaded($ext);
}
$ok = ! in_array(false, $checks, true);

$log = [];
$err = null;
$done = false;

if ($ok && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $in = array_map('trim', $_POST);
    try {
        if (! filter_var($in['email'] ?? '', FILTER_VALIDATE_EMAIL) || strlen($in['password'] ?? '') < 8) {
            throw new RuntimeException('Email admin tidak valid atau password kurang dari 8 karakter.');
        }
        $url = rtrim($in['url'] ?? '', '/');
        if (! preg_match('#^https?://#', $url)) {
            throw new RuntimeException('Alamat website harus diawali https://');
        }

        // 1. Uji koneksi database
        new PDO("mysql:host={$in['db_host']};dbname={$in['db_name']};charset=utf8mb4", $in['db_user'], $in['db_pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $log[] = 'Koneksi database berhasil.';

        // 2. Tulis file .env
        $q = fn ($v) => '"'.addcslashes($v, '"\\$').'"';
        $env = file_get_contents(APP_DIR.'/.env.example');
        $set = [
            'APP_ENV' => 'production', 'APP_DEBUG' => 'false', 'APP_URL' => $url,
            'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)), 'LOG_LEVEL' => 'error',
            'DB_CONNECTION' => 'mysql', 'DB_HOST' => $in['db_host'], 'DB_PORT' => '3306',
            'DB_DATABASE' => $q($in['db_name']), 'DB_USERNAME' => $q($in['db_user']), 'DB_PASSWORD' => $q($in['db_pass']),
        ];
        foreach ($set as $k => $v) {
            $env = preg_match("/^#?\s*$k=.*$/m", $env)
                ? preg_replace("/^#?\s*$k=.*$/m", "$k=".str_replace(['\\', '$'], ['\\\\', '\\$'], $v), $env, 1)
                : $env."\n$k=$v";
        }
        // Folder foto: symlink bila diizinkan server, kalau tidak simpan langsung di folder publik
        $link = __DIR__.'/storage';
        $useSymlink = function_exists('symlink') && ! is_dir($link) && @symlink(realpath(APP_DIR.'/storage/app/public'), $link);
        if (! $useSymlink && ! is_link($link)) {
            if (! is_dir($link) && ! @mkdir($link, 0755, true)) {
                throw new RuntimeException('Folder foto tidak bisa dibuat di '.$link);
            }
            $env .= "\nPUBLIC_STORAGE_IN_PUBLIC=true\n";
            // Paket lama: pastikan config/filesystems.php sudah mendukung opsi ini
            $fs = APP_DIR.'/config/filesystems.php';
            $cfg = file_get_contents($fs);
            if (! str_contains($cfg, 'PUBLIC_STORAGE_IN_PUBLIC')) {
                $cfg = str_replace("'root' => storage_path('app/public'),", "'root' => env('PUBLIC_STORAGE_IN_PUBLIC', false) ? public_path('storage') : storage_path('app/public'),", $cfg);
                file_put_contents($fs, $cfg);
            }
        }
        file_put_contents(APP_DIR.'/.public_path', __DIR__);
        file_put_contents(APP_DIR.'/.env', $env);
        $log[] = 'File konfigurasi (.env) dibuat.';
        $log[] = 'Folder foto siap'.($useSymlink ? ' (symlink).' : ' (langsung di folder website).');

        // 3. Jalankan Laravel: migrasi, data awal, akun admin, cache
        // Buang cache konfigurasi dari percobaan sebelumnya
        foreach (glob(APP_DIR.'/bootstrap/cache/*.php') as $f) {
            if (! in_array(basename($f), ['packages.php', 'services.php'], true)) {
                @unlink($f);
            }
        }
        require APP_DIR.'/vendor/autoload.php';
        $app = require APP_DIR.'/bootstrap/app.php';
        $app->usePublicPath(__DIR__);
        $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
        foreach ([
            ['migrate', ['--force' => true, '--seed' => true]],
            ['mauku:admin', ['email' => $in['email'], '--password' => $in['password'], '--name' => 'Admin Mauku']],
            ['optimize', []],
        ] as [$cmd, $args]) {
            if ($kernel->call($cmd, $args) !== 0) {
                throw new RuntimeException("Perintah $cmd gagal: ".$kernel->output());
            }
            $log[] = "Selesai: $cmd";
        }

        file_put_contents(APP_DIR.'/storage/installed', date('c'));
        @unlink(__FILE__);
        $done = true;
    } catch (Throwable $e) {
        $err = $e->getMessage();
    }
}
?><!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title>Instalasi Mauku</title>
<style>
body{margin:0;background:#F6F1E7;color:#262B1C;font:16px/1.6 system-ui,sans-serif}
main{max-width:560px;margin:40px auto;padding:32px;background:#fff;border-radius:20px;box-shadow:0 10px 30px rgba(0,0,0,.06)}
h1{margin:0 0 4px;font-size:26px}p.s{margin:0 0 24px;color:#5B6660}
ul.c{list-style:none;padding:0;margin:0 0 24px;font-size:14px}ul.c li{padding:4px 0}
.y{color:#2E7D32}.n{color:#C62828;font-weight:600}
label{display:block;margin:14px 0 4px;font-weight:600;font-size:14px}
input{width:100%;box-sizing:border-box;padding:12px 14px;border:1px solid #D6D3CC;border-radius:10px;font:inherit}
small{color:#5B6660}
button{margin-top:24px;width:100%;padding:14px;border:0;border-radius:999px;background:#535E33;color:#fff;font:600 16px system-ui;cursor:pointer}
.e{background:#FDECEA;color:#B71C1C;padding:12px 16px;border-radius:10px;margin-bottom:16px}
.ok{background:#E8F5E9;padding:16px;border-radius:10px}
fieldset{border:0;padding:0;margin:20px 0 0}legend{font-weight:700;font-size:18px}
</style></head><body><main>
<h1>Instalasi Mauku</h1>
<p class="s">Isi formulir sekali saja. Setelah selesai, halaman ini otomatis terhapus.</p>
<?php if ($done): ?>
  <div class="ok"><strong>Berhasil terpasang!</strong><ul><?php foreach ($log as $l) echo '<li>'.$h($l).'</li>'; ?></ul>
  <p><a href="/">Buka website</a> · <a href="/admin">Masuk ke admin</a></p></div>
<?php else: ?>
  <ul class="c"><?php foreach ($checks as $label => $pass) echo '<li class="'.($pass ? 'y' : 'n').'">'.($pass ? '✓ ' : '✗ ').$h($label).'</li>'; ?></ul>
  <?php if (! $ok): ?><div class="e">Ada syarat yang belum terpenuhi (tanda ✗). Perbaiki dulu di cPanel (Select PHP Version), lalu muat ulang halaman ini.</div><?php else: ?>
  <?php if ($err): ?><div class="e"><?= $h($err) ?></div><?php endif; ?>
  <form method="post">
    <fieldset><legend>Website</legend>
      <label>Alamat website</label><input name="url" value="<?= $h($_POST['url'] ?? 'https://'.($_SERVER['HTTP_HOST'] ?? '')) ?>" required>
    </fieldset>
    <fieldset><legend>Database MySQL</legend><small>Buat di cPanel → MySQL® Databases. Nama database &amp; user biasanya diawali nama akun cPanel.</small>
      <label>Host</label><input name="db_host" value="<?= $h($_POST['db_host'] ?? 'localhost') ?>" required>
      <label>Nama database</label><input name="db_name" value="<?= $h($_POST['db_name'] ?? '') ?>" required>
      <label>User database</label><input name="db_user" value="<?= $h($_POST['db_user'] ?? '') ?>" required>
      <label>Password database</label><input name="db_pass" type="password" required>
    </fieldset>
    <fieldset><legend>Akun admin</legend>
      <label>Email admin</label><input name="email" type="email" value="<?= $h($_POST['email'] ?? '') ?>" required>
      <label>Password admin (min. 8 karakter)</label><input name="password" type="password" minlength="8" required>
    </fieldset>
    <button>Pasang sekarang</button>
  </form>
  <?php endif; ?>
<?php endif; ?>
</main></body></html>
