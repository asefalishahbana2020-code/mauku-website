<?php

namespace App\Filament\Pages;

use App\Models\Transaction;
use App\Services\Erp\Simulation;
use App\Support\Access;
use App\Support\RoleGate;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Data simulasi (SIM) di sistem live: isi & hapus. Hanya Owner. */
class SimulationPage extends Page
{
    use RoleGate;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBeaker;

    protected static ?string $navigationLabel = 'Data simulasi';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?string $title = 'Data simulasi';

    protected static ?string $slug = 'pengaturan/data-simulasi';

    protected string $view = 'filament.pages.simulation';

    public static function canAccess(): bool
    {
        return Access::owner();
    }

    public function getSubheading(): ?string
    {
        return 'Contoh transaksi 10 hari (layanan, karyawan, pelanggan, booking, nota, survei, absensi, kasbon, chat) untuk mencoba semua menu. Semua bertanda (SIM) dan tidak pernah mengirim WhatsApp.';
    }

    public function stats(): array
    {
        $by = DB::table('sim_records')->selectRaw('tbl, COUNT(*) AS n')->groupBy('tbl')->pluck('n', 'tbl')->all();

        return ['total' => array_sum($by), 'by' => $by, 'info' => Simulation::info(),
            'omzet' => (int) Transaction::whereIn('id', DB::table('sim_records')->where('tbl', 'transactions')->pluck('row_id'))->where('status', 'lunas')->sum('total')];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('fill')->label('Isi data simulasi')->icon(Heroicon::OutlinedPlay)->visible(fn () => Simulation::count() === 0)
                ->requiresConfirmation()->modalDescription('Menambahkan data contoh 10 hari terakhir bertanda (SIM). Data asli tidak diubah.')
                ->action(function () {
                    try {
                        $s = Simulation::run();
                        Notification::make()->success()->title('Data simulasi diisi')->body($s['nota'].' nota dalam '.$s['days'].' hari.')->send();
                    } catch (RuntimeException $e) {
                        Notification::make()->danger()->title('Belum bisa')->body($e->getMessage())->persistent()->send();
                    }
                }),
            Action::make('purge')->label('Hapus data simulasi')->icon(Heroicon::OutlinedTrash)->color('danger')->visible(fn () => Simulation::count() > 0)
                ->requiresConfirmation()->modalHeading('Hapus semua data simulasi?')
                ->modalDescription('Hanya data bertanda (SIM) yang dibuat simulasi yang dihapus. Data asli tetap.')
                ->modalSubmitActionLabel('Ya, hapus')
                ->action(function () {
                    $n = Simulation::purge();
                    Notification::make()->success()->title('Data simulasi dihapus')->body($n.' baris data dihapus.')->send();
                }),
        ];
    }
}
