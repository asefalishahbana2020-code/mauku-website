<?php

namespace App\Filament\Pages;

use App\Support\Access;
use App\Support\RoleGate;
use App\Support\Tutorial as Guide;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;

/** Tutorial per peran + tutorial setup dengan info grafis & link. Tiap orang hanya melihat halaman perannya. */
class Tutorial extends Page
{
    use RoleGate;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?string $navigationLabel = 'Tutorial';

    protected static ?string $title = 'Tutorial';

    protected static ?int $navigationSort = 99;

    protected static ?string $slug = 'tutorial';

    protected string $view = 'filament.pages.tutorial';

    #[Url(as: 'h')]
    public string $page = 'mulai';

    protected function getViewData(): array
    {
        $pages = Guide::forRole(Access::role());
        if (! isset($pages[$this->page])) {
            $this->page = array_key_first($pages) ?? 'mulai';
        }
        $setups = collect(Guide::SETUPS)->map(fn ($s, $k) => $s + ['done' => Guide::done($k)]);

        return [
            'pages' => $pages,
            'current' => $pages[$this->page] ?? null,
            'setups' => $this->page === 'setup' ? $setups->sortBy(fn ($s) => ['wajib' => 0, 'sebaiknya' => 1, 'opsional' => 2][$s['need']])->all() : [],
            'setupDone' => $setups->where('done', true)->count(),
            'setupMust' => $setups->where('need', 'wajib')->where('done', false)->count(),
        ];
    }
}
