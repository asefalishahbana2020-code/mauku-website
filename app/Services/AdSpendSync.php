<?php

namespace App\Services;

use App\Models\AdSpend;
use App\Models\Setting;
use App\Models\Visit;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Data biaya iklan (baca saja) untuk laporan & AI.
 * - Meta: ditarik lewat Marketing API (Insights) memakai token baca-saja.
 * - Google: dikirim oleh Google Ads Script ke link rahasia setiap hari (tanpa developer token).
 * Hanya angka per kampanye; tidak ada data pelanggan yang keluar dari sistem.
 */
class AdSpendSync
{
    public const GRAPH = 'https://graph.facebook.com/v23.0';

    /** Jenis aksi Meta yang dihitung sebagai "chat dimulai" (iklan Click-to-WhatsApp/Messenger). */
    private const CHAT_ACTIONS = ['onsite_conversion.messaging_conversation_started_7d'];

    // ---------- Meta ----------

    public static function metaAccount(): ?string
    {
        $id = preg_replace('/\D/', '', (string) Setting::get('meta_ad_account'));

        return $id !== '' ? $id : null;
    }

    public static function metaEnabled(): bool
    {
        return self::metaAccount() !== null && filled(Setting::get('meta_ads_token'));
    }

    /** Cek token & akun iklan. Mengembalikan nama akun dan mata uang. */
    public static function metaTest(): array
    {
        $res = self::metaGet(self::GRAPH.'/act_'.self::metaAccount(), ['fields' => 'name,currency,account_status']);

        return ['name' => (string) ($res['name'] ?? ''), 'currency' => (string) ($res['currency'] ?? '')];
    }

    /** Tarik biaya per kampanye per hari. Tarikan pertama 90 hari, selanjutnya 7 hari terakhir (angka Meta masih bisa berubah). */
    public static function metaSync(?int $days = null): int
    {
        if (! self::metaEnabled()) {
            return 0;
        }
        $days ??= AdSpend::query()->where('platform', 'meta')->exists() ? 7 : 90;
        $url = self::GRAPH.'/act_'.self::metaAccount().'/insights';
        $params = [
            'level' => 'campaign', 'time_increment' => 1, 'limit' => 500,
            'fields' => 'campaign_id,campaign_name,spend,impressions,clicks,actions',
            'time_range' => json_encode(['since' => now()->subDays($days - 1)->toDateString(), 'until' => now()->toDateString()]),
        ];
        $rows = [];
        for ($page = 0; $url && $page < 30; $page++) {
            $res = self::metaGet($url, $params);
            foreach ($res['data'] ?? [] as $r) {
                $chats = collect($r['actions'] ?? [])->whereIn('action_type', self::CHAT_ACTIONS)->sum(fn ($a) => (int) ($a['value'] ?? 0));
                $rows[] = [
                    'date' => $r['date_start'] ?? null, 'campaign_id' => (string) ($r['campaign_id'] ?? ''),
                    'campaign' => $r['campaign_name'] ?? null, 'spend' => (float) ($r['spend'] ?? 0),
                    'impressions' => (int) ($r['impressions'] ?? 0), 'clicks' => (int) ($r['clicks'] ?? 0),
                    'chats' => $chats, 'conversions' => $chats,
                ];
            }
            $url = $res['paging']['next'] ?? null;
            $params = []; // link "next" sudah berisi semua parameter
        }
        $n = self::store('meta', $rows);
        Setting::putMany(['meta_ads_last_sync' => now()->toIso8601String(), 'meta_ads_error' => null]);

        return $n;
    }

    private static function metaGet(string $url, array $params): array
    {
        if (! str_contains($url, 'access_token=')) {
            $params['access_token'] = (string) Setting::get('meta_ads_token');
        }
        $res = Http::timeout(20)->acceptJson()->get($url, $params);
        $j = $res->json() ?? [];
        if ($res->failed() || isset($j['error'])) {
            throw new RuntimeException(self::metaError($j['error'] ?? [], $res->status()));
        }

        return $j;
    }

    private static function metaError(array $e, int $status): string
    {
        $code = (int) ($e['code'] ?? 0);

        return match (true) {
            $code === 190 => 'Token Meta tidak berlaku atau kedaluwarsa. Buat token baru.',
            in_array($code, [10, 200, 294], true) => 'Token belum punya izin ads_read untuk akun iklan ini.',
            $code === 100 => 'ID akun iklan salah atau tidak bisa diakses token ini.',
            in_array($code, [4, 17, 613, 80004], true) => 'Batas permintaan Meta tercapai. Dicoba lagi nanti otomatis.',
            default => 'Meta menolak permintaan ('.$status.($code ? '/'.$code : '').'): '.Str::limit((string) ($e['message'] ?? 'tanpa pesan'), 140),
        };
    }

