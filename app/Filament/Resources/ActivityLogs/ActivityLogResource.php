<?php

namespace App\Filament\Resources\ActivityLogs;

use App\Filament\Resources\ActivityLogs\Pages\ManageActivityLogs;
use App\Models\ActivityLog;
use App\Support\Audit;
use App\Support\RoleGate;
use BackedEnum;
use Carbon\Carbon;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

/** Riwayat perubahan (khusus Owner): siapa menambah / mengubah / menghapus data penting. */
class ActivityLogResource extends Resource
{
    // Tampil lewat sub menu Pengaturan (App\Support\SettingsMenu)
    protected static bool $shouldRegisterNavigation = false;

    use RoleGate;

    protected static ?string $model = ActivityLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?string $modelLabel = 'riwayat';

    protected static ?string $pluralModelLabel = 'Riwayat perubahan';

    protected static ?string $navigationLabel = 'Riwayat perubahan';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?string $slug = 'riwayat-perubahan';

    protected static ?int $navigationSort = 31;

    public static function getPages(): array
    {
        return ['index' => ManageActivityLogs::route('/')];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->searchPlaceholder('Cari nama, nota, layanan…')
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->dateTime('d M Y, H:i')->timezone('Asia/Jakarta'),
                TextColumn::make('user_name')->label('Oleh')->weight('bold')->searchable(),
                TextColumn::make('action')->label('Aksi')->badge()->formatStateUsing(fn ($state) => ActivityLog::ACTIONS[$state] ?? $state)
                    ->color(fn ($state) => ['buat' => 'success', 'ubah' => 'warning', 'hapus' => 'danger'][$state] ?? 'gray'),
                TextColumn::make('label')->label('Data')->searchable()->description(fn (ActivityLog $r) => $r->subject)->wrap(),
                TextColumn::make('changes')->label('Perubahan')->state(fn (ActivityLog $r) => self::changes($r))->html()->wrap(),
            ])
            ->filters([
                SelectFilter::make('subject')->label('Jenis data')
                    ->options(fn () => ActivityLog::query()->distinct()->orderBy('subject')->pluck('subject', 'subject')->all()),
                SelectFilter::make('user_id')->label('Oleh')->relationship('user', 'name'),
                SelectFilter::make('action')->label('Aksi')->options(ActivityLog::ACTIONS),
                Filter::make('tanggal')->schema([
                    DatePicker::make('from')->label('Dari tanggal'),
                    DatePicker::make('to')->label('Sampai tanggal'),
                ])->columns(2)->query(fn (Builder $query, array $data) => $query
                    ->when($data['from'] ?? null, fn ($q, $d) => $q->where('created_at', '>=', Carbon::parse($d, 'Asia/Jakarta')->startOfDay()->utc()))
                    ->when($data['to'] ?? null, fn ($q, $d) => $q->where('created_at', '<=', Carbon::parse($d, 'Asia/Jakarta')->endOfDay()->utc()))),
            ])
            ->recordActions([]);
    }

    private static function changes(ActivityLog $r): HtmlString
    {
        $out = [];
        foreach (array_slice($r->changes ?? [], 0, 12, true) as $k => [$old, $new]) {
            $f = e(Audit::FIELDS[$k] ?? str_replace('_', ' ', $k));
            $fmt = fn ($v) => $v === null || $v === '' ? '–' : e(is_bool($v) ? ($v ? 'ya' : 'tidak') : (string) $v);
            $out[] = $r->action === 'ubah'
                ? "<b>$f</b>: <s style=\"opacity:.6\">{$fmt($old)}</s> → {$fmt($new)}"
                : "<b>$f</b>: ".$fmt($r->action === 'hapus' ? $old : $new);
        }

        return new HtmlString($out ? '<small>'.implode('<br>', $out).'</small>' : '<small style="opacity:.6">–</small>');
    }
}
