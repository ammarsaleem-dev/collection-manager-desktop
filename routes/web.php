<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CollectionCaseController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FollowupController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\PromiseController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\NotificationLogController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
    Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
    Route::post('/departments', [DepartmentController::class, 'store'])->name('departments.store');
    Route::put('/employees/{user}', [EmployeeController::class, 'update'])->name('employees.update');
    Route::get('/', fn () => redirect('/dashboard'));
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/notifications', [NotificationLogController::class, 'index'])->name('notifications.index');
    Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
    Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
    Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
    Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');
    Route::get('/cases', [CollectionCaseController::class, 'index'])->name('cases.index');
    Route::post('/cases', [CollectionCaseController::class, 'store'])->name('cases.store');
    Route::get('/cases/{case}', [CollectionCaseController::class, 'show'])->name('cases.show');
    Route::post('/cases/{case}/close', [CollectionCaseController::class, 'close'])->name('cases.close');
    Route::post('/cases/{case}/followups', [FollowupController::class, 'store'])->name('followups.store');
    Route::post('/cases/{case}/promises', [PromiseController::class, 'store'])->name('promises.store');
    Route::post('/cases/{case}/receipts', [ReceiptController::class, 'store'])->name('receipts.store');
    Route::post('/receipts/{receipt}/approve', [ReceiptController::class, 'approve'])->name('receipts.approve');
    Route::post('/receipts/{receipt}/reject', [ReceiptController::class, 'reject'])->name('receipts.reject');
    Route::post('/cases/{case}/receipts', [ReceiptController::class, 'store'])->name('receipts.store');
    Route::post('/receipts/{receipt}/approve', [ReceiptController::class, 'approve'])->name('receipts.approve');
    Route::post('/receipts/{receipt}/reject', [ReceiptController::class, 'reject'])->name('receipts.reject');
});
