<?php

use App\Http\Controllers\Admin\EventController as AdminEventController;
use App\Http\Controllers\Attendee\EventController as AttendeeEventController;
use App\Http\Controllers\Attendee\RegistrationController;
use App\Http\Controllers\Organizer\CheckInController;
use App\Http\Controllers\Organizer\EventController as OrganizerEventController;
use App\Http\Controllers\Organizer\ReportController;
use App\Http\Controllers\ProfileController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// After login, send each user to the page of their own role.
Route::get('/dashboard', function (Request $request) {
    $user = $request->user();

    if ($user->isAdmin()) {
        return redirect()->route('admin.dashboard');
    }

    if ($user->isOrganizer()) {
        return redirect()->route('organizer.dashboard');
    }

    if ($user->isAttendee()) {
        return redirect()->route('attendee.dashboard');
    }

    // Unknown role value: stop here (this also prevents a redirect loop).
    abort(403, 'Your account has an unknown role.');
})->middleware(['auth', 'verified'])->name('dashboard');

// Temporary role pages. Each page accepts ONLY its own role.
Route::get('/admin/dashboard', function () {
    return view('admin.dashboard');
})->middleware(['auth', 'role:admin'])->name('admin.dashboard');

Route::get('/organizer/dashboard', function () {
    return view('organizer.dashboard');
})->middleware(['auth', 'role:organizer'])->name('organizer.dashboard');

Route::get('/attendee/dashboard', function () {
    return view('attendee.dashboard');
})->middleware(['auth', 'role:attendee'])->name('attendee.dashboard');

// Steps 5, 9 and 10: event management for organizers (index, create, store, edit, update, destroy, close, check-in, report).
Route::middleware(['auth', 'role:organizer'])
    ->prefix('organizer')
    ->name('organizer.')
    ->group(function () {
        Route::resource('events', OrganizerEventController::class)
            ->except(['show']);
        Route::patch('events/{event}/close', [OrganizerEventController::class, 'close'])
            ->name('events.close');
        // Step 9: check-in at the entrance (page + scan).
        Route::get('events/{event}/check-in', [CheckInController::class, 'show'])
            ->name('events.checkin.show');
        Route::post('events/{event}/check-in', [CheckInController::class, 'store'])
            ->middleware('throttle:30,1')
            ->name('events.checkin.store');
        // Step 10: attendance report and CSV export.
        Route::get('events/{event}/report', [ReportController::class, 'show'])
            ->name('events.report.show');
        Route::get('events/{event}/report/export', [ReportController::class, 'export'])
            ->name('events.report.export');
    });

// Step 6: event review for admins (list, details, approve, reject).
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('events', [AdminEventController::class, 'index'])
            ->name('events.index');
        Route::get('events/{event}', [AdminEventController::class, 'show'])
            ->name('events.show');
        Route::patch('events/{event}/approve', [AdminEventController::class, 'approve'])
            ->name('events.approve');
        Route::patch('events/{event}/reject', [AdminEventController::class, 'reject'])
            ->name('events.reject');
    });

// Steps 7 and 8: attendee pages (browse events, register, my registrations, cancel, ticket).
Route::middleware(['auth', 'role:attendee'])
    ->prefix('attendee')
    ->name('attendee.')
    ->group(function () {
        Route::get('events', [AttendeeEventController::class, 'index'])
            ->name('events.index');
        Route::get('events/{event}', [AttendeeEventController::class, 'show'])
            ->name('events.show');
        Route::post('events/{event}/register', [RegistrationController::class, 'store'])
            ->name('events.register');
        Route::get('registrations', [RegistrationController::class, 'index'])
            ->name('registrations.index');
        Route::patch('registrations/{registration}/cancel', [RegistrationController::class, 'cancel'])
            ->name('registrations.cancel');
        Route::get('registrations/{registration}/ticket', [RegistrationController::class, 'ticket'])
            ->name('registrations.ticket');
    });

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
