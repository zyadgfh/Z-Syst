<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

class DemoMode
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (config('app.demo_mode')) {
            $disabledRoutes = [
                'admin.users.delete-all',
                'admin.users.bulk-change-status',
                'admin.system-settings.store',
                'admin.system-settings.update',
            ];

            $except_role = ['superadmin', 'admin', 'user'];
            $except_email = ['superadmin@superadmin.com', 'admin@admin.com', 'user@user.com'];
            $response = response()->json(['message' => 'This action is disabled in demo mode.'], 403);
            $routeName = Route::currentRouteName();

            if (in_array($routeName, $disabledRoutes, true)) {
                return $response;
            } elseif (in_array($routeName, ['admin.profiles.update', 'admin.users.update', 'admin.users.destroy'], true)) {
                $profileParam = $request->route('profile');
                $userParam = $profileParam ?? $request->route('user');

                $user = null;
                if ($userParam instanceof User) {
                    $user = $userParam;
                } elseif (is_string($userParam) || is_int($userParam)) {
                    $user = User::find($userParam);
                }

                if ($user && in_array($user->email, $except_email, true)) {
                    return $response;
                }
            } elseif ($routeName === 'admin.roles.update') {
                $roleParam = $request->route('role');
                $roleName = is_object($roleParam) ? ($roleParam->name ?? null) : (is_string($roleParam) ? $roleParam : null);

                if ($roleName !== null && in_array($roleName, $except_role, true)) {
                    return $response;
                }
            }
        }

        return $next($request);
    }
}
