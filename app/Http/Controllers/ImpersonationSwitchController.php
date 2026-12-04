<?php

namespace App\Http\Controllers;

use App\Models\User;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Dashboard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use STS\FilamentImpersonate\Facades\Impersonation;
use STS\FilamentImpersonate\ImpersonateManager;

class ImpersonationSwitchController extends Controller
{
    /**
     * Determine whether the underlying impersonator account is allowed to impersonate users.
     */
    public static function impersonatorCanSwitch(?User $impersonator): bool
    {
        if (! $impersonator || ! (bool) ($impersonator->is_active ?? true)) {
            return false;
        }

        return $impersonator->isSuperAdmin()
            || Gate::forUser($impersonator)->allows('Impersonate:User');
    }

    /**
     * Resolve and authorize the real impersonator behind the active impersonation session.
     */
    protected function resolveAuthorizedImpersonator(): User
    {
        if (! Impersonation::isImpersonating()) {
            abort(403, 'Not currently impersonating.');
        }

        $impersonator = Impersonation::getImpersonator();

        if (! $impersonator instanceof User || ! static::impersonatorCanSwitch($impersonator)) {
            abort(403, 'You are not authorized to switch impersonated users.');
        }

        return $impersonator;
    }

    /**
     * Search active users available to switch impersonation to.
     */
    public function users(Request $request): JsonResponse
    {
        $impersonator = $this->resolveAuthorizedImpersonator();

        $search = trim((string) $request->query('q', ''));
        $excludeIds = array_values(array_unique(array_filter([
            (int) $impersonator->getKey(),
            (int) (Auth::id() ?? 0),
        ])));

        $baseQuery = User::query()
            ->with('roles:id,name')
            ->where('is_active', true)
            ->whereNotIn('id', $excludeIds)
            ->when($search !== '', function ($query) use ($search): void {
                $term = '%'.$search.'%';
                $query->where(function ($sub) use ($term): void {
                    $sub->where('name', 'like', $term)
                        ->orWhere('email', 'like', $term)
                        ->orWhere('username', 'like', $term)
                        ->orWhereHas('roles', fn ($roleQuery) => $roleQuery->where('name', 'like', $term));
                });
            });

        $totalMatching = (clone $baseQuery)->count();

        $users = $baseQuery
            ->orderBy('name')
            ->limit(40)
            ->get(['id', 'name', 'username', 'email', 'avatar_url'])
            ->map(function (User $user): array {
                return [
                    'id' => (int) $user->id,
                    'name' => (string) $user->name,
                    'meta' => (string) ($user->email ?: $user->username ?: ''),
                    'avatar' => $user->avatar_url
                        ? Storage::disk('public')->url($user->avatar_url)
                        : $user->getDefaultAvatarDataUri(),
                    'roles' => $user->roles->pluck('name')->values()->all(),
                ];
            })
            ->values()
            ->all();

        return response()->json([
            'users' => $users,
            'total_matching' => $totalMatching,
        ]);
    }

    /**
     * Switch the current impersonation session directly to another user while preserving the original impersonator.
     */
    public function switch(Request $request): RedirectResponse
    {
        $impersonator = $this->resolveAuthorizedImpersonator();

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $targetId = (int) $validated['user_id'];
        $dashboardUrl = Dashboard::getUrl(panel: 'kamkaj');

        if ($targetId === (int) $impersonator->getKey()) {
            Impersonation::leave();

            return redirect()->to(session()->pull('impersonate.back_to') ?? $dashboardUrl);
        }

        if ($targetId === (int) (Auth::id() ?? 0)) {
            return redirect()->to($dashboardUrl);
        }

        $target = User::query()
            ->where('is_active', true)
            ->find($targetId);

        if (! $target) {
            Notification::make()
                ->title('Unable to Switch User')
                ->body('The selected account is inactive or unavailable.')
                ->danger()
                ->send();

            return redirect()->back();
        }

        if (method_exists($target, 'canBeImpersonated') && ! $target->canBeImpersonated()) {
            Notification::make()
                ->title('Unable to Switch User')
                ->body('This user account cannot be impersonated.')
                ->danger()
                ->send();

            return redirect()->back();
        }

        $guard = Impersonation::getImpersonatorGuardUsingName()
            ?: Filament::getPanel('kamkaj')->getAuthGuard()
            ?: 'web';
        $backTo = session('impersonate.back_to');
        $savedRemember = session(ImpersonateManager::REMEMBER_PREFIX);

        if (! Impersonation::leave()) {
            abort(403, 'Unable to reset active impersonation session.');
        }

        if ($backTo) {
            session()->put('impersonate.back_to', $backTo);
        }
        session()->put('impersonate.guard', $guard);

        if (! Impersonation::enter($impersonator, $target, $guard)) {
            Notification::make()
                ->title('Switch Failed')
                ->body('Returned to your original account because switching could not complete.')
                ->danger()
                ->send();

            return redirect()->to($dashboardUrl);
        }

        if (is_array($savedRemember) && count($savedRemember) === 2) {
            session()->put(ImpersonateManager::REMEMBER_PREFIX, $savedRemember);
            Cookie::unqueue($savedRemember[0]);
        }

        return redirect()->to($dashboardUrl);
    }
}
