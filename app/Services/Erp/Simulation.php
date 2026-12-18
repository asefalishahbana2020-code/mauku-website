<?php

namespace App\Services\Erp;

use App\Models\Attendance;
use App\Models\Booking;
use App\Models\CashEntry;
use App\Models\Employee;
use App\Models\FinanceCategory;
use App\Models\RecurringExpense;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\Survey;
use App\Models\Treatment;
use App\Models\TreatmentCategory;
use App\Models\User;
use App\Models\WaConversation;
use App\Models\WaMessage;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Data simulasi di sistem live: 10 hari transaksi lengkap, semua ditandai "(SIM)".
 * Setiap baris yang dibuat dicatat di tabel sim_records sehingga bisa dihapus bersih.
 * Nomor WA pelanggan simulasi 0811-0000-0xxx: tidak pernah dikirimi pesan (diblok di Sendwia).
 */
class Simulation
{
    public const DAYS = 10;

    private static bool $recording = false;

    private static array $rows = [];

    /** Nomor WhatsApp milik data simulasi (format 62…): semua pengiriman ke nomor ini diblok. */
    public static function isSimPhone(string $phone): bool
    {
        return (bool) preg_match('/^6281100000\d{3}$/', preg_replace('/\D/', '', $phone));
    }

    public static function count(): int
    {
        return (int) DB::table('sim_records')->count();
    }

    public static function info(): array
    {
        return (array) (Setting::get('sim_info') ?: []);
    }

    /** Isi data simulasi. Mengembalikan ringkasan; gagal → semua yang sempat dibuat dihapus lagi. */
    public static function run(): array
    {
        if (self::count() > 0) {
            throw new RuntimeException('Data simulasi sudah ada. Hapus dulu bila ingin mengisi ulang.');
        }
        if (Shift::current()) {
            throw new RuntimeException('Kasir sedang dibuka. Tutup kasir dulu, lalu klik "Isi data simulasi" lagi.');
        }
        self::$rows = [];
        self::$recording = true;
        Event::listen('eloquent.created: *', function (string $event, array $data) {
            if (self::$recording && ($m = $data[0] ?? null)) {
                self::$rows[] = [$m->getTable(), $m->getKey()];
            }
        });
        $prevUser = Auth::user();
        $summary = [];
        try {
            $summary = self::seed();
        } catch (Throwable $e) {
            self::$recording = false;
            Carbon::setTestNow();
            self::store();
            self::purge();
            $prevUser ? Auth::setUser($prevUser) : Auth::forgetUser();
            throw new RuntimeException('Simulasi gagal dan sudah dibersihkan: '.$e->getMessage(), 0, $e);
        } finally {
            self::$recording = false;
            Carbon::setTestNow();
        }
        $prevUser ? Auth::setUser($prevUser) : Auth::forgetUser();
        self::store();
        Setting::putMany(['sim_info' => ['at' => now()->toDateTimeString(), 'summary' => $summary, 'error' => null]]);

        return $summary;
    }

    private static function store(): void
    {
        foreach (array_chunk(self::$rows, 200) as $chunk) {
            DB::table('sim_records')->insert(array_map(fn ($r) => ['tbl' => $r[0], 'row_id' => $r[1]], $chunk));
        }
        self::$rows = [];
    }

    /** Hapus semua data simulasi (urutan terbalik dari pembuatan). */
    public static function purge(): int
    {
        $recs = DB::table('sim_records')->orderByDesc('id')->get();
        $customers = $recs->where('tbl', 'customers')->pluck('row_id')->all();
        if ($customers) {
            DB::table('balance_ledger')->whereIn('customer_id', $customers)->delete();
        }
        $n = 0;
        foreach ($recs as $r) {
            try {
                $n += DB::table($r->tbl)->where('id', $r->row_id)->delete();
            } catch (Throwable $e) {
                Log::warning('Hapus simulasi '.$r->tbl.'#'.$r->row_id.': '.$e->getMessage());
            }
        }
        DB::table('sim_records')->delete();
        Setting::putMany(['sim_info' => ['at' => null, 'summary' => [], 'error' => null, 'purged_at' => now()->toDateTimeString()]]);

        return $n;
    }

