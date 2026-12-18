<?php

namespace App\Filament\Pages;

use App\Services\Erp\Reconcile;
use App\Support\Erp;
use App\Support\RoleGate;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;

/** Rekonsiliasi gaji, komisi & kasbon per karyawan, dicocokkan dengan Keuangan (Owner/Admin). */
class ReconcilePage extends Page
{
    use RoleGate;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static ?string $navigationLabel = 'Rekonsiliasi';

    protected static ?string $title = 'Rekonsiliasi gaji & kasbon';

    protected static string|\UnitEnum|null $navigationGroup = Erp::G_STAFF;

    protected static ?int $navigationSort = 6;

    protected static ?string $slug = 'erp/rekonsiliasi';

    protected string $view = 'filament.pages.reconcile';

    #[Url]
    public ?string $from = null;

    #[Url]
    public ?string $to = null;

    public function getSubheading(): ?string
    {
        return 'Per karyawan: Gaji + Komisi − Potongan kasbon = Uang diterima. Dihitung dari tanggal dibayar, lalu dicocokkan dengan catatan Keuangan.';
    }

    public function mount(): void
    {
        $this->from ??= today()->startOfMonth()->subMonthNoOverflow()->toDateString();
        $this->to ??= today()->toDateString();
    }

    public function data(): array
    {
        $ok = fn ($d) => is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d);
        $from = $ok($this->from) ? $this->from : today()->startOfMonth()->toDateString();
        $to = $ok($this->to) ? $this->to : today()->toDateString();

        return $from > $to ? ['error' => 'Tanggal awal harus sebelum tanggal akhir.'] : Reconcile::report($from, $to);
    }

    public function csv()
    {
        $d = $this->data();
        if (isset($d['error'])) {
            return null;
        }
        $out = fopen('php://temp', 'r+');
        fputcsv($out, ['Karyawan', 'Gaji', 'Komisi', 'Potongan kasbon', 'Uang diterima', 'Kasbon diambil', 'Sisa kasbon']);
        foreach ($d['rows'] as $r) {
            fputcsv($out, [$r['e']->name, $r['salary'], $r['commission'], $r['cut'], $r['received'], $r['loan'], $r['loan_left']]);
        }
        rewind($out);
        $csv = stream_get_contents($out);

        return response()->streamDownload(fn () => print ($csv), 'rekonsiliasi-'.$this->from.'-'.$this->to.'.csv', ['Content-Type' => 'text/csv']);
    }
}
