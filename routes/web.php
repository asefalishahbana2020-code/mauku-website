<?php

use App\Filament\Resources\GbpPosts\GbpPostResource;
use App\Http\Controllers\AdSpendPushController;
use App\Http\Controllers\GoogleAdsFeedController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\SendwiaWebhookController;
use App\Http\Controllers\VisitController;
use App\Http\Controllers\WaClickController;
use App\Models\Faq;
use App\Models\GalleryImage;
use App\Models\Kol;
use App\Models\Review;
use App\Models\SeoPage;
use App\Models\Service;
use App\Models\Setting;
use App\Services\Erp\Referral;
use App\Services\GbpApi;
use App\Support\Access;
use App\Support\Erp;
use App\Support\ReviewLink;
use App\Support\Site;
use App\Support\SitePages;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

Route::get('/', HomeController::class)->name('home');

// Mesin 24 jam: diketuk otomatis tiap 30 menit (GitHub Actions "Mesin 24 jam", cadangan: cron cPanel).
// Pekerjaan otomatis berjalan di AiWeeklyReport::terminate setelah respons ini; tiap pekerjaan punya kunci & jadwal sendiri.
Route::get('/tick', function (Request $request) {
    $src = str_contains((string) $request->userAgent(), 'MaukuMesin/GitHub') ? 'github' : 'luar';
    rescue(fn () => Setting::putMany(['engine_tick_'.$src => (string) time()]), null, false);

    return response('ok', 200, ['Content-Type' => 'text/plain', 'Cache-Control' => 'no-store', 'X-Robots-Tag' => 'noindex']);
})->middleware('throttle:30,1')->name('tick');

// Ajak Teman: info program + cek saldo pakai nomor WA (Owner setuju). Hanya data ringkas: nama disingkat, saldo, kode, jumlah teman.
Route::get('/referal', fn () => response()->view('site.referral', ['site' => new Site(Setting::all_()), 'result' => null])
    ->header('Cache-Control', 'no-store'))->name('referral');
Route::redirect('/ajak-teman', '/referal', 301);
Route::post('/referal', function (Request $request) {
    $phone = Erp::phone((string) $request->input('hp'));
    $result = ['hp' => (string) $request->input('hp')];
    if (! $phone || ! preg_match('/^08\d{8,12}$/', $phone)) {
        $result['error'] = 'Nomor WhatsApp belum benar. Contoh: 0812xxxxxxx';
    } else {
        $result += Referral::publicInfo($phone) ?? ['none' => true];
    }

    return response()->view('site.referral', ['site' => new Site(Setting::all_()), 'result' => $result])->header('Cache-Control', 'no-store');
})->middleware('throttle:6,1')->name('referral.check');

Route::post('/t/wa', [WaClickController::class, 'store'])
    ->middleware('throttle:30,1')
    ->withoutMiddleware([PreventRequestForgery::class])
    ->name('track.wa');

Route::post('/t/v', [VisitController::class, 'store'])
    ->middleware('throttle:120,1')
    ->withoutMiddleware([PreventRequestForgery::class])
    ->name('track.visit');

// Webhook Sendwia (CS WhatsApp AI); keaslian dicek lewat tanda tangan HMAC
Route::post('/hook/sendwia', SendwiaWebhookController::class)
    ->middleware('throttle:300,1')
    ->withoutMiddleware([PreventRequestForgery::class])
    ->name('hook.sendwia');

// Konversi offline Google Ads (link rahasia, diambil Google Ads tiap hari)
Route::get('/gads/{token}/konversi.csv', GoogleAdsFeedController::class)
    ->middleware('throttle:30,1')
    ->where('token', '[A-Za-z0-9]{32,64}')
    ->name('gads.feed');

// Biaya iklan Google Ads (dikirim Google Ads Script tiap hari ke link rahasia)
Route::post('/iklan/{token}/google', AdSpendPushController::class)
    ->middleware('throttle:30,1')
    ->withoutMiddleware([PreventRequestForgery::class])
    ->where('token', '[A-Za-z0-9]{32,64}')
    ->name('ads.google');

