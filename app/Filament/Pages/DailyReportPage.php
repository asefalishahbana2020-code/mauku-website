<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Services\Erp\DailyReport;
use App\Support\Erp;
use App\Support\RoleGate;
use BackedEnum;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;

/** Laporan tutup harian: ringkasan satu hari + kirim ke WA Owner. */
class DailyReportPage extends Page
{
    use RoleGate;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentChartBar;

    protected static ?string $navigationLabel = 'Laporan harian';

    protected static ?string $title = 'Laporan tutup harian';

    protected static string|\UnitEnum|null $navigationGroup = Erp::GROUP;

    protected static ?int $navigationSort = 9;

    protected static ?string $slug = 'erp/laporan-harian';

    protected string $view = 'filament.pages.daily-report';

    #[Url]
    public ?string $d = null;

    public function date(): string
    {
        return $this->d && preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->d) ? $this->d : today()->toDateString();
    }

    public function report(): array
    {
        return DailyReport::make($this->date());
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('owner')->label('No. WA Owner')->icon(Heroicon::OutlinedPhone)->color('gray')
                ->modalHeading('Nomor WhatsApp Owner')->modalWidth('sm')->modalSubmitActionLabel('Simpan')
                ->fillForm(fn () => ['phone' => Setting::get('erp_owner_wa')])
                ->schema([TextInput::make('phone')->label('No. WA')->tel()->placeholder('08xxxxxxxxxx')->required()
                    ->helperText('Laporan harian dikirim ke nomor ini. Kasir juga bisa mengirim laporan ini saat menutup kasir.')])
                ->action(function (array $data) {
                    if (! Erp::phone($data['phone'])) {
                        Notification::make()->danger()->title('Nomor tidak valid')->send();

                        return;
                    }
                    Setting::putMany(['erp_owner_wa' => Erp::phone($data['phone'])]);
                    Notification::make()->success()->title('Nomor Owner disimpan')->send();
                }),
        ];
    }

    public function prev(): void
    {
        $this->d = Carbon::parse($this->date())->subDay()->toDateString();
    }

    public function next(): void
    {
        $this->d = Carbon::parse($this->date())->addDay()->toDateString();
    }
}
