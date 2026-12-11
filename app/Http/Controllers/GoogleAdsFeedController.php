<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\GoogleAdsOffline;
use Illuminate\Http\Response;

class GoogleAdsFeedController extends Controller
{
    /** Link rahasia yang diambil Google Ads setiap hari (jadwal upload konversi offline). */
    public function __invoke(string $token): Response
    {
        $real = (string) Setting::get('gads_feed_token');
        abort_unless(strlen($real) >= 32 && hash_equals($real, $token), 404);

        return response(GoogleAdsOffline::csv(), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store',
            'X-Robots-Tag' => 'noindex',
        ]);
    }
}
