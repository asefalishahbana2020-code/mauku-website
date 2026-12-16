<?php

namespace App\Support;

use App\Models\Setting;
use App\Models\Visit;

/** Target pasar 3 lapis: Target Audience (luas) → ICP (paling menguntungkan) → Buyer Persona (1 orang representatif). */
class MarketTarget
{
    public static function defaults(): array
    {
        return [
            'audience_age' => '22–45 tahun',
            'audience_gender' => 'Wanita',
            'audience_location' => 'Bekasi, radius ±8 km dari store (Medan Satria) dan area free transport home care',
            'audience_interests' => ['perawatan diri', 'spa & pijat', 'kecantikan', 'kehamilan', 'parenting'],
            'icp' => [
                'Wanita 25–40 tahun, tinggal ≤5 km dari store atau di area free transport',
                'Ibu dengan anak kecil / baru melahirkan yang sulit keluar rumah (cocok home care)',
                'Wanita karyawan yang rutin pijat minimal 1x sebulan',
                'Mengutamakan privasi, kebersihan dan kenyamanan, bukan mencari yang termurah',
            ],
            'personas' => [
                ['name' => 'Bunda Rina', 'age' => '31', 'profile' => 'Ibu 2 anak balita di Harapan Indah, ibu rumah tangga.',
                    'needs' => 'Badan pegal dan lelah, ingin me time tapi tidak bisa meninggalkan anak.',
                    'worries' => 'Keamanan & kebersihan terapis yang datang ke rumah; apakah anak bisa ikut dipijat.',
                    'where' => 'Grup WA perumahan, Instagram ibu-ibu, posyandu, arisan.',
                    'message' => 'Me time tanpa keluar rumah, si kecil juga bisa ikut dipijat.',
                    'services' => 'Home care: Body Massage, Kids Massage'],
                ['name' => 'Kak Dinda', 'age' => '27', 'profile' => 'Karyawan kantor di Bekasi Barat, belum menikah.',
                    'needs' => 'Pegal leher & punggung setelah kerja, butuh tempat tenang di akhir pekan.',
                    'worries' => 'Tempat yang privat, bersih dan nyaman untuk wanita.',
                    'where' => 'Instagram, TikTok, cari "spa dekat sini" di Google Maps.',
                    'message' => 'Lepas pegal sepulang kerja di ruang yang tenang dan privat.',
                    'services' => 'Store: Body Massage, Hot Stone Massage, Salon'],
                ['name' => 'Mbak Sari', 'age' => '29', 'profile' => 'Sedang hamil 7 bulan, tinggal di Bekasi Timur.',
                    'needs' => 'Punggung dan kaki pegal, sulit tidur.',
                    'worries' => 'Apakah pijat aman untuk kehamilan.',
                    'where' => 'Bidan / klinik ibu & anak, grup ibu hamil, akun parenting.',
                    'message' => 'Pijat lembut khusus ibu hamil, bisa di rumah.',
                    'services' => 'Pijat Ibu Hamil (store & home care)'],
            ],
        ];
    }

    public static function get(): array
    {
        $v = Setting::get('market_target');

        return is_array($v) && $v ? array_replace(self::defaults(), $v) : self::defaults();
    }

    /** Ringkasan untuk prompt AI. */
    public static function prompt(): string
    {
        $m = self::get();
        $p = collect($m['personas'] ?? [])->filter(fn ($x) => filled($x['name'] ?? null))
            ->map(fn ($x) => '- '.$x['name'].' ('.($x['age'] ?? '?').'): '.($x['profile'] ?? '').' Kebutuhan: '.($x['needs'] ?? '').' Kekhawatiran: '.($x['worries'] ?? '').' Pesan yang cocok: '.($x['message'] ?? ''))
            ->implode("\n");

        return 'Target audience: '.($m['audience_gender'] ?? 'Wanita').', '.($m['audience_age'] ?? '').', '.($m['audience_location'] ?? '')
            .'. Minat: '.implode(', ', (array) ($m['audience_interests'] ?? [])).".\n"
            .'ICP (pelanggan paling menguntungkan): '.implode('; ', (array) ($m['icp'] ?? [])).".\n"
            .($p ? "Buyer persona:\n".$p : '');
    }

    public static function personaNames(): array
    {
        return collect(self::get()['personas'] ?? [])->pluck('name')->filter()->values()->all();
    }

    public static function persona(?string $name): ?array
    {
        return collect(self::get()['personas'] ?? [])->firstWhere('name', $name);
    }

    /** Data nyata 180 hari dari Leads untuk menguji ICP. */
    public static function evidence(): array
    {
        $since = now()->subDays(180);
        $booked = Visit::query()->whereNotNull('booked_at')->where('booked_at', '>=', $since);
        $wa = Visit::query()->where('wa_click', true)->where('created_at', '>=', $since);
        $top = fn ($q, $col) => (clone $q)->whereNotNull($col)->where($col, '!=', '')
            ->selectRaw("$col AS k, COUNT(*) AS n")->groupBy($col)->orderByDesc('n')->limit(4)->pluck('n', 'k')->all();

        return [
            'bookings' => (clone $booked)->count(),
            'chats' => (clone $wa)->count(),
            'avg' => (int) round((float) (clone $booked)->where('booked_value', '>', 0)->avg('booked_value')),
            'channels' => collect($top($booked, 'channel'))->mapWithKeys(fn ($n, $k) => [Visit::CHANNELS[$k] ?? $k => $n])->all(),
            'cities' => $top($booked, 'city'),
            'chatChannels' => collect($top($wa, 'channel'))->mapWithKeys(fn ($n, $k) => [Visit::CHANNELS[$k] ?? $k => $n])->all(),
        ];
    }
}
