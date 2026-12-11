<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use App\Models\GalleryImage;
use App\Models\Perk;
use App\Models\Review;
use App\Models\Service;
use App\Models\Setting;
use App\Models\Stat;
use App\Support\Site;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $s = Setting::all_();

        return view('site.home', [
            's' => $s,
            'site' => new Site($s),
            'services' => Service::visible()->get(),
            'perks' => Perk::visible()->get(),
            'gallery' => GalleryImage::visible()->get(),
            'reviews' => Review::visible()->get(),
            'faqs' => Faq::visible()->get(),
            'stats' => Stat::visible()->get(),
        ]);
    }
}
