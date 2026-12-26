<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Per-user admin theme.
 *
 * Presentation only, so it needs no permission: any signed-in member of staff
 * may pick the skin they read the panel in. The value lives on app_users.theme
 * (not a cookie) so it follows the user to every device and every screen, and
 * so an unauthenticated page always renders the default.
 */
class ThemeController extends Controller
{
    public function update(Request $request)
    {
        $themes = array_keys((array) config('themes.themes', []));

        $data = $request->validate([
            'theme' => ['required', 'string', Rule::in($themes)],
        ]);

        $user = $request->user();
        $user->theme = $data['theme'];
        $user->save();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('Theme updated successfully'),
                'theme' => $data['theme'],
            ]);
        }

        return back()->with('message', __('Theme updated successfully'));
    }
}
