<?php

namespace App\Http\Middleware;

use App\Services\AdSpendSync;
use App\Services\AgentTeam;
use App\Services\AiAnalyst;
use App\Services\Apify;
use App\Services\ArticleAutopilot;
use App\Services\Backup;
use App\Services\CsWa\CsAi;
use App\Services\Erp\Receipt;
use App\Services\Erp\Survey;
use App\Services\GbpAutopilot;
use App\Services\GscApi;
use App\Services\TrustBuild;
use Closure;
use Illuminate\Http\Request;
use Throwable;

/** Pengganti cron di shared hosting: laporan AI mingguan (Senin ≥ 07.00 WIB) & backup otomatis, dijalankan setelah halaman terkirim. */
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
            Survey::tick();
        } catch (Throwable) {
        }
        try {
            Receipt::tick();
        } catch (Throwable) {
        }
        try {
            CsAi::prune();
        } catch (Throwable) {
        }
        try {
            GscApi::maybeSync();
        } catch (Throwable) {
        }
        try {
            AdSpendSync::maybeSync();
        } catch (Throwable) {
        }
        try {
            Apify::maybeSync();
        } catch (Throwable) {
        }
        try {
            TrustBuild::maybeRun();
        } catch (Throwable) {
        }
        try {
            GbpAutopilot::maybeRun();
        } catch (Throwable) {
        }
        try {
            ArticleAutopilot::maybeRun();
        } catch (Throwable) {
        }
        try {
            AgentTeam::maybeRun();
        } catch (Throwable) {
        }
        try {
            Backup::maybeRun();
        } catch (Throwable) {
            // dicatat di Backup::maybeRun; jangan ganggu pengunjung
        }
    }
}
