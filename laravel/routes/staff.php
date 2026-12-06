<?php

/*
|--------------------------------------------------------------------------
| Staff module routes (general: any shop type)
|--------------------------------------------------------------------------
| Loaded from routes/api.php INSIDE the auth:sanctum + shop.context group.
*/

use App\Http\Controllers\Api\Staff\StaffAppAuthController;
use App\Http\Controllers\Api\Staff\StaffAttendanceController;
use App\Http\Controllers\Api\Staff\StaffMemberController;
use App\Http\Controllers\Api\Staff\StaffPayrollController;
use Illuminate\Support\Facades\Route;

// Staff mobile app (logged-in staff member)
Route::get('/staff-app/me', [StaffAppAuthController::class, 'me']);
Route::post('/staff-app/logout', [StaffAppAuthController::class, 'logout']);

Route::prefix('staff')->group(function () {
    // Staff types
    Route::middleware('permission:staff.view')->get('/types', [StaffMemberController::class, 'types']);
    Route::middleware('permission:staff.view')->get('/roles', [StaffMemberController::class, 'roles']);
    Route::middleware('permission:staff.create')->post('/types', [StaffMemberController::class, 'storeType']);
    Route::middleware('permission:staff.edit')->put('/types/{id}', [StaffMemberController::class, 'updateType'])->whereNumber('id');
    Route::middleware('permission:staff.delete')->delete('/types/{id}', [StaffMemberController::class, 'destroyType'])->whereNumber('id');

    // Staff list
    Route::middleware('permission:staff.view')->get('/members', [StaffMemberController::class, 'index']);
    Route::middleware('permission:staff.create')->post('/members', [StaffMemberController::class, 'store']);
    Route::middleware('permission:staff.edit')->put('/members/{id}', [StaffMemberController::class, 'update'])->whereNumber('id');
    Route::middleware('permission:staff.edit')->post('/members/{id}/photo', [StaffMemberController::class, 'uploadPhoto'])->whereNumber('id');
    Route::middleware('permission:staff.delete')->delete('/members/{id}', [StaffMemberController::class, 'destroy'])->whereNumber('id');

    // Attendance
    Route::middleware('permission:staff-attendance.view')->get('/attendance/day', [StaffAttendanceController::class, 'day']);
    Route::middleware('permission:staff-attendance.edit')->post('/attendance/day', [StaffAttendanceController::class, 'saveDay']);
    Route::middleware('permission:staff-attendance.view')->get('/attendance/monthly', [StaffAttendanceController::class, 'monthly']);

    // Salaries
    Route::middleware('permission:staff-salaries.view')->get('/settings', [StaffPayrollController::class, 'settings']);
    Route::middleware('permission:staff-settings.edit')->put('/settings', [StaffPayrollController::class, 'saveSettings']);
    Route::middleware('permission:staff-salaries.view')->get('/payslips', [StaffPayrollController::class, 'payslips']);
    Route::middleware('permission:staff-salaries.create')->post('/payslips/generate', [StaffPayrollController::class, 'generate']);
    Route::middleware('permission:staff-salaries.create')->put('/payslips/{id}', [StaffPayrollController::class, 'update'])->whereNumber('id');
    Route::middleware('permission:staff-salaries.pay')->post('/payslips/{id}/pay', [StaffPayrollController::class, 'pay'])->whereNumber('id');
    Route::middleware('permission:staff-salaries.create')->delete('/payslips/{id}', [StaffPayrollController::class, 'destroy'])->whereNumber('id');

    // Advances
    Route::middleware('permission:staff-salaries.view')->get('/advances', [StaffPayrollController::class, 'advances']);
    Route::middleware('permission:staff-salaries.pay')->post('/advances', [StaffPayrollController::class, 'storeAdvance']);
    Route::middleware('permission:staff-salaries.pay')->delete('/advances/{id}', [StaffPayrollController::class, 'destroyAdvance'])->whereNumber('id');
});
