<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BillingController;
use App\Http\Controllers\Api\IncidentController;
use App\Http\Controllers\Api\MaintenanceWindowController;
use App\Http\Controllers\Api\MonitorController;
use App\Http\Controllers\Api\NotificationChannelController;
use App\Http\Controllers\Api\OrganizationController;
use App\Http\Controllers\Api\PlanController;
use App\Http\Controllers\Api\ResponseTimeAlertController;
use App\Http\Controllers\Api\StatusPageController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Public routes
Route::get('/status/{slug}', [StatusPageController::class, 'publicShow']);
Route::get('/plans', [PlanController::class, 'index']);

// Auth routes
Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);
Route::post('/auth/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/auth/reset-password', [AuthController::class, 'resetPassword']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    
    // Auth
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::put('/auth/me', [AuthController::class, 'updateProfile']);
    Route::put('/auth/password', [AuthController::class, 'changePassword']);
    
    // Organizations
    Route::get('/organizations', [OrganizationController::class, 'index']);
    Route::post('/organizations', [OrganizationController::class, 'store']);
    Route::get('/organizations/{id}', [OrganizationController::class, 'show']);
    Route::put('/organizations/{id}', [OrganizationController::class, 'update']);
    Route::delete('/organizations/{id}', [OrganizationController::class, 'destroy']);
    
    // Organization Members
    Route::get('/organizations/{id}/members', [OrganizationController::class, 'members']);
    Route::post('/organizations/{id}/members', [OrganizationController::class, 'inviteMember']);
    Route::put('/organizations/{id}/members/{userId}', [OrganizationController::class, 'updateMember']);
    Route::delete('/organizations/{id}/members/{userId}', [OrganizationController::class, 'removeMember']);

    // Billing
    Route::get('/organizations/{id}/subscription', [BillingController::class, 'subscription']);
    Route::post('/organizations/{id}/subscribe', [BillingController::class, 'subscribe']);
    Route::post('/organizations/{id}/cancel', [BillingController::class, 'cancel']);
    Route::get('/organizations/{id}/payments', [BillingController::class, 'payments']);
    
    // Monitors (scoped to organization)
    Route::get('/organizations/{organizationId}/monitors', [MonitorController::class, 'index']);
    Route::post('/organizations/{organizationId}/monitors', [MonitorController::class, 'store']);
    Route::get('/organizations/{organizationId}/monitors/{id}', [MonitorController::class, 'show']);
    Route::put('/organizations/{organizationId}/monitors/{id}', [MonitorController::class, 'update']);
    Route::delete('/organizations/{organizationId}/monitors/{id}', [MonitorController::class, 'destroy']);
    Route::get('/organizations/{organizationId}/monitors/{id}/results', [MonitorController::class, 'results']);
    Route::get('/organizations/{organizationId}/monitors/{id}/stats', [MonitorController::class, 'stats']);
    Route::post('/organizations/{organizationId}/monitors/{id}/pause', [MonitorController::class, 'pause']);
    Route::post('/organizations/{organizationId}/monitors/{id}/resume', [MonitorController::class, 'resume']);
    Route::post('/organizations/{organizationId}/monitors/{id}/check', [MonitorController::class, 'checkNow']);
    
    // Notification Channels
    Route::get('/organizations/{organizationId}/notification-channels', [NotificationChannelController::class, 'index']);
    Route::post('/organizations/{organizationId}/notification-channels', [NotificationChannelController::class, 'store']);
    Route::get('/organizations/{organizationId}/notification-channels/{id}', [NotificationChannelController::class, 'show']);
    Route::put('/organizations/{organizationId}/notification-channels/{id}', [NotificationChannelController::class, 'update']);
    Route::delete('/organizations/{organizationId}/notification-channels/{id}', [NotificationChannelController::class, 'destroy']);
    Route::post('/organizations/{organizationId}/notification-channels/{id}/test', [NotificationChannelController::class, 'test']);
    Route::post('/organizations/{organizationId}/notification-channels/{id}/monitors', [NotificationChannelController::class, 'attachMonitor']);
    Route::delete('/organizations/{organizationId}/notification-channels/{id}/monitors/{monitorId}', [NotificationChannelController::class, 'detachMonitor']);
    
    // Incidents
    Route::get('/organizations/{organizationId}/incidents', [IncidentController::class, 'index']);
    Route::get('/organizations/{organizationId}/incidents/{id}', [IncidentController::class, 'show']);
    Route::post('/organizations/{organizationId}/incidents/{id}/updates', [IncidentController::class, 'addUpdate']);
    Route::post('/organizations/{organizationId}/incidents/{id}/resolve', [IncidentController::class, 'resolve']);
    
    // Status Pages (organization-scoped management)
    Route::get('/organizations/{organizationId}/status-page', [StatusPageController::class, 'show']);
    Route::put('/organizations/{organizationId}/status-page', [StatusPageController::class, 'update']);
    Route::post('/organizations/{organizationId}/status-page/monitors', [StatusPageController::class, 'addMonitor']);
    Route::delete('/organizations/{organizationId}/status-page/monitors/{monitorId}', [StatusPageController::class, 'removeMonitor']);
    Route::post('/organizations/{organizationId}/status-page/reorder', [StatusPageController::class, 'reorderMonitors']);
    
    // Maintenance Windows
    Route::get('/organizations/{organizationId}/maintenance-windows', [MaintenanceWindowController::class, 'index']);
    Route::post('/organizations/{organizationId}/maintenance-windows', [MaintenanceWindowController::class, 'store']);
    Route::get('/organizations/{organizationId}/maintenance-windows/current', [MaintenanceWindowController::class, 'current']);
    Route::get('/organizations/{organizationId}/maintenance-windows/{id}', [MaintenanceWindowController::class, 'show']);
    Route::put('/organizations/{organizationId}/maintenance-windows/{id}', [MaintenanceWindowController::class, 'update']);
    Route::delete('/organizations/{organizationId}/maintenance-windows/{id}', [MaintenanceWindowController::class, 'destroy']);
    Route::post('/organizations/{organizationId}/maintenance-windows/{id}/cancel', [MaintenanceWindowController::class, 'cancel']);
    
    // Response Time Alerts
    Route::get('/organizations/{organizationId}/response-time-alerts', [ResponseTimeAlertController::class, 'index']);
    Route::get('/organizations/{organizationId}/response-time-alerts/stats', [ResponseTimeAlertController::class, 'stats']);
    Route::get('/organizations/{organizationId}/response-time-alerts/active', [ResponseTimeAlertController::class, 'activeAlerts']);
    Route::get('/organizations/{organizationId}/monitors/{monitorId}/response-time-alert', [ResponseTimeAlertController::class, 'show']);
    Route::post('/organizations/{organizationId}/monitors/{monitorId}/response-time-alert', [ResponseTimeAlertController::class, 'store']);
    Route::put('/organizations/{organizationId}/monitors/{monitorId}/response-time-alert', [ResponseTimeAlertController::class, 'update']);
    Route::delete('/organizations/{organizationId}/monitors/{monitorId}/response-time-alert', [ResponseTimeAlertController::class, 'destroy']);
});
