<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Support\RoleGate;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;

/** Setup Google Analytics 4: langkah klik demi klik + Measurement ID (kunci yang sama dengan Setup Iklan › Google Ads). */
class GaSettings extends SiteSettings
{
    use RoleGate;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?string $navigationLabel = 'Google Analytics';

    protected static string|\UnitEnum|null $navigationGroup = 'SEO & Pengunjung';

    protected static ?string $title = 'Google Analytics';

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'google-analytics';

    public function getSubheading(): ?string
    {
        return 'Hitung pengunjung website: dari mana datangnya, halaman yang dibuka, dan berapa yang klik WhatsApp. Diisi sekali saja, gratis.';
    }

    private static function html(string $html): Text
    {
        return Text::make(new HtmlString('<div style="font-size:.9rem;line-height:1.7">'.$html.'</div>'));
    }

    protected function plain(): ?array
    {
        $id = Setting::get('ga4_id');

        return [
            Section::make('Status')->schema([
                self::html($id
                    ? '<span style="color:#3f6212;font-weight:600">✅ Terpasang</span> — kode '.e($id).' sudah ada di semua halaman website. Data muncul di Google Analytics ± 24 jam; pengunjung yang sedang membuka website langsung terlihat di menu <b>Laporan › Realtime</b>.'
                    : '<span style="color:#92400e;font-weight:600">Belum dipasang.</span> Ikuti langkah di bawah (± 5 menit).'),
            ]),
            Section::make('Langkah pasang')->collapsed((bool) $id)->schema([
                self::html('<ol style="padding-left:1.2rem;list-style:decimal">'
                    .'<li>Buka <a href="https://analytics.google.com" target="_blank" rel="noopener" style="text-decoration:underline">analytics.google.com</a>, masuk dengan Gmail bisnis Mauku.</li>'
                    .'<li>Klik <b>Mulai mengukur</b>. Nama akun: <i>Mauku Salon &amp; Spa</i> › Berikutnya.</li>'
                    .'<li>Nama properti: <i>Website Mauku</i>, zona waktu <b>Indonesia (GMT+7)</b>, mata uang <b>Rupiah (IDR)</b> › Berikutnya › isi info bisnis (Kecantikan & kebugaran, kecil) › Buat › setujui persyaratan.</li>'
                    .'<li>Pilih platform <b>Web</b>. URL: <b>maukusalonspa.id</b>, nama aliran: <i>Website</i> › Buat aliran.</li>'
                    .'<li>Salin <b>ID Pengukuran</b> (bentuknya <b>G-XXXXXXXXXX</b>) dan tempel di kotak bawah › <b>Simpan perubahan</b>. Abaikan petunjuk "pasang kode" dari Google — website sudah memasangnya otomatis.</li>'
                    .'<li>Cek: buka maukusalonspa.id dari HP, lalu di Google Analytics buka <b>Laporan › Realtime</b> — harus muncul 1 pengguna.</li>'
                    .'</ol>'),
            ]),
            Section::make('Kode Google Analytics')->schema([
                TextInput::make('ga4_id')->label('ID Pengukuran (Measurement ID)')->placeholder('G-XXXXXXXXXX')
                    ->regex('/^\s*G-[A-Z0-9]+\s*$/i')->validationMessages(['regex' => 'Bentuknya G- lalu huruf/angka, mis. G-AB12CD34EF.'])
                    ->dehydrateStateUsing(fn ($state) => filled($state) ? strtoupper(trim($state)) : null)
                    ->helperText('Sama dengan kotak GA4 di Setup Iklan › Google Ads (cukup diisi di salah satu).'),
            ]),
            Section::make('Yang tercatat otomatis')->collapsed()->schema([
                self::html('<ul style="padding-left:1.2rem;list-style:disc">'
                    .'<li><b>page_view</b> — setiap halaman dibuka.</li>'
                    .'<li><b>quality_visit</b> — pengunjung yang benar-benar membaca (menggulir & lama di halaman).</li>'
                    .'<li><b>whatsapp_click</b> — klik tombol WhatsApp.</li>'
                    .'</ul>'
                    .'<p style="margin-top:8px">Saran: di Google Analytics buka <b>Admin › Peristiwa</b> (Events), tunggu whatsapp_click muncul (± 1 hari), lalu aktifkan <b>Tandai sebagai peristiwa utama</b> agar terhitung sebagai konversi.</p>'
                    .'<p style="margin-top:8px;opacity:.75">Data pribadi pelanggan (nama, no. HP, isi chat) tidak pernah dikirim ke Google.</p>'),
            ]),
        ];
    }
}
