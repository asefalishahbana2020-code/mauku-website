<?php

namespace App\Filament\Resources\Bookings;

use App\Filament\Pages\Cashier;
use App\Filament\Resources\Bookings\Pages\ManageBookings;
use App\Models\Booking;
use App\Models\BookingTrip;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Setting;
use App\Models\Treatment;
use App\Services\Erp\BookingService;
use App\Services\Erp\Transport;
use App\Support\Access;
use App\Support\Erp;
use App\Support\RoleGate;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use RuntimeException;

class BookingResource extends Resource
{
    use RoleGate;

    protected static ?string $model = Booking::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $modelLabel = 'booking';

    protected static ?string $pluralModelLabel = 'Booking';

    protected static ?string $navigationLabel = 'Booking';

    protected static string|\UnitEnum|null $navigationGroup = Erp::G_DAY;

    protected static ?string $slug = 'erp/booking';

    protected static ?int $navigationSort = 3;

    public static function getNavigationBadge(): ?string
    {
        $n = Booking::whereDate('date', today())->whereIn('status', Booking::ACTIVE)->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Booking aktif hari ini';
    }

    /** Form booking (dipakai tombol Tambah & Ubah). */
    public static function formSchema(): array
    {
        $treatments = fn () => Treatment::where('active', true)->orderBy('name')->get()
            ->mapWithKeys(fn ($t) => [$t->id => $t->name.' · '.$t->duration_min.' mnt']);

        return [
            Grid::make(2)->schema([
                DatePicker::make('date')->label('Tanggal')->required()->native(false)->displayFormat('D, d M Y')->default(today())->minDate(today()->subDays(7)),
                Radio::make('location')->label('Tempat')->options(['store' => 'Di Outlet', 'home' => 'Home Care'])->default('store')->inline()->live(),
                Select::make('customer_id')->label('Pelanggan terdaftar')->searchable()->live()
                    ->getSearchResultsUsing(fn (string $search) => Customer::where('name', 'like', "%{$search}%")->orWhere('phone', 'like', '%'.preg_replace('/\D/', '', $search).'%')
                        ->limit(20)->get()->mapWithKeys(fn ($c) => [$c->id => $c->name.($c->phone ? ' · '.$c->phone : '')]))
                    ->getOptionLabelUsing(fn ($value) => ($c = Customer::find($value)) ? $c->name.($c->phone ? ' · '.$c->phone : '') : null)
                    ->afterStateUpdated(function ($state, Set $set) {
                        if ($c = Customer::find($state)) {
                            $set('address', $c->address);
                        }
                    })
                    ->helperText('Cari nama / nomor. Kosongkan untuk pelanggan baru.'),
                Grid::make(2)->hidden(fn (Get $get) => filled($get('customer_id')))->schema([
                    TextInput::make('customer_name')->label('Nama pelanggan baru')->maxLength(120)->requiredWithout('customer_id'),
                    TextInput::make('customer_phone')->label('No. WhatsApp')->tel()->maxLength(20)->placeholder('08xx'),
                ]),
                TextInput::make('address')->label('Alamat home care')->maxLength(255)
                    ->visible(fn (Get $get) => $get('location') === 'home')->helperText('Gratis transport area Bekasi. Khusus wanita & anak.'),
                TextInput::make('travel_min')->label('Waktu perjalanan terapis (sekali jalan)')->numeric()->minValue(0)->maxValue(180)->suffix('menit')
                    ->placeholder((string) Setting::get('erp_travel_min', 45))->visible(fn (Get $get) => $get('location') === 'home')
                    ->helperText('Jadwal terapis dikunci sebelum & sesudah layanan selama perjalanan. Kosong = bawaan.'),
            ]),
            Repeater::make('items')->label('Layanan')->minItems(1)->defaultItems(1)->addActionLabel('Tambah layanan')->reorderable(false)
                ->columns(4)->schema([
                    Select::make('treatment_id')->label('Layanan')->options($treatments)->required()->searchable()->live()->columnSpan(2)
                        ->afterStateUpdated(fn ($state, Set $set) => $set('duration', Treatment::find($state)?->duration_min)),
                    Select::make('therapist_id')->label('Terapis')->options(fn () => Employee::therapists()->pluck('name', 'id'))->placeholder('Siapa saja'),
                    TextInput::make('time')->label('Jam mulai')->type('time')->required()->step(900),
                    TextInput::make('duration')->label('Durasi (menit)')->numeric()->minValue(5)->maxValue(600)->placeholder('ikut layanan'),
                ]),
            TextInput::make('lead_code')->label('Kode web dari chat (opsional)')->placeholder('MK-7F3K2')->maxLength(8)
                ->helperText('Dari pesan pertama pelanggan "Kode web: MK-…". Menghubungkan booking dengan iklan asalnya.'),
            Textarea::make('notes')->label('Catatan')->rows(2)->maxLength(500),
            Toggle::make('force')->label('Terapis setuju di luar jam kerja (lembur)')->dehydrated()->visible(fn () => Access::full()),
        ];
    }

