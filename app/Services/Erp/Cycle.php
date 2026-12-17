<?php

namespace App\Services\Erp;

use App\Models\Booking;
use App\Models\BookingTrip;
use App\Models\Customer;
use App\Models\CustomerFollowup;
use App\Models\Setting;
use App\Models\Survey as SurveyModel;
use App\Models\Transaction;
use App\Models\Treatment;
use App\Models\Visit;
use App\Models\WaConversation;
use App\Support\Erp;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Papan "Siklus pelanggan" (kanban repeat booking): chat → booking → datang → lunas → disurvei
 * → waktunya kembali → dihubungi → booking ulang. Kartu berpindah sendiri dari data booking, nota, survei & follow-up.
 */
class Cycle
{
    public const DEFAULT_DAYS = 30;

    public const EARLY = 3; // kartu "Waktunya kembali" muncul 3 hari sebelum jatuh tempo

    public const LOCATIONS = ['all' => 'Semua', 'store' => 'Outlet', 'home' => 'Home Care'];

    /** Siklus kembali per layanan (hari). */
    public static function days(): array
    {
        return Treatment::pluck('return_days', 'id')->map(fn ($d) => (int) $d ?: self::DEFAULT_DAYS)->all();
    }

    /** Kunjungan lunas (layanan) per pelanggan: tanggal, layanan utama, terapis, total, lokasi. */
    private static function visits(?string $since = null): Collection
    {
        $q = DB::table('transactions as t')->join('transaction_items as i', 'i.transaction_id', '=', 't.id')->leftJoin('employees as e', 'e.id', '=', 'i.therapist_id')
            ->where('t.status', 'lunas')->whereNotNull('t.customer_id')->where('i.item_type', 'service');
        if ($since) {
            $q->whereDate('t.trx_date', '>=', $since);
        }

        return $q->orderBy('t.trx_date')->orderBy('i.total', 'desc')
            ->get(['t.id', 't.customer_id', 't.trx_date', 't.total', 't.topup_total', 't.location', 'i.treatment_id', 'i.name', 'e.name as therapist'])
            ->groupBy('id')->map(fn ($g) => $g->first())->values();
    }

    private static function wa(string $phone): string
    {
        return Erp::phone($phone) ?? $phone;
    }

    private static function card(string $name, string $when, string $svc, string $meta, ?string $src, ?string $tag, string $tone = 'info', array $extra = []): array
    {
        return compact('name', 'when', 'svc', 'meta', 'src', 'tag', 'tone') + $extra;
    }

    private static function dayLabel(Carbon $d): string
    {
        return $d->isToday() ? 'Hari ini' : ($d->isTomorrow() ? 'Besok' : $d->translatedFormat('D j M'));
    }

    /** Sumber pelanggan: kanal kunjungan web (kode lead) → sumber di data pelanggan. */
    private static function sources(Collection $bookings): array
    {
        $codes = $bookings->pluck('lead_code')->filter()->unique();
        $ch = $codes->isEmpty() ? collect() : Visit::whereIn('lead_code', $codes)->get(['lead_code', 'channel'])->keyBy('lead_code');
        $out = [];
        foreach ($bookings as $b) {
            $v = $b->lead_code ? $ch[$b->lead_code] ?? null : null;
            $out[$b->id] = $v ? $v->channelLabel() : null;
        }

        return $out;
    }

