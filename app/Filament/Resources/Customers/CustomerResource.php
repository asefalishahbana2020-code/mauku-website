<?php

namespace App\Filament\Resources\Customers;

use App\Filament\Erp\CsvImport;
use App\Filament\Resources\Customers\Pages\ManageCustomers;
use App\Models\Customer;
use App\Services\Erp\Loyalty;
use App\Support\Access;
use App\Support\Erp;
use App\Support\RoleGate;
use BackedEnum;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;

class CustomerResource extends Resource
{
    use RoleGate;

    protected static ?string $model = Customer::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?string $modelLabel = 'pelanggan';

    protected static ?string $pluralModelLabel = 'Pelanggan';

    protected static ?string $navigationLabel = 'Data Pelanggan';

    protected static string|\UnitEnum|null $navigationGroup = Erp::G_CUSTOMER;

    protected static ?string $slug = 'erp/pelanggan';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->label('Nama')->required()->maxLength(120),
            TextInput::make('phone')->label('No. WhatsApp')->tel()->required()->maxLength(20)->placeholder('08xx')
                ->unique(ignoreRecord: true, modifyRuleUsing: fn ($rule) => $rule->whereNull('deleted_at'))
                ->dehydrateStateUsing(fn ($state) => Erp::phone($state))
                ->validationMessages(['unique' => 'Nomor ini sudah terdaftar sebagai pelanggan lain.']),
            Select::make('gender')->label('Jenis kelamin')->options(['P' => 'Perempuan', 'L' => 'Laki-laki (anak)'])->default('P')->native(false),
            DatePicker::make('birth_date')->label('Tanggal lahir')->native(false)->displayFormat('d/m/Y')->maxDate(now()),
            TextInput::make('area')->label('Kecamatan / area')->maxLength(80)->placeholder('mis. Bekasi Barat')->datalist(['Bekasi Barat', 'Bekasi Timur', 'Bekasi Selatan', 'Bekasi Utara', 'Rawalumbu', 'Medan Satria', 'Jatiasih', 'Pondok Gede', 'Bantar Gebang', 'Mustika Jaya', 'Jatisampurna', 'Pondok Melati']),
            Select::make('source')->label('Tahu Mauku dari mana?')->options(Erp::SOURCES)->native(false),
            TextInput::make('address')->label('Alamat (untuk home care)')->maxLength(255)->columnSpanFull(),
            Textarea::make('notes')->label('Catatan (alergi, preferensi)')->rows(2)->maxLength(1000)->columnSpanFull(),
            Toggle::make('wa_opt_out')->label('Tidak mau menerima WhatsApp promosi'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->searchPlaceholder('Cari nama atau nomor')
            ->columns([
                TextColumn::make('name')->label('Nama')->weight('bold')->searchable()->description(fn (Customer $r) => $r->notes ? str($r->notes)->limit(40) : null),
                TextColumn::make('phone')->label('WhatsApp')->searchable()->placeholder('–')->copyable(),
                TextColumn::make('ref_code')->label('Kode Ajak Teman')->searchable()->placeholder('dibuat di struk berikutnya')->copyable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('balance')->label('Saldo & member')
                    ->state(fn (Customer $r) => Loyalty::balance($r->id))
                    ->formatStateUsing(fn ($state) => $state ? Erp::rp($state) : '–')
                    ->description(fn (Customer $r) => Loyalty::membership($r->id)?->tier_name),
                TextColumn::make('area')->label('Area')->placeholder('–')->toggleable(),
                TextColumn::make('source')->label('Tahu dari')->formatStateUsing(fn ($state) => Erp::SOURCES[$state] ?? $state)->placeholder('–')->toggleable(),
                TextColumn::make('birth_date')->label('Ulang tahun')->date('d M')->placeholder('–')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')->label('Terdaftar')->date('d M Y')->sortable(),
            ])
            ->filters([
                SelectFilter::make('source')->label('Tahu dari')->options(Erp::SOURCES),
            ])
            ->recordActions([
                Action::make('wa')->label('WA')->icon(Heroicon::OutlinedChatBubbleLeftRight)->color('success')
                    ->visible(fn (Customer $r) => (bool) $r->phone)->url(fn (Customer $r) => Erp::wa($r->phone), true),
                Action::make('wallet')->label('Dompet')->icon(Heroicon::OutlinedWallet)->color('gray')
                    ->modalHeading(fn (Customer $r) => 'Dompet '.$r->name)->modalWidth('2xl')->modalSubmitAction(false)->modalCancelActionLabel('Tutup')
                    ->schema(fn (Customer $record) => [Text::make(new HtmlString(self::walletHtml($record)))]),
                EditAction::make(),
                DeleteAction::make()->visible(fn () => Access::full()),
            ])
            ->emptyStateHeading('Belum ada pelanggan')
            ->emptyStateDescription('Pelanggan juga otomatis tercatat saat booking atau transaksi di kasir.');
    }