    private static function at(string $date, string $time): void
    {
        Carbon::setTestNow(Carbon::parse($date.' '.$time, config('app.timezone')));
    }

    private static function seed(): array
    {
        $start = today()->subDays(self::DAYS);
        self::at($start->toDateString(), '08:00');

        // ---------- master data ----------
        $kasirUser = User::create(['name' => 'Kasir (SIM)', 'email' => 'kasir.sim.'.Str::lower(Str::random(6)).'@mauku.invalid',
            'password' => Hash::make(Str::random(40)), 'role' => 'kasir', 'active' => true]);
        Auth::setUser($kasirUser);
        $cat = TreatmentCategory::create(['name' => 'Simulasi (SIM)', 'sort' => 99]);
        $T = [
            'massage' => Treatment::create(['category_id' => $cat->id, 'name' => 'Body Massage 60 mnt (SIM)', 'division' => 'spa', 'duration_min' => 60, 'price' => 150000, 'home_price' => 185000, 'home_care' => true, 'active' => true]),
            'scrub' => Treatment::create(['category_id' => $cat->id, 'name' => 'Lulur Body Scrub (SIM)', 'division' => 'spa', 'duration_min' => 45, 'price' => 120000, 'home_price' => 150000, 'home_care' => true, 'active' => true]),
            'facial' => Treatment::create(['category_id' => $cat->id, 'name' => 'Facial Glow (SIM)', 'division' => 'spa', 'duration_min' => 60, 'price' => 135000, 'home_care' => false, 'active' => true]),
            'cream' => Treatment::create(['category_id' => $cat->id, 'name' => 'Creambath (SIM)', 'division' => 'salon', 'duration_min' => 60, 'price' => 85000, 'home_care' => false, 'active' => true]),
            'cut' => Treatment::create(['category_id' => $cat->id, 'name' => 'Potong & Blow (SIM)', 'division' => 'salon', 'duration_min' => 45, 'price' => 75000, 'home_care' => false, 'active' => true]),
        ];
        $E = [
            'sari' => Employee::create(['name' => 'Sari (SIM)', 'division' => 'spa', 'position' => 'Terapis', 'is_therapist' => true, 'active' => true, 'sort' => 90]),
            'tika' => Employee::create(['name' => 'Tika (SIM)', 'division' => 'spa', 'position' => 'Terapis', 'is_therapist' => true, 'active' => true, 'sort' => 91]),
            'rani' => Employee::create(['name' => 'Rani (SIM)', 'division' => 'salon', 'position' => 'Kapster', 'is_therapist' => true, 'active' => true, 'sort' => 92]),
            'lia' => Employee::create(['name' => 'Lia (SIM)', 'division' => 'backoffice', 'position' => 'Kasir', 'is_therapist' => false, 'active' => true, 'sort' => 93]),
        ];
        $kasirUser->update(['employee_id' => $E['lia']->id]);
        foreach (['sari', 'tika', 'rani'] as $k) {
            $id = DB::table('commission_rates')->insertGetId(['scope' => 'employee', 'employee_id' => $E[$k]->id, 'rate' => 10,
                'effective_from' => $start->toDateString(), 'created_at' => now(), 'updated_at' => now()]);
            self::$rows[] = ['commission_rates', $id];
        }
        $names = ['Rina', 'Ayu', 'Dewi', 'Maya', 'Sinta', 'Fitri', 'Wulan', 'Nadia', 'Putri', 'Bunga', 'Tari', 'Indah'];
        $C = [];
        foreach ($names as $i => $n) {
            $C[] = ['name' => $n.' (SIM)', 'phone' => '0811000000'.str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT)];
        }
        $expCat = FinanceCategory::where('kind', 'pengeluaran')->orderBy('sort')->value('id');
        RecurringExpense::create(['name' => 'Listrik & air (SIM)', 'category_id' => $expCat, 'amount' => 1250000, 'account' => 'bank', 'day' => 5, 'active' => true]);

