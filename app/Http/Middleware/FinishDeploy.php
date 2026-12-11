<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Update otomatis dari GitHub (lewat FTP): setelah file baru masuk, request pertama
 * menjalankan migrasi database + menyegarkan cache, sekali saja, setelah halaman terkirim.
 */
class FinishDeploy
{
    public function handle(Request $request, Closure $next)
    {
        return $next($request);
    }

    public function terminate(Request $request, $response): void
    {
        $version = @file_get_contents(base_path('.deploy_version'));
        $doneFile = storage_path('framework/deploy_done');
        if (! $version || $version === @file_get_contents($doneFile) || ! is_file(storage_path('installed'))) {
            return;
        }
        $lock = @fopen(storage_path('framework/deploy.lock'), 'c');
        if (! $lock || ! flock($lock, LOCK_EX | LOCK_NB)) {
            return;
        }
        try {
            @set_time_limit(300);
            foreach ([['migrate', ['--force' => true]], ['optimize:clear', []], ['optimize', []]] as [$cmd, $args]) {
                if (Artisan::call($cmd, $args) !== 0) {
                    throw new \RuntimeException("$cmd gagal: ".Artisan::output());
                }
            }
            if (array_key_exists('icons:cache', Artisan::all())) {
                Artisan::call('icons:cache');
            }
            file_put_contents($doneFile, $version);
        } catch (Throwable $e) {
            Log::error('Update otomatis gagal: '.$e->getMessage());
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }
}
