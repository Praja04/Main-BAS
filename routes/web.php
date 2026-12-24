<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Password Reset Routes
Route::get('/forgot-password', [App\Http\Controllers\Auth\ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
Route::post('/forgot-password', [App\Http\Controllers\Auth\ForgotPasswordController::class, 'sendResetLinkEmail'])->middleware('throttle:5,1')->name('password.email');
Route::get('/reset-password/{token}', [App\Http\Controllers\Auth\ResetPasswordController::class, 'showResetForm'])->name('password.reset');
Route::post('/reset-password', [App\Http\Controllers\Auth\ResetPasswordController::class, 'reset'])->name('password.update');

Route::get('/sso/redirect/{portal}', [AuthController::class, 'showLoginForm'])->name('sso.redirect');
Route::get('/portal/{target}', [DashboardController::class, 'generateTokenRedirect'])->name('portal.redirect.get');
Route::post('/portal/{target}', [DashboardController::class, 'generateTokenRedirect'])->name('portal.redirect');

//manage user (Admin only)
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::prefix('users')->as('users.')->group(function () {
        Route::get('/index', [AuthController::class, 'manage_user'])->name('index');
        Route::get('/data', [AuthController::class, 'getUsers'])->name('get'); // API untuk DataTables
        Route::post('/', [AuthController::class, 'store'])->name('store'); // Simpan user baru
        Route::get('/{id}/edit', [AuthController::class, 'edit'])->name('edit'); // Ambil data user untuk edit
        Route::post('/{id}', [AuthController::class, 'update'])->name('update'); // Update user
        Route::delete('/{id}', [AuthController::class, 'destroy'])->name('destroy'); // Hapus user
    });
});

