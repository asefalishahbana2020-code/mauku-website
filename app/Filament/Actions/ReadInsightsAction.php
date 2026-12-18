<?php

namespace App\Filament\Actions;

use App\Models\Kol;
use App\Models\KolPost;
use App\Services\KolScout;
use App\Services\KolVision;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Throwable;

/** Tombol "Baca screenshot": AI membaca screenshot Insights lalu mengisi metrik. */
class ReadInsightsAction
{
    public const LABELS = [
        'views' => 'Views', 'views_d3' => 'Views H+3', 'views_d7' => 'Views H+7', 'reach' => 'Reach', 'likes' => 'Likes', 'comments' => 'Komentar',
        'shares' => 'Share', 'saves' => 'Simpan', 'link_clicks' => 'Klik link', 'followers' => 'Followers', 'engagement_rate' => 'Engagement',
        'audience_local_pct' => '% penonton cabang', 'local_viewer_pct' => '% penonton kota cabang', 'audience_female_pct' => '% wanita', 'avg_views' => 'Rata-rata views', 'contact' => 'No. WA',
    ];

    public static function make(string $mode): Action
    {
        $fields = [
            FileUpload::make('shots')->label('Screenshot Insights')->image()->multiple()->maxFiles(6)->maxSize(8192)
                ->disk('local')->directory('kol-insights')->visibility('private')->required()->panelLayout('grid')
                ->helperText($mode === 'post'
                    ? 'Upload screenshot Insights postingan dari KOL (boleh beberapa gambar sekaligus).'
                    : 'Upload screenshot profil + Insights audiens (kota teratas, gender). Boleh beberapa gambar.'),
        ];
        if ($mode === 'post') {
            array_unshift($fields, Radio::make('day')->label('Isi ke kolom')->options(['d3' => 'Views H+3', 'd7' => 'Views H+7'])
                ->default(fn (KolPost $record) => $record->posted_at && $record->posted_at->diffInDays(now()) >= 6 ? 'd7' : 'd3')->inline()->required()
                ->helperText('Boleh upload kapan saja (H+1, H+5, H+14…). Setiap upload ikut tercatat di grafik progres.'));
        }

        return Action::make('readInsights')->label('Baca screenshot')->icon(Heroicon::OutlinedDocumentMagnifyingGlass)->color('info')
            ->disabled(! KolScout::enabled())
            ->tooltip(KolScout::enabled() ? null : 'Isi token Gemini di Pengaturan › WhatsApp & AI › Token AI')
            ->modalHeading(fn (Model $record) => 'Baca screenshot – '.($record instanceof KolPost ? $record->kol?->name : $record->name))
            ->modalDescription('AI membaca angka di screenshot lalu mengisinya otomatis. Screenshot tidak disimpan. Cek hasilnya setelah selesai.')
            ->modalSubmitActionLabel('Baca & isi')
            ->schema($fields)
            ->action(function (Model $record, array $data) use ($mode) {
                $files = array_values((array) ($data['shots'] ?? []));
                try {
                    $branch = $record instanceof KolPost ? ($record->kol?->branch ?? 'Bekasi') : ($record->branch ?? 'Bekasi');
                    $got = KolVision::read($files, $mode, $branch);
                } catch (Throwable $e) {
                    Notification::make()->danger()->title('Gagal membaca screenshot')->body($e->getMessage())->persistent()->send();

                    return;
                }
                $note = $got['_note'] ?? null;
                unset($got['_note']);
                if ($mode === 'post' && $record instanceof KolPost) {
                    $record->addSnapshot($got);
                }
                if ($mode === 'post' && array_key_exists('views', $got)) {
                    $got[($data['day'] ?? 'd3') === 'd7' ? 'views_d7' : 'views_d3'] = $got['views'];
                    unset($got['views']);
                }
                if (! $got) {
                    Notification::make()->warning()->title('Tidak ada angka yang terbaca')->body('Coba screenshot yang lebih jelas atau bagian Insights yang lengkap.'.($note ? ' Catatan AI: '.$note : ''))->persistent()->send();

                    return;
                }
                $record->update($got);
                $lines = collect($got)->map(fn ($v, $k) => '• '.(self::LABELS[$k] ?? $k).': <b>'.($k === 'contact' ? e($v) : (str_ends_with($k, '_pct') ? $v.'%' : ($k === 'engagement_rate' ? str_replace('.', ',', (string) $v).'%' : number_format($v, 0, ',', '.')))).'</b>')->implode('<br>');
                Notification::make()->success()->title(count($got).' angka terisi otomatis')
                    ->body(new HtmlString($lines.'<br><br>Cocokkan dengan screenshot. Jika ada yang salah, klik '.($record instanceof Kol ? '"Ubah"' : '"Isi metrik"').'.'.($note ? '<br><i>Catatan AI: '.e($note).'</i>' : '')))
                    ->persistent()->send();
            });
    }
}
