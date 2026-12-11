<?php
/**
 * Pasang update Mauku tanpa SSH: jalankan migrasi database + segarkan cache.
 * Buka: https://domainanda/update.php?key=KUNCI — file ini menghapus dirinya sendiri setelah berhasil.
 * Data, foto, dan pengaturan tidak disentuh.
 */
const UPDATE_KEY = '__INSTALL_KEY__';
define('APP_DIR', is_file(__DIR__.'/../mauku/artisan') ? __DIR__.'/../mauku' : __DIR__.'/../../mauku');

@set_time_limit(300);
if (! hash_equals(UPDATE_KEY, (string) ($_GET['key'] ?? ''))) {
    http_response_code(404);
    exit('Not found');
}
if (! is_file(APP_DIR.'/storage/installed')) {
    exit('Mauku belum terpasang. Jalankan install.php dulu.');
}

$log = [];
$err = null;
try {
    require APP_DIR.'/vendor/autoload.php';
    // Hapus cache lama dulu supaya kode baru langsung terbaca
    foreach (glob(APP_DIR.'/bootstrap/cache/*.php') as $f) {
        if (! in_array(basename($f), ['packages.php', 'services.php'], true)) {
            @unlink($f);
        }
    }
    $app = require APP_DIR.'/bootstrap/app.php';
    $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
    foreach ([['migrate', ['--force' => true]], ['optimize:clear', []], ['optimize', []]] as [$cmd, $args]) {
        if ($kernel->call($cmd, $args) !== 0) {
            throw new RuntimeException("Perintah $cmd gagal: ".$kernel->output());
        }
        $log[] = "Selesai: $cmd";
    }
    @unlink(__FILE__);
} catch (Throwable $e) {
    $err = $e->getMessage();
}
$h = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES);
?><!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Update Mauku</title>
<style>body{margin:0;background:#F6F1E7;color:#262B1C;font:16px/1.6 system-ui,sans-serif}main{max-width:520px;margin:40px auto;padding:32px;background:#fff;border-radius:20px}.e{background:#FDECEA;color:#B71C1C;padding:12px 16px;border-radius:10px}.ok{background:#E8F5E9;padding:16px;border-radius:10px}</style></head>
<body><main><h1>Update Mauku</h1>
<?php if ($err): ?><div class="e"><?= $h($err) ?></div>
<?php else: ?><div class="ok"><strong>Update berhasil dipasang.</strong><ul><?php foreach ($log as $l) echo '<li>'.$h($l).'</li>'; ?></ul><p><a href="/">Buka website</a> · <a href="/admin">Masuk ke admin</a></p></div><?php endif; ?>
</main></body></html>
