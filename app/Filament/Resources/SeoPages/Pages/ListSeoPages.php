<?php

namespace App\Filament\Resources\SeoPages\Pages;

use App\Filament\Resources\Kols\KolResource;
use App\Filament\Resources\SeoPages\SeoPageResource;
use App\Services\KolHashtags;
use App\Services\SeoWriter;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Icons\Heroicon;
use Throwable;

class ListSeoPages extends ListRecords
{
    protected static string $resource = SeoPageResource::class;

    public function getSubheading(): ?string
    {
        return 'Halaman khusus per area untuk merebut kata kunci lokal di Google (mis. "pijat panggilan bekasi timur"). Dibuat agen AI sesuai permintaan, Bapak cek lalu terbitkan.';
    }

    protected function getHeaderActions(): array
    {
        $areas = collect(KolHashtags::DEFAULT_AREAS)->flatMap(fn ($v) => array_map('trim', explode(',', $v)))->values()->all();

        return [
            Action::make('ai')->label('Buat dengan AI')->icon(Heroicon::OutlinedSparkles)->color('primary')
                ->disabled(! SeoWriter::enabled())
                ->tooltip(SeoWriter::enabled() ? null : 'Isi token AI dulu di Pengaturan situs → AI')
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
                        CheckboxList::make('alt')->label('Kata kunci pendukung (maks 4)')->maxItems(4)->columns(2)
                            ->options(fn (Get $get) => collect($get('suggestions') ?? [])->pluck('keyword', 'keyword')->all()),
                        Textarea::make('notes')->label('Catatan untuk AI (opsional)')->rows(2)->placeholder('mis. tekankan home care untuk ibu baru melahirkan'),
                        Toggle::make('publish')->label('Langsung terbitkan')->helperText('Saran: biarkan mati, baca dulu hasilnya, lalu klik Terbitkan.'),
                    ]),
                ])
                ->action(function (array $data) {
                    $kw = trim((string) ($data['custom'] ?? '')) ?: (string) ($data['keyword'] ?? '');
                    try {
                        $page = SeoWriter::write((string) $data['branch'], (string) $data['area'], $kw,
                            array_values(array_diff($data['alt'] ?? [], [$kw])), (string) ($data['notes'] ?? ''), (bool) ($data['publish'] ?? false));
                    } catch (Throwable $e) {
                        Notification::make()->danger()->title('Gagal menulis halaman')->body($e->getMessage())->persistent()->send();

                        return;
                    }
                    Notification::make()->success()->title('Halaman "'.$page->h1.'" selesai ditulis')
                        ->body(($page->status === 'published' ? 'Sudah terbit.' : 'Masih draft.').' '.$page->wordCount().' kata. Silakan cek lalu terbitkan.')->persistent()->send();
                    $this->redirect(SeoPageResource::getUrl('edit', ['record' => $page]));
                }),
        ];
    }
}
