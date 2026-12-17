<?php

namespace App\Filament\Pages;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\CustomerFollowup;
use App\Services\Erp\Crm;
use App\Support\Erp;
use App\Support\RoleGate;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;

/** Follow-up pelanggan: pengingat booking besok (H-1), yang lama tidak datang, ulang tahun; kirim WA (semi-otomatis) lalu catat hasilnya. */
class FollowupPage extends Page
{
    use RoleGate;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleBottomCenterText;

    protected static ?string $navigationLabel = 'Follow-up pelanggan';

    protected static ?string $title = 'Follow-up pelanggan';

    protected static string|\UnitEnum|null $navigationGroup = Erp::G_CUSTOMER;

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'erp/follow-up';

    protected string $view = 'filament.pages.followup';

    #[Url]
    public string $tab = 'besok';

    public static function getNavigationBadge(): ?string
    {
        $n = count(Crm::due()) + Crm::reminders()->whereNull('reminded_at')->count();

        return $n ? (string) $n : null;
    }

    /** Dipanggil saat "Kirim WA" diklik (WhatsApp terbuka di tab baru). */
    public function markReminded(int $id, bool $undo = false): void
    {
        Booking::whereKey($id)->update(['reminded_at' => $undo ? null : now()]);
    }

    public function recordAction(): Action
    {
        return Action::make('record')->label('Catat hasil')->link()
            ->modalHeading(fn (array $arguments) => 'Hasil follow-up · '.Customer::find($arguments['customer'])?->name)
            ->modalWidth('md')->modalSubmitActionLabel('Simpan')
            ->fillForm(['result' => 'dihubungi', 'channel' => 'wa'])
            ->schema([
                Radio::make('result')->label('Hasil')->options(CustomerFollowup::RESULTS)->required(),
                Radio::make('channel')->label('Lewat')->options(CustomerFollowup::CHANNELS)->inline()->required(),
                TextInput::make('notes')->label('Catatan')->maxLength(255),
            ])
            ->action(function (array $data, array $arguments) {
                Crm::record((int) $arguments['customer'], $data['result'], $data['channel'], $data['notes'] ?? null);
                Notification::make()->success()->title('Tercatat. Pelanggan ini disembunyikan '.Crm::cfg()['cooldown'].' hari.')->send();
            });
    }

    public function optOutAction(): Action
    {
        return Action::make('optOut')->label('Jangan dihubungi')->link()->color('gray')->requiresConfirmation()
            ->modalHeading('Pelanggan minta tidak dihubungi lagi?')->modalDescription('Pelanggan tidak akan muncul lagi di daftar follow-up (bisa diubah di data pelanggan).')
            ->modalSubmitActionLabel('Ya, jangan hubungi')
            ->action(fn (array $arguments) => Customer::whereKey($arguments['customer'])->update(['wa_opt_out' => true]));
    }
}
