<?php

namespace App\Filament\Resources\SeoKeywords;

use App\Filament\Resources\SeoKeywords\Pages\ManageSeoKeywords;
use App\Filament\Resources\SeoPages\SeoPageResource;
use App\Models\SeoKeyword;
use App\Models\SeoPage;
use App\Models\Setting;
use App\Services\GscApi;
use App\Services\SeoImage;
use App\Services\SeoOptimizer;
use App\Services\SeoWriter;
use App\Support\Funnel;
use App\Support\RoleGate;
use App\Support\Site;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use Throwable;

/** Target kata kunci SEO lokal: riset AI (persona spesialis SEO), buat halaman, pantau posisi & index. */
class SeoKeywordResource extends Resource
{
    use RoleGate;

    protected static ?string $model = SeoKeyword::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static ?string $modelLabel = 'kata kunci';

    protected static ?string $pluralModelLabel = 'Target kata kunci';

    protected static ?string $navigationLabel = 'Target kata kunci';

    protected static string|\UnitEnum|null $navigationGroup = 'SEO & Pengunjung';

    protected static ?string $slug = 'target-kata-kunci';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('keyword')->label('Kata kunci')->required()->maxLength(80)->unique(ignoreRecord: true)->placeholder('mis. pijat panggilan bekasi timur'),
            TextInput::make('area')->label('Area')->maxLength(80),
            TextInput::make('branch')->label('Cabang')->default('Bekasi')->required()->maxLength(60),
            Select::make('priority')->label('Prioritas')->options(SeoKeyword::PRIORITIES)->default('sedang')->required(),
            Select::make('intent')->label('Niat pencari')->options(SeoKeyword::INTENTS),
            Select::make('difficulty')->label('Persaingan')->options(SeoKeyword::DIFFICULTIES),
            TextInput::make('volume')->label('Volume pencarian / bulan')->numeric()->minValue(0)
                ->helperText('Kosongkan = diisi AI otomatis (perkiraan ≈). Isi angka dari Google Keyword Planner jika ada.'),
            TextInput::make('h1_idea')->label('Ide judul H1')->maxLength(120)->columnSpanFull(),
            Textarea::make('reason')->label('Alasan')->rows(2)->maxLength(300)->columnSpanFull(),
        ]);
    }

    /** Ringkasan mutu halaman untuk review sebelum terbit. */
    public static function reviewHtml(SeoPage $p): string
    {
        $st = $p->keywordStats();
        try {
            $a = SeoOptimizer::analyzeArea($p);
        } catch (Throwable) {
            $a = null;
        }
        $ok = fn (bool $b) => $b ? '<span style="color:#2f7d52">✓</span>' : '<span style="color:#C98A1E">!</span>';
        $d = str_replace('.', ',', (string) $st['density']);
        $rows = [
            [$a ? $a['score'] >= 75 : true, 'Nilai SEO', $a ? '<b style="color:'.$a['color'].'">'.$a['score'].'</b> / 100 ('.$a['label'].')' : '–'],
            [$st['words'] >= 600, 'Panjang', $st['words'].' kata'],
            [$st['h2'] >= 3 && $st['h3'] >= 2, 'Struktur', '1 H1 · '.$st['h2'].' H2 · '.$st['h3'].' H3'],
            [$st['density'] >= 0.8 && $st['density'] <= 2.5, 'Kata kunci', '"'.e($p->keyword).'" '.$st['count'].'× ('.$d.'%)'],
            [filled($p->image), 'Foto utama', $p->image ? 'buatan AI, alt = kata kunci' : 'belum ada (klik "Buat foto lagi")'],
        ];
        $html = '<div style="display:grid;gap:8px;font-size:.92rem">';
        foreach ($rows as [$good, $label, $val]) {
            $html .= '<div style="display:flex;gap:10px"><span style="width:18px">'.$ok($good).'</span><span style="width:110px;opacity:.7">'.$label.'</span><span>'.$val.'</span></div>';
        }

        $img = $p->image ? '<img src="'.e((new Site(Setting::all_()))->img($p->image)).'" alt="'.e($p->keyword).'" style="width:100%;border-radius:12px;margin-top:12px;aspect-ratio:16/9;object-fit:cover">' : '';

        return $html.'</div>'.$img.'<p style="margin-top:14px"><a class="mk-go" href="'.e($p->url()).'" target="_blank" rel="noopener">Baca artikel ↗</a></p>';
    }

    public static function table(Table $table): Table
    {
        $badge = fn (array $map) => fn ($state) => $map[$state] ?? $state;

        return $table
            ->modifyQueryUsing(fn ($query) => $query->orderByRaw("CASE priority WHEN 'tinggi' THEN 0 WHEN 'sedang' THEN 1 ELSE 2 END")->orderBy('keyword'))
            ->searchPlaceholder('Cari kata kunci')
            ->columns([
                TextColumn::make('keyword')->label('Kata kunci')->weight('bold')->wrap()->searchable()
                    ->description(fn (SeoKeyword $k) => implode(' · ', array_filter([
                        $k->priority ? 'Prioritas '.mb_strtolower(SeoKeyword::PRIORITIES[$k->priority] ?? $k->priority) : null,
                        strtoupper(Funnel::ofIntent($k->intent)),
                        $k->difficulty ? 'persaingan '.mb_strtolower(SeoKeyword::DIFFICULTIES[$k->difficulty] ?? $k->difficulty) : null,
                        $k->area ?: $k->branch,
                    ])))
                    ->tooltip(fn (SeoKeyword $k) => $k->reason),
                TextColumn::make('volume')->label('Volume / bln')->sortable()
                    ->state(fn (SeoKeyword $k) => $k->volume ? ($k->volume_ai ? '≈' : '').number_format($k->volume, 0, ',', '.') : '–')
                    ->description(fn (SeoKeyword $k) => $k->volumeReal() ? 'nyata ±'.number_format($k->volumeReal(), 0, ',', '.').' tayang' : ($k->volume ? ($k->volume_ai ? 'perkiraan AI' : 'Keyword Planner') : null))
                    ->tooltip('Berapa kali kata kunci ini dicari di Google per bulan. ≈ = perkiraan AI. "Tayang nyata" = berapa kali halaman Mauku muncul untuk kata kunci ini (Search Console, per bulan).'),
                TextColumn::make('page_status')->label('Artikel')->badge()
                    ->state(fn (SeoKeyword $k) => ($p = $k->page()) ? ($p->status === 'published' ? 'Terbit' : 'Draft') : 'Belum ada')
                    ->color(fn ($state) => ['Terbit' => 'success', 'Draft' => 'warning'][$state] ?? 'gray')
                    ->url(fn (SeoKeyword $k) => ($p = $k->page()) ? SeoPageResource::getUrl('edit', ['record' => $p]) : null)
                    ->description(fn (SeoKeyword $k) => ($p = $k->page()) ? '/'.$p->slug : null),
                TextColumn::make('indexed')->label('Di Google')->badge()
                    ->state(function (SeoKeyword $k) {
                        $s = $k->pageStats();
                        if (! $s || $s['page']->status !== 'published') {
                            return '–';
                        }
                        if ($k->index_verdict) {
                            return $k->index_verdict === 'PASS' ? 'Terindeks' : 'Belum terindeks';
                        }

                        return $s['first_google'] ? 'Terindeks' : 'Belum terlihat';
                    })
                    ->color(fn ($state) => ['Terindeks' => 'success', 'Belum terlihat' => 'warning', 'Belum terindeks' => 'danger'][$state] ?? 'gray')
                    ->description(function (SeoKeyword $k) {
                        $s = $k->pageStats();

                        return $s && $s['first_google'] ? $s['google'].' kunjungan · '.$s['wa'].' chat (30 hr)' : null;
                    })
                    ->tooltip(fn (SeoKeyword $k) => $k->index_state ? 'Search Console: '.$k->index_state.' ('.$k->index_checked_at?->translatedFormat('d M').')'
                        : (($s = $k->pageStats()) && $s['first_google'] ? 'Kunjungan pertama dari Google: '.$s['first_google']->translatedFormat('d M Y') : 'Terindeks = sudah ada pengunjung dari Google ke halaman ini.')),
                TextColumn::make('position')->label('Posisi Google')->sortable()
                    ->state(fn (SeoKeyword $k) => $k->position === null ? '–' : ($k->position === 0 ? '> 100' : '#'.$k->position))
                    ->color(fn (SeoKeyword $k) => match (true) {
                        ! $k->position => 'gray', $k->position <= 3 => 'success', $k->position <= 10 => 'warning', default => 'danger'
                    })
                    ->description(fn (SeoKeyword $k) => trim(($k->change() ? ($k->change() > 0 ? '▲ naik '.$k->change() : '▼ turun '.abs($k->change())) : '')
                        .($k->gsc_impressions !== null ? ' · '.number_format($k->gsc_impressions, 0, ',', '.').' tayang · '.$k->gsc_clicks.' klik' : ($k->checked_at ? ' · '.$k->checked_at->translatedFormat('d M') : '')), ' ·') ?: null)
                    ->tooltip(fn (SeoKeyword $k) => trim(($k->gsc_at ? 'Rata-rata 28 hari dari Search Console. ' : '').($k->best_position ? 'Terbaik: #'.$k->best_position : '')) ?: null),
            ])
            ->filters([
                SelectFilter::make('priority')->label('Prioritas')->options(SeoKeyword::PRIORITIES),
                SelectFilter::make('area')->label('Area')->options(fn () => SeoKeyword::query()->whereNotNull('area')->distinct()->orderBy('area')->pluck('area', 'area')->all()),
            ])
            ->recordActions([
                Action::make('write')->label('Buat artikel')->icon(Heroicon::OutlinedSparkles)->color('primary')->button()->size('sm')
                    ->visible(fn (SeoKeyword $k) => ! $k->page())
                    ->disabled(! SeoWriter::enabled())
                    ->tooltip('Gemini menulis otomatis (±1–2 menit): 1 H1, H2-H3, kata kunci ±1–2%, dan membuat foto sendiri sesuai isi. Disimpan sebagai draft untuk direview.')
                    ->action(function (SeoKeyword $record) {
                        try {
                            $page = SeoWriter::write($record->branch, (string) ($record->area ?: $record->branch), $record->keyword, [],
                                $record->h1_idea ? 'Ide judul H1: '.$record->h1_idea.'.' : '', false, null, $record->intent === 'info', Funnel::ofIntent($record->intent));
                        } catch (Throwable $e) {
                            Notification::make()->danger()->title('Gagal menulis artikel')->body($e->getMessage())->persistent()->send();

                            return;
                        }
                        Notification::make()->success()->title('Artikel siap direview')
                            ->body('"'.$page->h1.'" sudah jadi (draft) beserta foto buatan AI. Baca dulu, lalu klik "Review" di baris kata kunci ini. Setelah terbit, artikel tampil di menu Artikel website.'
                                .(SeoWriter::$imageError ? ' Catatan: foto belum berhasil dibuat ('.SeoWriter::$imageError.'). Klik "Buat foto lagi" saat review.' : ''))
                            ->actions([Action::make('view')->label('Baca artikel')->url($page->url(), true)->button()])
                            ->persistent()->send();
                    }),
                Action::make('review')->label('Review')->tooltip('Review lalu terbitkan')->icon(Heroicon::OutlinedEye)->color('warning')->button()->size('sm')
                    ->visible(fn (SeoKeyword $k) => $k->page()?->status === 'draft')
                    ->modalHeading(fn (SeoKeyword $k) => 'Review: '.$k->page()->h1)
                    ->modalDescription('Baca artikelnya dulu. Jika sudah oke, klik Terbitkan. Ingin mengubah teks? Klik "Ubah teks".')
                    ->schema(fn (SeoKeyword $k) => [Text::make(new HtmlString(self::reviewHtml($k->page())))])
                    ->modalSubmitActionLabel('Terbitkan')
                    ->extraModalFooterActions(fn (SeoKeyword $k) => [
                        Action::make('editText')->label('Ubah teks')->color('gray')->url(SeoPageResource::getUrl('edit', ['record' => $k->page()])),
                        Action::make('newPhoto')->label('Buat foto lagi')->color('gray')->icon(Heroicon::OutlinedPhoto)
                            ->action(function () use ($k) {
                                $err = SeoImage::attach($k->page());
                                $err ? Notification::make()->danger()->title('Foto gagal dibuat')->body($err)->send()
                                    : Notification::make()->success()->title('Foto baru dibuat')->body('Buka "Review & terbitkan" lagi untuk melihatnya.')->send();
                            }),
                    ])
                    ->action(function (SeoKeyword $record) {
                        $page = $record->page();
                        $page->update(['status' => 'published']);
                        Notification::make()->success()->title('Artikel terbit')
                            ->body('Tayang di '.$page->url().'. Google akan menemukannya lewat sitemap; ranking & status index muncul otomatis di sini.')
                            ->actions([Action::make('open')->label('Buka artikel')->url($page->url(), true)])->send();
                    }),
                ActionGroup::make([
                    Action::make('google')->label('Cek di Google')->icon(Heroicon::OutlinedMagnifyingGlass)
                        ->url(fn (SeoKeyword $k) => $k->googleSearchUrl(), true),
                    Action::make('record')->label('Catat posisi')->icon(Heroicon::OutlinedPencilSquare)->color('success')
                        ->visible(fn () => ! GscApi::enabled()) // otomatis bila Search Console tersambung
                        ->modalHeading(fn (SeoKeyword $k) => 'Posisi "'.$k->keyword.'" di Google')
                        ->modalDescription('Klik "Cek di Google" dulu, cari maukusalonspa.id di hasil, lalu hitung urutannya (iklan tidak dihitung). Cek dari HP dengan lokasi di area tersebut.')
                        ->schema([TextInput::make('position')->label('Urutan ke- (kosongkan bila tidak ada di 100 besar)')->numeric()->minValue(1)->maxValue(100)])
                        ->action(function (SeoKeyword $record, array $data) {
                            $record->record((int) ($data['position'] ?? 0));
                            Notification::make()->success()->title('Posisi dicatat')->send();
                        }),
                    Action::make('index')->label('Cek index')->icon(Heroicon::OutlinedDocumentMagnifyingGlass)
                        ->visible(fn (SeoKeyword $k) => (bool) $k->page())
                        ->url(fn (SeoKeyword $k) => 'https://www.google.com/search?q='.rawurlencode('site:'.preg_replace('#^https?://#', '', $k->page()->url())), true)
                        ->tooltip('Muncul di hasil = sudah terindeks Google'),
                    Action::make('requestIndex')->label('Minta Google index')->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                        ->visible(fn (SeoKeyword $k) => $k->page()?->status === 'published')
                        ->url(fn (SeoKeyword $k) => 'https://search.google.com/search-console/inspect?resource_id='.rawurlencode(url('/').'/').'&id='.rawurlencode($k->page()->url()), true),
                    EditAction::make()->label('Ubah'),
                    DeleteAction::make(),
                ])->label('Aksi')->tooltip('Aksi')->icon(Heroicon::OutlinedEllipsisVertical)->iconButton(),
            ])
            ->toolbarActions([DeleteBulkAction::make()])
            ->emptyStateHeading('Belum ada target kata kunci')
            ->emptyStateDescription('Klik "Riset dengan AI" untuk mendapat rekomendasi.');
    }

    public static function getPages(): array
    {
        return ['index' => ManageSeoKeywords::route('/')];
    }
}
