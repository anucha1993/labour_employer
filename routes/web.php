<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\PortalController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Employer portal (employer.importer168.com)
|--------------------------------------------------------------------------
| Employers log in with e-mail + password. Accounts are created and managed in
| the admin system; every page reads from its /api/portal/employer API. Nothing
| is stored here except the PHP session.
*/

Route::middleware('employer.guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:20,1')->name('login.post');
    Route::get('/staff/login', [AuthController::class, 'showStaffLogin'])->name('staff.login');
    Route::post('/staff/login', [AuthController::class, 'staffLogin'])->middleware('throttle:20,1')->name('staff.login.post');
    Route::get('/password/forgot', [AuthController::class, 'showForgot'])->name('password.forgot');
    Route::post('/password/forgot', [AuthController::class, 'forgot'])->middleware('throttle:10,1')->name('password.forgot.post');
    Route::get('/password/set/{token}', [AuthController::class, 'showSetPassword'])->where('token', '[A-Za-z0-9]+')->name('password.set');
    Route::post('/password/set/{token}', [AuthController::class, 'setPassword'])->where('token', '[A-Za-z0-9]+')->middleware('throttle:10,1')->name('password.set.post');
});

Route::middleware('employer')->group(function () {
    Route::get('/', [PortalController::class, 'dashboard'])->name('dashboard');
    Route::get('/companies', [PortalController::class, 'companies'])->name('companies');
    Route::post('/companies/{id}', [PortalController::class, 'selectCompany'])->whereNumber('id')->name('companies.select');
    Route::get('/workers', [PortalController::class, 'workers'])->name('workers');
    Route::get('/workers/{id}', [PortalController::class, 'worker'])->whereNumber('id')->name('workers.show');
    Route::get('/workers/{id}/documents/{key}', [PortalController::class, 'document'])->whereNumber('id')->where('key', '[A-Za-z0-9_-]+')->name('workers.document');
    Route::get('/account', [PortalController::class, 'account'])->name('account');
    Route::post('/account/password', [PortalController::class, 'changePassword'])->name('account.password');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});
