<?php

use App\Livewire\Settings\Appearance;
use App\Livewire\Settings\Password;
use App\Livewire\Settings\Profile;
use App\Livewire\Users\UserCreate;
use App\Livewire\Users\UserIndex;
use App\Livewire\Users\UserEdit;
use App\Livewire\Users\UserShow;
use App\Livewire\Contacts\Show as ContactShow;
use App\Livewire\Contacts\Index as ContactsIndex;
use App\Livewire\Contacts\Create as ContactsCreate;
use App\Livewire\Contacts\Edit as ContactsEdit;
use App\Livewire\Requests\Show as RequestShow;
use App\Livewire\Requests\Index as RequestsIndex;
use App\Livewire\Requests\Create as RequestsCreate;
use App\Livewire\Requests\Edit as RequestsEdit;
use App\Livewire\Referrals\Index as ReferralsIndex;
use App\Livewire\Referrals\Show as ReferralsShow;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use App\Livewire\Roles\Index as RolesIndex;
use App\Livewire\Roles\Create as RolesCreate;
use App\Livewire\Roles\Edit as RolesEdit;
use App\Livewire\Roles\Show as RolesShow;
use App\Livewire\Settings\UserRequests;
use App\Livewire\Testimonials\TestimonialCreate;
use App\Livewire\Testimonials\TestimonialEdit;
use App\Livewire\Testimonials\TestimonialIndex;
use App\Livewire\Testimonials\TestimonialShow;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::get('/about', function () {
    return view('about');
})->name('about');

Route::get('/services', function () {
    return view('services');
})->name('services');

Route::get('/contact', function () {
    return view('contact-us');
})->name('contact');

Route::get('/individual-tax-fill', function () {
    return view('individual-tax-fill');
})->name('individual-tax-fill');

Route::get('/business-tax-fill', function () {
    return view('business-tax-fill');
})->name('business-tax-fill');

Route::get('/federal-state-tax', function () {
    return view('federal-state-tax');
})->name('federal-state-tax');

Route::get('/fbar-fatca-processing', function () {
    return view('fbar-fatca-processing');
})->name('fbar-fatca-processing');

Route::get('/itin-processing', function () {
    return view('itin-processing');
})->name('itin-processing');

Route::get('/tax-representation', function () {
    return view('tax-representation');
})->name('tax-representation');

Route::get('/amendment-filing', function () {
    return view('amendment-filing');
})->name('amendment-filing');

Route::get('/indian-tax', function () {
    return view('indian-tax');
})->name('indian-tax');

Route::get('/advanced-tax', function () {
    return view('advanced-tax');
})->name('advanced-tax');

Route::get('/entity-formation', function () {
    return view('entity-formation');
})->name('entity-formation');

Route::get('/corporate-tax', function () {
    return view('corporate-tax');
})->name('corporate-tax');

Route::get('/limited-liability-company', function () {
    return view('limited-liability-company');
})->name('limited-liability-company');

Route::get('/payroll', function () {
    return view('payroll');
})->name('payroll');

Route::get('/book-keeping', function () {
    return view('book-keeping');
})->name('book-keeping');

Route::get('/refund', function () {
    return view('refund');
})->name('refund');

Route::get('/referral', function () {
    return view('referral');
})->name('referral');

Route::get('/refund-estimate', function () {
    return view('refund-estimate');
})->name('refund-estimate');

Route::get('/refund-status', function () {
    return view('refund-status');
})->name('refund-status');

Route::get('/refund-status-detail', function () {
    return view('refund-status-detail');
})->name('refund-status-detail');

Route::get('/price', function () {
    return view('price');
})->name('price');

Route::get('/accounting-bookkeeping-services', function () {
    return view('accounting-bookkeeping-services');
})->name('accounting-bookkeeping-services');

Route::get('/privacy-policy', function () {
    return view('privacy-policy');
})->name('privacy-policy');

Route::get('/terms', function () {
    return view('terms');
})->name('terms');

