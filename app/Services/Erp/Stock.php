<?php

namespace App\Services\Erp;

use App\Models\CashEntry;
use App\Models\Material;
use App\Models\StockMove;
use App\Models\Transaction;
use App\Models\TreatmentMaterial;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/** Stok bahan: potong otomatis dari resep saat nota lunas, kembali saat nota batal; stok masuk (harga rata-rata), pemakaian lain, opname. */
class Stock
{
    /** Dipanggil di dalam transaksi checkout. */
    public static function useFor(Transaction $t): void
    {
        $items = $t->items()->where('item_type', 'service')->whereNotNull('treatment_id')->get();
        if ($items->isEmpty()) {
            return;
        }
        $recipes = TreatmentMaterial::with('material')->whereIn('treatment_id', $items->pluck('treatment_id'))->get()->groupBy('treatment_id');
        foreach ($items as $i) {
            foreach ($recipes[$i->treatment_id] ?? [] as $r) {
                if (! $r->material?->active) {
                    continue;
                }
                $qty = round($r->qty * $i->qty, 2);
                StockMove::create(['material_id' => $r->material_id, 'date' => $t->trx_date, 'type' => 'treatment', 'qty' => -$qty,
                    'unit_cost' => $r->material->cost, 'total_cost' => -(int) round($qty * $r->material->cost),
                    'transaction_id' => $t->id, 'therapist_id' => $i->therapist_id, 'user_id' => auth()->id()]);
            }
        }
    }

    /** Nota batal: bahan dikembalikan ke stok. */
    public static function reverse(Transaction $t): void
    {
        foreach (StockMove::where('transaction_id', $t->id)->where('type', 'treatment')->get() as $m) {
            StockMove::create(['material_id' => $m->material_id, 'date' => today(), 'type' => 'batal', 'qty' => -$m->qty, 'unit_cost' => $m->unit_cost,
                'total_cost' => -$m->total_cost, 'transaction_id' => $t->id, 'therapist_id' => $m->therapist_id, 'notes' => 'Batal '.$t->number, 'user_id' => auth()->id()]);
        }
    }

    /**
     * Stok masuk (pembelian). rows: [{material_id, qty, total}] — total = harga beli seluruhnya.
     * Bila $account diisi, dicatat juga sebagai uang keluar di Keuangan.
     */
    public static function receive(array $rows, string $date, ?string $supplier, ?string $notes, ?string $account): string
    {
        $rows = array_values(array_filter($rows, fn ($r) => ($r['material_id'] ?? null) && (float) ($r['qty'] ?? 0) > 0));
        if (! $rows) {
            throw new RuntimeException('Isi minimal satu bahan dengan jumlah lebih dari 0.');
        }
        $ref = 'IN-'.strtoupper(Str::random(8));
        DB::transaction(function () use ($rows, $date, $supplier, $notes, $account, $ref) {
            $sum = 0;
            $names = [];
            foreach ($rows as $r) {
                $m = Material::lockForUpdate()->findOrFail($r['material_id']);
                $qty = round((float) $r['qty'], 2);
                $total = max(0, (int) ($r['total'] ?? 0));
                $old = max(0, $m->stock());
                if ($total > 0) {
                    $m->update(['cost' => round(($old * $m->cost + $total) / ($old + $qty), 2)]);
                }
                StockMove::create(['material_id' => $m->id, 'date' => Carbon::parse($date)->toDateString(), 'type' => 'masuk', 'qty' => $qty,
                    'unit_cost' => $total ? round($total / $qty, 2) : $m->cost, 'total_cost' => $total, 'ref' => $ref, 'supplier' => $supplier ?: null,
                    'notes' => $notes ?: null, 'user_id' => auth()->id()]);
                $sum += $total;
                $names[] = $m->name;
            }
            if ($account && $sum > 0) {
                CashEntry::create(['entry_date' => Carbon::parse($date)->toDateString(), 'type' => 'pengeluaran', 'account' => $account === 'bank' ? 'bank' : 'kas',
                    'amount' => $sum, 'description' => 'Beli bahan: '.Str::limit(implode(', ', $names), 150).($supplier ? ' ('.$supplier.')' : ''),
                    'stock_ref' => $ref, 'created_by' => auth()->id()]);
            }
        });

        return $ref;
    }