    // ---------- Google (Script) ----------

    public static function pushToken(): string
    {
        $t = (string) Setting::get('ads_push_token');
        if (strlen($t) < 32) {
            $t = Str::random(40);
            Setting::putMany(['ads_push_token' => $t]);
        }

        return $t;
    }

    public static function googleUrl(): string
    {
        return route('ads.google', ['token' => self::pushToken()]);
    }

    /** Skrip yang ditempel sekali di Google Ads › Alat › Skrip, dijadwalkan Harian. */
    public static function googleScript(): string
    {
        $url = self::googleUrl();

        return <<<JS
// Mauku: kirim biaya iklan per kampanye ke admin setiap hari.
// Hanya angka (biaya, tayangan, klik, konversi). Tidak ada data pelanggan.
var MAUKU_URL = '{$url}';

function main() {
  var rows = [];
  var it = AdsApp.search(
    'SELECT segments.date, campaign.id, campaign.name, metrics.cost_micros, metrics.impressions, metrics.clicks, metrics.conversions ' +
    'FROM campaign WHERE segments.date DURING LAST_30_DAYS AND metrics.impressions > 0');
  while (it.hasNext()) {
    var r = it.next();
    rows.push({
      date: r.segments.date, id: String(r.campaign.id), name: r.campaign.name,
      cost: Number(r.metrics.costMicros || 0) / 1000000, impressions: Number(r.metrics.impressions || 0),
      clicks: Number(r.metrics.clicks || 0), conversions: Number(r.metrics.conversions || 0)
    });
  }
  var res = UrlFetchApp.fetch(MAUKU_URL, {
    method: 'post', contentType: 'application/json', muteHttpExceptions: true,
    payload: JSON.stringify({ currency: AdsApp.currentAccount().getCurrencyCode(), rows: rows })
  });
  Logger.log('Mauku: ' + res.getResponseCode() + ' ' + res.getContentText());
}
JS;
    }

    /** Terima kiriman dari Google Ads Script. */
    public static function ingestGoogle(array $payload): int
    {
        $rows = [];
        foreach (array_slice((array) ($payload['rows'] ?? []), 0, 5000) as $r) {
            if (! is_array($r) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($r['date'] ?? '')) || ! preg_match('/^\d{1,20}$/', (string) ($r['id'] ?? ''))) {
                continue;
            }
            $rows[] = [
                'date' => $r['date'], 'campaign_id' => (string) $r['id'], 'campaign' => Str::limit(strip_tags((string) ($r['name'] ?? '')), 190, ''),
                'spend' => max(0, (float) ($r['cost'] ?? 0)), 'impressions' => max(0, (int) ($r['impressions'] ?? 0)),
                'clicks' => max(0, (int) ($r['clicks'] ?? 0)), 'chats' => 0, 'conversions' => max(0, (float) ($r['conversions'] ?? 0)),
            ];
        }
        $n = self::store('google', $rows);
        Setting::putMany([
            'gads_script_last' => now()->toIso8601String(), 'gads_script_rows' => $n,
            'gads_script_currency' => Str::limit(preg_replace('/[^A-Z]/', '', strtoupper((string) ($payload['currency'] ?? ''))), 3, ''),
        ]);

