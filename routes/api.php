<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\FamilyGroupController;
use App\Http\Controllers\Api\FamilyParticipantController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\RiskCheckController;
use App\Http\Controllers\Api\PublicInfoController;
use App\Http\Controllers\DisasterReportController;
use App\Http\Controllers\MapsController;
use App\Http\Controllers\Api\RegionalWeatherController;
use App\Http\Controllers\WeatherWarningController;
use App\Http\Controllers\Api\ManagedSafetyInfoController;
use App\Http\Controllers\Api\FloodDetectionController;
use App\Http\Controllers\Api\FloodNotificationController;
use App\Http\Middleware\VerifyFloodAiToken;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register'])
    ->middleware('throttle:auth-registration')
    ->name('api.register');
Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:auth-login')
    ->name('api.login');

// Stateless connectivity probe. No session, credentials or database access.
Route::get('/exhibition', function () {
    return response()->json([
        'service' => 'SiagaNow',
        'api' => '/api',
        'version' => 1,
        'message' => 'Koneksi SiagaNow berhasil.',
    ])->header('Cache-Control', 'no-store');
})->name('api.exhibition');

Route::get('/preparedness', \App\Services\ResidentGuides::class)->name('api.preparedness');
Route::get('/home', [PublicInfoController::class, 'home'])->name('api.home');
Route::get('/weather-regions', [RegionalWeatherController::class, 'index']);
Route::post('/weather-local', [RegionalWeatherController::class, 'forecast']);
Route::get('/weather-forecast', [PublicInfoController::class, 'weather'])->name('api.weather-forecast');
Route::get('/news', [PublicInfoController::class, 'news'])->name('api.news');
Route::get('/hazard-zones', [MapsController::class, 'hazards'])->name('api.hazard-zones');
Route::get('/shelters', [MapsController::class, 'search'])->name('api.shelters.search');
Route::get('/weather-warning', [WeatherWarningController::class, 'check'])
    ->name('api.weather-warning.check');
Route::get('/managed-alerts', [ManagedSafetyInfoController::class, 'alerts'])->name('api.managed-alerts');
Route::get('/affected-roads', [ManagedSafetyInfoController::class, 'roads'])->name('api.affected-roads');
Route::get('/flood-detections', [FloodDetectionController::class, 'index'])
    ->middleware(['auth:sanctum', 'active.account', 'admin.permission:ai.manage'])
    ->name('api.flood-detections');
Route::post('/ai/detections', [FloodDetectionController::class, 'store'])
    ->middleware([VerifyFloodAiToken::class, 'throttle:60,1'])
    ->name('api.ai.detections.store');

Route::middleware(['auth:sanctum', 'abilities:mobile', 'active.account'])->group(function () {
    Route::get('/report-notifications', [\App\Http\Controllers\Api\ReportNotificationController::class, 'index']);
    Route::post('/report-notifications/{notice}/read', [\App\Http\Controllers\Api\ReportNotificationController::class, 'markRead'])
        ->whereNumber('notice');
    Route::get('/flood-notifications', [FloodNotificationController::class, 'index'])->name('api.flood-notifications.index');
    Route::post('/flood-notifications/{event}/read', [FloodNotificationController::class, 'markRead'])->name('api.flood-notifications.read');
    Route::get('/user', [AuthController::class, 'me'])->name('api.user');
    Route::post('/profile', [ProfileController::class, 'update'])
        ->middleware('throttle:12,1')->name('api.profile.update');
    Route::get('/profile/avatar', [ProfileController::class, 'avatar'])->name('api.profile.avatar');
    Route::post('/logout', [AuthController::class, 'logout'])->name('api.logout');
    Route::get('/reports', [DisasterReportController::class, 'apiIndex'])
        ->name('api.reports.index');
    Route::get('/reports/{report}', [DisasterReportController::class, 'apiDetail'])->whereNumber('report')->name('api.reports.detail');
    Route::post('/reports', [DisasterReportController::class, 'store'])
        ->name('api.reports.store');
    Route::get('/risk-assessments', [RiskCheckController::class, 'indexMobile'])
        ->name('api.risk-assessments.index');
    Route::post('/risk-assessments', [RiskCheckController::class, 'store'])
        ->name('api.risk-assessments.store');

    Route::get('/family-groups', [FamilyGroupController::class, 'index'])
        ->name('api.family-groups.index');
    Route::post('/family-groups', [FamilyGroupController::class, 'store'])
        ->name('api.family-groups.store');
    Route::get('/family-groups/{familyGroup}', [FamilyGroupController::class, 'show'])
        ->name('api.family-groups.show');
    Route::put('/family-groups/{familyGroup}', [FamilyGroupController::class, 'update'])
        ->name('api.family-groups.update');
    Route::delete('/family-groups/{familyGroup}', [FamilyGroupController::class, 'destroy'])
        ->name('api.family-groups.destroy');
    Route::put('/family-groups/{familyGroup}/meeting-point', [FamilyGroupController::class, 'meetingPoint'])
        ->name('api.family-groups.meeting-point');
    Route::post('/family-groups/{familyGroup}/transfer', [FamilyGroupController::class, 'transfer'])
        ->name('api.family-groups.transfer');
    Route::post('/family-groups/{familyGroup}/leave', [FamilyGroupController::class, 'leave'])
        ->name('api.family-groups.leave');
    Route::post('/family-groups/{familyGroup}/members', [FamilyGroupController::class, 'storeMember'])
        ->name('api.family-groups.members.store');
    Route::put('/family-groups/{familyGroup}/members/{member}', [FamilyGroupController::class, 'updateMember'])
        ->name('api.family-groups.members.update');
    Route::delete('/family-groups/{familyGroup}/members/{member}', [FamilyGroupController::class, 'destroyMember'])
        ->name('api.family-groups.members.destroy');
    Route::post('/family-groups/{familyGroup}/members/{member}/invitation', [FamilyGroupController::class, 'createInvitation'])
        ->name('api.family-groups.members.invitation');
    Route::post('/family-invitations/accept', [FamilyGroupController::class, 'acceptInvitation'])
        ->name('api.family-invitations.accept');
    Route::get('/family-memberships', [FamilyGroupController::class, 'memberships'])
        ->name('api.family-memberships.index');
    Route::get('/family-groups/{familyGroup}/check-ins', [FamilyGroupController::class, 'checkIns'])
        ->name('api.family-groups.check-ins');
    Route::post('/family-members/{member}/check-in', [FamilyGroupController::class, 'checkIn'])
        ->name('api.family-members.check-in');
    Route::put('/family-example/safety', [FamilyParticipantController::class, 'example']);
    Route::prefix('family-groups/{familyGroup}/participants/{participant}')->group(function () {
        Route::put('safety', [FamilyParticipantController::class, 'safety']);
        Route::put('sharing', [FamilyParticipantController::class, 'sharing']);
        Route::get('contact', [FamilyParticipantController::class, 'contact']);
    });
    Route::patch('/family-members/{member}/reminders', [FamilyGroupController::class, 'updateReminder'])
        ->name('api.family-members.reminders');
});