// Master Approval & Master Dept/Divisi (Admin & DC Center)
Route::middleware(['auth', \App\Http\Middleware\EnsureAdminOrDcCenter::class])->group(function () {
    Route::prefix('approval-workflows')->as('approval-workflows.')->group(function () {
        Route::get('/', [\App\Http\Controllers\ApprovalWorkflowController::class, 'index'])->name('index');
        Route::get('/data', [\App\Http\Controllers\ApprovalWorkflowController::class, 'data'])->name('data');
        Route::get('/resolve-preview', [\App\Http\Controllers\ApprovalWorkflowController::class, 'resolvePreview'])->name('resolve-preview');
        Route::post('/', [\App\Http\Controllers\ApprovalWorkflowController::class, 'store'])->name('store');

        Route::prefix('flow-overrides')->as('flow-overrides.')->group(function () {
            Route::get('/data', [\App\Http\Controllers\ApprovalWorkflowController::class, 'flowOverridesData'])->name('data');
            Route::post('/', [\App\Http\Controllers\ApprovalWorkflowController::class, 'storeFlowOverride'])->name('store');
            Route::put('/{flowOverride}', [\App\Http\Controllers\ApprovalWorkflowController::class, 'updateFlowOverride'])->name('update');
            Route::patch('/{flowOverride}/toggle', [\App\Http\Controllers\ApprovalWorkflowController::class, 'toggleFlowOverride'])->name('toggle');
            Route::delete('/{flowOverride}', [\App\Http\Controllers\ApprovalWorkflowController::class, 'destroyFlowOverride'])->name('destroy');
        });

        Route::put('/{approvalWorkflow}', [\App\Http\Controllers\ApprovalWorkflowController::class, 'update'])->name('update');
        Route::patch('/{approvalWorkflow}/toggle', [\App\Http\Controllers\ApprovalWorkflowController::class, 'toggle'])->name('toggle');
        Route::delete('/{approvalWorkflow}', [\App\Http\Controllers\ApprovalWorkflowController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('organization')->as('organization.')->group(function () {
        Route::get('/', [\App\Http\Controllers\OrganizationMasterController::class, 'index'])->name('index');
        Route::get('/data', [\App\Http\Controllers\OrganizationMasterController::class, 'data'])->name('data');

        Route::post('/departments', [\App\Http\Controllers\OrganizationMasterController::class, 'storeDepartment'])->name('departments.store');
        Route::put('/departments/{department}', [\App\Http\Controllers\OrganizationMasterController::class, 'updateDepartment'])->name('departments.update');
        Route::patch('/departments/{department}/toggle', [\App\Http\Controllers\OrganizationMasterController::class, 'toggleDepartment'])->name('departments.toggle');
        Route::delete('/departments/{department}', [\App\Http\Controllers\OrganizationMasterController::class, 'destroyDepartment'])->name('departments.destroy');

        Route::post('/divisions', [\App\Http\Controllers\OrganizationMasterController::class, 'storeDivision'])->name('divisions.store');
        Route::put('/divisions/{division}', [\App\Http\Controllers\OrganizationMasterController::class, 'updateDivision'])->name('divisions.update');
        Route::patch('/divisions/{division}/toggle', [\App\Http\Controllers\OrganizationMasterController::class, 'toggleDivision'])->name('divisions.toggle');
        Route::delete('/divisions/{division}', [\App\Http\Controllers\OrganizationMasterController::class, 'destroyDivision'])->name('divisions.destroy');
    });
});

Route::middleware('auth')->group(function () {

    // Profile Routes
    Route::prefix('profile')->name('profile.')->group(function () {
        Route::get('/', [ProfileController::class, 'show'])->name('show');
        Route::get('/edit', [ProfileController::class, 'edit'])->name('edit');
        Route::put('/update', [ProfileController::class, 'update'])->name('update');
        Route::get('/change-password', function () {
            return view('profile.change-password');
        })->name('change-password');
        Route::post('/update-password', [ProfileController::class, 'changePassword'])->name('update-password');
    });

    ///////// Dashboard Routes /////////
    Route::prefix('home')->name('dashboard.')->group(function () {
        // Dashboard utama
        Route::get('/', [DashboardController::class, 'index'])->name('index');
    });

    // Notification proxy & unified feed
    Route::get('/notifications/warehouse', [NotificationController::class, 'getWarehouseNotifications'])->name('notifications.warehouse');
    Route::get('/notifications/all', [NotificationController::class, 'getAllNotifications'])->name('notifications.all');

    // IMS Routes
    Route::prefix('ims')->name('ims.')->group(function () {
        Route::get('/', [\App\Http\Controllers\IMS\DashboardController::class, 'index'])->name('dashboard');

        Route::prefix('document-control')->name('document-control.')->group(function () {
            Route::get('/', [\App\Http\Controllers\IMS\DocumentControlController::class, 'index'])->name('index');
            Route::get('/data', [\App\Http\Controllers\IMS\DocumentControlController::class, 'data'])->name('data');
            Route::get('/registrasi', [\App\Http\Controllers\IMS\DocumentControlController::class, 'create'])->name('create');
            Route::post('/registrasi', [\App\Http\Controllers\IMS\DocumentControlController::class, 'store'])->name('store');

            Route::prefix('mlod')->name('mlod.')->group(function () {
                Route::get('/', [\App\Http\Controllers\IMS\MlodController::class, 'index'])->name('index');
                Route::get('/data/{tab}', [\App\Http\Controllers\IMS\MlodController::class, 'data'])->name('data');
                Route::get('/json', [\App\Http\Controllers\IMS\DocumentControlController::class, 'mlodList'])->name('json');
                Route::get('/template/{tab}', [\App\Http\Controllers\IMS\MlodController::class, 'downloadTemplate'])->name('template');
                Route::get('/access-logs/{type}/{id}', [\App\Http\Controllers\IMS\MlodController::class, 'accessLogs'])->name('access-logs');

                // MLOD Internal
                Route::post('/internal', [\App\Http\Controllers\IMS\MlodController::class, 'storeInternal'])->name('internal.store');
                Route::post('/internal/import', [\App\Http\Controllers\IMS\MlodController::class, 'importInternal'])->name('internal.import');
                Route::post('/internal/sync-org', [\App\Http\Controllers\IMS\MlodController::class, 'syncInternalOrg'])->name('internal.sync-org');
                Route::post('/internal/bulk-upload', [\App\Http\Controllers\IMS\MlodController::class, 'bulkUploadInternalFiles'])->name('internal.bulk-upload');
                Route::get('/internal/export', [\App\Http\Controllers\IMS\MlodController::class, 'exportInternal'])->name('internal.export');
                Route::get('/internal/history/{history}/view', [\App\Http\Controllers\IMS\MlodController::class, 'viewHistoryFile'])->name('internal.history.view');
                Route::get('/internal/history/{history}/download', [\App\Http\Controllers\IMS\MlodController::class, 'downloadHistoryFile'])->name('internal.history.download');
                Route::get('/internal/{document}/history', [\App\Http\Controllers\IMS\MlodController::class, 'internalHistory'])->name('internal.history');
                Route::put('/internal/{document}', [\App\Http\Controllers\IMS\MlodController::class, 'updateInternal'])->name('internal.update');
                Route::get('/internal/{document}/view', [\App\Http\Controllers\IMS\MlodController::class, 'viewInternalFile'])->name('internal.view');
                Route::get('/internal/{document}/download', [\App\Http\Controllers\IMS\MlodController::class, 'downloadInternalFile'])->name('internal.download');
                Route::delete('/internal/{document}', [\App\Http\Controllers\IMS\MlodController::class, 'destroyInternal'])->name('internal.destroy');

                // MLOD External
                Route::post('/external', [\App\Http\Controllers\IMS\MlodController::class, 'storeExternal'])->name('external.store');
                Route::post('/external/import', [\App\Http\Controllers\IMS\MlodController::class, 'importExternal'])->name('external.import');
                Route::post('/external/bulk-upload', [\App\Http\Controllers\IMS\MlodController::class, 'bulkUploadExternalFiles'])->name('external.bulk-upload');
                Route::post('/external/upload', [\App\Http\Controllers\IMS\MlodController::class, 'uploadExternalFile'])->name('external.upload');
                Route::get('/external/export', [\App\Http\Controllers\IMS\MlodController::class, 'exportExternal'])->name('external.export');
                Route::put('/external/{document}', [\App\Http\Controllers\IMS\MlodController::class, 'updateExternal'])->name('external.update');
                Route::get('/external/{document}/download', [\App\Http\Controllers\IMS\MlodController::class, 'downloadExternalFile'])->name('external.download');
                Route::delete('/external/{document}', [\App\Http\Controllers\IMS\MlodController::class, 'destroyExternal'])->name('external.destroy');

                // Archive
                Route::post('/archive', [\App\Http\Controllers\IMS\MlodController::class, 'storeArchive'])->name('archive.store');
                Route::post('/archive/import', [\App\Http\Controllers\IMS\MlodController::class, 'importArchive'])->name('archive.import');
                Route::post('/archive/bulk-upload', [\App\Http\Controllers\IMS\MlodController::class, 'bulkUploadArchiveFiles'])->name('archive.bulk-upload');
                Route::post('/archive/upload', [\App\Http\Controllers\IMS\MlodController::class, 'uploadArchiveFile'])->name('archive.upload');
                Route::get('/archive/export', [\App\Http\Controllers\IMS\MlodController::class, 'exportArchive'])->name('archive.export');
                Route::put('/archive/{document}', [\App\Http\Controllers\IMS\MlodController::class, 'updateArchive'])->name('archive.update');
                Route::get('/archive/{document}/download', [\App\Http\Controllers\IMS\MlodController::class, 'downloadArchiveFile'])->name('archive.download');
                Route::delete('/archive/{document}', [\App\Http\Controllers\IMS\MlodController::class, 'destroyArchive'])->name('archive.destroy');
            });

            Route::get('/{documentRequest}/access-logs', [\App\Http\Controllers\IMS\DocumentControlController::class, 'accessLogs'])->name('access-logs');

            Route::get('/{documentRequest}', [\App\Http\Controllers\IMS\DocumentControlController::class, 'show'])->name('show');
            Route::post('/{documentRequest}/approve', [\App\Http\Controllers\IMS\DocumentControlController::class, 'approve'])->name('approve');
            Route::post('/{documentRequest}/resubmit', [\App\Http\Controllers\IMS\DocumentControlController::class, 'resubmit'])->name('resubmit');
            Route::get('/{documentRequest}/file', [\App\Http\Controllers\IMS\DocumentControlController::class, 'download'])->name('download');
            Route::get('/{documentRequest}/pdf', [\App\Http\Controllers\IMS\DocumentControlController::class, 'exportPdf'])->name('pdf');
        });

        Route::post('/notifications/{notification}/read', [\App\Http\Controllers\IMS\DocumentControlController::class, 'markNotificationRead'])->name('notifications.read');
        Route::post('/notifications/read-all', [\App\Http\Controllers\IMS\DocumentControlController::class, 'markAllNotificationsRead'])->name('notifications.read-all');
        Route::delete('/notifications/delete-all', [\App\Http\Controllers\IMS\DocumentControlController::class, 'destroyAllNotifications'])->name('notifications.destroy-all');
        Route::delete('/notifications/{notification}', [\App\Http\Controllers\IMS\DocumentControlController::class, 'destroyNotification'])->name('notifications.destroy');

        Route::get('/module/{module}', [\App\Http\Controllers\IMS\ModulePlaceholderController::class, 'show'])->name('module.placeholder');
    });
});
