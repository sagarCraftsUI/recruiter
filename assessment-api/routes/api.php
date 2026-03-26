<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AssessmentController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\InvitationController;
use App\Http\Controllers\Api\OrganizationController;
use App\Http\Controllers\Api\PermissionController;
use App\Http\Controllers\Api\QuestionController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\TestController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    // Public branding (sidebar logo/name — no auth required)
    Route::get('/branding', [OrganizationController::class, 'branding']);

    Route::prefix('auth')->group(function (): void {
        Route::post('/send-otp', [AuthController::class, 'sendOtp']);
        Route::post('/verify-otp', [AuthController::class, 'verifyOtp']);
        Route::post('/magic-link', [AuthController::class, 'createMagicLink']);
        Route::get('/magic-link/{token}', [AuthController::class, 'consumeMagicLink']);

        Route::middleware('auth:sanctum')->group(function (): void {
            Route::get('/me', [AuthController::class, 'me']);
            Route::post('/logout', [AuthController::class, 'logout']);
        });
    });

    Route::post('/assessment/start', [AssessmentController::class, 'start']);
    Route::post('/assessment/autosave', [AssessmentController::class, 'autosave']);
    Route::post('/assessment/submit', [AssessmentController::class, 'submit']);

    Route::middleware(['auth:sanctum'])->group(function (): void {
        Route::get('/dashboard/stats', [DashboardController::class, 'stats']);

        Route::post('/questions/import', [QuestionController::class, 'import']);
        Route::apiResource('questions', QuestionController::class);

        Route::apiResource('tests', TestController::class);
        Route::get('/tests/{test}/invitations', [InvitationController::class, 'index']);
        Route::post('/tests/{test}/invitations', [InvitationController::class, 'store']);
        Route::post('/invitations/bulk', [InvitationController::class, 'bulk']);

        Route::get('/reports/{invitation}', [ReportController::class, 'show']);
        Route::get('/reports/{invitation}/export', [ReportController::class, 'export']);

        Route::prefix('admin')->middleware('role:Admin')->group(function (): void {
            Route::get('/users', [AdminController::class, 'index']);
            Route::post('/users', [AdminController::class, 'store']);
            Route::patch('/users/{user}', [AdminController::class, 'update']);
            Route::delete('/users/{user}', [AdminController::class, 'destroy']);

            Route::get('/organization', [OrganizationController::class, 'show']);
            Route::put('/organization', [OrganizationController::class, 'update']);
            Route::post('/organization/logo', [OrganizationController::class, 'uploadLogo']);

                    Route::get('/permissions', [PermissionController::class, 'index']);
                    Route::put('/permissions/{role}', [PermissionController::class, 'update']);
        });
    });
});
