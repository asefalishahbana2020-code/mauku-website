<?php

namespace App\Http\Middleware;

use App\Services\AiAnalyst;
use Closure;
use Illuminate\Http\Request;
use Throwable;

/** Pengganti cron di shared hosting: laporan AI mingguan dibuat setelah halaman terkirim (Senin ≥ 07.00 WIB). */
class AiWeeklyReport
{
    public function handle(Request $request, Closure $next)
    {
        return $next($request);
    }

    public function terminate(Request $request, $response): void
    {
        if (! $request->isMethod('GET') || ! is_file(storage_path('installed'))) {
            return;
        }
        try {
            AiAnalyst::maybeRunWeekly();
        } catch (Throwable) {
            // jangan ganggu pengunjung
        }
        try {
            \App\Services\RankTracker::maybeRunWeekly();
        } catch (Throwable) {
            // jangan ganggu pengunjung
        }
    }
}
