<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\Employee;
use App\Models\User;
use App\Support\Access;
use App\Support\RoleGate;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;

/** Akun login & peran (khusus owner). Sandi diisi owner sendiri di form ini; tidak pernah ditampilkan. */
class UserResource extends Resource
{
    // Tampil lewat sub menu Pengaturan (App\Support\SettingsMenu)
    protected static bool $shouldRegisterNavigation = false;

    use RoleGate;

    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserCircle;

    protected static ?string $modelLabel = 'akun';

    protected static ?string $pluralModelLabel = 'Akun login';

    protected static ?string $navigationLabel = 'Akun login & peran';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?string $slug = 'akun-login';

    protected static ?int $navigationSort = 30;

    public static function prepare(array $data): array
    {
        if (blank($data['email'] ?? null)) {
            $data['email'] = 'hp'.preg_replace('/\D/', '', (string) $data['phone']).'@staf.mauku';
        }

        return $data;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Text::make('Owner = semua menu. Admin = semua kecuali menu ini. Kasir = kasir, nota, booking, pelanggan, voucher. Salon = booking, jadwal, pelanggan. Terapis = absen & komisi sendiri. Semua peran bisa "Absen saya" bila akunnya dihubungkan ke data karyawan.')->columnSpanFull(),
            TextInput::make('name')->label('Nama')->required()->maxLength(80),
            Select::make('role')->label('Peran')->options(Access::ROLES)->default('kasir')->required()->native(false)
                ->disabled(fn (?User $record) => $record?->id === auth()->id())->helperText(fn (?User $record) => $record?->id === auth()->id() ? 'Peran akun sendiri tidak bisa diubah.' : null),
            TextInput::make('phone')->label('No. HP (untuk masuk)')->tel()->maxLength(20)
                ->unique(ignoreRecord: true)->requiredWithout('email')->helperText('Karyawan masuk dengan no. HP + sandi.'),
            TextInput::make('email')->label('Email (boleh kosong)')->email()->maxLength(120)->unique(ignoreRecord: true),
            Select::make('employee_id')->label('Data karyawan (untuk absen)')->native(false)->searchable()
                ->options(fn () => Employee::where('active', true)->orderBy('name')->pluck('name', 'id'))
                ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $r) => $r->whereNotNull('employee_id')),
            Toggle::make('active')->label('Akun aktif')->default(true)->inline(false)->disabled(fn (?User $record) => $record?->id === auth()->id()),
            TextInput::make('password')->label(fn (string $operation) => $operation === 'create' ? 'Sandi' : 'Sandi baru (kosongkan bila tidak diganti)')
                ->password()->revealable()->minLength(8)->required(fn (string $operation) => $operation === 'create')
                ->dehydrated(fn ($state) => filled($state))->autocomplete('new-password'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label('Nama')->weight('bold')->searchable()->description(fn (User $r) => $r->phone ?: $r->email),
                TextColumn::make('role')->label('Peran')->badge()->formatStateUsing(fn ($state) => Access::ROLES[$state] ?? $state)
                    ->color(fn ($state) => match ($state) {
                        'owner' => 'success', 'admin' => 'info', 'kasir' => 'warning', default => 'gray'
                    }),
                TextColumn::make('employee.name')->label('Karyawan')->placeholder('–'),
                ToggleColumn::make('active')->label('Aktif')->disabled(fn (User $r) => $r->id === auth()->id()),
            ])
            ->recordActions([
                EditAction::make()->mutateDataUsing(fn (array $data) => self::prepare($data)),
                Action::make('resetMfa')->label('Reset login 2 langkah')->icon(Heroicon::OutlinedShieldExclamation)->color('warning')
                    ->visible(fn (User $r) => $r->id !== auth()->id() && filled($r->app_authentication_secret))
                    ->requiresConfirmation()->modalHeading('Reset login 2 langkah?')
                    ->modalDescription('Pakai bila HP orang ini hilang / ganti HP. Saat login berikutnya ia diminta memasang aplikasi authenticator lagi.')
                    ->action(fn (User $r) => $r->forceFill(['app_authentication_secret' => null, 'app_authentication_recovery_codes' => null])->save()),
                DeleteAction::make()->hidden(fn (User $r) => $r->id === auth()->id()),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageUsers::route('/')];
    }
}
