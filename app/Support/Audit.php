<?php

namespace App\Support;

use App\Models;
use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Throwable;

/**
 * Riwayat perubahan: dicatat otomatis setiap ada yang login menambah / mengubah / menghapus data penting.
 * Data dari pengunjung website atau proses otomatis (tanpa login) tidak dicatat.
 */
class Audit
{
    /** Model => [nama jenis data, catat saat dibuat?, hanya kolom ini (kosong = semua)] */
    public const MODELS = [
        Models\Treatment::class => ['Layanan', true, []],
        Models\TreatmentCategory::class => ['Kategori layanan', true, []],
        Models\Customer::class => ['Pelanggan', true, []],
        Models\Employee::class => ['Karyawan', true, []],
        Models\WorkSchedule::class => ['Jadwal kerja', false, []],
        Models\ScheduleOverride::class => ['Libur / cuti', true, []],
        Models\Booking::class => ['Booking', true, []],
        Models\Transaction::class => ['Nota', false, ['status', 'void_reason', 'customer_id', 'customer_name', 'notes']],
        Models\Shift::class => ['Buka / tutup kasir', false, []],
        Models\Promo::class => ['Promo', true, []],
        Models\Package::class => ['Paket', true, []],
        Models\MembershipTier::class => ['Member', true, []],
        Models\GiftVoucher::class => ['Voucher hadiah', true, []],
        Models\Attendance::class => ['Absensi', true, []],
        Models\EmployeeLoan::class => ['Kasbon', true, []],
        Models\PayrollRun::class => ['Penggajian', true, []],
        Models\PayrollSlip::class => ['Slip gaji', false, []],
        Models\CashEntry::class => ['Uang masuk / keluar', true, []],
        Models\FinanceCategory::class => ['Kategori keuangan', true, []],
        Models\Material::class => ['Bahan', true, []],
        Models\User::class => ['Akun login', true, []],
        Models\Setting::class => ['Pengaturan', true, []],
    ];

    /** Kolom yang tidak perlu dicatat. */
    private const SKIP = ['id', 'created_at', 'updated_at', 'remember_token', 'reminded_at', 'admin_theme'];

    /** Pengaturan yang ditulis sistem sendiri (bukan perubahan oleh orang). */
    private const SYSTEM_SETTINGS = ['backup_last_daily', 'backup_r2_last', 'gads_feed_token'];

    public const FIELDS = [
        'name' => 'Nama', 'price' => 'Harga di Outlet', 'home_price' => 'Harga Home Care', 'duration' => 'Durasi', 'status' => 'Status',
        'phone' => 'No. HP', 'address' => 'Alamat', 'notes' => 'Catatan', 'void_reason' => 'Alasan batal', 'active' => 'Aktif',
        'is_active' => 'Aktif', 'role' => 'Peran', 'date' => 'Tanggal', 'amount' => 'Nominal', 'base_salary' => 'Gaji pokok',
        'allowance' => 'Tunjangan', 'meal_allowance' => 'Uang makan', 'check_in' => 'Jam masuk', 'check_out' => 'Jam pulang',
        'type' => 'Jenis', 'value' => 'Isi', 'customer_name' => 'Nama pelanggan', 'discount_value' => 'Nilai diskon',
        'bonus' => 'Bonus', 'deduction' => 'Potongan', 'net' => 'Gaji bersih', 'paid_at' => 'Dibayar', 'start_time' => 'Jam mulai',
        'end_time' => 'Jam selesai', 'entry_date' => 'Tanggal', 'email' => 'Email', 'password' => 'Kata sandi',
        'rate' => 'Persen', 'in_method' => 'Cara absen masuk', 'out_method' => 'Cara absen pulang', 'division' => 'Divisi',
        'employee_id' => 'ID karyawan', 'customer_id' => 'ID pelanggan', 'category_id' => 'ID kategori', 'home_care' => 'Bisa home care',
        'number' => 'No. nota', 'total' => 'Total', 'account' => 'Akun', 'description' => 'Deskripsi', 'code' => 'Kode',
    ];

    public static function register(): void
    {
        foreach (self::MODELS as $class => [$name, $onCreate]) {
            if ($onCreate) {
                $class::created(fn (Model $m) => self::record('buat', $m));
            }
            $class::updated(fn (Model $m) => self::record('ubah', $m));
            $class::deleted(fn (Model $m) => self::record('hapus', $m));
        }
    }

