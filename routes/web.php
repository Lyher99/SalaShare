<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AssignmentController;
use App\Http\Controllers\Admin\CatalogAdminController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\StaffUserController;
use App\Http\Controllers\Admin\TelegramSettingsController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\MaterialDeliveryController;
use App\Http\Controllers\StaffMaterialController;
use App\Http\Controllers\StaffSessionController;
use App\Http\Controllers\VideoUploadController;
use App\Http\Middleware\ActiveStaff;
use App\Http\Middleware\Administrator;
use App\Http\Middleware\ManageMaterials;
use App\Http\Middleware\ManageStaff;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [LibraryController::class, 'index'])->name('home');
Route::get('/browse', [LibraryController::class, 'browse'])->name('browse.index');
Route::get('/uploads', [LibraryController::class, 'index'])->name('uploads.index');
Route::prefix('browse')->name('browse.')->scopeBindings()->controller(LibraryController::class)->group(function (): void {
    Route::get('/{faculty}', 'faculty')->whereNumber('faculty')->name('faculty');
    Route::get('/{faculty}/majors/{major}', 'major')->whereNumber(['faculty', 'major'])->name('major');
    Route::get('/{faculty}/majors/{major}/years/{year}', 'year')->whereNumber(['faculty', 'major', 'year'])->name('year');
    Route::get('/{faculty}/majors/{major}/years/{year}/semesters/{semester}', 'semester')
        ->whereNumber(['faculty', 'major', 'year', 'semester'])->name('semester');
    Route::get('/{faculty}/majors/{major}/years/{year}/semesters/{semester}/subjects/{subject}', 'placedSubject')
        ->whereNumber(['faculty', 'major', 'year', 'semester', 'subject'])->name('subject');
});
Route::get('/subjects/{subject}', [LibraryController::class, 'subject'])->name('subjects.show');
Route::get('/materials/{material}', [LibraryController::class, 'watch'])->whereNumber('material')->name('materials.watch');
Route::get('/materials/{material}/download', [MaterialDeliveryController::class, 'download'])->whereNumber('material')->name('materials.download');
Route::get('/materials/{material}/preview', [MaterialDeliveryController::class, 'preview'])->whereNumber('material')->name('materials.preview');

Route::post('/locale', function (Request $request) {
    $locale = $request->validate(['locale' => ['required', 'in:en,km']]);
    $request->session()->put('locale', $locale['locale']);

    return back();
})->name('locale');

Route::middleware('guest')->group(function (): void {
    Route::view('/staff/login', 'auth.login')->name('login');
    Route::post('/staff/login', [StaffSessionController::class, 'store'])
        ->middleware('throttle:30,1')->name('login.store');
});

Route::middleware('auth')->post('/staff/logout', [StaffSessionController::class, 'destroy'])->name('logout');

Route::middleware(['auth', ActiveStaff::class])->group(function (): void {
    Route::get('/staff', function (Request $request, DashboardController $dashboard) {
        if ($request->user()->isAdmin()) {
            return app()->call([$dashboard, 'index']);
        }
        if ($request->user()->managesFaculty()) {
            return redirect()->route('admin.users.index');
        }
        if ($request->user()->isTeacher()) {
            return redirect()->route('staff.materials.index');
        }

        abort(403);
    })->name('staff');
    Route::view('/staff/permissions', 'staff.permissions')->name('staff.permissions');

    Route::prefix('staff')->name('staff.')->middleware(ManageMaterials::class)->group(function (): void {
        Route::controller(VideoUploadController::class)->prefix('video-uploads')->name('videos.')->group(function (): void {
            Route::post('/', 'store')->middleware('throttle:20,1')->name('store');
            Route::get('/{videoUpload}', 'show')->whereUuid('videoUpload')->name('show');
            Route::post('/{videoUpload}/chunks/{index}', 'chunk')->whereUuid('videoUpload')->whereNumber('index')->name('chunk');
            Route::post('/{videoUpload}/complete', 'complete')->whereUuid('videoUpload')->name('complete');
        });
        Route::patch('materials/{material}/toggle', [StaffMaterialController::class, 'toggleStatus'])->whereNumber('material')->name('materials.toggle');
        Route::resource('materials', StaffMaterialController::class)->only(['index', 'store', 'edit', 'update', 'destroy']);
    });

    Route::prefix('admin')->name('admin.')->middleware(ManageStaff::class)->group(function (): void {
        Route::resource('assignments', AssignmentController::class)->only(['index', 'store', 'destroy']);
        Route::resource('users', StaffUserController::class)->only(['index', 'store', 'edit', 'update']);
    });

    Route::prefix('admin')->name('admin.')->middleware(Administrator::class)->group(function (): void {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/activity', [ActivityLogController::class, 'index'])->name('activity.index');
        Route::controller(TelegramSettingsController::class)->prefix('telegram')->name('telegram.')->group(function (): void {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'save')->name('save');
            Route::post('/targets', 'target')->name('targets.store');
            Route::delete('/targets/{target}', 'destroy')->name('targets.destroy');
            Route::post('/targets/{target}/test', 'test')->middleware('throttle:5,1')->name('test');
        });
        Route::post('/years', [AssignmentController::class, 'startYear'])->name('years.store');
        Route::controller(CatalogAdminController::class)->group(function (): void {
            Route::get('/placements', 'placements')->name('placements.index');
            Route::post('/placements', 'place')->name('placements.store');
            Route::delete('/placements/{record}', 'unplace')->whereNumber('record')->name('placements.destroy');
            Route::get('/catalog/{catalog}', 'index')->whereIn('catalog', ['faculties', 'majors', 'subjects'])->name('catalog.index');
            Route::post('/catalog/{catalog}/{record?}', 'save')->whereIn('catalog', ['faculties', 'majors', 'subjects'])->whereNumber('record')->name('catalog.save');
            Route::delete('/catalog/{catalog}/{record}', 'destroy')->whereIn('catalog', ['faculties', 'majors', 'subjects'])->whereNumber('record')->name('catalog.destroy');
        });
    });
});
