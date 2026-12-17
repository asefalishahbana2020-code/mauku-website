<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Models\WaConversation;
use App\Services\CsWa\CsAi;
use App\Support\RoleGate;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;

/** Inbox WhatsApp: chat yang perlu CS manusia (booking, komplain, STAF) + balas langsung dari website lewat Sendwia. */
class WaInbox extends Page
{
    use RoleGate;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxStack;

    protected static ?string $navigationLabel = 'Chat WhatsApp';

    protected static ?string $title = 'Chat WhatsApp';

    protected static string|\UnitEnum|null $navigationGroup = 'Leads';

    protected static ?int $navigationSort = 0;

    protected static ?string $slug = 'inbox-whatsapp';

    protected string $view = 'filament.pages.wa-inbox';

    #[Url]
    public ?int $c = null;

    #[Url]
    public string $tab = 'perlu';

    public string $reply = '';

    public static function getNavigationBadge(): ?string
    {
        $n = WaConversation::query()->where('needs_human', true)->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public function getSubheading(): ?string
    {
        return 'Merah = perlu dibalas CS (booking, komplain, atau pelanggan minta CS). Chat lain dijawab CS AI. Balasan dari HP / WA Business ikut tercatat.';
    }

    public function conversations()
    {
        return WaConversation::query()
            ->when($this->tab === 'perlu', fn ($q) => $q->where('needs_human', true))
            ->withCount(['messages as unread' => fn ($q) => $q->where('direction', 'in')])
            ->orderByDesc('needs_human')->orderByDesc('last_msg_at')->limit(80)->get();
    }

    public function current(): ?WaConversation
    {
        return $this->c ? WaConversation::find($this->c) : null;
    }

    public function messages()
    {
        return $this->current()?->messages()->with('user:id,name')->latest('id')->limit(100)->get()->reverse() ?? collect();
    }

    public function open(int $id): void
    {
        $this->c = $id;
        $this->reply = '';
    }

    public function send(): void
    {
        $c = $this->current();
        $text = trim($this->reply);
        if (! $c || $text === '') {
            return;
        }
        // Meta: teks bebas hanya dalam 24 jam sejak pesan terakhir pelanggan
        if (! $c->last_in_at || $c->last_in_at->lt(now()->subDay())) {
            Notification::make()->warning()->title('Lewat 24 jam')->body('WhatsApp resmi hanya boleh membalas dalam 24 jam sejak pesan terakhir pelanggan. Hubungi lewat HP / tunggu pelanggan chat lagi.')->persistent()->send();

            return;
        }
        $ok = CsAi::send($c, mb_substr($text, 0, 4000), 'staf', auth()->id());
        $c->update(['ai_paused' => true, 'needs_human' => false]);
        $this->reply = '';
        $ok ? Notification::make()->success()->title('Terkirim')->send()
            : Notification::make()->danger()->title('Gagal terkirim')->body('Cek Pengaturan › WhatsApp otomatis / saldo Sendwia.')->send();
    }

    public function done(): void
    {
        $this->current()?->update(['needs_human' => false]);
        Notification::make()->success()->title('Ditandai selesai')->send();
    }

    public function toggleAi(): void
    {
        $c = $this->current();
        if (! $c) {
            return;
        }
        $back = $c->ai_paused;
        $c->update($back ? ['ai_paused' => false, 'needs_human' => false] : ['ai_paused' => true]);
        Notification::make()->success()->title($back ? 'Chat dikembalikan ke CS AI' : 'CS AI berhenti di chat ini')->send();
    }

    public function aiGlobal(): bool
    {
        return (bool) Setting::get('cs_ai_on');
    }
}
