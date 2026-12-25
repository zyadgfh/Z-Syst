<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use Modules\Landing\App\Http\Controllers\Web;

// The public home page is routes/web.php (web.landing). It owns the `/` path and
// the `home` route name, so this module no longer registers a second one.
Route::get('/about-us', [Web\AboutController::class, 'index'])->name('about.index');
Route::get('/terms-conditions', [Web\TermServiceController::class, 'index'])->name('term.index');
Route::get('/privacy-policy', [Web\PolicyController::class, 'index'])->name('policy.index');
Route::get('/contact-us', [Web\ContactController::class, 'index'])->name('contact.index');
Route::post('/contact/store', [Web\ContactController::class, 'store'])->name('contact.store');
Route::resource('blogs', Web\BlogController::class)->only('index', 'show', 'store');
Route::get('/plans', [Web\PlanController::class, 'index'])->name('plan.index');
Route::get('/filter-blogs-by-tag', [Web\BlogController::class, 'filterBlogsByTag'])->name('frontend.tag.filter');

// Development helpers - only available outside production to prevent
// unauthenticated cache clearing / migrations on live environments.
if (app()->environment('local', 'testing', 'development')) {
    Route::get('/cache-clear', function () {
        Artisan::call('cache:clear');

        return back()->with('success', __('Cache has been cleared.'));
    });

    Route::get('/publish', function () {
        Artisan::call('cache:clear');
        Artisan::call('module:migrate Landing');
        Artisan::call('module:seed Landing');
        Artisan::call('module:publish Landing');

        return 'success';
    });

    Route::get('/reset', function () {
        Artisan::call('cache:clear');
        Artisan::call('migrate:fresh --seed');

        return back()->with('success', __('Restart.'));
    });
}
