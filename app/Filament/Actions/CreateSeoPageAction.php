<?php

namespace App\Filament\Actions;

use App\Filament\Resources\Kols\KolResource;
use App\Filament\Resources\SeoPages\SeoPageResource;
use App\Models\SeoPage;
use App\Services\KolHashtags;
use App\Services\SeoWriter;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Icons\Heroicon;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Throwable;

/** Tombol "Buat dengan AI": rekomendasi kata kunci lokal → AI menulis halaman area. */
class CreateSeoPageAction
{
    public static function make(): Action
    {
        $areas = collect(KolHashtags::DEFAULT_AREAS)->flatMap(fn ($v) => array_map('trim', explode(',', $v)))->values()->all();

        return Action::make('ai')->label('Buat dengan AI')->icon(Heroicon::OutlinedSparkles)->color('primary')
            ->disabled(! SeoWriter::enabled())
            ->tooltip(SeoWriter::enabled() ? null : 'Isi token AI dulu di Pengaturan › WhatsApp & AI › Token AI')
            ->modalHeading('Buat halaman SEO area dengan AI')->modalWidth('2xl')->modalSubmitActionLabel('Tulis halaman')
            ->steps([
                Step::make('Area')->description('Area yang ingin direbut')->schema([
                    TextInput::make('branch')->label('Cabang')->default('Bekasi')->required()->datalist(KolResource::branches()),
                    TextInput::make('area')->label('Area / kecamatan / perumahan')->required()->maxLength(80)->datalist($areas)->placeholder('mis. Bekasi Timur'),
                    TextInput::make('focus')->label('Fokus layanan (opsional)')->maxLength(80)->placeholder('mis. pijat ibu hamil, kids massage'),
                    Hidden::make('suggestions')->dehydrated(false),
                ])->afterValidation(function (Get $get, Set $set) {
                    try {
                        $list = SeoWriter::keywords((string) $get('branch'), (string) $get('area'), (string) $get('focus'));
                    } catch (Throwable $e) {
                        Notification::make()->danger()->title('Gagal mencari kata kunci')->body($e->getMessage())->persistent()->send();
                        throw new Halt;
                    }
                    if (! $list) {
                        Notification::make()->warning()->title('AI belum memberi rekomendasi')->body('Coba lagi, atau ketik kata kunci sendiri di langkah berikutnya.')->send();
                    }
                    $set('suggestions', $list);
                    $set('keyword', $list[0]['keyword'] ?? null);
                }),
                Step::make('Kata kunci')->description('Pilih rekomendasi AI')->schema([
                    Radio::make('keyword')->label('Kata kunci utama')
                        ->options(fn (Get $get) => collect($get('suggestions') ?? [])->mapWithKeys(fn ($r) => [$r['keyword'] => $r['keyword'].' · prioritas '.$r['priority']])->all())
                        ->descriptions(fn (Get $get) => collect($get('suggestions') ?? [])->mapWithKeys(fn ($r) => [$r['keyword'] => $r['reason']])->all())
                        ->requiredWithout('custom'),
                    TextInput::make('custom')->label('Atau ketik kata kunci sendiri')->maxLength(70),
                    Text::make('AI menulis dengan kaidah SEO: fokus 1 kata kunci; 1 judul H1 berisi kata kunci, 4–5 subjudul H2, sub-subjudul H3 di bawahnya, dan kata kunci muncul ±1–2% dari isi (tidak dijejalkan).')->color('gray'),
                    FileUpload::make('image')->label('Foto utama halaman (opsional)')->image()->disk('public')->directory('seo')->maxSize(4096)
                        ->getUploadedFileNameForStorageUsing(fn (TemporaryUploadedFile $file, Get $get) => SeoPage::imageFileName(trim((string) $get('custom')) ?: (string) $get('keyword'), $file->getClientOriginalExtension()))
                        ->helperText('Teks alt & nama file otomatis memakai kata kunci, dan foto ini tampil saat link dibagikan. Kosongkan = Gemini membuat foto sendiri sesuai isi halaman.'),
                    Textarea::make('notes')->label('Catatan untuk AI (opsional)')->rows(2)->placeholder('mis. tekankan home care untuk ibu baru melahirkan'),
                    Toggle::make('publish')->label('Langsung terbitkan')->helperText('Saran: biarkan mati, baca dulu hasilnya, lalu klik Terbitkan.'),
                ]),
            ])
            ->action(function (array $data, $livewire) {
                $kw = trim((string) ($data['custom'] ?? '')) ?: (string) ($data['keyword'] ?? '');
                try {
                    $page = SeoWriter::write((string) $data['branch'], (string) $data['area'], $kw,
                        [], (string) ($data['notes'] ?? ''), (bool) ($data['publish'] ?? false), $data['image'] ?? null);
                } catch (Throwable $e) {
                    Notification::make()->danger()->title('Gagal menulis halaman')->body($e->getMessage())->persistent()->send();

                    return;
                }
                $st = $page->keywordStats();
                $ok = $st['density'] >= 0.8 && $st['density'] <= 2.5;
                Notification::make()->success()->title('Halaman "'.$page->h1.'" selesai ditulis')
                    ->body(($page->status === 'published' ? 'Sudah terbit.' : 'Masih draft.').' '.$st['words'].' kata · 1 H1 · '.$st['h2'].' H2 · '.$st['h3'].' H3 · '
                        .'kata kunci "'.$page->keyword.'" '.$st['count'].'× (densitas '.str_replace('.', ',', (string) $st['density']).'% '.($ok ? '✓ ideal' : '– perlu disesuaikan, klik Optimasi dengan AI').'). Silakan cek lalu terbitkan.')->persistent()->send();
                $livewire->redirect(SeoPageResource::getUrl('edit', ['record' => $page]));
            });
    }
}
