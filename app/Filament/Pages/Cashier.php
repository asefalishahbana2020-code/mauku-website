<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Resources\Transactions\TransactionResource;
use App\Models\Booking;
use App\Models\CashEntry;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\FinanceCategory;
use App\Models\MembershipTier;
use App\Models\Package;
use App\Models\Shift;
use App\Models\Transaction;
use App\Models\Treatment;
use App\Services\Erp\Calc;
use App\Services\Erp\DailyReport;
use App\Services\Erp\Fraud;
use App\Services\Erp\Loyalty;
use App\Services\Erp\Pos;
use App\Services\Erp\Receipt;
use App\Services\Erp\Stock;
use App\Support\Erp;
use App\Support\RoleGate;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Url;
use RuntimeException;

/** Kasir: buka laci → isi keranjang (dari booking atau manual) → bayar → struk digital (WA). */
class Cashier extends Page
{
    use RoleGate;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static ?string $navigationLabel = 'Kasir';

    protected static ?string $title = 'Kasir';

    protected static string|\UnitEnum|null $navigationGroup = Erp::G_DAY;

    protected static ?int $navigationSort = 4;

    protected static ?string $slug = 'erp/kasir';

    protected string $view = 'filament.pages.cashier';

    #[Url]
    public ?string $booking = null;

    public ?int $lastId = null;

    public ?array $data = [];

    public function mount(): void
    {
        $this->resetCart();
        if ($this->booking && ($b = Booking::find($this->booking)) && ! $b->transaction_id) {
            $this->form->fill($this->fromBooking($b) + $this->blank());
        }
    }

    private function blank(): array
    {
        return ['booking_id' => null, 'location' => 'store', 'customer_id' => null, 'customer_name' => null, 'customer_phone' => null, 'discount' => null, 'notes' => null, 'promo_code' => null, 'approval_pin' => null,
            'items' => [['type' => 'service', 'treatment_id' => null, 'therapist_id' => null, 'qty' => 1, 'price' => null, 'discount' => null]],
            'payments' => [['method' => 'tunai', 'amount' => null, 'reference' => null]]];
    }

    public function resetCart(): void
    {
        $this->form->fill($this->blank());
    }

    private function fromBooking(Booking $b): array
    {
        return [
            'booking_id' => $b->id, 'location' => $b->location === 'home' ? 'home' : 'store', 'customer_id' => $b->customer_id, 'customer_name' => $b->customer_name, 'customer_phone' => $b->customer_phone,
            'items' => $b->items->map(fn ($i) => ['type' => 'service', 'treatment_id' => $i->treatment_id, 'therapist_id' => $i->therapist_id, 'qty' => 1,
                'price' => $i->treatment?->priceFor($b->location) ?? $i->price, 'discount' => null])->all(),
        ];
    }

    /** Ganti lokasi → harga layanan di keranjang ikut harga lokasi itu. */
    public function reprice(?string $location): void
    {
        $items = $this->data['items'] ?? [];
        foreach ($items as $k => $it) {
            if (($it['type'] ?? 'service') === 'service' && ! empty($it['treatment_id']) && empty($it['use_package_item_id'])) {
                $items[$k]['price'] = Treatment::find($it['treatment_id'])?->priceFor($location);
            }
        }
        $this->data['items'] = $items;
    }

    public function shift(): ?Shift
    {
        return Shift::current();
    }

