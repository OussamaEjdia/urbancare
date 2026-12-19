<?php

use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\AnalyticsController as AdminAnalyticsController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DepartmentController as AdminDepartmentController;
use App\Http\Controllers\Admin\ExportController as AdminExportController;
use App\Http\Controllers\Admin\LocationController as AdminLocationController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\SettingController as AdminSettingController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Agent\DashboardController as AgentDashboardController;
use App\Http\Controllers\Agent\ReportController as AgentReportController;
use App\Http\Controllers\Api\GeocodingController;
use App\Http\Controllers\Api\MapController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Citizen\DashboardController as CitizenDashboardController;
use App\Http\Controllers\Citizen\ReportController as CitizenReportController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\ReactionController;
use App\Http\Controllers\AgentRatingController;
use App\Http\Controllers\PublicAgentController;
use App\Http\Controllers\ProfilePhotoController;
use App\Http\Controllers\Admin\AgentRatingController as AdminAgentRatingController;
use App\Http\Controllers\ReportImageController;
use Illuminate\Support\Facades\Route;

// Public pages
Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/a-propos', [PublicController::class, 'about'])->name('public.about');
Route::get('/carte', [PublicController::class, 'map'])->name('public.map');
Route::get('/signalements', [PublicController::class, 'reports'])->name('public.reports.index');
Route::get('/signalements/{report}', [PublicController::class, 'showReport'])->name('public.reports.show');
Route::get('/agents/{user}', [PublicAgentController::class, 'show'])->name('public.agents.show');
Route::get('/medias/profils/{user}', [ProfilePhotoController::class, 'show'])->name('profiles.photo');
Route::get('/langue/{locale}', [PublicController::class, 'switchLocale'])->name('locale.switch');

// Secure report image streaming
Route::get('/medias/signalements/{reportImage}', [ReportImageController::class, 'show'])->name('reports.images.show');

// Dynamic JSON endpoints for Leaflet map & geocoding
Route::prefix('api')->group(function () {
    Route::get('/map/reports', [MapController::class, 'reports'])->name('api.map.reports');
    Route::get('/map/reports/{report}', [MapController::class, 'report'])->name('api.map.reports.show');
    Route::get('/map/neighborhoods/{neighborhood}/analytics', [MapController::class, 'neighborhoodAnalytics'])->name('api.map.neighborhoods.analytics');
    Route::get('/map/predictions', [MapController::class, 'predictions'])->name('api.map.predictions');
    Route::get('/map/agent/route-stops', [MapController::class, 'agentRouteStops'])->name('api.map.agent.route-stops');
    Route::get('/locations/neighborhoods', [MapController::class, 'neighborhoods'])->name('api.locations.neighborhoods');
    Route::middleware('throttle:geocoding')->group(function () {
        Route::get('/geocode/search', [GeocodingController::class, 'search'])->name('api.geocode.search');
        Route::get('/geocode/reverse', [GeocodingController::class, 'reverse'])->name('api.geocode.reverse');
    });
});

