<?php

namespace App\Services;

use App\Models\Kol;

class KolBudget
{
    /**
     * Pilih KOL termurah per 1.000 views sampai budget habis (seperti memilih dari daftar ratecard).
     *
     * @param  array<string>  $groups  kreator|media
     */
    public static function pick(int $budget, string $branch, array $groups): array
    {
        $media = fn (Kol $k) => in_array($k->platform, ['media', 'komunitas'], true) || in_array($k->kind, ['media', 'info', 'komunitas'], true);
        $pool = Kol::query()->where('branch', $branch)->whereNotNull('rate')->whereNotIn('status', ['ditolak', 'selesai'])->get()
            ->filter(fn (Kol $k) => $k->passesScreening() !== false)
            ->filter(fn (Kol $k) => ($media($k) && in_array('media', $groups, true)) || (! $media($k) && in_array('kreator', $groups, true)))
            ->sortBy(fn (Kol $k) => [$k->estCpm() ?? PHP_INT_MAX, $k->totalRate()]);

        $items = [];
        $total = $views = 0;
        foreach ($pool as $k) {
            if ($total + $k->totalRate() <= $budget) {
                $items[] = $k;
                $total += $k->totalRate();
                $views += (int) $k->avg_views;
            }
        }

        return ['items' => $items, 'total' => $total, 'views' => $views, 'left' => $budget - $total];
    }

    /** Daftar KOL dalam format seperti spreadsheet riset (bisa dibuka di Excel / Google Sheets). */
    public static function csv(): string
    {
        $h = fopen('php://temp', 'r+');
        fwrite($h, "\xEF\xBB\xBF");
        fputcsv($h, ['No', 'Nama', 'Akun', 'Platform', 'Tipe', 'Tingkat', 'Followers', 'Rate', 'Transport', 'Total Rate', 'Rata2 Views Reels', 'Perk. Rp/1000 views',
            'Cabang', 'Area', 'Cek Rate', 'Izin iklan & upload ulang', 'Kontak', 'Status', 'Ditemukan dari', 'Link khusus', 'Link profil']);
        Kol::query()->orderBy('branch')->orderBy('name')->get()->each(function (Kol $k, $i) use ($h) {
            fputcsv($h, [$i + 1, $k->name, $k->handle, Kol::PLATFORMS[$k->platform] ?? $k->platform, Kol::KINDS[$k->kind] ?? $k->kind, $k->tier(), $k->followers,
                $k->rate, $k->transport, $k->totalRate(), $k->avg_views, $k->estCpm(), $k->branch, $k->area,
                $k->rate_checked_at ? 'Done '.$k->rate_checked_at->format('d/m/Y') : '', $k->content_rights ? 'Ya' : 'Belum', $k->contact,
                Kol::STATUSES[$k->status] ?? $k->status, $k->found_via, $k->hasLink() ? $k->link() : '', $k->url]);
        });
        rewind($h);

        return stream_get_contents($h);
    }
}