    public function form(Schema $schema): Schema
    {
        $treatments = fn (Get $get) => Treatment::where('active', true)->when($get('../../location') === 'home', fn ($q) => $q->where('home_care', true))
            ->orderBy('name')->get()->mapWithKeys(fn ($t) => [$t->id => $t->priceLabel()]);

        return $schema->statePath('data')->components([
            Section::make('Pelanggan')->compact()->schema([
                Grid::make(2)->schema([
                    Select::make('booking_id')->label('Dari booking hari ini')->placeholder('Tanpa booking (beli produk / voucher)')->live()
                        ->options(fn () => Booking::whereDate('date', today())->whereIn('status', Booking::ACTIVE)->whereNull('transaction_id')->with('items')->get()
                            ->mapWithKeys(fn ($b) => [$b->id => $b->timeLabel().' · '.$b->customer_name]))
                        ->afterStateUpdated(function ($state, Set $set) {
                            if ($b = Booking::with('items.treatment')->find($state)) {
                                foreach ($this->fromBooking($b) as $k => $v) {
                                    $set($k, $v);
                                }
                            }
                        })
                        ->helperText('Pelanggan datang tanpa booking: daftarkan dulu lewat tombol "Pelanggan datang" di atas saat tiba.'),
                    Select::make('customer_id')->label('Pelanggan terdaftar')->searchable()->placeholder('Cari nama / nomor')->live()
                        ->getSearchResultsUsing(fn (string $search) => Customer::where('name', 'like', "%{$search}%")->orWhere('phone', 'like', '%'.preg_replace('/\D/', '', $search).'%')
                            ->limit(20)->get()->mapWithKeys(fn ($c) => [$c->id => $c->name.($c->phone ? ' · '.$c->phone : '')]))
                        ->getOptionLabelUsing(fn ($value) => ($c = Customer::find($value)) ? $c->name.($c->phone ? ' · '.$c->phone : '') : null),
                    Radio::make('location')->label('Tempat layanan')->options(['store' => 'Di Outlet', 'home' => 'Home Care'])->default('store')->inline()->live()
                        ->disabled(fn (Get $get) => filled($get('booking_id')))
                        ->helperText(fn (Get $get) => filled($get('booking_id')) ? 'Mengikuti booking.' : null)
                        ->afterStateUpdated(fn ($state) => $this->reprice($state)),
                    TextInput::make('customer_name')->label('Nama pelanggan baru')->maxLength(120)
                        ->required(fn (Get $get) => blank($get('customer_id')) && blank($get('booking_id')))
                        ->hidden(fn (Get $get) => filled($get('customer_id'))),
                    TextInput::make('customer_phone')->label('No. WhatsApp')->tel()->maxLength(20)->placeholder('08…')
                        ->required(fn (Get $get) => blank($get('customer_id')) && blank($get('booking_id')))
                        ->helperText('Wajib: untuk nota, survei kepuasan & pengingat kembali. Pelanggan lama cukup dicari di "Pelanggan terdaftar".')
                        ->hidden(fn (Get $get) => filled($get('customer_id'))),
                ]),
            ]),
            Section::make('Keranjang')->compact()->schema([
                Repeater::make('items')->hiddenLabel()->minItems(1)->addActionLabel('Tambah item')->reorderable(false)->columns(['default' => 2, 'md' => 12])->schema([
                    Select::make('type')->label('Jenis')->options(Pos::TYPES)->default('service')->required()->native(false)->live()->columnSpan(['default' => 2, 'md' => 3]),
                    // layanan
                    Select::make('treatment_id')->label('Layanan')->options($treatments)->searchable()->live()->columnSpan(['default' => 2, 'md' => 5])
                        ->visible(fn (Get $get) => $get('type') === 'service')->required(fn (Get $get) => $get('type') === 'service')
                        ->afterStateUpdated(function ($state, Set $set, Get $get) {
                            $set('price', Treatment::find($state)?->priceFor($get('../../location')));
                            $set('use_package_item_id', null);
                        }),
                    Select::make('use_package_item_id')->label('Bayar pakai paket')->placeholder('Tidak')->live()->columnSpan(['default' => 2, 'md' => 4])
                        ->options(fn (Get $get) => $this->packageOptions($get('../../customer_id'), $get('treatment_id')))
                        ->visible(fn (Get $get) => $get('type') === 'service' && $this->packageOptions($get('../../customer_id'), $get('treatment_id'))),
                    Select::make('therapist_id')->label('Terapis')->options(fn () => Employee::therapists()->pluck('name', 'id'))->placeholder('–')->columnSpan(['default' => 2, 'md' => 4])
                        ->visible(fn (Get $get) => $get('type') === 'service'),
                    // paket & member
                    Select::make('package_id')->label('Paket')->columnSpan(['default' => 2, 'md' => 9])->live()
                        ->options(fn () => Package::where('active', true)->orderBy('name')->get()->mapWithKeys(fn ($p) => [$p->id => $p->name.' · '.Erp::rp($p->price)]))
                        ->visible(fn (Get $get) => $get('type') === 'package')->required(fn (Get $get) => $get('type') === 'package'),
                    Select::make('tier_id')->label('Tingkat member')->columnSpan(['default' => 2, 'md' => 9])->live()
                        ->options(fn () => MembershipTier::where('active', true)->orderBy('sort')->get()->mapWithKeys(fn ($t) => [$t->id => $t->name.' · '.Erp::rp($t->price).' · cashback '.$t->cashback_rate.'%']))
                        ->visible(fn (Get $get) => $get('type') === 'membership')->required(fn (Get $get) => $get('type') === 'membership'),
                    TextInput::make('qty')->label('Jml')->numeric()->minValue(1)->maxValue(100)->default(1)->live(debounce: 500)->columnSpan(['default' => 2, 'md' => 2])
                        ->visible(fn (Get $get) => in_array($get('type'), ['service', 'gift'], true)),
                    TextInput::make('price')->label(fn (Get $get) => in_array($get('type'), ['topup', 'gift'], true) ? 'Nominal (Rp)' : 'Harga (Rp)')->numeric()->minValue(0)->live(debounce: 500)
                        ->readOnly(fn (Get $get) => $get('type') === 'service' && ! Fraud::mayApprove())
                        ->columnSpan(['default' => 1, 'md' => 3])
                        ->visible(fn (Get $get) => in_array($get('type'), ['service', 'topup', 'gift'], true) && ! $get('use_package_item_id'))
                        ->required(fn (Get $get) => in_array($get('type'), ['topup', 'gift'], true)),
                    TextInput::make('discount')->label('Diskon (Rp)')->numeric()->minValue(0)->live(debounce: 500)->columnSpan(['default' => 1, 'md' => 3])
                        ->visible(fn (Get $get) => $get('type') === 'service' && ! $get('use_package_item_id')),
                ]),
                Grid::make(3)->schema([
                    TextInput::make('promo_code')->label('Kode voucher')->placeholder('opsional')->maxLength(30)->live(debounce: 700)
                        ->helperText('Promo otomatis langsung terpasang; dipilih potongan terbesar.'),
                    TextInput::make('discount')->label('Diskon nota')->numeric()->minValue(0)->prefix('Rp')->live(debounce: 500),
                    Textarea::make('notes')->label('Catatan')->rows(1)->maxLength(500)
                        ->required(fn () => (bool) $this->approval()['dropped'])
                        ->validationMessages(['required' => 'Tulis alasan layanan booking yang tidak ada di nota.'])
                        ->helperText(fn () => ($d = $this->approval()['dropped']) ? '⚠️ Ada di booking tapi tidak di nota: '.implode(', ', $d).'. Tulis alasannya (tercatat di Anti-fraud).' : null),
                ]),
                TextInput::make('approval_pin')->label('PIN Owner')->password()->autocomplete('new-password')->maxLength(12)
                    ->visible(fn () => Fraud::needsPin() && $this->approval()['reasons'])
                    ->helperText(fn () => 'Perlu persetujuan Owner: '.implode(' & ', $this->approval()['reasons']).'. Minta Owner mengetik PIN-nya.'),
            ]),
            Section::make('Pembayaran')->compact()->schema([
                Repeater::make('payments')->hiddenLabel()->minItems(1)->maxItems(3)->addActionLabel('Bayar campuran (tambah metode)')->reorderable(false)->columns(3)->schema([
                    Select::make('method')->label('Metode')->options(Transaction::METHODS)->required()->native(false)->default('tunai')->live(),
                    TextInput::make('amount')->label('Jumlah diterima')->numeric()->minValue(0)->prefix('Rp')->live(debounce: 500)->placeholder('kosong = uang pas'),
                    TextInput::make('reference')->label('No. referensi')->maxLength(100)->placeholder('opsional'),
                ]),
            ]),
        ]);
    }

