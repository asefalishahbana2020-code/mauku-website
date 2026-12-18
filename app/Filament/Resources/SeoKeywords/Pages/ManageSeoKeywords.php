<?php

namespace App\Filament\Resources\SeoKeywords\Pages;

use App\Filament\Pages\GscSettings;
use App\Filament\Resources\SeoKeywords\SeoKeywordResource;
use App\Models\SeoKeyword;
use App\Models\Setting;
use App\Services\GscApi;
use App\Services\SeoWriter;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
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
            .(GscApi::enabled() ? ' · ranking otomatis dari Search Console'.(($t = Setting::get('gsc_synced_at')) ? ' ('.Carbon::parse($t)->translatedFormat('d M H:i').')' : '') : ' · sambungkan Search Console agar ranking otomatis');
    }

    protected function getHeaderActions(): array
    {
        return [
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
                        ->body($added ? 'Mulai dari prioritas Tinggi: klik "Buat halaman".' : 'Semua rekomendasi sudah ada di daftar / sudah punya halaman.')->send();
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
