<?php

/**
 * API Routes
 * Used by Livewire components, AI agents, and future mobile app
 */

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Authenticated API routes
Route::middleware('auth:sanctum')->group(function () {

    // Current user
    Route::get('/user', function (Request $request) {
        return $request->user()->load('roles');
    });

    // Leads API
    Route::prefix('leads')->name('api.leads.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Api\LeadController::class, 'index'])->name('index');
        Route::post('/', [\App\Http\Controllers\Api\LeadController::class, 'store'])->name('store');
        Route::get('/{lead}', [\App\Http\Controllers\Api\LeadController::class, 'show'])->name('show');
        Route::put('/{lead}', [\App\Http\Controllers\Api\LeadController::class, 'update'])->name('update');
        Route::post('/{lead}/assign', [\App\Http\Controllers\Api\LeadController::class, 'assign'])->name('assign');
        Route::post('/{lead}/convert', [\App\Http\Controllers\Api\LeadController::class, 'convert'])->name('convert');
    });

    // Cases API
    Route::prefix('cases')->name('api.cases.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Api\CaseController::class, 'index'])->name('index');
        Route::post('/', [\App\Http\Controllers\Api\CaseController::class, 'store'])->name('store');
        Route::get('/{case}', [\App\Http\Controllers\Api\CaseController::class, 'show'])->name('show');
        Route::put('/{case}', [\App\Http\Controllers\Api\CaseController::class, 'update'])->name('update');
        Route::post('/{case}/transition', [\App\Http\Controllers\Api\CaseController::class, 'transition'])->name('transition');
    });

    // Documents API
    Route::prefix('documents')->name('api.documents.')->group(function () {
        Route::post('/upload', [\App\Http\Controllers\Api\DocumentController::class, 'upload'])->name('upload');
        Route::get('/{document}/download', [\App\Http\Controllers\Api\DocumentController::class, 'download'])->name('download');
        Route::delete('/{document}', [\App\Http\Controllers\Api\DocumentController::class, 'destroy'])->name('destroy');
    });

    // AI Agent trigger endpoints
    Route::prefix('ai')->name('api.ai.')->middleware('role:Admin|Staff|Preparer')->group(function () {
        Route::post('/classify-document', [\App\Http\Controllers\Api\AiController::class, 'classifyDocument'])->name('classify-document');
        Route::post('/qualify-lead', [\App\Http\Controllers\Api\AiController::class, 'qualifyLead'])->name('qualify-lead');
        Route::post('/generate-checklist', [\App\Http\Controllers\Api\AiController::class, 'generateChecklist'])->name('generate-checklist');
        Route::post('/draft-communication', [\App\Http\Controllers\Api\AiController::class, 'draftCommunication'])->name('draft-communication');
        Route::post('/generate-review', [\App\Http\Controllers\Api\AiController::class, 'generateReview'])->name('generate-review');
        Route::post('/compliance-check', [\App\Http\Controllers\Api\AiController::class, 'complianceCheck'])->name('compliance-check');
    });

    // Service Types
    Route::get('/service-types', function () {
        return \App\Models\ServiceType::active()->get();
    })->name('api.service-types');
});

// Public API routes (no auth required)
Route::prefix('public')->name('api.public.')->group(function () {

    // AI Intake (public-facing lead qualification)
    Route::post('/intake', [\App\Http\Controllers\Api\IntakeController::class, 'submit'])->name('intake');

    // Booking
    Route::post('/booking', [\App\Http\Controllers\Api\BookingController::class, 'store'])->name('booking');
    Route::get('/available-slots', [\App\Http\Controllers\Api\BookingController::class, 'availableSlots'])->name('available-slots');

    // Service types (public listing)
    Route::get('/services', function () {
        return \App\Models\ServiceType::active()->get(['id', 'name', 'slug', 'description', 'icon', 'category', 'base_price']);
    })->name('services');
});