Route::get('dashboard', function () {
    $totalUsers = 0;
    $totalRequests = 0;
    $totalContacts = 0;
    $pendingRequests = collect();

    if (Schema::hasTable('users')) {
        $totalUsers = \App\Models\User::count();
    }

    if (Schema::hasTable('requests')) {
        $totalRequests = \App\Models\Request::count();
        $pendingRequests = \App\Models\Request::where('status', 'pending')
            ->latest()
            ->take(10)
            ->get();
    }

    if (Schema::hasTable('contacts')) {
        $totalContacts = \App\Models\Contact::count();
    }

    return view('dashboard', compact(
        'totalUsers',
        'totalRequests',
        'totalContacts',
        'pendingRequests'
    ));
})
    ->middleware(['auth', 'verified'])
    ->middleware('role:Admin|Editor')
    ->name('dashboard');

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', 'settings/profile');
    Route::get('settings/profile', Profile::class)->name('settings.profile');
    Route::get('settings/password', Password::class)->name('settings.password');
    Route::get('settings/user-requests', UserRequests::class)->name('settings.user-requests');
    // Route::get('settings/appearance', Appearance::class)->name('settings.appearance');

    Route::middleware(['role:Admin|Editor'])->group(function () {
        // Legacy Contacts officially deprecated (migrated to /staff/contacts)
    });

    Route::middleware(['role:Admin|Editor'])->group(function () {
        Route::get('requests', RequestsIndex::class)->name('requests.index');
        Route::get('/requests/{id}/show', RequestShow::class)->name('requests.show');
        // Legacy Request creation & editing officially deprecated.
    });
    // Referrals: only index and show (no create/edit/delete in admin); restricted by permissions via @can in views
    Route::middleware(['permission:view referral'])->group(function () {
        Route::get('referrals', ReferralsIndex::class)->name('referrals.index');
        Route::get('/referrals/{id}/show', ReferralsShow::class)->name('referrals.show');
    });

    Route::middleware(['role:Admin'])->group(function () {
        Route::get('users', UserIndex::class)->name('users.index');
        Route::get('users/create', UserCreate::class)->name('users.create');
        Route::post('users/create', [UserCreate::class, 'store'])->name('users.create');
        Route::get('users/{user_id}/edit', UserEdit::class)->name('users.edit');
        Route::delete('users/{user_id}/delete', UserIndex::class)->name('users.destroy');
        Route::get('/users/{id}/show', UserShow::class)->name('users.show');

        Route::get('/roles', RolesIndex::class)->name('roles.index');
        Route::get('/roles/create', RolesCreate::class)->name('roles.create');
        Route::get('/roles/{id}/edit', RolesEdit::class)->name('roles.edit');
        Route::get('/roles/{id}/show', RolesShow::class)->name('roles.show');
    });

    // Blog admin (accessible to Admin and Editor)
    Route::middleware(['role:Admin|Editor'])->group(function () {
        Route::get('blogs', \App\Livewire\Blogs\BlogIndex::class)->name('blogs.index');
        Route::get('blogs/create', \App\Livewire\Blogs\BlogCreate::class)->name('blogs.create');
        Route::post('blogs/create', [\App\Livewire\Blogs\BlogCreate::class, 'submit'])->name('blogs.store');
        Route::get('blogs/{blog}/edit', \App\Livewire\Blogs\BlogEdit::class)->name('blogs.edit');
        Route::post('blogs/{blog}/edit', [\App\Livewire\Blogs\BlogEdit::class, 'submit'])->name('blogs.update');
        Route::get('blogs/{blog}/show', \App\Livewire\Blogs\BlogShow::class)->name('blogs.show');
        Route::delete('blogs/{blog}/delete', [\App\Http\Controllers\BlogController::class, 'destroy'])->name('blogs.destroy');

        Route::get('testimonials', TestimonialIndex::class)->name('testimonials.index');
        Route::get('testimonials/create', TestimonialCreate::class)->name('testimonials.create');
        Route::post('testimonials/create', [TestimonialCreate::class, 'submit'])->name('testimonials.store');
        Route::get('testimonials/{testimonial}/edit', TestimonialEdit::class)->name('testimonials.edit');
        Route::post('testimonials/{testimonial}/edit', [TestimonialEdit::class, 'submit'])->name('testimonials.update');
        Route::get('testimonials/{testimonial}/show', TestimonialShow::class)->name('testimonials.show');
    });
});

// ============================================================
// NEW: Public Intake & Service Flows
// ============================================================

// Smart Service Selector (AI-powered triage)
Route::get('/get-started', function () {
    return view('intake.service-selector');
})->name('get-started');

// Intake flows by service type
Route::prefix('intake')->name('intake.')->group(function () {
    Route::get('/individual', function () {
        return view('intake.individual');
    })->name('individual');

    Route::get('/business', function () {
        return view('intake.business');
    })->name('business');

    Route::get('/cpa-outsourcing', function () {
        return view('intake.cpa-outsourcing');
    })->name('cpa-outsourcing');

    Route::get('/fbar-fatca', function () {
        return view('intake.fbar-fatca');
    })->name('fbar-fatca');

    Route::get('/itin', function () {
        return view('intake.itin');
    })->name('itin');

    Route::get('/entity-formation', function () {
        return view('intake.entity-formation');
    })->name('entity-formation');

    Route::get('/bookkeeping', function () {
        return view('intake.bookkeeping');
    })->name('bookkeeping');

    // Intake confirmation / next steps
    Route::get('/confirmation/{uuid}', function (string $uuid) {
        $lead = \App\Models\Lead::where('uuid', $uuid)->firstOrFail();
        return view('intake.confirmation', compact('lead'));
    })->name('confirmation');
});

// Pricing / Engagement
Route::get('/pricing', function () {
    return view('pricing');
})->name('pricing');

// FAQ
Route::get('/faq', function () {
    return view('faq');
})->name('faq');

require __DIR__ . '/auth.php';

// Public blog routes
Route::get('/blog', [\App\Http\Controllers\BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{slug}', [\App\Http\Controllers\BlogController::class, 'show'])->name('blog.show');
