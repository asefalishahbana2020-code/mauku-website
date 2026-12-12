<?php

namespace App\Filament\Resources\RankKeywords\Pages;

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
        return 'Gratis, dicatat manual 1x seminggu: klik "Buka Maps" → hitung urutan Mauku di hasil pencarian → klik "Catat posisi". Hijau = 3 besar (paling banyak diklik), kuning = 4–10, merah = di luar 10. Tips: cek dari HP dengan lokasi di area tersebut agar hasilnya mirip yang dilihat pelanggan.';
    }

    protected function getHeaderActions(): array
    {
        $areas = preg_split('/\s*,\s*/', KolHashtags::DEFAULT_AREAS['Bekasi']);

        return [
            Action::make('quick')->label('Tambah cepat')->icon(Heroicon::OutlinedSquaresPlus)->color('gray')
                ->modalHeading('Tambah kata kunci per kecamatan')
                ->modalDescription('Setiap kata kunci dipasangkan dengan setiap area. Mulai sedikit saja, mis. 2 kata kunci × 3 area = 6 pencarian per minggu.')
                ->modalSubmitActionLabel('Tambahkan')
                ->schema([
                    TagsInput::make('keywords')->label('Kata kunci')->default(['pijat panggilan', 'spa'])->suggestions(RankTracker::DEFAULT_TEMPLATES)->required()
                        ->helperText('Ketik lalu tekan Enter. Tulis seperti orang mencari, tanpa nama kota.'),
                    CheckboxList::make('areas')->label('Area')->options(array_combine($areas, $areas))->columns(2)->default(array_slice($areas, 0, 3))->required(),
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
            CreateAction::make()->label('Tambah satu')->color('gray'),
        ];
    }
}
