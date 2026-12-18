<?php

namespace App\Services\Erp;

use App\Models\Attendance as Row;
use App\Models\Employee;
use App\Models\ScheduleOverride;
use App\Models\Setting;
use Carbon\Carbon;
use RuntimeException;

/**
 * Absensi: hanya dari HP karyawan sendiri (akun terhubung ke data karyawan). Lupa absen → admin "Koreksi absen".
 * Toleransi terlambat 15 menit. Hari sebelum absen pertama tercatat tidak dianggap "tidak hadir".
 */
class Attendance
{
    public const TOLERANCE = 15;

    private static ?string $since = null;

    private static function min(?string $hhmm): int
    {
        [$h, $m] = array_map('intval', explode(':', (string) $hhmm) + [0, 0]);

        return $h * 60 + $m;
    }

    public static function trackingSince(): string
    {
        return self::$since ??= (string) (Row::min('date') ? Carbon::parse(Row::min('date'))->toDateString() : today()->toDateString());
    }

    public static function row(int $employeeId, string $date): ?Row
    {
        return Row::where('employee_id', $employeeId)->whereDate('date', $date)->first();
    }

    /** Status satu karyawan pada satu tanggal. */
    public static function day(int $employeeId, string $date, ?Carbon $now = null): array
    {
        $now ??= now();
        $sc = Schedule::for($employeeId, $date);
        $att = self::row($employeeId, $date);
        $out = ['date' => $date, 'schedule' => $sc, 'att' => $att, 'in' => $att?->check_in?->format('H:i'), 'out' => $att?->check_out?->format('H:i'), 'late' => 0, 'early' => 0];
        $today = $now->toDateString();
        $nowMin = $now->hour * 60 + $now->minute;

        if ($att?->check_in) {
            if ($sc['off']) {
                return $out + ['status' => 'hadir_libur', 'label' => 'Masuk di hari libur'];
            }
            $late = self::min($out['in']) - self::min($sc['start']);
            $out['late'] = $late > self::TOLERANCE ? $late : 0;
            if ($out['out'] && self::min($out['out']) < self::min($sc['end'])) {
                $out['early'] = self::min($sc['end']) - self::min($out['out']);
            }

            return $out + ($out['late'] ? ['status' => 'terlambat', 'label' => 'Terlambat '.$out['late'].' mnt'] : ['status' => 'hadir', 'label' => 'Hadir']);
        }
        if ($sc['off']) {
            return $out + ['status' => $sc['reason'], 'label' => ScheduleOverride::TYPES[$sc['reason']] ?? 'Libur'];
        }
        if ($date < self::trackingSince()) {
            return $out + ['status' => 'tidak_tercatat', 'label' => 'Belum ada absensi'];
        }
        if ($date > $today) {
            return $out + ['status' => 'terjadwal', 'label' => 'Terjadwal'];
        }
        if ($date === $today && $nowMin < self::min($sc['start']) + self::TOLERANCE) {
            return $out + ['status' => 'belum', 'label' => 'Belum absen'];
        }
        if ($date === $today && $nowMin < self::min($sc['end'])) {
            return $out + ['status' => 'belum_terlambat', 'label' => 'Belum absen (terlambat)'];
        }

        return $out + ['status' => 'alpha', 'label' => 'Tidak hadir'];
    }

    /** Absen masuk / pulang dari HP sendiri. */
    /**
     * Absen dari HP hanya di salon (bila diaktifkan): jarak HP ke titik salon ≤ radius (+ ketepatan GPS, maks 100 m).
     *
     * @return int|null jarak dalam meter (null = tidak dicek)
     */
    public static function place(Employee $e, ?float $lat, ?float $lng, ?float $accuracy): ?int
    {
        $sLat = Setting::get('erp_att_lat');
        $sLng = Setting::get('erp_att_lng');
        if (! Setting::get('erp_att_geo') || ! is_numeric($sLat) || ! is_numeric($sLng) || $e->att_anywhere) {
            return null;
        }
        if ($lat === null || $lng === null) {
            throw new RuntimeException('Lokasi HP tidak terbaca. Nyalakan GPS/lokasi dan izinkan browser membaca lokasi, lalu coba lagi.');
        }
        $r = 6371000;
        $dLat = deg2rad($lat - (float) $sLat);
        $dLng = deg2rad($lng - (float) $sLng);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad((float) $sLat)) * cos(deg2rad($lat)) * sin($dLng / 2) ** 2;
        $dist = (int) round(2 * $r * asin(min(1, sqrt($a))));
        $max = max(30, (int) (Setting::get('erp_att_radius') ?: 100));
        if ($dist - min(100, max(0, (int) $accuracy)) > $max) {
            throw new RuntimeException('Anda di luar salon (± '.number_format($dist, 0, ',', '.').' m dari salon). Absen hanya bisa di salon. Bila sudah di salon, tunggu GPS lebih tepat lalu coba lagi, atau minta admin koreksi.');
        }

