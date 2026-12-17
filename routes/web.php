<?php

use App\Enums\VisitType;
use App\Http\Controllers\Backend\ArticleController as BackendArticleController;
use App\Http\Controllers\Backend\ClinicController;
use App\Http\Controllers\Backend\ContactDataController;
use App\Http\Controllers\Backend\DashboardController;
use App\Http\Controllers\Backend\DoctorBioController;
use App\Http\Controllers\Backend\FaqController;
use App\Http\Controllers\Backend\MessageController;
use App\Http\Controllers\Backend\PhotoController;
use App\Http\Controllers\Backend\ReviewController;
use App\Http\Controllers\Backend\RoleController;
use App\Http\Controllers\Backend\SeoController;
use App\Http\Controllers\Backend\ServiceController as BackendServiceController;
use App\Http\Controllers\Backend\SocialMediaController;
use App\Http\Controllers\Backend\UserController;
use App\Http\Controllers\Backend\VideoController;
use App\Http\Controllers\Desk\LoginController as DeskLoginController;
use App\Http\Controllers\Desk\PatientFileController;
use App\Http\Controllers\Desk\ReportExportController;
use App\Http\Controllers\Frontend\ArticleController;
use App\Http\Controllers\Frontend\PageViewDurationController;
use App\Http\Controllers\Frontend\RobotsController;
use App\Http\Controllers\Frontend\ServiceController;
use App\Http\Controllers\Frontend\SitemapController;
use App\Http\Middleware\RedirectAwayFromDeskDashboard;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Frontend
Route::permanentRedirect('/', '/ar');

Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/sitemap.xsl', [SitemapController::class, 'stylesheet'])->name('sitemap.stylesheet');
Route::get('/robots.txt', RobotsController::class)->name('robots');

// Search Console looks for this file inside a URL-prefix property such as /ar.
// The real file stays at the site root; /ar is a language prefix, not a directory.
Route::get('{locale}/google475a6887ed2488c8.html', function () {
    $file = public_path('google475a6887ed2488c8.html');
    abort_unless(is_file($file), 404);

    return response(file_get_contents($file), 200, [
        'Content-Type' => 'text/html; charset=UTF-8',
    ]);
})->where('locale', 'ar|en');

Route::post('/page-views/{pageView}/duration', PageViewDurationController::class)
    ->middleware('throttle:60,1')
    ->name('site.page-views.duration');

Route::prefix('{locale}')
    ->where(['locale' => 'ar|en'])
    ->middleware(['set-locale', 'record-page-view'])
    ->name('site.')
    ->group(function () {
        Route::view('/', 'frontend.home')->name('home');
        Route::view('/about', 'frontend.about')->name('about');
        Route::view('/services', 'frontend.services')->name('services');
        Route::view('/clinics', 'frontend.clinics')->name('clinics');
        Route::get('/services/{service}', [ServiceController::class, 'show'])
            ->where('service', '[a-z0-9\-]+')
            ->name('service');
        Route::view('/articles', 'frontend.articles')->name('articles');
        Route::get('/articles/{article}', [ArticleController::class, 'show'])
            ->where('article', '[a-z0-9\-]+')
            ->name('article');
        Route::view('/photos', 'frontend.photos')->name('photos');
        Route::view('/videos', 'frontend.videos')->name('videos');
        Route::view('/contact', 'frontend.contact')->name('contact');
        Route::view('/review', 'frontend.review')->name('review');
    });

