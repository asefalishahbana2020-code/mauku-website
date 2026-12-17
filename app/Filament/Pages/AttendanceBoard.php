<?php

namespace App\Filament\Pages;

use App\Models\Employee;
use App\Models\ScheduleOverride;
use App\Services\Erp\Attendance;
use App\Support\Erp;
use App\Support\RoleGate;
use BackedEnum;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;
use RuntimeException;

/** Absensi hari ini, koreksi absen, libur / cuti / izin per tanggal, rekap periode. */
class AttendanceBoard extends Page
{
    use RoleGate;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?string $navigationLabel = 'Absensi & jadwal';

    protected static ?string $title = 'Absensi & jadwal karyawan';

    protected static string|\UnitEnum|null $navigationGroup = Erp::G_STAFF;

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'erp/absensi';

    protected string $view = 'filament.pages.attendance-board';

    #[Url]
    public ?string $from = null;

    #[Url]
    public ?string $to = null;

    public function mount(): void
    {
        $this->from ??= today()->startOfMonth()->toDateString();
        $this->to ??= today()->toDateString();
    }

    public function range(): array
    {
        $from = $this->from ? Carbon::parse($this->from) : today()->startOfMonth();
        $to = $this->to ? Carbon::parse($this->to) : today();

        return $from->gt($to) ? [$to, $from] : [$from, $to];
    }

    public function employees()
    {
        return Employee::where('active', true)->orderByRaw("CASE division WHEN 'salon' THEN 0 WHEN 'spa' THEN 1 ELSE 2 END")->orderBy('sort')->orderBy('name')->get();
    }

    public function todayRows(): array
    {
        return $this->employees()->map(fn ($e) => ['e' => $e] + Attendance::day($e->id, today()->toDateString()))->all();
    }

    public function recap(): array
    {
        [$f, $t] = $this->range();
        $to = min($t->toDateString(), today()->toDateString());

        return $this->employees()->map(fn ($e) => ['e' => $e] + Attendance::summary($e->id, $f->toDateString(), $to))->all();
    }

    public function overrides()
    {
        return ScheduleOverride::with('employee')->whereDate('date', '>=', today()->subDays(7))->orderBy('date')->limit(60)->get();
    }

    private function employeeSelect(): Select
    {
        return Select::make('employee_id')->label('Karyawan')->required()->native(false)->searchable()
            ->options(fn () => Employee::where('active', true)->orderBy('name')->pluck('name', 'id'));
    }

    public function correctAction(): Action
    {
        return Action::make('correct')->label('Koreksi absen')->icon(Heroicon::OutlinedPencilSquare)->color('gray')
            ->modalHeading('Koreksi absen')->modalDescription('Untuk karyawan yang lupa absen atau HP-nya bermasalah. Alasan wajib diisi dan tercatat.')
            ->modalSubmitActionLabel('Simpan koreksi')
            ->fillForm(function (array $arguments) {
                $a = isset($arguments['employee']) ? Attendance::row($arguments['employee'], today()->toDateString()) : null;

                return ['employee_id' => $arguments['employee'] ?? null, 'date' => today()->toDateString(),
                    'check_in' => $a?->check_in?->format('H:i'), 'check_out' => $a?->check_out?->format('H:i')];
            })
            ->schema([
                $this->employeeSelect(),
                DatePicker::make('date')->label('Tanggal')->required()->native(false)->maxDate(today())->displayFormat('d M Y'),
                TextInput::make('check_in')->label('Jam masuk')->type('time'),
                TextInput::make('check_out')->label('Jam pulang')->type('time'),
                TextInput::make('notes')->label('Alasan koreksi')->required()->maxLength(200)->placeholder('mis. lupa absen, HP mati'),
            ])
            ->action(function (array $data, Action $action) {
                try {
                    Attendance::correct((int) $data['employee_id'], $data['date'], $data['check_in'] ? substr($data['check_in'], 0, 5) : null,
                        $data['check_out'] ? substr($data['check_out'], 0, 5) : null, $data['notes']);
                } catch (RuntimeException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                    $action->halt();
                }
                Notification::make()->success()->title('Absen dikoreksi')->send();
            });
    }

    public function leaveAction(): Action
    {
        return Action::make('leave')->label('Libur / cuti / izin')->icon(Heroicon::OutlinedCalendarDays)
            ->modalHeading('Atur libur, cuti, izin, sakit, atau jam khusus')->modalSubmitActionLabel('Simpan')
            ->schema([
                $this->employeeSelect(),
                Select::make('type')->label('Jenis')->options(ScheduleOverride::TYPES)->default('libur')->required()->native(false)->live(),
                DatePicker::make('from')->label('Dari tanggal')->required()->native(false)->default(today())->displayFormat('d M Y'),
                DatePicker::make('to')->label('Sampai tanggal')->native(false)->displayFormat('d M Y')->helperText('Kosongkan bila hanya 1 hari.'),
                TextInput::make('start')->label('Jam masuk')->type('time')->visible(fn (Get $get) => $get('type') === 'masuk')->required(fn (Get $get) => $get('type') === 'masuk'),
                TextInput::make('end')->label('Jam pulang')->type('time')->visible(fn (Get $get) => $get('type') === 'masuk')->required(fn (Get $get) => $get('type') === 'masuk'),
                TextInput::make('notes')->label('Catatan')->maxLength(200),
            ])
            ->action(function (array $data, Action $action) {
                $f = Carbon::parse($data['from']);
                $t = $data['to'] ? Carbon::parse($data['to']) : $f->copy();
                $masuk = $data['type'] === 'masuk';
                if ($t->lt($f) || $f->diffInDays($t) > 60) {
                    Notification::make()->danger()->title('Rentang tanggal tidak valid (maks. 60 hari).')->send();
                    $action->halt();
                }
                if ($masuk && substr($data['end'], 0, 5) <= substr($data['start'], 0, 5)) {
                    Notification::make()->danger()->title('Jam pulang harus setelah jam masuk.')->send();
                    $action->halt();
                }
                for ($d = $f->copy(); $d->lte($t); $d->addDay()) {
                    ScheduleOverride::where('employee_id', $data['employee_id'])->whereDate('date', $d)->delete();
                    ScheduleOverride::create(['employee_id' => $data['employee_id'], 'date' => $d->toDateString(), 'type' => $data['type'],
                        'start_time' => $masuk ? substr($data['start'], 0, 5) : null, 'end_time' => $masuk ? substr($data['end'], 0, 5) : null, 'notes' => $data['notes'] ?: null]);
                }
                Notification::make()->success()->title('Jadwal khusus disimpan')->send();
            });
    }

    public function deleteOverrideAction(): Action
    {
        return Action::make('deleteOverride')->label('Hapus')->link()->color('danger')->requiresConfirmation()
            ->modalHeading('Hapus jadwal khusus ini?')->modalDescription('Hari itu kembali mengikuti jadwal mingguan.')
            ->action(fn (array $arguments) => ScheduleOverride::whereKey($arguments['id'])->delete());
    }

    protected function getHeaderActions(): array
    {
        return [$this->leaveAction(), $this->correctAction()];
    }
}
