<?php

namespace App\Filament\Pages;

use App\Services\AiAnalyst;
use App\Services\Erp\ManagerAssistant;
use App\Support\Erp;
use App\Support\RoleGate;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use Throwable;

/** Asisten AI gaya manager untuk Owner & Admin. Percakapan tidak disimpan (hilang saat halaman ditutup). */
class AiAssistant extends Page
{
    use RoleGate;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?string $navigationLabel = 'Asisten AI';

    protected static ?string $title = 'Asisten AI (manager)';

    protected static string|\UnitEnum|null $navigationGroup = Erp::GROUP;

    protected static ?int $navigationSort = 0;

    protected static ?string $slug = 'erp/asisten-ai';

    protected string $view = 'filament.pages.ai-assistant';

    /** @var array<int, array{role: string, text: string}> */
    public array $messages = [];

    public string $q = '';

    public function getSubheading(): ?string
    {
        return 'Tanya seperti ke manajer: kondisi bisnis, terapis, promo, target. Dijawab dari angka penjualan, booking, keuangan, stok, dan kinerja terapis. Nama & no. HP pelanggan tidak dikirim ke AI.';
    }

    public function enabled(): bool
    {
        return AiAnalyst::enabled();
    }

    public function send(?string $preset = null): void
    {
        $q = trim($preset ?? $this->q);
        if ($q === '' || ! $this->enabled()) {
            return;
        }
        $q = mb_substr($q, 0, 1000);
        $history = $this->messages;
        $this->messages[] = ['role' => 'user', 'text' => $q];
        $this->q = '';
        try {
            $this->messages[] = ['role' => 'ai', 'text' => ManagerAssistant::ask($q, $history)];
        } catch (Throwable $e) {
            report($e);
            $this->messages[] = ['role' => 'error', 'text' => 'Asisten belum bisa menjawab: '.$e->getMessage()];
        }
    }

    public function clear(): void
    {
        $this->messages = [];
    }

    public function html(string $text): string
    {
        return Str::markdown($text, ['html_input' => 'escape', 'allow_unsafe_links' => false]);
    }
}