    /**
     * Registrasi saat pelanggan tiba di Outlet (tanpa booking): nama + No. WhatsApp wajib, langsung berstatus "Datang".
     * Pelanggan lama dikenali dari nomornya. Nomor dipakai untuk nota, survei kepuasan & pengingat kembali.
     */
    public static function walkInAction(): Action
    {
        $now = now()->copy()->setMinute((int) (floor(now()->minute / 15) * 15))->format('H:i');

        return Action::make('walkin')->label('Pelanggan datang')->icon(Heroicon::OutlinedUserPlus)
            ->modalHeading('Registrasi pelanggan datang')->modalDescription('Wajib sebelum dilayani: nama dan nomor WhatsApp. Pelanggan lama otomatis dikenali dari nomornya.')
            ->modalWidth('3xl')->modalSubmitActionLabel('Simpan & mulai layanan')
            ->schema([
                Grid::make(2)->schema([
                    TextInput::make('customer_phone')->label('No. WhatsApp')->tel()->required()->maxLength(20)->placeholder('08xx')->autofocus()
                        ->live(onBlur: true)
                        ->rule(fn () => fn (string $attribute, $value, \Closure $fail) => strlen((string) Erp::phone($value)) >= 10 ? null : $fail('Nomor WhatsApp belum lengkap.'))
                        ->afterStateUpdated(function ($state, Set $set) {
                            $c = ($p = Erp::phone($state)) ? Customer::where('phone', $p)->first() : null;
                            $set('known', $c ? $c->name : null);
                            if ($c) {
                                $set('customer_name', $c->name);
                            }
                        })
                        ->helperText(fn (Get $get) => $get('known') ? '✓ Pelanggan lama: '.$get('known') : 'Untuk nota, survei kepuasan & pengingat kembali.'),
                    TextInput::make('customer_name')->label('Nama pelanggan')->required()->maxLength(120),
                    Select::make('source')->label('Tahu Mauku dari mana?')->options(Erp::SOURCES)->native(false)
                        ->hidden(fn (Get $get) => filled($get('known'))),
                ]),
                Repeater::make('items')->label('Layanan')->minItems(1)->defaultItems(1)->addActionLabel('Tambah layanan')->reorderable(false)
                    ->columns(4)->default([['time' => $now]])->schema([
                        Select::make('treatment_id')->label('Layanan')->required()->searchable()->columnSpan(2)
                            ->options(fn () => Treatment::where('active', true)->orderBy('name')->get()->mapWithKeys(fn ($t) => [$t->id => $t->name.' · '.$t->duration_min.' mnt'])),
                        Select::make('therapist_id')->label('Terapis')->options(fn () => Employee::therapists()->pluck('name', 'id'))->placeholder('Siapa saja'),
                        TextInput::make('time')->label('Jam mulai')->type('time')->required()->step(900)->default($now),
                    ]),
                Hidden::make('known'),
            ])
            ->action(function (array $data, Action $action) {
                unset($data['known']);
                try {
                    $b = BookingService::save(null, $data + ['date' => today()->toDateString(), 'location' => 'store', 'status' => 'datang']);
                    Notification::make()->success()->title('Terdaftar: '.$b->customer_name)->body('Status "Datang". Setelah selesai, bayar dari kasir › "Dari booking hari ini".')->send();
                } catch (RuntimeException $e) {
                    Notification::make()->danger()->title('Belum bisa disimpan')->body($e->getMessage())->persistent()->send();
                    $action->halt();
                }
            });
    }