// Clinic desk. Same web guard as the website admin, separate pages and permissions.
Route::prefix('desk')->name('desk.')->middleware('noindex')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [DeskLoginController::class, 'showLoginForm'])->name('login');
        Route::post('login', [DeskLoginController::class, 'login']);
    });

    Route::post('logout', [DeskLoginController::class, 'logout'])->middleware('auth')->name('logout');

    Route::middleware(['auth', 'can:desk.access'])->group(function () {
        Route::view('/', 'desk.dashboard')->middleware(RedirectAwayFromDeskDashboard::class)->name('home');
        Route::get('/bookings/{type?}', function (?string $type = null) {
            abort_if($type !== null && VisitType::tryFrom($type) === null, 404);

            return view('desk.bookings', [
                'type' => $type,
                'heading' => $type === null ? 'الحجوزات' : VisitType::from($type)->heading(),
            ]);
        })->name('bookings');
        Route::view('/patients', 'desk.patients')->name('patients');
        Route::view('/queue', 'desk.queue')->middleware('can:queue.view')->name('queue');
        Route::view('/doctor', 'desk.doctor')->middleware('can:queue.view')->name('doctor');
        Route::view('/reports', 'desk.reports')->middleware('can:reports.view')->name('reports');
        Route::get('/reports/export', ReportExportController::class)->middleware('can:reports.export')->name('reports.export');
        Route::view('/profile', 'desk.profile')->name('profile');
        Route::get('/patients/{patient}/files/{file}', PatientFileController::class)
            ->middleware('can:patient_files.manage')
            ->name('patient-files.show');
    });
});

// Backend
Route::prefix('backend')->name('backend.')->middleware('noindex')->group(function () {
    Auth::routes(['register' => false, 'reset' => false, 'verify' => false]);

    Route::group(['middleware' => ['auth', 'backend.access']], function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/bio', [DoctorBioController::class, 'edit'])->name('bio.edit');
        Route::get('/services', [BackendServiceController::class, 'index'])->name('services.index');
        Route::get('/services/create', [BackendServiceController::class, 'create'])->name('services.create');
        Route::get('/services/{service}/edit', [BackendServiceController::class, 'edit'])->name('services.edit');
        Route::get('/articles', [BackendArticleController::class, 'index'])->name('articles.index');
        Route::get('/articles/create', [BackendArticleController::class, 'create'])->name('articles.create');
        Route::get('/articles/{article}/edit', [BackendArticleController::class, 'edit'])->name('articles.edit');
        Route::get('/photos', [PhotoController::class, 'index'])->name('photos.index');
        Route::get('/photos/create', [PhotoController::class, 'create'])->name('photos.create');
        Route::get('/photos/{photo}/edit', [PhotoController::class, 'edit'])->name('photos.edit');
        Route::get('/videos', [VideoController::class, 'index'])->name('videos.index');
        Route::get('/videos/create', [VideoController::class, 'create'])->name('videos.create');
        Route::get('/videos/{video}/edit', [VideoController::class, 'edit'])->name('videos.edit');
        Route::get('/faqs', [FaqController::class, 'index'])->name('faqs.index');
        Route::get('/faqs/create', [FaqController::class, 'create'])->name('faqs.create');
        Route::get('/faqs/{faq}/edit', [FaqController::class, 'edit'])->name('faqs.edit');
        Route::get('/clinics', [ClinicController::class, 'index'])->name('clinics.index');
        Route::get('/clinics/create', [ClinicController::class, 'create'])->name('clinics.create');
        Route::get('/clinics/{clinic}/edit', [ClinicController::class, 'edit'])->name('clinics.edit');
        Route::get('/reviews', [ReviewController::class, 'index'])->name('reviews.index');
        Route::get('/reviews/{patientReview}', [ReviewController::class, 'show'])->name('reviews.show');
        Route::get('/messages', [MessageController::class, 'index'])->name('messages.index');
        Route::get('/messages/{contact}', [MessageController::class, 'show'])->name('messages.show');
        Route::get('/contacts', [ContactDataController::class, 'edit'])->name('contacts.edit');
        Route::get('/social', [SocialMediaController::class, 'edit'])->name('social.edit');
        Route::get('/seo', [SeoController::class, 'edit'])->name('seo.edit');
        Route::get('/users', [UserController::class, 'index'])->middleware('can:users.view')->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->middleware('can:users.create')->name('users.create');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->middleware('can:users.update')->name('users.edit');
        Route::get('/roles', [RoleController::class, 'index'])->middleware('can:roles.view')->name('roles.index');
    });
});
