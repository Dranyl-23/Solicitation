<?php

use App\Http\Controllers\Api\Admin\AuditLogController;
use App\Http\Controllers\Api\Admin\DashboardController;
use App\Http\Controllers\Api\Admin\DonationController;
use App\Http\Controllers\Api\Admin\ExpenseCategoryController;
use App\Http\Controllers\Api\Admin\ExpenseController;
use App\Http\Controllers\Api\Admin\PaymentMethodController;
use App\Http\Controllers\Api\Admin\SiteSettingsController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PublicDonationController;
use App\Http\Controllers\Api\PublicOverviewController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public API Routes (No authentication required; strictly public fields)
|--------------------------------------------------------------------------
| Public admin registration is intentionally absent and strictly forbidden.
*/
Route::prefix('public')->group(function (): void {
    Route::get('/settings', [PublicOverviewController::class, 'settings']);
    Route::get('/progress', [PublicOverviewController::class, 'progress']);
    Route::get('/payment-methods', [PublicOverviewController::class, 'paymentMethods']);
    Route::get('/expense-categories', [PublicOverviewController::class, 'expenseCategories']);
    Route::get('/expenses', [PublicOverviewController::class, 'expenses']);
    Route::get('/expenses/{expense}/proof', [PublicOverviewController::class, 'expenseProof'])
        ->middleware('throttle:public-expense-proof');
    Route::get('/supporters', [PublicOverviewController::class, 'supporters']);

    Route::post('/donations', [PublicDonationController::class, 'store'])
        ->middleware('throttle:public-donation-submit');
});

/*
|--------------------------------------------------------------------------
| Private Owner Authentication Routes (Laravel Sanctum SPA Session Auth)
|--------------------------------------------------------------------------
*/
Route::prefix('auth')->group(function (): void {
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:owner-login');

    Route::middleware(['auth:sanctum', 'owner'])->group(function (): void {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::patch('/profile', [AuthController::class, 'updateProfile']);
        Route::patch('/password', [AuthController::class, 'updatePassword'])
            ->middleware('throttle:owner-password-update');
    });
});

/*
|--------------------------------------------------------------------------
| Private Owner Administration Routes (Sanctum + Owner Middleware)
|--------------------------------------------------------------------------
| Note: No DELETE endpoint exists for donations; verified financial history is immutable.
*/
Route::prefix('admin')->middleware(['auth:sanctum', 'owner'])->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index']);

    Route::get('/donations', [DonationController::class, 'index']);
    Route::get('/donations/{donation}', [DonationController::class, 'show']);
    Route::get('/donations/{donation}/receipt', [DonationController::class, 'receipt']);
    Route::patch('/donations/{donation}/category', [DonationController::class, 'updateCategory']);
    Route::patch('/donations/{donation}/verify', [DonationController::class, 'verify']);
    Route::patch('/donations/{donation}/reject', [DonationController::class, 'reject']);
    Route::patch('/donations/{donation}/refund', [DonationController::class, 'refund']);

    Route::get('/settings', [SiteSettingsController::class, 'show']);
    Route::put('/settings', [SiteSettingsController::class, 'update']);
    Route::post('/settings', [SiteSettingsController::class, 'update']); // multipart form upload support

    Route::get('/payment-methods', [PaymentMethodController::class, 'index']);
    Route::post('/payment-methods', [PaymentMethodController::class, 'store']);
    Route::patch('/payment-methods/{paymentMethod}', [PaymentMethodController::class, 'update']);
    Route::post('/payment-methods/{paymentMethod}', [PaymentMethodController::class, 'update']); // multipart form upload support
    Route::delete('/payment-methods/{paymentMethod}', [PaymentMethodController::class, 'destroy']);

    Route::get('/expense-categories', [ExpenseCategoryController::class, 'index']);
    Route::post('/expense-categories', [ExpenseCategoryController::class, 'store']);
    Route::patch('/expense-categories/{expenseCategory}', [ExpenseCategoryController::class, 'update']);
    Route::delete('/expense-categories/{expenseCategory}', [ExpenseCategoryController::class, 'destroy']);

    Route::get('/expenses', [ExpenseController::class, 'index']);
    Route::post('/expenses', [ExpenseController::class, 'store']);
    Route::get('/expenses/{expense}/proof', [ExpenseController::class, 'proof']);
    Route::patch('/expenses/{expense}', [ExpenseController::class, 'update']);
    Route::post('/expenses/{expense}', [ExpenseController::class, 'update']); // multipart form upload support
    Route::delete('/expenses/{expense}', [ExpenseController::class, 'destroy']);

    Route::get('/audit-logs', [AuditLogController::class, 'index']);
});
