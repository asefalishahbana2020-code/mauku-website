<?php

namespace App\Filament\Pages\Settings;

use App\Models\Setting;
use App\Support\Access;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Hash;

class FraudSettings extends ErpSettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static ?string $navigationLabel = 'Anti-fraud';

    protected static ?string $title = 'Anti-fraud & persetujuan Owner';

    protected static ?int $navigationSort = 5;

    protected static ?string $slug = 'pengaturan/anti-fraud';

    public function getSubheading(): ?string
    {
        return 'PIN persetujuan Owner, batas diskon, tutup kasir tanpa angka, struk otomatis ke WhatsApp pelanggan, dan cek rekening di chat.';
    }

    protected function plain(): ?array
    {
        $isOwner = Access::owner();

        return [
            Section::make('PIN persetujuan Owner')
                ->description('Bila PIN dipasang, kasir/admin bisa membatalkan nota, menurunkan harga, atau memberi diskon besar HANYA setelah Owner mengetik PIN. Semua kejadian tercatat di menu Anti-fraud.')
                ->schema([
                    TextInput::make('fraud_pin_new')->label(Setting::get('erp_fraud_pin_secret') ? 'Ganti PIN (kosongkan bila tidak diganti)' : 'Buat PIN (4–8 angka)')
                        ->password()->autocomplete('new-password')->regex('/^\d{4,8}$/')->validationMessages(['regex' => 'PIN harus 4–8 angka.'])
                        ->disabled(! $isOwner)->helperText($isOwner ? 'Jangan beri tahu PIN ini ke karyawan. PIN disimpan teracak (tidak bisa dilihat siapa pun).' : 'Hanya Owner yang bisa membuat / mengganti PIN.'),
                    Toggle::make('fraud_pin_remove')->label('Hapus PIN (kembali seperti semula: hanya Owner/Admin yang boleh batal nota & ubah harga)')
                        ->visible($isOwner && filled(Setting::get('erp_fraud_pin_secret'))),
                    Grid::make(2)->schema([
                        TextInput::make('erp_fraud_disc_pct')->label('Diskon manual maksimal tanpa PIN')->numeric()->minValue(0)->maxValue(100)->suffix('%')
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

    public function save(): void
    {
        $data = $this->form->getState();
        $pin = $data['fraud_pin_new'] ?? null;
        $remove = (bool) ($data['fraud_pin_remove'] ?? false);
        unset($data['fraud_pin_new'], $data['fraud_pin_remove']);
        if (Access::owner()) {
            if ($remove) {
                $data['erp_fraud_pin_secret'] = null;
            } elseif (filled($pin)) {
                $data['erp_fraud_pin_secret'] = Hash::make((string) $pin);
            }
        }
        Setting::putMany($data);
        $this->mount();
        Notification::make()->success()->title('Pengaturan disimpan')->send();
    }
}
