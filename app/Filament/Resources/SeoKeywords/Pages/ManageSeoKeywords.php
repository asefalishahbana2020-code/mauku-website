<?php

namespace App\Filament\Resources\SeoKeywords\Pages;

use App\Filament\Pages\GscSettings;
use App\Filament\Resources\SeoKeywords\SeoKeywordResource;
use App\Models\SeoKeyword;
use App\Models\Setting;
use App\Services\ArticleAutopilot;
use App\Services\GscApi;
use App\Services\SeoWriter;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Grid;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Throwable;

class ManageSeoKeywords extends ManageRecords
{
    protected static string $resource = SeoKeywordResource::class;

    /** Ringkasan progres: target → halaman → terindeks → 10 besar. */
    public function getSubheading(): ?string
    {
        $all = SeoKeyword::query()->get();
        if ($all->isEmpty()) {
            return 'AI spesialis SEO memilih kata kunci yang mendatangkan booking. 1 kata kunci = 1 halaman.';
        }
        $pages = $all->map(fn ($k) => $k->pageStats())->filter();
        $live = $pages->filter(fn ($s) => $s['page']->status === 'published');

        return $all->count().' target · '.$live->count().' halaman terbit · '.$live->filter(fn ($s) => $s['first_google'])->count().' terindeks · '
            .$all->filter(fn ($k) => $k->position && $k->position <= 10)->count().' di 10 besar Google · '
            .$all->filter(fn ($k) => ($k->change() ?? 0) > 0)->count().' naik'
            .' · '.self::scheduleLine()
            .(GscApi::enabled() ? ' · ranking otomatis dari Search Console'.(($t = Setting::get('gsc_synced_at')) ? ' ('.Carbon::parse($t)->translatedFormat('d M H:i').')' : '') : ' · sambungkan Search Console agar ranking otomatis');
    }

    private static function scheduleLine(): string
    {
        $next = ArticleAutopilot::nextRun();

        return $next ? 'jadwal artikel aktif, berikutnya '.$next->translatedFormat('D d M H.i').' ('.ArticleAutopilot::nextLabel().')' : 'jadwal artikel mati';
    }

    public static function scheduleAction(): Action
    {
        return Action::make('schedule')->label('Jadwal posting')->icon(Heroicon::OutlinedCalendarDays)
            ->badge(fn () => ArticleAutopilot::config()['on'] ? 'Aktif' : null)->badgeColor('success')
            ->disabled(! SeoWriter::enabled())
            ->tooltip(SeoWriter::enabled() ? 'Artikel ditulis otomatis sesuai jadwal' : 'Isi token AI dulu di Pengaturan › WhatsApp & AI › Token AI')
            ->modalHeading('Jadwal posting artikel otomatis')
            ->modalDescription(fn () => 'Pada hari & jam yang dipilih, Gemini memilih kata kunci berikutnya, menulis artikel + membuat foto, lalu mengabari Owner lewat WhatsApp. Antrian kata kunci habis = Gemini riset sendiri.'
                .(($log = Setting::get('art_auto_log')) ? ' Terakhir: '.$log.'.' : ''))
            ->fillForm(fn () => ArticleAutopilot::config())
            ->schema([
                Toggle::make('on')->label('Aktifkan jadwal posting')->live(),
                CheckboxList::make('days')->label('Hari posting')->options(ArticleAutopilot::DAYS)->columns(7)->required()
                    ->bulkToggleable()->visible(fn ($get) => $get('on')),
                Grid::make(2)->visible(fn ($get) => $get('on'))->schema([
                    TimePicker::make('time')->label('Jam (WIB)')->seconds(false)->required(),
                    Select::make('per_day')->label('Artikel per hari')->options([1 => '1 artikel (disarankan)', 2 => '2 artikel', 3 => '3 artikel'])->required()->native(false),
                ]),
                Radio::make('mix')->label('Kata kunci')->options(ArticleAutopilot::MIXES)->required()->visible(fn ($get) => $get('on'))
                    ->helperText('Ikuti funnel: sistem memilih tahap yang paling kurang bulan ini. TOFU = edukasi ("manfaat pijat bayi"), MOFU = membandingkan ("salon terbaik di bekasi"), BOFU = mau booking ("pijat panggilan bekasi"). Semua ditulis untuk calon pelanggan lokal.'),
                Toggle::make('publish')->label('Terbit otomatis bila nilai SEO ≥ '.ArticleAutopilot::MIN_SCORE)->visible(fn ($get) => $get('on'))
                    ->helperText('Mati = semua jadi draft, Bapak review dulu (disarankan). Nilai di bawah '.ArticleAutopilot::MIN_SCORE.' selalu jadi draft.'),
            ])
            ->modalSubmitActionLabel('Simpan jadwal')
            ->action(function (array $data) {
                $days = array_values(array_map('intval', (array) ($data['days'] ?? [])));
                Setting::putMany([
                    'art_auto_on' => (bool) $data['on'], 'art_auto_days' => $days ?: array_keys(ArticleAutopilot::DAYS),
                    'art_auto_time' => substr((string) ($data['time'] ?? '09:00'), 0, 5) ?: '09:00', 'art_auto_per_day' => (int) ($data['per_day'] ?? 1),
                    'art_auto_mix' => (string) ($data['mix'] ?? 'funnel'), 'art_auto_publish' => (bool) ($data['publish'] ?? false),
                ]);
                $next = ArticleAutopilot::nextRun();
                Notification::make()->success()->title($data['on'] ? 'Jadwal posting aktif' : 'Jadwal posting dimatikan')
                    ->body($next ? 'Artikel berikutnya: '.$next->translatedFormat('l d M, H.i').' WIB ('.ArticleAutopilot::nextLabel().').'
                        .(Setting::get('erp_owner_wa') ? '' : ' Isi nomor WA Owner (Laporan harian) agar dikabari tiap artikel jadi.') : null)->send();
            });
    }

