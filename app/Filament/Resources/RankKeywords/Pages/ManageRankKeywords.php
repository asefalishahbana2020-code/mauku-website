<?php

namespace App\Filament\Resources\RankKeywords\Pages;

use App\Filament\Pages\TechSettings;
use App\Filament\Resources\RankKeywords\RankKeywordResource;
use App\Models\RankKeyword;
use App\Services\KolHashtags;
use App\Services\RankTracker;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TagsInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

class ManageRankKeywords extends ManageRecords
{
    protected static string $resource = RankKeywordResource::class;

    public function getSubheading(): ?string
    {
        return 'Urutan Mauku di Google Maps saat orang mencari layanan di tiap kecamatan. Hijau = 3 besar (paling banyak diklik), kuning = 4–10, merah = di luar 10. Dicek otomatis tiap Senin pagi.'
            .(RankTracker::enabled() ? '' : ' Isi API key Serper dulu di Pengaturan › Pantau Google Maps.');
    }

    protected function getHeaderActions(): array
    {
        $areas = preg_split('/\s*,\s*/', KolHashtags::DEFAULT_AREAS['Bekasi']);

        return [
            Action::make('checkAll')->label('Cek semua sekarang')->icon(Heroicon::OutlinedArrowPath)
                ->disabled(! RankTracker::enabled())
                ->tooltip(RankTracker::enabled() ? null : 'Isi API key Serper di Pengaturan › Pantau Google Maps')
                ->requiresConfirmation()
                ->modalDescription(fn () => 'Akan mengecek '.RankKeyword::query()->where('active', true)->count().' kata kunci (1 kredit Serper per kata kunci).')
                ->action(function () {
                    [$ok, $fail, $err] = RankTracker::checkAll();
                    Notification::make()->{$fail ? 'warning' : 'success'}()
                        ->title($ok.' kata kunci dicek'.($fail ? ', '.$fail.' gagal' : ''))->body($err)->send();
                }),
            Action::make('quick')->label('Tambah cepat')->icon(Heroicon::OutlinedSquaresPlus)->color('gray')
                ->modalHeading('Tambah kata kunci per kecamatan')
                ->modalDescription('Setiap kata kunci dipasangkan dengan setiap area. Contoh: 2 kata kunci × 5 area = 10 pencarian per minggu.')
                ->modalSubmitActionLabel('Tambahkan')
                ->schema([
                    TagsInput::make('keywords')->label('Kata kunci')->default(['pijat panggilan', 'spa'])->suggestions(RankTracker::DEFAULT_TEMPLATES)->required()
                        ->helperText('Ketik lalu tekan Enter. Tulis seperti orang mencari, tanpa nama kota.'),
                    CheckboxList::make('areas')->label('Area')->options(array_combine($areas, $areas))->columns(2)->default(array_slice($areas, 0, 4))->required(),
                ])
                ->action(function (array $data) {
                    $n = 0;
                    foreach ($data['keywords'] as $kw) {
                        foreach ($data['areas'] as $area) {
                            $kw = mb_strtolower(trim($kw));
                            if ($kw === '' || RankKeyword::query()->where('keyword', $kw)->where('area', $area)->exists()) {
                                continue;
                            }
                            RankKeyword::create(['keyword' => $kw, 'area' => $area]);
                            $n++;
                        }
                    }
                    Notification::make()->success()->title($n.' kata kunci ditambahkan')->send();
                }),
            Action::make('settings')->label('API key')->icon(Heroicon::OutlinedKey)->color('gray')
                ->url(TechSettings::getUrl(['tab' => 'pantau-google-maps::data::tab'])),
            CreateAction::make()->label('Tambah satu')->color('gray'),
        ];
    }
}
