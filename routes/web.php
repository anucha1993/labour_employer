<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\TicketController;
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
    Route::get('/login/verify', [AuthController::class, 'showVerify'])->name('login.verify');
    Route::post('/login/verify', [AuthController::class, 'verify'])->middleware('throttle:20,1')->name('login.verify.post');
    Route::post('/login/resend', [AuthController::class, 'resend'])->middleware('throttle:5,1')->name('login.resend');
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
    Route::get('/documents', [PortalController::class, 'documents'])->name('documents');
    Route::get('/documents/search', [PortalController::class, 'searchDocuments'])->name('documents.search');
    Route::get('/documents/{id}', [PortalController::class, 'folder'])->whereNumber('id')->name('documents.folder');
    Route::post('/documents/zip', [PortalController::class, 'zipSelection'])->middleware('throttle:30,1')->name('documents.zip');
    Route::get('/workers/{id}', [PortalController::class, 'worker'])->whereNumber('id')->name('workers.show');
    Route::post('/workers/{id}/zip', [PortalController::class, 'zip'])->whereNumber('id')->middleware('throttle:30,1')->name('workers.zip');
    Route::get('/workers/{id}/documents/{key}', [PortalController::class, 'document'])->whereNumber('id')->where('key', '[A-Za-z0-9_-]+')->name('workers.document');
    Route::get('/reports', [PortalController::class, 'reports'])->name('reports');
    Route::post('/reports/count', [PortalController::class, 'reportCount'])->middleware('throttle:120,1')->name('reports.count');
    Route::post('/reports', [PortalController::class, 'report'])->middleware('throttle:20,1')->name('reports.make');
    Route::get('/tickets', [TicketController::class, 'index'])->name('tickets');
    Route::get('/tickets/create', [TicketController::class, 'create'])->name('tickets.create');
    Route::post('/tickets', [TicketController::class, 'store'])->middleware('throttle:20,1')->name('tickets.store');
    Route::get('/tickets/{id}', [TicketController::class, 'show'])->whereNumber('id')->name('tickets.show');
    Route::post('/tickets/{id}/reply', [TicketController::class, 'reply'])->whereNumber('id')->middleware('throttle:30,1')->name('tickets.reply');
    Route::post('/tickets/{id}/close', [TicketController::class, 'close'])->whereNumber('id')->name('tickets.close');
    Route::get('/account', [PortalController::class, 'account'])->name('account');
    Route::post('/account/profile', [PortalController::class, 'updateProfile'])->name('account.profile');
    Route::post('/account/two-factor', [PortalController::class, 'twoFactor'])->name('account.two_factor');
    Route::post('/account/password', [PortalController::class, 'changePassword'])->name('account.password');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});
