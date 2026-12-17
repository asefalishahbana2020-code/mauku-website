<?php

namespace App\Filament\Resources\GbpPosts\Pages;

use App\Filament\Resources\GbpPosts\GbpPostResource;
use App\Models\GbpPost;
use App\Models\Service;
use App\Services\GbpWriter;
use App\Services\KolHashtags;
use App\Services\SeoWriter;
use App\Support\MarketTarget;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Throwable;

class ManageGbpPosts extends ManageRecords
{
    protected static string $resource = GbpPostResource::class;

    public function getSubheading(): ?string
    {
        return 'Postingan rutin membuat Mauku lebih sering muncul di Google Maps. Cukup 1 postingan per minggu: AI menulis, Bapak salin ke Google, lalu kunjungan & chat WA dari tiap postingan tercatat di sini.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('write')->label('Tulis dengan AI')->icon(Heroicon::OutlinedSparkles)
                ->disabled(! SeoWriter::enabled())
                ->tooltip(SeoWriter::enabled() ? null : 'Isi token AI dulu di Pengaturan › WhatsApp & AI › Token AI')
                ->modalHeading('Tulis postingan Google Maps')
                ->modalDescription('AI menulis teks tanpa harga, diskon, nomor telepon atau link (aturan Google). Butuh sekitar 10–30 detik.')
                ->modalSubmitActionLabel('Tulis sekarang')
                ->schema([
                    Select::make('type')->label('Jenis postingan')->options(GbpPost::TYPES)->default('layanan')->required(),
                    Select::make('persona')->label('Untuk persona (opsional)')->options(fn () => array_combine(MarketTarget::personaNames(), MarketTarget::personaNames()) ?: [])
                        ->helperText('Diatur di menu Target Pasar.'),
                    Select::make('service')->label('Layanan yang diangkat (opsional)')
                        ->options(fn () => Service::visible()->pluck('name', 'name')->all())->searchable(),
                    TextInput::make('area')->label('Area sasaran (opsional)')->placeholder('mis. Harapan Indah, Bekasi Timur')->maxLength(80)
                        ->datalist(preg_split('/\s*,\s*/', KolHashtags::DEFAULT_AREAS['Bekasi'])),
                    TextInput::make('topic')->label('Arahan tambahan (opsional)')->placeholder('mis. musim hujan, persiapan lebaran, ibu baru melahirkan')->maxLength(150),
                ])
                ->action(function (array $data) {
                    try {
                        GbpWriter::write($data['type'], (string) ($data['service'] ?? ''), (string) ($data['area'] ?? ''), (string) ($data['topic'] ?? ''), (string) ($data['persona'] ?? ''));
                        Notification::make()->success()->title('Postingan siap')
                            ->body('Klik teksnya untuk menyalin, lalu ikuti "Cara posting".')->send();
                    } catch (Throwable $e) {
                        Notification::make()->danger()->title('AI gagal menulis')->body($e->getMessage())->persistent()->send();
                    }
                }),
            Action::make('how')->label('Cara posting')->icon(Heroicon::OutlinedQuestionMarkCircle)->color('gray')
                ->modalHeading('Cara posting di Google Maps (±2 menit)')->modalSubmitAction(false)->modalCancelActionLabel('Tutup')
                ->modalContent(fn () => new HtmlString('<ol style="display:grid;gap:10px;padding-left:18px;list-style:decimal;line-height:1.5">'
                    .'<li>Di menu ini, klik <b>teks postingan</b> untuk menyalin.</li>'
                    .'<li>Buka <b>Google Maps</b> di HP (akun pemilik bisnis) → ketuk <b>Bisnis Anda</b> → <b>Tambahkan pembaruan</b>. Di komputer: cari "Mauku" di Google → <b>Tambahkan pembaruan</b>.</li>'
                    .'<li><b>Tempel teks</b>, lalu tambahkan <b>1 foto</b> sesuai ide foto (model Asia, terapis tidak terlihat).</li>'
                    .'<li>Pilih tombol <b>Pelajari lebih lanjut</b>, lalu tempel link dari kolom <b>Salin link</b> di sini.</li>'
                    .'<li>Klik <b>Posting</b>. Kembali ke sini, klik <b>Sudah diposting</b>.</li>'
                    .'</ol><p style="margin-top:14px;opacity:.7">Link khusus membuat kunjungan dan chat WA dari postingan ini terhitung sendiri. Postingan tetap tampil di profil Google, jadi posting rutin tiap minggu.</p>')),
            CreateAction::make()->label('Tulis manual')->color('gray'),
        ];
    }
}