    protected function getHeaderActions(): array
    {
        return [
            self::scheduleAction(),
            Action::make('research')->label('Riset dengan AI')->icon(Heroicon::OutlinedSparkles)
                ->disabled(! SeoWriter::enabled())
                ->tooltip(SeoWriter::enabled() ? 'Gemini sebagai spesialis SEO lokal mencari kata kunci yang paling berpeluang mendatangkan booking' : 'Isi token AI dulu di Pengaturan › WhatsApp & AI › Token AI')
                ->modalHeading('Riset kata kunci dengan AI')
                ->modalDescription('Gemini berperan sebagai spesialis SEO lokal kelas dunia: melihat hasil Google nyata, lalu memilih kata kunci dengan niat booking tinggi & peluang menang. Butuh ±30–60 detik.')
                ->modalSubmitActionLabel('Cari kata kunci')
                ->schema([
                    TextInput::make('branch')->label('Cabang')->default('Bekasi')->required()->maxLength(60),
                    TextInput::make('area')->label('Area / kecamatan / perumahan (opsional)')->maxLength(80)->placeholder('mis. Bekasi Timur'),
                    TextInput::make('focus')->label('Fokus layanan (opsional)')->maxLength(80)->placeholder('mis. pijat ibu hamil, kids massage'),
                    Select::make('count')->label('Jumlah')->options([5 => '5', 10 => '10', 15 => '15'])->default(10)->required(),
                ])
                ->action(function (array $data) {
                    $area = trim((string) ($data['area'] ?? '')) ?: (string) $data['branch'];
                    try {
                        $list = SeoWriter::keywords((string) $data['branch'], $area, (string) ($data['focus'] ?? ''), (int) $data['count']);
                    } catch (Throwable $e) {
                        Notification::make()->danger()->title('Riset gagal')->body($e->getMessage())->persistent()->send();

                        return;
                    }
                    $added = 0;
                    foreach ($list as $r) {
                        if (SeoKeyword::query()->where('keyword', $r['keyword'])->exists()) {
                            continue;
                        }
                        SeoKeyword::create([
                            'keyword' => $r['keyword'], 'branch' => $data['branch'], 'area' => $area, 'intent' => array_key_exists($r['intent'], SeoKeyword::INTENTS) ? $r['intent'] : null,
                            'priority' => $r['priority'], 'difficulty' => $r['difficulty'] ?? null, 'reason' => $r['reason'] ?: null, 'h1_idea' => ($r['h1'] ?? '') ?: null, 'ai_found' => true, 'volume' => $r['volume'] ?? null, 'volume_ai' => true,
                        ]);
                        $added++;
                    }
                    Notification::make()->success()->title($added.' kata kunci baru')
                        ->body($added ? 'Mulai dari prioritas Tinggi: klik "Buat artikel".' : 'Semua rekomendasi sudah ada di daftar / sudah punya halaman.')->send();
                }),
            Action::make('sync')->label('Tarik ranking sekarang')->icon(Heroicon::OutlinedArrowPath)->color('gray')
                ->visible(fn () => GscApi::enabled())
                ->action(function () {
                    try {
                        $r = GscApi::sync();
                    } catch (Throwable $e) {
                        Notification::make()->danger()->title('Gagal menarik data')->body($e->getMessage())->persistent()->send();

                        return;
                    }
                    Notification::make()->success()->title('Data Search Console diperbarui')->body($r['ranked'].' kata kunci punya posisi · '.$r['inspected'].' halaman dicek index. Data Google tertunda ±2 hari.')->send();
                }),
            Action::make('connect')->label('Sambungkan Search Console')->icon(Heroicon::OutlinedLink)->color('gray')
                ->visible(fn () => ! GscApi::enabled())->url(GscSettings::getUrl()),
            CreateAction::make()->label('Tambah manual')
                ->after(function (SeoKeyword $record) {
                    // Volume kosong → AI isi otomatis (perkiraan ≈), tanpa kerja manual.
                    if ($record->volume || ! SeoWriter::enabled()) {
                        return;
                    }
                    try {
                        $v = SeoWriter::volumes([$record->keyword], (string) ($record->area ?: $record->branch))[$record->keyword] ?? null;
                        $v && $record->forceFill(['volume' => $v, 'volume_ai' => true])->saveQuietly();
                    } catch (Throwable) {
                    }
                }),
        ];
    }
}
