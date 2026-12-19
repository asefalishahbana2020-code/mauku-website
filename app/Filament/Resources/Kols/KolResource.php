<?php

namespace App\Filament\Resources\Kols;

use App\Filament\Actions\ReadInsightsAction;
use App\Filament\Clusters\KolMedia;
use App\Filament\Resources\Kols\Pages\ManageKols;
use App\Filament\Resources\Kols\Pages\ManageMedia;
use App\Models\Kol;
use App\Models\KolPost;
use App\Services\AiAnalyst;
use App\Services\Apify;
use App\Services\KolScout;
use App\Services\KolVision;
use App\Support\RoleGate;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Throwable;

class KolResource extends Resource
{
    protected static ?string $cluster = KolMedia::class;

    use RoleGate;

    protected static ?string $model = Kol::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static ?string $modelLabel = 'KOL';

    protected static ?string $pluralModelLabel = 'KOL lokal';

    protected static ?string $navigationLabel = 'KOL Lokal';

    /** true = daftar Media Lokal (akun info, media berita, komunitas). */
    protected static bool $media = false;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->mediaLokal(static::$media);
    }

    public static function kinds(): array
    {
        return array_filter(Kol::KINDS, fn ($k) => in_array($k, Kol::MEDIA_KINDS, true) === static::$media, ARRAY_FILTER_USE_KEY);
    }

    protected static ?string $slug = 'kol';

    protected static ?int $navigationSort = 1;

    public static function branches(): array
    {
        try {
            $b = Kol::query()->distinct()->orderBy('branch')->pluck('branch')->all();
        } catch (Throwable) {
            $b = [];
        }

        return array_values(array_unique(array_merge(['Bekasi'], $b)));
    }

    private static function needsDeal(Get $get): bool
    {
        return in_array($get('status'), ['deal', 'visit', 'posting', 'selesai'], true);
    }

    private static function rp(?int $v): string
    {
        return $v === null ? '–' : 'Rp '.number_format($v, 0, ',', '.');
    }

    private static function needsScreening(Get $get): bool
    {
        return in_array($get('status'), ['deal', 'visit', 'posting', 'selesai'], true) && ! in_array($get('platform'), ['media', 'komunitas'], true);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->label('Nama')->required()->maxLength(115),
            TextInput::make('handle')->label('Akun')->placeholder('@namaakun')->maxLength(115),
            Select::make('platform')->label('Platform')->options(Kol::PLATFORMS)->default('instagram')->required()->live(),
            Select::make('kind')->label('Tipe')->options(static::kinds())->default(static::$media ? 'info' : 'ibu')->required(),
            TextInput::make('branch')->label('Cabang')->default('Bekasi')->required()->maxLength(60)->datalist(self::branches()),
            TextInput::make('area')->label('Area')->placeholder('mis. Bekasi Timur, Cikarang')->maxLength(78),
            Select::make('status')->label('Status')->options(Kol::STATUSES)->default('kandidat')->required()->live(),
            TextInput::make('url')->label('Link profil / website')->url()->maxLength(295),
            TextInput::make('contact')->label('No. WhatsApp')->tel()->maxLength(115)->placeholder('mis. 0812xxxxxxx')
                ->helperText('Terisi otomatis bila tercantum di bio IG/TikTok.')
                ->dehydrateStateUsing(fn ($state) => Kol::normalizeWa($state) ?? (filled($state) ? trim($state) : null)),
            TextInput::make('slug')->label('Nama link')->visible(fn (Get $get) => in_array($get('status'), Kol::LINK_STATUSES, true))->prefix(preg_replace('#^https?://#', '', rtrim(url('/'), '/')).'/')
                ->placeholder('otomatis dari nama akun')->maxLength(40)->dehydrateStateUsing(fn ($state) => filled($state) ? strtolower(trim($state)) : null)
                ->helperText('Huruf kecil, angka, dan tanda minus. Contoh: rina, rinaspa, rina-bekasi.')
                ->rule(fn (?Kol $record) => function (string $attribute, $value, \Closure $fail) use ($record) {
                    if (filled($value) && ! Kol::slugAvailable(strtolower(trim($value)), $record?->id)) {
                        $fail('Nama link ini sudah dipakai atau tidak boleh. Coba yang lain.');
                    }
                }),
            TextInput::make('found_via')->label('Ditemukan dari')->placeholder('mis. #spabekasi')->maxLength(78),
            Section::make('Kode voucher')->visible(fn (Get $get) => in_array($get('status'), Kol::LINK_STATUSES, true))->columnSpanFull()->columns(2)->collapsible()
                ->description('Untuk kampanye ajakan booking (BOFU). Pelanggan menyebut kode saat chat WA, admin klik "+1 Booking" di Posting KOL. Promo hanya disebut KOL di kontennya, tidak tampil di website.')
                ->schema([
                    TextInput::make('keyword')->label('Kode voucher / kata kunci')->placeholder('otomatis dari nama, mis. RINA')->maxLength(20)
                        ->dehydrateStateUsing(fn ($state) => filled($state) ? Kol::cleanKeyword($state) : null)
                        ->helperText('Disebut KOL di video: "Chat WA Mauku, pakai kode RINA10". Huruf besar dan angka saja.')
                        ->rule(fn (?Kol $record) => function (string $attribute, $value, \Closure $fail) use ($record) {
                            if (filled($value) && Kol::query()->where('keyword', Kol::cleanKeyword($value))->when($record?->id, fn ($q) => $q->whereKeyNot($record->id))->exists()) {
                                $fail('Kode ini sudah dipakai KOL lain.');
                            }
                        }),
                    TextInput::make('voucher_offer')->label('Isi promo')->maxLength(120)->placeholder('mis. gratis lulur untuk treatment pertama')
                        ->helperText('Kosongkan jika belum ada voucher (kode tetap jadi kata kunci).'),
                    DatePicker::make('voucher_start')->label('Berlaku mulai'),
                    DatePicker::make('voucher_end')->label('Berlaku sampai')->afterOrEqual('voucher_start'),
                    TextInput::make('voucher_quota')->label('Kuota pemakaian')->numeric()->minValue(1)->placeholder('kosong = tanpa batas'),
                ]),
            Section::make('Ratecard')->columnSpanFull()->columns(4)
                ->description('Tanyakan lewat DM (tombol "Draft ajakan"). Wajib diisi sebelum status "Deal".')
                ->schema([
                    TextInput::make('rate')->hint(fn (?Kol $record) => $record?->isEstimated('rate') ? '≈ perkiraan AI' : null)->hintColor('warning')->label('Rate (Rp)')->numeric()->minValue(0)->prefix('Rp')->required(fn (Get $get) => self::needsDeal($get)),
                    TextInput::make('transport')->label('Transport (Rp)')->numeric()->minValue(0)->prefix('Rp'),
                    TextInput::make('rate_note')->label('Isi paket')->placeholder('mis. visit + 1 reels + 3 story')->maxLength(158)->columnSpan(2),
                    Toggle::make('content_rights')->label('Video boleh dipakai iklan & upload ulang')->columnSpan(4)
                        ->helperText('Wajib ditanyakan sebelum deal.'),
                ]),
            Section::make('Metrik wajib seleksi')->columnSpanFull()->columns(5)
                ->description('Minta screenshot Insights dari KOL, lalu pakai tombol "Isi dari balasan KOL" (tempel chat + screenshot) agar terisi otomatis. Wajib lengkap sebelum status "Deal". Batas lolos: engagement ≥ '.Kol::MIN_ER.'%, penonton lokal ≥ '.Kol::MIN_LOCAL.'%, wanita ≥ '.Kol::MIN_FEMALE.'%.')
                ->schema([
                    TextInput::make('followers')->hint(fn (?Kol $record) => $record?->isEstimated('followers') ? '≈ perkiraan AI' : null)->hintColor('warning')->label('Followers')->numeric()->minValue(0)->required(fn (Get $get) => self::needsScreening($get)),
                    TextInput::make('engagement_rate')->hint(fn (?Kol $record) => $record?->isEstimated('engagement_rate') ? '≈ perkiraan AI' : null)->hintColor('warning')->label('Engagement (%)')->numeric()->minValue(0)->maxValue(100)->step(0.01)->suffix('%')
                        ->required(fn (Get $get) => self::needsScreening($get))->helperText('(like+komen+share+simpan) ÷ followers × 100'),
                    TextInput::make('audience_local_pct')->hint(fn (?Kol $record) => $record?->isEstimated('audience_local_pct') ? '≈ perkiraan AI' : null)->hintColor('warning')->label('Penonton cabang ini (%)')->numeric()->minValue(0)->maxValue(100)->suffix('%')->required(fn (Get $get) => self::needsScreening($get)),
                    TextInput::make('audience_female_pct')->hint(fn (?Kol $record) => $record?->isEstimated('audience_female_pct') ? '≈ perkiraan AI' : null)->hintColor('warning')->label('Penonton wanita (%)')->numeric()->minValue(0)->maxValue(100)->suffix('%')->required(fn (Get $get) => self::needsScreening($get)),
                    TextInput::make('avg_views')->hint(fn (?Kol $record) => $record?->isEstimated('avg_views') ? '≈ perkiraan AI' : null)->hintColor('warning')->label('Rata-rata views reels')->numeric()->minValue(0)->helperText('5 reels terakhir'),
                ]),
            Textarea::make('notes')->label('Catatan')->rows(2)->columnSpanFull(),
            Textarea::make('ai_metrics')->label(fn (?Kol $record) => 'Analisa metrik AI'.($record?->ai_metrics_at ? ' ('.$record->ai_metrics_at->translatedFormat('d M Y H:i').')' : ''))
                ->rows(7)->columnSpanFull()->disabled()->dehydrated(false)->visible(fn (?Kol $record) => filled($record?->ai_metrics)),
            Textarea::make('ai_reason')->label('Alasan dari AI')->rows(2)->columnSpanFull()->visible(fn (?Kol $record) => (bool) $record?->ai_found),
        ]);
    }

    public const FIELD_LABELS = ['followers' => 'followers', 'engagement_rate' => 'engagement', 'audience_local_pct' => '% lokal', 'audience_female_pct' => '% wanita', 'avg_views' => 'views', 'rate' => 'rate'];

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->searchPlaceholder('Cari nama atau akun')
            ->columns([
                TextColumn::make('name')->label('KOL / media')->weight('bold')->wrap()->searchable(['name', 'handle'])
                    ->description(fn (Kol $r) => trim(($r->handle ?? '').' · '.(Kol::KINDS[$r->kind] ?? $r->kind), ' ·'))
                    ->url(fn (Kol $r) => $r->profileUrl(), true)
                    ->icon(fn (Kol $r) => $r->profileUrl() ? Heroicon::OutlinedArrowTopRightOnSquare : null)->iconPosition('after')
                    ->tooltip(fn (Kol $r) => $r->profileUrl() ? 'Buka profil '.(Kol::PLATFORMS[$r->platform] ?? '') : null),
                TextColumn::make('kind')->label('Tipe')->formatStateUsing(fn ($state) => Kol::KINDS[$state] ?? $state)->badge()->color('gray')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('branch')->label('Cabang')->toggleable(isToggledHiddenByDefault: true)->description(fn (Kol $r) => $r->area),
                TextColumn::make('contact')->label('WA')
                    ->state(fn (Kol $r) => ($n = Kol::normalizeWa($r->contact)) ? '0'.substr($n, 2) : null)
                    ->url(fn (Kol $r) => $r->waUrl(), true)->color('success')
                    ->placeholder('–')->searchable()->tooltip('Chat lewat WhatsApp'),
                SelectColumn::make('status')->label('Status')->options(Kol::STATUSES)->selectablePlaceholder(false)
                    ->beforeStateUpdated(function (Kol $record, $state) {
                        if (in_array($state, ['deal', 'visit', 'posting', 'selesai'], true)) {
                            $miss = array_merge($record->missingScreening(), $record->rate === null ? ['rate'] : []);
                            if ($miss) {
                                Notification::make()->warning()->title('Lengkapi data wajib dulu')->body('Belum diisi: '.implode(', ', $miss).'. Klik Ubah.')->send();
                            } elseif (! $record->content_rights) {
                                Notification::make()->warning()->title('Izin pakai video belum ada')->body('Tanyakan dulu apakah video boleh dipakai iklan & diupload ulang, lalu centang di Ubah.')->send();
                            } elseif ($record->estimated()) {
                                Notification::make()->warning()->title('Masih ada angka perkiraan AI')->body('Konfirmasi ke KOL dulu: '.implode(', ', array_map(fn ($f) => self::FIELD_LABELS[$f] ?? $f, $record->estimated())).'. Pakai tombol "Isi dari balasan KOL".')->send();
                            }
                        }
                    }),
                TextColumn::make('followers')->label('Followers')->sortable()
                    ->state(fn (Kol $r) => $r->followers === null ? '–' : ($r->isEstimated('followers') ? '≈ ' : '').number_format($r->followers, 0, ',', '.'))
                    ->tooltip(fn (Kol $r) => $r->isEstimated('followers') ? 'Perkiraan AI' : (Apify::summary($r) ? 'Data asli Apify ('.$r->apify_at->translatedFormat('d M').'): '.Apify::summary($r) : null))
                    ->description(fn (Kol $r) => trim($r->tier().(Apify::summary($r) ? (($r->apify_stats['flags'] ?? []) ? ' · ⚠ cek' : ' · ✓ asli') : (($r->apify_stats['missing'] ?? false) ? ' · ✗ akun tidak ditemukan' : '')), ' ·'))
                    ->color(fn (Kol $r) => ($r->apify_stats['flags'] ?? []) ? 'warning' : null),
                TextColumn::make('rate')->label('Rate')->sortable()
                    ->state(fn (Kol $r) => $r->totalRate() === null ? '–' : ($r->isEstimated('rate') ? '≈ ' : '').self::rp($r->totalRate()))
                    ->color(fn (Kol $r) => $r->totalRate() === null ? 'gray' : null)
                    ->tooltip(fn (Kol $r) => collect([
                        $r->isEstimated('rate') ? 'Perkiraan AI, tanyakan ke KOL' : null,
                        $r->transport ? 'incl. transport '.self::rp($r->transport) : null,
                        $r->estCpm() ? '≈ '.self::rp($r->estCpm()).'/1.000 views' : null,
                        $r->rate_note,
                        $r->rate_checked_at ? 'cek '.$r->rate_checked_at->translatedFormat('d M') : null,
                    ])->filter()->implode(' · ') ?: null),
                TextColumn::make('content_rights')->label('Izin iklan')->badge()
                    ->state(fn (Kol $r) => $r->content_rights ? 'Boleh' : 'Belum')
                    ->color(fn (Kol $r) => $r->content_rights ? 'success' : (in_array($r->status, ['deal', 'visit', 'posting', 'selesai'], true) ? 'danger' : 'gray'))->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('engagement_rate')->label('Seleksi')->badge()
                    ->state(fn (Kol $r) => match ($r->passesScreening()) {
                        true => 'Lolos', false => 'Tidak lolos', null => 'Lengkapi data'
                    }.(array_intersect($r->estimated(), ['followers', 'engagement_rate', 'audience_local_pct', 'audience_female_pct']) ? ' ≈' : ''))
                    ->color(fn (Kol $r) => match ($r->passesScreening()) {
                        true => 'success', false => 'danger', null => 'warning'
                    })
                    ->tooltip(fn (Kol $r) => trim(($r->estimated() ? '≈ perkiraan AI: '.implode(', ', array_map(fn ($f) => self::FIELD_LABELS[$f] ?? $f, $r->estimated())).' · ' : '').($r->ai_metrics ? 'AI: '.Str::before(Str::after($r->ai_metrics, '['), ']').' · ' : '').($r->missingScreening() ? 'Belum: '.implode(', ', $r->missingScreening())
                        : (in_array($r->platform, ['media', 'komunitas'], true) ? '' : 'ER '.$r->engagement_rate.'% · lokal '.$r->audience_local_pct.'% · wanita '.$r->audience_female_pct.'%')), ' ·') ?: null),
                TextColumn::make('slug')->label('Link khusus')
                    ->formatStateUsing(fn (Kol $r) => ! $r->hasLink() ? 'Setelah Deal' : (in_array($r->platform, ['media', 'komunitas'], true) ? '/'.$r->slug : 'IG: /'.$r->slug.'/ig'))
                    ->copyable(fn (Kol $r) => $r->hasLink())->copyableState(fn (Kol $r) => in_array($r->platform, ['media', 'komunitas'], true) ? $r->link() : $r->link('instagram'))
                    ->copyMessage('Link disalin')->placeholder('Setelah Deal')->color(fn (Kol $r) => $r->hasLink() ? 'primary' : 'gray')->toggleable(isToggledHiddenByDefault: true)
                    ->tooltip(fn (Kol $r) => ! $r->hasLink() ? 'Link & kode voucher dibuat otomatis saat status Deal' : (trim((in_array($r->platform, ['media', 'komunitas'], true) ? '' : 'TikTok: /'.$r->slug.'/tt').($r->hasVoucher() ? ' · '.$r->voucherSummary() : ($r->keyword ? ' · sebut '.$r->keyword : '')), ' ·') ?: null)),
                TextColumn::make('link_tt')->label('Salin TikTok')->state(fn (Kol $r) => in_array($r->platform, ['media', 'komunitas'], true) || ! $r->hasLink() ? null : 'Salin')
                    ->copyable()->copyableState(fn (Kol $r) => $r->link('tiktok'))->copyMessage('Link TikTok disalin')->color('gray')->placeholder('–')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('posts_count')->label('Posting')->counts('posts')->alignCenter()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('branch')->label('Cabang')->options(fn () => array_combine(self::branches(), self::branches())),
                SelectFilter::make('status')->label('Status')->options(Kol::STATUSES),
                SelectFilter::make('kind')->label('Tipe')->options(static::kinds()),
                TernaryFilter::make('ai_found')->label('Asal')->trueLabel('Ditemukan AI')->falseLabel('Ditambah manual'),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make()->label('Ubah data'),
                    Action::make('post')->label('Catat posting')->icon(Heroicon::OutlinedPlusCircle)->color('success')
                        ->modalHeading(fn (Kol $r) => 'Catat posting – '.$r->name)
                        ->modalDescription('Isi saat KOL sudah posting. Views, reach, dsb. diisi nanti di menu Posting KOL (H+3 dan H+7).')
                        ->schema([
                            DateTimePicker::make('posted_at')->label('Waktu posting')->default(now())->seconds(false)->required(),
                            Select::make('format')->label('Format')->options(KolPost::FORMATS)
                                ->default(fn (Kol $record) => in_array($record->platform, ['media', 'komunitas'], true) || in_array($record->kind, ['media', 'info'], true) ? 'promote' : 'reel')->required()->live(),
                            Select::make('goal')->label('Tujuan konten')->options(KolPost::GOALS)->required()
                                ->default(fn (Kol $record) => $record->hasVoucher() && ($record->voucherStatus()[0] ?? '') === 'Aktif' ? 'bofu' : 'tofu')
                                ->helperText(fn (Kol $record) => $record->hasVoucher() ? $record->voucherSummary() : 'Isi kode voucher di "Ubah" jika kampanye ajakan booking.'),
                            Select::make('source_kol_id')->label('Konten dari KOL')->options(fn (Kol $record) => Kol::query()->whereKeyNot($record->id)->whereHas('posts')->pluck('name', 'id'))
                                ->searchable()->visible(fn (Get $get) => $get('format') === 'promote')->helperText('Video review KOL yang di-repost media ini.'),
                            TextInput::make('post_url')->label('Link posting')->url()->maxLength(295),
                            TextInput::make('cost')->label('Fee dibayar (Rp)')->numeric()->minValue(0)->prefix('Rp')->default(fn (Kol $record) => $record->totalRate() ?? 0)->required(),
                            TextInput::make('barter_value')->label('Nilai treatment gratis (Rp)')->numeric()->minValue(0)->prefix('Rp')->default(0),
                        ])
                        ->action(function (Kol $record, array $data) {
                            $record->posts()->create($data);
                            if (in_array($record->status, ['kandidat', 'dihubungi', 'deal', 'visit'], true)) {
                                $record->update(['status' => 'posting']);
                            }
                            Notification::make()->success()->title('Posting dicatat')->body('Jangan lupa isi views H+3 dan H+7 di menu Posting KOL.')->send();
                        }),
                    Action::make('draft')->label('Draft ajakan')->icon(Heroicon::OutlinedChatBubbleLeftRight)->color('gray')
                        ->disabled(! AiAnalyst::enabled())
                        ->modalHeading(fn (Kol $r) => 'Pesan ajakan – '.$r->name)
                        ->modalSubmitActionLabel('Simpan')
                        ->fillForm(function (Kol $record) {
                            if (blank($record->outreach_draft)) {
                                try {
                                    $record->update(['outreach_draft' => KolScout::outreach($record)]);
                                } catch (Throwable $e) {
                                    Notification::make()->danger()->title('AI gagal membuat draft')->body($e->getMessage())->send();
                                }
                            }

                            return ['outreach_draft' => $record->outreach_draft];
                        })
                        ->schema([
                            Textarea::make('outreach_draft')->label('Salin lalu kirim lewat DM / WA')->rows(12)
                                ->helperText('Boleh diedit. Kosongkan lalu Simpan untuk membuat draft baru dari AI.'),
                        ])
                        ->action(fn (Kol $record, array $data) => $record->update(['outreach_draft' => $data['outreach_draft'] ?: null])),
                    Action::make('analyze')->label('Analisa metrik')->icon(Heroicon::OutlinedChartBar)->color('info')
                        ->disabled(! KolScout::enabled())
                        ->tooltip(KolScout::enabled() ? (Apify::enabled() ? 'Ambil data asli (Apify) lalu AI menilai: cocok atau tidak, rate wajar, ide konten' : 'AI cek akun di internet: pengikut, views, aktivitas, cocok atau tidak') : 'Isi token Gemini di Pengaturan › WhatsApp & AI › Token AI')
                        ->requiresConfirmation()->modalIcon(Heroicon::OutlinedChartBar)
                        ->modalHeading(fn (Kol $r) => 'Analisa metrik – '.$r->name)
                        ->modalDescription(fn () => (Apify::enabled() ? 'Followers, engagement & rata-rata views diambil ASLI dari profil (Apify), lalu AI menilai kecocokan, rate wajar & ide konten. % penonton lokal & wanita tetap perkiraan (≈) sampai ada screenshot Insights dari KOL. Butuh ±30–90 detik.' : 'AI mencari info publik akun ini (pengikut, rata-rata views, engagement, aktivitas) lalu mengisi angka yang ditemukan. Semua metrik wajib terisi; angka yang hanya perkiraan diberi tanda ≈ dan perlu dikonfirmasi ke KOL. Butuh ±20–60 detik.'))
                        ->modalSubmitActionLabel('Analisa sekarang')
                        ->action(function (Kol $record) {
                            try {
                                $r = KolScout::analyze($record);
                            } catch (Throwable $e) {
                                Notification::make()->danger()->title('Analisa gagal')->body($e->getMessage())->persistent()->send();

                                return;
                            }
                            $lines = collect($r['filled'])->map(fn ($v, $k) => '• '.(ReadInsightsAction::LABELS[$k] ?? $k).': <b>'.($k === 'contact' ? e($v) : ($k === 'engagement_rate' ? str_replace('.', ',', (string) $v).'%' : number_format($v, 0, ',', '.'))).'</b>')->implode('<br>');
                            $lines = ($r['real'] ? '✓ <b>Data asli</b>: '.e($r['real']).'<br>' : '').($r['apify_note'] ? '⚠ '.e($r['apify_note']).'<br>' : '').$lines;
                            Notification::make()->title('Hasil: '.$r['verdict'])
                                ->{in_array($r['verdict'], ['kurang cocok', 'akun usaha/pesaing'], true) ? 'warning' : 'success'}()
                                ->body(new HtmlString(($lines ? $lines.'<br><br>' : 'Angka tidak ditemukan di internet.<br><br>').nl2br(e($r['summary'])).'<br><br><i>Angka dari internet = perkiraan. Pastikan dengan screenshot Insights dari KOL.</i>'))
                                ->persistent()->send();
                        }),
                    Action::make('fromReply')->label('Isi dari balasan KOL')->icon(Heroicon::OutlinedInboxArrowDown)->color('success')
                        ->disabled(! KolScout::enabled())
                        ->tooltip(KolScout::enabled() ? 'Tempel chat balasan KOL dan/atau upload screenshot Insights: metrik, ratecard & izin terisi sendiri' : 'Isi token Gemini di Pengaturan › WhatsApp & AI › Token AI')
                        ->modalHeading(fn (Kol $r) => 'Isi dari balasan – '.$r->name)
                        ->modalDescription('Satu langkah: tempel teks balasan chat (ratecard, transport, izin video) dan/atau upload screenshot Insights (pengikut, kota, gender). AI mengisi semua metrik wajib. Screenshot tidak disimpan.')
                        ->modalSubmitActionLabel('Baca & isi semua')
                        ->schema([
                            Textarea::make('reply')->label('Teks balasan chat KOL')->rows(5)->maxLength(4000)
                                ->placeholder('mis. Halo kak, rate 1 reels + 3 story 750rb, transport 100rb. Video boleh dipakai iklan ya. Followers 15rb, penonton Bekasi 62%, wanita 81%'),
                            FileUpload::make('shots')->label('Screenshot Insights (opsional)')->image()->multiple()->maxFiles(6)->maxSize(8192)
                                ->disk('local')->directory('kol-insights')->visibility('private')->panelLayout('grid')
                                ->helperText('Profil + audiens (kota teratas, gender). Boleh beberapa gambar.'),
                        ])
                        ->action(function (Kol $record, array $data, Action $action) {
                            $reply = trim((string) ($data['reply'] ?? ''));
                            $files = array_values((array) ($data['shots'] ?? []));
                            if ($reply === '' && ! $files) {
                                Notification::make()->warning()->title('Tempel teks balasan atau upload screenshot dulu')->send();
                                $action->halt();
                            }
                            $got = [];
                            $notes = [];
                            try {
                                if ($files) {
                                    $v = KolVision::read($files, 'profile', $record->branch ?? 'Bekasi');
                                    if (! empty($v['_note'])) {
                                        $notes[] = $v['_note'];
                                    }
                                    unset($v['_note']);
                                    $got = $v;
                                }
                                if ($reply !== '') {
                                    $got = array_merge(KolScout::readReply($record, $reply), $got); // angka dari screenshot lebih dipercaya
                                }
                            } catch (Throwable $e) {
                                Notification::make()->danger()->title('Gagal membaca')->body($e->getMessage())->persistent()->send();

                                return;
                            }
                            if (! $got) {
                                Notification::make()->warning()->title('Tidak ada data yang terbaca')->body('Coba tempel teks yang berisi rate / angka, atau screenshot Insights yang lebih jelas.')->persistent()->send();

                                return;
                            }
                            if ($record->status === 'kandidat') {
                                $got['status'] = 'dihubungi';
                            }
                            $record->update($got);
                            $record->refresh();
                            $show = fn ($k, $v) => match (true) {
                                in_array($k, ['rate', 'transport'], true) => self::rp($v),
                                $k === 'content_rights' => $v ? 'Boleh' : 'Tidak boleh',
                                $k === 'engagement_rate' => str_replace('.', ',', (string) $v).'%',
                                str_ends_with($k, '_pct') => $v.'%',
                                $k === 'rate_note' => e($v),
                                $k === 'contact' => e($v),
                                default => number_format((int) $v, 0, ',', '.'),
                            };
                            $labels = ReadInsightsAction::LABELS + ['rate' => 'Rate', 'transport' => 'Transport', 'rate_note' => 'Isi paket', 'content_rights' => 'Izin video iklan'];
                            $lines = collect($got)->except('status')->map(fn ($v, $k) => '• '.($labels[$k] ?? $k).': <b>'.$show($k, $v).'</b>')->implode('<br>');
                            $miss = array_merge($record->missingScreening(), $record->rate === null ? ['rate'] : [], $record->content_rights ? [] : ['izin video']);
                            $next = $miss ? 'Masih kurang: <b>'.implode(', ', $miss).'</b>. Minta ke KOL, lalu tempel balasannya lagi.'
                                : ($record->passesScreening() ? '✅ Data lengkap & <b>lolos seleksi</b>. Siap ubah status ke "Deal".' : '⚠️ Data lengkap tapi <b>tidak lolos</b> batas seleksi. Pertimbangkan KOL lain.');
                            Notification::make()->success()->title(count($got) - (isset($got['status']) ? 1 : 0).' data terisi otomatis')
                                ->body(new HtmlString($lines.'<br><br>'.$next.($notes ? '<br><i>Catatan AI: '.e(implode(' ', $notes)).'</i>' : '')))
                                ->persistent()->send();
                        }),
                    Action::make('source')->label('Sumber')->icon(Heroicon::OutlinedLink)->color('gray')
                        ->visible(fn (Kol $r) => filled($r->source_url))->url(fn (Kol $r) => $r->source_url, true),
                    DeleteAction::make(),
                ])->label('Aksi')->tooltip('Aksi')->icon(Heroicon::OutlinedEllipsisVertical)->iconButton()->color('primary'),
            ])
            ->toolbarActions([DeleteBulkAction::make()])
            ->emptyStateHeading(static::$media ? 'Belum ada media lokal' : 'Belum ada KOL lokal')
            ->emptyStateDescription('Klik "Cari dengan AI" atau "Tambah manual".');
    }

    public static function getPages(): array
    {
        return [
            'index' => static::$media ? ManageMedia::route('/') : ManageKols::route('/'),
        ];
    }
}
