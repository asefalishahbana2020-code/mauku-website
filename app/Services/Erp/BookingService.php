<?php

namespace App\Services\Erp;

use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Setting;
use App\Models\Treatment;
use App\Support\Erp;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Simpan booking dengan cek: jam kerja terapis, bentrok dengan booking lain, bentrok di dalam booking sendiri. */
class BookingService
{
    /**
     * Bentrok jadwal satu terapis (booking aktif lain). Home care memakai jeda perjalanan:
     * jarak antar layanan minimal = waktu perjalanan terpanjang dari keduanya ($travel = perjalanan booking baru).
     */
    public static function conflict(int $therapistId, Carbon $start, Carbon $end, ?int $exceptBooking = null, int $travel = 0): ?BookingItem
    {
        $max = max($travel, 180);

        return BookingItem::query()->with(['booking', 'therapist'])
            ->where('therapist_id', $therapistId)
            ->where('start_at', '<', $end->copy()->addMinutes($max))->where('end_at', '>', $start->copy()->subMinutes($max))
            ->whereHas('booking', fn ($q) => $q->whereIn('status', Booking::ACTIVE)->when($exceptBooking, fn ($q) => $q->where('id', '<>', $exceptBooking)))
            ->orderBy('start_at')->get()
            ->first(function (BookingItem $i) use ($start, $end, $travel) {
                $buf = max($travel, $i->booking->travelMin());

                return $i->start_at < $end->copy()->addMinutes($buf) && $i->end_at > $start->copy()->subMinutes($buf);
            });
    }

    /** Pesan bentrok; sebut perjalanan bila bentroknya hanya karena jeda perjalanan home care. */
    public static function conflictMessage(BookingItem $c, string $therapist, Carbon $start, Carbon $end, int $travelNew = 0): string
    {
        $travel = $c->start_at >= $end || $c->end_at <= $start;

        return 'Jadwal bentrok: '.$therapist.' sudah ada booking '.$c->booking->customer_name.' ('.$c->service_name.') jam '.$c->start_at->format('H:i').'–'.$c->end_at->format('H:i')
            .($travel ? ' — belum cukup waktu perjalanan home care (± '.max($c->booking->travelMin(), $travelNew).' mnt). Geser jam, atau ubah waktu perjalanan.' : '.');
    }

