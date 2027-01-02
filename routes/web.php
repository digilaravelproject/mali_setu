<?php

use App\Http\Controllers\VolunteerDirectoryController;

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminTableExportController;
use App\Http\Controllers\Admin\AppVersionController;
use App\Http\Controllers\Admin\BlogCategoryManagementController;
use App\Http\Controllers\Admin\BlogManagementController;
use App\Http\Controllers\Admin\BusinessManagementController;
use App\Http\Controllers\Admin\CastManagementController;
use App\Http\Controllers\Admin\CategoryManagementController;
use App\Http\Controllers\Admin\DonationManagementController;
use App\Http\Controllers\Admin\EducationManagementController;
use App\Http\Controllers\Admin\HomepageHeroController;
use App\Http\Controllers\Admin\JobManagementController;
use App\Http\Controllers\Admin\LocationManagementController;
use App\Http\Controllers\Admin\MatrimonyManagementController;
use App\Http\Controllers\Admin\NotificationManagementController;
use App\Http\Controllers\Admin\PaymentManagementController;
use App\Http\Controllers\Admin\PlanManagementController;
use App\Http\Controllers\Admin\SupportNumberController;
use App\Http\Controllers\Admin\TeamManagementController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Admin\VolunteerManagementController;
use App\Http\Controllers\Admin\WebinarManagementController;
use App\Http\Controllers\AppUpdateController;
use App\Http\Controllers\WebinarController;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;

Route::get('/test-mail', function () {

    Mail::raw('This is a test email from Laravel.', function ($message) {
        $message->to('darshankondekar01@gmail.com')
            ->subject('Laravel Test Email');
    });

    return 'Test email sent successfully!';
});

use App\Http\Controllers\Admin\BloggerManagementController;
use App\Http\Controllers\BlogCommentController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\CCAvenueController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DonationController;
use App\Http\Controllers\MatrimonyController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PublicHomeController;
use App\Http\Controllers\ReferralController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\VolunteerController;
use App\Http\Controllers\WebAuthController;
use App\Http\Controllers\UserNotificationController;

// Public route
Route::get('/', PublicHomeController::class)->name('home');

// Public device-aware app store link.
Route::get('/app', AppUpdateController::class)->name('app.update');

// Route::get('/blog/{id}', [BlogManagementController::class, 'show'])
//     ->name('blog.show');

Route::get('/privacy-policy', [PageController::class, 'privacyPolicy'])->name('privacy-policy');
Route::get('/terms-condition', [PageController::class, 'termsCondition'])->name('terms-condition');
Route::get('/contact-us', [PageController::class, 'contactUs'])->name('contact-us');
Route::get('/payment/redirect-back', [CCAvenueController::class, 'paymentRedirectBack'])->name('payment.redirect-back');
Route::get('/payment/summary/{order_id}', [CCAvenueController::class, 'paymentSummary'])->name('payment.summary');
Route::get('/payment/summary/{order_id}/back', [CCAvenueController::class, 'paymentSummaryBack'])->name('payment.summary.back');

// Public Blog Routes
Route::get('/blog/{id}', [BlogController::class, 'showPublic'])->name('blog.public.show');
Route::get('/blogs/{id}', [BlogController::class, 'showPublic'])->name('blogs.public.show');
Route::post('/blogs/{id}/like', [BlogController::class, 'likePublic'])->name('blogs.public.like');

