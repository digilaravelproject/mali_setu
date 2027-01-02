<?php

use App\Http\Controllers\VolunteerDirectoryController;

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AppleAuthController;
use App\Http\Controllers\Api\AppVersionController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BlogController;
use App\Http\Controllers\Api\BusinessController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\DonationController;
use App\Http\Controllers\Api\EducationController;
use App\Http\Controllers\Api\FcmTokenController;
use App\Http\Controllers\Api\GoogleAuthController;
use App\Http\Controllers\Api\HomepageHeroController;
use App\Http\Controllers\Api\JobController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\MatrimonyController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PasswordResetController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\PhoneOtpController;
use App\Http\Controllers\Api\PlanController;
use App\Http\Controllers\Api\ReferralController;
use App\Http\Controllers\Api\SearchController;
use App\Http\Controllers\Api\SocialAuthController;
use App\Http\Controllers\Api\SupportNumberController;
use App\Http\Controllers\Api\VolunteerController;
use App\Http\Controllers\Api\WebinarController;
use App\Http\Controllers\CCAvenueController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Public authentication routes
Route::get('app-version', [AppVersionController::class, 'index']);
Route::post('notifications/test-push', [FcmTokenController::class, 'test']);
Route::post('auth/phone/send-otp', [PhoneOtpController::class, 'send'])->middleware('throttle:5,1');
Route::post('auth/phone/resend-otp', [PhoneOtpController::class, 'resend'])->middleware('throttle:5,1');
Route::post('auth/phone/verify-otp', [PhoneOtpController::class, 'verify'])->middleware('throttle:10,1');
Route::get('support-numbers', [SupportNumberController::class, 'index']);

Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);

    Route::post('google-login', [GoogleAuthController::class, 'login']);

    Route::post('apple-login', [AppleAuthController::class, 'login']);

    Route::get('google', [SocialAuthController::class, 'redirectToGoogle'])->middleware('web');
    Route::get('google/callback', [SocialAuthController::class, 'handleGoogleCallback'])->middleware('web');

    Route::get('facebook', [SocialAuthController::class, 'redirectToFacebook'])->middleware('web');
    Route::get('facebook/callback', [SocialAuthController::class, 'handleFacebookCallback'])->middleware('web');

    // Forgot password (OTP) APIs
    Route::post('password/forgot', [PasswordResetController::class, 'sendOtp']);
    Route::post('password/verify-otp', [PasswordResetController::class, 'verifyOtp']);
    Route::post('password/reset', [PasswordResetController::class, 'resetPassword']);
});

// Volunteer Routes
Route::prefix('banner')->group(function () {
    Route::get('/', [HomepageHeroController::class, 'index']);   // list
    Route::get('/{hero}', [HomepageHeroController::class, 'show']); // single
});

Route::get('webinars', [WebinarController::class, 'index']);
Route::get('webinars/upcoming', [WebinarController::class, 'upcoming']);
Route::get('webinars/{webinar}', [WebinarController::class, 'show']);
Route::get('webinars/{webinar}/comments', [WebinarController::class, 'comments']);

// Public business routes (for browsing)
Route::prefix('business')->group(function () {
    Route::get('/', [BusinessController::class, 'index']);
    Route::get('/category/{id}', [BusinessController::class, 'showOnCategory']);
    Route::get('/products/{id}', [BusinessController::class, 'getProductById']);
    Route::get('/services/{id}', [BusinessController::class, 'getServiceById']);
    Route::get('/{id}/products', [BusinessController::class, 'getProducts']);
    Route::get('/{id}/services', [BusinessController::class, 'getServices']);
    Route::get('/{id}', [BusinessController::class, 'show'])->whereNumber('id');
});

// Public matrimony routes (for browsing)
Route::prefix('matrimony')->group(function () {
    Route::middleware('auth:sanctum')->get('/search', [MatrimonyController::class, 'searchProfiles']);
    // Route::get('/profile/{id}', [MatrimonyController::class, 'showProfile']);
    Route::middleware('auth:sanctum')->get(
        '/profile/{id}',
        [MatrimonyController::class, 'showProfile']);

    Route::middleware('auth:sanctum')->get(
        '/profile_user_id/{id}',
        [MatrimonyController::class, 'showProfileOnUserId']);

    // Cast and SubCast routes
    Route::get('/casts', [MatrimonyController::class, 'getCasts']);
    Route::get('/casts/{castId}/subcasts', [MatrimonyController::class, 'getSubCasts']);

});

