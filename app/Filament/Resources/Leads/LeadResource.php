<?php

namespace App\Filament\Resources\Leads;

use App\Filament\Resources\Leads\Pages\ManageLeads;
use App\Models\Visit;
use App\Support\ReviewLink;
use App\Support\RoleGate;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LeadResource extends Resource
{
    use RoleGate;

    protected static ?string $model = Visit::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static ?string $modelLabel = 'lead';

    protected static ?string $pluralModelLabel = 'Asal Pelanggan (dari iklan & web)';

    protected static ?string $navigationLabel = 'Asal Pelanggan';

    protected static string|\UnitEnum|null $navigationGroup = 'Leads';

    protected static ?string $slug = 'leads';

    protected static ?int $navigationSort = 2;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('wa_click', true);
    }

    public static function getNavigationBadge(): ?string
    {
        $n = Visit::query()->where('wa_click', true)->whereNull('booked_at')->where('created_at', '>=', now()->subDay())->count();

        return $n ? (string) $n : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->searchPlaceholder('Cari kode, mis. MK-7F3K2')
            ->columns([
                TextColumn::make('wa_at')->label('Waktu chat')->state(fn (Visit $r) => $r->wa_at ?? $r->updated_at)
                    ->dateTime('d M Y, H:i')->description(fn (Visit $r) => $r->is_mobile ? 'HP' : 'Komputer'),
                TextColumn::make('lead_code')->label('Kode')->weight('bold')->searchable()->copyable()->placeholder('–'),
                TextColumn::make('channel')->label('Sumber')->formatStateUsing(fn ($state) => Visit::CHANNELS[$state] ?? $state)
                    ->badge()->color(fn ($state) => str_ends_with((string) $state, '-ads') ? 'success' : 'gray'),
                TextColumn::make('utm_campaign')->label('Kampanye')->placeholder('–')->limit(28)->searchable()
                    ->description(fn (Visit $r) => $r->utm_content ? 'Iklan: '.str($r->utm_content)->limit(28) : ($r->utm_term ? 'Kata kunci: '.str($r->utm_term)->limit(28) : null)),
                TextColumn::make('city')->label('Perkiraan lokasi')->state(fn (Visit $r) => $r->locationLabel()),
                TextColumn::make('engaged_sec')->label('Perilaku')->state(fn (Visit $r) => 'Gulir '.$r->scroll.'% · '.self::dur($r->engaged_sec)),
                TextColumn::make('booked_at')->label('Status')->badge()
                    ->state(fn (Visit $r) => $r->booked_at ? 'Booking'.($r->booked_value ? ' · Rp '.number_format($r->booked_value, 0, ',', '.') : '') : ($r->qualified_at ? 'Qualified' : 'Belum'))
                    ->color(fn (Visit $r) => $r->booked_at ? 'success' : ($r->qualified_at ? 'info' : 'gray'))
                    ->description(fn (Visit $r) => $r->booking_note ?: ($r->booked_at ? null : $r->qualified_reason)),
            ])
            ->filters([
                SelectFilter::make('stage')->label('Status')->options(['belum' => 'Belum', 'qualified' => 'Qualified (belum booking)', 'booking' => 'Jadi booking'])
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        'belum' => $query->whereNull('qualified_at')->whereNull('booked_at'),
                        'qualified' => $query->whereNotNull('qualified_at')->whereNull('booked_at'),
                        'booking' => $query->whereNotNull('booked_at'),
                        default => $query,
                    }),
                SelectFilter::make('channel')->label('Sumber')->options(Visit::CHANNELS),
            ])
            ->recordActions([
                Action::make('qualify')->label('Qualified')->icon(Heroicon::OutlinedChatBubbleLeftRight)->color('info')
                    ->visible(fn (Visit $r) => ! $r->qualified_at && ! $r->booked_at)
                    ->modalHeading(fn (Visit $r) => 'Tandai calon pelanggan serius'.($r->lead_code ? ' – '.$r->lead_code : ''))
                    ->modalDescription('Qualified = chat sudah serius, belum tentu booking. Dikirim ke Meta, TikTok, dan Google Ads sebagai "Lead" agar iklan mencari orang yang mirip.')
                    ->modalSubmitActionLabel('Tandai Qualified')
                    ->schema([
                        Select::make('reason')->label('Kenapa serius?')->options(Visit::QUALIFY_REASONS)->default('chat_3')->required()->native(false),
                        TextInput::make('phone')->label('No. WhatsApp pelanggan (opsional)')->tel()->placeholder('08xx')
                            ->helperText('Tidak disimpan. Hanya diacak (hash) untuk membantu Meta mencocokkan pelanggan.'),
                    ])
                    ->action(function (Visit $record, array $data) {
                        $meta = $record->markQualified($data['reason'] ?? null, $data['phone'] ?? null);
                        $lines = [];
                        if ($meta === true) {
                            $lines[] = 'Terkirim ke Meta (Lead).';
                        } elseif ($meta === false) {
                            $lines[] = 'Gagal kirim ke Meta, cek token Conversions API.';
                        }
                        if ($record->tiktok_qualified_sent_at) {
                            $lines[] = 'Terkirim ke TikTok.';
                        }
                        if ($record->gclid) {
                            $lines[] = 'Masuk ke file konversi Google Ads.';
                        }
                        Notification::make()->success()->title('Ditandai Qualified')->body(implode(' ', $lines) ?: null)->send();
                    }),
                Action::make('book')->label('Jadi booking')->icon(Heroicon::OutlinedCheckCircle)->color('success')
                    ->visible(fn (Visit $r) => ! $r->booked_at)
                    ->modalHeading(fn (Visit $r) => 'Tandai booking'.($r->lead_code ? ' – '.$r->lead_code : ''))
                    ->modalDescription('Data ini dikirim ke Meta Ads dan Google Ads agar iklan mencari orang yang benar-benar booking.')
                    ->schema([
                        TextInput::make('value')->label('Nilai booking (Rp)')->numeric()->minValue(0)->maxValue(100000000)->prefix('Rp')
                            ->placeholder('mis. 250000')->helperText('Total yang dibayar pelanggan. Boleh perkiraan.'),
                        TextInput::make('note')->label('Layanan (opsional)')->placeholder('mis. Body massage 90 menit')->maxLength(120),
                        TextInput::make('phone')->label('No. WhatsApp pelanggan (opsional)')->tel()->placeholder('08xx')
                            ->helperText('Tidak disimpan. Hanya diacak (hash) untuk membantu Meta mencocokkan pelanggan.'),
                    ])
                    ->action(function (Visit $record, array $data) {
                        $meta = $record->markBooked((int) ($data['value'] ?? 0), $data['note'] ?? null, $data['phone'] ?? null);
                        $lines = [];
                        if ($meta === true) {
                            $lines[] = 'Terkirim ke Meta (Purchase).';
                        } elseif ($meta === false) {
                            $lines[] = 'Gagal kirim ke Meta, cek token Conversions API.';
                        }
                        if ($record->gclid) {
                            $lines[] = 'Masuk ke file konversi Google Ads.';
                        }
                        Notification::make()->success()->title('Booking dicatat')->body(implode(' ', $lines) ?: null)->send();
                    }),
                Action::make('review')->label('Minta ulasan')->icon(Heroicon::OutlinedStar)->color('warning')
                    ->visible(fn (Visit $r) => (bool) $r->booked_at)
                    ->url(fn () => ReviewLink::waShare(), true),
                Action::make('unbook')->label('Batal')->icon(Heroicon::OutlinedXMark)->color('gray')
                    ->visible(fn (Visit $r) => (bool) $r->booked_at)->requiresConfirmation()
                    ->modalHeading('Batalkan status booking?')
                    ->modalDescription('Status kembali menjadi "Belum". Data yang sudah terkirim ke Meta tidak bisa ditarik.')
                    ->action(fn (Visit $record) => $record->forceFill(['booked_at' => null, 'booked_value' => null, 'booking_note' => null])->save()),
                Action::make('unqualify')->label('Batal')->icon(Heroicon::OutlinedXMark)->color('gray')
                    ->visible(fn (Visit $r) => $r->qualified_at && ! $r->booked_at)->requiresConfirmation()
                    ->modalHeading('Batalkan status Qualified?')
                    ->modalDescription('Status kembali menjadi "Belum". Data yang sudah terkirim ke Meta/TikTok tidak bisa ditarik.')
                    ->action(fn (Visit $record) => $record->forceFill(['qualified_at' => null, 'qualified_reason' => null])->save()),
            ])
            ->emptyStateHeading('Belum ada chat WhatsApp dari website')
            ->emptyStateDescription('Setiap klik tombol WhatsApp muncul di sini, lengkap dengan kode di pesan pelanggan.');
    }

    private static function dur(int $s): string
    {
        return $s >= 60 ? intdiv($s, 60).' mnt '.($s % 60).' dtk' : $s.' dtk';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageLeads::route('/'),
        ];
    }
}
