<?php

namespace App\Filament\Resources\Leads\Pages;

use App\Filament\Resources\Leads\LeadResource;
use App\Services\GoogleAdsOffline;
use App\Models\Setting;
use App\Models\Visit;
use App\Support\ChatReader;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;

class ManageLeads extends ManageRecords
{
    protected static string $resource = LeadResource::class;

    public function getSubheading(): ?string
    {
        return 'Pelanggan yang chat lewat tombol WhatsApp. Cocokkan "Kode web" di pesan pelanggan. Klik "Tempel chat WA" agar Qualified & Booking terisi otomatis, atau tandai manual per baris.';
    }

    protected function getHeaderWidgets(): array
    {
        return [\App\Filament\Widgets\LeadFunnel::class];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('chat')->label('Tempel chat WA')->icon(Heroicon::OutlinedClipboardDocumentCheck)->color('primary')
                ->modalHeading('Tempel chat WhatsApp')
                ->modalDescription('Di WhatsApp: tekan lama pesan pertama › pilih semua pesan › Salin, lalu tempel di sini. Sistem menghitung chat, mencari kata kunci dan "Total : Rp …", lalu menandai Qualified / Booking dan mengirim ke iklan. Isi chat tidak disimpan.')
                ->modalSubmitActionLabel('Baca chat')
                ->schema([
                    Textarea::make('text')->label('Isi chat')->rows(10)->required()->maxLength(60000)
                        ->placeholder("[14.03, 16/12/2026] Rina: Halo, mau booking\nKode web: MK-7F3K2\n…\n[14.20, 16/12/2026] Mauku: Total : Rp 350.000"),
                    TextInput::make('code')->label('Kode lead (isi hanya jika tidak ada di chat)')->placeholder('MK-7F3K2')->maxLength(8),
                ])
                ->action(function (array $data) {
                    $r = ChatReader::analyze($data['text']);
                    $code = strtoupper(trim((string) ($data['code'] ?? ''))) ?: $r['code'];
                    $lead = $code ? Visit::query()->where('wa_click', true)->where('lead_code', $code)->first() : null;
                    if (! $lead) {
                        Notification::make()->warning()->title($code ? 'Kode '.$code.' tidak ada di Leads' : 'Kode web tidak ditemukan di chat')
                            ->body('Isi kolom "Kode lead" dengan kode dari pesan pertama pelanggan (mis. MK-7F3K2).')->persistent()->send();

                        return;
                    }
                    $done = ChatReader::apply($lead, $r);
                    $this->dispatch('leads-updated');
                    $info = ($r['bubbles'] !== null ? $r['bubbles'].' chat dari pelanggan. ' : '').($r['booked'] ? 'Kalimat booking ditemukan. ' : '');
                    if ($done) {
                        Notification::make()->success()->title($code.': '.implode(' + ', $done))->body($info.'Terkirim ke iklan yang sudah diatur.')->send();
                    } elseif ($lead->booked_at || ($lead->qualified_at && ! $r['booked'])) {
                        Notification::make()->info()->title($code.' sudah tercatat sebelumnya')->body($info ?: null)->send();
                    } else {
                        Notification::make()->warning()->title($code.': belum Qualified')
                            ->body($info.'Belum lebih dari '.ChatReader::rules()['min'].' chat dan tidak ada kata kunci. Lihat "Aturan chat".')->persistent()->send();
                    }
                }),
            Action::make('rules')->label('Aturan chat')->icon(Heroicon::OutlinedAdjustmentsHorizontal)->color('gray')
                ->modalHeading('Aturan baca chat')->modalSubmitActionLabel('Simpan')
                ->fillForm(fn () => ['min' => Setting::get('chat_min_msgs'), 'kw' => Setting::get('chat_qualify_keywords'), 'bk' => Setting::get('chat_booking_lines')])
                ->schema([
                    TextInput::make('min')->label('Qualified jika pelanggan mengirim lebih dari … chat')->numeric()->minValue(1)->maxValue(30)->required(),
                    Textarea::make('kw')->label('Atau jika pelanggan menulis salah satu kata ini (satu per baris)')->rows(6),
                    Textarea::make('bk')->label('Booking jika CS menulis kalimat ini (satu per baris)')->rows(4)
                        ->helperText('%VALUE% = nilai rupiah, mis. "Total : Rp %VALUE%". Spasi, titik dua, dan huruf tebal/miring WA diabaikan. Kalimat tanpa %VALUE% = booking tanpa nilai.'),
                ])
                ->action(function (array $data) {
                    Setting::putMany(['chat_min_msgs' => (int) $data['min'], 'chat_qualify_keywords' => trim((string) $data['kw']), 'chat_booking_lines' => trim((string) $data['bk'])]);
                    Notification::make()->success()->title('Aturan disimpan')->send();
                }),
            Action::make('gads')->label('Google Ads otomatis')->icon(Heroicon::OutlinedArrowPath)->color('gray')
                ->modalHeading('Kirim booking ke Google Ads otomatis')
                ->modalSubmitAction(false)->modalCancelActionLabel('Tutup')
                ->modalContent(fn () => new HtmlString(view('filament.leads-gads', [
                    'url' => GoogleAdsOffline::feedUrl(),
                    'name' => GoogleAdsOffline::conversionName(),
                    'count' => GoogleAdsOffline::rows()->count(),
                    'qname' => GoogleAdsOffline::qualifiedName(),
                    'qcount' => GoogleAdsOffline::qualifiedRows()->count(),
                ])->render())),
            Action::make('csv')->label('Unduh CSV')->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
                ->action(fn () => response()->streamDownload(fn () => print(GoogleAdsOffline::csv()), 'konversi-google-ads-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv'])),
        ];
    }
}