// Public volunteer routes (for browsing)
Route::prefix('volunteer')->group(function () {
    Route::get('/directory', [VolunteerController::class, 'index']);
    Route::get('/directory/search', [VolunteerController::class, 'search']);
    Route::get('/directory/{id}', [VolunteerController::class, 'show'])->whereNumber('id');
    Route::get('/opportunities', [VolunteerController::class, 'getOpportunities']);
    Route::get('/opportunity/{id}', [VolunteerController::class, 'getOpportunity']);
});
Route::get('volunteers', [VolunteerController::class, 'index']);
Route::get('volunteers/search', [VolunteerController::class, 'search']);
Route::get('volunteers/{id}/tree', [VolunteerDirectoryController::class, 'api'])->whereNumber('id');
Route::get('volunteers/{id}', [VolunteerController::class, 'show'])->whereNumber('id');

// Referral code lookup and share endpoints do not expose referred-user PII.
Route::get('referrals/{code}/volunteer', [ReferralController::class, 'volunteer']);
Route::get('referrals/{code}/share-link', [ReferralController::class, 'shareLink']);

Route::get('videos', [\App\Http\Controllers\HelpVideoController::class, 'index']);
Route::get('videos/{id}', [\App\Http\Controllers\HelpVideoController::class, 'show'])->whereNumber('id');

// Public donation routes (for browsing)
Route::prefix('donation')->group(function () {
    Route::get('/causes', [DonationController::class, 'getCauses']);
    Route::get('/cause/{id}', [DonationController::class, 'getCause']);
});

// Public plans routes
Route::prefix('plans')->group(function () {
    Route::get('business', [PlanController::class, 'businessPlans']);
    Route::get('matrimony', [PlanController::class, 'matrimonyPlans']);
});

Route::prefix('blogs')->group(function () {
    Route::middleware('auth:sanctum')->get('/', [BlogController::class, 'index']);
    Route::get('/search', [BlogController::class, 'search']);
    Route::get('/categories', [BlogController::class, 'getCategories']);
    Route::middleware('auth:sanctum')->get('/{id}', [BlogController::class, 'show']);
});

// Public education listing
Route::prefix('education')->group(function () {
    Route::get('/', [EducationController::class, 'index']);
});

// Public job routes (for browsing)
Route::prefix('jobs')->group(function () {
    Route::get('/', [JobController::class, 'index']);
    Route::middleware('auth:sanctum')->get('/{id}', [JobController::class, 'show']);
});

// Public location routes
Route::prefix('location')->group(function () {
    Route::get('states', [LocationController::class, 'states']);
    Route::get('districts', [LocationController::class, 'districts']);
    Route::get('talukas', [LocationController::class, 'talukas']);
    Route::get('cities', [LocationController::class, 'cities']);
    Route::get('by-pincode', [LocationController::class, 'getLocationByPinCode']);
});

// Payment webhook (public)
Route::post('payment/webhook', [PaymentController::class, 'webhook']);
Route::post('ccavenue/callback', [CCAvenueController::class, 'handlePaymentCallback'])->name('ccavenue.callback');

// Public search routes
Route::prefix('search')->group(function () {
    Route::get('global', [SearchController::class, 'globalSearch']);
    Route::get('businesses', [SearchController::class, 'searchBusinesses']);
    // Route::post('matrimony', [SearchController::class, 'searchMatrimony']);

    Route::middleware('auth:sanctum')->post(
        'matrimony',
        [SearchController::class, 'searchMatrimony']);

    Route::get('jobs', [SearchController::class, 'searchJobs']);
    Route::get('volunteers', [SearchController::class, 'searchVolunteers']);
    Route::get('volunteer-profiles', [SearchController::class, 'searchVolunteerProfiles']);
    Route::get('donations', [SearchController::class, 'searchDonations']);
    Route::get('suggestions', [SearchController::class, 'getSuggestions']);
    Route::get('location', [SearchController::class, 'locationSearch']);

    Route::middleware('auth:sanctum')->post('/search_business', [SearchController::class, 'searchBusiness']);
});

// Protected authentication routes
Route::middleware('auth:sanctum')->prefix('auth')->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('profile', [AuthController::class, 'profile']);
    Route::put('profile', [AuthController::class, 'updateProfile']);
    Route::post('change-password', [AuthController::class, 'changePassword']);
    Route::delete('delete-account', [AuthController::class, 'deleteAccount']);
    Route::put('fcm-token', [FcmTokenController::class, 'update']);
    Route::delete('fcm-token', [FcmTokenController::class, 'destroy']);
});

