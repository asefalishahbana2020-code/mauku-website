<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Models\WaMessage;
use App\Services\AiAnalyst;
use App\Services\CsWa\CsAi;
use App\Services\CsWa\Sendwia;
use App\Support\RoleGate;
use BackedEnum;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Throwable;

/** Setup CS WhatsApp AI (Sendwia Official): kunci, nomor, webhook, saklar AI, pengetahuan tambahan, barcode nomor CS. */
class CsSettings extends SiteSettings
{
    use RoleGate;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftEllipsis;

    protected static ?string $navigationLabel = 'WhatsApp otomatis';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?string $title = 'CS WhatsApp AI';

    protected static ?int $navigationSort = 5;

    protected static ?string $slug = 'cs-whatsapp';

    /** Satu menu untuk CS AI dan Pesan otomatis (tab). */
    public static function getNavigationItemActiveRoutePattern(): string|array
    {
        return [static::getRouteName(), Settings\MessageSettings::getRouteName()];
    }

    public function getSubheading(): ?string
    {
        return 'AI menjawab harga, promo, alamat & jam buka 24 jam. Booking, komplain, atau pelanggan ketik STAF → otomatis diteruskan ke CS manusia di menu Chat WhatsApp.';
    }

    protected function plain(): ?array
    {
        $accounts = (array) Setting::get('cs_accounts', []);

        return [
            Section::make('1. Sambungkan Sendwia')
                ->description('Sendwia › Pengaturan › API Keys › buat key › salin & tempel di sini. Jangan kirim key ke chat siapa pun.')
                ->columns(2)->schema([
                    TextInput::make('cs_sendwia_key')->label('API key Sendwia')->password()->revealable()->maxLength(300),
                    Select::make('cs_account_id')->label('Nomor CS')->native(false)
                        ->options(collect($accounts)->mapWithKeys(fn ($a, $id) => [$id => $a['name'].' · +'.$a['phone']])->all())
                        ->helperText($accounts ? 'Nomor yang dijawab AI.' : 'Simpan API key, lalu klik "Ambil daftar nomor".'),
                ]),
            Section::make('2. Saklar AI')->columns(2)->schema([
                Toggle::make('cs_ai_on')->label('CS AI menjawab otomatis')
                    ->helperText(AiAnalyst::enabled() ? 'Mati = semua chat masuk ke CS manusia (Chat WhatsApp).' : 'Isi dulu token AI (Gemini/DeepSeek) di Pengaturan › Token AI.'),
            ]),
            Section::make('3. Pengetahuan tambahan')
                ->description('Harga & durasi diambil otomatis dari menu Layanan, promo dari menu Promo (hanya promo otomatis, kode voucher tidak disebut), alamat & jam buka dari Isi website. Tulis di sini info lain yang sering ditanya.')
                ->schema([
                    Textarea::make('cs_knowledge')->label('Catatan untuk AI')->rows(6)->maxLength(4000)
                        ->placeholder("Contoh:\n- Pembayaran: tunai, QRIS, transfer.\n- Home care minimal 2 jam sebelumnya.\n- Anak minimal usia 3 tahun untuk spa anak."),
                    TextInput::make('cs_handoff_text')->label('Pesan saat diteruskan ke CS')->placeholder(CsAi::HANDOFF)->maxLength(500),
                    TextInput::make('cs_notice')->label('Pemberitahuan (dikirim sekali di jawaban AI pertama)')->placeholder(CsAi::NOTICE)->maxLength(300),
                ]),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            View::make('filament.partials.wa-tabs')->viewData(['active' => 'cs']),
            View::make('filament.pages.cs-settings'),
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label('Simpan')->submit('save'),
                        Action::make('accounts')->label('Ambil daftar nomor')->color('gray')->action(fn () => $this->fetchAccounts()),
                        Action::make('webhook')->label('Sambungkan webhook')->color('gray')->action(fn () => $this->connectWebhook()),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $acc = (array) Setting::get('cs_accounts', []);
        $data['cs_account_phone'] = $acc[$data['cs_account_id'] ?? '']['phone'] ?? null;
        $data['cs_ai_on'] = (bool) ($data['cs_ai_on'] ?? false);
        Setting::putMany($data);
        Notification::make()->success()->title('Disimpan')->send();
    }

    public function fetchAccounts(): void
    {
        Setting::putMany(['cs_sendwia_key' => $this->form->getState()['cs_sendwia_key'] ?? null]);
        try {
            $list = Sendwia::accounts();
        } catch (Throwable $e) {
            Notification::make()->danger()->title('Gagal mengambil nomor')->body($e->getMessage())->persistent()->send();

            return;
        }
        Setting::putMany(['cs_accounts' => $list]);
        if (count($list) === 1 && ! Setting::get('cs_account_id')) {
            $id = array_key_first($list);
            Setting::putMany(['cs_account_id' => $id, 'cs_account_phone' => $list[$id]['phone']]);
        }
        Notification::make()->success()->title(count($list).' nomor ditemukan')->body('Pilih Nomor CS lalu Simpan.')->send();
        $this->redirect(static::getUrl());
    }

    public function connectWebhook(): void
    {
        try {
            Sendwia::registerWebhook(route('hook.sendwia'));
        } catch (Throwable $e) {
            Notification::make()->danger()->title('Webhook belum tersambung')->body($e->getMessage())->persistent()->send();

            return;
        }
        Notification::make()->success()->title('Webhook tersambung')->body('Pesan WhatsApp masuk sekarang diteruskan ke website.')->send();
    }

    /** Status untuk kartu di atas form. */
    public function status(): array
    {
        $phone = (string) Setting::get('cs_account_phone');

        return [
            'key' => filled(Setting::get('cs_sendwia_key')),
            'phone' => $phone,
            'webhook' => filled(Setting::get('cs_webhook_secret')),
            'ai' => (bool) Setting::get('cs_ai_on'),
            'ai_key' => AiAnalyst::enabled(),
            'last_in' => WaMessage::query()->where('direction', 'in')->max('created_at'),
            'qr' => $phone ? self::qr($phone) : null,
            'link' => $phone ? self::link($phone) : null,
        ];
    }

    public static function link(string $phone): string
    {
        return 'https://wa.me/'.$phone.'?text='.rawurlencode('Halo Mauku, saya mau tanya');
    }

    public static function qr(string $phone): string
    {
        return (new QRCode(new QROptions(['outputType' => QRCode::OUTPUT_MARKUP_SVG, 'outputBase64' => false, 'eccLevel' => QRCode::ECC_M,
            'addQuietzone' => true, 'svgViewBoxSize' => null, 'drawLightModules' => false, 'moduleValues' => []])))->render(self::link($phone));
    }

    public function downloadQr()
    {
        $phone = (string) Setting::get('cs_account_phone');
        abort_unless($phone, 404);

        return response()->streamDownload(fn () => print (self::qr($phone)), 'qr-cs-mauku.svg', ['Content-Type' => 'image/svg+xml']);
    }
}
