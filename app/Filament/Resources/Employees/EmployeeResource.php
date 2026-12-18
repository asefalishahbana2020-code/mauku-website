<?php

namespace App\Filament\Resources\Employees;

use App\Filament\Resources\Employees\Pages\ManageEmployees;
use App\Models\Employee;
use App\Models\WorkSchedule;
use App\Services\Erp\Payroll;
use App\Services\Erp\Schedule;
use App\Support\Erp;
use App\Support\RoleGate;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class EmployeeResource extends Resource
{
    use RoleGate;

    protected static ?string $model = Employee::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static ?string $modelLabel = 'karyawan';

    protected static ?string $pluralModelLabel = 'Karyawan & terapis';

    protected static ?string $navigationLabel = 'Karyawan & terapis';

    protected static string|\UnitEnum|null $navigationGroup = Erp::G_STAFF;

    protected static ?string $slug = 'erp/karyawan';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->label('Nama panggilan')->required()->maxLength(80),
            TextInput::make('phone')->label('No. HP')->tel()->maxLength(20),
            TextInput::make('nik')->label('NIK (Nomor Induk Karyawan)')->maxLength(30)->placeholder('mis. MK-001')
                ->unique(ignoreRecord: true)->validationMessages(['unique' => 'NIK ini sudah dipakai karyawan lain.']),
            DatePicker::make('joined_at')->label('Tanggal masuk')->native(false)->displayFormat('d M Y')->maxDate(today()),
            Select::make('division')->label('Divisi')->options(Erp::DIVISIONS)->default('spa')->required()->native(false)
                ->helperText('Backoffice tidak dapat komisi standar.'),
            TextInput::make('position')->label('Jabatan')->maxLength(40)->placeholder('mis. Terapis spa, Hair stylist, Kasir'),
            Toggle::make('is_therapist')->label('Melayani pelanggan (muncul di booking)')->default(true),
            Toggle::make('active')->label('Masih bekerja')->default(true),
            Toggle::make('att_anywhere')->label('Boleh absen dari luar salon')->helperText('Mis. terapis khusus home care. Berlaku bila "Absen hanya di lokasi salon" dinyalakan.'),
            ColorPicker::make('color')->label('Warna di kalender'),
            Section::make('Gaji')->description('Dipakai menu Penggajian. Kosongkan bila tidak digaji (mis. hanya komisi).')->columns(4)->columnSpanFull()->collapsible()->schema([
                Select::make('salary_type')->label('Jenis gaji')->options(['bulanan' => 'Bulanan', 'harian' => 'Harian (× hari hadir)', 'persen' => 'Persentase (% dari omzet)'])
                    ->default('bulanan')->native(false)->required()->live(),
                TextInput::make('base_salary')->label(fn (Get $get) => $get('salary_type') === 'harian' ? 'Tarif per hari (Rp)' : 'Gaji pokok (Rp)')->numeric()->minValue(0)->default(0)
                    ->visible(fn (Get $get) => $get('salary_type') !== 'persen'),
                TextInput::make('salary_pct')->label('Persentase')->numeric()->minValue(0)->maxValue(100)->step(0.5)->suffix('%')
                    ->required(fn (Get $get) => $get('salary_type') === 'persen')->visible(fn (Get $get) => $get('salary_type') === 'persen'),
                Select::make('salary_pct_base')->label('Dihitung dari')->options(Payroll::PCT_BASES)->default('sendiri')->native(false)->columnSpan(2)
                    ->visible(fn (Get $get) => $get('salary_type') === 'persen')
                    ->helperText('Omzet = harga layanan di nota lunas dalam periode gaji. Bila juga diberi komisi di menu Komisi, keduanya dibayar; atur komisinya 0% bila tidak ingin dobel.'),
                TextInput::make('allowance')->label('Tunjangan / bulan (Rp)')->numeric()->minValue(0)->default(0),
                TextInput::make('meal_allowance')->label('Uang makan / hari hadir (Rp)')->numeric()->minValue(0)->default(0),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort')->defaultSort('sort')
            ->reorderRecordsTriggerAction(fn ($action, bool $isReordering) => $action->button()->label($isReordering ? 'Selesai mengurutkan' : 'Ubah urutan'))
            ->columns([
                ColorColumn::make('color')->label(''),
                TextColumn::make('name')->label('Nama')->weight('bold')->searchable()->description(fn (Employee $r) => $r->position),
                TextColumn::make('division')->label('Divisi')->badge()->formatStateUsing(fn ($state) => Erp::DIVISIONS[$state] ?? $state)
                    ->color(fn ($state) => match ($state) {
                        'spa' => 'success', 'salon' => 'warning', default => 'gray'
                    }),
                TextColumn::make('phone')->label('HP')->placeholder('–'),
                TextColumn::make('nik')->label('NIK')->placeholder('–')->searchable(),
                TextColumn::make('joined_at')->label('Masuk')->date('d M Y')->placeholder('–')->sortable(),
                TextColumn::make('is_therapist')->label('Melayani')->formatStateUsing(fn ($state) => $state ? 'Ya' : '–'),
                ToggleColumn::make('active')->label('Aktif'),
            ])
            ->filters([SelectFilter::make('division')->label('Divisi')->options(Erp::DIVISIONS)])
            ->recordActions([self::scheduleAction(), EditAction::make(), DeleteAction::make()])
            ->emptyStateHeading('Belum ada karyawan');
    }

    public const DAYS = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 0 => 'Minggu'];

    /** Jadwal kerja mingguan. Kosong = ikut jam buka salon setiap hari. */
    public static function scheduleAction(): Action
    {
        return Action::make('schedule')->label('Jadwal')->icon(Heroicon::OutlinedCalendarDays)->color('gray')
            ->modalHeading(fn (Employee $r) => 'Jadwal kerja mingguan · '.$r->name)
            ->modalDescription('Ini pola dasar tiap minggu. Tukar shift / libur / cuti per tanggal diatur di menu Buat jadwal kerja.')
            ->modalSubmitActionLabel('Simpan jadwal')
            ->fillForm(function (Employee $r) {
                $rows = WorkSchedule::where('employee_id', $r->id)->get()->keyBy('weekday');
                [$start, $end] = Schedule::standard();
                $d = [];
                foreach (self::DAYS as $n => $label) {
                    $w = $rows[$n] ?? null;
                    $d['d'.$n] = ['on' => $w ? ! $w->is_off : true, 'start' => $w?->start_time ?: $start, 'end' => $w?->end_time ?: $end];
                }

                return $d;
            })
            ->schema(collect(self::DAYS)->map(fn ($label, $n) => Grid::make(3)->statePath('d'.$n)->schema([
                Toggle::make('on')->label($label)->inline(false)->live(),
                TextInput::make('start')->label('Masuk')->type('time')->required(fn (Get $get) => $get('on'))->visible(fn (Get $get) => $get('on')),
                TextInput::make('end')->label('Pulang')->type('time')->required(fn (Get $get) => $get('on'))->visible(fn (Get $get) => $get('on')),
            ]))->values()->all())
            ->action(function (Employee $record, array $data) {
                foreach (self::DAYS as $n => $label) {
                    $x = $data['d'.$n] ?? [];
                    $on = (bool) ($x['on'] ?? false);
                    if ($on && substr((string) $x['end'], 0, 5) <= substr((string) $x['start'], 0, 5)) {
                        Notification::make()->danger()->title("Jam pulang hari $label harus setelah jam masuk.")->send();

                        return;
                    }
                }
                foreach (self::DAYS as $n => $label) {
                    $x = $data['d'.$n] ?? [];
                    $on = (bool) ($x['on'] ?? false);
                    WorkSchedule::updateOrCreate(['employee_id' => $record->id, 'weekday' => $n], [
                        'is_off' => ! $on, 'start_time' => $on ? substr((string) $x['start'], 0, 5) : null, 'end_time' => $on ? substr((string) $x['end'], 0, 5) : null,
                    ]);
                }
                Notification::make()->success()->title('Jadwal '.$record->name.' disimpan')->send();
            });
    }

    public static function importRow(array $r): bool
    {
        if (($r['nama'] ?? '') === '' || Employee::where('name', $r['nama'])->exists()) {
            return false;
        }
        $div = strtolower($r['divisi'] ?? '');
        Employee::create([
            'name' => $r['nama'], 'phone' => ($r['hp'] ?? '') ?: null, 'position' => ($r['jabatan'] ?? '') ?: null,
            'division' => array_key_exists($div, Erp::DIVISIONS) ? $div : 'spa',
            'is_therapist' => ! in_array(strtolower($r['terapis'] ?? 'ya'), ['tidak', 'no', '0', 'n'], true),
        ]);

        return true;
    }

    public static function getPages(): array
    {
        return ['index' => ManageEmployees::route('/')];
    }
}
