<?php

namespace App\Filament\Resources\SeoKeywords;

use App\Filament\Resources\SeoKeywords\Pages\ManageSeoKeywords;
use App\Filament\Resources\SeoPages\SeoPageResource;
use App\Models\SeoKeyword;
use App\Models\SeoPage;
use App\Services\GscApi;
use App\Services\SeoWriter;
use App\Support\RoleGate;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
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

    protected static ?int $navigationSort = 2;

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
                        $k->difficulty ? 'persaingan '.mb_strtolower(SeoKeyword::DIFFICULTIES[$k->difficulty] ?? $k->difficulty) : null,
                        $k->area ?: $k->branch,
                    ])))
                    ->tooltip(fn (SeoKeyword $k) => $k->reason),
                TextColumn::make('volume')->label('Volume / bln')->sortable()
                    ->state(fn (SeoKeyword $k) => $k->volume ? ($k->volume_ai ? '≈' : '').number_format($k->volume, 0, ',', '.') : '–')
                    ->description(fn (SeoKeyword $k) => $k->volumeReal() ? 'nyata ±'.number_format($k->volumeReal(), 0, ',', '.').' tayang' : ($k->volume ? ($k->volume_ai ? 'perkiraan AI' : 'Keyword Planner') : null))
                    ->tooltip('Berapa kali kata kunci ini dicari di Google per bulan. ≈ = perkiraan AI. "Tayang nyata" = berapa kali halaman Mauku muncul untuk kata kunci ini (Search Console, per bulan).'),
                TextColumn::make('page_status')->label('Halaman')->badge()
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
                Action::make('write')->label('Buat halaman')->icon(Heroicon::OutlinedSparkles)->color('primary')->button()->size('sm')
                    ->visible(fn (SeoKeyword $k) => ! $k->page())
                    ->disabled(! SeoWriter::enabled())
                    ->modalHeading(fn (SeoKeyword $k) => 'Tulis halaman: '.$k->keyword)
                    ->modalDescription('AI menulis dengan kaidah SEO: 1 H1, 4–5 H2, H3 di bawahnya, kata kunci ±1–2%, dan 1 foto utama (alt = kata kunci).')
                    ->modalSubmitActionLabel('Tulis halaman')
                    ->schema([
                        FileUpload::make('image')->label('Foto utama (opsional)')->image()->disk('public')->directory('seo')->maxSize(4096)
                            ->getUploadedFileNameForStorageUsing(fn (TemporaryUploadedFile $file, SeoKeyword $record) => SeoPage::imageFileName($record->keyword, $file->getClientOriginalExtension()))
                            ->helperText('Kosongkan = dipilih otomatis dari Galeri.'),
                        Textarea::make('notes')->label('Catatan untuk AI (opsional)')->rows(2),
                        Toggle::make('publish')->label('Langsung terbitkan')->helperText('Saran: biarkan mati, baca dulu hasilnya.'),
                    ])
                    ->action(function (SeoKeyword $record, array $data, $livewire) {
                        try {
                            $page = SeoWriter::write($record->branch, (string) ($record->area ?: $record->branch), $record->keyword, [],
                                trim(($record->h1_idea ? 'Ide judul H1: '.$record->h1_idea.'. ' : '').($data['notes'] ?? '')), (bool) ($data['publish'] ?? false), $data['image'] ?? null);
                        } catch (Throwable $e) {
                            Notification::make()->danger()->title('Gagal menulis halaman')->body($e->getMessage())->persistent()->send();

                            return;
                        }
                        $st = $page->keywordStats();
                        Notification::make()->success()->title('Halaman selesai ditulis')
                            ->body($st['words'].' kata · '.$st['h2'].' H2 · '.$st['h3'].' H3 · densitas '.str_replace('.', ',', (string) $st['density']).'%')->persistent()->send();
                        $livewire->redirect(SeoPageResource::getUrl('edit', ['record' => $page]));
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
