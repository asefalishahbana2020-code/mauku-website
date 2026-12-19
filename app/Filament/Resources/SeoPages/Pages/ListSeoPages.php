<?php

namespace App\Filament\Resources\SeoPages\Pages;

use App\Filament\Resources\SeoKeywords\Pages\ManageSeoKeywords;
use App\Filament\Resources\SeoKeywords\SeoKeywordResource;
use App\Filament\Resources\SeoPages\SeoPageResource;
use App\Models\GbpPost;
use App\Models\SeoPage;
use App\Services\ArticleAutopilot;
use App\Services\SeoWriter;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListSeoPages extends ListRecords
{
    protected static string $resource = SeoPageResource::class;

    public function mount(): void
    {
        parent::mount();
        GbpPost::ensureArticles();
    }

    public function getSubheading(): ?string
    {
        $live = SeoPage::query()->published()->count();
        $draft = SeoPage::query()->where('status', 'draft')->count();
        $next = ArticleAutopilot::nextRun();

        $maps = SeoPage::mapsPending();

        return $live.' terbit · '.$draft.' draft menunggu review · '.($maps ? $maps.' belum di Google Maps · ' : '')
            .($next ? 'jadwal berikutnya '.$next->translatedFormat('D d M H.i') : 'jadwal posting mati');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('writeNow')->label('Buat artikel')->icon(Heroicon::OutlinedSparkles)
                ->disabled(! SeoWriter::enabled())
                ->tooltip(SeoWriter::enabled() ? 'Satu klik: Gemini memilih kata kunci berikutnya (bergantian lokal & edukasi), menulis artikel + membuat foto. Hasilnya draft untuk direview (±1–2 menit).' : 'Isi token AI dulu di Pengaturan › WhatsApp & AI › Token AI')
                ->action(function () {
                    @set_time_limit(300);
                    $r = ArticleAutopilot::runOne(false);
                    if (! $r || isset($r['error'])) {
                        Notification::make()->danger()->title('Gagal membuat artikel')->body($r['error'] ?? 'Coba lagi.')->persistent()->send();

                        return;
                    }
                    Notification::make()->success()->title('Artikel siap direview')
                        ->body(($r['edu'] ? '[Edukasi] ' : '[Lokal] ').$r['h1'].' · nilai SEO '.($r['score'] ?? '-').'. Baca dulu, lalu klik "Terbitkan" di barisnya.'
                            .(SeoWriter::$imageError ? ' Foto belum berhasil dibuat: '.SeoWriter::$imageError : ''))
                        ->actions([Action::make('read')->label('Baca artikel')->url($r['url'], true)->button()])
                        ->persistent()->send();
                }),
            ManageSeoKeywords::scheduleAction()->color('gray'),
            Action::make('keywords')->label('Target kata kunci')->icon(Heroicon::OutlinedKey)->color('gray')->url(SeoKeywordResource::getUrl('index')),
            Action::make('site')->label('Lihat di website')->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')->url(url('/artikel'), true),
        ];
    }
}