        return $n;
    }

    // ---------- Bersama ----------

    private static function store(string $platform, array $rows): int
    {
        $now = now();
        $rows = collect($rows)->filter(fn ($r) => $r['date'] && $r['campaign_id'] !== '')
            ->map(fn ($r) => $r + ['platform' => $platform, 'created_at' => $now, 'updated_at' => $now])
            ->unique(fn ($r) => $r['date'].'|'.$r['campaign_id'])->values()->all();
        foreach (array_chunk($rows, 300) as $chunk) {
            AdSpend::query()->upsert($chunk, ['date', 'platform', 'campaign_id'], ['campaign', 'spend', 'impressions', 'clicks', 'chats', 'conversions', 'updated_at']);
        }

        return count($rows);
    }

    /** Dipanggil setelah halaman terkirim (pengganti cron): tarik data Meta maks. tiap 6 jam. */
    public static function maybeSync(): void
    {
        if (! self::metaEnabled()) {
            return;
        }
        $last = Setting::get('meta_ads_last_try');
        if ($last && Carbon::parse($last)->gt(now()->subHours(6))) {
            return;
        }
        $lock = Cache::lock('ads-spend-sync', 120);
        if (! $lock->get()) {
            return;
        }
        try {
            Setting::putMany(['meta_ads_last_try' => now()->toIso8601String()]);
            self::metaSync();
        } catch (\Throwable $e) {
            Setting::putMany(['meta_ads_error' => Str::limit($e->getMessage(), 250)]);
            if (Setting::get('agents_ads_err_day') !== today()->toDateString()) {
                Setting::putMany(['agents_ads_err_day' => today()->toDateString()]);
                AgentTeam::post('iklan', '**Data iklan Meta gagal ditarik:** '.Str::limit($e->getMessage(), 150).'. Cek token di Pengaturan iklan.', 'alert');
            }
        } finally {
            $lock->release();
        }
    }

    /**
     * Biaya iklan digabung dengan hasil di sistem (chat WA, Qualified, booking, omzet).
     * Kampanye dicocokkan lewat utm_campaign = nama kampanye (lihat Panduan iklan).
     */
    public static function summary(Carbon $from, Carbon $to): array
    {
        $from = $from->copy()->startOfDay();
        $to = $to->copy()->endOfDay();
        $spend = AdSpend::query()->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->selectRaw('platform, campaign_id, MAX(campaign) AS campaign, SUM(spend) AS spend, SUM(impressions) AS impressions, SUM(clicks) AS clicks, SUM(chats) AS chats, SUM(conversions) AS conversions')
            ->groupBy('platform', 'campaign_id')->get();
        if ($spend->isEmpty()) {
            return ['platforms' => [], 'campaigns' => []];
        }

        $agg = 'COUNT(*) AS visits, SUM(CASE WHEN wa_click = 1 THEN 1 ELSE 0 END) AS wa,
            SUM(CASE WHEN qualified_at IS NOT NULL THEN 1 ELSE 0 END) AS qualified,
            SUM(CASE WHEN booked_at IS NOT NULL THEN 1 ELSE 0 END) AS bookings, SUM(COALESCE(booked_value, 0)) AS value';
        $visits = Visit::query()->whereBetween('created_at', [$from, $to])->whereIn('channel', array_values(AdSpend::CHANNELS));
        $byChannel = (clone $visits)->selectRaw('channel, '.$agg)->groupBy('channel')->get()->keyBy('channel');
        $byCampaign = (clone $visits)->whereNotNull('utm_campaign')->selectRaw('channel, LOWER(TRIM(utm_campaign)) AS k, '.$agg)
            ->groupBy('channel', DB::raw('LOWER(TRIM(utm_campaign))'))->get()->keyBy(fn ($r) => $r->channel.'|'.$r->k);

        $row = function (string $label, string $platform, $s, $v): array {
            $spend = round((float) $s['spend']);
            $chats = (int) ($v->wa ?? 0) + (int) $s['chats'];
            $bk = (int) ($v->bookings ?? 0);
            $val = (float) ($v->value ?? 0);

            return [
                'nama' => $label, 'platform' => AdSpend::PLATFORMS[$platform] ?? $platform,
                'biaya_rp' => $spend, 'tayangan' => (int) $s['impressions'], 'klik' => (int) $s['clicks'],
                'kunjungan_web' => (int) ($v->visits ?? 0), 'chat_wa_web' => (int) ($v->wa ?? 0), 'chat_dari_iklan_wa' => (int) $s['chats'],
                'chat_qualified' => (int) ($v->qualified ?? 0), 'booking' => $bk, 'omzet_rp' => round($val),
                'biaya_per_chat_rp' => $chats ? round($spend / $chats) : null,
                'biaya_per_booking_rp' => $bk ? round($spend / $bk) : null,
                'roas' => $spend > 0 ? round($val / $spend, 2) : null,
            ];
        };

        $platforms = $spend->groupBy('platform')->map(function ($g, $p) use ($row, $byChannel) {
            $s = ['spend' => $g->sum('spend'), 'impressions' => $g->sum('impressions'), 'clicks' => $g->sum('clicks'), 'chats' => $g->sum('chats')];

            return $row(AdSpend::PLATFORMS[$p] ?? $p, $p, $s, $byChannel[AdSpend::CHANNELS[$p] ?? ''] ?? null);
        })->values()->all();

        $campaigns = $spend->sortByDesc('spend')->map(function ($r) use ($row, $byCampaign) {
            $v = $byCampaign[(AdSpend::CHANNELS[$r->platform] ?? '').'|'.mb_strtolower(trim((string) $r->campaign))] ?? null;

            return $row((string) ($r->campaign ?: $r->campaign_id), $r->platform, $r->toArray(), $v) + ['cocok_utm' => $v !== null];
        })->values()->all();

        return ['platforms' => $platforms, 'campaigns' => $campaigns];
    }
}
