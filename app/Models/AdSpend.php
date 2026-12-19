<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Biaya iklan harian per kampanye. */
class AdSpend extends Model
{
    protected $fillable = ['date', 'platform', 'campaign_id', 'campaign', 'spend', 'impressions', 'clicks', 'chats', 'conversions'];

    protected $casts = ['date' => 'date', 'spend' => 'float', 'conversions' => 'float'];

    public const PLATFORMS = ['meta' => 'Meta Ads (FB/IG)', 'google' => 'Google Ads'];

    /** Kanal kunjungan website yang sesuai (lihat Visit::channelFor). */
    public const CHANNELS = ['meta' => 'meta-ads', 'google' => 'google-ads'];
}
