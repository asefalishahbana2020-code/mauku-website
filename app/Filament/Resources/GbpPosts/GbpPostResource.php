<?php

namespace App\Filament\Resources\GbpPosts;

use App\Filament\Resources\GbpPosts\Pages\ManageGbpPosts;
use App\Models\GbpPost;
use App\Models\Visit;
use App\Services\GbpApi;
use App\Services\GbpWriter;
use App\Services\SeoWriter;
use App\Support\RoleGate;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class GbpPostResource extends Resource
{
    use RoleGate;

    protected static ?string $model = GbpPost::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static ?string $modelLabel = 'postingan';

    protected static ?string $pluralModelLabel = 'Postingan Google Maps';

    protected static ?string $navigationLabel = 'Postingan Google Maps';

    protected static string|\UnitEnum|null $navigationGroup = 'Google Maps';

    protected static ?string $slug = 'postingan-google-maps';

    protected static ?int $navigationSort = 2;

    public static function getNavigationBadge(): ?string
    {
        try {
            return GbpPost::postedThisWeek() ? null : '!';
        } catch (\Throwable) {
            return null;
        }
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Belum ada postingan minggu ini';
    }

    /** Kunjungan & klik WA per postingan (dari link tombol). */
    public static function stats(): array
    {
        static $cache = null;

        return $cache ??= Visit::query()->where('utm_campaign', 'like', 'gbp-%')
            ->selectRaw('utm_campaign, COUNT(*) AS visits, SUM(CASE WHEN wa_click = 1 THEN 1 ELSE 0 END) AS wa')
            ->groupBy('utm_campaign')->get()->keyBy('utm_campaign')->all();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Select::make('type')->label('Jenis')->options(GbpPost::TYPES)->default('layanan')->required(),
            Select::make('status')->label('Status')->options(GbpPost::STATUSES)->default('draft')->required(),
            Textarea::make('body')->label('Teks postingan')->rows(9)->required()->maxLength(1500)->columnSpanFull()
                ->helperText('Maks 1.500 karakter. Jangan tulis harga, diskon, nomor telepon atau link: Google bisa menolak postingan.'),
            TextInput::make('photo_idea')->label('Ide foto')->maxLength(300)->columnSpanFull(),
            TextInput::make('topic')->label('Catatan')->maxLength(200)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->recordAction('review')
            ->columns([
                ImageColumn::make('image')->label('')->disk('public')->imageHeight(54)->imageWidth(72)->extraImgAttributes(['style' => 'object-fit:cover;border-radius:8px']),
                TextColumn::make('body')->label('Postingan')->limit(110)->wrap()->searchable()
                    ->description(fn (GbpPost $r) => (GbpPost::TYPES[$r->type] ?? $r->type).' · '.$r->created_at->translatedFormat('d M Y')),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn ($state) => GbpPost::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => $state === 'posted' ? 'success' : 'warning')
                    ->description(fn (GbpPost $r) => $r->post_error ? '⚠ '.Str::limit($r->post_error, 60) : $r->posted_at?->translatedFormat('d M Y')),
                TextColumn::make('visits')->label('Kunjungan')->alignEnd()
                    ->state(fn (GbpPost $r) => (int) (self::stats()[$r->campaign()]->visits ?? 0))
                    ->description(fn (GbpPost $r) => (int) (self::stats()[$r->campaign()]->wa ?? 0).' chat WA'),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options(GbpPost::STATUSES),
            ])
            ->recordActions([
                Action::make('review')->label('Review')->icon(Heroicon::OutlinedEye)->button()->size('sm')
                    ->color(fn (GbpPost $r) => $r->status === 'posted' ? 'gray' : 'primary')
                    ->modalHeading('Review postingan Google Maps')->modalWidth('2xl')
                    ->modalContent(fn (GbpPost $r) => new HtmlString(self::reviewHtml($r)))
                    ->modalSubmitAction(false)->modalCancelActionLabel('Tutup')
                    ->extraModalFooterActions(fn (GbpPost $r) => [
                        Action::make('publish')->label('Tayangkan di Google')->icon(Heroicon::OutlinedPaperAirplane)->color('success')
                            ->visible($r->status !== 'posted' && GbpApi::connected())
                            ->requiresConfirmation()->modalDescription('Postingan langsung tampil di profil Google Maps Mauku.')
                            ->action(function () use ($r) {
                                try {
                                    GbpApi::publish($r);
                                    Notification::make()->success()->title('Sudah tayang di Google Maps')->send();
                                } catch (\Throwable $e) {
                                    $r->update(['post_error' => Str::limit($e->getMessage(), 250)]);
                                    Notification::make()->danger()->title('Belum terkirim')->body($e->getMessage())->persistent()->send();
                                }
                            })->cancelParentActions(),
                        Action::make('manualDone')->label('Sudah saya posting')->icon(Heroicon::OutlinedCheck)->color('gray')
                            ->visible($r->status !== 'posted' && ! GbpApi::connected())
                            ->action(fn () => $r->update(['status' => 'posted', 'post_error' => null, 'posted_by' => 'Manual · '.(auth()->user()?->name ?? 'admin')]))->cancelParentActions(),
                        Action::make('photo')->label('Buat foto lagi')->icon(Heroicon::OutlinedPhoto)->color('gray')
                            ->visible($r->status !== 'posted' && SeoWriter::enabled())
                            ->action(function () use ($r) {
                                @set_time_limit(300);
                                $err = GbpWriter::image($r);
                                $err ? Notification::make()->danger()->title('Foto gagal')->body($err)->send()
                                    : Notification::make()->success()->title('Foto baru siap')->body('Klik Review lagi untuk melihat.')->send();
                            })->cancelParentActions(),
                        EditAction::make('editText')->record($r)->label('Ubah teks')->icon(Heroicon::OutlinedPencil)->color('gray')
                            ->visible($r->status !== 'posted')->cancelParentActions(),
                    ]),
                ActionGroup::make([
                    EditAction::make()->label('Ubah'),
                    DeleteAction::make(),
                ])->iconButton(),
            ])
            ->emptyStateIcon(Heroicon::OutlinedMapPin)
            ->emptyStateHeading('Belum ada postingan')
            ->emptyStateDescription(SeoWriter::enabled()
                ? 'Klik "Buat postingan" di atas, atau aktifkan "Jadwal posting" agar AI membuat sendiri.'
                : 'Isi token AI dulu di Pengaturan › WhatsApp & AI › Token AI, atau klik "Tulis manual".');
    }

    /** Isi modal Review: foto, teks (klik untuk salin), link tombol. */
    public static function reviewHtml(GbpPost $r): string
    {
        $img = $r->imageUrl();
        $copy = fn (string $text, string $label) => 'x-data x-on:click="navigator.clipboard.writeText('.e(json_encode($text)).'); $tooltip(\''.$label.'\')" role="button" title="Klik untuk menyalin"';

        return '<div style="display:grid;gap:14px;font-size:14px;line-height:1.6">'
            .($img ? '<img src="'.e($img).'" alt="" style="width:100%;max-height:340px;object-fit:cover;border-radius:12px">'
                .'<a href="'.e($img).'" download style="font-size:12px;text-decoration:underline;opacity:.7">Unduh foto</a>'
                : '<p style="opacity:.7">Belum ada foto. Klik <b>Buat foto lagi</b>.</p>')
            .'<div '.$copy($r->body, 'Teks disalin').' style="white-space:pre-line;padding:12px 14px;border:1px solid rgba(127,127,127,.25);border-radius:12px;cursor:pointer">'.e($r->body).'</div>'
            .'<p style="font-size:12px;opacity:.7;margin-top:-8px">'.mb_strlen($r->body).' karakter · tanpa harga, diskon, nomor telepon & link (aturan Google). Klik teks untuk menyalin.</p>'
            .'<p style="font-size:13px">Tombol: <b>Pelajari lebih lanjut</b> → <span '.$copy($r->link(), 'Link disalin').' style="text-decoration:underline;cursor:pointer;word-break:break-all">'.e($r->link()).'</span></p>'
            .($r->status !== 'posted' && ! GbpApi::connected() ? self::quickPostHtml($r) : '')
            .($r->post_error ? '<p style="color:#B4472E;font-size:13px">⚠ '.e($r->post_error).'</p>' : '')
            .($r->status === 'posted' ? '<p style="color:#3F9A6B;font-weight:600">✓ Sudah tayang '.e($r->posted_at?->translatedFormat('d M Y H.i')).($r->posted_by ? ' · '.e($r->posted_by) : '').'</p>' : '')
            .'</div>';
    }

    /** Posting manual cepat (selama API Google belum tersambung): salin + buka Google dalam 1 klik. */
    private static function quickPostHtml(GbpPost $r): string
    {
        $btn = 'display:inline-flex;align-items:center;gap:6px;padding:8px 14px;border-radius:999px;font-weight:600;font-size:13px;cursor:pointer;text-decoration:none;';
        $go = 'navigator.clipboard.writeText('.e(json_encode($r->body)).'); window.open('.e(json_encode(GbpPost::manageUrl())).', \'_blank\'); $tooltip(\'Teks disalin, Google dibuka\')';
        $link = 'navigator.clipboard.writeText('.e(json_encode($r->link())).'); $tooltip(\'Link disalin\')';
        $img = $r->imageUrl();

        return '<div style="padding:14px;border-radius:12px;background:rgba(83,94,51,.07);display:grid;gap:10px">'
            .'<b>Posting cepat (±1 menit)</b>'
            .'<div style="display:flex;flex-wrap:wrap;gap:8px">'
            .'<span x-data role="button" x-on:click="'.$go.'" style="'.$btn.'background:#535E33;color:#fff">① Salin teks &amp; buka Google</span>'
            .($img ? '<a href="'.e($img).'" download style="'.$btn.'border:1px solid rgba(127,127,127,.35)">② Unduh foto</a>' : '')
            .'<span x-data role="button" x-on:click="'.$link.'" style="'.$btn.'border:1px solid rgba(127,127,127,.35)">③ Salin link tombol</span>'
            .'</div>'
            .'<span style="font-size:12.5px;opacity:.8">Di Google (login akun pemilik): klik <b>Tambahkan pembaruan</b> › tempel teks (Ctrl+V) › tambah foto dari folder Unduhan › tombol <b>Pelajari lebih lanjut</b> › tempel link › <b>Posting</b>. Lalu klik <b>Sudah saya posting</b> di bawah. Di HP: dikirim juga ke WA Owner.</span>'
            .'</div>';
    }

    public static function getPages(): array
    {
        return ['index' => ManageGbpPosts::route('/')];
    }
}