    public static function board(string $loc = 'all'): array
    {
        $today = today();
        $locOk = fn ($l) => $loc === 'all' || $l === $loc;
        $cols = [];

        // 1. Chat masuk: chat 3 hari terakhir yang datang SETELAH booking / survei terakhir nomor itu (= niat baru, belum jadi booking)
        $chats = $loc === 'home' || $loc === 'store' ? collect() : WaConversation::where('last_in_at', '>=', now()->subDays(3))->orderByDesc('last_in_at')->limit(40)->get();
        $phones = $chats->map(fn ($c) => Erp::phone($c->phone))->filter()->values();
        $lastBooking = Booking::whereIn('customer_phone', $phones)->groupBy('customer_phone')->selectRaw('customer_phone, MAX(created_at) AS at')->pluck('at', 'customer_phone');
        $lastSurvey = SurveyModel::whereIn('phone', $phones)->whereNotNull('sent_at')->groupBy('phone')->selectRaw('phone, MAX(sent_at) AS at')->pluck('at', 'phone');
        $chats = $chats->filter(function ($c) use ($lastBooking, $lastSurvey) {
            $p = Erp::phone($c->phone);
            $after = max((string) ($lastBooking[$p] ?? ''), (string) ($lastSurvey[$p] ?? ''));

            return $c->human_reason !== 'Survei kurang puas' && ($after === '' || $c->last_in_at->gt(Carbon::parse($after)));
        });
        $cols['chat'] = ['name' => 'Chat masuk', 'hint' => 'Dijawab CS AI. Booking/jadwal pindah ke CS manusia.', 'cards' => $chats->map(fn ($c) => self::card(
            $c->name ?: self::wa($c->phone), $c->last_in_at->timezone('Asia/Jakarta')->translatedFormat($c->last_in_at->isToday() ? 'H.i' : 'j M'),
            mb_strimwidth((string) $c->messages()->where('direction', 'in')->latest('id')->value('text'), 0, 70, '…'), $c->needs_human ? 'Menunggu balasan CS' : 'Dijawab CS AI', null,
            $c->needs_human ? 'Perlu CS' : 'AI menjawab', $c->needs_human ? 'warn' : 'info'))->values()->all()];

        // 2–3. Booking & Datang
        $active = Booking::with(['items.therapist', 'customer'])->whereIn('status', Booking::ACTIVE)->whereDate('date', '>=', $today->copy()->subDay())->orderBy('date')->get()
            ->filter(fn ($b) => $locOk($b->location === 'home' ? 'home' : 'store'));
        $src = self::sources($active);
        $trips = BookingTrip::whereIn('booking_id', $active->pluck('id'))->get()->groupBy('booking_id');
        $bcard = function (Booking $b) use ($src, $trips) {
            $first = $b->items->sortBy('start_at')->first();
            $home = $b->location === 'home';
            $legs = collect($trips[$b->id] ?? [])->pluck('leg')->all();
            $tag = $b->status === 'datang' ? ($home ? (in_array('pulang', $legs, true) ? 'Terapis pulang' : (in_array('pergi', $legs, true) ? 'Terapis di lokasi' : 'Sedang dilayani')) : 'Sedang dilayani') : ($home ? 'Home Care' : null);

            return self::card($b->customer_name, ($b->date->isToday() ? '' : self::dayLabel($b->date).' ').($first?->start_at?->format('H.i') ?? ''),
                $b->items->pluck('service_name')->implode(' + '), ($home ? '🏠 Home Care · ' : 'Outlet · ').($b->items->pluck('therapist.name')->filter()->unique()->implode(', ') ?: 'terapis belum dipilih'),
                $src[$b->id], $tag, $home ? 'home' : 'info', ['money' => (int) $b->items->sum('price')]);
        };
        $booked = $active->where('status', 'dipesan');
        $came = $active->where('status', 'datang');
        $cols['booking'] = ['name' => 'Booking', 'hint' => 'Dari chat / kasir. Pengingat H-1 di menu Follow-up.', 'cards' => $booked->map($bcard)->values()->all()];
        $cols['datang'] = ['name' => 'Datang', 'hint' => 'Outlet: sudah datang. Home Care: terapis berangkat → di lokasi → pulang.', 'cards' => $came->map($bcard)->values()->all()];

        // 4. Lunas: nota 7 hari terakhir yang survei-nya belum dijawab
        $trx = Transaction::with(['items.therapist', 'customer'])->where('status', 'lunas')->whereDate('trx_date', '>=', $today->copy()->subDays(7))->orderByDesc('id')->get()
            ->filter(fn ($t) => $locOk($t->location === 'home' ? 'home' : 'store') && $t->items->contains('item_type', 'service'));
        $surveys = SurveyModel::with('items.therapist', 'customer', 'transaction')->whereIn('transaction_id', $trx->pluck('id'))->orWhere('scored_at', '>=', now()->subDays(14))->get()->keyBy('transaction_id');
        $cols['lunas'] = ['name' => 'Lunas', 'hint' => 'Nota lunas. Survei WhatsApp dikirim ±2 jam kemudian.', 'cards' => $trx->filter(fn ($t) => ! ($s = $surveys[$t->id] ?? null) || in_array($s->status, ['antre', 'terkirim', 'gagal', 'batal'], true) || ($s->status === 'selesai' && ! $s->min_rating))
            ->map(function ($t) use ($surveys) {
                $s = $surveys[$t->id] ?? null;
                [$tag, $tone] = match ($s?->status) {
                    'antre' => ['Survei '.Survey::dueLabel($s), 'info'], 'terkirim' => ['Menunggu jawaban survei', 'info'],
                    'gagal' => ['Survei gagal kirim', 'warn'], 'batal' => ['Tidak mau disurvei', 'info'], 'selesai' => ['Survei tidak dijawab', 'info'],
                    default => [$t->customer?->phone ? 'Tanpa survei' : 'Tanpa nomor WA', 'warn'],
                };

                return self::card($t->customer_name, $t->trx_date->isToday() ? $t->created_at->timezone('Asia/Jakarta')->format('H.i') : self::dayLabel($t->trx_date),
                    $t->items->where('item_type', 'service')->pluck('name')->unique()->implode(' + '), $t->number.' · '.($t->items->pluck('therapist.name')->filter()->unique()->implode(', ') ?: '-'),
                    $t->location === 'home' ? '🏠 Home Care' : null, $tag, $tone, ['money' => (int) ($t->total - $t->topup_total), 'error' => $s?->status === 'gagal' ? $s->error : null,
                        'wa' => $s?->status === 'gagal' ? Erp::wa($s->phone, Survey::askText($s)) : null]);
            })->values()->all()];

        // 5. Disurvei: sudah menilai (14 hari), kurang puas di atas
        $scored = $surveys->filter(fn ($s) => $s->min_rating && $s->scored_at && $s->scored_at->gt(now()->subDays(14)) && $s->transaction && $locOk($s->transaction->location === 'home' ? 'home' : 'store'))
            ->sortBy(fn ($s) => [$s->isLow() && ! $s->handled_at ? 0 : 1, -$s->scored_at->timestamp]);
        $cols['disurvei'] = ['name' => 'Disurvei', 'hint' => 'Puas: link ulasan Google. Kurang puas: ditangani Owner dulu.', 'cards' => $scored->map(fn ($s) => self::card(
            $s->customer?->name ?? $s->phone, self::dayLabel($s->scored_at),
            $s->items->map(fn ($i) => $i->service_name.' '.str_repeat('★', (int) $i->rating).str_repeat('☆', 5 - (int) $i->rating))->implode(' · '),
            ($s->comment ? '“'.mb_strimwidth($s->comment, 0, 60, '…').'” · ' : '').$s->items->pluck('therapist.name')->filter()->unique()->implode(', '),
            $s->transaction?->location === 'home' ? '🏠 Home Care' : null,
            $s->isLow() ? ($s->handled_at ? 'Sudah ditangani' : 'Perlu ditangani Owner') : 'Link Google terkirim', $s->isLow() && ! $s->handled_at ? 'warn' : 'ok',
            ['survey_id' => $s->isLow() && ! $s->handled_at ? $s->id : null]))->values()->all()];

        // 6–8. Repeat: dari kunjungan terakhir per pelanggan
        $days = self::days();
        $visits = self::visits($today->copy()->subDays(400)->toDateString());
        $last = $visits->groupBy('customer_id')->map(fn ($g) => $g->sortBy('trx_date')->last());
        $counts = $visits->groupBy('customer_id')->map->count();
        $future = Booking::whereIn('status', Booking::ACTIVE)->whereDate('date', '>=', $today)->pluck('customer_id')->filter()->flip();
        $fups = CustomerFollowup::whereIn('customer_id', $last->keys())->orderBy('date')->orderBy('id')->get()->groupBy('customer_id')->map->last();
        $lowIds = SurveyModel::whereNotNull('min_rating')->where('min_rating', '<=', 3)->pluck('customer_id')->filter()->flip();
        $customers = Customer::whereIn('id', $last->keys())->get()->keyBy('id');
        $due = [];
        $contacted = [];
        foreach ($last as $cid => $v) {
            $cu = $customers[$cid] ?? null;
            if (! $cu || isset($future[$cid]) || ! $locOk($v->location === 'home' ? 'home' : 'store')) {
                continue;
            }
            $lastDate = Carbon::parse($v->trx_date);
            $cycle = $days[$v->treatment_id] ?? self::DEFAULT_DAYS;
            $dueDate = $lastDate->copy()->addDays($cycle);
            $f = $fups[$cid] ?? null;
            $fAfter = $f && $f->date->gte($lastDate);
            $service = preg_replace('/ \(pakai paket\)$/', '', $v->name);
            if ($fAfter && $f->date->gt($today->copy()->subDays(30))) {
                $contacted[] = self::card($cu->name, $f->date->isToday() ? 'Hari ini' : $f->date->diffInDays($today).' hr lalu', $service,
                    $f->notes ? '“'.mb_strimwidth($f->notes, 0, 60, '…').'”' : 'Favorit: '.($v->therapist ?: '-'), null,
                    CustomerFollowup::RESULTS[$f->result] ?? $f->result, $f->result === 'mau_booking' ? 'ok' : 'info');

                continue;
            }
            if ($fAfter || $dueDate->copy()->subDays(self::EARLY)->gt($today) || $dueDate->lt($today->copy()->subDays(90)) || $cu->wa_opt_out || ! $cu->phone) {
                continue;
            }
            $diff = (int) $today->diffInDays($dueDate, false);
            $low = isset($lowIds[$cid]);
            $msg = Crm::render((string) (Setting::get('erp_crm_template') ?: config('site.defaults.erp_crm_template')),
                ['nama' => $cu->name, 'hari' => (int) $lastDate->diffInDays($today), 'layanan' => $service, 'terapis' => $v->therapist ?: 'terapis kami']);
            $due[] = ['sort' => $diff] + self::card($cu->name, $diff === 0 ? 'Hari ini' : ($diff < 0 ? 'lewat '.(-$diff).' hr' : $diff.' hr lagi'),
                $service.' · siklus '.$cycle.' hari', 'Favorit: '.($v->therapist ?: '-').' · kunjungan ke-'.($counts[$cid] ?? 1), null,
                $low ? 'Pernah kurang puas: sapa dengan maaf' : ($diff < 0 ? 'Lewat jatuh tempo' : 'Kirim pesan'), $low || $diff < 0 ? 'warn' : 'info',
                ['money' => (int) ($v->total - $v->topup_total), 'wa' => Erp::wa($cu->phone, $msg), 'customer_id' => $cid]);
        }
        usort($due, fn ($a, $b) => $a['sort'] <=> $b['sort']);
        $cols['kembali'] = ['name' => 'Waktunya kembali', 'hint' => 'Jatuh tempo menurut siklus layanan (muncul 3 hari sebelumnya).', 'cards' => $due];
        $cols['dihubungi'] = ['name' => 'Dihubungi', 'hint' => 'Pesan follow-up sudah dikirim, menunggu jawaban.', 'cards' => $contacted];

        // 8. Booking ulang: booking 30 hari terakhir dari pelanggan yang pernah datang sebelumnya
        $firstVisit = $visits->groupBy('customer_id')->map(fn ($g) => Carbon::parse($g->min('trx_date')));
        $again = Booking::with('items.therapist')->where('created_at', '>=', now()->subDays(30))->where('status', '!=', 'batal')->whereNotNull('customer_id')->orderByDesc('date')->get()
            ->filter(fn ($b) => isset($firstVisit[$b->customer_id]) && $firstVisit[$b->customer_id]->lt($b->created_at->copy()->startOfDay()) && $locOk($b->location === 'home' ? 'home' : 'store'));
        $cols['ulang'] = ['name' => 'Booking ulang', 'hint' => 'Kembali lagi: siklus selesai, putaran baru dimulai.', 'cards' => $again->map(function ($b) use ($fups, $counts) {
            $f = $fups[$b->customer_id] ?? null;

            return self::card($b->customer_name, self::dayLabel($b->date).' '.($b->items->sortBy('start_at')->first()?->start_at?->format('H.i') ?? ''),
                $b->items->pluck('service_name')->implode(' + ').' · kunjungan ke-'.(($counts[$b->customer_id] ?? 0) + ($b->status === 'selesai' ? 0 : 1)),
                ($b->location === 'home' ? '🏠 Home Care · ' : 'Outlet · ').($b->items->pluck('therapist.name')->filter()->unique()->implode(', ') ?: '-'), 'Repeat',
                $f && $f->date->lte($b->created_at) && $f->date->gt($b->created_at->copy()->subDays(30)) ? 'Dari follow-up' : 'Kembali sendiri', 'ok', ['money' => (int) $b->items->sum('price')]);
        })->values()->all()];

        foreach ($cols as &$c) {
            $c['count'] = count($c['cards']);
            $sum = array_sum(array_column($c['cards'], 'money'));
            $c['money'] = $sum ? Erp::rp($sum) : null;
            $c['cards'] = array_slice($c['cards'], 0, 30);
        }

        return $cols;
    }