// Test route to verify authentication
Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return response()->json([
        'success' => true,
        'data' => ['user' => $request->user()],
    ]);
});

// Protected routes for authenticated users
Route::middleware(['auth:sanctum'])->group(function () {
    Route::prefix('referrals/{code}')->group(function () {
        Route::post('send-email', [ReferralController::class, 'sendEmail'])->middleware('throttle:10,1');
        Route::get('referred-users', [ReferralController::class, 'referredUsers']);
        Route::get('history', [ReferralController::class, 'history']);
        Route::get('network', [ReferralController::class, 'network']);
        Route::get('earnings', [ReferralController::class, 'earnings']);
    });

    Route::get('webinars/{webinar}/participants', [WebinarController::class, 'participants'])->whereNumber('webinar');
    Route::post('webinars/{webinar}/register', [WebinarController::class, 'register']);
    Route::post('webinars/{webinar}/payment-order', [WebinarController::class, 'createPaymentOrder']);
    Route::get('webinars/{webinar}/payment-status', [WebinarController::class, 'paymentStatus']);
    Route::post('webinars/{webinar}/comments', [WebinarController::class, 'storeComment']);
    Route::get('webinars/{webinar}/join-token', [WebinarController::class, 'joinToken'])->middleware('throttle:30,1');
    Route::get('my-webinar-registrations', [WebinarController::class, 'myRegistrations']);

    // Business Management Routes
    Route::prefix('business')->group(function () {
        Route::post('register', [BusinessController::class, 'register']);
        Route::post('my-businesses', [BusinessController::class, 'getUserBusinesses']);
        Route::put('{id}', [BusinessController::class, 'update']);
        Route::delete('{id}', [BusinessController::class, 'destroy']);
        Route::post('products', [BusinessController::class, 'addProduct']);
        Route::post('services', [BusinessController::class, 'addService']);
        Route::put('products/{id}', [BusinessController::class, 'updateProduct']);
        Route::post('products/{id}', [BusinessController::class, 'updateProduct']);
        Route::delete('products/{id}', [BusinessController::class, 'deleteProduct']);
        Route::put('services/{id}', [BusinessController::class, 'updateService']);
        Route::post('services/{id}', [BusinessController::class, 'updateService']);
        Route::delete('services/{id}', [BusinessController::class, 'deleteService']);
        Route::post('enquiries', [BusinessController::class, 'createEnquiry']);
        Route::get('enquiries', [BusinessController::class, 'enquiries']);
        Route::get('enquiries/received', [BusinessController::class, 'receivedEnquiries']);
        Route::get('{business}/enquiries', [BusinessController::class, 'businessEnquiries'])->whereNumber('business');
        Route::get('products/{product}/enquiries', [BusinessController::class, 'productEnquiries']);
        Route::get('services/{service}/enquiries', [BusinessController::class, 'serviceEnquiries']);
        Route::get('enquiries/{enquiry}', [BusinessController::class, 'enquiryDetails']);
    });

    // Business Management Routes
    Route::prefix('category')->group(function () {
        Route::get('/', [CategoryController::class, 'index']);
        Route::post('register', [CategoryController::class, 'register']);
        Route::get('/{id}', [CategoryController::class, 'show']);
        Route::put('{id}', [CategoryController::class, 'update']);
        Route::delete('{id}', [CategoryController::class, 'destroy']);
    });

    // Matrimony Routes
    Route::prefix('matrimony')->group(function () {
        Route::post('profile', [MatrimonyController::class, 'createProfile']);
        Route::get('profile', [MatrimonyController::class, 'getProfile']);
        Route::put('profile', [MatrimonyController::class, 'updateProfile']);
        Route::get('profile/{id}', [MatrimonyController::class, 'getProfileById']);
        Route::post('profile/{id}', [MatrimonyController::class, 'updateProfileById']);
        Route::put('profile/{id}', [MatrimonyController::class, 'updateProfileById']);

        // Connection requests
        Route::post('connection-request', [MatrimonyController::class, 'sendConnectionRequest']);
        Route::post('remove-request', [MatrimonyController::class, 'sendRemoveUser']);
        Route::post('report-user', [MatrimonyController::class, 'reportUser']);
        Route::post('block-user', [MatrimonyController::class, 'toggleBlock']);
        Route::get('blocked-users', [MatrimonyController::class, 'getBlockedUsers']);
        Route::put('connection-request/{id}', [MatrimonyController::class, 'respondToConnectionRequest']);
        Route::get('connection-requests', [MatrimonyController::class, 'getConnectionRequests']);
        Route::get('connected-users', [MatrimonyController::class, 'getConnectedUsers']);

        // Chat system
        Route::get('conversations', [MatrimonyController::class, 'getConversations']);
        Route::get('messages/{conversationId}', [MatrimonyController::class, 'getMessages']);
        Route::post('send-message', [MatrimonyController::class, 'sendMessage']);
    });

    // Payment Routes
    Route::prefix('payment')->group(function () {
        Route::post('create-order', [PaymentController::class, 'createOrder']);
        Route::post('create-order/business', [PaymentController::class, 'createBusinessOrder']);
        Route::post('create-order/matrimony', [PaymentController::class, 'createMatrimonyOrder']);
        Route::post('verify', [PaymentController::class, 'verifyPayment']);
        Route::post('transactions', [PaymentController::class, 'getTransactions']);
        Route::post('transaction/{id}', [PaymentController::class, 'getTransaction']);
        Route::post('refund', [PaymentController::class, 'initiateRefund']);
    });

    // Notification Routes
    Route::prefix('notifications')->group(function () {
        Route::get('/', [NotificationController::class, 'index']);
        Route::get('unread-count', [NotificationController::class, 'getUnreadCount']);
        Route::get('statistics', [NotificationController::class, 'getStatistics']);
        Route::get('preferences', [NotificationController::class, 'getPreferences']);
        Route::put('preferences', [NotificationController::class, 'updatePreferences']);
        Route::put('{id}/read', [NotificationController::class, 'markAsRead']);
        Route::put('{id}/unread', [NotificationController::class, 'markAsUnread']);
        Route::put('mark-all-read', [NotificationController::class, 'markAllAsRead']);
        Route::post('mark-all-read', [NotificationController::class, 'markAllAsRead']);
        Route::post('read-all', [NotificationController::class, 'markAllAsRead']);
        Route::put('mark-multiple-read', [NotificationController::class, 'markMultipleAsRead']);
        Route::delete('{id}', [NotificationController::class, 'destroy']);
        Route::delete('/', [NotificationController::class, 'destroyMultiple']);
    });

    // Volunteer Routes
    Route::prefix('volunteer')->group(function () {
        Route::post('convert', [VolunteerController::class, 'convert']);
        // Volunteer profile management
        Route::get('profile', [VolunteerController::class, 'getVolunteerProfile']);
        Route::post('profile', [VolunteerController::class, 'updateVolunteerProfile']);
        Route::put('profile', [VolunteerController::class, 'updateVolunteerProfile']);

        // Volunteer opportunities management
        Route::post('opportunities', [VolunteerController::class, 'createOpportunity']);
        Route::put('opportunities/{id}', [VolunteerController::class, 'updateOpportunity']);
        Route::delete('opportunities/{id}', [VolunteerController::class, 'deleteOpportunity']);

        // Volunteer applications
        Route::post('apply', [VolunteerController::class, 'applyForOpportunity']);
        Route::get('applications', [VolunteerController::class, 'getMyApplications']);
        Route::put('applications/{id}/withdraw', [VolunteerController::class, 'withdrawApplication']);

        // Matching and recommendations
        Route::get('matched-opportunities', [VolunteerController::class, 'getMatchedOpportunities']);
    });

    // Donation Routes
    Route::prefix('donation')->group(function () {
        // Donation management
        Route::post('create-order', [DonationController::class, 'createDonationOrder']);
        Route::post('verify-payment', [DonationController::class, 'verifyDonationPayment']);

        // Donation history and analytics
        Route::get('history', [DonationController::class, 'getDonationHistory']);
        Route::get('analytics', [DonationController::class, 'getDonationAnalytics']);
        Route::get('receipt/{donationId}', [DonationController::class, 'downloadReceipt']);
    });

    // Blog Routes
    Route::prefix('blogs')->group(function () {
        Route::post('/', [BlogController::class, 'store']);
        Route::post('{id}/like', [BlogController::class, 'like']);
        Route::put('{id}', [BlogController::class, 'update']);
        Route::delete('{id}', [BlogController::class, 'destroy']);
        Route::post('{id}/comments', [BlogController::class, 'storeComment']);
        Route::delete('comments/{commentId}', [BlogController::class, 'destroyComment']);
    });

    // Job Management Routes
    Route::prefix('jobs')->group(function () {
        // Job posting management (Business users)
        Route::post('/', [JobController::class, 'store']);
        Route::put('/{id}', [JobController::class, 'update']);
        Route::delete('/{id}', [JobController::class, 'destroy']);
        Route::post('/my-jobs', [JobController::class, 'getUserJobs']);
        Route::post('/{id}/toggle-status', [JobController::class, 'toggleStatus']);

        // Job application management
        Route::post('/apply', [JobController::class, 'apply']);
        Route::match(['get', 'post'], '/my-applications', [JobController::class, 'getUserApplications']);
        Route::post('/{id}/like-toggle', [JobController::class, 'toggleLike']);
        Route::get('/{jobId}/applications', [JobController::class, 'getJobApplications']);
        Route::put('/applications/{applicationId}/status', [JobController::class, 'updateApplicationStatus']);

        // Job analytics
        Route::post('/analytics', [JobController::class, 'getJobAnalytics']);
    });

    // Admin Routes
    Route::prefix('admin')->group(function () {
        Route::get('dashboard', [AdminController::class, 'getDashboardStats']);
        Route::get('analytics', [AdminController::class, 'getAnalytics']);

        // User management
        Route::get('users', [AdminController::class, 'getUsers']);
        Route::post('users/bulk-operation', [AdminController::class, 'bulkUserOperation']);
        Route::post('users/{id}/suspend', [AdminController::class, 'suspendUser']);
        Route::post('create-admin', [AdminController::class, 'createAdmin']);

        // Caste certificate verification
        Route::get('pending-verifications', [AdminController::class, 'getPendingVerifications']);
        Route::put('verify-certificate/{id}', [AdminController::class, 'verifyCasteCertificate']);

        // Business management
        Route::get('businesses', [AdminController::class, 'getBusinesses']);
        Route::put('verify-business/{id}', [AdminController::class, 'verifyBusiness']);

        // Matrimony moderation
        Route::get('matrimony-profiles', [AdminController::class, 'getMatrimonyProfiles']);
        Route::put('moderate-profile/{id}', [AdminController::class, 'moderateMatrimonyProfile']);

        // Transaction management
        Route::get('transactions', [AdminController::class, 'getTransactions']);
        Route::get('payment-stats', [PaymentController::class, 'getPaymentStats']);

        // System settings
        Route::get('settings', [AdminController::class, 'getSystemSettings']);
        Route::put('settings', [AdminController::class, 'updateSystemSettings']);

        // Volunteer management
        Route::get('volunteer/opportunities', [AdminController::class, 'getVolunteerOpportunities']);
        Route::put('volunteer/opportunities/{id}', [AdminController::class, 'manageVolunteerOpportunity']);
        Route::post('volunteer/opportunities/bulk-operation', [AdminController::class, 'bulkVolunteerOpportunityOperation']);
        Route::get('volunteer/applications', [AdminController::class, 'getVolunteerApplications']);
        Route::put('volunteer/applications/{id}', [AdminController::class, 'manageVolunteerApplication']);
        Route::get('volunteer/analytics', [AdminController::class, 'getVolunteerAnalytics']);

        // Donation management
        Route::get('donations/causes', [AdminController::class, 'getDonationCauses']);
        Route::post('donations/causes', [AdminController::class, 'createDonationCause']);
        Route::put('donations/causes/{id}', [AdminController::class, 'updateDonationCause']);
        Route::delete('donations/causes/{id}', [AdminController::class, 'deleteDonationCause']);
        Route::get('donations/analytics', [AdminController::class, 'getDonationAnalytics']);
        Route::get('donations/transactions', [AdminController::class, 'getDonationTransactions']);

        // Job management
        Route::get('jobs', [AdminController::class, 'getJobPostings']);
        Route::put('jobs/{id}/approve', [AdminController::class, 'approveJobPosting']);
        Route::put('jobs/{id}/reject', [AdminController::class, 'rejectJobPosting']);
        Route::get('jobs/analytics', [AdminController::class, 'getJobAnalytics']);
        Route::get('jobs/applications', [AdminController::class, 'getJobApplications']);
        Route::post('jobs/bulk-operation', [AdminController::class, 'bulkJobOperation']);
    });
});
