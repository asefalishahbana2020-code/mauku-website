<?php

namespace App\Filament\Resources\KolPosts;

use App\Filament\Actions\ReadInsightsAction;
use App\Filament\Clusters\KolMedia;
use App\Filament\Resources\KolPosts\Pages\ManageKolPosts;
use App\Filament\Resources\Kols\KolResource;
use App\Models\Kol;
use App\Models\KolPost;
use App\Services\KolStats;
use App\Support\RoleGate;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class KolPostResource extends Resource
{
    protected static ?string $cluster = KolMedia::class;

    use RoleGate;

    protected static ?string $model = KolPost::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFilm;

    protected static ?string $modelLabel = 'posting KOL';

    protected static ?string $pluralModelLabel = 'Posting KOL';

    protected static ?string $navigationLabel = 'Posting KOL & media';

    protected static ?string $slug = 'kol-posting';

    protected static ?int $navigationSort = 3;

    private static array $memo = [];

    private static function m(KolPost $p): array
    {
        return self::$memo[$p->id] ??= KolStats::post($p);
    }

    public static function getNavigationBadge(): ?string
    {
        try {
            $n = KolPost::query()->where('posted_at', '<=', now()->subDays(3))->where('posted_at', '>=', now()->subDays(45))->get()
                ->filter(fn (KolPost $p) => $p->missingMetrics())->count();
        } catch (\Throwable) {
            return null;
        }

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Posting yang metrik wajibnya belum diisi';
    }

    private static function rp(?int $v): string
    {
        return $v === null ? '–' : 'Rp '.number_format($v, 0, ',', '.');
    }

    public static function form(Schema $schema): Schema
    {
        $n = fn (string $name, string $label) => TextInput::make($name)->label($label)->numeric()->minValue(0);

        return $schema->columns(2)->components([
            Select::make('kol_id')->label('KOL / media')->relationship('kol', 'name')->searchable()->preload()->required(),
            DateTimePicker::make('posted_at')->label('Waktu posting')->seconds(false)->required(),
            Select::make('format')->label('Format')->options(KolPost::FORMATS)->default('reel')->required()->live(),
            Select::make('goal')->label('Tujuan konten')->options(KolPost::GOALS)->default('tofu')->required(),
            Select::make('source_kol_id')->label('Konten dari KOL')->relationship('sourceKol', 'name')->searchable()->preload()
                ->visible(fn (Get $get) => $get('format') === 'promote')->helperText('Video review KOL yang di-repost media ini.'),
            TextInput::make('post_url')->label('Link posting')->url()->maxLength(295),
            TextInput::make('cost')->label('Fee dibayar (Rp)')->numeric()->minValue(0)->prefix('Rp')->default(0)->required(),
            TextInput::make('barter_value')->label('Nilai treatment gratis (Rp)')->numeric()->minValue(0)->prefix('Rp')->default(0),
            Section::make('Metrik wajib dari Insights KOL')->columnSpanFull()->columns(4)
                ->description('Minta screenshot Insights ke KOL pada hari ke-3 (H+3) dan hari ke-7 (H+7). Paling cepat: tombol "Baca screenshot" di daftar, angka terisi otomatis.')
                ->schema([
                    $n('views_d3', 'Views H+3'), $n('views_d7', 'Views H+7'), $n('reach', 'Reach (akun dijangkau)'), $n('link_clicks', 'Klik link / stiker'),
                    $n('likes', 'Likes'), $n('comments', 'Komentar'), $n('shares', 'Share'), $n('saves', 'Simpan'),
                    TextInput::make('local_viewer_pct')->label('% penonton kota cabang')->numeric()->minValue(0)->maxValue(100)->suffix('%')
                        ->helperText('Dari bagian Lokasi / Kota di Insights posting. Contoh: Bekasi 35%.')->columnSpan(2),
                ]),
            Section::make('Pelanggan yang menyebut nama KOL')->columnSpanFull()->columns(3)
                ->description('Untuk pelanggan yang chat WA langsung tanpa lewat link dan menyebut kata kunci KOL (mis. "sebut RINA"). Paling cepat: tombol "+1 Chat" / "+1 Booking" di daftar. Yang lewat link sudah terhitung otomatis.')
                ->schema([
                    $n('mention_chats', 'Chat')->default(0), $n('mention_bookings', 'Booking')->default(0),
                    TextInput::make('mention_value')->label('Nilai booking (Rp)')->numeric()->minValue(0)->prefix('Rp')->default(0),
                ]),
            Textarea::make('notes')->label('Catatan')->rows(2)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['kol', 'sourceKol']))
            ->defaultSort('posted_at', 'desc')
            ->columns([
                TextColumn::make('kol.name')->label('KOL')->weight('bold')->searchable(query: fn (Builder $query, string $search) => $query->whereHas('kol', fn ($k) => $k->where('name', 'like', "%{$search}%")->orWhere('keyword', 'like', '%'.Kol::cleanKeyword($search).'%')))
                    ->description(fn (KolPost $r) => (match ($r->goal) {
                        'bofu' => 'BOFU · Ajakan booking · ', 'mofu' => 'MOFU · Review jujur · ', default => 'TOFU · Kenalan · '
                    }).($r->format === 'promote' && $r->sourceKol ? 'Repost konten '.$r->sourceKol->name : (KolPost::FORMATS[$r->format] ?? $r->format)).' · '.$r->kol?->branch)
                    ->url(fn (KolPost $r) => $r->post_url ?: null, true),
                TextColumn::make('posted_at')->label('Posting')->dateTime('d M Y')->sortable()
                    ->description(fn (KolPost $r) => 'Hari ke-'.max(0, (int) $r->posted_at->diffInDays(now()))),
                TextColumn::make('views_d7')->label('Views')->state(fn (KolPost $r) => $r->views() === null ? '–' : number_format($r->views(), 0, ',', '.'))
                    ->description(fn (KolPost $r) => trim((($lv = $r->localViews()) !== null ? '≈'.number_format($lv, 0, ',', '.').' '.($r->kol?->branch ?? 'lokal').' ('.$r->local_viewer_pct.'%)' : '')
                        .(($e = self::m($r)['er']) !== null ? ' · ER '.$e.'%' : ''), ' ·') ?: null),
                TextColumn::make('link')->label('Dari link')->state(fn (KolPost $r) => self::m($r)['link_visits'].' kunjungan')
                    ->description(fn (KolPost $r) => ($c = self::m($r)['ctr']) !== null ? 'CTR '.$c.'%' : null),
                TextColumn::make('chats')->label('Chat · Booking')->state(fn (KolPost $r) => self::m($r)['chats'].' · '.self::m($r)['bookings'])
                    ->description(fn (KolPost $r) => self::rp(self::m($r)['value']).($r->kol?->keyword ? ($r->goal === 'bofu' ? ' · kode ' : ' · kata kunci ').$r->kol->keyword : '')),
                TextColumn::make('cost')->label('Biaya')->state(fn (KolPost $r) => self::rp($r->totalCost()))
                    ->description(fn (KolPost $r) => ($c = self::m($r)['cost_per_booking']) !== null ? self::rp($c).'/booking' : null),
                TextColumn::make('roas')->label('Hasil')->badge()
                    ->state(fn (KolPost $r) => self::m($r)['verdict'][0])
                    ->color(fn (KolPost $r) => match (self::m($r)['verdict'][1]) {
                        'up' => 'success', 'down' => 'danger', default => 'gray'
                    })
                    ->description(fn (KolPost $r) => (($x = self::m($r)['roas']) !== null ? 'ROAS '.$x.'×' : '')
                        .(($l = self::m($r)['lift']) !== null ? ' · chat web '.($l >= 0 ? '+' : '').$l.'%' : '')),
                TextColumn::make('missing')->label('Metrik wajib')->badge()
                    ->state(fn (KolPost $r) => $r->missingMetrics() ? 'Belum: '.implode(', ', array_slice($r->missingMetrics(), 0, 3)).(count($r->missingMetrics()) > 3 ? ' …' : '') : 'Lengkap')
                    ->color(fn (KolPost $r) => $r->missingMetrics() ? 'warning' : 'success'),
            ])
            ->filters([
                SelectFilter::make('kol_id')->label('KOL')->relationship('kol', 'name')->searchable()->preload(),
                SelectFilter::make('branch')->label('Cabang')->options(fn () => array_combine(KolResource::branches(), KolResource::branches()))
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null) ? $query->whereHas('kol', fn ($k) => $k->where('branch', $data['value'])) : $query),
                SelectFilter::make('format')->label('Format')->options(KolPost::FORMATS),
                SelectFilter::make('goal')->label('Tujuan')->options(KolPost::GOALS),
            ])
            ->recordActions([
                Action::make('plusChat')->label('+1 Chat')->icon(Heroicon::OutlinedChatBubbleLeftRight)->color('success')
                    ->tooltip('Ada pelanggan chat WA dan menyebut kata kunci KOL ini')
                    ->action(function (KolPost $r) {
                        $r->increment('mention_chats');
                        Notification::make()->success()->title('+1 chat untuk '.$r->kol?->name)->body('Total chat dari sebut nama: '.$r->mention_chats.'.')->send();
                    }),
                Action::make('plusBooking')->label(fn (KolPost $r) => $r->goal === 'bofu' ? '+1 Pakai kode' : '+1 Booking')->icon(Heroicon::OutlinedCalendarDays)->color('success')
                    ->modalHeading(fn (KolPost $r) => '+1 booking dari '.$r->kol?->name)
                    ->modalDescription(fn (KolPost $r) => ($r->goal === 'bofu' && $r->kol?->hasVoucher()
                        ? $r->kol->voucherSummary().'. Promo: '.$r->kol->voucher_offer.'. '
                        : 'Pelanggan yang menyebut kata kunci KOL ini jadi booking. ').'Chat-nya ikut tercatat otomatis jika belum.')
                    ->modalSubmitActionLabel('Simpan')->modalWidth('md')
                    ->schema([TextInput::make('value')->label('Nilai booking (Rp)')->numeric()->minValue(0)->prefix('Rp')->default(0)
                        ->helperText('Boleh dikosongkan jika belum tahu.')])
                    ->action(function (KolPost $r, array $data) {
                        $r->mention_bookings = (int) $r->mention_bookings + 1;
                        $r->mention_value = (int) $r->mention_value + (int) ($data['value'] ?? 0);
                        $r->mention_chats = max((int) $r->mention_chats, $r->mention_bookings);
                        $r->save();
                        $r->kol?->unsetRelation('posts');
                        $k = $r->kol;
                        $warn = '';
                        if ($r->goal === 'bofu' && $k?->hasVoucher()) {
                            if (in_array($k->voucherStatus()[0], ['Kadaluarsa', 'Belum mulai'], true)) {
                                $warn = ' Catatan: kode '.$k->keyword.' berstatus '.strtolower($k->voucherStatus()[0]).'.';
                            } elseif ($k->voucher_quota && $k->voucherUses() > $k->voucher_quota) {
                                $warn = ' Catatan: pemakaian melebihi kuota '.$k->voucher_quota.'.';
                            }
                        }
                        Notification::make()->{$warn ? 'warning' : 'success'}()->title('+1 booking untuk '.$r->kol?->name)
                            ->body(($r->goal === 'bofu' && $r->kol?->hasVoucher() ? $r->kol->voucherSummary().'.' : 'Total booking dari sebut nama: '.$r->mention_bookings.'.').$warn)->send();
                    }),
                Action::make('progress')->label('Progres')->icon(Heroicon::OutlinedChartBar)->color('gray')
                    ->modalHeading(fn (KolPost $r) => 'Progres – '.$r->kol?->name.' · '.$r->posted_at->translatedFormat('d M Y'))
                    ->modalWidth('3xl')->modalSubmitAction(false)->modalCancelActionLabel('Tutup')
                    ->modalContent(fn (KolPost $r) => view('filament.kol-progress', ['rows' => KolStats::progress($r)])),
                ReadInsightsAction::make('post'), EditAction::make()->label('Isi metrik'), DeleteAction::make()])
            ->emptyStateHeading('Belum ada posting KOL')
            ->emptyStateDescription('Catat posting dari menu KOL & media (tombol "Catat posting").');
    }

    public static function getPages(): array
    {
        return ['index' => ManageKolPosts::route('/')];
    }
}