    private function customer(): ?Customer
    {
        $id = $this->data['customer_id'] ?? null;
        if (! $id && ($b = Booking::find($this->data['booking_id'] ?? null))) {
            $id = $b->customer_id;
        }

        return $id ? Customer::find($id) : null;
    }

    /** Sesi paket pelanggan untuk layanan ini. */
    public function packageOptions($customerId, $treatmentId): array
    {
        if (! $customerId || ! $treatmentId) {
            return [];
        }

        return Loyalty::packages((int) $customerId)->flatMap(fn ($p) => $p->items->where('treatment_id', (int) $treatmentId)->filter(fn ($i) => $i->remaining() > 0)
            ->mapWithKeys(fn ($i) => [$i->id => $p->name.' · sisa '.$i->remaining().' · s/d '.$p->expires_on->translatedFormat('d M')]))->all();
    }

    /** Saldo, member, paket pelanggan terpilih. */
    public function wallet(): ?array
    {
        $c = $this->customer();

        return $c ? ['name' => $c->name, 'balance' => Loyalty::balance($c->id), 'member' => Loyalty::membership($c->id), 'packages' => Loyalty::packages($c->id)] : null;
    }

    /** Ringkasan untuk panel kanan (dihitung ulang tiap isian berubah). */
    public function totals(): array
    {
        $error = null;
        $rows = array_values(array_filter($this->data['items'] ?? [], fn ($r) => ($r['type'] ?? 'service') !== 'service' || filled($r['treatment_id'] ?? null)));
        try {
            $q = Pos::quote(['items' => $rows] + $this->data, $this->customer(), Fraud::mayApprove());
        } catch (RuntimeException $e) {
            $error = $e->getMessage();
            try {
                $q = Pos::quote(['items' => $rows, 'promo_code' => null] + $this->data, $this->customer(), Fraud::mayApprove());
            } catch (RuntimeException) {
                $q = Pos::quote(['items' => [], 'promo_code' => null] + $this->data, null);
            }
        }
        $calc = $q['calc'];
        $paid = $this->payments($calc['total'])->sum('amount');
        $saldo = $this->payments($calc['total'])->where('method', 'saldo')->sum('amount');

        return $calc + [
            'items_discount' => array_sum(array_column($q['items'], 'discount')), 'paid' => $paid, 'change' => max(0, $paid - $calc['total']),
            'short' => max(0, $calc['total'] - $paid), 'promo_name' => $q['promoModel']?->label(), 'error' => $error,
            'cashback' => $this->customer() ? Calc::cashbackAmount($calc, $saldo, $q['cashbackRate']) : 0,
        ];
    }

