<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\BusinessPlan;
use App\Models\JobPosting;
use App\Models\Payment;
use App\Models\Transaction;
use App\Models\User;
use App\Services\AdminApprovalPaymentService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class BusinessManagementController extends Controller
{
    public function __construct(
        private readonly NotificationService $notifications,
        private readonly AdminApprovalPaymentService $adminApprovalPayments
    ) {}

    /**
     * Display all businesses
     */
    public function index(Request $request)
    {
        $query = Business::with([
            'user', 'category', 'products', 'services',
            'businessRegistrationTransactions', 'businessRegistrationPayments',
        ])
            ->withCount([
                'businessRegistrationTransactions as completed_business_registrations_count' => function ($query) {
                    $query->where('status', 'completed');
                },
                'businessRegistrationTransactions as pending_business_registrations_count' => function ($query) {
                    $query->where('status', 'pending');
                },
                'jobPostings',
            ]);

        // Filter by verification status
        if ($request->has('verification_status') && $request->verification_status !== '') {
            $query->where('verification_status', $request->verification_status);
        }

        // Filter by business type
        if ($request->has('business_type') && $request->business_type !== '') {
            $query->where('business_type', $request->business_type);
        }

        // Filter by category
        if ($request->has('category_id') && $request->category_id !== '') {
            $query->where('category_id', $request->category_id);
        }

        // Search by business name or owner name
        if ($request->has('search') && $request->search !== '') {
            $query->where(function ($q) use ($request) {
                $q->where('business_name', 'like', '%'.$request->search.'%')
                    ->orWhereHas('user', function ($userQuery) use ($request) {
                        $userQuery->where('name', 'like', '%'.$request->search.'%');
                    });
            });
        }

        $businesses = $query->latest()->paginate(20);

        $categories = BusinessCategory::where('is_active', true)->orderBy('sort_order', 'asc')->orderBy('id', 'asc')->get();

        $businessTypes = Business::select('business_type')
            ->distinct()
            ->orderBy('business_type')
            ->pluck('business_type')
            ->toArray();

        $stats = [
            'total' => Business::count(),
            'approved' => Business::where('verification_status', 'approved')->count(),
            'pending' => Business::where('verification_status', 'pending')->count(),
            'rejected' => Business::where('verification_status', 'rejected')->count(),
            'by_type' => Business::selectRaw('business_type, COUNT(*) as count')
                ->groupBy('business_type')
                ->pluck('count', 'business_type')
                ->toArray(),
        ];

        return view('admin.businesses.index', compact('businesses', 'categories', 'stats', 'businessTypes'));
    }

    /**
     * Display pending business verifications
     */
    public function verification(Request $request)
    {
        $query = Business::with([
            'user', 'category', 'products', 'services',
            'businessRegistrationTransactions', 'businessRegistrationPayments',
        ])
            ->withCount([
                'businessRegistrationTransactions as completed_business_registrations_count' => function ($query) {
                    $query->where('status', 'completed');
                },
                'businessRegistrationTransactions as pending_business_registrations_count' => function ($query) {
                    $query->where('status', 'pending');
                },
            ]);

        // Search functionality
        if ($request->has('search') && $request->search !== '') {
            $query->where(function ($q) use ($request) {
                $q->where('business_name', 'like', '%'.$request->search.'%')
                    ->orWhereHas('user', function ($userQuery) use ($request) {
                        $userQuery->where('name', 'like', '%'.$request->search.'%');
                    });
            });
        }

        $pendingBusinesses = $query->orderByRaw("FIELD(verification_status, 'pending', 'approved', 'rejected')")
            ->latest()
            ->paginate(15);

        $stats = [
            'pending_count' => Business::where('verification_status', 'pending')->count(),
            'approved_today' => Business::where('verification_status', 'approved')
                ->whereDate('updated_at', today())->count(),
            'rejected_today' => Business::where('verification_status', 'rejected')
                ->whereDate('updated_at', today())->count(),
        ];

        $businessPlans = BusinessPlan::where('active', true)
            ->orderBy('company_type')
            ->orderBy('duration_years')
            ->get();

        return view('admin.businesses.verification', compact('pendingBusinesses', 'stats', 'businessPlans'));
    }

    /**
     * Display pending businesses (alias for verification)
     */
    public function pending(Request $request)
    {
        return $this->verification($request);
    }

    /** Approve a business and record an admin-authorized completed payment. */
    public function approveWithPayment(Request $request, $businessId)
    {
        $validated = $request->validate([
            'plan_id' => 'required|integer|exists:business_plans,id',
        ]);

        try {
            $business = Business::findOrFail($businessId);
            $plan = BusinessPlan::findOrFail($validated['plan_id']);
            $this->adminApprovalPayments->approveBusiness($business, $plan, (int) auth()->id());

            try {
                $this->notifications->notifyBusinessVerified($business->fresh());
            } catch (\Throwable $notificationError) {
                Log::error('Business approved with payment but its notification failed', [
                    'business_id' => $business->id,
                    'error' => $notificationError->getMessage(),
                ]);
            }

            return redirect()->back()->with('success', 'Payment entry added and business approved successfully!');
        } catch (\Throwable $e) {
            Log::error('Failed to approve business with payment', [
                'business_id' => $businessId,
                'error' => $e->getMessage(),
            ]);

            return redirect()->back()->withErrors(['payment' => $e->getMessage()]);
        }
    }

    /**
     * Approve business
     */
    public function approve(Request $request, $businessId)
    {
        try {
            $business = Business::findOrFail($businessId);

            $paymentCompleted = $business->business_payment_status === 'paid';

            if (! $paymentCompleted) {
                $message = 'Payment is pending for this business. Approval is not allowed until payment is complete.';
                if ($request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => $message,
                    ], 422);
                }

                return redirect()->back()->with('error', $message);
            }

            $business->update([
                'verification_status' => 'approved',
                'verified_at' => now(),
                'verified_by' => auth()->id(),
            ]);

            try {
                $notification = $this->notifications->notifyBusinessVerified($business->fresh());
                Log::info('Business approval notification processed', [
                    'business_id' => $business->id,
                    'user_id' => $business->user_id,
                    'notification_id' => $notification?->id,
                    'push_sent' => $notification?->push_sent ?? false,
                ]);
            } catch (\Throwable $notificationError) {
                Log::error('Business approved but its notification failed', [
                    'business_id' => $business->id,
                    'user_id' => $business->user_id,
                    'error' => $notificationError->getMessage(),
                ]);
            }

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Business approved successfully!',
                ]);
            }

            return redirect()->back()->with('success', 'Business approved successfully!');
        } catch (\Exception $e) {
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to approve business: '.$e->getMessage(),
                ], 500);
            }

            return redirect()->back()->with('error', 'Failed to approve business.');
        }
    }

    /**
     * Reject business
     */
    public function reject(Request $request, $businessId)
    {
        try {
            // Log incoming request data for debugging
            \Log::info('Business rejection request', [
                'business_id' => $businessId,
                'request_data' => $request->all(),
                'rejection_reason' => $request->rejection_reason,
            ]);

            $request->validate([
                'rejection_reason' => 'required|string|max:500',
            ]);

            $business = Business::findOrFail($businessId);

            \Log::info('Business found for rejection', [
                'business_id' => $businessId,
                'current_status' => $business->verification_status,
            ]);

            $business->update([
                'verification_status' => 'rejected',
                'rejection_reason' => $request->rejection_reason,
                'verified_at' => now(),
                'verified_by' => auth()->id(),
            ]);

            try {
                $notification = $this->notifications->notifyBusinessRejected(
                    $business->fresh(),
                    $request->rejection_reason,
                );
                Log::info('Business rejection notification processed', [
                    'business_id' => $business->id,
                    'user_id' => $business->user_id,
                    'notification_id' => $notification?->id,
                    'push_sent' => $notification?->push_sent ?? false,
                ]);
            } catch (\Throwable $notificationError) {
                Log::error('Business rejected but its notification failed', [
                    'business_id' => $business->id,
                    'user_id' => $business->user_id,
                    'error' => $notificationError->getMessage(),
                ]);
            }

            \Log::info('Business rejected successfully', [
                'business_id' => $businessId,
                'rejection_reason' => $request->rejection_reason,
            ]);

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Business rejected successfully!',
                ]);
            }

            return redirect()->back()->with('success', 'Business rejected successfully!');
        } catch (ValidationException $e) {
            \Log::error('Business rejection validation failed', [
                'business_id' => $businessId,
                'validation_errors' => $e->errors(),
                'request_data' => $request->all(),
            ]);

            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed: '.implode(', ', $e->validator->errors()->all()),
                ], 422);
            }

            return redirect()->back()->withErrors($e->validator)->withInput();
        } catch (\Exception $e) {
            \Log::error('Failed to reject business', [
                'business_id' => $businessId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request_data' => $request->all(),
            ]);

            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to reject business: '.$e->getMessage(),
                ], 500);
            }

            return redirect()->back()->with('error', 'Failed to reject business: '.$e->getMessage());
        }
    }

    /**
     * View business jobs
     */
    public function jobs($id)
    {
        $business = Business::with([
            'user',
            'category',
            'jobPostings' => function ($query) {
                $query->with(['applications.user'])->withCount('applications')->orderBy('created_at', 'desc');
            },
        ])->findOrFail($id);

        if ($business->verification_status !== 'approved') {
            return redirect()->route('admin.businesses.index')
                ->with('error', 'Jobs can only be viewed for approved businesses.');
        }

        return view('admin.businesses.jobs', compact('business'));
    }

    /**
     * Approve business job posting
     */
    public function approveJob(Request $request, $jobId)
    {
        $job = JobPosting::findOrFail($jobId);
        $job->update(['status' => 'approved', 'is_active' => true]);

        return redirect()->back()->with('success', 'Job posting approved successfully.');
    }

    /**
     * Reject business job posting
     */
    public function rejectJob(Request $request, $jobId)
    {
        $job = JobPosting::findOrFail($jobId);
        $job->update(['status' => 'rejected']);

        return redirect()->back()->with('success', 'Job posting rejected successfully.');
    }

    /**
     * View business details
     */
    public function show($id)
    {
        $business = Business::with([
            'user',
            'category',
            'products',
            'services',
            'locations',
            'reviews.user',
        ])
            ->withCount([
                'businessRegistrationTransactions as completed_business_registrations_count' => function ($query) {
                    $query->where('status', 'completed');
                },
                'businessRegistrationTransactions as pending_business_registrations_count' => function ($query) {
                    $query->where('status', 'pending');
                },
            ])
            ->findOrFail($id);

        $enquiries = $business->enquiries()->with(['user', 'enquirable'])->latest()->paginate(15, ['*'], 'enquiries_page');
        return view('admin.businesses.show', compact('business', 'enquiries'));
    }

    /**
     * Show edit form for a business
     */
    public function create()
    {
        // Get all users to allow assigning ownership of the business
        $users = User::orderBy('name')->get();
        $categories = BusinessCategory::where('is_active', true)->orderBy('sort_order', 'asc')->orderBy('id', 'asc')->get();

        $baseTypes = [
            'Public Ltd',
            'Private Ltd',
            'Proprietary /Partnership - LLP',
        ];

        $existingTypes = Business::select('business_type')
            ->distinct()
            ->orderBy('business_type')
            ->pluck('business_type')
            ->toArray();

        $businessTypes = array_values(array_unique(array_merge($baseTypes, $existingTypes)));

        return view('admin.businesses.create', compact('users', 'categories', 'businessTypes'));
    }

    /**
     * Resolve an Indian pincode to coordinates for the admin business form.
     */
    public function geocodePincode(Request $request)
    {
        $validated = $request->validate([
            'pincode' => ['required', 'digits:6'],
        ]);

        try {
            $response = Http::acceptJson()
                ->withUserAgent(config('app.name', 'Mali Setu').'/1.0')
                ->timeout(10)
                ->get('https://nominatim.openstreetmap.org/search', [
                    'postalcode' => $validated['pincode'],
                    'countrycodes' => 'in',
                    'format' => 'jsonv2',
                    'limit' => 1,
                ]);

            if ($response->failed() || empty($response->json())) {
                return response()->json([
                    'message' => 'Coordinates were not found for this pincode.',
                ], 404);
            }

            $result = $response->json()[0];
            $latitude = filter_var($result['lat'] ?? null, FILTER_VALIDATE_FLOAT);
            $longitude = filter_var($result['lon'] ?? null, FILTER_VALIDATE_FLOAT);

            if ($latitude === false || $longitude === false
                || $latitude < -90 || $latitude > 90
                || $longitude < -180 || $longitude > 180) {
                return response()->json([
                    'message' => 'The geocoding service returned invalid coordinates.',
                ], 502);
            }

            return response()->json([
                'latitude' => $latitude,
                'longitude' => $longitude,
            ]);
        } catch (\Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => 'The coordinate lookup service is temporarily unavailable.',
            ], 503);
        }
    }

    /**
     * Store a new business
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'business_name' => 'required|string|max:255',
            'business_type' => 'required|string|max:255',
            'category_id' => 'required|integer|exists:business_categories,id',
            'description' => 'required|string',
            'contact_phone' => 'nullable|string|max:20',
            'contact_email' => 'nullable|email',
            'country' => 'required|string|max:100',
            'state' => 'required|string|max:100',
            'district' => 'nullable|string|max:100',
            'city' => 'required|string|max:100',
            'pincode' => 'required|digits:6',
            'village' => 'nullable|string|max:100',
            'taluka' => 'nullable|string|max:100',
            'address' => 'nullable|string|max:500',
            'website' => 'nullable|url',
            'opening_time' => 'nullable|date_format:H:i',
            'closing_time' => 'nullable|date_format:H:i',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'photo' => 'nullable|image|max:2048',
            'verification_status' => 'required|in:pending,approved,rejected',
            'status' => 'required|in:active,suspended,banned',
            'subscription_expires_at' => 'nullable|date',
        ]);

        if ($request->hasFile('photo')) {
            $validated['photo'] = $request->file('photo')->store('business/photos', 'public');
            if (! $validated['photo']) {
                throw ValidationException::withMessages(['photo' => 'The business photo could not be saved. Please try again.']);
            }
        }

        $validated['subscription_status'] = 'trial';

        $business = Business::create($validated);

        // Update user type to business if needed
        $user = User::find($request->user_id);
        if ($user && (empty($user->user_type) || $user->user_type != 'business')) {
            $user->update(['user_type' => 'business']);
        }

        return redirect()->route('admin.businesses.show', $business->id)
            ->with('success', 'Business created successfully.');
    }

    public function edit($id)
    {
        $business = Business::findOrFail($id);
        $categories = BusinessCategory::where('is_active', true)->orderBy('sort_order', 'asc')->orderBy('id', 'asc')->get();

        $baseTypes = [
            'Public Ltd',
            'Private Ltd',
            'Proprietary /Partnership - LLP',
        ];

        $existingTypes = Business::select('business_type')
            ->distinct()
            ->orderBy('business_type')
            ->pluck('business_type')
            ->toArray();

        $businessTypes = array_values(array_unique(array_merge($baseTypes, $existingTypes)));

        return view('admin.businesses.edit', compact('business', 'categories', 'businessTypes'));
    }

    /**
     * Update business details
     */
    public function update(Request $request, $id)
    {
        $business = Business::findOrFail($id);

        $validated = $request->validate([
            'business_name' => 'required|string|max:255',
            'business_type' => 'required|string|max:255',
            'category_id' => 'required|integer|exists:business_categories,id',
            'description' => 'required|string',
            'contact_phone' => 'nullable|string|max:20',
            'contact_email' => 'nullable|email',
            'country' => 'required|string|max:100',
            'state' => 'required|string|max:100',
            'district' => 'nullable|string|max:100',
            'city' => 'required|string|max:100',
            'pincode' => 'required|digits:6',
            'village' => 'nullable|string|max:100',
            'taluka' => 'nullable|string|max:100',
            'address' => 'nullable|string|max:500',
            'website' => 'nullable|url',
            'opening_time' => 'nullable|date_format:H:i',
            'closing_time' => 'nullable|date_format:H:i',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'photo' => 'nullable|image|max:2048',
            'verification_status' => 'required|in:pending,approved,rejected',
            'status' => 'required|in:active,suspended,banned',
            'subscription_expires_at' => 'nullable|date',
        ]);

        $oldPhoto = $business->photo;
        unset($validated['photo']);

        if ($request->hasFile('photo')) {
            $validated['photo'] = $request->file('photo')->store('business/photos', 'public');
            if (! $validated['photo']) {
                throw ValidationException::withMessages(['photo' => 'The business photo could not be saved. Please try again.']);
            }
        }

        $business->update($validated);

        // Keep the previous photo until the replacement has been stored and saved.
        if (isset($validated['photo']) && $oldPhoto && $oldPhoto !== $validated['photo']) {
            Storage::disk('public')->delete($oldPhoto);
        }

        return redirect()->route('admin.businesses.show', $business->id)
            ->with('success', 'Business updated successfully.');
    }

    /**
     * Suspend business
     */
    public function suspend(Request $request, $id)
    {
        try {
            $business = Business::findOrFail($id);

            // Log current status for debugging
            \Log::info('Suspending business', [
                'business_id' => $id,
                'current_status' => $business->status,
                'verification_status' => $business->verification_status,
            ]);

            $updated = $business->update(['status' => 'suspended']);

            // Refresh the model to get updated data
            $business->refresh();

            // Log after update
            \Log::info('Business status after update', [
                'business_id' => $id,
                'new_status' => $business->status,
                'update_result' => $updated,
            ]);

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Business suspended successfully!',
                    'new_status' => $business->status,
                ]);
            }

            return redirect()->back()->with('success', 'Business suspended successfully!');
        } catch (\Exception $e) {
            \Log::error('Failed to suspend business', [
                'business_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to suspend business: '.$e->getMessage(),
                ], 500);
            }

            return redirect()->back()->with('error', 'Failed to suspend business: '.$e->getMessage());
        }
    }

    /**
     * Activate business
     */
    public function activate(Request $request, $id)
    {
        try {
            $business = Business::findOrFail($id);

            // Log current status for debugging
            \Log::info('Activating business', [
                'business_id' => $id,
                'current_status' => $business->status,
                'verification_status' => $business->verification_status,
            ]);

            $updated = $business->update(['status' => 'active']);

            // Refresh the model to get updated data
            $business->refresh();

            // Log after update
            \Log::info('Business status after activation', [
                'business_id' => $id,
                'new_status' => $business->status,
                'update_result' => $updated,
            ]);

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Business activated successfully!',
                    'new_status' => $business->status,
                ]);
            }

            return redirect()->back()->with('success', 'Business activated successfully!');
        } catch (\Exception $e) {
            \Log::error('Failed to activate business', [
                'business_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to activate business: '.$e->getMessage(),
                ], 500);
            }

            return redirect()->back()->with('error', 'Failed to activate business: '.$e->getMessage());
        }
    }

    /**
     * Delete business and all associated payment and transaction data
     */
    public function destroy(Request $request, $id)
    {
        try {
            $business = Business::findOrFail($id);
            $userId = $business->user_id;

            // Delete associated business transactions
            $businessTransactions = Transaction::where('user_id', $userId)
                ->where('purpose', 'business_registration')
                ->get();

            $transactionIds = $businessTransactions->pluck('id')->toArray();
            $razorpayOrderIds = $businessTransactions->pluck('razorpay_order_id')->filter()->toArray();
            $razorpayPaymentIds = $businessTransactions->pluck('razorpay_payment_id')->filter()->toArray();

            // Delete payment records corresponding to business_registration or matching transaction/order/payment IDs
            Payment::where('user_id', $userId)
                ->where(function ($query) use ($transactionIds, $razorpayOrderIds, $razorpayPaymentIds) {
                    $query->where('payment_type', 'business_registration');
                    if (! empty($transactionIds)) {
                        $query->orWhereIn('transaction_id', $transactionIds);
                    }
                    if (! empty($razorpayOrderIds)) {
                        $query->orWhereIn('order_id', $razorpayOrderIds);
                    }
                    if (! empty($razorpayPaymentIds)) {
                        $query->orWhereIn('payment_id', $razorpayPaymentIds);
                    }
                })
                ->delete();

            // Delete the transactions themselves
            Transaction::where('user_id', $userId)
                ->where('purpose', 'business_registration')
                ->delete();

            // Delete the business instance (products, services, job postings, locations, reviews cascade via foreign key onDelete)
            $business->delete();

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Business and associated payment data deleted successfully!',
                ]);
            }

            return redirect()->back()->with('success', 'Business and associated payment data deleted successfully!');
        } catch (\Exception $e) {
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to delete business: '.$e->getMessage(),
                ], 500);
            }

            return redirect()->back()->with('error', 'Failed to delete business: '.$e->getMessage());
        }
    }

    /**
     * Manage business categories
     */
    public function categories()
    {
        $categories = BusinessCategory::withCount('businesses')->orderBy('sort_order', 'asc')->orderBy('id', 'asc')->paginate(20);

        return view('admin.businesses.categories', compact('categories'));
    }

    /**
     * Create new category
     */
    public function storeCategory(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:business_categories',
            'description' => 'nullable|string|max:500',
        ]);

        BusinessCategory::create([
            'name' => $request->name,
            'description' => $request->description,
            'is_active' => true,
        ]);

        return redirect()->back()->with('success', 'Category created successfully!');
    }
}