// Guest (Before-Login) Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [WebAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [WebAuthController::class, 'login']);

    Route::get('/register', [WebAuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [WebAuthController::class, 'register']);

    Route::get('/forgot-password', [WebAuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password/otp', [WebAuthController::class, 'sendOtp'])->name('password.otp.send');
    Route::post('/verify-otp', [WebAuthController::class, 'verifyOtp'])->name('password.otp.verify');
    Route::post('/reset-password', [WebAuthController::class, 'resetPassword'])->name('password.update');

    Route::get('/auth/google', [WebAuthController::class, 'redirectToGoogle'])->name('auth.google');
    Route::get('/auth/google/callback', [WebAuthController::class, 'handleGoogleCallback'])->name('auth.google.callback');
});

// Protected (After-Login) Routes
Route::middleware(['auth', 'redirect.admin'])->group(function () {
    Route::post('/logout', [WebAuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/help', [\App\Http\Controllers\HelpVideoController::class, 'index'])->name('help.index');
    Route::get('/help/{id}', [\App\Http\Controllers\HelpVideoController::class, 'show'])->whereNumber('id')->name('help.show');
    Route::get('/dashboard/referrals', [ReferralController::class, 'index'])->name('referrals.index');
    Route::get('/dashboard/businesses/search', [DashboardController::class, 'searchDirectoryBusinesses'])->name('dashboard.businesses.search');
    Route::post('/dashboard/profile', [DashboardController::class, 'updateProfile'])->name('dashboard.profile.update');
    Route::post('/dashboard/change-password', [DashboardController::class, 'changePassword'])->name('dashboard.password.change');
    Route::delete('/dashboard/delete-account', [DashboardController::class, 'deleteAccount'])->name('dashboard.account.delete');
    Route::post('/dashboard/update-location', [DashboardController::class, 'updateLocation'])->name('dashboard.update-location');
    Route::post('/dashboard/convert-to-volunteer', [DashboardController::class, 'convertToVolunteer'])->name('dashboard.volunteer.convert');
    Route::get('/dashboard/notifications/{notification}', [UserNotificationController::class, 'open'])->name('notifications.open');
    Route::post('/dashboard/notifications/read-all', [UserNotificationController::class, 'markAllAsRead'])->name('notifications.read-all');

    // Dedicated Business Management & Directory Routes (Decoupled & Standard MVC)
    Route::get('/dashboard/business/browse', [BusinessController::class, 'browse'])->name('dashboard.business.browse');
    Route::get('/dashboard/business/profile/{id}', [BusinessController::class, 'show'])->name('dashboard.business.show');
    Route::post('/dashboard/business/reviews', [BusinessController::class, 'storeReview'])->name('dashboard.business.reviews.store');

    // Dedicated Business Management Console Route
    Route::get('/dashboard/business', [BusinessController::class, 'index'])->name('dashboard.business.index');
    Route::get('/dashboard/business/create', [BusinessController::class, 'create'])->name('dashboard.business.create');
    Route::get('/dashboard/business/edit', [BusinessController::class, 'edit'])->name('dashboard.business.edit');

    // Business Enterprise & Dependent Modules (Products, Services, Jobs, Razorpay Subscriptions)
    Route::prefix('dashboard/business')->name('dashboard.business.')->group(function () {
        Route::get('subscription', [BusinessController::class, 'selectSubscription'])->name('subscription');
        Route::post('register', [BusinessController::class, 'registerBusiness'])->name('register');
        Route::post('update', [BusinessController::class, 'updateBusiness'])->name('update');
        Route::delete('delete', [BusinessController::class, 'deleteBusiness'])->name('delete');
        Route::post('subscribe', [BusinessController::class, 'createBusinessOrder'])->name('subscribe');
        Route::post('verify-payment', [BusinessController::class, 'verifyBusinessPayment'])->name('verify-payment');

        // Products Catalog CRUD
        Route::post('products', [BusinessController::class, 'addProduct'])->name('products.add');
        Route::get('products/{id}', [BusinessController::class, 'showProduct'])->name('products.show');
        Route::put('products/{id}', [BusinessController::class, 'updateProduct'])->name('products.update');
        Route::delete('products/{id}', [BusinessController::class, 'deleteProduct'])->name('products.delete');

        // Services Catalog CRUD
        Route::post('services', [BusinessController::class, 'addService'])->name('services.add');
        Route::get('services/{id}', [BusinessController::class, 'showService'])->name('services.show');
        Route::put('services/{id}', [BusinessController::class, 'updateService'])->name('services.update');
        Route::delete('services/{id}', [BusinessController::class, 'deleteService'])->name('services.delete');

        Route::post('enquiries', [BusinessController::class, 'storeEnquiry'])->name('enquiries.store');
        Route::get('enquiries', [BusinessController::class, 'enquiries'])->name('enquiries.index');
        Route::get('enquiries/{enquiry}', [BusinessController::class, 'showEnquiry'])->name('enquiries.show');

        // Jobs Hub CRUD & Applicant tracking
        Route::post('jobs', [BusinessController::class, 'addJob'])->name('jobs.add');
        Route::post('jobs/apply', [BusinessController::class, 'applyJob'])->name('jobs.apply');
        Route::post('jobs/{id}/update', [BusinessController::class, 'updateJob'])->name('jobs.update');
        Route::delete('jobs/{id}', [BusinessController::class, 'deleteJob'])->name('jobs.delete');
        Route::post('jobs/{id}/toggle', [BusinessController::class, 'toggleJob'])->name('jobs.toggle');
        Route::post('applications/{id}/status', [BusinessController::class, 'updateApplicationStatus'])->name('applications.status');
    });

    // ── Matrimony Module ──────────────────────────────────────────────────
    Route::prefix('dashboard/matrimony')->name('matrimony.')->group(function () {
        Route::get('/', [MatrimonyController::class, 'index'])->name('index');
        Route::get('/create', [MatrimonyController::class, 'create'])->name('create');
        Route::get('/subscription', [MatrimonyController::class, 'selectSubscription'])->name('subscription');
        Route::post('/create', [MatrimonyController::class, 'store'])->name('store');
        Route::get('/edit', [MatrimonyController::class, 'edit'])->name('edit');
        Route::post('/update', [MatrimonyController::class, 'update'])->name('update');
        Route::delete('/delete', [MatrimonyController::class, 'destroy'])->name('delete');
        Route::get('/browse', [MatrimonyController::class, 'browse'])->name('browse');
        Route::get('/profile/{id}', [MatrimonyController::class, 'show'])->name('show');
        Route::post('/request/send', [MatrimonyController::class, 'sendRequest'])->name('request.send');
        Route::post('/report-user', [MatrimonyController::class, 'reportUser'])->name('report');
        Route::post('/block-user', [MatrimonyController::class, 'toggleBlock'])->name('block.toggle');
        Route::get('/requests', [MatrimonyController::class, 'requests'])->name('requests');
        Route::post('/request/{id}/respond', [MatrimonyController::class, 'respondRequest'])->name('request.respond');
        Route::get('/conversations', [MatrimonyController::class, 'conversations'])->name('conversations');
        Route::get('/chat/{conversationId}', [MatrimonyController::class, 'chat'])->name('chat');
        Route::post('/chat/send', [MatrimonyController::class, 'sendMessage'])->name('chat.send');
        Route::get('/chat/{conversationId}/fetch', [MatrimonyController::class, 'fetchMessages'])->name('chat.fetch');
        Route::post('/subscribe', [MatrimonyController::class, 'subscribe'])->name('subscribe');
        Route::post('/verify-payment', [MatrimonyController::class, 'verifyPayment'])->name('verify-payment');
    });

    // ── Subscription Module ───────────────────────────────────────────────
    Route::prefix('dashboard/subscriptions')->name('subscriptions.')->group(function () {
        Route::get('/', [SubscriptionController::class, 'index'])->name('index');
        Route::get('/{id}', [SubscriptionController::class, 'show'])->name('show');
        Route::get('/{id}/invoice', [SubscriptionController::class, 'invoice'])->name('invoice');
    });

    // ── Pages & Applied Jobs Utilities ────────────────────────────────────
    Route::get('/dashboard/privacy-policy', [DashboardController::class, 'privacyPolicy'])->name('dashboard.privacy-policy');
    Route::get('/dashboard/terms-conditions', [DashboardController::class, 'termsConditions'])->name('dashboard.terms-conditions');
    Route::get('/dashboard/contact-support', [DashboardController::class, 'contactSupport'])->name('dashboard.contact-support');
    Route::get('/dashboard/jobs/applied', [DashboardController::class, 'appliedJobs'])->name('dashboard.jobs.applied');

    // ── Donation Intent Checkout ──────────────────────────────────────────
    Route::get('/dashboard/donations/suggest', [DonationController::class, 'suggestCause'])->name('dashboard.donations.suggest');
    Route::post('/dashboard/donations/checkout', [DonationController::class, 'createOrder'])->name('dashboard.donations.checkout');
    Route::post('/dashboard/donations/verify', [DonationController::class, 'verifyPayment'])->name('dashboard.donations.verify');

    // ── Volunteers Module ─────────────────────────────────────────────────
    Route::prefix('dashboard/volunteers')->name('volunteers.')->group(function () {
        Route::get('/directory', [VolunteerDirectoryController::class, 'index'])->name('directory');
        Route::get('/directory/{id}', [VolunteerDirectoryController::class, 'show'])->whereNumber('id')->name('details');
        Route::get('/directory/{id}/tree', [VolunteerDirectoryController::class, 'tree'])->whereNumber('id')->name('tree');
        Route::get('/', [VolunteerController::class, 'index'])->name('index');
        Route::post('/profile', [VolunteerController::class, 'updateProfile'])->name('profile.update');
        Route::get('/browse', [VolunteerController::class, 'browse'])->name('browse');
        Route::get('/opportunity/{id}', [VolunteerController::class, 'show'])->name('opportunity.show');
        Route::post('/opportunity/apply', [VolunteerController::class, 'apply'])->name('opportunity.apply');
        Route::post('/application/{id}/withdraw', [VolunteerController::class, 'withdraw'])->name('application.withdraw');
    });

    // ── Blog Module ───────────────────────────────────────────────────────
    Route::prefix('dashboard/blogs')->name('blogs.')->group(function () {
        Route::get('/', [BlogController::class, 'index'])->name('index');
        Route::get('/create', [BlogController::class, 'create'])->name('create');
        Route::post('/', [BlogController::class, 'store'])->name('store');
        Route::get('/{id}', [BlogController::class, 'show'])->name('show');
        Route::get('/{id}/edit', [BlogController::class, 'edit'])->name('edit');
        Route::post('/{id}/update', [BlogController::class, 'update'])->name('update');
        Route::delete('/{id}', [BlogController::class, 'destroy'])->name('destroy');
        Route::post('/{id}/like', [BlogController::class, 'like'])->name('like');
        Route::post('/{blogId}/comments', [BlogCommentController::class, 'store'])->name('comments.store');
        Route::delete('/comments/{id}', [BlogCommentController::class, 'destroy'])->name('comments.destroy');
    });

    Route::prefix('dashboard/webinars')->name('webinars.')->group(function () {
        Route::get('/', [WebinarController::class, 'index'])->name('index');
        Route::get('/my-registrations', [WebinarController::class, 'myRegistrations'])->name('my');
        Route::get('/{webinar}', [WebinarController::class, 'show'])->name('show');
        Route::post('/{webinar}/register', [WebinarController::class, 'register'])->name('register');
        Route::post('/{webinar}/comments', [WebinarController::class, 'comment'])->name('comment');
        Route::get('/{webinar}/join/live', [WebinarController::class, 'join'])->name('join');
        Route::get('/{webinar}/join/token', [WebinarController::class, 'token'])->name('token')->middleware('throttle:30,1');
        Route::match(['get', 'post'], '/{webinar}/live/comments', [WebinarController::class, 'liveComments'])->name('live-comments')->middleware('throttle:60,1');
        Route::get('/{webinar}/live/controls', [WebinarController::class, 'controls'])->name('controls')->middleware('throttle:60,1');
    });
});

Route::resource('heroes', HomepageHeroController::class)
    ->middleware(['auth', 'role:admin', 'admin.permission:homepage_heroes']);

// Admin Authentication Routes
Route::prefix('admin')->name('admin.')->group(function () {
    // Guest admin routes
    Route::middleware('guest')->group(function () {
        Route::get('login', [AdminAuthController::class, 'showLoginForm'])->name('login');
        Route::post('login', [AdminAuthController::class, 'login'])->name('login.post');
    });

    // Authenticated admin routes
    Route::middleware(['auth', 'role:admin', 'admin.permission'])->group(function () {
        Route::post('logout', [AdminAuthController::class, 'logout'])->name('logout');

        Route::prefix('teams')->name('teams.')->middleware('admin.super')->group(function () {
            Route::get('/', [TeamManagementController::class, 'index'])->name('index');
            Route::get('/create', [TeamManagementController::class, 'create'])->name('create');
            Route::post('/', [TeamManagementController::class, 'store'])->name('store');
            Route::get('/{team}/edit', [TeamManagementController::class, 'edit'])->name('edit');
            Route::put('/{team}', [TeamManagementController::class, 'update'])->name('update');
            Route::patch('/{team}/toggle', [TeamManagementController::class, 'toggle'])->name('toggle');
            Route::delete('/{team}', [TeamManagementController::class, 'destroy'])->name('destroy');
        });

        // Dashboard
        Route::get('dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('dashboard/subscription-expiries', [AdminDashboardController::class, 'subscriptionExpiries'])->name('dashboard.subscription-expiries');
        Route::get('analytics', [AdminDashboardController::class, 'analytics'])->name('analytics');

        Route::prefix('locations')->name('locations.')->group(function () {
            Route::get('/', [LocationManagementController::class, 'index'])->name('index');
            Route::get('/states', [LocationManagementController::class, 'states'])->name('states.index');
            Route::get('/districts', [LocationManagementController::class, 'districts'])->name('districts.index');
            Route::get('/talukas', [LocationManagementController::class, 'talukas'])->name('talukas.index');
            Route::get('/city-villages', [LocationManagementController::class, 'localities'])->name('localities.index');
            Route::post('/sync', [LocationManagementController::class, 'sync'])->name('sync');
        });

        Route::prefix('webinars')->name('webinars.')->group(function () {
            Route::get('/', [WebinarManagementController::class, 'index'])->name('index');
            Route::get('/create', [WebinarManagementController::class, 'create'])->name('create');
            Route::post('/', [WebinarManagementController::class, 'store'])->name('store');
            Route::get('/counts', [WebinarManagementController::class, 'counts'])->name('counts');
            Route::post('/{webinar}/go-live/attendance', [WebinarManagementController::class, 'attendance'])->name('attendance')->middleware('throttle:60,1');
            Route::get('/{webinar}/registrations', [WebinarManagementController::class, 'registrations'])->name('registrations');
            Route::get('/{webinar}/edit', [WebinarManagementController::class, 'edit'])->name('edit');
            Route::put('/{webinar}', [WebinarManagementController::class, 'update'])->name('update');
            Route::get('/{webinar}/go-live', [WebinarManagementController::class, 'goLive'])->name('go-live');
            Route::get('/{webinar}/go-live/token', [WebinarManagementController::class, 'token'])->name('token')->middleware('throttle:30,1');
            Route::match(['get', 'post'], '/{webinar}/go-live/comments', [WebinarManagementController::class, 'comments'])->name('comments')->middleware('throttle:60,1');
            Route::post('/{webinar}/go-live/participant-control', [WebinarManagementController::class, 'controlParticipant'])->name('participant-control')->middleware('throttle:60,1');
            Route::get('/{webinar}/go-live/participants/{user}', [WebinarManagementController::class, 'participant'])->name('participant')->middleware('throttle:60,1');
            Route::post('/{webinar}/recording/chunks', [WebinarManagementController::class, 'uploadRecordingChunk'])->name('recording.upload')->middleware('throttle:240,1');
            Route::get('/{webinar}/recording', [WebinarManagementController::class, 'recording'])->name('recording.show');
            Route::delete('/{webinar}', [WebinarManagementController::class, 'destroy'])->name('destroy');
        });

        // User Management Routes
        Route::prefix('users')->name('users.')->group(function () {
            Route::get('/{id}/tree', [VolunteerDirectoryController::class, 'tree'])->whereNumber('id')->name('tree');
            Route::get('/', [UserManagementController::class, 'index'])->name('index');
            Route::get('/pending', [UserManagementController::class, 'pending'])->name('pending');
            Route::get('/create', [UserManagementController::class, 'create'])->name('create');
            Route::post('/', [UserManagementController::class, 'store'])->name('store');
            Route::post('/{id}/approve-certificate', [UserManagementController::class, 'approveCertificate'])->name('approve-certificate');
            Route::post('/{id}/reject-certificate', [UserManagementController::class, 'rejectCertificate'])->name('reject-certificate');
            Route::get('/{id}', [UserManagementController::class, 'show'])->name('show');
            Route::get('/{id}/edit', [UserManagementController::class, 'edit'])->name('edit');
            Route::put('/{id}', [UserManagementController::class, 'update'])->name('update');
            Route::delete('/{id}', [UserManagementController::class, 'destroy'])->name('destroy');
            Route::post('/{id}/suspend', [UserManagementController::class, 'suspend'])->name('suspend');
            Route::post('/{id}/activate', [UserManagementController::class, 'activate'])->name('activate');
            Route::post('/{id}/verify', [UserManagementController::class, 'verify'])->name('verify');
            Route::get('/verification/pending', [UserManagementController::class, 'pendingVerifications'])->name('verification.pending');
            Route::get('/{id}/pdf', [UserManagementController::class, 'downloadPdf'])->name('pdf');
        });

        // Category Management Routes
        Route::prefix('category')->name('category.')->group(function () {
            Route::get('/', [CategoryManagementController::class, 'index'])->name('index');
            Route::get('/addcategory', [CategoryManagementController::class, 'addcategory'])->name('addcategory');
            Route::post('/storecategory', [CategoryManagementController::class, 'storeCategory'])->name('storecategory');
            Route::post('/reorder', [CategoryManagementController::class, 'reorder'])->name('reorder');
            Route::post('/move-to-page', [CategoryManagementController::class, 'moveToPage'])->name('moveToPage');
            Route::post('/{id}/active', [CategoryManagementController::class, 'active'])->name('active');
            Route::post('/{id}/inactive', [CategoryManagementController::class, 'inactive'])->name('inactive');
            Route::post('/{id}/destroy', [CategoryManagementController::class, 'destroy'])->name('destroy');
            Route::get('/{id}/edit', [CategoryManagementController::class, 'edit'])->name('edit');
            Route::post('/{id}/update', [CategoryManagementController::class, 'update'])->name('update');
        });

        // Business Management Routes
        Route::prefix('businesses')->name('businesses.')->group(function () {
            Route::get('/', [BusinessManagementController::class, 'index'])->name('index');
            Route::get('/pending', [BusinessManagementController::class, 'pending'])->name('pending');
            Route::get('/verification', [BusinessManagementController::class, 'verification'])->name('verification');
            Route::get('/create', [BusinessManagementController::class, 'create'])->name('create');
            Route::get('/geocode-pincode', [BusinessManagementController::class, 'geocodePincode'])->name('geocode-pincode');
            Route::post('/', [BusinessManagementController::class, 'store'])->name('store');
            Route::post('/{id}/approve', [BusinessManagementController::class, 'approve'])->name('approve');
            Route::post('/{id}/approve-with-payment', [BusinessManagementController::class, 'approveWithPayment'])->name('approve-with-payment');
            Route::post('/{id}/reject', [BusinessManagementController::class, 'reject'])->name('reject');
            Route::get('/{id}/jobs', [BusinessManagementController::class, 'jobs'])->name('jobs');
            Route::post('/jobs/{jobId}/approve', [BusinessManagementController::class, 'approveJob'])->name('jobs.approve');
            Route::post('/jobs/{jobId}/reject', [BusinessManagementController::class, 'rejectJob'])->name('jobs.reject');
            Route::get('/{id}', [BusinessManagementController::class, 'show'])->name('show');
            Route::get('/{id}/edit', [BusinessManagementController::class, 'edit'])->name('edit');
            Route::put('/{id}', [BusinessManagementController::class, 'update'])->name('update');
            Route::post('/{id}/suspend', [BusinessManagementController::class, 'suspend'])->name('suspend');
            Route::post('/{id}/activate', [BusinessManagementController::class, 'activate'])->name('activate');
            Route::delete('/{id}', [BusinessManagementController::class, 'destroy'])->name('destroy');
        });

        // Jobs & Careers (the sidebar intentionally exposes only these three pages)
        Route::prefix('jobs')->name('jobs.')->group(function () {
            Route::get('/', [JobManagementController::class, 'index'])->name('index');
            Route::get('/create', [JobManagementController::class, 'create'])->name('create');
            Route::post('/', [JobManagementController::class, 'store'])->name('store');
            Route::get('/applications', [JobManagementController::class, 'applications'])->name('applications');
            Route::patch('/applications/{application}/status', [JobManagementController::class, 'updateApplicationStatus'])->name('applications.status');
            Route::delete('/applications/{application}', [JobManagementController::class, 'destroyApplication'])->name('applications.destroy');
            Route::get('/{job}/edit', [JobManagementController::class, 'edit'])->name('edit');
            Route::put('/{job}', [JobManagementController::class, 'update'])->name('update');
            Route::patch('/{job}/toggle', [JobManagementController::class, 'toggle'])->name('toggle');
            Route::delete('/{job}', [JobManagementController::class, 'destroy'])->name('destroy');
        });

        // Donation Management Routes
        Route::prefix('donations')->name('donations.')->group(function () {
            // Donation Causes management (must come before parameterized routes)
            Route::get('/causes', [DonationManagementController::class, 'causes'])->name('causes');
            Route::get('/causes/create', [DonationManagementController::class, 'createCause'])->name('causes.create');
            Route::post('/causes', [DonationManagementController::class, 'storeCause'])->name('causes.store');
            Route::get('/causes/{id}/edit', [DonationManagementController::class, 'editCause'])->name('causes.edit');
            Route::put('/causes/{id}', [DonationManagementController::class, 'updateCause'])->name('causes.update');
            Route::delete('/causes/{id}', [DonationManagementController::class, 'destroyCause'])->name('causes.destroy');
            Route::patch('/causes/{id}/toggle-status', [DonationManagementController::class, 'toggleCauseStatus'])->name('causes.toggle-status');

            // Donations list and detail
            Route::get('/', [DonationManagementController::class, 'index'])->name('index');
            Route::get('/{id}', [DonationManagementController::class, 'show'])->name('show');
            Route::delete('/{id}', [DonationManagementController::class, 'destroy'])->name('destroy');
        });

        // Matrimony Management Routes
        Route::prefix('matrimony')->name('matrimony.')->group(function () {
            Route::get('/', [MatrimonyManagementController::class, 'index'])->name('index');
            Route::get('/connections', [MatrimonyManagementController::class, 'connections'])->name('connections');
            Route::get('/connections/export', [MatrimonyManagementController::class, 'exportConnections'])->name('connections.export');
            Route::get('/chats', [MatrimonyManagementController::class, 'chats'])->name('chats');
            Route::get('/chats/{conversation}', [MatrimonyManagementController::class, 'showChat'])->name('chats.show');
            Route::delete('/chats/{conversation}/messages/{message}', [MatrimonyManagementController::class, 'destroyChatMessage'])->name('chats.messages.destroy');
            Route::get('/moderation', [MatrimonyManagementController::class, 'moderation'])->name('moderation');
            Route::get('/create', [MatrimonyManagementController::class, 'create'])->name('create');
            Route::post('/', [MatrimonyManagementController::class, 'store'])->name('store');
            Route::post('/{id}/approve', [MatrimonyManagementController::class, 'approve'])->name('approve');
            Route::post('/{id}/approve-with-payment', [MatrimonyManagementController::class, 'approveWithPayment'])->name('approve-with-payment');
            Route::post('/{id}/reject', [MatrimonyManagementController::class, 'reject'])->name('reject');
            Route::get('/{id}/edit', [MatrimonyManagementController::class, 'edit'])->name('edit');
            Route::put('/{id}', [MatrimonyManagementController::class, 'update'])->name('update');
            Route::get('/{id}', [MatrimonyManagementController::class, 'show'])->name('show');
            Route::post('/{id}/suspend', [MatrimonyManagementController::class, 'suspend'])->name('suspend');
            Route::post('/{id}/activate', [MatrimonyManagementController::class, 'activate'])->name('activate');
            Route::delete('/{id}', [MatrimonyManagementController::class, 'destroy'])->name('destroy');
        });

        Route::post('whatsapp-message', [\App\Http\Controllers\Admin\WhatsAppMessageController::class, 'update'])
            ->name('whatsapp-message.update');

        // Payment Management Routes
        Route::prefix('payments')->name('payments.')->group(function () {
            Route::get('/', [PaymentManagementController::class, 'index'])->name('index');
            Route::get('/analytics', [PaymentManagementController::class, 'analytics'])->name('analytics');
            Route::get('/export', [PaymentManagementController::class, 'export'])->name('export');
            Route::get('/export-xlsx', [PaymentManagementController::class, 'exportXlsx'])->name('exportXlsx');
            Route::get('/export-pdf', [PaymentManagementController::class, 'exportPdf'])->name('exportPdf');
            Route::get('/business', [PaymentManagementController::class, 'businessTransactions'])->name('business');
            Route::get('/business/export', [PaymentManagementController::class, 'exportBusiness'])->name('exportBusiness');
            Route::get('/business/export-xlsx', [PaymentManagementController::class, 'exportBusinessXlsx'])->name('exportBusinessXlsx');
            Route::get('/business/export-pdf', [PaymentManagementController::class, 'exportBusinessPdf'])->name('exportBusinessPdf');
            Route::get('/matrimony', [PaymentManagementController::class, 'matrimonyTransactions'])->name('matrimony');
            Route::get('/matrimony/export', [PaymentManagementController::class, 'exportMatrimony'])->name('exportMatrimony');
            Route::get('/matrimony/export-xlsx', [PaymentManagementController::class, 'exportMatrimonyXlsx'])->name('exportMatrimonyXlsx');
            Route::get('/matrimony/export-pdf', [PaymentManagementController::class, 'exportMatrimonyPdf'])->name('exportMatrimonyPdf');
            Route::get('/transaction/{id}', [PaymentManagementController::class, 'showTransaction'])->name('transaction.show');
            Route::get('/{id}', [PaymentManagementController::class, 'show'])->name('show');
            Route::post('/{id}/refund', [PaymentManagementController::class, 'refund'])->name('refund');
            Route::post('/{id}/update-status', [PaymentManagementController::class, 'updateStatus'])->name('update-status');
        });

        // Volunteer Management Routes
        Route::prefix('volunteers')->name('volunteers.')->group(function () {
            Route::get('/localities/{taluka}', [VolunteerManagementController::class, 'localities'])->whereNumber('taluka')->name('localities');
            Route::get('/', [VolunteerManagementController::class, 'index'])->name('index');
            Route::get('/create', [VolunteerManagementController::class, 'create'])->name('create');
            Route::post('/', [VolunteerManagementController::class, 'store'])->name('store');
            Route::get('/referral-reports', [VolunteerManagementController::class, 'referralReports'])->name('referral-reports');
            Route::get('/referral-reports/excel', [VolunteerManagementController::class, 'exportReferralExcel'])->name('referral-reports.excel');
            Route::get('/referral-reports/pdf', [VolunteerManagementController::class, 'exportReferralPdf'])->name('referral-reports.pdf');
            Route::get('/users/{user}/registered-users', [VolunteerManagementController::class, 'registeredUsers'])->name('registered-users');
            Route::patch('/users/{user}/toggle', [VolunteerManagementController::class, 'toggle'])->name('toggle');
            Route::patch('/users/{user}/commission', [VolunteerManagementController::class, 'updateCommission'])->name('commission');
            Route::patch('/users/{user}/location', [VolunteerManagementController::class, 'allocateLocation'])->name('location');
            Route::delete('/users/{user}', [VolunteerManagementController::class, 'destroyUser'])->name('users.destroy');
            Route::get('/pending', [VolunteerManagementController::class, 'pending'])->name('pending');
            Route::get('/verification', [VolunteerManagementController::class, 'verification'])->name('verification');
            Route::post('/{id}/approve', [VolunteerManagementController::class, 'approve'])->name('approve');
            Route::post('/{id}/reject', [VolunteerManagementController::class, 'reject'])->name('reject');
            Route::get('/{id}', [VolunteerManagementController::class, 'show'])->name('show');
            Route::delete('/{id}', [VolunteerManagementController::class, 'destroy'])->name('destroy');
        });

        // Plans Management Routes
        Route::prefix('plans')->name('plans.')->group(function () {
            Route::prefix('business')->name('business.')->group(function () {
                Route::get('/', [PlanManagementController::class, 'businessIndex'])->name('index');
                Route::get('/create', [PlanManagementController::class, 'createBusiness'])->name('create');
                Route::post('/', [PlanManagementController::class, 'storeBusiness'])->name('store');
                Route::get('/{id}/edit', [PlanManagementController::class, 'editBusiness'])->name('edit');
                Route::put('/{id}', [PlanManagementController::class, 'updateBusiness'])->name('update');
                Route::delete('/{id}', [PlanManagementController::class, 'destroyBusiness'])->name('destroy');
            });

            // Matrimony plans
            Route::prefix('matrimony')->name('matrimony.')->group(function () {
                Route::get('/', [PlanManagementController::class, 'matrimonyIndex'])->name('index');
                Route::get('/create', [PlanManagementController::class, 'createMatrimony'])->name('create');
                Route::post('/', [PlanManagementController::class, 'storeMatrimony'])->name('store');
                Route::get('/{id}/edit', [PlanManagementController::class, 'editMatrimony'])->name('edit');
                Route::put('/{id}', [PlanManagementController::class, 'updateMatrimony'])->name('update');
                Route::delete('/{id}', [PlanManagementController::class, 'destroyMatrimony'])->name('destroy');
            });
        });

        // Cast Management Routes
        Route::prefix('casts')->name('casts.')->group(function () {
            // Cast routes
            Route::get('/', [CastManagementController::class, 'index'])->name('index');
            Route::get('/create', [CastManagementController::class, 'create'])->name('create');
            Route::post('/', [CastManagementController::class, 'store'])->name('store');
            Route::get('/{id}/edit', [CastManagementController::class, 'edit'])->name('edit');
            Route::put('/{id}', [CastManagementController::class, 'update'])->name('update');
            Route::delete('/{id}', [CastManagementController::class, 'destroy'])->name('destroy');
            Route::patch('/{id}/toggle-status', [CastManagementController::class, 'toggleStatus'])->name('toggle-status');

            // SubCast routes
            Route::get('/{castId}/subcasts', [CastManagementController::class, 'subcastIndex'])->name('subcasts.index');
            Route::get('/{castId}/subcasts/create', [CastManagementController::class, 'subcastCreate'])->name('subcasts.create');
            Route::post('/{castId}/subcasts', [CastManagementController::class, 'subcastStore'])->name('subcasts.store');
            Route::get('/{castId}/subcasts/{subCastId}/edit', [CastManagementController::class, 'subcastEdit'])->name('subcasts.edit');
            Route::put('/{castId}/subcasts/{subCastId}', [CastManagementController::class, 'subcastUpdate'])->name('subcasts.update');
            Route::delete('/{castId}/subcasts/{subCastId}', [CastManagementController::class, 'subcastDestroy'])->name('subcasts.destroy');
            Route::patch('/{castId}/subcasts/{subCastId}/toggle-status', [CastManagementController::class, 'subcastToggleStatus'])->name('subcasts.toggle-status');
        });

        // Blog Management Routes
        Route::prefix('blogs')->name('blogs.')->group(function () {
            Route::get('/', [BlogManagementController::class, 'index'])->name('index');
            Route::get('/access', [BlogManagementController::class, 'accessUsers'])->name('access');
            Route::patch('/users/{id}/toggle-access', [BlogManagementController::class, 'toggleUserAccess'])->name('toggle-user-access');
            Route::get('/create', [BlogManagementController::class, 'create'])->name('create');
            Route::post('/', [BlogManagementController::class, 'store'])->name('store');
            Route::get('/{id}/edit', [BlogManagementController::class, 'edit'])->name('edit');
            Route::put('/{id}', [BlogManagementController::class, 'update'])->name('update');
            Route::delete('/{id}', [BlogManagementController::class, 'destroy'])->name('destroy');
            Route::patch('/{id}/toggle-status', [BlogManagementController::class, 'toggleStatus'])->name('toggle-status');
            Route::delete('/comments/{id}', [BlogManagementController::class, 'deleteComment'])->name('comments.destroy');
        });

        // Blog Category Management Routes
        Route::prefix('blog-categories')->name('blog-categories.')->group(function () {
            Route::get('/', [BlogCategoryManagementController::class, 'index'])->name('index');
            Route::get('/create', [BlogCategoryManagementController::class, 'create'])->name('create');
            Route::post('/', [BlogCategoryManagementController::class, 'store'])->name('store');
            Route::get('/{id}', [BlogCategoryManagementController::class, 'show'])->name('show');
            Route::get('/{id}/edit', [BlogCategoryManagementController::class, 'edit'])->name('edit');
            Route::put('/{id}', [BlogCategoryManagementController::class, 'update'])->name('update');
            Route::post('/{id}/toggle-status', [BlogCategoryManagementController::class, 'toggleStatus'])->name('toggle-status');
            Route::delete('/{id}', [BlogCategoryManagementController::class, 'destroy'])->name('destroy');
        });

        // Blogger Management Routes
        Route::prefix('bloggers')->name('bloggers.')->group(function () {
            Route::get('/', [BloggerManagementController::class, 'index'])->name('index');
            Route::post('/check-email', [BloggerManagementController::class, 'checkEmail'])->name('check-email');
            Route::get('/create', [BloggerManagementController::class, 'create'])->name('create');
            Route::post('/', [BloggerManagementController::class, 'store'])->name('store');
            Route::get('/{id}', [BloggerManagementController::class, 'show'])->name('show');
            Route::get('/{id}/edit', [BloggerManagementController::class, 'edit'])->name('edit');
            Route::put('/{id}', [BloggerManagementController::class, 'update'])->name('update');
            Route::delete('/{id}', [BloggerManagementController::class, 'destroy'])->name('destroy');
            Route::post('/{id}/toggle-status', [BloggerManagementController::class, 'toggleStatus'])->name('toggle-status');
        });

        // Education Management Routes
        Route::prefix('educations')->name('educations.')->group(function () {
            Route::get('/', [EducationManagementController::class, 'index'])->name('index');
            Route::get('/create', [EducationManagementController::class, 'create'])->name('create');
            Route::post('/', [EducationManagementController::class, 'store'])->name('store');
            Route::get('/{id}/edit', [EducationManagementController::class, 'edit'])->name('edit');
            Route::put('/{id}', [EducationManagementController::class, 'update'])->name('update');
            Route::delete('/{id}', [EducationManagementController::class, 'destroy'])->name('destroy');
            Route::patch('/{id}/toggle-status', [EducationManagementController::class, 'toggleStatus'])->name('toggle-status');
        });

        // Profile
        Route::get('profile', [AdminDashboardController::class, 'profile'])->name('profile');
        Route::post('profile', [AdminDashboardController::class, 'updateProfile'])->name('profile.update');

        // Settings and Reports
        Route::resource('videos', \App\Http\Controllers\Admin\VideoController::class)->except('show');
        Route::patch('videos/{video}/toggle', [\App\Http\Controllers\Admin\VideoController::class, 'toggle'])->name('videos.toggle');

        Route::get('settings', [AdminDashboardController::class, 'settings'])->name('settings');
        Route::post('settings', [AdminDashboardController::class, 'updateSettings'])->name('settings.update');
        Route::get('support-numbers', [SupportNumberController::class, 'index'])->name('support-numbers.index');
        Route::get('support-numbers/{slot}', [SupportNumberController::class, 'show'])->name('support-numbers.show');
        Route::put('support-numbers/{slot}', [SupportNumberController::class, 'update'])->name('support-numbers.update');
        Route::prefix('notifications')->name('notifications.')->group(function () {
            Route::get('/', [NotificationManagementController::class, 'index'])->name('index');
            Route::get('/logs', [NotificationManagementController::class, 'logs'])->name('logs.index');
            Route::get('/logs/{notification}', [NotificationManagementController::class, 'showLog'])->name('logs.show');
            Route::get('/create', [NotificationManagementController::class, 'create'])->name('create');
            Route::post('/', [NotificationManagementController::class, 'store'])->name('store');
            Route::get('/send/{notificationAction?}', [NotificationManagementController::class, 'sendForm'])->name('send-form');
            Route::post('/send', [NotificationManagementController::class, 'send'])->name('send');
            Route::post('/firebase', [NotificationManagementController::class, 'updateFirebase'])->name('firebase.update');
            Route::post('/settings', [NotificationManagementController::class, 'updateGlobalSettings'])->name('settings.update');
            Route::get('/{notificationAction}/payload', [NotificationManagementController::class, 'editPayload'])->name('payload.edit');
            Route::put('/{notificationAction}/payload', [NotificationManagementController::class, 'updatePayload'])->name('payload.update');
            Route::get('/{notificationAction}/edit', [NotificationManagementController::class, 'edit'])->name('edit');
            Route::put('/{notificationAction}', [NotificationManagementController::class, 'update'])->name('update');
            Route::delete('/{notificationAction}', [NotificationManagementController::class, 'destroy'])->name('destroy');
        });
        Route::post('table-export/excel', [AdminTableExportController::class, 'excel'])->name('table-export.excel');
        Route::post('table-export/pdf', [AdminTableExportController::class, 'pdf'])->name('table-export.pdf');
        Route::get('app-versions', [AppVersionController::class, 'index'])->name('app-versions.index');
        Route::put('app-versions/{appVersion}', [AppVersionController::class, 'update'])->name('app-versions.update');
        Route::get('reports', [AdminDashboardController::class, 'reports'])->name('reports');
        Route::get('reports/download/{type}', [AdminDashboardController::class, 'downloadReportPdf'])->name('reports.download');
        Route::get('reports/download-xls/{type}', [AdminDashboardController::class, 'downloadReportXls'])->name('reports.download.xls');

        // System Actions
        Route::post('system/clear-cache', [AdminDashboardController::class, 'clearCache'])->name('system.clear-cache');
        Route::post('system/run-migrations', [AdminDashboardController::class, 'runMigrations'])->name('system.run-migrations');
        Route::post('system/optimize', [AdminDashboardController::class, 'optimizeApp'])->name('system.optimize');
        Route::post('system/clear-logs', [AdminDashboardController::class, 'clearLogs'])->name('system.clear-logs');
        Route::post('system/generate-key', [AdminDashboardController::class, 'generateKey'])->name('system.generate-key');
        Route::post('system/storage-link', [AdminDashboardController::class, 'createStorageLink'])->name('system.storage-link');
        Route::post('system/backup-database', [AdminDashboardController::class, 'backupDatabase'])->name('system.backup-database');
        Route::get('system/info', [AdminDashboardController::class, 'getSystemInfo'])->name('system.info');
    });
});