// Guest authentication routes
Route::middleware('guest')->group(function () {
    Route::get('/connexion', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/connexion', [LoginController::class, 'login'])->middleware('throttle:login');

    Route::get('/inscription', [RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/inscription', [RegisterController::class, 'register'])->middleware('throttle:register');

    Route::get('/mot-de-passe-oublie', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('/mot-de-passe-oublie', [ForgotPasswordController::class, 'sendResetLinkEmail'])
        ->middleware('throttle:password-reset')
        ->name('password.email');

    Route::get('/reinitialiser-mot-de-passe/{token}', [ResetPasswordController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reinitialiser-mot-de-passe', [ResetPasswordController::class, 'reset'])
        ->middleware('throttle:password-reset')
        ->name('password.update');
});

// Authenticated shared routes
Route::middleware(['auth', 'active.user'])->group(function () {
    Route::post('/reactions', [ReactionController::class, 'store'])->name('reactions.store');
    Route::post('/signalements/{report}/commentaires', [PublicController::class, 'storeComment'])
        ->name('public.reports.comments.store');
    Route::post('/deconnexion', [LoginController::class, 'logout'])->name('logout');

    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/mot-de-passe', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::post('/profil/photo', [ProfilePhotoController::class, 'store'])->name('profile.photo');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/tout-lire', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::post('/notifications/{id}/lire', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::get('/notifications/{id}/ouvrir', [NotificationController::class, 'open'])->name('notifications.open');
});

// Citizen (Déclarant) space
Route::middleware(['auth', 'active.user', 'role:declarant,agent,admin'])->prefix('citoyen')->name('citizen.')->group(function () {
    Route::get('/tableau-de-bord', [CitizenDashboardController::class, 'index'])->name('dashboard');
    Route::get('/mes-signalements', [CitizenReportController::class, 'index'])->name('reports.index');
    Route::get('/signaler', [CitizenReportController::class, 'create'])->name('reports.create');
    Route::post('/signaler', [CitizenReportController::class, 'store'])
        ->middleware('throttle:report-submission')
        ->name('reports.store');
    Route::get('/mes-signalements/{report}', [CitizenReportController::class, 'show'])->name('reports.show');
    Route::get('/mes-signalements/{report}/modifier', [CitizenReportController::class, 'edit'])->name('reports.edit');
    Route::put('/mes-signalements/{report}', [CitizenReportController::class, 'update'])->name('reports.update');
    Route::post('/mes-signalements/{report}/commentaires', [CitizenReportController::class, 'storeComment'])->name('reports.comments.store');
    Route::post('/mes-signalements/{report}/evaluation', [AgentRatingController::class, 'store'])->name('reports.rating.store');
});

// Agent municipal space
Route::middleware(['auth', 'active.user', 'role:agent'])->prefix('agent')->name('agent.')->group(function () {
    Route::get('/tableau-de-bord', [AgentDashboardController::class, 'index'])->name('dashboard');
    Route::get('/signalements', [AgentReportController::class, 'index'])->name('reports.index');
    Route::get('/historique', [AgentReportController::class, 'history'])->name('reports.history');
    Route::get('/signalements/{report}', [AgentReportController::class, 'show'])->name('reports.show');
    Route::post('/signalements/{report}/demarrer', [AgentReportController::class, 'start'])->name('reports.start');
    Route::post('/signalements/{report}/photos-resolution', [AgentReportController::class, 'uploadResolutionImages'])->name('reports.resolution-images');
    Route::post('/signalements/{report}/resoudre', [AgentReportController::class, 'resolve'])->name('reports.resolve');
    Route::post('/signalements/{report}/commentaires', [AgentReportController::class, 'storeComment'])->name('reports.comments.store');
});

// Administrator space
Route::middleware(['auth', 'active.user', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/tableau-de-bord', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/tableau-de-bord/analytiques', AdminAnalyticsController::class)->name('analytics.data');
    Route::get('/evaluations', [AdminAgentRatingController::class, 'index'])->name('ratings.index');
    Route::patch('/evaluations/{rating}', [AdminAgentRatingController::class, 'moderate'])->name('ratings.moderate');

    Route::get('/carte', [AdminReportController::class, 'map'])->name('reports.map');
    Route::get('/signalements', [AdminReportController::class, 'index'])->name('reports.index');
    Route::get('/signalements/{report}', [AdminReportController::class, 'show'])->name('reports.show');
    Route::post('/signalements/{report}/photos/{reportImage}/visibilite', [AdminReportController::class, 'photoVisibility'])->name('reports.photos.visibility');
    Route::post('/signalements/{report}/valider', [AdminReportController::class, 'validateReport'])->name('reports.validate');
    Route::post('/signalements/{report}/rejeter', [AdminReportController::class, 'reject'])->name('reports.reject');
    Route::post('/signalements/{report}/affecter', [AdminReportController::class, 'assign'])->name('reports.assign');
    Route::post('/signalements/{report}/demarrer', [AdminReportController::class, 'start'])->name('reports.start');
    Route::post('/signalements/{report}/resoudre', [AdminReportController::class, 'resolve'])->name('reports.resolve');
    Route::post('/signalements/{report}/commentaires', [AdminReportController::class, 'storeComment'])->name('reports.comments.store');

    Route::get('/utilisateurs', [AdminUserController::class, 'index'])->name('users.index');
    Route::get('/utilisateurs/creer', [AdminUserController::class, 'create'])->name('users.create');
    Route::post('/utilisateurs', [AdminUserController::class, 'store'])->name('users.store');
    Route::get('/utilisateurs/{user}/modifier', [AdminUserController::class, 'edit'])->name('users.edit');
    Route::put('/utilisateurs/{user}', [AdminUserController::class, 'update'])->name('users.update');
    Route::post('/utilisateurs/{user}/statut', [AdminUserController::class, 'toggleActive'])->name('users.toggle-active');

    Route::get('/services', [AdminDepartmentController::class, 'index'])->name('departments.index');
    Route::post('/services', [AdminDepartmentController::class, 'store'])->name('departments.store');
    Route::put('/services/{department}', [AdminDepartmentController::class, 'update'])->name('departments.update');

    Route::get('/categories', [AdminCategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [AdminCategoryController::class, 'store'])->name('categories.store');
    Route::put('/categories/{category}', [AdminCategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [AdminCategoryController::class, 'destroy'])->name('categories.destroy');

    Route::get('/territoires', [AdminLocationController::class, 'index'])->name('locations.index');
    Route::post('/territoires/villes', [AdminLocationController::class, 'storeCity'])->name('locations.cities.store');
    Route::put('/territoires/villes/{city}', [AdminLocationController::class, 'updateCity'])->name('locations.cities.update');
    Route::post('/territoires/quartiers', [AdminLocationController::class, 'storeNeighborhood'])->name('locations.neighborhoods.store');
    Route::put('/territoires/quartiers/{neighborhood}', [AdminLocationController::class, 'updateNeighborhood'])->name('locations.neighborhoods.update');

    Route::get('/exports', [AdminExportController::class, 'index'])->name('exports.index');
    Route::get('/exports/csv', [AdminExportController::class, 'csv'])->name('exports.csv');
    Route::get('/exports/pdf', [AdminExportController::class, 'pdf'])->name('exports.pdf');

    Route::get('/parametres', [AdminSettingController::class, 'index'])->name('settings.index');
    Route::put('/parametres', [AdminSettingController::class, 'update'])->name('settings.update');
});
