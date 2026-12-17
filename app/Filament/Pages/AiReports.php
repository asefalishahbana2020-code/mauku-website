<?php

namespace App\Filament\Pages;

use App\Models\AiReport;
use App\Services\AiAnalyst;
use App\Support\RoleGate;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Throwable;

class AiReports extends Page
{
    use RoleGate;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?string $navigationLabel = 'Laporan AI';

    protected static string|\UnitEnum|null $navigationGroup = 'Iklan';

    protected static ?string $title = 'Laporan analis AI';

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'laporan-ai';

    protected string $view = 'filament.pages.ai-reports';

    public ?int $selected = null;

    public static function getNavigationBadge(): ?string
    {
        try {
            return AiReport::query()->whereNull('read_at')->exists() ? 'baru' : null;
        } catch (Throwable) {
            return null;
        }
    }

    public function getSubheading(): ?string
    {
        return 'Ringkasan dan saran iklan yang ditulis AI dari data website. Dibuat otomatis setiap Senin pagi, atau kapan saja lewat tombol.';
    }

    public function show(int $id): void
    {
        $this->selected = $id;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('run')->label('Buat laporan sekarang')->icon(Heroicon::OutlinedSparkles)
                ->disabled(! AiAnalyst::enabled())
                ->tooltip(AiAnalyst::enabled() ? null : 'Isi penyedia AI dan API key di Pengaturan › WhatsApp & AI › Token AI')
                ->schema([
                    Select::make('days')->label('Periode')->options(['7' => '7 hari terakhir', '14' => '14 hari terakhir', '30' => '30 hari terakhir'])->default('7')->required(),
                ])
                ->modalHeading('Buat laporan AI')
                ->modalDescription('AI membaca statistik periode ini lalu menulis ringkasan dan saran. Butuh sekitar 10–60 detik.')
                ->modalSubmitActionLabel('Buat laporan')
                ->action(function (array $data) {
                    $days = (int) $data['days'];
                    try {
                        $r = AiAnalyst::generate(now('Asia/Jakarta')->subDays($days - 1)->startOfDay(), now('Asia/Jakarta'));
                        $this->selected = $r->id;
                        Notification::make()->success()->title('Laporan selesai')->send();
                    } catch (Throwable $e) {
                        Notification::make()->danger()->title('Laporan gagal dibuat')->body($e->getMessage())->persistent()->send();
                    }
                }),
            Action::make('settings')->label('Pengaturan AI')->color('gray')->icon(Heroicon::OutlinedCog6Tooth)
                ->url(TechSettings::getUrl()),
        ];
    }

    protected function getViewData(): array
    {
        $list = AiReport::query()->latest('id')->limit(30)->get(['id', 'period_start', 'period_end', 'provider', 'model', 'is_auto', 'read_at', 'created_at']);
        $current = $this->selected ? AiReport::find($this->selected) : AiReport::query()->latest('id')->first();
        if ($current && ! $current->read_at) {
            $current->forceFill(['read_at' => now()])->save();
        }

        return [
            'list' => $list,
            'current' => $current,
            'enabled' => AiAnalyst::enabled(),
            'providers' => AiAnalyst::PROVIDERS,
        ];
    }
}