    /** Pemakaian di luar layanan (rusak, tumpah, sampel). */
    public static function useManual(Material $m, float $qty, string $notes): void
    {
        if ($qty <= 0) {
            throw new RuntimeException('Jumlah harus lebih dari 0.');
        }
        if (trim($notes) === '') {
            throw new RuntimeException('Isi keterangan pemakaian.');
        }
        StockMove::create(['material_id' => $m->id, 'date' => today(), 'type' => 'manual', 'qty' => -round($qty, 2), 'unit_cost' => $m->cost,
            'total_cost' => -(int) round($qty * $m->cost), 'notes' => $notes, 'user_id' => auth()->id()]);
    }

    /** Stok opname: counts [material_id => jumlah fisik]. Selisih dicatat. */
    public static function opname(array $counts, ?string $notes): int
    {
        $ref = 'OP-'.strtoupper(Str::random(8));
        $n = 0;
        DB::transaction(function () use ($counts, $notes, $ref, &$n) {
            foreach ($counts as $id => $actual) {
                if ($actual === null || $actual === '') {
                    continue;
                }
                $m = Material::findOrFail($id);
                $diff = round((float) $actual - $m->stock(), 2);
                if (abs($diff) < 0.005) {
                    continue;
                }
                StockMove::create(['material_id' => $m->id, 'date' => today(), 'type' => 'opname', 'qty' => $diff, 'unit_cost' => $m->cost,
                    'total_cost' => (int) round($diff * $m->cost), 'ref' => $ref, 'notes' => $notes ?: null, 'user_id' => auth()->id()]);
                $n++;
            }
        });

        return $n;
    }

    /**
     * Bahan yang dipakai nota ini dan stoknya habis/minus atau di bawah batas minimum.
     * Penjualan tetap jalan (layanan sudah dikerjakan); kasir diberi peringatan agar stok masuk dicatat.
     *
     * @return array<int, string> contoh: "Minyak pijat: -150 ml (habis)"
     */
    public static function warningsFor(Transaction $t): array
    {
        $ids = StockMove::where('transaction_id', $t->id)->where('type', 'treatment')->pluck('material_id')->unique();
        if ($ids->isEmpty()) {
            return [];
        }
        $sums = StockMove::whereIn('material_id', $ids)->groupBy('material_id')->selectRaw('material_id, SUM(qty) AS s')->pluck('s', 'material_id');

        return Material::whereIn('id', $ids)->orderBy('name')->get()->map(function (Material $m) use ($sums) {
            $on = round((float) ($sums[$m->id] ?? 0), 2);
            if ($on <= 0) {
                return $m->name.': '.self::fmt($on).' '.$m->unit.' (habis)';
            }

            return $on <= (float) $m->min_stock ? $m->name.': sisa '.self::fmt($on).' '.$m->unit.' (menipis)' : null;
        })->filter()->values()->all();
    }

    /** Daftar bahan + stok saat ini. */
    public static function levels()
    {
        $sums = StockMove::groupBy('material_id')->selectRaw('material_id, SUM(qty) AS s')->pluck('s', 'material_id');

        return Material::orderBy('name')->get()->each(function ($m) use ($sums) {
            $m->on_hand = round((float) ($sums[$m->id] ?? 0), 2);
            $m->low = $m->active && $m->on_hand <= $m->min_stock;
        });
    }

    public static function fmt(float $v): string
    {
        return rtrim(rtrim(number_format($v, 2, ',', '.'), '0'), ',');
    }
}
