<?php

namespace App\Http\Middleware;

use App\Models\Employee;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ShowEmployeeProfilePreview
{
    /**
     * Serve a minimal branded preview card with OpenGraph metadata for logged-out
     * visitors and social link crawlers, while passing authenticated sessions to Livewire.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            return $next($request);
        }

        $routeEmployee = $request->route('employee');
        $employee = $routeEmployee instanceof Employee
            ? $routeEmployee
            : Employee::query()->where('employee_code', (string) $routeEmployee)->first();

        if (! $employee instanceof Employee) {
            abort(404);
        }

        if ($request->hasSession()) {
            $request->session()->put(
                'url.intended',
                route('employees.profile', ['employee' => $employee->employee_code]),
            );
        }

        return response()
            ->view('employees.profile-preview', [
                'meta' => $employee->profileShareMeta(publicMinimal: true),
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->header('Cache-Control', 'private, no-store, max-age=0');
    }
}
