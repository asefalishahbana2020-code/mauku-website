<?php

namespace App\Filament\Resources\GbpPosts\Pages;

use App\Filament\Resources\GbpPosts\GbpPostResource;
use App\Models\GbpPost;
use App\Models\Service;
use App\Models\Setting;
use App\Services\ArticleAutopilot;
use App\Services\GbpApi;
use App\Services\GbpAutopilot;
use App\Services\GbpWriter;
use App\Services\KolHashtags;
use App\Services\SeoWriter;
use App\Support\MarketTarget;
use App\Support\SetupGuide;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Text;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Throwable;

class ManageGbpPosts extends ManageRecords
{
    protected static string $resource = GbpPostResource::class;

    public function mount(): void
    {
        parent::mount();
        GbpPost::ensureArticles();
        if ($msg = session()->pull('gbp_flash')) {
            $ok = str_starts_with($msg, 'ok:');
            Notification::make()->{$ok ? 'success' : 'danger'}()->title($ok ? 'Google tersambung' : 'Belum tersambung')
                ->body($ok ? substr($msg, 3) : $msg)->persistent()->send();
        }
    }

    public function getSubheading(): ?string
    {
        $next = GbpAutopilot::nextRun();

        return 'AI menulis + membuat foto, lalu tayang di Google Maps.'
            .($next ? ' Berikutnya: '.$next->translatedFormat('l d M, H.i').' WIB.' : ' Jadwal belum aktif.')
            .(GbpApi::connected() ? '' : ' Google belum tersambung.');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('writeNow')->label('Buat postingan')->icon(Heroicon::OutlinedSparkles)
                ->disabled(! SeoWriter::enabled())
                ->tooltip(SeoWriter::enabled() ? 'AI memilih topik, menulis, dan membuat foto (±30–60 detik)' : 'Isi token AI dulu di Pengaturan › WhatsApp & AI › Token AI')
                ->action(function () {
                    @set_time_limit(300);
                    try {
                        GbpWriter::auto();
                        Notification::make()->success()->title('Postingan siap direview')
                            ->body('Klik "Review" pada baris teratas.'.(GbpWriter::$imageError ? ' Foto belum jadi: '.Str::limit(GbpWriter::$imageError, 120) : ''))->send();
                    } catch (Throwable $e) {
                        Notification::make()->danger()->title('AI gagal menulis')->body($e->getMessage())->persistent()->send();
                    }
                }),
            $this->scheduleAction(),
            $this->connectAction(),
            ActionGroup::make([
                Action::make('write')->label('Buat dengan arahan')->icon(Heroicon::OutlinedPencilSquare)
                    ->disabled(! SeoWriter::enabled())
                    ->modalHeading('Buat postingan dengan arahan')
                    ->modalSubmitActionLabel('Buat sekarang')
                    ->schema([
                        Select::make('type')->label('Jenis postingan')->options(GbpPost::TYPES)->default('layanan')->required(),
                        Select::make('persona')->label('Untuk persona (opsional)')->options(fn () => array_combine(MarketTarget::personaNames(), MarketTarget::personaNames()) ?: []),
                        Select::make('service')->label('Layanan (opsional)')->options(fn () => Service::visible()->pluck('name', 'name')->all())->searchable(),
                        TextInput::make('area')->label('Area (opsional)')->maxLength(80)->datalist(preg_split('/\s*,\s*/', KolHashtags::DEFAULT_AREAS['Bekasi'])),
                        TextInput::make('topic')->label('Arahan (opsional)')->placeholder('mis. musim hujan, persiapan lebaran')->maxLength(150),
                    ])
                    ->action(function (array $data) {
                        @set_time_limit(300);
                        try {
                            $p = GbpWriter::write($data['type'], (string) ($data['service'] ?? ''), (string) ($data['area'] ?? ''), (string) ($data['topic'] ?? ''), (string) ($data['persona'] ?? ''));
                            $err = GbpWriter::image($p);
                            Notification::make()->success()->title('Postingan siap direview')->body($err ? 'Foto belum jadi: '.Str::limit($err, 120) : null)->send();
                        } catch (Throwable $e) {
                            Notification::make()->danger()->title('AI gagal menulis')->body($e->getMessage())->persistent()->send();
                        }
                    }),
                Action::make('how')->label('Cara posting manual')->icon(Heroicon::OutlinedQuestionMarkCircle)
                    ->modalHeading('Posting manual (bila Google belum tersambung)')->modalSubmitAction(false)->modalCancelActionLabel('Tutup')
                    ->modalContent(fn () => new HtmlString('<ol style="display:grid;gap:10px;padding-left:18px;list-style:decimal;line-height:1.5">'
                        .'<li>Klik <b>Review</b> › <b>Salin teks</b>, lalu unduh fotonya.</li>'
                        .'<li>Google Maps (akun pemilik) › <b>Bisnis Anda</b> › <b>Tambahkan pembaruan</b>.</li>'
                        .'<li>Tempel teks, tambah foto, tombol <b>Pelajari lebih lanjut</b> + link dari Review.</li>'
                        .'<li>Posting, lalu klik <b>Sudah saya posting</b> di Review.</li></ol>')),
                CreateAction::make()->label('Tulis manual')->icon(Heroicon::OutlinedPlus),
            ])->label('Lainnya')->icon(Heroicon::OutlinedEllipsisVertical)->color('gray')->button(),
        ];
    }

    private function scheduleAction(): Action
    {
        return Action::make('schedule')->label('Jadwal posting')->icon(Heroicon::OutlinedCalendarDays)->color('gray')
            ->badge(fn () => GbpAutopilot::config()['on'] ? 'Aktif' : null)->badgeColor('success')
            ->disabled(! SeoWriter::enabled())
            ->modalHeading('Jadwal postingan Google Maps otomatis')
            ->modalDescription(fn () => 'Pada hari & jam yang dipilih, AI memilih topik, menulis, membuat foto, lalu menayangkannya di Google Maps. Statusnya tercatat di menu ini (tanpa laporan WA). Google menyarankan minimal 1 postingan per minggu.'
                .(($log = Setting::get('gbp_auto_log')) ? ' Terakhir: '.$log.'.' : ''))
            ->fillForm(fn () => GbpAutopilot::config())
            ->schema([
                Toggle::make('on')->label('Aktifkan jadwal posting')->live(),
                CheckboxList::make('days')->label('Hari posting')->options(ArticleAutopilot::DAYS)->columns(7)->required()
                    ->visible(fn ($get) => $get('on'))->helperText('Disarankan 2 hari per minggu, mis. Selasa & Jumat.'),
                Grid::make(2)->visible(fn ($get) => $get('on'))->schema([
                    TimePicker::make('time')->label('Jam (WIB)')->seconds(false)->required(),
                ]),
                Toggle::make('publish')->label('Langsung tayang di Google')->visible(fn ($get) => $get('on'))
                    ->helperText(GbpApi::connected() ? 'Mati = jadi draft dulu, Bapak review.' : 'Aktif setelah Google tersambung (tombol "Sambungkan Google"). Sebelum itu jadi draft.'),
            ])
            ->modalSubmitActionLabel('Simpan jadwal')
            ->action(function (array $data) {
                $days = array_values(array_map('intval', (array) ($data['days'] ?? [])));
                Setting::putMany([
                    'gbp_auto_on' => (bool) $data['on'], 'gbp_auto_days' => $days ?: [2, 5],
                    'gbp_auto_time' => substr((string) ($data['time'] ?? '10:00'), 0, 5) ?: '10:00', 'gbp_auto_publish' => (bool) ($data['publish'] ?? false),
                ]);
                $next = GbpAutopilot::nextRun();
                Notification::make()->success()->title($data['on'] ? 'Jadwal posting aktif' : 'Jadwal posting dimatikan')
                    ->body($next ? 'Postingan berikutnya: '.$next->translatedFormat('l d M, H.i').' WIB.' : null)->send();
            });
    }

    private function connectAction(): Action
    {
        $ok = GbpApi::connected();

        return Action::make('connect')->label('Sambungkan Google')->icon(Heroicon::OutlinedLink)->color('gray')
            ->badge($ok ? '✓' : '!')->badgeColor($ok ? 'success' : 'warning')
            ->modalHeading('Tayang otomatis di Google Maps')
            ->modalDescription(new HtmlString(($ok ? '<b>✓ Tersambung: '.e(Setting::get('gbp_location_title')).'</b>. ' : '<b>✗ Belum tersambung.</b> ')
                .(($err = Setting::get('gbp_error')) ? '<br>⚠ '.e($err).' ' : '')
                .'Sekali setup, setelah itu postingan tayang sendiri. Yang disimpan hanya izin akses (bukan sandi Google).'))
            ->fillForm(fn () => ['gbp_client_id' => Setting::get('gbp_client_id'), 'gbp_client_secret' => Setting::get('gbp_client_secret')])
            ->schema([
                SetupGuide::steps([
                    ['Klik tombol ini dan isi formulir <b>permintaan akses API Google Business Profile</b> (pakai project Google Cloud yang sama dengan Search Console). Tunggu email persetujuan Google.', 'Ajukan akses API' => 'https://support.google.com/business/contact/api_default'],
                    'Google Cloud › <b>APIs & Services</b> › <b>Library</b>: aktifkan <i>My Business Account Management API</i>, <i>My Business Business Information API</i>, dan <i>Google My Business API</i>.',
                    '<b>OAuth consent screen</b>: tipe External, isi nama aplikasi, lalu <b>Publish app</b> (agar izin tidak kedaluwarsa tiap 7 hari).',
                    '<b>Credentials</b> › Create credentials › <b>OAuth client ID</b> › Web application. Di <i>Authorized redirect URIs</i> tempel: <code style="user-select:all">'.e(GbpApi::redirectUri()).'</code>',
                    'Salin <b>Client ID</b> dan <b>Client secret</b> ke kolom di bawah › <b>Simpan</b> › klik <b>Sambungkan akun Google</b> dan masuk dengan akun pemilik profil Mauku.',
                ]),
                Grid::make(2)->schema([
                    TextInput::make('gbp_client_id')->label('Client ID')->maxLength(200),
                    TextInput::make('gbp_client_secret')->label('Client secret')->password()->revealable()->maxLength(200),
                ]),
                Text::make(new HtmlString('<span style="font-size:12px;opacity:.7">Jangan kirim Client secret ke chat siapa pun.</span>')),
            ])
            ->modalSubmitActionLabel('Simpan')
            ->extraModalFooterActions([
                Action::make('oauth')->label('Sambungkan akun Google')->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->visible(fn () => GbpApi::hasClient())
                    ->action(function () {
                        $state = Str::random(40);
                        session()->put('gbp_oauth_state', $state);
                        $this->redirect(GbpApi::authUrl($state));
                    }),
                Action::make('gbpTest')->label('Tes koneksi')->icon(Heroicon::OutlinedSignal)->color('gray')
                    ->visible(fn () => GbpApi::connected())
                    ->action(function () {
                        try {
                            $t = GbpApi::test();
                            Notification::make()->success()->title('Tersambung: '.$t)->send();
                        } catch (Throwable $e) {
                            Setting::putMany(['gbp_error' => Str::limit($e->getMessage(), 250)]);
                            Notification::make()->danger()->title('Belum tersambung')->body($e->getMessage())->persistent()->send();
                        }
                    }),
            ])
            ->action(function (array $data) {
                $id = trim((string) ($data['gbp_client_id'] ?? ''));
                $secret = trim((string) ($data['gbp_client_secret'] ?? ''));
                $changed = $id !== (string) Setting::get('gbp_client_id');
                Setting::putMany(['gbp_client_id' => $id ?: null, 'gbp_client_secret' => $secret ?: null]
                    + ($changed ? ['gbp_refresh_token' => null, 'gbp_location' => null] : []));
                Notification::make()->success()->title('Tersimpan')->body($id && $secret ? 'Buka lagi tombol ini, lalu klik "Sambungkan akun Google".' : null)->send();
            });
    }
}
