<?php

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

$base = is_file(__DIR__.'/../mauku/artisan') ? __DIR__.'/../mauku' : __DIR__.'/../../mauku';

// Update otomatis dari GitHub: paket ZIP dikirim lewat FTP ke mauku/.deploy/,
// lalu dibongkar di sini oleh pengunjung pertama (sekali saja, dikunci supaya tidak dobel).
if (is_dir($base.'/.deploy') && glob($base.'/.deploy/*.zip')) {
    (function () use ($base) {
        $lock = class_exists('ZipArchive') ? @fopen($base.'/.deploy/lock', 'c') : false;
        if (! $lock || ! flock($lock, LOCK_EX | LOCK_NB)) {
            return;
        }
        ignore_user_abort(true);
        @set_time_limit(600);
        foreach (['app.zip' => $base, 'public.zip' => __DIR__] as $name => $to) {
            if (is_file($zip = $base.'/.deploy/'.$name)) {
                $z = new ZipArchive;
                if ($z->open($zip) === true) {
                    $ok = $z->extractTo($to);
                    $z->close();
                    if ($ok) {
                        @unlink($zip);
                    }
                }
            }
        }
        flock($lock, LOCK_UN);
        fclose($lock);
    })();
}

if (file_exists($maintenance = $base.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

require $base.'/vendor/autoload.php';

$app = require_once $base.'/bootstrap/app.php';
$app->usePublicPath(__DIR__);
$app->handleRequest(Request::capture());