    /**
     * Tindakan berisiko di keranjang: harga layanan diturunkan, diskon manual melebihi batas persen.
     *
     * @return array{over: int, disc: int, big: bool, reasons: array<int, string>, dropped: array<int, string>}
     */
    public function approval(): array
    {
        $loc = Pos::location($this->data ?? []);
        if (($b = Booking::with('items')->find($this->data['booking_id'] ?? null))) {
            $loc = $b->location === 'home' ? 'home' : 'store';
        }
        $gross = 0;
        $over = 0;
        $disc = max(0, (int) ($this->data['discount'] ?? 0));
        foreach ($this->data['items'] ?? [] as $r) {
            if (($r['type'] ?? 'service') !== 'service' || empty($r['treatment_id']) || ! empty($r['use_package_item_id']) || ! ($t = Treatment::find($r['treatment_id']))) {
                continue;
            }
            $qty = max(1, (int) ($r['qty'] ?? 1));
            $list = $t->priceFor($loc);
            $gross += $list * $qty;
            if (filled($r['price'] ?? null) && (int) $r['price'] < $list) {
                $over += ($list - (int) $r['price']) * $qty;
            }
            $disc += max(0, (int) ($r['discount'] ?? 0));
        }
        $big = $disc > 0 && $disc > $gross * Fraud::discountPct() / 100;
        // layanan di booking yang dihapus dari keranjang (tambah layanan boleh; yang berkurang dicatat)
        $dropped = [];
        if ($b) {
            $cart = collect($this->data['items'] ?? [])->where('type', 'service')->pluck('treatment_id')->map(fn ($v) => (int) $v)->countBy()->all();
            foreach ($b->items()->with('treatment')->get() as $bi) {
                if (($cart[$bi->treatment_id] ?? 0) > 0) {
                    $cart[$bi->treatment_id]--;
                } else {
                    $dropped[] = $bi->treatment?->name ?? 'layanan #'.$bi->treatment_id;
                }
            }
        }
        $reasons = array_values(array_filter([
            $over ? 'harga diturunkan '.Erp::rp($over) : null,
            $big ? 'diskon '.Erp::rp($disc).' melebihi '.rtrim(rtrim(number_format(Fraud::discountPct(), 1, ',', ''), '0'), ',').'%' : null,
        ]));

        return ['over' => $over, 'disc' => $disc, 'big' => $big, 'reasons' => $reasons, 'dropped' => $dropped];
    }

