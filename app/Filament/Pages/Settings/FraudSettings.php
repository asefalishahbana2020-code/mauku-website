<?php

namespace App\Filament\Pages\Settings;

use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

class FraudSettings extends ErpSettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static ?string $navigationLabel = 'Anti-fraud';

    protected static ?string $title = 'Anti-fraud';

    protected static ?int $navigationSort = 5;

    protected static ?string $slug = 'pengaturan/anti-fraud';

    public function getSubheading(): ?string
    {
        return 'Hanya akun Owner untuk batal nota & ubah harga, batas diskon, tutup kasir tanpa angka, struk otomatis ke WhatsApp pelanggan, dan cek rekening di chat.';
    }

    protected function plain(): ?array
    {
        return [
            Section::make('Hanya akun Owner')
                ->description('Batal nota dan menurunkan harga layanan hanya bisa dari akun Owner. Kasir/Admin juga tidak bisa memberi diskon manual di atas batas ini (promo otomatis tetap berlaku).')
                ->schema([
                    Grid::make(2)->schema([
                        TextInput::make('erp_fraud_disc_pct')->label('Diskon manual maksimal untuk Kasir/Admin')->numeric()->minValue(0)->maxValue(100)->suffix('%')
                            ->helperText('Dihitung dari total harga layanan di nota. Promo otomatis tidak dihitung.'),
                        TextInput::make('erp_fraud_cash_tol')->label('Selisih laci yang dianggap wajar')->numeric()->minValue(0)->prefix('Rp')
                            ->helperText('Selisih di atas ini masuk catatan anti-fraud.'),
                    ]),
                ]),
            Section::make('Tutup kasir')->schema([
                Toggle::make('erp_fraud_blind')->label('Tutup kasir "buta": kasir tidak melihat angka uang seharusnya sebelum menghitung'),
                Toggle::make('erp_fraud_daily_wa')->label('Kirim laporan harian + anti-fraud otomatis ke WA Owner saat kasir ditutup')
                    ->helperText('Memakai 1 pesan per hari. Agar bisa terkirim tanpa template, balas laporan setiap hari (mis. "ok") dari nomor Owner.'),
                Grid::make(2)->schema([
                    TextInput::make('erp_owner_template')->label('Nama template laporan (opsional)')->maxLength(60)
                        ->helperText('Template Meta, isi: {{1}} tanggal, {{2}} ringkasan satu baris.'),
                    TextInput::make('erp_owner_template_lang')->label('Bahasa template')->maxLength(8)->placeholder('id'),
                ]),
            ]),
            Section::make('Struk otomatis ke WhatsApp pelanggan')
                ->description('Setiap nota lunas dikirim ke WA pelanggan, jadi harga dan layanan tidak bisa diubah diam-diam. Gratis bila pelanggan chat dalam 24 jam terakhir; di luar itu butuh template Meta (berbayar per pesan) atau struk tidak dikirim.')
                ->schema([
                    Toggle::make('erp_receipt_auto')->label('Kirim struk otomatis'),
                    Grid::make(2)->schema([
                        TextInput::make('erp_receipt_template')->label('Nama template struk (opsional)')->maxLength(60)
                            ->helperText('Isi template: {{1}} nama, {{2}} no. nota, {{3}} total, {{4}} layanan.'),
                        TextInput::make('erp_receipt_template_lang')->label('Bahasa template')->maxLength(8)->placeholder('id'),
                    ]),
                ]),
            Section::make('Cek rekening di chat WhatsApp')
                ->description('Pesan di Chat WhatsApp yang membicarakan pembayaran dan menyebut nomor rekening / e-wallet selain milik perusahaan akan ditandai (termasuk pesan yang dikirim CS dari HP).')
                ->schema([
                    Toggle::make('erp_fraud_chat_on')->label('Aktifkan cek rekening di chat'),
                    Textarea::make('erp_fraud_accounts')->label('Rekening & e-wallet resmi perusahaan')->rows(4)
                        ->placeholder("BCA 1234567890 a.n. PT Mauku\nMandiri 1230001234567 a.n. PT Mauku\nDANA 081234567890")
                        ->helperText('Satu per baris. Nomor lain yang muncul di chat pembayaran akan ditandai.'),
                ]),
        ];
    }
}
