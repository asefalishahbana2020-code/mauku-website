<?php

namespace App\Support;

use App\Filament\Pages\SiteSettings;
use App\Models\SeoPage;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;

/** Helper tampilan: URL WhatsApp, gambar, warna, dsb. */
class Site
{
    public function __construct(public array $s) {}

    public function get(string $key, mixed $default = null): mixed
    {
        $v = $this->s[$key] ?? null;

        return ($v === null || $v === '') ? $default : $v;
    }

    /** Ada artikel terbit? (untuk menu Artikel di header/footer) */
    public function hasArticles(): bool
    {
        static $has = null;

        return $has ??= Schema::hasTable('seo_pages') && SeoPage::query()->published()->exists();
    }

    public function img(?string $path): ?string
    {
        if (! $path) {
            return null;
        }
        if (str_starts_with($path, 'http')) {
            return $path;
        }

        return Storage::disk('public')->url($path);
    }

    /** ID video YouTube dari link apa pun (youtu.be, watch?v=, shorts/, embed/). */
    public function youtubeId(?string $url = null): ?string
    {
        $u = (string) ($url ?? $this->get('hero_video_url'));

        return preg_match('~(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|shorts/|embed/|live/))([A-Za-z0-9_-]{11})~', $u, $m) ? $m[1] : null;
    }

    /** Detik mulai/berhenti video latar: [mulai, berhenti|null]. */
    public function videoRange(): array
    {
        $a = max(0, (int) $this->get('hero_video_start', 0));
        $b = (int) $this->get('hero_video_end', 0);

        return [$a, $b > $a ? $b : null];
    }

    /** Video latar bagian Booking: link sendiri, atau (kosong) sama dengan video header. */
    public function bookingVideo(): ?array
    {
        if (! $this->get('booking_video_on')) {
            return null;
        }
        if ($own = $this->youtubeId((string) $this->get('booking_video_url'))) {
            return ['id' => $own, 'start' => 0, 'end' => null, 'shape' => $this->get('booking_video_shape', 'h')];
        }
        if ($id = $this->youtubeId()) {
            [$a, $b] = $this->videoRange();

            return ['id' => $id, 'start' => $a, 'end' => $b, 'shape' => $this->get('hero_video_shape', 'h')];
        }

        return null;
    }

    /** Link langsung file .mp4/.webm di layanan lain (bukan di hosting ini). */
    public function videoFileUrl(): ?string
    {
        $u = trim((string) $this->get('hero_video_url'));

        return preg_match('~^https://\S+\.(mp4|webm)(\?\S*)?$~i', $u) ? $u : null;
    }

    public function waNumber(): string
    {
        return preg_replace('/\D/', '', (string) $this->get('wa_number', '')) ?: '628xxxxxxxxxx';
    }

    public function waMessage(): string
    {
        return str_replace('{brand}', $this->get('brand_name', ''), (string) $this->get('wa_message', ''));
    }

    public function waUrl(?string $text = null): string
    {
        return 'https://wa.me/'.$this->waNumber().'?text='.rawurlencode($text ?: $this->waMessage());
    }

    public function telUrl(): string
    {
        return 'tel:'.preg_replace('/[^0-9+]/', '', (string) $this->get('phone', ''));
    }

    public function mapsUrl(): string
    {
        return $this->get('maps_url') ?: 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($this->get('brand_name').' '.$this->get('address'));
    }

    public function mapsEmbedUrl(): string
    {
        // Nama lengkap (mis. "Mauku Salon & Spa") supaya Google menemukan tempatnya dan langsung menulis namanya di pin
        $q = trim($this->get('brand_name').' '.$this->get('tagline')).', '.$this->get('address');

        return $this->get('maps_embed_url') ?: 'https://maps.google.com/maps?q='.rawurlencode($q).'&z=17&output=embed';
    }

    public function handle(string $key): string
    {
        $h = ltrim(trim((string) $this->get($key, '')), '@');

        // Contoh bawaan (mis. "akun_tiktok") dianggap belum diisi
        return preg_match('/^akun_/i', $h) ? '' : $h;
    }

    /** Judul hero: *kata* jadi huruf miring. */
    public function heroTitle(): HtmlString
    {
        $t = e((string) $this->get('hero_title', ''));

        return new HtmlString(preg_replace('/\*(.+?)\*/', '<em>$1</em>', $t));
    }

    public function waSubtext(): string
    {
        return str_replace('{slot}', (string) $this->get('slots_today', ''), (string) $this->get('wa_button_subtext', ''));
    }

    /** Teks gelap atau putih di atas warna tombol WA, sesuai kontras. */
    public function waFg(): string
    {
        return self::luminance($this->get('color_wa', '#25D366')) > 0.18 ? '#0B2E1A' : '#FFFFFF';
    }

    public static function luminance(string $hex): float
    {
        $x = ltrim($hex, '#');
        if (strlen($x) === 3) {
            $x = $x[0].$x[0].$x[1].$x[1].$x[2].$x[2];
        }
        if (strlen($x) < 6) {
            return 0;
        }
        $c = array_map(function ($i) use ($x) {
            $v = hexdec(substr($x, $i, 2)) / 255;

            return $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        }, [0, 2, 4]);

        return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
    }

    /** @return array<string> urutan bagian yang tampil */
    public function sections(): array
    {
        return collect(SiteSettings::normalizeSections($this->get('sections', [])))
            ->filter(fn ($x) => $x['visible'])->pluck('key')->all();
    }

    public function fontsUrl(): string
    {
        $axes = [
            'Cormorant Garamond' => 'ital,wght@0,500;0,600;0,700;1,500;1,600',
            'Playfair Display' => 'ital,wght@0,500;0,600;1,500',
            'Fraunces' => 'ital,wght@0,500;0,600;1,500',
            'DM Serif Display' => 'ital@0;1',
        ];
        $fams = array_unique([$this->get('font_heading', 'Cormorant Garamond'), $this->get('font_body', 'Inter')]);
        $q = collect($fams)->map(fn ($f) => 'family='.str_replace(' ', '+', $f).':'.($axes[$f] ?? 'wght@400;500;600;700'))->implode('&');

        return 'https://fonts.googleapis.com/css2?'.$q.'&display=swap';
    }
}