    /** Satu metode tanpa jumlah = uang pas. */
    private function payments(int $total)
    {
        $p = collect($this->data['payments'] ?? [])->values();
        if ($p->count() === 1 && blank($p[0]['amount'] ?? null)) {
            $p[0] = ['amount' => $total] + $p[0];
        }

        return $p->map(fn ($x) => ['method' => $x['method'] ?? 'tunai', 'amount' => (int) ($x['amount'] ?? 0), 'reference' => $x['reference'] ?? null]);
    }

    public function checkout(): void
    {
        $this->form->validate();
        $data = $this->data;
        $data['payments'] = $this->payments($this->totals()['total'])->all();
        $ap = $this->approval();
        $withPin = $ap['reasons'] && Fraud::needsPin();
        try {
            if ($withPin) {
                Fraud::checkPin($data['approval_pin'] ?? null, implode(' & ', $ap['reasons']));
            }
            $trx = Pos::checkout($data, Fraud::mayApprove());
        } catch (RuntimeException $e) {
            Notification::make()->danger()->title('Belum bisa disimpan')->body($e->getMessage())->persistent()->send();

            return;
        }
        if ($ap['over']) {
            Fraud::log('harga', $ap['over'], $trx->number.' · harga diturunkan', ['transaction_id' => $trx->id], $withPin);
        }
        if ($ap['dropped']) {
            Fraud::log('kurang_layanan', 0, $trx->number.' · tidak dinotakan: '.implode(', ', $ap['dropped']).' · '.($data['notes'] ?? ''), ['transaction_id' => $trx->id, 'booking_id' => $trx->booking_id]);
        }
        if ($ap['big']) {
            Fraud::log('diskon', $ap['disc'], $trx->number.' · diskon manual', ['transaction_id' => $trx->id], $withPin);
        }
        Receipt::queue($trx);
        $this->lastId = $trx->id;
        $this->booking = null;
        $this->resetCart();
        Notification::make()->success()->title('Lunas · '.$trx->number)
            ->body($trx->change_amount ? 'Kembalian '.Erp::rp($trx->change_amount) : null)->send();
        if ($low = Stock::warningsFor($trx)) {
            Notification::make()->warning()->title('Stok bahan perlu diisi')
                ->body(implode("\n", $low)."\nCatat stok masuk di Keuangan & Stok › Stok bahan.")->persistent()->send();
        }
    }

    public function lastTransaction(): ?Transaction
    {
        return $this->lastId ? Transaction::with(['items.therapist', 'payments', 'taxes', 'customer', 'booking'])->find($this->lastId) : null;
    }

