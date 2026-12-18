<?php

namespace App\Filament\Resources\SeoPages;

use App\Filament\Resources\SeoPages\Pages\EditSeoPage;
use App\Filament\Resources\SeoPages\Pages\ListSeoPages;
use App\Models\SeoPage;
use App\Models\Visit;
use App\Support\RoleGate;
use BackedEnum;
use Filament\Actions\Action;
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
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class SeoPageResource extends Resource
{
    use RoleGate;

    protected static ?string $model = SeoPage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static ?string $navigationLabel = 'Halaman SEO area';

    protected static ?string $modelLabel = 'halaman SEO';

    protected static ?string $pluralModelLabel = 'Halaman SEO area';

    protected static ?string $slug = 'halaman-seo';

    protected static ?int $navigationSort = 1;

    protected static bool $shouldRegisterNavigation = false;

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
            ->columns([
                TextColumn::make('h1')->label('Halaman')->weight('bold')->searchable(['h1', 'keyword', 'area'])->wrap()
                    ->description(fn (SeoPage $r) => preg_replace('#^https?://#', '', $r->url()))
                    ->url(fn (SeoPage $r) => $r->url(), true),
                TextColumn::make('keyword')->label('Kata kunci')->badge()->color('gray'),
                TextColumn::make('area')->label('Area')->description(fn (SeoPage $r) => $r->branch),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn ($state) => $state === 'published' ? 'Terbit' : 'Draft')
                    ->color(fn ($state) => $state === 'published' ? 'success' : 'warning')
                    ->description(fn (SeoPage $r) => $r->published_at?->translatedFormat('d M Y')),
                TextColumn::make('words')->label('Isi')->state(fn (SeoPage $r) => $r->wordCount().' kata'),
                TextColumn::make('visits')->label('Kunjungan 30 hari')
                    ->state(fn (SeoPage $r) => Visit::query()->where('landing', $r->path())->where('created_at', '>=', now()->subDays(29)->startOfDay())->count())
                    ->description(fn (SeoPage $r) => Visit::query()->where('landing', $r->path())->where('created_at', '>=', now()->subDays(29)->startOfDay())->where('wa_click', true)->count().' chat WA'),
            ])
            ->recordActions([
                Action::make('toggle')->label(fn (SeoPage $r) => $r->status === 'published' ? 'Jadikan draft' : 'Terbitkan')
                    ->icon(fn (SeoPage $r) => $r->status === 'published' ? Heroicon::OutlinedEyeSlash : Heroicon::OutlinedRocketLaunch)
                    ->color(fn (SeoPage $r) => $r->status === 'published' ? 'gray' : 'success')
                    ->requiresConfirmation()
                    ->modalDescription(fn (SeoPage $r) => $r->status === 'published' ? 'Halaman disembunyikan dari umum dan dikeluarkan dari sitemap.' : 'Pastikan isinya sudah Bapak baca: tidak ada harga, klaim, atau info yang salah. Setelah terbit, klik "Minta Google index" di menu Website → Halaman & SEO.')
                    ->action(function (SeoPage $r) {
                        $r->update(['status' => $r->status === 'published' ? 'draft' : 'published']);
                        Notification::make()->success()->title($r->status === 'published' ? 'Halaman terbit' : 'Halaman jadi draft')->send();
                    }),
                Action::make('view')->label('Lihat')->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')->url(fn (SeoPage $r) => $r->url(), true),
                EditAction::make()->label('Ubah'),
                DeleteAction::make(),
            ])
            ->emptyStateHeading('Belum ada halaman SEO area')
            ->emptyStateDescription('Klik "Buat dengan AI": pilih area, AI memberi rekomendasi kata kunci lokal, lalu menulis halamannya.');
    }

    public static function getPages(): array
    {
        return ['index' => ListSeoPages::route('/'), 'edit' => EditSeoPage::route('/{record}/edit')];
    }
}
