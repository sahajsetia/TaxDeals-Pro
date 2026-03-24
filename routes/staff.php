<?php

/**
 * Internal Staff / Admin Routes
 * All routes require authentication + Staff/Admin/Preparer/Reviewer role
 * Prefix: /staff
 */

use App\Models\Lead;
use App\Models\ReviewPacket;
use App\Models\TaxCase;
use App\Http\Controllers\Staff\ReportsController;
use App\Http\Controllers\Staff\ClientControlController;
use App\Http\Controllers\Staff\ClientFileHubController;
use App\Http\Controllers\Staff\WorkspaceSurfaceController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'role:Admin|Staff|Preparer|Reviewer'])->prefix('staff')->name('staff.')->group(function () {

    // Staff Dashboard (overview stats)
    Route::get('/', function () {
        return view('staff.dashboard');
    })->name('dashboard');

    // Staff workspace surfaces
    Route::get('/workspace/search', [WorkspaceSurfaceController::class, 'search'])->name('workspace.search');
    Route::get('/workspace/activity', [WorkspaceSurfaceController::class, 'activity'])->name('workspace.activity');
    Route::post('/workspace/saved-views', [WorkspaceSurfaceController::class, 'storeSavedView'])->name('workspace.saved-views.store');
    Route::delete('/workspace/saved-views/{savedView}', [WorkspaceSurfaceController::class, 'destroySavedView'])->name('workspace.saved-views.destroy');
    Route::post('/workspace/favorites/toggle', [WorkspaceSurfaceController::class, 'toggleFavorite'])->name('workspace.favorites.toggle');

    // Lead Triage Dashboard
    Route::get('/leads', function () {
        return view('staff.leads.index');
    })->name('leads.index');

    Route::get('/leads/{lead}', function (Lead $lead) {
        return view('staff.leads.show', compact('lead'));
    })->name('leads.show');

    // Case Workbench
    Route::get('/cases', function () {
        return view('staff.cases.index');
    })->name('cases.index');

    // Client operating system surfaces
    Route::get('/clients', [ClientControlController::class, 'index'])->name('clients.index');
    Route::get('/clients/{client}', [ClientControlController::class, 'show'])->name('clients.show');
    Route::patch('/clients/{client}', [ClientControlController::class, 'update'])
        ->middleware(['role:Admin|Staff'])
        ->name('clients.update');

    // Central file hub
    Route::get('/files', [ClientFileHubController::class, 'index'])->name('files.index');
    Route::post('/files', [ClientFileHubController::class, 'store'])->name('files.store');
    Route::get('/files/{document}/download', [ClientFileHubController::class, 'download'])->name('files.download');

    // Bookkeeping Command Center
    Route::get('/bookkeeping', function () {
        return view('staff.bookkeeping.index');
    })->name('bookkeeping.index');

    Route::get('/cases/{case}', function (TaxCase $case) {
        return view('staff.cases.show', compact('case'));
    })->name('cases.show');

    // Reviewer Console
    Route::middleware(['role:Admin|Reviewer'])->group(function () {
        Route::get('/reviews', function () {
            return view('staff.reviews.index');
        })->name('reviews.index');

        Route::get('/reviews/{reviewPacket}', function (ReviewPacket $reviewPacket) {
            return view('staff.reviews.show', compact('reviewPacket'));
        })->name('reviews.show');
    });

    // Bookings Management
    Route::get('/bookings', function () {
        return view('staff.bookings.index');
    })->name('bookings.index');

    // Communications
    Route::get('/communications', function () {
        return view('staff.communications.index');
    })->name('communications.index');

    // Contacts (Staff-native)
    Route::get('/contacts', \App\Livewire\Staff\Contacts\Index::class)->name('contacts.index');
    Route::get('/contacts/create', \App\Livewire\Staff\Contacts\Create::class)->name('contacts.create');
    Route::get('/contacts/{contact_id}/edit', \App\Livewire\Staff\Contacts\Edit::class)->name('contacts.edit');
    Route::get('/contacts/{id}/show', \App\Livewire\Staff\Contacts\Show::class)->name('contacts.show');

    Route::get('/communications/{communication}', function () {
        return view('staff.communications.show');
    })->name('communications.show');

    // AI Operations Monitor
    Route::middleware(['role:Admin|Staff'])->group(function () {
        Route::get('/ai-runs', function () {
            return view('staff.ai-runs.index');
        })->name('ai-runs.index');

        Route::get('/ai-runs/{aiRun}', function () {
            return view('staff.ai-runs.show');
        })->name('ai-runs.show');
    });

    // Audit Logs
    Route::middleware(['role:Admin'])->group(function () {
        Route::get('/audit-logs', function () {
            return view('staff.audit-logs.index');
        })->name('audit-logs.index');
    });

    // Organizations
    Route::get('/organizations', function () {
        return view('staff.organizations.index');
    })->name('organizations.index');

    Route::get('/organizations/{organization}', function () {
        return view('staff.organizations.show');
    })->name('organizations.show');

    // Reports
    Route::middleware(['role:Admin|Staff'])->group(function () {
        Route::get('/reports', [ReportsController::class, 'index'])->name('reports.index');
        Route::get('/reports/export/{format}', [ReportsController::class, 'export'])
            ->whereIn('format', ['csv', 'json'])
            ->name('reports.export');
        Route::post('/reports/snapshots', [ReportsController::class, 'storeSnapshot'])->name('reports.snapshots.store');
        Route::get('/reports/snapshots/{snapshot}/{format}', [ReportsController::class, 'downloadSnapshot'])
            ->whereIn('format', ['csv', 'json'])
            ->name('reports.snapshots.download');
    });
});