    /** Angka ringkas + panel per periode. */
    public static function stats(string $from, string $to, string $loc = 'all'): array
    {
        $locSql = fn ($q, $col = 'location') => $loc === 'all' ? $q : ($loc === 'home' ? $q->where($col, 'home') : $q->where($col, '!=', 'home'));
        $chats = WaConversation::whereDate('created_at', '>=', $from)->whereDate('created_at', '<=', $to)->count();
        $bookings = $locSql(Booking::whereDate('created_at', '>=', $from)->whereDate('created_at', '<=', $to)->where('status', '!=', 'batal'))->count();
        $trx = $locSql(Transaction::where('status', 'lunas')->whereDate('trx_date', '>=', $from)->whereDate('trx_date', '<=', $to))->get(['id', 'customer_id', 'total', 'topup_total', 'location', 'booking_id', 'trx_date']);
        $omzet = (int) $trx->sum(fn ($t) => $t->total - $t->topup_total);
        $sv = SurveyModel::whereIn('transaction_id', $trx->pluck('id'))->get();
        $scored = $sv->whereNotNull('min_rating');
        $avg = DB::table('survey_items')->whereIn('survey_id', $scored->pluck('id'))->avg('rating');
        $earlier = DB::table('transactions')->where('status', 'lunas')->whereIn('customer_id', $trx->pluck('customer_id')->filter()->unique())->whereDate('trx_date', '<', $from)->distinct()->pluck('customer_id')->flip();
        $cust = $trx->pluck('customer_id')->filter()->unique();
        $repeat = $cust->filter(fn ($id) => isset($earlier[$id]))->count();

        // Asal pelanggan → uang (kode lead web, lalu sumber di data pelanggan)
        $bk = Booking::whereIn('id', $trx->pluck('booking_id')->filter())->get(['id', 'lead_code'])->keyBy('id');
        $ch = Visit::whereIn('lead_code', $bk->pluck('lead_code')->filter())->get(['lead_code', 'channel'])->keyBy('lead_code');
        $csrc = Customer::whereIn('id', $cust)->pluck('source', 'id');
        $bySource = $trx->groupBy(function ($t) use ($bk, $ch, $csrc, $earlier) {
            $code = $t->booking_id ? $bk[$t->booking_id]->lead_code ?? null : null;
            if ($code && isset($ch[$code])) {
                return $ch[$code]->channelLabel();
            }
            if ($t->customer_id && isset($earlier[$t->customer_id])) {
                return 'Pelanggan lama (repeat)';
            }

            return ucfirst((string) ($csrc[$t->customer_id] ?? '') ?: 'Belum diisi');
        })->map(fn ($g, $k) => ['source' => $k, 'nota' => $g->count(), 'customers' => $g->pluck('customer_id')->filter()->unique()->count(),
            'omzet' => (int) $g->sum(fn ($t) => $t->total - $t->topup_total)])->sortByDesc('omzet')->values()->all();

        // Outlet vs Home Care (selalu keduanya, tanpa filter lokasi)
        $all = Transaction::where('status', 'lunas')->whereDate('trx_date', '>=', $from)->whereDate('trx_date', '<=', $to)->get(['id', 'customer_id', 'total', 'topup_total', 'location', 'booking_id']);
        $transport = (int) BookingTrip::whereIn('booking_id', Booking::whereDate('date', '>=', $from)->whereDate('date', '<=', $to)->where('location', 'home')->pluck('id'))->sum('cost');
        $place = [];
        foreach (['store' => 'Outlet', 'home' => 'Home Care'] as $k => $label) {
            $g = $all->filter(fn ($t) => ($t->location === 'home' ? 'home' : 'store') === $k);
            $o = (int) $g->sum(fn ($t) => $t->total - $t->topup_total);
            $cost = $k === 'home' ? $transport : 0;
            $cs = $g->pluck('customer_id')->filter()->unique();
            $prev = $cs->isEmpty() ? 0 : DB::table('transactions')->where('status', 'lunas')->whereIn('customer_id', $cs)->whereDate('trx_date', '<', $from)->distinct()->count('customer_id');
            $place[] = ['label' => $label, 'nota' => $g->count(), 'omzet' => $o, 'transport' => $cost, 'net' => $g->count() ? (int) round(($o - $cost) / $g->count()) : 0,
                'repeat' => $cs->count() ? (int) round($prev / $cs->count() * 100) : null];
        }

        // Siklus per layanan: jatuh tempo di periode & yang kembali tepat waktu (≤ siklus + 7 hari)
        $days = self::days();
        $visits = self::visits(Carbon::parse($from)->subDays(400)->toDateString())->groupBy('customer_id');
        $perSvc = [];
        foreach ($visits as $vs) {
            $vs = $vs->sortBy('trx_date')->values();
            foreach ($vs as $k => $v) {
                $cycle = $days[$v->treatment_id] ?? self::DEFAULT_DAYS;
                $dueDate = Carbon::parse($v->trx_date)->addDays($cycle);
                if ($dueDate->lt(Carbon::parse($from)) || $dueDate->gt(Carbon::parse($to))) {
                    continue;
                }
                $name = preg_replace('/ \(pakai paket\)$/', '', $v->name);
                $perSvc[$name] ??= ['service' => $name, 'cycle' => $cycle, 'due' => 0, 'back' => 0, 'passed' => 0];
                $perSvc[$name]['due']++;
                $next = $vs[$k + 1] ?? null;
                if ($next && Carbon::parse($next->trx_date)->lte($dueDate->copy()->addDays(7))) {
                    $perSvc[$name]['back']++;
                }
                if ($dueDate->copy()->addDays(7)->lt(today())) {
                    $perSvc[$name]['passed']++;
                }
            }
        }
        usort($perSvc, fn ($a, $b) => $b['due'] <=> $a['due']);

        return [
            'chats' => $chats, 'bookings' => $bookings, 'omzet' => $omzet, 'nota' => $trx->count(),
            'avg' => $avg ? round((float) $avg, 1) : null, 'puas' => $scored->count() ? (int) round($scored->where('min_rating', '>=', 4)->count() / $scored->count() * 100) : null,
            'low_open' => $scored->filter(fn ($s) => $s->isLow() && ! $s->handled_at)->count(), 'sent' => $sv->whereNotNull('sent_at')->count(), 'answered' => $scored->count(),
            'customers' => $cust->count(), 'repeat' => $repeat, 'repeat_pct' => $cust->count() ? (int) round($repeat / $cust->count() * 100) : null,
            'sources' => $bySource, 'places' => $place, 'services' => array_slice($perSvc, 0, 12),
        ];
    }
}
