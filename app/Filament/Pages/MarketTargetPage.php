<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Services\SeoWriter;
use App\Support\MarketTarget;
use App\Support\RoleGate;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Throwable;

/** Alur target: jangkau Target Audience → saring jadi ICP → kenali lewat Buyer Persona. */
class MarketTargetPage extends Page
{
    use RoleGate;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFunnel;

    protected static ?string $navigationLabel = 'Target Pasar';

    protected static string|\UnitEnum|null $navigationGroup = 'KOL & Media Lokal';

    protected static ?string $title = 'Target Pasar';

    protected static ?int $navigationSort = 0;

    protected static ?string $slug = 'target-pasar';

    protected string $view = 'filament.pages.market-target';

    public ?array $data = [];

    public function getSubheading(): ?string
    {
        return 'Alurnya: jangkau Target Audience (luas) → saring jadi ICP (pelanggan paling menguntungkan) → kenali lewat Buyer Persona (1 orang contoh). Semua fitur AI (postingan Maps, halaman SEO, laporan iklan) menulis untuk target ini.';
    }

    public function mount(): void
    {
        $this->form->fill(MarketTarget::get());
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('1. Target Audience')->description('Kelompok paling luas yang dijangkau iklan & konten. Dipakai untuk setting iklan (jenis kelamin, usia, lokasi, minat).')
                ->icon(Heroicon::OutlinedUserGroup)->columns(2)->schema([
                    TextInput::make('audience_gender')->label('Jenis kelamin')->maxLength(30)->required(),
                    TextInput::make('audience_age')->label('Usia')->maxLength(30)->required(),
                    TextInput::make('audience_location')->label('Lokasi')->maxLength(200)->columnSpanFull()->required(),
                    TagsInput::make('audience_interests')->label('Minat')->columnSpanFull()->placeholder('Ketik lalu Enter'),
                ]),
            Section::make('2. ICP (Ideal Customer Profile)')->description('Bagian dari audience yang paling cocok & paling menguntungkan: paling sering booking, dekat, setia. Fokuskan budget ke sini.')
                ->icon(Heroicon::OutlinedAdjustmentsHorizontal)->schema([
                    TagsInput::make('icp')->label('Ciri pelanggan ideal')->placeholder('Ketik ciri lalu Enter')
                        ->helperText('Cocokkan dengan "Bukti dari data" di atas. Ubah jika data menunjukkan hal lain.'),
                ]),
            Section::make('3. Buyer Persona')->description('Satu orang contoh dari ICP, lengkap dengan cerita & motivasinya. Persona adalah gambaran, bukan data pelanggan asli.')
                ->icon(Heroicon::OutlinedUser)->schema([
                    Repeater::make('personas')->hiddenLabel()->maxItems(5)->collapsible()->collapsed()->reorderable()
                        ->itemLabel(fn (array $state) => trim(($state['name'] ?? '').(filled($state['age'] ?? null) ? ', '.$state['age'].' th' : '')) ?: 'Persona baru')
                        ->addActionLabel('Tambah persona')->columns(2)
                        ->schema([
                            TextInput::make('name')->label('Nama panggilan')->required()->maxLength(40),
                            TextInput::make('age')->label('Usia')->maxLength(10),
                            Textarea::make('profile')->label('Siapa dia')->rows(2)->maxLength(300)->columnSpanFull(),
                            Textarea::make('needs')->label('Kebutuhan / masalah')->rows(2)->maxLength(300),
                            Textarea::make('worries')->label('Kekhawatiran sebelum booking')->rows(2)->maxLength(300),
                            Textarea::make('where')->label('Di mana dia bisa dijangkau')->rows(2)->maxLength(300),
                            Textarea::make('message')->label('Pesan yang membuatnya tertarik')->rows(2)->maxLength(300),
                            TextInput::make('services')->label('Layanan yang cocok')->maxLength(200)->columnSpanFull(),
                        ]),
                ]),
        ]);
    }

    public function save(): void
    {
        Setting::putMany(['market_target' => $this->form->getState()]);
        Notification::make()->success()->title('Target pasar disimpan')->body('Semua fitur AI memakai target ini mulai sekarang.')->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('ai')->label('Susun ulang dengan AI')->icon(Heroicon::OutlinedSparkles)
                ->disabled(! SeoWriter::enabled())
                ->tooltip(SeoWriter::enabled() ? null : 'Isi token AI dulu di Pengaturan › WhatsApp & AI › Token AI')
                ->requiresConfirmation()
                ->modalHeading('Susun ICP & persona dengan AI')
                ->modalDescription('AI membaca layanan Mauku dan data booking 180 hari terakhir, lalu mengisi ICP dan 3 persona. Hasilnya muncul di form, periksa dulu lalu klik Simpan.')
                ->modalSubmitActionLabel('Susun')
                ->action(fn () => $this->generate()),
            Action::make('save')->label('Simpan')->action(fn () => $this->save()),
        ];
    }

    public function generate(): void
    {
        $ev = MarketTarget::evidence();
        $data = 'Booking 180 hari: '.$ev['bookings'].', chat WA: '.$ev['chats']
            .'. Sumber booking terbanyak: '.(collect($ev['channels'])->map(fn ($n, $k) => "$k ($n)")->implode(', ') ?: 'belum ada data')
            .'. Kota/area booking terbanyak: '.(collect($ev['cities'])->map(fn ($n, $k) => "$k ($n)")->implode(', ') ?: 'belum ada data').'.';
        $prompt = "Kamu ahli strategi pemasaran lokal UMKM. Susun ICP dan buyer persona untuk bisnis ini.\n\n".SeoWriter::facts()."\n\n"
            .'Target audience saat ini: '.MarketTarget::prompt()."\n\nData nyata: {$data}\n\n"
            ."ATURAN: semua wanita (pelanggan anak lewat ibunya). Hanya pakai layanan yang ada di daftar. Jangan mengarang angka statistik. Persona adalah gambaran fiktif yang realistis untuk Bekasi.\n"
            ."Jawab HANYA JSON dalam blok ```json:\n"
            .'{"icp":["4-5 ciri singkat"],"personas":[{"name":"","age":"","profile":"","needs":"","worries":"","where":"","message":"","services":""}]} (tepat 3 persona)';
        try {
            $d = SeoWriter::object(SeoWriter::askPublic($prompt, 0.6));
            $icp = array_values(array_filter(array_map(fn ($s) => mb_substr(strip_tags((string) $s), 0, 160), (array) ($d['icp'] ?? []))));
            $keys = ['name' => 40, 'age' => 10, 'profile' => 300, 'needs' => 300, 'worries' => 300, 'where' => 300, 'message' => 300, 'services' => 200];
            $personas = collect((array) ($d['personas'] ?? []))->filter(fn ($p) => is_array($p) && filled($p['name'] ?? null))->take(5)
                ->map(fn ($p) => collect($keys)->mapWithKeys(fn ($len, $k) => [$k => mb_substr(strip_tags((string) ($p[$k] ?? '')), 0, $len)])->all())->values()->all();
            if (! $icp || ! $personas) {
                throw new \RuntimeException('AI tidak memberi hasil yang bisa dipakai. Coba lagi.');
            }
            $state = $this->form->getRawState();
            $state['icp'] = $icp;
            $state['personas'] = $personas;
            $this->form->fill($state);
            Notification::make()->success()->title('Draft dari AI siap')->body('Periksa ICP & persona, ubah bila perlu, lalu klik Simpan.')->persistent()->send();
        } catch (Throwable $e) {
            Notification::make()->danger()->title('AI gagal')->body($e->getMessage())->send();
        }
    }

    protected function getViewData(): array
    {
        return ['ev' => MarketTarget::evidence()];
    }
}
