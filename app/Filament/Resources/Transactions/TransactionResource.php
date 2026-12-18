<?php

namespace App\Filament\Resources\Transactions;

use App\Filament\Resources\Transactions\Pages\ManageTransactions;
use App\Models\CustomerRating;
use App\Models\Survey;
use App\Models\Transaction;
use App\Services\Erp\Fraud;
use App\Services\Erp\Pos;
use App\Services\Erp\Receipt;
use App\Support\Erp;
use App\Support\RoleGate;
use BackedEnum;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Text;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use RuntimeException;

class TransactionResource extends Resource
{
    use RoleGate;

    protected static ?string $model = Transaction::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static ?string $modelLabel = 'nota';

    protected static ?string $pluralModelLabel = 'Riwayat nota';

    protected static ?string $navigationLabel = 'Riwayat nota';

    protected static string|\UnitEnum|null $navigationGroup = Erp::G_DAY;

    protected static ?string $slug = 'erp/nota';

    protected static ?int $navigationSort = 5;

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['payments', 'items.therapist', 'cashier']))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('number')->label('No. nota')->searchable(['number', 'customer_name'])->weight('bold')
                    ->description(fn (Transaction $r) => $r->created_at->translatedFormat('d M Y H:i')),
                TextColumn::make('customer_name')->label('Pelanggan')
                    ->description(fn (Transaction $r) => str($r->items->pluck('name')->join(', '))->limit(50)),
                TextColumn::make('total')->label('Total')->formatStateUsing(fn ($state) => Erp::rp($state))->alignEnd()
                    ->description(fn (Transaction $r) => $r->payments->map->label()->unique()->join(' + ')),
                TextColumn::make('status')->label('Status')->badge()->formatStateUsing(fn ($state) => $state === 'batal' ? 'Batal' : 'Lunas')
                    ->color(fn ($state) => $state === 'batal' ? 'danger' : 'success')
                    ->description(fn (Transaction $r) => $r->status === 'batal' ? str($r->void_reason)->limit(40)
                        : $r->cashier?->name.($r->receipt_status ? ' · struk WA: '.(Receipt::STATUS[$r->receipt_status] ?? $r->receipt_status) : ''))
                    ->tooltip(fn (Transaction $r) => $r->receipt_error),
            ])
            ->filters([
                Filter::make('date')->label('Tanggal')->schema([
                    DatePicker::make('from')->label('Dari')->native(false)->default(today()),
                    DatePicker::make('to')->label('Sampai')->native(false)->default(today()),
                ])->query(fn (Builder $query, array $data) => $query
                    ->when($data['from'] ?? null, fn ($q, $v) => $q->whereDate('trx_date', '>=', Carbon::parse($v)->toDateString()))
                    ->when($data['to'] ?? null, fn ($q, $v) => $q->whereDate('trx_date', '<=', Carbon::parse($v)->toDateString())))
                    ->indicateUsing(fn (array $data) => ($data['from'] ?? null) ? 'Tanggal: '.Carbon::parse($data['from'])->translatedFormat('d M Y').' – '.(($data['to'] ?? null) ? Carbon::parse($data['to'])->translatedFormat('d M Y') : '…') : null),
                SelectFilter::make('status')->label('Status')->options(['lunas' => 'Lunas', 'batal' => 'Batal']),
            ])
            ->recordActions([
                Action::make('view')->label('Struk')->icon(Heroicon::OutlinedDocumentText)->color('gray')
                    ->modalHeading(fn (Transaction $r) => 'Struk '.$r->number)->modalWidth('md')->modalSubmitAction(false)->modalCancelActionLabel('Tutup')
                    ->schema(fn (Transaction $record) => [
                        Text::make(new HtmlString('<pre style="white-space:pre;font-size:.78rem;line-height:1.35;overflow-x:auto">'.e(Pos::receiptText($record)).'</pre>'
                            .($record->status === 'batal' ? '<p style="color:#b91c1c;margin-top:8px">DIBATALKAN: '.e($record->void_reason).'</p>' : ''))),
                    ]),
                Action::make('survey')->label(fn (Transaction $r) => self::surveyLabel($r))->icon(Heroicon::OutlinedStar)->color('gray')->disabled()
                    ->visible(fn (Transaction $r) => $r->status === 'lunas')
                    ->tooltip('Survei kepuasan dikirim otomatis lewat WhatsApp; kasir tidak mengisi nilai.'),
                Action::make('wa')->label('Kirim WA')->icon(Heroicon::OutlinedChatBubbleLeftRight)->color('success')
                    ->visible(fn (Transaction $r) => $r->status === 'lunas' && Pos::receiptWa($r))
                    ->url(fn (Transaction $r) => Pos::receiptWa($r), true),
                Action::make('void')->label('Batalkan')->icon(Heroicon::OutlinedXCircle)->color('danger')->authorize(fn () => Fraud::mayApprove())
                    ->visible(fn (Transaction $r) => $r->status === 'lunas')
                    ->modalHeading(fn (Transaction $r) => 'Batalkan nota '.$r->number.'?')
                    ->modalSubmitActionLabel('Batalkan nota')->modalCancelActionLabel('Kembali')
                    ->modalDescription('Nota tetap tersimpan dengan status Batal. Booking terkait kembali ke status "Datang".')
                    ->schema([
                        Textarea::make('reason')->label('Alasan pembatalan')->required()->maxLength(300)->rows(2),
                        TextInput::make('pin')->label('PIN Owner')->password()->autocomplete('new-password')->maxLength(12)->required()
                            ->visible(fn () => Fraud::needsPin())->helperText('Pembatalan nota perlu persetujuan Owner.'),
                    ])
                    ->action(function (Transaction $record, array $data, Action $action) {
                        try {
                            if (Fraud::needsPin()) {
                                Fraud::checkPin($data['pin'] ?? null, 'membatalkan nota');
                            }
                            Pos::void($record, $data['reason']);
                            Fraud::log('batal', (int) $record->total, $record->number.' · '.$data['reason'], ['transaction_id' => $record->id], Fraud::needsPin());
                            Notification::make()->success()->title('Nota dibatalkan')->send();
                        } catch (RuntimeException $e) {
                            Notification::make()->danger()->title($e->getMessage())->send();
                            $action->halt();
                        }
                    }),
            ])
            ->emptyStateHeading('Belum ada nota di tanggal ini')
            ->emptyStateDescription('Transaksi dibuat dari menu Kasir.');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ManageTransactions::route('/')];
    }

    /** Label survei WA (atau nilai lama dari kasir). */
    public static function surveyLabel(Transaction $r): string
    {
        if ($s = Survey::where('transaction_id', $r->id)->first()) {
            return $s->min_rating ? 'Survei '.round((float) $s->items()->avg('rating'), 1).' ★' : Survey::STATUSES[$s->status] ?? $s->status;
        }
        $v = CustomerRating::where('transaction_id', $r->id)->value('rating');

        return $v ? $v.' ★ (kasir)' : 'Tanpa survei';
    }
}
