<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

// Update otomatis: begitu versi baru masuk (.deploy_version berubah), buang cache lama sekali
// supaya kode baru langsung terbaca. Migrasi + cache baru dijalankan App\Http\Middleware\FinishDeploy.
if (($v = @file_get_contents(__DIR__.'/../.deploy_version')) && is_dir($fw = __DIR__.'/../storage/framework')
    && $v !== @file_get_contents($fw.'/deploy_cleared')) {
    foreach (glob(__DIR__.'/cache/*.php') ?: [] as $f) {
        @unlink($f);
    }
    @file_put_contents($fw.'/deploy_cleared', $v);
}

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(\App\Http\Middleware\FinishDeploy::class);
        $middleware->append(\App\Http\Middleware\AiWeeklyReport::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

// Di shared hosting (cPanel), folder publik bukan mauku/public. Installer menulis lokasinya ke file .public_path.
if (is_file($publicPathFile = __DIR__.'/../.public_path') && is_dir($publicPath = trim(file_get_contents($publicPathFile)))) {
    $app->usePublicPath($publicPath);
} elseif (! is_dir(__DIR__.'/../public') && is_dir(__DIR__.'/../../public_html')) {
    $app->usePublicPath(realpath(__DIR__.'/../../public_html'));
}

return $app;
