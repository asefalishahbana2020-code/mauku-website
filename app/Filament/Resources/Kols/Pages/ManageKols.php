<?php

namespace App\Filament\Resources\Kols\Pages;

use App\Filament\Resources\Kols\KolResource;
use App\Models\Kol;
use App\Services\KolScout;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Throwable;

class ManageKols extends ManageRecords
{
    protected static string $resource = KolResource::class;

    public function getSubheading(): ?string
    {
        return 'Daftar KOL dan media lokal per cabang. Setiap KOL punya link khusus (/k/nama) sehingga kunjungan, chat WA, dan booking dari KOL itu tercatat otomatis.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('scout')->label('Cari KOL AI')->icon(Heroicon::OutlinedSparkles)
                ->disabled(! KolScout::enabled())
                ->tooltip(KolScout::enabled() ? null : 'Isi token Gemini di Pengaturan situs › Tracking & iklan')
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
                            ->body(($r['skipped'] ? $r['skipped'].' dilewati karena sudah ada. ' : '').'Cek profilnya, minta screenshot Insights, lalu isi metrik wajib.')->send();
                    } catch (Throwable $e) {
                        Notification::make()->danger()->title('Pencarian gagal')->body($e->getMessage())->persistent()->send();
                    }
                }),
            Action::make('guide')->label('Metrik wajib')->icon(Heroicon::OutlinedClipboardDocumentCheck)->color('gray')
                ->modalHeading('Metrik wajib KOL')->modalSubmitAction(false)->modalCancelActionLabel('Tutup')
                ->modalContent(fn () => new HtmlString(view('filament.kol-metrics')->render())),
            CreateAction::make()->label('Tambah manual'),
        ];
    }
}
