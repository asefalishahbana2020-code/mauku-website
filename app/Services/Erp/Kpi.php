<?php

namespace App\Services\Erp;

use App\Models\Employee;
use Illuminate\Support\Facades\DB;

/** Kinerja terapis: nilai survei WhatsApp per layanan (dulu: bintang di kasir) + layanan, nilai layanan, komisi, kehadiran. */
class Kpi
{
    public const GRADES = [[4.5, 'A', 'Sangat baik'], [4.0, 'B', 'Baik'], [3.5, 'C', 'Cukup'], [0, 'D', 'Perlu perbaikan']];

    public static function grade(?float $avg): ?array
    {
        if ($avg === null) {
            return null;
        }
        foreach (self::GRADES as $g) {
            if ($avg >= $g[0]) {
                return $g;
            }
        }

        return null;
    }

    public static function report(string $from, string $to): array
    {
        $items = DB::table('transaction_items as i')->join('transactions as t', 't.id', '=', 'i.transaction_id')->where('t.status', 'lunas')
            ->where('i.item_type', 'service')->whereNotNull('i.therapist_id')->whereDate('t.trx_date', '>=', $from)->whereDate('t.trx_date', '<=', $to);
        $svc = (clone $items)->groupBy('i.therapist_id')
            ->selectRaw('i.therapist_id AS id, SUM(i.qty) AS qty, SUM(i.commission_base) AS value, SUM(i.commission_amount) AS commission, COUNT(DISTINCT t.customer_id) AS customers')
            ->get()->keyBy('id');
        // satu penilaian nota dihitung untuk setiap terapis yang mengerjakan layanan di nota itu
        $ratings = DB::table('customer_ratings as r')->join('transaction_items as i', 'i.transaction_id', '=', 'r.transaction_id')
            ->join('transactions as t', 't.id', '=', 'r.transaction_id')->where('t.status', 'lunas')->where('i.item_type', 'service')->whereNotNull('i.therapist_id')
            ->whereDate('t.trx_date', '>=', $from)->whereDate('t.trx_date', '<=', $to)
            ->distinct()->get(['r.id', 'r.rating', 'r.comment', 'i.therapist_id'])->groupBy('therapist_id');
        // survei WhatsApp: nilai per layanan untuk terapis/kapster yang mengerjakannya
        foreach (Survey::ratings($from, $to) as $tid => $rows) {
            $ratings[$tid] = collect($ratings[$tid] ?? [])->concat($rows);
        }

        $toAtt = min($to, today()->toDateString());

        return Employee::where('active', true)->where('is_therapist', true)->orderBy('division')->orderBy('name')->get()->map(function ($e) use ($svc, $ratings, $from, $toAtt) {
            $s = $svc[$e->id] ?? null;
            $r = collect($ratings[$e->id] ?? []);
            $avg = $r->isNotEmpty() ? round($r->avg('rating'), 2) : null;
            $att = $from <= $toAtt ? Attendance::summary($e->id, $from, $toAtt) : ['work_days' => 0, 'present' => 0, 'late' => 0];

            return ['e' => $e, 'qty' => (int) ($s->qty ?? 0), 'value' => (int) ($s->value ?? 0), 'commission' => (int) ($s->commission ?? 0),
                'customers' => (int) ($s->customers ?? 0), 'n' => $r->count(), 'avg' => $avg, 'grade' => self::grade($avg),
                'puas' => $r->count() ? round($r->where('rating', '>=', 4)->count() / $r->count() * 100) : null,
                'comments' => $r->whereNotNull('comment')->pluck('comment')->take(3)->all(),
                'work_days' => $att['work_days'], 'present' => $att['present'], 'late' => $att['late']];
        })->all();
    }
}
