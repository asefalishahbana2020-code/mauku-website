<?php

namespace App\Filament\Pages;

use App\Filament\Actions\CreateSeoPageAction;
use App\Filament\Resources\Kols\KolResource;
use App\Models\Kol;
use App\Models\SeoPage;
use App\Models\Setting;
use App\Models\Visit;
use App\Services\SeoOptimizer;
use App\Services\SeoWriter;
use App\Support\RoleGate;
use App\Support\SeoAnalyzer;
use App\Support\SitePages;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class WebPages extends Page
{
    use RoleGate;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?string $navigationLabel = 'Halaman & SEO';

    protected static string|\UnitEnum|null $navigationGroup = 'SEO & Pengunjung';

    protected static ?string $title = 'Website & SEO';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'halaman-website';

    protected string $view = 'filament.pages.web-pages';

    public string $range = '30';

    public function getSubheading(): ?string
    {
        return 'Satu pintu untuk semua alamat website: halaman, halaman SEO per area, link pendek (/ig, /maps, ...) dan link KOL. Lengkap dengan data kunjungan, chat WhatsApp, dan nilai SEO.';
    }

    protected function getHeaderActions(): array
    {
        return [CreateSeoPageAction::make()->label('Buat halaman area (AI)')];
    }

    public function optimizeAction(): Action
    {
        return Action::make('optimize')->label('Optimasi dengan AI')->icon('heroicon-o-sparkles')->color('primary')->size('sm')
            ->disabled(! SeoWriter::enabled())
            ->tooltip(SeoWriter::enabled() ? null : 'Isi token AI dulu di Pengaturan › WhatsApp & AI › Token AI')
            ->modalHeading('Optimasi SEO dengan AI')
            ->modalDescription('AI memperbaiki poin merah/kuning, lalu website menghitung ulang nilainya. Cek dan ubah bila perlu, lalu klik Terapkan.')
            ->modalWidth('3xl')->modalSubmitActionLabel('Terapkan')
            ->fillForm(function (array $arguments, Action $action) {
                try {
                    $r = SeoOptimizer::propose($arguments['path'] ?? '/');
                } catch (Throwable $e) {
                    Notification::make()->danger()->title('Optimasi gagal')->body($e->getMessage())->persistent()->send();
                    $action->cancel();

                    return [];
                }
                if (! $r['changes']) {
                    Notification::make()->warning()->title('AI belum menemukan perbaikan')->body('Nilai tetap '.$r['before'].'. Coba lagi beberapa saat lagi.')->send();
                    $action->cancel();
                }

                return array_merge($r['changes'], ['_before' => $r['before'], '_after' => $r['after'], '_notes' => $r['notes'], '_changed' => array_keys($r['changes']),
                    '_current' => $r['current']]);
            })
            ->schema(function (array $arguments) {
                $area = ($arguments['path'] ?? '/') !== '/';
                $fields = $area ? SeoOptimizer::AREA_FIELDS : SeoOptimizer::HOME_FIELDS;
                $was = fn (string $k) => fn (Get $get) => ($v = ($get('_current') ?? [])[$k] ?? null) && ! is_array($v) ? 'Sebelumnya: '.Str::limit((string) $v, 160) : null;
                $show = fn (string $k) => fn (Get $get) => in_array($k, (array) $get('_changed'), true);
                $out = [
                    Hidden::make('_before'), Hidden::make('_after'), Hidden::make('_notes'), Hidden::make('_changed'), Hidden::make('_current'),
                    Text::make(fn (Get $get) => 'Nilai SEO: '.(int) $get('_before').' → '.(int) $get('_after').' (perkiraan setelah diterapkan)')->weight('bold')->color(fn (Get $get) => (int) $get('_after') >= 75 ? 'success' : 'warning'),
                    Text::make(fn (Get $get) => (string) $get('_notes'))->visible(fn (Get $get) => filled($get('_notes'))),
                ];
                foreach ($fields as $k => $label) {
                    if ($k === 'sections') {
                        $out[] = Repeater::make('sections')->label($label)->schema([TextInput::make('h2')->label('Subjudul (H2)')->required(), Textarea::make('body')->label('Isi')->rows(5)->required()])
                            ->collapsible()->collapsed()->itemLabel(fn (array $state) => $state['h2'] ?? null)->visible($show($k));
                    } elseif ($k === 'faqs') {
                        $out[] = Repeater::make('faqs')->label($label)->schema([TextInput::make('q')->label('Pertanyaan')->required(), Textarea::make('a')->label('Jawaban')->rows(3)->required()])
                            ->collapsible()->collapsed()->itemLabel(fn (array $state) => $state['q'] ?? null)->visible($show($k));
                    } elseif (in_array($k, ['seo_title', 'title', 'hero_title', 'h1', 'care_title', 'services_title', 'gallery_title', 'booking_title', 'faq_title', 'reviews_title', 'location_title'], true)) {
                        $out[] = TextInput::make($k)->label($label)->visible($show($k))->helperText($was($k));
                    } else {
                        $out[] = Textarea::make($k)->label($label)->rows(3)->visible($show($k))->helperText($was($k));
                    }
                }

                return $out;
            })
            ->action(function (array $data, array $arguments) {
                $path = $arguments['path'] ?? '/';
                $changed = (array) ($data['_changed'] ?? []);
                $vals = SeoOptimizer::clean(collect($data)->only($changed)->all(), $path !== '/');
                if ($path === '/') {
                    Setting::putMany($vals);
                } elseif ($p = SeoPage::query()->where('slug', ltrim($path, '/'))->first()) {
                    $p->update($vals);
                }
                Notification::make()->success()->title('Optimasi diterapkan')->body(count($vals).' teks diperbarui. Nilai SEO dihitung ulang. Jangan lupa klik "Minta Google index".')->send();
            });
    }

    public function toggleAction(): Action
    {
        return Action::make('toggle')->size('sm')->requiresConfirmation()
            ->label(fn (array $arguments) => ($arguments['draft'] ?? false) ? 'Terbitkan' : 'Jadikan draft')
            ->color(fn (array $arguments) => ($arguments['draft'] ?? false) ? 'success' : 'gray')
            ->modalHeading(fn (array $arguments) => ($arguments['draft'] ?? false) ? 'Terbitkan halaman ini?' : 'Jadikan draft?')
            ->modalDescription(fn (array $arguments) => ($arguments['draft'] ?? false)
                ? 'Pastikan isinya sudah dibaca: tidak ada harga, klaim, atau info yang salah. Setelah terbit, klik "Minta Google index".'
                : 'Halaman disembunyikan dari umum dan dikeluarkan dari sitemap Google.')
            ->action(function (array $arguments) {
                $p = SeoPage::find($arguments['id'] ?? 0);
                if ($p) {
                    $p->update(['status' => $p->status === 'published' ? 'draft' : 'published']);
                    Notification::make()->success()->title($p->status === 'published' ? 'Halaman terbit' : 'Halaman jadi draft')->send();
                }
            });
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

        // Link pendek (/ig, /maps, ...) dan link KOL: kunjungan dihitung dari penanda sumber (UTM)
        $stat = fn ($q) => $q->where('created_at', '>=', $from)->selectRaw('COUNT(*) AS visits, SUM(CASE WHEN wa_click = 1 THEN 1 ELSE 0 END) AS wa,
            SUM(CASE WHEN booked_at IS NOT NULL THEN 1 ELSE 0 END) AS bk, SUM(COALESCE(booked_value, 0)) AS bk_val')->first();
        $short = collect(SitePages::SHORT)->map(fn ($v, $k) => (object) ['path' => '/'.$k, 'alias' => array_map(fn ($a) => '/'.$a, $v[3]), 'label' => $v[2],
            'r' => $stat(Visit::query()->where('utm_source', $v[0])->where('utm_medium', $v[1]))])->values();
        $kolStats = Visit::query()->where('created_at', '>=', $from)->where('utm_source', 'kol')
            ->selectRaw("utm_campaign AS slug, COALESCE(utm_medium, '') AS med, COUNT(*) AS visits, SUM(CASE WHEN wa_click = 1 THEN 1 ELSE 0 END) AS wa,
                SUM(CASE WHEN booked_at IS NOT NULL THEN 1 ELSE 0 END) AS bk, SUM(COALESCE(booked_value, 0)) AS bk_val")
            ->groupBy('utm_campaign', DB::raw("COALESCE(utm_medium, '')"))->get()->groupBy('slug');
        $kolLinks = Kol::query()->whereNotIn('status', ['ditolak'])->orderBy('name')->get()->flatMap(function ($k) use ($kolStats) {
            $rows = $kolStats[$k->slug] ?? collect();
            $media = in_array($k->platform, ['media', 'komunitas'], true);
            $links = $media ? ['' => $k->platform] : ['ig' => 'instagram', 'tt' => 'tiktok'];

            return collect($links)->map(function ($med, $via) use ($k, $rows, $media) {
                $r = $media ? (object) ['visits' => $rows->sum('visits'), 'wa' => $rows->sum('wa'), 'bk' => $rows->sum('bk'), 'bk_val' => $rows->sum('bk_val')] : $rows->firstWhere('med', $med);

                return (object) ['path' => '/'.$k->slug.($via ? '/'.$via : ''), 'label' => $k->name.($via ? ' · '.($via === 'ig' ? 'Instagram' : 'TikTok') : ''),
                    'note' => trim(($k->keyword ? 'kode '.$k->keyword : '').' · '.$k->branch, ' ·'), 'r' => $r];
            })->values();
        });

        return ['pages' => $pages, 'ranges' => $ranges, 'total' => $agg->sum('visits'), 'gsc' => $gsc, 'short' => $short, 'kolLinks' => $kolLinks,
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