    protected function getHeaderActions(): array
    {
        return [
            BookingResource::walkInAction()->visible(fn () => (bool) Shift::current()),
            Action::make('drawerOut')->label('Uang keluar laci')->icon(Heroicon::OutlinedArrowUpTray)->color('gray')->visible(fn () => (bool) Shift::current())
                ->modalHeading('Uang keluar dari laci kasir')->modalDescription('Mis. beli galon, parkir, ongkos kurir. Tercatat di Keuangan dan mengurangi uang yang seharusnya ada di laci.')
                ->modalWidth('md')->modalSubmitActionLabel('Simpan')
                ->schema([
                    Select::make('category_id')->label('Untuk')->required()->native(false)
                        ->options(fn () => FinanceCategory::where('kind', 'pengeluaran')->orderBy('sort')->pluck('name', 'id')),
                    TextInput::make('amount')->label('Jumlah')->numeric()->minValue(1)->prefix('Rp')->required(),
                    TextInput::make('description')->label('Keterangan')->required()->maxLength(200),
                ])
                ->action(function (array $data) {
                    $s = Shift::current();
                    CashEntry::create(['entry_date' => today(), 'type' => 'pengeluaran', 'category_id' => $data['category_id'], 'account' => 'kas',
                        'amount' => (int) $data['amount'], 'description' => $data['description'], 'shift_id' => $s?->id, 'created_by' => auth()->id()]);
                    Notification::make()->success()->title('Uang keluar dicatat')->send();
                }),
            Action::make('open')->label('Buka kasir')->icon(Heroicon::OutlinedLockOpen)->visible(fn () => ! Shift::current())
                ->modalHeading('Buka kasir')->modalWidth('sm')->modalSubmitActionLabel('Buka')
                ->schema([TextInput::make('opening_cash')->label('Modal awal di laci')->numeric()->minValue(0)->prefix('Rp')->default(0)->required()])
                ->action(function (array $data) {
                    try {
                        Pos::open((int) $data['opening_cash']);
                        Notification::make()->success()->title('Kasir dibuka')->send();
                    } catch (RuntimeException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();
                    }
                }),
            Action::make('close')->label('Tutup kasir')->icon(Heroicon::OutlinedLockClosed)->color('gray')->visible(fn () => (bool) Shift::current())
                ->modalHeading('Tutup kasir')->modalWidth('md')->modalSubmitActionLabel('Tutup kasir')
                ->modalDescription(function () {
                    $s = Shift::current();
                    if (! $s) {
                        return null;
                    }
                    $sum = Pos::summary($s);
                    $open = Fraud::noNota(today()->toDateString());
                    $warn = $open->isNotEmpty() ? new HtmlString('<br><b style="color:#b45309">⚠️ '.$open->count().' pelanggan sudah datang tapi belum ada nota: '
                        .e($open->map(fn ($b) => $b->customer_name.($b->date->isToday() ? '' : ' ('.$b->date->translatedFormat('d M').')'))->implode(', '))
                        .'.</b> Buat notanya dulu, atau tulis alasannya di catatan (tercatat di laporan Owner).') : '';
                    if (Fraud::blind()) {
                        return new HtmlString(e($sum['count'].' nota hari ini. Hitung uang tunai di laci lalu isi jumlahnya. Angka seharusnya tidak ditampilkan; selisih dilaporkan ke Owner.').$warn);
                    }

                    return new HtmlString(e($sum['count'].' nota · '.Erp::rp($sum['total']).'. Tunai seharusnya di laci: '.Erp::rp($sum['expected_cash'])
                        .' (modal '.Erp::rp($s->opening_cash).' + tunai '.Erp::rp($sum['methods']['tunai']).'). Transfer '.Erp::rp($sum['methods']['transfer']).', QRIS '.Erp::rp($sum['methods']['qris']).'.').$warn);
                })
                ->schema([
                    TextInput::make('closing_cash')->label('Uang tunai yang dihitung di laci')->numeric()->minValue(0)->prefix('Rp')->required(),
                    Textarea::make('notes')->label('Catatan')->rows(2)->maxLength(500)
                        ->required(fn () => Fraud::noNota(today()->toDateString())->isNotEmpty())
                        ->validationMessages(['required' => 'Tulis alasan untuk pelanggan yang datang tanpa nota.']),
                ])
                ->action(function (array $data) {
                    try {
                        $shiftId = Shift::current()?->id;
                        $r = Pos::close((int) $data['closing_cash'], $data['notes'] ?? null);
                        $d = $r['difference'];
                        Fraud::onClose($r, (int) $shiftId, $data['notes'] ?? null);
                        $why = Fraud::sendOwner(today()->toDateString());
                        $wa = $why ? DailyReport::ownerWa(today()->toDateString()) : null;
                        $body = Fraud::blind() ? 'Hasil hitung sudah dicatat.' : ($d === 0 ? 'Uang laci pas.' : ($d > 0 ? 'Lebih ' : 'Kurang ').Erp::rp(abs($d)).' dari seharusnya.');
                        Notification::make()->{($d === 0 || Fraud::blind()) ? 'success' : 'warning'}()->title('Kasir ditutup')
                            ->body($body.($why ? '' : ' Laporan harian sudah terkirim otomatis ke WA Owner.'))
                            ->actions($wa ? [Action::make('report')->label('Kirim laporan harian ke WA Owner')->button()->url($wa, shouldOpenInNewTab: true)] : [])
                            ->persistent()->send();
                    } catch (RuntimeException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();
                    }
                }),
            Action::make('history')->label('Riwayat nota')->icon(Heroicon::OutlinedReceiptPercent)->color('gray')
                ->url(fn () => TransactionResource::getUrl()),
        ];
    }

    public function getSubheading(): ?string
    {
        $s = Shift::current();

        return $s ? 'Kasir dibuka '.$s->opened_at->translatedFormat('d M H:i').($s->user ? ' oleh '.$s->user->name : '').' · modal '.Erp::rp($s->opening_cash)
            : 'Kasir belum dibuka. Klik "Buka kasir" dan isi modal awal di laci.';
    }
}