        // ---------- 10 hari operasional ----------
        // [jam, pelanggan, layanan, terapis, metode, lokasi]
        $plan = [
            [['10:00', 0, ['massage'], 'sari', 'tunai'], ['13:00', 1, ['cream'], 'rani', 'qris'], ['16:00', 2, ['facial'], 'tika', 'transfer']],
            [['10:30', 3, ['scrub', 'massage'], 'tika', 'transfer'], ['14:00', 4, ['cut'], 'rani', 'tunai'], ['18:00', 5, ['massage'], 'sari', 'qris', 'home']],
            [['11:00', 6, ['facial'], 'sari', 'tunai'], ['15:00', 0, ['cream'], 'rani', 'tunai']],
            [['10:00', 7, ['massage'], 'tika', 'qris'], ['13:30', 8, ['scrub'], 'sari', 'tunai'], ['17:00', 9, ['cut', 'cream'], 'rani', 'transfer']],
            [['12:00', 1, ['massage'], 'sari', 'tunai'], ['16:30', 10, ['facial'], 'tika', 'qris']],
            [['10:00', 2, ['scrub'], 'tika', 'tunai'], ['14:00', 11, ['cream'], 'rani', 'tunai'], ['19:00', 3, ['massage'], 'sari', 'transfer', 'home']],
            [['11:00', 4, ['facial'], 'sari', 'qris'], ['15:00', 5, ['massage', 'scrub'], 'tika', 'tunai']],
            [['10:30', 6, ['cut'], 'rani', 'tunai'], ['13:00', 0, ['massage'], 'sari', 'qris'], ['17:30', 7, ['facial'], 'tika', 'transfer']],
            [['12:00', 8, ['cream'], 'rani', 'tunai'], ['15:30', 9, ['massage'], 'tika', 'tunai']],
            [['10:00', 1, ['scrub'], 'sari', 'qris'], ['14:30', 10, ['massage'], 'tika', 'tunai'], ['18:00', 2, ['facial'], 'sari', 'tunai']],
        ];
        $ratings = [5, 5, 4, 5, 5, 4, 5, 3, 5, 5, 4, 5];
        $comments = [7 => 'Terapisnya ramah, tapi agak telat mulai.', 2 => 'Enak banget, pijatnya pas.'];
        $nNota = 0;
        $nVoid = 0;
        $omzet = 0;
        $ri = 0;
        foreach ($plan as $di => $visits) {
            $date = $start->copy()->addDays($di)->toDateString();
            // absensi: masuk ±09.00 (Tika telat di hari ke-3 & ke-7), pulang ±21.00
            foreach (['sari', 'tika', 'rani', 'lia'] as $k) {
                $in = ($k === 'tika' && in_array($di, [2, 6], true)) ? '09:41' : '08:5'.rand(0, 9);
                Attendance::create(['employee_id' => $E[$k]->id, 'date' => $date, 'check_in' => Carbon::parse($date.' '.$in), 'check_out' => Carbon::parse($date.' 21:0'.rand(0, 9)),
                    'in_method' => 'hp', 'out_method' => 'hp', 'in_distance' => rand(3, 40), 'out_distance' => rand(3, 40)]);
            }
            self::at($date, '08:55');
            Pos::open(300000);
            $shift = Shift::current();
            foreach ($visits as $vi => $v) {
                [$time, $ci, $svc, $ther, $method] = $v;
                $loc = $v[5] ?? 'store';
                self::at($date, '08:00');
                $data = ['date' => $date, 'customer_name' => $C[$ci]['name'], 'customer_phone' => $C[$ci]['phone'], 'location' => $loc, 'notes' => 'Data simulasi',
                    'items' => [], 'address' => $loc === 'home' ? 'Jl. Contoh Simulasi No. '.($ci + 1).', Bekasi' : null];
                $t = Carbon::parse($date.' '.$time);
                foreach ($svc as $s) {
                    $data['items'][] = ['treatment_id' => $T[$s]->id, 'therapist_id' => $E[$ther]->id, 'time' => $t->format('H:i')];
                    $t->addMinutes($T[$s]->duration_min);
                }
                $bk = BookingService::save(null, $data, true);
                $bk->update(['reminded_at' => now()]);
                self::at($date, $time);
                $bk->update(['status' => 'datang']);
                $items = collect($svc)->map(fn ($s) => ['type' => 'service', 'treatment_id' => $T[$s]->id, 'therapist_id' => $E[$ther]->id, 'qty' => 1])->all();
                $note = null;
                if ($di === 4 && $vi === 0) {
                    $items[] = ['type' => 'service', 'treatment_id' => $T['scrub']->id, 'therapist_id' => $E[$ther]->id, 'qty' => 1]; // tambah layanan saat datang
                    $note = 'Tambah lulur saat datang (SIM)';
                }
                if ($di === 6 && $vi === 1) {
                    array_pop($items); // layanan booking tidak dinotakan
                    $note = 'Pelanggan batal lulur, waktu tidak cukup (SIM)';
                }
                self::at($date, $t->format('H:i'));
                $total = Pos::quote(['location' => $loc, 'items' => $items], null, false)['calc']['total'];
                $trx = Pos::checkout(['booking_id' => $bk->id, 'location' => $loc, 'items' => $items, 'notes' => $note ?? '[SIM]',
                    'payments' => [['method' => $method, 'amount' => $total]]], false);
                if ($di === 6 && $vi === 1) {
                    Fraud::log('kurang_layanan', 0, $trx->number.' · tidak dinotakan: '.$T['scrub']->name.' · '.$note, ['transaction_id' => $trx->id, 'booking_id' => $bk->id]);
                }
                $nNota++;
                // survei kepuasan (simulasi jawaban pelanggan; tidak ada pesan terkirim)
                if ($sv = Survey::where('transaction_id', $trx->id)->first()) {
                    $r = $ratings[$ri++ % count($ratings)];
                    foreach ($sv->items as $it) {
                        $it->update(['rating' => $r]);
                    }
                    $sv->update(['status' => 'selesai', 'sent_at' => now()->addHours(2), 'scored_at' => now()->addHours(2)->addMinutes(9),
                        'done_at' => now()->addHours(2)->addMinutes(15), 'min_rating' => $r, 'comment' => $comments[$ri - 1] ?? null, 'error' => null]);
                }
                if ($di === 3 && $vi === 2) {
                    self::at($date, '19:40');
                    Pos::void($trx, 'Salah pilih layanan, dibuat ulang (SIM)');
                    $nVoid++;
                    $items2 = [['type' => 'service', 'treatment_id' => $T['cut']->id, 'therapist_id' => $E[$ther]->id]];
                    $trx2 = Pos::checkout(['customer_name' => $C[$ci]['name'], 'customer_phone' => $C[$ci]['phone'], 'items' => $items2, 'notes' => '[SIM] pengganti nota batal',
                        'payments' => [['method' => 'transfer', 'amount' => Pos::quote(['items' => $items2], null, false)['calc']['total']]]], false);
                    Survey::where('transaction_id', $trx2->id)->update(['status' => 'batal', 'error' => 'Data simulasi']);
                    $bk->update(['status' => 'selesai', 'transaction_id' => $trx2->id]);
                    $nNota++;
                }
            }
            // pelanggan datang tanpa nota (hari ke-9)
            if ($di === 8) {
                self::at($date, '08:00');
                $bk = BookingService::save(null, ['date' => $date, 'customer_name' => $C[11]['name'], 'customer_phone' => $C[11]['phone'], 'location' => 'store', 'notes' => 'Data simulasi',
                    'items' => [['treatment_id' => $T['cream']->id, 'therapist_id' => $E['rani']->id, 'time' => '19:00']]], true);
                self::at($date, '19:00');
                $bk->update(['status' => 'datang', 'reminded_at' => now()]);
            }
            // uang keluar laci
            if (in_array($di, [1, 5, 8], true)) {
                self::at($date, '12:30');
                CashEntry::create(['entry_date' => $date, 'type' => 'pengeluaran', 'category_id' => $expCat, 'account' => 'kas', 'amount' => [1 => 45000, 5 => 120000, 8 => 30000][$di],
                    'description' => [1 => 'Beli galon & tisu (SIM)', 5 => 'Beli handuk 4 pcs (SIM)', 8 => 'Parkir & bensin home care (SIM)'][$di], 'shift_id' => $shift->id, 'created_by' => $kasirUser->id]);
            }
            // tutup kasir (hari ke-4 kurang Rp50.000)
            self::at($date, '21:05');
            $sum = Pos::summary($shift);
            $counted = $sum['expected_cash'] - ($di === 3 ? 50000 : 0);
            $notes = $di === 8 ? 'Indah (SIM) belum bayar, katanya transfer besok' : ($di === 3 ? 'Uang kurang, belum ketemu (SIM)' : null);
            $r = Pos::close($counted, $notes);
            Fraud::onClose($r, $shift->id, $notes);
            $omzet += $sum['total'];
            if ($di === 8) {
                // agar kasir sungguhan tidak terus diingatkan, booking simulasi ini ditutup
                Booking::where('status', 'datang')->whereNull('transaction_id')->where('customer_phone', $C[11]['phone'])->update(['status' => 'batal', 'notes' => 'Data simulasi: datang tanpa nota']);
            }
        }