Route::get('/sitemap.xml', function () {
    $last = collect([Setting::max('updated_at'), Service::max('updated_at'), Faq::max('updated_at'),
        Review::max('updated_at'), GalleryImage::max('updated_at')])->filter()->max();
    $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    $paths = SitePages::indexed();
    if (Schema::hasTable('seo_pages') && SeoPage::query()->published()->exists()) {
        $paths[] = '/artikel';
    }
    foreach ($paths as $path) {
        $xml .= '<url><loc>'.e(url($path)).'</loc>'.($last ? '<lastmod>'.Carbon::parse($last)->toAtomString().'</lastmod>' : '').'</url>';
    }

    return response($xml.'</urlset>', 200, ['Content-Type' => 'application/xml; charset=utf-8', 'Cache-Control' => 'public, max-age=3600']);
})->name('sitemap');
Route::get('/kebijakan-privasi', fn () => view('site.privacy', ['site' => new Site(Setting::all_())]))->name('privacy');

// Link bio media sosial: pengunjung tercatat sesuai sumbernya (IG/TikTok sering menyembunyikan asal kunjungan)
foreach (collect(SitePages::SHORT)->flatMap(fn ($v, $k) => array_fill_keys(array_merge([$k], $v[3]), [$v[0], $v[1]]))->all() as $path => [$src, $med]) {
    Route::get('/'.$path, fn () => redirect('/?'.http_build_query(array_merge(
        ['utm_source' => $src, 'utm_medium' => $med, 'utm_campaign' => $med === 'maps' ? 'profil-google' : 'link-bio'],
        array_filter(request()->only(['utm_content'])),
    )), 302)->header('Cache-Control', 'no-store'))->name('go.'.$path);
}

// Link ulasan Google: maukusalonspa.id/ulasan (?s=kasir|homecare|wa). Hanya dihitung per sumber, tanpa data pribadi.
Route::get('/ulasan', function () {
    $src = (string) request('s', 'web');
    $src = array_key_exists($src, ReviewLink::SOURCES) ? $src : 'web';
    $bot = preg_match('/bot|crawl|spider|preview|facebookexternalhit|whatsapp|headless/i', (string) request()->userAgent());
    if (! $bot) {
        try {
            DB::table('review_clicks')->insert(['source' => $src, 'created_at' => now()]);
        } catch (Throwable) {
        }
    }
    $site = Setting::all_();
    $to = ReviewLink::target() ?: ($site['google_reviews_url'] ?? null) ?: ($site['maps_url'] ?? null) ?: url('/');

    return redirect()->away($to, 302)->header('Cache-Control', 'no-store')->header('X-Robots-Tag', 'noindex');
})->middleware('throttle:60,1')->name('go.review');

// Izin Google Business Profile (OAuth) untuk kirim postingan Google Maps otomatis (khusus Owner/Admin)
Route::get('/admin-google/gbp/kembali', function (Request $request) {
    if (! auth()->check()) {
        return redirect('/admin/login');
    }
    abort_unless(Access::full(), 403);
    $back = GbpPostResource::getUrl('index');
    $state = (string) $request->query('state');
    if ($state === '' || ! hash_equals((string) session()->pull('gbp_oauth_state'), $state)) {
        return redirect($back)->with('gbp_flash', 'Sambungan dibatalkan (sesi kedaluwarsa). Coba klik "Sambungkan akun Google" lagi.');
    }
    if ($request->query('error') || ! $request->query('code')) {
        return redirect($back)->with('gbp_flash', 'Izin Google tidak diberikan.');
    }
    try {
        $title = GbpApi::finish((string) $request->query('code'));

        return redirect($back)->with('gbp_flash', 'ok:Tersambung ke profil Google: '.$title.'. Postingan sekarang bisa tayang otomatis.');
    } catch (Throwable $e) {
        Setting::putMany(['gbp_error' => Str::limit($e->getMessage(), 250)]);

        return redirect($back)->with('gbp_flash', $e->getMessage());
    }
})->middleware('throttle:20,1')->name('gbp.oauth');

// Kartu QR ulasan siap cetak (khusus admin)
Route::get('/admin-cetak/ulasan/{source}', function (string $source) {
    if (! auth()->check()) {
        return redirect('/admin/login');
    }
    abort_unless(array_key_exists($source, ReviewLink::SOURCES), 404);
    $svg = ReviewLink::qrSvg($source);
    if (request()->boolean('unduh')) {
        return response($svg, 200, ['Content-Type' => 'image/svg+xml', 'Content-Disposition' => 'attachment; filename="qr-ulasan-'.$source.'.svg"']);
    }
    $s = Setting::all_();

    return view('review-card', ['svg' => $svg, 'brand' => $s['brand_name'] ?? 'Mauku', 'tagline' => $s['tagline'] ?? '',
        'short' => preg_replace('#^https?://#', '', ReviewLink::url())]);
})->name('review.print');

