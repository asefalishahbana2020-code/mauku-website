<?php

namespace App\Filament\Resources\SeoPages;

use App\Filament\Resources\GbpPosts\GbpPostResource;
use App\Filament\Resources\SeoKeywords\SeoKeywordResource;
use App\Filament\Resources\SeoPages\Pages\EditSeoPage;
use App\Filament\Resources\SeoPages\Pages\ListSeoPages;
use App\Models\SeoKeyword;
use App\Models\SeoPage;
use App\Models\Visit;
use App\Support\RoleGate;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class SeoPageResource extends Resource
{
    use RoleGate;

    protected static ?string $model = SeoPage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static ?string $navigationLabel = 'Artikel';

    protected static ?string $modelLabel = 'artikel';

    protected static ?string $pluralModelLabel = 'Artikel';

    protected static ?string $slug = 'artikel';

    protected static string|\UnitEnum|null $navigationGroup = 'SEO & Pengunjung';

    protected static ?int $navigationSort = 2;

    /** Aturan wajib: artikel terbit harus juga tayang di Google Maps. */
    public static function getNavigationBadge(): ?string
    {
        try {
            return ($n = SeoPage::mapsPending()) ? (string) $n : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Artikel terbit yang belum tayang di Google Maps';
    }

    protected static bool $shouldRegisterNavigation = true;

    public static function form(Schema $schema): Schema
    {
        $len = fn (int $max) => fn ($state) => mb_strlen((string) $state).' / '.$max.' huruf';

        return $schema->columns(2)->components([
            Section::make('Kata kunci & alamat')->columnSpanFull()->columns(2)->schema([
                TextInput::make('keyword')->label('Kata kunci utama')->required()->maxLength(80),
                Select::make('status')->label('Status')->options(SeoPage::STATUSES)->required()
                    ->helperText('Draft hanya bisa dilihat saat login admin. Terbit = tampil untuk umum & masuk sitemap Google.'),
                TextInput::make('slug')->label('Alamat halaman')->required()->maxLength(80)
                    ->prefix(preg_replace('#^https?://#', '', rtrim(url('/'), '/')).'/')
                    ->rule(fn (?SeoPage $record) => function (string $attribute, $value, \Closure $fail) use ($record) {
                        if (! SeoPage::slugAvailable((string) $value, $record?->id)) {
                            $fail('Alamat ini sudah dipakai atau tidak boleh. Pakai huruf kecil, angka dan tanda minus.');
                        }
                    }),
                TagsInput::make('keywords_alt')->label('Kata kunci pendukung'),
                TextInput::make('branch')->label('Cabang')->required()->maxLength(60),
                TextInput::make('area')->label('Area')->maxLength(80),
            ]),
            Section::make('Tampilan di Google')->columnSpanFull()->schema([
                TextInput::make('title')->label('Judul di Google')->required()->maxLength(80)->live(debounce: 500)->helperText($len(60)),
                Textarea::make('meta_description')->label('Deskripsi di Google')->rows(2)->maxLength(180)->live(debounce: 500)->helperText($len(155)),
            ]),
            Section::make('Isi halaman')->columnSpanFull()->schema([
                TextInput::make('h1')->label('Judul besar (H1)')->required()->maxLength(120),
                FileUpload::make('image')->label('Foto utama')->image()->disk('public')->directory('seo')->maxSize(4096)
                    ->getUploadedFileNameForStorageUsing(fn (TemporaryUploadedFile $file, Get $get) => SeoPage::imageFileName((string) $get('keyword'), $file->getClientOriginalExtension()))
                    ->helperText('1 foto per halaman. Teks alt = kata kunci; dipakai juga sebagai gambar saat link dibagikan.'),
                Textarea::make('intro')->label('Pembuka')->rows(6)->helperText('Pisahkan paragraf dengan baris kosong.'),
                Repeater::make('sections')->label('Bagian')->schema([
                    TextInput::make('h2')->label('Subjudul (H2)')->required()->maxLength(120),
                    Textarea::make('body')->label('Isi')->rows(6)->required(),
                    Repeater::make('subs')->label('Sub-subjudul (H3)')->schema([
                        TextInput::make('h3')->label('H3')->required()->maxLength(120),
                        Textarea::make('body')->label('Isi')->rows(3),
                    ])->collapsible()->itemLabel(fn (array $state) => $state['h3'] ?? null)->reorderable()->defaultItems(0)->addActionLabel('Tambah H3'),
                ])->collapsible()->itemLabel(fn (array $state) => $state['h2'] ?? null)->reorderable()->defaultItems(0),
                Repeater::make('faqs')->label('Tanya jawab (FAQ)')->schema([
                    TextInput::make('q')->label('Pertanyaan')->required()->maxLength(200),
                    Textarea::make('a')->label('Jawaban')->rows(3)->required(),
                ])->collapsible()->itemLabel(fn (array $state) => $state['q'] ?? null)->reorderable()->defaultItems(0),
            ]),
            Textarea::make('notes')->label('Catatan internal')->rows(2)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with('mapsPost'))
            ->columns([
                TextColumn::make('h1')->label('Artikel')->weight('bold')->searchable(['h1', 'keyword', 'area'])->wrap()
                    ->description(fn (SeoPage $r) => preg_replace('#^https?://#', '', $r->url()))
                    ->url(fn (SeoPage $r) => $r->url(), true),
                TextColumn::make('area')->label('Kata Kunci')->description(fn (SeoPage $r) => $r->keyword)->state(fn (SeoPage $r) => SeoKeyword::query()->where('keyword', $r->keyword)->value('intent') === 'info' ? 'Edukasi' : 'Lokal')->badge()->color(fn ($state) => $state === 'Edukasi' ? 'info' : 'success'),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn ($state) => $state === 'published' ? 'Terbit' : 'Draft')
                    ->color(fn ($state) => $state === 'published' ? 'success' : 'warning')
                    ->description(fn (SeoPage $r) => $r->published_at?->translatedFormat('d M Y')),
                TextColumn::make('maps')->label('Google Maps')->badge()
                    ->state(fn (SeoPage $r) => ['tayang' => 'Tayang', 'belum' => 'Belum diposting', 'hilang' => 'Belum dibuat'][$r->mapsState()] ?? null)
                    ->color(fn (SeoPage $r) => ['tayang' => 'success', 'belum' => 'warning', 'hilang' => 'danger'][$r->mapsState()] ?? 'gray')
                    ->placeholder('–')
                    ->description(fn (SeoPage $r) => match ($r->mapsState()) {
                        'tayang' => $r->mapsPost->posted_at?->translatedFormat('d M').($r->mapsPost->posted_by ? ' · '.$r->mapsPost->posted_by : ''),
                        'belum' => 'terbit '.$r->published_at?->diffForHumans(),
                        default => null,
                    })
                    ->url(fn (SeoPage $r) => $r->mapsState() ? GbpPostResource::getUrl('index') : null),
                TextColumn::make('words')->label('Isi')->state(fn (SeoPage $r) => $r->wordCount().' kata')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('visits')->label('Kunjungan 30 hr')
                    ->state(fn (SeoPage $r) => Visit::query()->whereIn('landing', [$r->path(), '/'.$r->slug])->where('created_at', '>=', now()->subDays(29)->startOfDay())->count())
                    ->description(fn (SeoPage $r) => Visit::query()->whereIn('landing', [$r->path(), '/'.$r->slug])->where('created_at', '>=', now()->subDays(29)->startOfDay())->where('wa_click', true)->count().' chat WA'),
            ])
            ->recordActions([
                Action::make('toggle')->label(fn (SeoPage $r) => $r->status === 'published' ? 'Jadikan draft' : 'Review')->button()->size('sm')
                    ->icon(fn (SeoPage $r) => $r->status === 'published' ? Heroicon::OutlinedEyeSlash : Heroicon::OutlinedRocketLaunch)
                    ->color(fn (SeoPage $r) => $r->status === 'published' ? 'gray' : 'warning')
                    ->requiresConfirmation()
                    ->modalIcon(fn (SeoPage $r) => $r->status === 'published' ? Heroicon::OutlinedEyeSlash : Heroicon::OutlinedRocketLaunch)
                    ->modalIconColor(fn (SeoPage $r) => $r->status === 'published' ? 'gray' : 'success')
                    ->modalHeading(fn (SeoPage $r) => $r->status === 'published' ? 'Jadikan draft?' : 'Review: '.$r->h1)
                    ->modalSubmitActionLabel(fn (SeoPage $r) => $r->status === 'published' ? 'Jadikan draft' : 'Terbitkan')
                    ->modalWidth('lg')
                    ->modalDescription(fn (SeoPage $r) => $r->status === 'published' ? 'Artikel disembunyikan dari umum dan dikeluarkan dari sitemap.' : new HtmlString(SeoKeywordResource::reviewHtml($r)))
                    ->action(function (SeoPage $r) {
                        $r->update(['status' => $r->status === 'published' ? 'draft' : 'published']);
                        Notification::make()->success()->title($r->status === 'published' ? 'Artikel terbit, tampil di menu Artikel website' : 'Artikel jadi draft')->send();
                    }),
                ActionGroup::make([
                    Action::make('view')->label('Lihat')->icon(Heroicon::OutlinedArrowTopRightOnSquare)->url(fn (SeoPage $r) => $r->url(), true),
                    EditAction::make()->label('Ubah teks'),
                    DeleteAction::make(),
                ])->iconButton(),
            ])
            ->emptyStateHeading('Belum ada artikel')
            ->emptyStateDescription('Klik "Buat artikel": Gemini memilih kata kunci, menulis, dan membuat foto. Atau nyalakan "Jadwal posting".');
    }

    public static function getPages(): array
    {
        return ['index' => ListSeoPages::route('/'), 'edit' => EditSeoPage::route('/{record}/edit')];
    }
}
