<?php

/**
 * Client Portal Routes
 * All routes require authentication + Client role
 * Prefix: /portal
 */

use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'role:Client'])->prefix('portal')->name('portal.')->group(function () {

    // Dashboard
    Route::get('/', function () {
        return view('portal.dashboard');
    })->name('dashboard');

    // Case Management (client view)
    Route::get('/cases', function () {
        return view('portal.cases.index');
    })->name('cases.index');

    Route::get('/cases/{case}', function () {
        return view('portal.cases.show');
    })->name('cases.show');

    // Document Upload Center
    Route::get('/uploads', function () {
        return view('portal.uploads.index');
    })->name('uploads.index');

    Route::get('/uploads/{case}', function () {
        return view('portal.uploads.case');
    })->name('uploads.case');

    // Missing Items / Checklist
    Route::get('/checklist', function () {
        return view('portal.checklist.index');
    })->name('checklist.index');

    Route::get('/checklist/{case}', function () {
        return view('portal.checklist.case');
    })->name('checklist.case');

    // Q&A - Follow-up clarifications
    Route::get('/questions', function () {
        return view('portal.questions.index');
    })->name('questions.index');

    Route::get('/questions/{case}', function () {
        return view('portal.questions.case');
    })->name('questions.case');

    // Engagement & Signatures
    Route::get('/engagement/{case}', function () {
        return view('portal.engagement.show');
    })->name('engagement.show');

    // Messages / Communications
    Route::get('/messages', function () {
        return view('portal.messages.index');
    })->name('messages.index');

    // Profile / Settings
    Route::get('/profile', function () {
        return view('portal.profile');
    })->name('profile');

    // Bookings
    Route::get('/bookings', function () {
        return view('portal.bookings.index');
    })->name('bookings.index');
});