// Link khusus KOL / media lokal: maukusalonspa.id/rina (TikTok: /rina/tt). /k/rina tetap berfungsi.
$kolRedirect = function (string $slug, ?string $via = null) {
    // Link hanya aktif setelah Deal
    $kol = Kol::query()->where('slug', strtolower($slug))->whereIn('status', Kol::LINK_STATUSES)->first();
    $medium = ['ig' => 'instagram', 'tt' => 'tiktok', 'fb' => 'facebook', 'yt' => 'youtube'][strtolower((string) $via)] ?? $kol?->platform;
    $q = $kol ? ['utm_source' => 'kol', 'utm_medium' => $medium, 'utm_campaign' => $kol->slug, 'utm_content' => Str::slug($kol->branch)] : [];

    return redirect('/'.($q ? '?'.http_build_query($q) : ''), 302)->header('Cache-Control', 'no-store');
};
Route::get('/k/{slug}/{via?}', $kolRedirect)->where(['slug' => '[A-Za-z0-9-]{1,40}', 'via' => 'ig|tt|fb|yt'])->middleware('throttle:120,1')->name('go.kol');

// Menu Artikel: daftar artikel + 1 artikel (dibuat agen AI di admin)
Route::get('/artikel', function () {
    $s = Setting::all_();
    $items = Schema::hasTable('seo_pages') ? SeoPage::query()->published()->orderByDesc('published_at')->get() : collect();

    return response()->view('site.articles', ['items' => $items, 's' => $s, 'site' => new Site($s)])->header('Cache-Control', 'public, max-age=300');
})->name('articles');
Route::get('/artikel/{slug}', function (string $slug) {
    $page = SeoPage::query()->where('slug', $slug)->first();
    abort_unless($page && ($page->status === 'published' || auth()->check()), 404);
    $s = Setting::all_();

    return response()->view('site.area', [
        'page' => $page, 's' => $s, 'site' => new Site($s),
        'services' => Service::visible()->get(),
        'others' => SeoPage::query()->published()->whereKeyNot($page->id)->orderByDesc('published_at')->limit(8)->get(),
    ])->header('Cache-Control', $page->status === 'published' ? 'public, max-age=300' : 'no-store');
})->where('slug', '[a-z0-9-]{3,90}')->name('article');

// Hanya dipakai jika alamat itu bukan halaman lain (halaman yang ada selalu didahulukan).
Route::fallback(function () use ($kolRedirect) {
    $parts = explode('/', trim(request()->path(), '/'));
    // Alamat lama artikel (sebelum menu Artikel): pindah permanen ke /artikel/slug
    if (count($parts) === 1 && preg_match('/^[a-z0-9-]{3,80}$/', $parts[0]) && Schema::hasTable('seo_pages')
        && SeoPage::query()->where('slug', $parts[0])->exists()) {
        $qs = request()->getQueryString();

        return redirect('/artikel/'.$parts[0].($qs ? '?'.$qs : ''), 301);
    }
    if (count($parts) <= 2 && preg_match('/^[a-z0-9-]{2,40}$/i', $parts[0] ?? '')
        && (! isset($parts[1]) || in_array(strtolower($parts[1]), ['ig', 'tt', 'fb', 'yt'], true))
        && Kol::query()->where('slug', strtolower($parts[0]))->whereIn('status', Kol::LINK_STATUSES)->exists()) {
        return $kolRedirect($parts[0], $parts[1] ?? null);
    }
    abort(404);
});

// Menu KOL dipindah ke satu menu "KOL & Media" (tab): alamat lama tetap jalan
foreach (['kol' => 'kol', 'media-lokal' => 'media-lokal', 'kol-posting' => 'kol-posting', 'laporan-kol' => 'laporan-kol'] as $old => $new) {
    Route::redirect('/admin/'.$old, '/admin/kol-media/'.$new, 301);
}

// Menu Google Maps dipindah ke Social Proof & Branding (tab): alamat lama tetap jalan
foreach (['postingan-google-maps', 'posisi-google-maps', 'ulasan-google'] as $old) {
    Route::redirect('/admin/'.$old, '/admin/google-maps/'.$old, 301);
}
