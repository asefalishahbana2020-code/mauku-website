<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/** Pengeluaran rutin bulanan (sewa, listrik, internet, …): dicatat ke Keuangan sekali klik tiap bulan. */
class RecurringExpense extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['active' => 'boolean', 'amount' => 'integer', 'day' => 'integer'];

    public function category()
    {
        return $this->belongsTo(FinanceCategory::class);
    }

    /** Daftar bulan ini: [rutin, catatan bulan ini|null, jatuh tempo (Carbon), lewat/hari ini]. */
    public static function month(?string $ym = null): array
    {
        $start = Carbon::parse(($ym ?? today()->format('Y-m')).'-01');
        $posted = CashEntry::whereNotNull('recurring_id')->whereBetween('entry_date', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()])
            ->get()->keyBy('recurring_id');

        return static::with('category')->where('active', true)->orderBy('day')->orderBy('name')->get()->map(fn ($r) => [
            'r' => $r, 'entry' => $posted[$r->id] ?? null, 'due' => $due = $start->copy()->day(min(28, max(1, $r->day))),
            'late' => ! isset($posted[$r->id]) && $due->lte(today()),
        ])->all();
    }

    /** Jumlah rutin bulan ini yang sudah jatuh tempo tapi belum dicatat (untuk pengingat). */
    public static function dueCount(): int
    {
        return count(array_filter(static::month(), fn ($x) => $x['late']));
    }
}
