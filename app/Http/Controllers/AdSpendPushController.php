<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\AdSpendSync;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdSpendPushController extends Controller
{
    /** Link rahasia yang dipanggil Google Ads Script setiap hari (biaya iklan per kampanye). */
    public function __invoke(Request $request, string $token): JsonResponse
    {
        $real = (string) Setting::get('ads_push_token');
        abort_unless(strlen($real) >= 32 && hash_equals($real, $token), 404);

        return response()->json(['ok' => true, 'rows' => AdSpendSync::ingestGoogle((array) $request->json()->all())]);
    }
}