    /** Saldo, member, paket, dan riwayat saldo (read-only). */
    public static function walletHtml(Customer $c): string
    {
        $L = Loyalty::class;
        $m = $L::membership($c->id);
        $h = '<p><b>Saldo: '.Erp::rp($L::balance($c->id)).'</b> · Member: '.($m ? e($m->tier_name).' s/d '.$m->end_date->translatedFormat('d M Y') : '–').'</p>';
        foreach ($L::packages($c->id) as $p) {
            $h .= '<p style="margin-top:6px">Paket <b>'.e($p->name).'</b> (s/d '.$p->expires_on->translatedFormat('d M Y').'): '
                .e($p->items->map(fn ($i) => $i->service_name.' sisa '.$i->remaining().'/'.$i->qty_total)->join(', ')).'</p>';
        }
        $types = ['topup' => 'Top up', 'bonus' => 'Bonus top up', 'pakai' => 'Dipakai bayar', 'cashback' => 'Cashback', 'voucher' => 'Tukar voucher hadiah', 'batal' => 'Pembatalan', 'koreksi' => 'Koreksi'];
        $rows = DB::table('balance_ledger as l')->leftJoin('transactions as t', 't.id', '=', 'l.transaction_id')
            ->where('l.customer_id', $c->id)->orderByDesc('l.id')->limit(50)->get(['l.*', 't.number']);
        if ($rows->isNotEmpty()) {
            $h .= '<table style="width:100%;font-size:.85rem;margin-top:10px">';
            foreach ($rows as $r) {
                $h .= '<tr style="border-top:1px solid rgba(127,127,127,.2)"><td>'.Carbon::parse($r->created_at)->translatedFormat('d M Y').'</td><td>'.e($types[$r->type] ?? $r->type).($r->number ? ' · '.e($r->number) : '').'</td>'
                    .'<td style="text-align:right;color:'.($r->amount < 0 ? '#b91c1c' : '#3f6212').'">'.($r->amount > 0 ? '+' : '').number_format($r->amount, 0, ',', '.').'</td></tr>';
            }
            $h .= '</table>';
        }

        return $h;
    }

    public static function importRow(array $r): bool
    {
        if (($r['nama'] ?? '') === '') {
            return false;
        }
        $phone = Erp::phone($r['hp'] ?? null);
        if ($phone && Customer::where('phone', $phone)->exists()) {
            return false;
        }
        $g = strtoupper(substr($r['jenis_kelamin'] ?? '', 0, 1));
        Customer::create([
            'name' => $r['nama'], 'phone' => $phone, 'gender' => in_array($g, ['P', 'L'], true) ? $g : null,
            'birth_date' => CsvImport::date($r['tanggal_lahir'] ?? null),
            'address' => ($r['alamat'] ?? '') ?: null, 'notes' => ($r['catatan'] ?? '') ?: null,
        ]);

        return true;
    }

    public static function getPages(): array
    {
        return ['index' => ManageCustomers::route('/')];
    }
}
