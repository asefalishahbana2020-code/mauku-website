<?php

namespace App\Services\Erp;

use App\Models\Booking;
use App\Models\BookingTrip;
use App\Models\CashEntry;
use App\Models\FinanceCategory;
use App\Models\Shift;
use App\Support\Erp;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Transport terapis home care: ojek dipesan admin/kasir, ongkos langsung jadi pengeluaran "Transport home care". */
class Transport
{
    public const CATEGORY = 'Transport home care';

    public static function category(): FinanceCategory
    {
        return FinanceCategory::firstOrCreate(['name' => self::CATEGORY, 'kind' => 'pengeluaran'], ['sort' => 5]);
    }

    /** Simpan / ubah / hapus (biaya kosong) satu perjalanan beserta catatan pengeluarannya. */
    public static function saveLeg(Booking $b, string $leg, ?string $provider, ?int $cost, string $account = 'kas', ?string $receipt = null): void
    {
        DB::transaction(function () use ($b, $leg, $provider, $cost, $account, $receipt) {
            $trip = BookingTrip::where('booking_id', $b->id)->where('leg', $leg)->first();
            if (! $cost || $cost < 1) {
                if ($trip) {
                    $trip->cashEntry?->delete();
                    if ($trip->receipt) {
                        Storage::disk('local')->delete($trip->receipt);
                    }
                    $trip->delete();
                }

                return;
            }
            $account = $account === 'bank' ? 'bank' : 'kas';
            $provider = array_key_exists((string) $provider, BookingTrip::PROVIDERS) ? $provider : 'lainnya';
            // tunai di hari yang sama = diambil dari laci kasir yang sedang buka
            $shift = $account === 'kas' && $b->date->isToday() ? Shift::current() : null;
            $entry = [
                'entry_date' => $b->date->toDateString(), 'type' => 'pengeluaran', 'category_id' => self::category()->id,
                'account' => $account, 'amount' => $cost,
                'description' => mb_substr('Ojek '.mb_strtolower(BookingTrip::LEGS[$leg]).' ('.BookingTrip::PROVIDERS[$provider].') · home care '.$b->customer_name, 0, 200),
            ];
            $trip ??= new BookingTrip(['booking_id' => $b->id, 'leg' => $leg, 'created_by' => auth()->id()]);
            if ($trip->cashEntry) {
                $trip->cashEntry->update($entry + ['shift_id' => $trip->cashEntry->shift_id ?? $shift?->id]);
                $cashId = $trip->cashEntry->id;
            } else {
                $cashId = CashEntry::create($entry + ['shift_id' => $shift?->id, 'created_by' => auth()->id()])->id;
            }
            if ($trip->receipt && $trip->receipt !== $receipt) {
                Storage::disk('local')->delete($trip->receipt);
            }
            $trip->fill(['provider' => $provider, 'cost' => $cost, 'account' => $account, 'receipt' => $receipt, 'cash_entry_id' => $cashId])->save();
        });
    }

    public static function total(Booking $b): int
    {
        return (int) $b->trips->sum('cost');
    }

    public static function label(Booking $b): ?string
    {
        if ($b->location !== 'home') {
            return null;
        }
        $t = self::total($b);

        return '🛵 '.($t ? Erp::rp($t).' ('.$b->trips->count().'/2)' : 'ongkos belum diisi').' · perjalanan ± '.$b->travelMin().' mnt';
    }
}
