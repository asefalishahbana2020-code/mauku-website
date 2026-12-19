<?php

namespace App\Filament\Pages\Settings;

use App\Models\Setting;
use App\Services\Erp\Referral;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;

class LoyaltySettings extends ErpSettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGift;

    protected static ?string $navigationLabel = 'Saldo, cashback & voucher';

    protected static ?string $title = 'Saldo, cashback & voucher';

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'pengaturan/saldo-cashback';

    public function getSubheading(): ?string
    {
        return 'Cashback pelanggan, program Ajak Teman, bonus top up saldo, dan masa berlaku voucher hadiah.';
    }

    protected function plain(): ?array
    {
        return [
            Section::make('Cashback & voucher hadiah')->schema([
                Grid::make(2)->schema([
                    TextInput::make('erp_cashback_default')->label('Cashback pelanggan terdaftar (bukan member)')->numeric()->minValue(0)->maxValue(100)->suffix('%')
                        ->helperText('Member memakai cashback tingkat membernya. 0 = tidak ada.'),
                    TextInput::make('erp_gift_voucher_days')->label('Masa berlaku voucher hadiah')->numeric()->minValue(7)->maxValue(3650)->suffix('hari'),
                ]),
            ]),
            Section::make('Ajak Teman (kode referral)')
                ->description('Tiap pelanggan punya kode sendiri di struk WA. Teman BARU mengisi kode itu di kolom "Kode voucher" kasir dan dapat diskon kunjungan pertama. '
                    .'Pengajak dapat komisi berupa SALDO (bukan uang tunai) setelah nota teman lunas. Nota teman dibatalkan = saldo pengajak ditarik.')
                ->schema([
                    self::refField(Toggle::make('erp_ref_on')->label('Aktifkan program Ajak Teman')),
                    Grid::make(3)->schema([
                        self::refField(Select::make('erp_ref_friend_type')->label('Hadiah teman baru')->options(['nominal' => 'Diskon Rupiah', 'persen' => 'Diskon persen'])->native(false)->live()),
                        self::refField(TextInput::make('erp_ref_friend_value')->label('Besar diskon')->numeric()->minValue(0)
                            ->prefix(fn (Get $get) => $get('erp_ref_friend_type') === 'persen' ? null : 'Rp')->suffix(fn (Get $get) => $get('erp_ref_friend_type') === 'persen' ? '%' : null)),
                        self::refField(TextInput::make('erp_ref_friend_max')->label('Maksimal diskon')->numeric()->prefix('Rp')->visible(fn (Get $get) => $get('erp_ref_friend_type') === 'persen')),
                    ]),
                    Grid::make(3)->schema([
                        self::refField(Select::make('erp_ref_reward_type')->label('Komisi pengajak (saldo)')->options(['nominal' => 'Saldo Rupiah tetap', 'persen' => 'Saldo persen dari nota teman'])->native(false)->live()),
                        self::refField(TextInput::make('erp_ref_reward_value')->label('Besar komisi')->numeric()->minValue(0)
                            ->prefix(fn (Get $get) => $get('erp_ref_reward_type') === 'persen' ? null : 'Rp')->suffix(fn (Get $get) => $get('erp_ref_reward_type') === 'persen' ? '%' : null)),
                        self::refField(TextInput::make('erp_ref_reward_max')->label('Maksimal komisi')->numeric()->prefix('Rp')->visible(fn (Get $get) => $get('erp_ref_reward_type') === 'persen')),
                    ]),
                    Grid::make(3)->schema([
                        self::refField(TextInput::make('erp_ref_min_spend')->label('Minimal belanja teman')->numeric()->minValue(0)->prefix('Rp')),
                        self::refField(TextInput::make('erp_ref_month_max')->label('Maks. komisi per pengajak per bulan')->numeric()->minValue(0)->suffix('teman')
                            ->helperText('0 = tanpa batas. Mencegah penyalahgunaan.')),
                        self::refField(Toggle::make('erp_ref_notify')->label('Kabari pengajak lewat WA saat saldo masuk')),
                    ]),
                    Section::make('Periode kampanye (opsional)')
                        ->description('Mis. Hari Ibu: selama tanggal ini diskon teman & komisi pengajak memakai angka kampanye (jenis Rupiah/persen tetap seperti di atas). Lewat tanggal selesai otomatis kembali ke aturan biasa.')
                        ->compact()->collapsible()
                        ->schema([
                            Grid::make(3)->schema([
                                TextInput::make('erp_ref_camp_name')->label('Nama kampanye')->placeholder('Ajak Teman Hari Ibu')->maxLength(60),
                                DatePicker::make('erp_ref_camp_from')->label('Mulai')->native(false)->displayFormat('d M Y'),
                                DatePicker::make('erp_ref_camp_to')->label('Selesai')->native(false)->displayFormat('d M Y')->afterOrEqual('erp_ref_camp_from'),
                            ]),
                            Grid::make(2)->schema([
                                TextInput::make('erp_ref_camp_friend')->label('Diskon teman selama kampanye')->numeric()->minValue(0)->helperText('Kosong = pakai angka biasa.'),
                                TextInput::make('erp_ref_camp_reward')->label('Komisi pengajak selama kampanye')->numeric()->minValue(0)->helperText('Kosong = pakai angka biasa.'),
                            ]),
                        ]),
                    Text::make(fn () => 'Halaman info & cek saldo untuk pelanggan: '.url('/referal').'  ·  Pelanggan juga bisa ketik CEK SALDO di WhatsApp.'),
                ]),
            Section::make('Bonus top up saldo')->schema([
                Repeater::make('erp_topup_bonus')->hiddenLabel()->addActionLabel('Tambah aturan bonus')->columns(2)->defaultItems(0)
                    ->schema([
                        TextInput::make('min')->label('Top up minimal')->numeric()->required()->minValue(10000)->prefix('Rp'),
                        TextInput::make('rate')->label('Bonus')->numeric()->required()->minValue(0)->maxValue(100)->suffix('%'),
                    ])->helperText('Contoh: top up Rp 500.000 dapat bonus 10%. Dipakai aturan dengan minimal terbesar yang terpenuhi.'),
            ]),
        ];
    }

    /** Isian kosong = nilai bawaan program Ajak Teman. */
    private static function refField($field)
    {
        $key = $field->getName();

        return $field->afterStateHydrated(fn ($component) => in_array(Setting::get($key), [null, ''], true) ? $component->state(Referral::DEFAULTS[$key]) : null);
    }
}
