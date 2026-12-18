<?php

namespace App\Services\Erp;

use App\Models\Employee;
use App\Models\ScheduleOverride;
use App\Models\Setting;
use App\Models\WorkSchedule;
use Carbon\Carbon;

/** Jadwal kerja: pengecualian per tanggal > jadwal mingguan > jam buka salon. */
class Schedule
{
    public static function open(): string
    {
        return substr((string) (Setting::get('erp_open') ?: '09:00'), 0, 5); // bisa tersimpan "09:00:00"
    }

    public static function close(): string
    {
        return substr((string) (Setting::get('erp_close') ?: '21:00'), 0, 5);
    }

    /** Pilihan shift di Buat jadwal kerja: [['name' => 'Pagi', 'start' => '09:00', 'end' => '17:00'], …]. */
    public static function shifts(): array
    {
        return collect((array) Setting::get('erp_shifts', []))
            ->filter(fn ($s) => is_array($s) && ($s['name'] ?? '') !== '' && preg_match('/^\d\d:\d\d$/', (string) ($s['start'] ?? '')) && preg_match('/^\d\d:\d\d$/', (string) ($s['end'] ?? '')))
            ->values()->all();
    }

    /** Jam kerja standar (karyawan tanpa jadwal mingguan): shift pertama di daftar shift, atau jam buka salon. */
    public static function standard(): array
    {
        $s = self::shifts()[0] ?? null;

        return $s ? [$s['start'], $s['end']] : [self::open(), self::close()];
    }

    /** @return array{off: bool, reason?: string, start?: string, end?: string, source: string} */
    public static function for(int $employeeId, string $date): array
    {
        $o = ScheduleOverride::where('employee_id', $employeeId)->whereDate('date', $date)->latest('id')->first();
        if ($o) {
            return $o->type === 'masuk'
                ? ['off' => false, 'start' => $o->start_time, 'end' => $o->end_time, 'source' => 'khusus']
                : ['off' => true, 'reason' => $o->type, 'source' => 'khusus'];
        }
        $rows = WorkSchedule::where('employee_id', $employeeId)->get();
        if ($rows->isEmpty()) {
            [$start, $end] = self::standard();

            return ['off' => false, 'start' => $start, 'end' => $end, 'source' => 'standar'];
        }
        $w = $rows->firstWhere('weekday', Carbon::parse($date)->dayOfWeek);
        if (! $w || $w->is_off) {
            return ['off' => true, 'reason' => 'libur', 'source' => 'mingguan'];
        }

        return ['off' => false, 'start' => $w->start_time, 'end' => $w->end_time, 'source' => 'mingguan'];
    }

    /** Pesan bila terapis tidak bekerja di jam itu; null bila aman. */
    public static function problem(Employee $e, Carbon $start, Carbon $end): ?string
    {
        $sc = self::for($e->id, $start->toDateString());
        if ($sc['off']) {
            return $e->name.' '.strtolower(ScheduleOverride::TYPES[$sc['reason']] ?? 'libur').' pada '.$start->translatedFormat('d M');
        }
        if ($start->format('H:i') < $sc['start'] || $end->format('H:i') > $sc['end']) {
            return $e->name.' bekerja jam '.$sc['start'].'–'.$sc['end'].' (booking '.$start->format('H:i').'–'.$end->format('H:i').')';
        }

        return null;
    }
}