    /**
     * @param  array  $data  date, customer_id|customer_name+customer_phone, location, address, notes, lead_code, items[{treatment_id, therapist_id, time, duration}]
     * @param  bool  $force  abaikan jam kerja (terapis setuju lembur); bentrok tetap ditolak
     *
     * @throws RuntimeException pesan siap ditampilkan
     */
    public static function save(?Booking $booking, array $data, bool $force = false): Booking
    {
        $date = Carbon::parse($data['date'])->toDateString();
        $items = [];
        foreach (array_values($data['items'] ?? []) as $i => $row) {
            $t = Treatment::find($row['treatment_id'] ?? null) ?? throw new RuntimeException('Pilih layanan di baris '.($i + 1).'.');
            if (! preg_match('/^\d{2}:\d{2}$/', (string) ($row['time'] ?? ''))) {
                throw new RuntimeException('Isi jam mulai di baris '.($i + 1).'.');
            }
            $start = Carbon::parse($date.' '.$row['time']);
            $end = $start->copy()->addMinutes(max(5, min(600, (int) ($row['duration'] ?? 0) ?: $t->duration_min)));
            $ther = ! empty($row['therapist_id']) ? Employee::where('active', true)->find($row['therapist_id']) : null;
            if (! empty($row['therapist_id']) && ! $ther) {
                throw new RuntimeException('Terapis baris '.($i + 1).' tidak aktif.');
            }
            $items[] = compact('t', 'start', 'end', 'ther');
        }
        if (! $items) {
            throw new RuntimeException('Pilih minimal satu layanan.');
        }
        $travel = ($data['location'] ?? 'store') === 'home'
            ? max(0, min(180, (int) (filled($data['travel_min'] ?? null) ? $data['travel_min'] : Setting::get('erp_travel_min', 45)))) : 0;
        if (($data['location'] ?? 'store') === 'home') {
            if (blank($data['address'] ?? null)) {
                throw new RuntimeException('Isi alamat untuk home care.');
            }
            if ($bad = collect($items)->first(fn ($x) => ! $x['t']->home_care)) {
                throw new RuntimeException($bad['t']->name.' tidak tersedia untuk home care.');
            }
        }

        foreach ($items as $i => $a) {
            // Belum ada terapis: jam buka salon yang berlaku (ada terapis: jadwal kerjanya, dicek di bawah)
            if (! $a['ther'] && ! $force && ($a['start']->format('H:i') < Schedule::open() || $a['end']->format('H:i') > Schedule::close() || ! $a['end']->isSameDay($a['start']))) {
                throw new RuntimeException('Baris '.($i + 1).': jam '.$a['start']->format('H:i').'–'.$a['end']->format('H:i').' di luar jam buka salon ('.Schedule::open().'–'.Schedule::close().'). Geser jam, atau centang "Terapis setuju di luar jam kerja".');
            }
            if (! $a['ther']) {
                continue;
            }
            if (! $force && ($msg = Schedule::problem($a['ther'], $a['start'], $a['end']))) {
                throw new RuntimeException($msg.'. Pilih terapis lain, atau centang "Terapis setuju di luar jam kerja".');
            }
            if ($c = self::conflict($a['ther']->id, $a['start'], $a['end'], $booking?->id, $travel)) {
                throw new RuntimeException(self::conflictMessage($c, $a['ther']->name, $a['start'], $a['end'], $travel));
            }
            foreach (array_slice($items, $i + 1) as $b) {
                if ($b['ther']?->id === $a['ther']->id && $a['start'] < $b['end'] && $a['end'] > $b['start']) {
                    throw new RuntimeException($a['ther']->name.' dijadwalkan dua layanan di jam yang sama.');
                }
            }
        }

        // Pelanggan: pilih yang ada, atau cari dari nomor, atau buat baru
        $customer = ! empty($data['customer_id']) ? Customer::find($data['customer_id']) : null;
        $name = trim((string) ($customer?->name ?? $data['customer_name'] ?? ''));
        $phone = Erp::phone($customer?->phone ?? ($data['customer_phone'] ?? null));
        if (! $customer && $phone) {
            $customer = Customer::where('phone', $phone)->first();
        }
        if (! $customer && $name !== '') {
            $customer = Customer::create(['name' => $name, 'phone' => $phone, 'address' => $data['address'] ?? null, 'source' => $data['source'] ?? null]);
        }
        if ($name === '') {
            throw new RuntimeException('Isi nama pelanggan.');
        }
        if (! $phone || strlen($phone) < 10) {
            throw new RuntimeException('Isi nomor WhatsApp pelanggan (wajib untuk konfirmasi, pengingat & survei).');
        }
        if ($customer && ! $customer->phone) {
            $customer->update(['phone' => $phone]);
        }
        if ($customer && ! $customer->source && ! empty($data['source']) && isset(Erp::SOURCES[$data['source']])) {
            $customer->update(['source' => $data['source']]);
        }

        return DB::transaction(function () use ($booking, $data, $date, $items, $customer, $name, $phone, $travel) {
            $booking ??= new Booking(['status' => ($data['status'] ?? null) === 'datang' ? 'datang' : 'dipesan', 'created_by' => auth()->id()]);
            $code = strtoupper(trim((string) ($data['lead_code'] ?? '')));
            $booking->fill([
                'customer_id' => $customer?->id, 'customer_name' => $customer?->name ?? $name, 'customer_phone' => $customer?->phone ?? $phone,
                'date' => $date, 'location' => ($data['location'] ?? 'store') === 'home' ? 'home' : 'store',
                'address' => ($data['location'] ?? 'store') === 'home' ? ($data['address'] ?? null) : null,
                'travel_min' => ($data['location'] ?? 'store') === 'home' ? $travel : null,
                'notes' => $data['notes'] ?? null, 'lead_code' => preg_match('/^MK-[2-9A-HJKMNP-Z]{5}$/', $code) ? $code : null,
            ])->save();
            $booking->items()->delete();
            foreach ($items as $x) {
                $booking->items()->create([
                    'treatment_id' => $x['t']->id, 'service_name' => $x['t']->name, 'therapist_id' => $x['ther']?->id,
                    'start_at' => $x['start'], 'end_at' => $x['end'], 'price' => $x['t']->priceFor($data['location'] ?? 'store'),
                ]);
            }

            return $booking->load('items');
        });
    }

    /** Ubah status; mengaktifkan lagi booking batal dicek bentrok dulu. */
    public static function setStatus(Booking $b, string $status): void
    {
        if ($b->transaction_id) {
            throw new RuntimeException('Booking sudah dibayar di kasir.');
        }
        if (in_array($status, Booking::ACTIVE, true)) {
            foreach ($b->items as $it) {
                if ($it->therapist_id && ($c = self::conflict($it->therapist_id, $it->start_at, $it->end_at, $b->id, $b->travelMin()))) {
                    throw new RuntimeException('Tidak bisa diaktifkan: '.$c->therapist?->name.' sudah ada booking '.$c->booking->customer_name.' jam '.$c->start_at->format('H:i').'.');
                }
            }
        }
        $b->update(['status' => $status]);
    }

    /** Pesan konfirmasi WhatsApp (dikirim staf lewat wa.me). */
    public static function confirmText(Booking $b): string
    {
        $lines = $b->items->map(fn ($i) => '• '.$i->service_name.' — '.$i->start_at->format('H:i').($i->therapist ? ' ('.$i->therapist->name.')' : ''))->join("\n");
        $where = $b->location === 'home' ? 'Home care di: '.$b->address : 'Di Mauku Salon & Spa';

        return "Halo Kak {$b->customer_name}, booking Kakak di Mauku sudah kami catat:\n\n"
            .$b->date->translatedFormat('l, d F Y')."\n{$lines}\n{$where}\n\nSampai bertemu ya, Kak. Me Time, Cara Mauku.";
    }
}