    /** Data form dari booking yang ada. */
    public static function formData(Booking $b): array
    {
        return [
            'date' => $b->date->toDateString(), 'location' => $b->location, 'address' => $b->address, 'travel_min' => $b->travel_min,
            'customer_id' => $b->customer_id, 'customer_name' => $b->customer_name, 'customer_phone' => $b->customer_phone,
            'lead_code' => $b->lead_code, 'notes' => $b->notes, 'force' => false,
            'items' => $b->items->map(fn ($i) => [
                'treatment_id' => $i->treatment_id, 'therapist_id' => $i->therapist_id,
                'time' => $i->start_at->format('H:i'), 'duration' => $i->start_at->diffInMinutes($i->end_at),
            ])->all(),
        ];
    }

    /** Jalankan simpan; tampilkan pesan dan hentikan modal bila ditolak. */
    public static function persist(?Booking $b, array $data, Action $action): void
    {
        try {
            BookingService::save($b, $data, Access::full() && (bool) ($data['force'] ?? false));
            Notification::make()->success()->title('Booking disimpan')->send();
        } catch (RuntimeException $e) {
            Notification::make()->danger()->title('Belum bisa disimpan')->body($e->getMessage())->persistent()->send();
            $action->halt();
        }
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['items.therapist', 'trips']))
            ->defaultSort('date')
            ->columns([
                TextColumn::make('date')->label('Tanggal')->date('D, d M')->sortable()->description(fn (Booking $r) => $r->timeLabel()),
                TextColumn::make('customer_name')->label('Pelanggan')->weight('bold')->searchable(['customer_name', 'customer_phone'])
                    ->description(fn (Booking $r) => $r->location === 'home' ? new HtmlString(e('Home Care · '.str($r->address)->limit(30)).'<br>'.e(Transport::label($r))) : 'Di Outlet'),
                TextColumn::make('services')->label('Layanan & terapis')->state(fn (Booking $r) => $r->items->map(fn ($i) => $i->start_at->format('H:i').' '.$i->service_name.($i->therapist ? ' · '.$i->therapist->name : ''))->all())
                    ->listWithLineBreaks(),
                TextColumn::make('status')->label('Status')->badge()->formatStateUsing(fn ($state) => Booking::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => match ($state) {
                        'dipesan' => 'info', 'datang' => 'warning', 'selesai' => 'success', default => 'gray'
                    }),
            ])
            ->filters([
                Filter::make('when')->label('Tanggal')->schema([
                    Select::make('range')->label('Tampilkan')->options(['today' => 'Hari ini', 'upcoming' => 'Hari ini & ke depan', 'past' => 'Sudah lewat', 'all' => 'Semua'])->default('upcoming')->native(false),
                ])->query(fn (Builder $query, array $data) => match ($data['range'] ?? 'upcoming') {
                    'today' => $query->whereDate('date', today()),
                    'upcoming' => $query->whereDate('date', '>=', today()),
                    'past' => $query->whereDate('date', '<', today()),
                    default => $query,
                }),
                SelectFilter::make('status')->label('Status')->options(Booking::STATUSES),
            ])
            ->recordActions([
                Action::make('pay')->label('Bayar')->icon(Heroicon::OutlinedCalculator)
                    ->visible(fn (Booking $r) => ! $r->transaction_id && in_array($r->status, Booking::ACTIVE, true) && $r->date->isToday() && Access::allows(Cashier::class))
                    ->url(fn (Booking $r) => Cashier::getUrl(['booking' => $r->id])),
                Action::make('wa')->label('Kirim konfirmasi')->icon(Heroicon::OutlinedChatBubbleLeftRight)->color('success')
                    ->visible(fn (Booking $r) => $r->customer_phone && in_array($r->status, Booking::ACTIVE, true))
                    ->url(fn (Booking $r) => Erp::wa($r->customer_phone, BookingService::confirmText($r)), true),
                self::transportAction(),
                Action::make('edit')->label('Ubah')->icon(Heroicon::OutlinedPencilSquare)
                    ->visible(fn (Booking $r) => in_array($r->status, Booking::ACTIVE, true) && ! $r->transaction_id)
                    ->modalHeading('Ubah booking')->modalWidth('4xl')->schema(self::formSchema())
                    ->fillForm(fn (Booking $r) => self::formData($r))
                    ->action(fn (Booking $record, array $data, Action $action) => self::persist($record, $data, $action)),
                ActionGroup::make([
                    self::statusAction('datang', 'Pelanggan datang', Heroicon::OutlinedCheck),
                    self::statusAction('tidak_datang', 'Tidak datang', Heroicon::OutlinedUserMinus),
                    self::statusAction('batal', 'Batalkan', Heroicon::OutlinedXMark),
                    self::statusAction('dipesan', 'Aktifkan lagi', Heroicon::OutlinedArrowUturnLeft),
                ])->label('Status')->button()->color('gray'),
            ])
            ->emptyStateHeading('Belum ada booking')
            ->emptyStateDescription('Klik "Tambah booking". Jadwal per terapis ada di menu Jadwal terapis.');
    }

    /** Ongkos ojek terapis (dipesan admin/kasir) → otomatis jadi pengeluaran "Transport home care" di Keuangan. */
    public static function transportAction(): Action
    {
        $leg = fn (string $k, string $label) => Section::make($label)->columns(3)->compact()->schema([
            Select::make($k.'_provider')->label('Aplikasi')->options(BookingTrip::PROVIDERS)->default('gojek')->native(false),
            TextInput::make($k.'_cost')->label('Ongkos')->numeric()->minValue(0)->maxValue(5000000)->prefix('Rp')->placeholder('kosong = belum / tidak ada'),
            Select::make($k.'_account')->label('Dibayar dari')->options(['kas' => 'Tunai (laci kasir)', 'bank' => 'Bank / e-wallet'])->default('kas')->native(false),
            FileUpload::make($k.'_receipt')->label('Foto struk (opsional)')->image()->disk('local')->directory('struk-ojek')->visibility('private')
                ->maxSize(8192)->automaticallyResizeImagesMode('contain')->automaticallyResizeImagesToWidth('1280')->automaticallyResizeImagesToHeight('1280')->columnSpanFull(),
        ]);

        return Action::make('transport')->label('Ongkos ojek')->icon(Heroicon::OutlinedTruck)->color('gray')
            ->visible(fn (Booking $r) => $r->location === 'home' && $r->status !== 'batal')
            ->modalHeading(fn (Booking $r) => 'Ongkos ojek terapis · '.$r->customer_name)
            ->modalDescription('Ojek dipesan admin/kasir, terapis tinggal berangkat. Ongkos otomatis tercatat di Keuangan › Pengeluaran (Transport home care).')
            ->modalWidth('2xl')->modalSubmitActionLabel('Simpan')
            ->fillForm(function (Booking $r) {
                $d = [];
                foreach (BookingTrip::LEGS as $k => $l) {
                    $t = $r->trips->firstWhere('leg', $k);
                    $d += [$k.'_provider' => $t->provider ?? 'gojek', $k.'_cost' => $t?->cost, $k.'_account' => $t->account ?? 'kas', $k.'_receipt' => $t?->receipt];
                }

                return $d;
            })
            ->schema([$leg('pergi', 'Berangkat (outlet → rumah pelanggan)'), $leg('pulang', 'Pulang (rumah pelanggan → outlet)')])
            ->action(function (Booking $record, array $data) {
                foreach (array_keys(BookingTrip::LEGS) as $k) {
                    Transport::saveLeg($record, $k, $data[$k.'_provider'] ?? null, filled($data[$k.'_cost'] ?? null) ? (int) $data[$k.'_cost'] : null,
                        $data[$k.'_account'] ?? 'kas', $data[$k.'_receipt'] ?? null);
                }
                Notification::make()->success()->title('Ongkos ojek dicatat')->body('Total '.Erp::rp(Transport::total($record->load('trips'))).' masuk Keuangan › Pengeluaran.')->send();
            });
    }

    private static function statusAction(string $status, string $label, $icon): Action
    {
        return Action::make('st_'.$status)->label($label)->icon($icon)
            ->visible(fn (Booking $r) => ! $r->transaction_id && $r->status !== $status && ($status === 'dipesan' ? ! in_array($r->status, Booking::ACTIVE, true) : in_array($r->status, Booking::ACTIVE, true)))
            ->requiresConfirmation(in_array($status, ['batal', 'tidak_datang'], true))
            ->action(function (Booking $record) use ($status) {
                try {
                    BookingService::setStatus($record, $status);
                    Notification::make()->success()->title('Status: '.Booking::STATUSES[$status])->send();
                } catch (RuntimeException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                }
            });
    }

    public static function canCreate(): bool
    {
        return false; // dibuat lewat tombol "Tambah booking" (validasi jadwal)
    }

    public static function getPages(): array
    {
        return ['index' => ManageBookings::route('/')];
    }
}