        // ---------- kasbon & pengeluaran rutin bulan ini ----------
        self::at($start->copy()->addDays(5)->toDateString(), '17:00');
        Payroll::addLoan($E['sari']->id, 500000, 250000, now()->toDateString(), 'kas', 'Kasbon (SIM)');

        // ---------- chat WhatsApp (tidak ada pesan terkirim) ----------
        $chats = [
            [0, [['in', 'Halo kak, besok bisa body massage jam 10?'], ['out', 'Bisa Kak, sudah kami catat jam 10.00 dengan Sari ya 🌿', 'ai'], ['in', 'Oke makasih kak']]],
            [5, [['in', 'Kak home care ke Harapan Indah bisa?'], ['out', 'Bisa Kak, transport gratis area Bekasi. Mau jam berapa?', 'ai'], ['in', 'Jam 6 sore ya']]],
            [9, [['in', 'Kak bayarnya transfer ke mana ya?'], ['out', 'Transfer ke rekening saya aja kak, BRI 0123 0100 1234 567 a.n. Rina, biar cepat', 'hp'], ['in', 'Oke kak']]],
        ];
        foreach ($chats as $ci => [$c, $msgs]) {
            self::at($start->copy()->addDays(7 + $ci % 3)->toDateString(), '09:10');
            $conv = WaConversation::create(['phone' => '62'.substr($C[$c]['phone'], 1), 'name' => $C[$c]['name'], 'ai_paused' => false, 'last_in_at' => now(), 'last_msg_at' => now()]);
            foreach ($msgs as $mi => $m) {
                self::at(now()->toDateString(), now()->copy()->addMinutes(3)->format('H:i'));
                WaMessage::create(['conversation_id' => $conv->id, 'direction' => $m[0], 'sender' => $m[0] === 'in' ? 'pelanggan' : $m[2], 'text' => $m[1],
                    'type' => 'text', 'status' => $m[0] === 'in' ? null : 'terkirim', 'created_at' => now()]);
            }
        }

        return ['days' => self::DAYS, 'nota' => $nNota, 'void' => $nVoid, 'omzet' => $omzet, 'customers' => count($C), 'employees' => count($E)];
    }
}
