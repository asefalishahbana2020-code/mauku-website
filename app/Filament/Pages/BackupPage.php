<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Services\Backup;
use App\Support\RoleGate;
use App\Support\SetupGuide;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Throwable;

/** Backup database: harian di server + salinan luar server (Cloudflare R2), seperti CRM Fastpro. Khusus Owner. */
class BackupPage extends SiteSettings
{
    // Tampil lewat sub menu Pengaturan (App\Support\SettingsMenu)
    protected static bool $shouldRegisterNavigation = false;

    use RoleGate;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCircleStack;

    protected static ?string $navigationLabel = 'Backup';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?string $title = 'Backup data';

    protected static ?int $navigationSort = 32;

    protected static ?string $slug = 'backup';

    public function getSubheading(): ?string
    {
        return 'Semua data dicadangkan otomatis setiap hari.';
    }

    protected function plain(): ?array
    {
        return [
            Section::make('Simpan juga di luar hosting (Cloudflare R2)')
                ->description(SetupGuide::help('Bila hosting bermasalah, backup di server ikut hilang. R2 gratis s/d 10 GB. 1) Create bucket (mis. mauku-backup). 2) Create API token: izin Object Read & Write, hanya bucket itu › salin 4 isian di bawah. Jangan kirim kunci ke chat siapa pun.', ['1. Buat bucket R2' => 'https://dash.cloudflare.com/?to=/:account/r2/new', '2. Buat token R2' => 'https://dash.cloudflare.com/?to=/:account/r2/api-tokens']))
                ->columns(2)->schema([
                    TextInput::make('backup_r2_account')->label('Account ID')->maxLength(200)
                        ->helperText('32 huruf/angka, atau tempel alamat https://….r2.cloudflarestorage.com'),
                    TextInput::make('backup_r2_bucket')->label('Nama bucket')->maxLength(63),
                    TextInput::make('backup_r2_key_id')->label('Access Key ID')->password()->revealable(),
                    TextInput::make('backup_r2_secret')->label('Secret Access Key')->password()->revealable(),
                    Select::make('backup_r2_every')->label('Kirim ke R2')->options(Backup::EVERY)->default(60)->required()->native(false),
                ]),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            View::make('filament.pages.backup'),
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label('Simpan kunci R2')->submit('save'),
                        Action::make('testR2')->label('Cek koneksi R2')->color('gray')->action(fn () => $this->testR2()),
                    ]),
                ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('backupNow')->label('Backup sekarang')->icon(Heroicon::OutlinedArrowDownTray)
                ->action(function () {
                    try {
                        $b = Backup::make('manual');
                    } catch (Throwable $e) {
                        Notification::make()->danger()->title('Backup gagal')->body($e->getMessage())->persistent()->send();

                        return;
                    }
                    Notification::make()->success()->title('Backup tersimpan di server')->body($b['name'])->send();
                    if (Backup::r2Ready()) {
                        try {
                            Backup::uploadR2($b['name']);
                            Notification::make()->success()->title('Salinan terkirim ke R2')->send();
                        } catch (Throwable $e) {
                            Notification::make()->warning()->title('Salinan ke R2 gagal')->body($e->getMessage())->persistent()->send();
                        }
                    }
                }),
        ];
    }

    public function save(): void
    {
        Setting::putMany($this->form->getState());
        Notification::make()->success()->title('Kunci R2 disimpan')->send();
    }

    public function testR2(): void
    {
        Setting::putMany($this->form->getState());
        try {
            Backup::testR2();
            Notification::make()->success()->title('R2 tersambung')->body('Kunci benar, backup otomatis akan dikirim ke R2.')->send();
        } catch (Throwable $e) {
            Notification::make()->danger()->title('R2 belum tersambung')->body($e->getMessage())->persistent()->send();
        }
    }

    public function download(string $name)
    {
        $file = Backup::path($name);
        abort_unless($file, 404);

        return response()->download($file, $name);
    }

    public function backups(): array
    {
        return Backup::list();
    }

    public function r2Status(): ?array
    {
        return Setting::get('backup_r2_last');
    }
}
