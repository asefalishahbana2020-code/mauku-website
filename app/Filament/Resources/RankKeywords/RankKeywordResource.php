<?php

namespace App\Filament\Resources\RankKeywords;

use App\Filament\Clusters\GoogleMaps;
use App\Filament\Resources\RankKeywords\Pages\ManageRankKeywords;
use App\Models\RankCheck;
use App\Models\RankKeyword;
use App\Services\RankTracker;
use App\Support\RoleGate;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use Throwable;

class RankKeywordResource extends Resource
{
    protected static ?string $cluster = GoogleMaps::class;

    use RoleGate;

    protected static ?string $model = RankKeyword::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static ?string $modelLabel = 'kata kunci';

    protected static ?string $pluralModelLabel = 'Posisi Google Maps';

    protected static ?string $navigationLabel = 'Posisi Google Maps';

    protected static ?string $slug = 'posisi-google-maps';

    protected static ?int $navigationSort = 2;

    public static function getNavigationBadge(): ?string
    {
        try {
            return RankTracker::checkedThisWeek() ? null : '!';
        } catch (Throwable) {
            return null;
        }
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Belum dicatat minggu ini';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('keyword')->label('Kata kunci')->placeholder('mis. pijat panggilan')->required()->maxLength(120),
            TextInput::make('area')->label('Area / kecamatan')->placeholder('mis. Bekasi Timur')->maxLength(80),
            TextInput::make('coords')->label('Titik lokasi pencari (opsional)')->placeholder('-6.2383, 107.0035')->maxLength(60)->columnSpanFull()
                ->helperText('Lebih akurat: buka Google Maps, tekan lama di tengah area itu, salin angka koordinat yang muncul. Kosong = cukup memakai nama area.'),
            Toggle::make('active')->label('Pantau')->default(true),
        ]);
    }

    private static function move(RankKeyword $r): ?string
    {
        $now = $r->latestCheck;
        $prev = $r->previousCheck();
        if (! $now || ! $prev) {
            return null;
        }
        $a = $now->position ?? 21;
        $b = $prev->position ?? 21;

        return match (true) {
            $a < $b => '▲ naik '.($b - $a).' dari minggu lalu',
            $a > $b => '▼ turun '.($a - $b).' dari minggu lalu',
            default => 'tetap',
        };
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('latestCheck'))
            ->defaultSort('keyword')
            ->columns([
                TextColumn::make('keyword')->label('Pencarian')->searchable()->sortable()
                    ->formatStateUsing(fn (RankKeyword $r) => $r->searchText())
                    ->description(fn (RankKeyword $r) => $r->coords ? 'Titik: '.$r->coords : null),
                TextColumn::make('position')->label('Posisi Mauku')->badge()
                    ->state(fn (RankKeyword $r) => $r->latestCheck?->label() ?? 'Belum dicek')
                    ->color(fn (RankKeyword $r) => $r->latestCheck?->color() ?? 'gray')
                    ->description(fn (RankKeyword $r) => self::move($r)),
                TextColumn::make('top')->label('Urutan #1')->wrap()
                    ->state(fn (RankKeyword $r) => $r->latestCheck ? new HtmlString(collect($r->latestCheck->top ?? [])->map(fn ($t, $i) => ($i + 1).'. '.e($t['name'])
                        .($t['rating'] ? ' <span style="opacity:.6">★'.number_format($t['rating'], 1).($t['reviews'] ? ' · '.number_format($t['reviews'], 0, ',', '.').' ulasan' : '').'</span>' : ''))->implode('<br>') ?: '–') : '–')
                    ->html(),
                TextColumn::make('checked')->label('Dicek')
                    ->state(fn (RankKeyword $r) => $r->latestCheck?->checked_at?->timezone('Asia/Jakarta')->translatedFormat('d M, H.i') ?? '–')
                    ->description(fn (RankKeyword $r) => $r->latestCheck?->reviews ? 'Mauku ★'.number_format((float) $r->latestCheck->rating, 1).' · '.$r->latestCheck->reviews.' ulasan' : null),
                ToggleColumn::make('active')->label('Pantau'),
            ])
            ->recordActions([
                Action::make('open')->label('Buka Maps')->icon(Heroicon::OutlinedMapPin)->color('gray')
                    ->url(fn (RankKeyword $r) => RankTracker::mapsUrl($r), true),
                Action::make('record')->label('Catat posisi')->icon(Heroicon::OutlinedPencilSquare)
                    ->modalHeading(fn (RankKeyword $r) => 'Catat posisi: '.$r->searchText())
                    ->modalDescription('Hitung urutan Mauku dari atas di hasil Google Maps (iklan "Bersponsor" tidak dihitung).')
                    ->modalSubmitActionLabel('Simpan')
                    ->schema([
                        Toggle::make('missing')->label('Mauku tidak ada di 20 teratas')->live(),
                        TextInput::make('position')->label('Urutan Mauku')->numeric()->minValue(1)->maxValue(20)
                            ->required(fn ($get) => ! $get('missing'))->hidden(fn ($get) => $get('missing')),
                        TextInput::make('rating')->label('Rating Mauku (opsional)')->numeric()->minValue(1)->maxValue(5)->step(0.1)->placeholder('mis. 4.9'),
                        TextInput::make('reviews')->label('Jumlah ulasan Mauku (opsional)')->numeric()->minValue(0),
                        TextInput::make('leader')->label('Nama bisnis urutan #1 (opsional)')->maxLength(80),
                    ])
                    ->action(function (RankKeyword $record, array $data) {
                        $c = $record->checks()->create([
                            'position' => $data['missing'] ? null : (int) $data['position'],
                            'rating' => filled($data['rating']) ? (float) $data['rating'] : null,
                            'reviews' => filled($data['reviews']) ? (int) $data['reviews'] : null,
                            'top' => filled($data['leader']) ? [['name' => mb_substr($data['leader'], 0, 80), 'rating' => null, 'reviews' => null]] : null,
                            'checked_at' => now(),
                        ]);
                        Notification::make()->success()->title('Tersimpan: '.$c->label())->send();
                    }),
                Action::make('history')->label('Riwayat')->icon(Heroicon::OutlinedClock)->color('gray')
                    ->modalHeading(fn (RankKeyword $r) => 'Riwayat: '.$r->searchText())
                    ->modalSubmitAction(false)->modalCancelActionLabel('Tutup')
                    ->modalContent(fn (RankKeyword $r) => new HtmlString('<table style="width:100%;font-size:.9rem"><tr style="text-align:left;opacity:.6"><th>Tanggal</th><th>Posisi</th><th>Rating Mauku</th></tr>'
                        .($r->checks()->limit(26)->get()->map(fn (RankCheck $c) => '<tr><td style="padding:6px 0">'.$c->checked_at->timezone('Asia/Jakarta')->translatedFormat('d M Y').'</td><td><b>'.e($c->label()).'</b></td><td>'.($c->rating ? '★'.number_format($c->rating, 1).' · '.$c->reviews.' ulasan' : '–').'</td></tr>')->implode('') ?: '<tr><td colspan="3">Belum ada data.</td></tr>')
                        .'</table>')),
                EditAction::make()->label('Ubah'),
                DeleteAction::make(),
            ])
            ->toolbarActions([DeleteBulkAction::make()])
            ->emptyStateIcon(Heroicon::OutlinedTrophy)
            ->emptyStateHeading('Belum ada kata kunci')
            ->emptyStateDescription('Klik "Tambah cepat" untuk memasang kata kunci per kecamatan sekaligus.');
    }

    public static function getPages(): array
    {
        return ['index' => ManageRankKeywords::route('/')];
    }
}
