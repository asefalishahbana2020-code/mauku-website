<?php

namespace App\Filament\Pages;

use App\Models\AgentMessage;
use App\Models\Setting;
use App\Services\AgentTeam;
use App\Services\AiAnalyst;
use App\Support\RoleGate;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

/** Grup Tim AI: agen spesialis melapor & menjawab di sini; Owner dan tim bisa menyapa agen dengan @nama. Pengganti laporan WhatsApp. */
class AgentGroup extends Page
{
    use RoleGate;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?string $navigationLabel = 'Grup Tim AI';

    protected static ?string $title = 'Grup Tim AI';

    protected static ?int $navigationSort = -1;

    protected static ?string $slug = 'grup-tim-ai';

    protected string $view = 'filament.pages.agent-group';

    public string $body = '';

    public string $filter = 'all';

    public int $limit = 40;

    public function getSubheading(): ?string
    {
        return 'Agen AI melapor otomatis di sini (bukan WhatsApp). Tanya agen dengan menulis @konten, @kol, @iklan, @operasional, @keuangan, atau @manajer.';
    }

    public static function getNavigationBadge(): ?string
    {
        $n = rescue(fn () => AgentTeam::unread(auth()->id()), 0, false);

        return $n ? (string) min($n, 99) : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Pesan agen yang belum dibaca';
    }

    public function mount(): void
    {
        AgentTeam::markRead((int) auth()->id());
    }

    public function send(): void
    {
        $text = trim($this->body);
        if ($text === '') {
            return;
        }
        $msg = AgentMessage::create(['agent' => null, 'user_id' => auth()->id(), 'kind' => 'chat', 'body' => Str::limit($text, 2000, '')]);
        $this->body = '';
        @set_time_limit(180);
        foreach (AgentTeam::mentioned($text) as $agent) {
            AgentTeam::reply($agent, $msg);
        }
        AgentTeam::markRead((int) auth()->id());
    }

    public function mention(string $agent): void
    {
        $this->body = '@'.$agent.' '.ltrim($this->body);
    }

    public function more(): void
    {
        $this->limit += 40;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('report')->label('Minta laporan sekarang')->icon(Heroicon::OutlinedDocumentText)->color('gray')
                ->modalHeading('Minta laporan agen')
                ->modalDescription('Laporan mingguan sudah otomatis tiap Senin. Pakai ini bila Bapak butuh angka terbaru sekarang.')
                ->schema([Select::make('agent')->label('Agen')->options(collect(AgentTeam::AGENTS)->map(fn ($c) => $c['name'])->all())->required()->native(false)])
                ->modalSubmitActionLabel('Minta laporan')
                ->action(function (array $data) {
                    @set_time_limit(180);
                    AgentTeam::report($data['agent']);
                    AgentTeam::markRead((int) auth()->id());
                    Notification::make()->success()->title('Laporan masuk ke grup')->send();
                }),
            Action::make('targets')->label('Target operasional & keuangan')->icon(Heroicon::OutlinedFlag)->color('gray')
                ->modalHeading('Target bulanan Operasional & Keuangan')
                ->modalDescription('Target marketing diatur di Funnel Lokal. Omzet & laba boleh dikosongkan: otomatis bulan lalu +10%.')
                ->fillForm(fn () => AgentTeam::bizTargets())
                ->schema([Grid::make(2)->schema([
                    TextInput::make('omzet')->label('Omzet per bulan')->numeric()->minValue(0)->prefix('Rp')->step(1000000)->placeholder('otomatis'),
                    TextInput::make('laba')->label('Laba bersih per bulan')->numeric()->prefix('Rp')->step(500000)->placeholder('otomatis'),
                    TextInput::make('noshow_max')->label('Booking tidak datang, maksimal')->numeric()->minValue(0)->suffix('%')->required(),
                    TextInput::make('survey_min')->label('Nilai survei minimal')->numeric()->minValue(1)->maxValue(5)->step(0.1)->required(),
                    TextInput::make('late_max')->label('Terlambat per terapis, maksimal')->numeric()->minValue(0)->suffix('kali/bulan')->required(),
                ])])
                ->modalSubmitActionLabel('Simpan')
                ->action(function (array $data) {
                    Setting::putMany(['agent_biz_targets' => json_encode(array_intersect_key($data, AgentTeam::BIZ_DEFAULTS))]);
                    Notification::make()->success()->title('Target disimpan')->send();
                }),
        ];
    }

    protected function getViewData(): array
    {
        $q = AgentMessage::query()->with('user')->latest('id');
        if ($this->filter !== 'all') {
            $this->filter === 'team' ? $q->whereNull('agent') : $q->where('agent', $this->filter);
        }
        $rows = $q->limit($this->limit + 1)->get();

        return [
            'agents' => AgentTeam::AGENTS,
            'messages' => $rows->take($this->limit)->reverse()->values()->map(fn (AgentMessage $m) => [
                'id' => $m->id, 'agent' => $m->agent, 'cfg' => $m->agent ? (AgentTeam::AGENTS[$m->agent] ?? null) : null,
                'author' => AgentTeam::author($m), 'mine' => ! $m->agent && $m->user_id === auth()->id(),
                'kind' => $m->kind, 'kindLabel' => AgentMessage::KINDS[$m->kind] ?? $m->kind,
                'html' => Str::markdown($m->body, ['html_input' => 'escape', 'allow_unsafe_links' => false]),
                'url' => $m->meta['url'] ?? null, 'at' => $m->created_at?->timezone('Asia/Jakarta'),
            ]),
            'hasMore' => $rows->count() > $this->limit,
            'aiOn' => AiAnalyst::enabled(),
            'lastReport' => AgentTeam::lastReportAt(),
        ];
    }
}
