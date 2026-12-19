<?php

namespace App\Filament\Resources\Kols\Pages;

use App\Filament\Resources\Kols\KolResource;
use App\Models\Kol;
use App\Models\Setting;
use App\Services\Apify;
use App\Services\KolBudget;
use App\Services\KolHashtags;
use App\Services\KolScout;
use App\Support\SetupGuide;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Text;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Throwable;

class ManageKols extends ManageRecords
{
    protected static string $resource = KolResource::class;

    public function getSubheading(): ?string
    {
        return 'Influencer per cabang. Klik ⋮ di tiap baris untuk analisa, ajakan & isi data.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('scout')->label('Cari dengan AI')->icon(Heroicon::OutlinedSparkles)
                ->disabled(! KolScout::enabled())
                ->tooltip(KolScout::enabled() ? null : 'Isi token Gemini di Pengaturan › WhatsApp & AI › Token AI')
                ->modalHeading('Cari KOL & media lokal dengan AI')
                ->modalDescription('Gemini mencari di Google lalu menambahkan hasilnya sebagai "Kandidat". Hanya akun yang ditemukan di internet; angka followers tetap dicek manual sebelum deal. Butuh sekitar 20–90 detik.')
                ->modalSubmitActionLabel('Cari sekarang')
                ->schema([
                    TextInput::make('branch')->label('Cabang')->default('Bekasi')->required()->maxLength(60)->datalist(KolResource::branches()),
                    TextInput::make('area')->label('Fokus area (opsional)')->placeholder('mis. Harapan Indah, Summarecon, Bekasi Timur')->maxLength(120),
                    CheckboxList::make('kinds')->label('Tipe yang dicari')->options(Kol::KINDS)->columns(2)->default(['ibu', 'beauty', 'info', 'media'])->required(),
                    Select::make('count')->label('Jumlah')->options([5 => '5', 8 => '8', 12 => '12', 15 => '15'])->default(8)->required(),
                    Textarea::make('extra')->label('Catatan tambahan untuk AI (opsional)')->rows(2)->maxLength(300)->placeholder('mis. utamakan yang sering bahas anak, hindari akun gosip'),
                ])
                ->action(function (array $data) {
                    try {
                        $r = KolScout::search($data['branch'], $data['kinds'], (string) ($data['area'] ?? ''), (int) $data['count'], (string) ($data['extra'] ?? ''));
                        Notification::make()->success()->title($r['added'].' kandidat baru ditambahkan')
                            ->body(($r['skipped'] ? $r['skipped'].' dilewati karena sudah ada. ' : '').(($r['business'] ?? 0) ? $r['business'].' akun usaha/pesaing dibuang. ' : '').(($r['no_wa'] ?? 0) ? $r['no_wa'].' tanpa nomor WA dibuang. ' : '').(Apify::enabled() ? 'Followers, engagement & views asli diisi otomatis oleh Apify dalam ±15 menit.' : 'Angka bertanda ≈ = perkiraan AI, konfirmasi ke KOL.'))->send();
                    } catch (Throwable $e) {
                        Notification::make()->danger()->title('Pencarian gagal')->body($e->getMessage())->persistent()->send();
                    }
                }),
            ActionGroup::make([
                Action::make('research')->label('Riset lokal')->icon(Heroicon::OutlinedHashtag)->color('gray')
                    ->modalHeading('Riset KOL & media lokal lewat hashtag daerah')->modalWidth('4xl')
                    ->modalSubmitAction(false)->modalCancelActionLabel('Tutup')
                    ->modalContent(fn () => new HtmlString(view('filament.kol-research', [
                        'sets' => collect(KolResource::branches())->mapWithKeys(fn ($b) => [$b => KolHashtags::build($b)]),
                    ])->render())),
                Action::make('budget')->label('Pilih sesuai budget')->icon(Heroicon::OutlinedCalculator)->color('gray')
                    ->modalHeading('Pilih KOL sesuai budget')
                    ->modalDescription('Sistem memilih kandidat yang ratecard-nya sudah dicek, dari biaya per 1.000 views termurah, sampai budget habis. KOL yang tidak lolos seleksi dilewati.')
                    ->modalSubmitActionLabel('Hitung')
                    ->schema([
                        TextInput::make('budget')->label('Budget (Rp)')->numeric()->minValue(50000)->prefix('Rp')->required()->placeholder('mis. 3000000'),
                        TextInput::make('branch')->label('Cabang')->default('Bekasi')->required()->datalist(KolResource::branches()),
                        CheckboxList::make('platforms')->label('Termasuk')->options(['kreator' => 'Kreator / KOL', 'media' => 'Media & akun info (paid promote)'])->default(['kreator'])->required(),
                    ])
                    ->action(function (array $data) {
                        $pick = KolBudget::pick((int) $data['budget'], $data['branch'], $data['platforms']);
                        if (! $pick['items']) {
                            Notification::make()->warning()->title('Belum ada kandidat yang bisa dipilih')
                                ->body('Isi ratecard (rate + rata-rata views) di kandidat dulu, atau naikkan budget.')->persistent()->send();

                            return;
                        }
                        $f = fn ($v) => 'Rp '.number_format($v, 0, ',', '.');
                        $list = collect($pick['items'])->map(fn ($k) => '• <b>'.e($k->name).'</b> '.e($k->handle ?? '').' – '.$f($k->totalRate()).($k->avg_views ? ' (±'.number_format($k->avg_views, 0, ',', '.').' views)' : ''))->implode('<br>');
                        Notification::make()->success()->title(count($pick['items']).' KOL terpilih · '.$f($pick['total']))
                            ->body(new HtmlString($list.'<br><br>Perkiraan total views: ±'.number_format($pick['views'], 0, ',', '.').'. Sisa budget: '.$f($pick['left']).'. Lanjutkan dengan DM, minta izin pakai video, lalu ubah status ke Deal.'))
                            ->persistent()->send();
                    }),
                Action::make('csv')->label('Unduh daftar')->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
                    ->action(fn () => response()->streamDownload(fn () => print (KolBudget::csv()), 'daftar-kol-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv'])),
                Action::make('guide')->label('Metrik wajib')->icon(Heroicon::OutlinedClipboardDocumentCheck)->color('gray')
                    ->modalHeading('Metrik wajib KOL')->modalSubmitAction(false)->modalCancelActionLabel('Tutup')
                    ->modalContent(fn () => new HtmlString(view('filament.kol-metrics')->render())),
            ])->label('Lainnya')->icon(Heroicon::OutlinedEllipsisHorizontal)->button()->color('gray'),
            $this->apifyAction(),
            CreateAction::make()->label('Tambah manual'),
        ];
    }

    /** Setup Apify: data asli akun KOL (followers, engagement, views) + angka posting otomatis. */
    private function apifyAction(): Action
    {
        $ok = Apify::enabled();

        return Action::make('apify')->label('Data asli (Apify)')->icon(Heroicon::OutlinedCircleStack)->color('gray')
            ->badge($ok ? '✓' : '!')->badgeColor($ok ? 'success' : 'warning')
            ->modalHeading('Data asli KOL dari Apify')
            ->modalDescription(new HtmlString(($ok ? '<b>✓ Tersambung'.(($u = Setting::get('apify_user')) ? ': '.e($u) : '').'</b>'.(($use = Setting::get('apify_usage')) ? ' · terpakai bulan ini $'.e(str_replace('/', ' dari $', $use)) : '').'. ' : '<b>✗ Belum tersambung.</b> ')
                .(($err = Setting::get('apify_error')) ? '<br>⚠ '.e($err).' ' : '')
                .(($log = Setting::get('apify_log')) ? '<br>Terakhir: '.e($log).'. ' : '')
                .'<br>Setelah tersambung, KOL baru otomatis diisi angka asli (followers, engagement, rata-rata views, keaktifan, tanda followers palsu) dan angka posting KOL diperbarui sendiri. Kredit gratis Apify ±$5/bulan; ada rem otomatis.'))
            ->fillForm(fn () => ['apify_token' => Setting::get('apify_token'), 'apify_cap' => Apify::cap(), 'apify_auto' => Apify::autoOn()])
            ->schema([
                SetupGuide::steps([
                    ['Daftar / masuk Apify (boleh pakai akun Google), lalu buka halaman <b>API & Integrations</b>.', 'Buka Apify' => 'https://console.apify.com/settings/integrations'],
                    'Di <b>Personal API tokens</b> klik ikon salin pada token.',
                    'Tempel di kolom di bawah › <b>Simpan</b> › klik <b>Tes koneksi</b>.',
                ]),
                TextInput::make('apify_token')->label('API token Apify')->password()->revealable()->maxLength(200)
                    ->dehydrateStateUsing(fn ($state) => filled($state) ? trim((string) $state) : null),
                Grid::make(2)->schema([
                    TextInput::make('apify_cap')->label('Rem pemakaian per bulan')->numeric()->minValue(0.5)->maxValue(500)->step(0.5)->prefix('$')
                        ->helperText('Berhenti otomatis di angka ini. Kredit gratis = $5.'),
                    Toggle::make('apify_auto')->label('Isi otomatis KOL baru & angka posting')->inline(false),
                ]),
                Text::make(new HtmlString('<span style="font-size:12px;opacity:.7">Jangan kirim token ke chat siapa pun. Data yang diambil hanya data publik akun KOL.</span>')),
            ])
            ->modalSubmitActionLabel('Simpan')
            ->extraModalFooterActions([
                Action::make('apifyTest')->label('Tes koneksi')->icon(Heroicon::OutlinedSignal)->color('gray')
                    ->visible(fn () => Apify::enabled())
                    ->action(function () {
                        try {
                            $u = Apify::usage();
                            Notification::make()->success()->title('Tersambung: '.$u['user'])->body('Terpakai bulan ini $'.$u['used'].' dari $'.$u['limit'].'. Rem di $'.Apify::cap().'.')->send();
                        } catch (Throwable $e) {
                            Setting::putMany(['apify_error' => Str::limit($e->getMessage(), 250)]);
                            Notification::make()->danger()->title('Belum tersambung')->body($e->getMessage())->persistent()->send();
                        }
                    }),
                Action::make('apifyNow')->label('Ambil data sekarang')->icon(Heroicon::OutlinedArrowPath)->color('gray')
                    ->visible(fn () => Apify::enabled())
                    ->requiresConfirmation()->modalHeading('Ambil data asli sekarang?')
                    ->modalDescription('Maks 10 KOL Instagram/TikTok yang belum punya data asli (atau datanya > 30 hari). Butuh ±30–120 detik.')
                    ->cancelParentActions()
                    ->action(function () {
                        $kols = Kol::query()->whereIn('platform', ['instagram', 'tiktok'])->where('status', '!=', 'ditolak')
                            ->where(fn ($q) => $q->whereNull('apify_at')->orWhere('apify_at', '<', now()->subDays(Apify::FRESH_DAYS)))
                            ->orderByRaw('apify_at is not null')->orderBy('apify_at')->limit(40)->get()->filter(fn (Kol $k) => Apify::supports($k))->take(10);
                        if ($kols->isEmpty()) {
                            Notification::make()->success()->title('Semua KOL sudah punya data asli terbaru')->send();

                            return;
                        }
                        @set_time_limit(300);
                        try {
                            $r = Apify::enrichMany($kols);
                            Notification::make()->success()->title($r['done'].' KOL diperbarui dengan data asli')
                                ->body(trim(($r['missing'] ? $r['missing'].' akun tidak ditemukan (cek @akun). ' : '').($r['rejected'] ? $r['rejected'].' ternyata akun usaha sejenis, dipindah ke Tidak lanjut.' : '')) ?: null)->send();
                        } catch (Throwable $e) {
                            Setting::putMany(['apify_error' => Str::limit($e->getMessage(), 250)]);
                            Notification::make()->danger()->title('Gagal mengambil data')->body($e->getMessage())->persistent()->send();
                        }
                    }),
            ])
            ->action(function (array $data) {
                $token = $data['apify_token'] ?? null;
                Setting::putMany(['apify_token' => $token, 'apify_cap' => (float) ($data['apify_cap'] ?: 4.5), 'apify_auto' => (bool) $data['apify_auto'], 'apify_error' => null]);
                if (! $token) {
                    Notification::make()->success()->title('Tersimpan')->send();

                    return;
                }
                try {
                    $u = Apify::usage();
                    Notification::make()->success()->title('Tersambung: '.$u['user'])->body('KOL baru akan diisi data asli otomatis. Terpakai bulan ini $'.$u['used'].' dari $'.$u['limit'].'.')->send();
                } catch (Throwable $e) {
                    Setting::putMany(['apify_error' => Str::limit($e->getMessage(), 250)]);
                    Notification::make()->danger()->title('Tersimpan, tapi belum tersambung')->body($e->getMessage())->persistent()->send();
                }
            });
    }
}
