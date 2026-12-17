<?php

namespace App\Filament\Resources\GbpPosts;

use App\Filament\Resources\GbpPosts\Pages\ManageGbpPosts;
use App\Models\GbpPost;
use App\Models\Visit;
use App\Services\SeoWriter;
use App\Support\RoleGate;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class GbpPostResource extends Resource
{
    use RoleGate;

    protected static ?string $model = GbpPost::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static ?string $modelLabel = 'postingan';

    protected static ?string $pluralModelLabel = 'Postingan Google Maps';

    protected static ?string $navigationLabel = 'Postingan Google Maps';

    protected static string|\UnitEnum|null $navigationGroup = 'Google Maps';

    protected static ?string $slug = 'postingan-google-maps';

    protected static ?int $navigationSort = 2;

    public static function getNavigationBadge(): ?string
    {
        try {
            return GbpPost::postedThisWeek() ? null : '!';
        } catch (\Throwable) {
            return null;
        }
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Belum ada postingan minggu ini';
    }

    /** Kunjungan & klik WA per postingan (dari link tombol). */
    public static function stats(): array
    {
        static $cache = null;

        return $cache ??= Visit::query()->where('utm_campaign', 'like', 'gbp-%')
            ->selectRaw('utm_campaign, COUNT(*) AS visits, SUM(CASE WHEN wa_click = 1 THEN 1 ELSE 0 END) AS wa')
            ->groupBy('utm_campaign')->get()->keyBy('utm_campaign')->all();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Select::make('type')->label('Jenis')->options(GbpPost::TYPES)->default('layanan')->required(),
            Select::make('status')->label('Status')->options(GbpPost::STATUSES)->default('draft')->required(),
            Textarea::make('body')->label('Teks postingan')->rows(9)->required()->maxLength(1500)->columnSpanFull()
                ->helperText('Maks 1.500 karakter. Jangan tulis harga, diskon, nomor telepon atau link: Google bisa menolak postingan.'),
            TextInput::make('photo_idea')->label('Ide foto')->maxLength(300)->columnSpanFull(),
            TextInput::make('topic')->label('Catatan')->maxLength(200)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Dibuat')->date('d M Y')->sortable()
                    ->description(fn (GbpPost $r) => GbpPost::TYPES[$r->type] ?? $r->type),
                TextColumn::make('body')->label('Teks (klik untuk salin)')->limit(110)->wrap()
                    ->copyable()->copyableState(fn (GbpPost $r) => $r->body)->copyMessage('Teks disalin, tempel di Google')
                    ->description(fn (GbpPost $r) => $r->photo_idea ? '📷 '.$r->photo_idea : null)
                    ->searchable(),
                TextColumn::make('link')->label('Link tombol')->state('Salin link')->badge()->color('gray')->icon(Heroicon::OutlinedLink)
                    ->copyable()->copyableState(fn (GbpPost $r) => $r->link())->copyMessage('Link disalin, tempel di tombol "Pelajari lebih lanjut"'),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn ($state) => GbpPost::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => $state === 'posted' ? 'success' : 'warning')
                    ->description(fn (GbpPost $r) => $r->posted_at?->translatedFormat('d M Y')),
                TextColumn::make('visits')->label('Kunjungan')->alignEnd()
                    ->state(fn (GbpPost $r) => (int) (self::stats()[$r->campaign()]->visits ?? 0))
                    ->description(fn (GbpPost $r) => (int) (self::stats()[$r->campaign()]->wa ?? 0).' chat WA'),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options(GbpPost::STATUSES),
            ])
            ->recordActions([
                Action::make('posted')->label('Sudah diposting')->icon(Heroicon::OutlinedCheck)->color('success')
                    ->visible(fn (GbpPost $r) => $r->status !== 'posted')
                    ->action(fn (GbpPost $r) => $r->update(['status' => 'posted'])),
                EditAction::make()->label('Ubah'),
                DeleteAction::make(),
            ])
            ->emptyStateIcon(Heroicon::OutlinedMapPin)
            ->emptyStateHeading('Belum ada postingan')
            ->emptyStateDescription(SeoWriter::enabled()
                ? 'Klik "Tulis dengan AI" di atas. Cukup 1 postingan per minggu.'
                : 'Isi token AI dulu di Pengaturan › WhatsApp & AI › Token AI, atau klik "Tulis manual".');
    }

    public static function getPages(): array
    {
        return ['index' => ManageGbpPosts::route('/')];
    }
}
