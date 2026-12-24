<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\MedicineController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\AddressController;
use App\Http\Controllers\Api\PrescriptionController;
use App\Http\Controllers\Api\FamilyMemberController;
use App\Http\Controllers\Api\PharmacistOrderController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\DeliveryController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\UserMedicationController;
use App\Http\Controllers\Api\MedicationScheduleController;
use App\Http\Controllers\Api\MedicationLogController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\AdminAccountController;
// Public Routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Public Categories Routes
Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/categories/{category}', [CategoryController::class, 'show']);

// Public Medicines Routes
Route::get('/medicines', [MedicineController::class, 'index']);
Route::get('/medicines/{medicine}', [MedicineController::class, 'show']);

// Admin Login - بدون Token
Route::post('/admin/login', [AdminAuthController::class, 'adminLogin']);

// Protected Routes
Route::middleware('auth:sanctum')->group(function () {

    // Customer Orders Routes
    Route::get('/orders', [OrderController::class, 'index']);
    Route::post('/orders', [OrderController::class, 'store']);
    Route::get('/orders/{id}', [OrderController::class, 'show']);
    Route::post('/orders/{id}/cancel', [OrderController::class, 'cancel']);
    Route::post( '/orders/{id}/payments', [OrderController::class, 'createPayment']);
    Route::get(
    '/orders/{id}/payment',
    [OrderController::class, 'showPayment']
);

// Prescriptions Routes - Customer
Route::post('/prescriptions', [PrescriptionController::class, 'store']);
Route::get('/prescriptions', [PrescriptionController::class, 'index']);
Route::get('/prescriptions/{id}', [PrescriptionController::class, 'show']);

// Pharmacist Prescriptions Routes
Route::middleware('is_admin')
    ->prefix('pharmacist')
    ->group(function () {

        Route::get('/prescriptions', [
            PrescriptionController::class,
            'pharmacistIndex'
        ]);

        Route::patch('/prescriptions/{id}/review', [
            PrescriptionController::class,
            'review'
        ]);

    });



    // Profile Routes
    Route::get('/me', [ProfileController::class, 'show']);
    Route::put('/me', [ProfileController::class, 'update']);
    Route::put('/me/password', [ProfileController::class, 'updatePassword']);

    // Address Routes
    Route::get('/addresses', [AddressController::class, 'index']);
    Route::post('/addresses', [AddressController::class, 'store']);
    Route::put('/addresses/{address}', [AddressController::class, 'update']);
    Route::delete('/addresses/{address}', [AddressController::class, 'destroy']);
    Route::patch('/addresses/{address}/default', [AddressController::class, 'setDefault']);

    // Family Members Routes
    Route::get('/family-members', [FamilyMemberController::class, 'index']);
    Route::post('/family-members', [FamilyMemberController::class, 'store']);
    Route::get('/family-members/{familyMember}', [FamilyMemberController::class, 'show']);
    Route::put('/family-members/{familyMember}', [FamilyMemberController::class, 'update']);
    Route::delete('/family-members/{familyMember}', [FamilyMemberController::class, 'destroy']);
    Route::post('/family-members/{familyMember}/link', [FamilyMemberController::class, 'link']);
    Route::patch('/family-members/{familyMember}/notify', [FamilyMemberController::class, 'notify']);

// User Medications Routes
Route::get('/user-medications', [UserMedicationController::class, 'index']);
Route::post('/user-medications', [UserMedicationController::class, 'store']);
Route::put('/user-medications/{id}', [UserMedicationController::class, 'update']);
Route::delete('/user-medications/{id}', [UserMedicationController::class, 'destroy']);
Route::patch('/user-medications/{id}/refill', [UserMedicationController::class, 'refill']);;

Route::patch(
    '/medication-logs/{id}',
    [MedicationLogController::class, 'update']
);
Route::get('/user-medications/{id}/adherence', [UserMedicationController::class, 'adherence']);
   // Notifications
Route::get('/notifications', [NotificationController::class, 'index']);
Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
Route::patch('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);

Route::patch('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);



// Admin Routes
    Route::middleware('is_admin')->prefix('admin')->group(function () {

        Route::post('/admins', [AdminAuthController::class, 'createAdmin']);
        // Admin - Delivery Management
        Route::put('/admin/delivery/{id}', [AdminAuthController::class, 'updateDelivery']);
        Route::delete('/admin/delivery/{id}', [AdminAuthController::class, 'deleteDelivery']);
        Route::post('/delivery', [AdminAuthController::class, 'createDelivery']);
        Route::get('/admin/delivery', [AdminAuthController::class, 'getDeliveries']);

        // Admin Accounts
Route::get('/accounts', [AdminAccountController::class, 'index']);
Route::get('/accounts/{id}', [AdminAccountController::class, 'show']);

// Admin Statistics
Route::get('/stats', [AdminAccountController::class, 'stats']);
        // Admin - Users Management
Route::get('/admin/users', [AdminAuthController::class, 'getUsers']);
        
        Route::post('/logout', [AdminAuthController::class, 'adminLogout']);

        // Categories Management
        Route::post('/categories', [CategoryController::class, 'store']);
        Route::put('/categories/{category}', [CategoryController::class, 'update']);
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy']);

        // Medicines Management
        Route::post('/medicines', [MedicineController::class, 'store']);
        Route::put('/medicines/{medicine}', [MedicineController::class, 'update']);
        Route::delete('/medicines/{medicine}', [MedicineController::class, 'destroy']);

// Medication Schedules Routes
Route::post('/user-medications/{id}/schedules',[MedicationScheduleController::class, 'store']);
// Update and Delete Medication Schedules
Route::put('/schedules/{id}', [MedicationScheduleController::class, 'update']);
Route::delete('/schedules/{id}', [MedicationScheduleController::class, 'destroy']);
// Today's Medication Doses
Route::get('/doses/today', [MedicationScheduleController::class, 'today']);

        // Pharmacist Orders
        Route::get('/pharmacist/orders', [PharmacistOrderController::class, 'index']);
        Route::patch('/pharmacist/orders/{id}/confirm', [PharmacistOrderController::class, 'confirm']);
        Route::patch('/pharmacist/orders/{id}/prepare', [PharmacistOrderController::class, 'prepare']);
        Route::patch('/pharmacist/orders/{id}/assign', [PharmacistOrderController::class, 'assign']);

        Route::get('/payments', [PaymentController::class, 'index']);
    });



// Delivery Routes
Route::middleware('role:delivery')->group(function () {

    Route::get('/delivery/orders', [DeliveryController::class, 'index']);

    Route::patch('/delivery/orders/{id}/pickup', [DeliveryController::class, 'pickup']);

    Route::post('/delivery/orders/{id}/deliver', [DeliveryController::class, 'deliver']);

    // PAY-4: Cash collection by delivery agent
    Route::patch('/delivery/orders/{id}/collect', [DeliveryController::class, 'collect']);

});




});
