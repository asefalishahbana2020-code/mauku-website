<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Kols\KolResource;
use App\Models\Visit;
use App\Models\Setting;
use App\Support\SeoAnalyzer;
use App\Support\SitePages;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Throwable;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;

class WebPages extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?string $navigationLabel = 'Halaman website';

    protected static ?string $title = 'Halaman website';

    protected static ?int $navigationSort = 0;

    protected static ?string $slug = 'halaman-website';

    protected string $view = 'filament.pages.web-pages';

    public string $range = '30';

    public function getSubheading(): ?string
    {
        return 'Data setiap halaman (URL): berapa yang berkunjung, dari mana (Google, iklan, media sosial), dan berapa yang chat WhatsApp. Dasar untuk proyek SEO kata kunci lokal.';
    }

    protected function getViewData(): array
    {
        $ranges = AdAnalytics::RANGES;
        $days = (int) (array_key_exists($this->range, $ranges) ? $this->range : 30);
        $from = now()->subDays($days - 1)->startOfDay();
        $base = fn () => Visit::query()->where('created_at', '>=', $from);

        $agg = $base()->selectRaw("COALESCE(landing, '/') AS k, ".AdAnalytics::AGG.",
            SUM(CASE WHEN channel = 'google' THEN 1 ELSE 0 END) AS seo,
            SUM(CASE WHEN channel = 'maps' THEN 1 ELSE 0 END) AS maps,
            SUM(CASE WHEN channel = 'google' AND wa_click = 1 THEN 1 ELSE 0 END) AS seo_wa")
            ->groupBy(DB::raw("COALESCE(landing, '/')"))->get()->keyBy('k');

        $chan = $base()->selectRaw("COALESCE(landing, '/') AS k, channel, COUNT(*) AS n, SUM(CASE WHEN wa_click = 1 THEN 1 ELSE 0 END) AS wa")
            ->groupBy(DB::raw("COALESCE(landing, '/')"), 'channel')->orderByDesc('n')->get()->groupBy('k');

        $monthExpr = DB::getDriverName() === 'sqlite' ? "strftime('%Y-%m', created_at)" : "DATE_FORMAT(created_at, '%Y-%m')";
        $mon = Visit::query()->where('created_at', '>=', now()->startOfMonth()->subMonths(11))
            ->selectRaw("COALESCE(landing, '/') AS k, ".$monthExpr." AS m, COUNT(*) AS n, SUM(CASE WHEN channel = 'google' THEN 1 ELSE 0 END) AS seo")
            ->groupBy(DB::raw("COALESCE(landing, '/')"), DB::raw($monthExpr))->get()->groupBy('k');

        $registry = SitePages::all();
        $cities = KolResource::branches();
        $paths = collect(array_keys($registry))->merge($agg->keys())->unique()->values();

        $pages = $paths->map(function ($path) use ($registry, $agg, $chan, $mon, $cities) {
            $meta = $registry[$path] ?? ['name' => $path, 'title' => '', 'desc' => '', 'index' => true, 'unknown' => true];
            $m = ($mon[$path] ?? collect())->keyBy('m');
            $months = collect(range(11, 0))->map(function ($i) use ($m) {
                $d = now()->startOfMonth()->subMonths($i);
                $r = $m[$d->format('Y-m')] ?? null;

                return ['label' => $d->translatedFormat('M'), 'full' => $d->translatedFormat('F Y'), 'n' => (int) ($r->n ?? 0), 'seo' => (int) ($r->seo ?? 0)];
            });

            return (object) [
                'path' => $path, 'meta' => $meta, 'r' => $agg[$path] ?? null,
                'channels' => ($chan[$path] ?? collect())->take(6)->map(fn ($c) => (object) ['label' => Visit::CHANNELS[$c->channel] ?? $c->channel, 'n' => (int) $c->n, 'wa' => (int) $c->wa]),
                'months' => $months,
                'seo' => self::seo($path, $meta, $cities),
            ];
        })->sortByDesc(fn ($p) => (int) ($p->r->visits ?? 0))->values();

        $gsc = Setting::get('gsc_verification');

        return ['pages' => $pages, 'ranges' => $ranges, 'total' => $agg->sum('visits'), 'gsc' => $gsc,
            'sitemap' => url('/sitemap.xml'), 'property' => rtrim(url('/'), '/').'/'];
    }

    private static function seo(string $path, array $meta, array $cities): ?array
    {
        if (isset($meta['unknown']) || ! $meta['index'] || empty($meta['render'])) {
            return null;
        }
        try {
            return SeoAnalyzer::analyze(($meta['render'])(), $meta['keyword'] ?? null, $meta['title'], $meta['desc'], $path, $cities);
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }

    public function seoAction(): Action
    {
        return Action::make('seo')->label('Atur SEO')->icon('heroicon-o-pencil-square')->color('gray')->size('sm')
            ->modalHeading(fn (array $arguments) => 'Atur SEO – '.(SitePages::all()[$arguments['path'] ?? '/']['name'] ?? ''))
            ->modalDescription('Seperti Yoast SEO: tentukan kata kunci utama, lalu tulis judul & deskripsi yang mengandung kata kunci dan nama kota.')
            ->modalWidth('2xl')->modalSubmitActionLabel('Simpan')
            ->fillForm(function (array $arguments) {
                $p = SitePages::all()[$arguments['path'] ?? '/'] ?? [];

                return ['keyword' => $p['keyword'] ?? null, 'title' => $p['title'] ?? '', 'desc' => $p['desc'] ?? ''];
            })
            ->schema(fn (array $arguments) => array_filter([
                TextInput::make('keyword')->label('Kata kunci utama')->maxLength(60)->placeholder('mis. spa bekasi')
                    ->helperText('Satu kata/frasa yang paling ingin dimenangkan di Google untuk halaman ini.'),
                ! empty(SitePages::all()[$arguments['path'] ?? '/']['editable']) ? TextInput::make('title')->label('Judul di Google')->maxLength(70)->live(debounce: 400)
                    ->helperText(fn ($state) => mb_strlen((string) $state).' / 60 huruf') : null,
                ! empty(SitePages::all()[$arguments['path'] ?? '/']['editable']) ? Textarea::make('desc')->label('Deskripsi di Google')->rows(3)->maxLength(170)->live(debounce: 400)
                    ->helperText(fn ($state) => mb_strlen((string) $state).' / 160 huruf') : null,
            ]))
            ->action(function (array $data, array $arguments) {
                $path = $arguments['path'] ?? '/';
                $pages = (array) Setting::get('seo_pages', []);
                $pages[$path] = ['keyword' => filled($data['keyword'] ?? null) ? trim($data['keyword']) : null];
                $put = ['seo_pages' => $pages];
                if ($path === '/' && array_key_exists('title', $data)) {
                    $put['seo_title'] = trim((string) $data['title']);
                    $put['seo_description'] = trim((string) $data['desc']);
                }
                Setting::putMany($put);
                Notification::make()->success()->title('SEO disimpan')->body('Nilai SEO dihitung ulang.')->send();
            });
    }
}
