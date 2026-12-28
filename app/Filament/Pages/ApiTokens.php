<?php

namespace App\Filament\Pages;

use App\Models\User;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\PersonalAccessToken;
use UnitEnum;

class ApiTokens extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::Key;

    protected static string|UnitEnum|null $navigationGroup = 'System Settings';

    protected static ?string $navigationLabel = 'API Tokens';

    protected static ?string $title = 'API Access Tokens';

    protected static ?string $slug = 'system-settings/api-tokens';

    protected static ?int $navigationSort = 96;

    protected string $view = 'filament.pages.api-tokens';

    public string $tokenName = '';

    public string $tokenScope = 'employees:read';

    public ?string $plainTextToken = null;

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->isSuperAdmin();
    }

    public function getHeading(): string
    {
        return 'REST API Access Tokens';
    }

    public function getSubheading(): ?string
    {
        return 'Create and revoke Sanctum Bearer tokens for authenticated REST API integrations.';
    }

    public function createToken(): void
    {
        abort_unless(static::canAccess(), 403);

        $this->validate([
            'tokenName' => ['required', 'string', 'min:2', 'max:80'],
            'tokenScope' => ['required', 'string', 'in:employees:read,*'],
        ]);

        $user = Auth::user();
        if (! $user instanceof User) {
            return;
        }

        $abilities = $this->tokenScope === '*' ? ['*'] : ['employees:read'];
        $token = $user->createToken(trim($this->tokenName), $abilities);

        $this->plainTextToken = $token->plainTextToken;
        $this->tokenName = '';

        Notification::make()
            ->success()
            ->title('API Token Created')
            ->body('Copy your token now — it will not be shown again in plain text.')
            ->send();
    }

    public function revokeToken(int $tokenId): void
    {
        abort_unless(static::canAccess(), 403);

        $user = Auth::user();
        if (! $user instanceof User) {
            return;
        }

        $user->tokens()->where('id', $tokenId)->delete();

        Notification::make()
            ->success()
            ->title('API Token Revoked')
            ->send();
    }

    public function dismissPlainToken(): void
    {
        $this->plainTextToken = null;
    }

    /**
     * @return Collection<int, PersonalAccessToken>
     */
    public function getTokensProperty()
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return collect();
        }

        return $user->tokens()->latest()->get();
    }
}
