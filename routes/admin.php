<?php

use App\Http\Controllers\Admin\AdminBillingController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin API Routes
|--------------------------------------------------------------------------
|
| These routes provide system administrators with comprehensive access
| to billing management, organization oversight, and revenue reporting.
| All routes require system admin authentication.
|
*/

Route::middleware(['auth:sanctum', 'system.admin'])->prefix('admin')->group(function () {
    
    /*
    |--------------------------------------------------------------------------
    | Dashboard & Overview
    |--------------------------------------------------------------------------
    */
    
    // Billing dashboard with key metrics
    Route::get('/billing/dashboard', [AdminBillingController::class, 'dashboard']);
    
    /*
    |--------------------------------------------------------------------------
    | Subscription Management
    |--------------------------------------------------------------------------
    */
    
    // List all subscriptions
    Route::get('/billing/subscriptions', [AdminBillingController::class, 'listSubscriptions']);
    
    // Get subscription details
    Route::get('/billing/subscriptions/{id}', [AdminBillingController::class, 'getSubscription']);
    
    // Update subscription
    Route::put('/billing/subscriptions/{id}', [AdminBillingController::class, 'updateSubscription']);
    
    // Cancel subscription
    Route::post('/billing/subscriptions/{id}/cancel', [AdminBillingController::class, 'cancelSubscription']);
    
    /*
    |--------------------------------------------------------------------------
    | Payment Management
    |--------------------------------------------------------------------------
    */
    
    // List all payments
    Route::get('/billing/payments', [AdminBillingController::class, 'listPayments']);
    
    // Get payment details
    Route::get('/billing/payments/{id}', [AdminBillingController::class, 'getPayment']);
    
    // Refund a payment
    Route::post('/billing/payments/{id}/refund', [AdminBillingController::class, 'refundPayment']);
    
    // Failed payments report
    Route::get('/billing/payments/failed/report', [AdminBillingController::class, 'failedPaymentsReport']);
    
    /*
    |--------------------------------------------------------------------------
    | Plan Management
    |--------------------------------------------------------------------------
    */
    
    // List all plans
    Route::get('/billing/plans', [AdminBillingController::class, 'listPlans']);
    
    // Create new plan
    Route::post('/billing/plans', [AdminBillingController::class, 'createPlan']);
    
    // Update plan
    Route::put('/billing/plans/{id}', [AdminBillingController::class, 'updatePlan']);
    
    // Delete/deactivate plan
    Route::delete('/billing/plans/{id}', [AdminBillingController::class, 'deletePlan']);
    
    /*
    |--------------------------------------------------------------------------
    | Organization Billing Management
    |--------------------------------------------------------------------------
    */
    
    // Get organization billing details
    Route::get('/billing/organizations/{organizationId}', [AdminBillingController::class, 'getOrganizationBilling']);
    
    // Grant complimentary subscription
    Route::post('/billing/organizations/{organizationId}/grant-subscription', [AdminBillingController::class, 'grantComplimentarySubscription']);
    
    // Suspend organization
    Route::post('/billing/organizations/{organizationId}/suspend', [AdminBillingController::class, 'suspendOrganization']);
    
    // Reactivate organization
    Route::post('/billing/organizations/{organizationId}/reactivate', [AdminBillingController::class, 'reactivateOrganization']);
    
    /*
    |--------------------------------------------------------------------------
    | Reports & Analytics
    |--------------------------------------------------------------------------
    */
    
    // Revenue report
    Route::get('/billing/reports/revenue', [AdminBillingController::class, 'revenueReport']);
    
    /*
    |--------------------------------------------------------------------------
    | Audit & Logging
    |--------------------------------------------------------------------------
    */
    
    // Admin audit log
    Route::get('/billing/audit-log', [AdminBillingController::class, 'auditLog']);
    
});
