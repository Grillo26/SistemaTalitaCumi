<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// Compatibilidad con los enlaces del tema original.
Route::redirect('/signin', '/login');
Route::redirect('/signup', '/register');

/*
|--------------------------------------------------------------------------
| Standalone theme pages
|--------------------------------------------------------------------------
| These pages bring their own full-width layout (auth, errors, etc.).
|--------------------------------------------------------------------------
*/

$standalonePages = [
    'components/auth-layout' => 'components-showcase/auth-layout-demo/AuthLayoutDemo',
    'error-404' => 'other-page/not-found/NotFound',
    'error-500' => 'other-page/error-500/Error500',
    'error-503' => 'other-page/error-503/Error503',
    'coming-soon' => 'other-page/coming-soon/ComingSoon',
    'maintenance' => 'other-page/maintenance/Maintenance',
    'success' => 'other-page/success/Success',
    'reset-password' => 'auth-pages/reset-password/ResetPassword',
    'two-step-verification' => 'auth-pages/two-step-verification/TwoStepVerification',
];

foreach ($standalonePages as $uri => $component) {
    Route::inertia('/'.$uri, $component, [
        'title' => Str::headline(class_basename($component)),
    ])->name('theme.'.str_replace(['/', '-'], '.', $uri));
}

/*
|--------------------------------------------------------------------------
| Application pages
|--------------------------------------------------------------------------
| All demo pages of the TailAdmin theme are kept behind the auth guard as
| a UI reference while the real modules are implemented.
|--------------------------------------------------------------------------
*/

$applicationPages = [
    '' => 'dashboard/ecommerce/Ecommerce',
    'calendar' => 'calendar/Calendar',
    'profile' => 'profile/Profile',
    'form-elements' => 'forms/form-elements/FormElements',
    'basic-tables' => 'tables/basic-tables/BasicTables',
    'blank' => 'blank/Blank',
    'invoice' => 'ecommerce/invoice/Invoice',
    'line-chart' => 'charts/line-chart/LineChart',
    'bar-chart' => 'charts/bar-chart/BarChart',
    'alerts' => 'ui-elements/alerts/Alerts',
    'avatars' => 'ui-elements/avatars/Avatars',
    'badge' => 'ui-elements/badge/Badge',
    'buttons' => 'ui-elements/buttons/Buttons',
    'images' => 'ui-elements/images/Images',
    'videos' => 'ui-elements/videos/Videos',
    'components' => 'components-showcase/ComponentsShowcase',
    'faqs' => 'faqs/Faqs',
    'pricing-tables' => 'pricing-tables/PricingTables',
    'progressbar' => 'ui-elements/progressbar/Progressbar',
    'lists' => 'ui-elements/lists/Lists',
    'pagination' => 'ui-elements/pagination/Pagination',
    'tabs' => 'ui-elements/tabs/Tabs',
    'breadcrumb' => 'ui-elements/breadcrumb/Breadcrumb',
    'cards' => 'ui-elements/cards/Cards',
    'carousel' => 'ui-elements/carousel/Carousel',
    'dropdowns' => 'ui-elements/dropdowns/Dropdowns',
    'modals' => 'ui-elements/modals/Modals',
    'popovers' => 'ui-elements/popovers/Popovers',
    'data-tables' => 'tables/data-tables/DataTables',
    'pie-chart' => 'charts/pie-chart/PieChart',
    'file-manager' => 'file-manager/FileManager',
    'task-list' => 'task/task-list/TaskList',
    'task-kanban' => 'task/task-kanban/TaskKanban',
    'analytics' => 'dashboard/analytics/Analytics',
    'marketing' => 'dashboard/marketing/Marketing',
    'stocks' => 'dashboard/stocks/Stocks',
    'saas' => 'dashboard/saas/Saas',
];

Route::middleware('auth')->group(function () use ($applicationPages) {
    foreach ($applicationPages as $uri => $component) {
        $route = Route::inertia('/'.$uri, $component, [
            'title' => Str::headline(class_basename($component)),
        ]);

        if ($uri === '') {
            $route->name('dashboard');
        }
    }
});

/*
|--------------------------------------------------------------------------
| Fallback
|--------------------------------------------------------------------------
*/

Route::fallback(function () {
    return Inertia::render('other-page/not-found/NotFound', [
        'title' => 'Página no encontrada',
    ])->toResponse(request())->setStatusCode(404);
});