        return min(65535, $dist);
    }

    public static function clock(Employee $e, string $action, ?int $distance = null): Row
    {
        $today = today()->toDateString();
        $att = self::row($e->id, $today);
        if ($action === 'in') {
            if ($att?->check_in) {
                throw new RuntimeException('Anda sudah absen masuk jam '.$att->check_in->format('H:i').'.');
            }
            self::$since = null;

            return Row::updateOrCreate(['employee_id' => $e->id, 'date' => $today], ['check_in' => now(), 'in_method' => 'hp', 'in_distance' => $distance]);
        }
        if (! $att?->check_in) {
            throw new RuntimeException('Anda belum absen masuk hari ini.');
        }
        if ($att->check_out) {
            throw new RuntimeException('Anda sudah absen pulang jam '.$att->check_out->format('H:i').'.');
        }
        $att->update(['check_out' => now(), 'out_method' => 'hp', 'out_distance' => $distance]);

        return $att;
    }

    /** Koreksi absen oleh admin (lupa absen / HP bermasalah), wajib alasan. */
    public static function correct(int $employeeId, string $date, ?string $in, ?string $out, string $notes): Row
    {
        $date = Carbon::parse($date)->toDateString();
        if ($date > today()->toDateString()) {
            throw new RuntimeException('Tanggal tidak boleh di masa depan.');
        }
        if (trim($notes) === '') {
            throw new RuntimeException('Isi alasan koreksi.');
        }
        if ($out && ! $in) {
            throw new RuntimeException('Isi jam masuk terlebih dahulu.');
        }
        if ($in && $out && $out <= $in) {
            throw new RuntimeException('Jam pulang harus setelah jam masuk.');
        }
        $old = self::row($employeeId, $date);
        $cin = $in ? Carbon::parse($date.' '.$in) : null;
        $cout = $out ? Carbon::parse($date.' '.$out) : null;
        self::$since = null;

        return Row::updateOrCreate(['employee_id' => $employeeId, 'date' => $date], [
            'check_in' => $cin, 'check_out' => $cout,
            'in_method' => $cin && $old?->check_in?->format('H:i') === $in ? $old->in_method : ($cin ? 'koreksi' : null),
            'out_method' => $cout && $old?->check_out?->format('H:i') === $out ? $old->out_method : ($cout ? 'koreksi' : null),
            'notes' => mb_substr($notes, 0, 200), 'corrected_by' => auth()->id(),
        ]);
    }

    /** Rekap periode per karyawan. */
    public static function summary(int $employeeId, string $from, string $to): array
    {
        $r = ['work_days' => 0, 'present' => 0, 'late' => 0, 'late_min' => 0, 'absent' => 0, 'leave' => 0, 'days' => []];
        for ($d = Carbon::parse($from); $d->toDateString() <= $to; $d->addDay()) {
            $x = self::day($employeeId, $d->toDateString());
            $r['days'][] = $x;
            if (! $x['schedule']['off']) {
                $r['work_days']++;
            }
            if (in_array($x['status'], ['hadir', 'terlambat', 'hadir_libur', 'tidak_tercatat'], true)) {
                $r['present']++;
            }
            if ($x['status'] === 'terlambat') {
                $r['late']++;
                $r['late_min'] += $x['late'];
            }
            if ($x['status'] === 'alpha') {
                $r['absent']++;
            }
            if (in_array($x['status'], ['cuti', 'izin', 'sakit'], true)) {
                $r['leave']++;
            }
        }

        return $r;
    }
}