    private static function record(string $action, Model $m): void
    {
        try {
            $user = auth()->user();
            if (! $user) {
                return;
            }
            [$name, , $only] = self::MODELS[$m::class];
            if ($m instanceof Models\Setting && in_array($m->key, self::SYSTEM_SETTINGS, true)) {
                return;
            }
            // absen masuk / pulang oleh karyawan sendiri bukan "perubahan"; yang dicatat koreksi oleh orang lain
            if ($m instanceof Models\Attendance && $action !== 'hapus' && $user->employee_id && $user->employee_id === $m->employee_id) {
                return;
            }

            $changes = [];
            if ($action === 'ubah') {
                foreach ($m->getChanges() as $k => $new) {
                    if (in_array($k, self::SKIP, true) || ($only && ! in_array($k, $only, true))) {
                        continue;
                    }
                    $changes[$k] = [self::value($m, $k, $m->getOriginal($k)), self::value($m, $k, $m->getAttribute($k))];
                }
                if (! $changes) {
                    return;
                }
            } else {
                // data baru / data yang dihapus: simpan isinya agar bisa dilihat kembali
                foreach ($m->getAttributes() as $k => $v) {
                    if (! in_array($k, self::SKIP, true) && $k !== 'key' && $v !== null && $v !== '') {
                        $val = self::value($m, $k, $m->getAttribute($k));
                        $changes[$k] = $action === 'buat' ? [null, $val] : [$val, null];
                    }
                }
            }

            ActivityLog::create([
                'user_id' => $user->id, 'user_name' => mb_substr((string) $user->name, 0, 120),
                'action' => $action, 'subject' => $name, 'subject_id' => $m->getKey(),
                'label' => mb_substr(self::label($m), 0, 190), 'changes' => $changes ?: null,
            ]);
            if (random_int(1, 200) === 1) {
                ActivityLog::query()->where('created_at', '<', now()->subYear())->delete(); // simpan 1 tahun
            }
        } catch (Throwable $e) {
            report($e); // riwayat gagal dicatat tidak boleh menggagalkan pekerjaan kasir
        }
    }

    /** Rahasia (kata sandi, token, API key) tidak pernah ditulis isinya. */
    private static function secret(Model $m, string $k): bool
    {
        $name = $m instanceof Models\Setting && $k === 'value' ? (string) $m->key : $k;

        return (bool) preg_match('/password|secret|token|api_key|_key$|key_id|app_authentication/i', $name);
    }

    private static function value(Model $m, string $k, mixed $v): mixed
    {
        if (self::secret($m, $k)) {
            return $v === null || $v === '' ? null : '••• (rahasia)';
        }
        if ($v instanceof \DateTimeInterface) {
            return $v->format('Y-m-d H:i');
        }
        if (is_array($v) || is_object($v)) {
            $v = json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        return is_string($v) ? mb_strimwidth($v, 0, 300, '…') : $v;
    }

    private static function label(Model $m): string
    {
        return match (true) {
            $m instanceof Models\Setting => (string) $m->key,
            $m instanceof Models\Transaction => $m->number.' · '.$m->customer_name,
            $m instanceof Models\Booking => $m->customer_name.' · '.$m->date?->translatedFormat('d M Y'),
            $m instanceof Models\WorkSchedule => (Models\Employee::find($m->employee_id)?->name ?? 'Karyawan').' · '.(['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'][$m->weekday] ?? ''),
            $m instanceof Models\PayrollRun => $m->label(),
            $m instanceof Models\Attendance, $m instanceof Models\ScheduleOverride, $m instanceof Models\EmployeeLoan => ($m->employee?->name ?? 'Karyawan').' · '.($m->date?->translatedFormat('d M Y') ?? ''),
            $m instanceof Models\PayrollSlip => $m->employee_name,
            $m instanceof Models\CashEntry => ($m->entry_date?->translatedFormat('d M Y') ?? '').' · Rp '.number_format((int) $m->amount, 0, ',', '.'),
            default => (string) ($m->name ?? $m->title ?? $m->code ?? '#'.$m->getKey()),
        };
    }

    /** Catatan manual untuk perubahan yang tidak lewat model (mis. persen komisi). */
    public static function note(string $action, string $subject, string $label, array $changes = []): void
    {
        if (! $u = auth()->user()) {
            return;
        }
        try {
            ActivityLog::create(['user_id' => $u->id, 'user_name' => $u->name, 'action' => $action, 'subject' => $subject,
                'label' => mb_substr($label, 0, 190), 'changes' => $changes ?: null]);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
