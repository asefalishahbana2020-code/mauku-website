<?php

namespace App\Filament\Resources\Leads\Pages;

use App\Filament\Resources\Leads\LeadResource;
use App\Models\Visit;
use App\Support\ChatReader;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

class ManageLeads extends ManageRecords
{
    protected static string $resource = LeadResource::class;

    public function getSubheading(): ?string
    {
        return 'Setiap chat dari tombol WhatsApp muncul di sini. Tempel chat pelanggan agar status Qualified & Booking terisi otomatis.';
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
            Action::make('settings')->label('Pengaturan iklan')->icon(Heroicon::OutlinedCog6Tooth)->color('gray')
                ->url(fn () => \App\Filament\Pages\AdSettings::getUrl()),
        ];
    }
}
