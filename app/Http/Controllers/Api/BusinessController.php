<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\BusinessEnquiry;
use App\Models\Product;
use App\Models\Service;
use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;

class BusinessController extends Controller
{
    /**
     * @var \App\Services\NotificationService
     */
    protected $notifications;

    public function __construct(NotificationService $notifications)
    {
        $this->notifications = $notifications;
    }
    /**
     * Register a new business
     */
    public function register(Request $request)
    {
        $user = $request->user();

        // Multipart clients send booleans as strings; normalize true/false
        // while leaving invalid values untouched for the validator.
        if ($request->has('is_24_7')) {
            $is24Hours = filter_var($request->input('is_24_7'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($is24Hours !== null) {
                $request->merge(['is_24_7' => $is24Hours]);
            }
        }
        
        // if (Business::where('user_id', $request->user()->id)->exists()) {
        //     return response()->json([
        //         'success' => false,
        //         'message' => 'You already have a business profile.',
        //         'errors'  => ['business' => ['A user can create only one business.']]
        //     ], 409);
        // }
        
        $validator = Validator::make($request->all(), [
            'business_name' => 'required|string|max:255',
            'business_type' => 'required',
            'category_id' => 'required|integer|exists:business_categories,id',
            'description' => 'required|string',
            'contact_phone' => 'nullable|string|max:20',
            'contact_email' => 'nullable|email',
            
            // 👇 NEW FIELDS
            'country' => 'required|string|max:100',
            'state' => 'required|string|max:100',
            'district' => 'required|string|max:100',
            'village' => 'nullable|string|max:100',
            'taluka' => 'nullable|string|max:100',
            'address' => 'nullable|string|max:500',
            'city' => 'required|string|max:100',
            'pincode' => 'required|digits:6',

            'website' => 'nullable|url',
            'photos' => 'nullable|array',
            'photos.*' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
            'opening_time' => 'nullable|date_format:H:i',
            'closing_time' => 'nullable|date_format:H:i',
            'is_24_7' => 'sometimes|boolean',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
        ]);
        
        if ($validator->fails()) {
            $errors = $validator->errors();
        
            return response()->json([
                'success' => false,
                'message' => $errors->first(), // 👈 get first error message
                'errors' => $errors
            ], 422);
        }

        // Handle photo uploads
        // $photoPaths = [];
        // if ($request->hasFile('photos')) {
        //     foreach ($request->file('photos') as $photo) {
        //         $photoPaths[] = $photo->store('business/photos', 'public');
        //     }
        // }
        
        $photoPaths = [];

        if ($request->hasFile('photos')) {
            foreach ($request->file('photos') as $photo) {
                $photoPaths[] = $photo->store('business/photos', 'public');
            }
        }

        $business = Business::create([
            'user_id' => $request->user()->id,
            'business_name' => $request->business_name,
            'business_type' => $request->business_type,
            'category_id' => $request->category_id,
            'description' => $request->description,
            'contact_phone' => $request->contact_phone,
            'contact_email' => $request->contact_email,
            
            // 👇 NEW FIELDS
            'country' => $request->country,
            'state' => $request->state,
            'district' => $request->district,
            'village' => $request->village,
            'taluka' => $request->taluka,
            'address' => $request->address,
            'city' => $request->city,
            'pincode' => $request->pincode,
    
            'website' => $request->website,
            'opening_time' => $request->boolean('is_24_7') ? null : $request->opening_time,
            'closing_time' => $request->boolean('is_24_7') ? null : $request->closing_time,
            'is_24_7' => $request->boolean('is_24_7'),
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'verification_status' => 'pending',
            'subscription_status' => 'trial',
        ]);

        // Store photo paths if any
        if (!empty($photoPaths)) {
            $impPhoto = implode(', ', $photoPaths);
            // echo'<pre>';print_r($photoPaths);die;
            $business->update([
                'photo' => $impPhoto
            ]);
        }
        
        if (empty($user->user_type) || $user->user_type != 'business') {
            $user->update([
                'user_type' => 'business'
            ]);
        }

        \App\Jobs\SendPaymentPendingEmail::dispatch('business', $business->id)->delay(now()->addMinutes(11));

        // Email: business registered
        $this->notifications->createNotification(
            $user->id,
            Notification::TYPE_BUSINESS_VERIFIED,
            'Business registered',
            'Your business "' . $business->business_name . '" has been registered and is pending verification.',
            ['business_id' => $business->id],
            '/business/manage',
            Notification::PRIORITY_MEDIUM,
            $business,
            ['in_app', 'email']
        );

        return response()->json([
            'success' => true,
            'message' => 'Business registered successfully',
            'data' => ['business' => $business]
        ], 201);
    }

    /**
     * Get user's businesses
     */
    public function getUserBusinesses(Request $request)
    {
        $businesses = Business::where('user_id', $request->user()->id)
            ->with(['products', 'services', 'category'])
            ->get();

        return response()->json([
            'success' => true,
            'data' => ['businesses' => $businesses]
        ]);
    }

    /**
     * Get all businesses with pagination
     */
    public function index_oldd(Request $request)
    {
        $query = Business::with(['user', 'category', 'products', 'services'])
            ->where('verification_status', 'approved');

        // Apply filters
        if ($request->has('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->has('business_type')) {
            $query->where('business_type', $request->business_type);
        }

        if ($request->has('search')) {
            $query->where('business_name', 'like', '%' . $request->search . '%');
        }

        $businesses = $query->paginate(10);

        return response()->json([
            'success' => true,
            'data' => $businesses
        ]);
    }

    /**
     * Get all businesses with pagination and distance filter
     */
    public function index_5KM(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'latitude' => 'required|numeric|min:-90|max:90',
            'longitude' => 'required|numeric|min:-180|max:180',
            'radius' => 'nullable|numeric|min:0|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $userLatitude = $request->latitude;
        $userLongitude = $request->longitude;
        $radiusKm = $request->input('radius', 5);

        $distanceSql = "(
            6371 * acos(
                cos(radians(?)) *
                cos(radians(latitude)) *
                cos(radians(longitude) - radians(?)) +
                sin(radians(?)) *
                sin(radians(latitude))
            )
        )";

        $query = Business::with([
                'user',
                'category',
                'products',
                'services'
            ])
            ->selectRaw("businesses.*, {$distanceSql} AS distance", [
                $userLatitude,
                $userLongitude,
                $userLatitude
            ])
            ->where('verification_status', 'approved')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude');

        /*
        |--------------------------------------------------------------------------
        | Apply Filters
        |--------------------------------------------------------------------------
        */

        if ($request->has('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->has('business_type')) {
            $query->where('business_type', $request->business_type);
        }

        if ($request->has('search')) {
            $query->where('business_name', 'like', '%' . $request->search . '%');
        }

        /*
        |--------------------------------------------------------------------------
        | Radius Filter
        |--------------------------------------------------------------------------
        */

        $query->havingRaw('distance <= ?', [$radiusKm])
            ->orderBy('distance', 'asc');

        $businesses = $query->paginate(10);

        return response()->json([
            'success' => true,
            'data' => $businesses
        ]);
    }
    
    public function index(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'latitude'  => 'required|numeric|min:-90|max:90',
            'longitude' => 'required|numeric|min:-180|max:180',
            'radius'    => 'nullable|numeric|min:0|max:100',
        ]);
    
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors()
            ], 422);
        }
    
        $userLatitude  = $request->latitude;
        $userLongitude = $request->longitude;
    
        /*
        |--------------------------------------------------------------------------
        | Distance Formula (Haversine)
        |--------------------------------------------------------------------------
        */
    
        $distanceSql = "(
            6371 * acos(
                cos(radians(?)) *
                cos(radians(latitude)) *
                cos(radians(longitude) - radians(?)) +
                sin(radians(?)) *
                sin(radians(latitude))
            )
        )";
    
        /*
        |--------------------------------------------------------------------------
        | Base Query
        |--------------------------------------------------------------------------
        */
    
        $query = Business::with([
                'user',
                'category',
                'products',
                'services'
            ])
            ->selectRaw("
                businesses.*,
                {$distanceSql} AS KMfromuser
            ", [
                $userLatitude,
                $userLongitude,
                $userLatitude
            ])
            ->where('verification_status', 'approved')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude');
    
        /*
        |--------------------------------------------------------------------------
        | Optional Filters
        |--------------------------------------------------------------------------
        */
    
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }
    
        if ($request->filled('business_type')) {
            $query->where('business_type', $request->business_type);
        }
    
        if ($request->filled('search')) {
            $searchTerm = '%' . $request->search . '%';
            $query->where(function ($q) use ($searchTerm) {
                $q->where('business_name', 'like', $searchTerm)
                    ->orWhere('description', 'like', $searchTerm)
                    ->orWhere('address', 'like', $searchTerm)
                    ->orWhere('country', 'like', $searchTerm)
                    ->orWhere('state', 'like', $searchTerm)
                    ->orWhere('district', 'like', $searchTerm)
                    ->orWhere('village', 'like', $searchTerm)
                    ->orWhere('taluka', 'like', $searchTerm)
                    ->orWhere('city', 'like', $searchTerm)
                    ->orWhere('pincode', 'like', $searchTerm);
            });
        }

        /*
        |--------------------------------------------------------------------------
        | Optional Radius Filter (only if provided)
        |--------------------------------------------------------------------------
        */
    
        if ($request->filled('radius')) {
            $query->havingRaw('KMfromuser <= ?', [$request->radius]);
        }
    
        /*
        |--------------------------------------------------------------------------
        | Sort by Distance (Nearest → Farthest)
        |--------------------------------------------------------------------------
        */
    
        $query->orderBy('KMfromuser', 'asc');
    
        /*
        |--------------------------------------------------------------------------
        | Pagination
        |--------------------------------------------------------------------------
        */
    
        $businesses = $query->paginate(10);
    
        /*
        |--------------------------------------------------------------------------
        | Return Response
        |--------------------------------------------------------------------------
        */
    
        return response()->json([
            'success' => true,
            'data'    => $businesses
        ]);
    }

    /**
     * Get single business details
     */
    public function show_old($id)
    {
        $business = Business::with([
            'user','category','products','services','reviews.user'
        ])->find($id);
        
        if (!$business) {
            return response()->json(['message' => 'Business not found'], 404);
        }
        
        // $business = Business::with(['user', 'category', 'products', 'services', 'reviews.user'])
        //     ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => ['business' => $business]
        ]);
    }

    public function show($id)
    {
        try {
            // Validate ID (optional but recommended)
            if (!is_numeric($id)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid business ID',
                    'errors'  => ['id' => ['Business ID must be numeric']]
                ], 422);
            }
    
            // Fetch business with relationships
            $business = Business::with([
                'user',
                'category',
                'products',
                'services',
                'reviews.user'
            ])->find($id);
    
            // Business not found
            if (!$business) {
                return response()->json([
                    'success' => false,
                    'message' => 'Business not found'
                ], 404);
            }
    
            // Success response
            return response()->json([
                'success' => true,
                'message' => 'Business fetched successfully',
                'data' => [
                    'business' => $business
                ]
            ], 200);
    
        } catch (\Throwable $e) {
    
            // Log error for debugging
            \Log::error('Business show API error', [
                'business_id' => $id,
                'error' => $e->getMessage()
            ]);
    
            // Server error response
            return response()->json([
                'success' => false,
                'message' => 'Something went wrong. Please try again later.'
            ], 500);
        }
    }
    
    public function showOnCategory_old($cat_id)
    {
        try {
            // Validate category ID
            if (!is_numeric($cat_id)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid category ID',
                ], 422);
            }
    
            // Fetch businesses by category_id
            $businesses = Business::with([
                'user',
                'category',
                'products',
                'services',
                'reviews.user'
            ])
            ->where('category_id', $cat_id)
            ->get();
    
            // No business found
            if ($businesses->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No businesses found for this category'
                ], 404);
            }
    
            // Success response
            return response()->json([
                'success' => true,
                'message' => 'Businesses fetched successfully',
                'data' => [
                    'businesses' => $businesses
                ]
            ], 200);
    
        } catch (\Throwable $e) {
    
            \Log::error('Business category API error', [
                'category_id' => $cat_id,
                'error' => $e->getMessage()
            ]);
    
            return response()->json([
                'success' => false,
                'message' => 'Something went wrong. Please try again later.'
            ], 500);
        }
    }

    public function showOnCategory_5KM(Request $request, $cat_id)
    {
        try {
            // Validate inputs
            $validator = Validator::make(
                array_merge($request->all(), ['cat_id' => $cat_id]),
                [
                    'cat_id' => 'required|numeric',
                    'latitude' => 'required|numeric|min:-90|max:90',
                    'longitude' => 'required|numeric|min:-180|max:180',
                    'radius' => 'nullable|numeric|min:0|max:100',
                ]
            );

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $userLatitude = $request->input('latitude');
            $userLongitude = $request->input('longitude');

            // Default radius = 5 KM
            $radiusKm = $request->input('radius', 5);

            // Haversine formula
            $distanceSql = "(
                6371 * acos(
                    cos(radians(?)) *
                    cos(radians(latitude)) *
                    cos(radians(longitude) - radians(?)) +
                    sin(radians(?)) *
                    sin(radians(latitude))
                )
            )";

            $businesses = Business::with([
                'user',
                'category',
                'products',
                'services',
                'reviews.user'
            ])
            ->selectRaw("businesses.*, {$distanceSql} AS distance", [
                $userLatitude,
                $userLongitude,
                $userLatitude
            ])
            ->where('category_id', $cat_id)
            ->where('verification_status', 'approved')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')

            // Filter within radius
            ->havingRaw('distance <= ?', [$radiusKm])

            ->orderBy('distance', 'asc')

            ->get();

            if ($businesses->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No businesses found within ' . $radiusKm . ' km for this category'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Businesses fetched successfully',
                'data' => [
                    'businesses' => $businesses,
                    'count' => $businesses->count(),
                    'radius_km' => $radiusKm
                ]
            ], 200);

        } catch (\Throwable $e) {

            \Log::error('Business category API error', [
                'category_id' => $cat_id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Something went wrong. Please try again later.'
            ], 500);
        }
    }
    
    public function showOnCategory(Request $request, $cat_id)
    {
        try {
            // Validate inputs
            $validator = Validator::make(
                array_merge($request->all(), ['cat_id' => $cat_id]),
                [
                    'cat_id' => 'required|numeric',
                    'latitude' => 'required|numeric|min:-90|max:90',
                    'longitude' => 'required|numeric|min:-180|max:180',
                ]
            );
    
            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }
    
            $userLatitude = $request->input('latitude');
            $userLongitude = $request->input('longitude');
    
            // Haversine formula
            $distanceSql = "(
                6371 * acos(
                    cos(radians(?)) *
                    cos(radians(latitude)) *
                    cos(radians(longitude) - radians(?)) +
                    sin(radians(?)) *
                    sin(radians(latitude))
                )
            )";
    
            $businesses = Business::with([
                    'user',
                    'category',
                    'products',
                    'services',
                    'reviews.user'
                ])
                ->selectRaw("businesses.*, {$distanceSql} AS KMfromuser", [
                    $userLatitude,
                    $userLongitude,
                    $userLatitude
                ])
                ->where('category_id', $cat_id)
                ->where('verification_status', 'approved')
                ->whereNotNull('latitude')
                ->whereNotNull('longitude')
    
                // Sort nearest to farthest
                ->orderBy('KMfromuser', 'asc')
    
                ->get();
    
            if ($businesses->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No businesses found for this category'
                ], 404);
            }
    
            // Optional: Round KM value
            $businesses->transform(function ($business) {
                $business->KMfromuser = round($business->KMfromuser, 2);
                return $business;
            });
    
            return response()->json([
                'success' => true,
                'message' => 'Businesses fetched successfully',
                'data' => [
                    'businesses' => $businesses,
                    'count' => $businesses->count()
                ]
            ], 200);
    
        } catch (\Throwable $e) {
    
            \Log::error('Business category API error', [
                'category_id' => $cat_id,
                'error' => $e->getMessage()
            ]);
    
            return response()->json([
                'success' => false,
                'message' => 'Something went wrong. Please try again later.'
            ], 500);
        }
    }

    /**
     * Update business
     */
    public function update_old(Request $request, $id)
    {
        $business = Business::where('user_id', $request->user()->id)
            ->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'business_name' => 'sometimes|string|max:255',
            'business_type' => 'sometimes',
            'category_id' => 'sometimes|integer|exists:business_categories,id',
            'description' => 'sometimes|string',
            'contact_phone' => 'nullable|string|max:20',
            'contact_email' => 'nullable|email',
            'website' => 'nullable|url',
            'photos' => 'nullable|array',
            'photos.*' => 'string',
            'opening_time' => 'sometimes|date_format:H:i',
            'closing_time' => 'sometimes|date_format:H:i',
        ]);

        if ($validator->fails()) {
            $errors = $validator->errors();
        
            return response()->json([
                'success' => false,
                'message' => $errors->first(), // 👈 get first error message
                'errors' => $errors
            ], 422);
        }
        
        $photoPaths = [];

        // Get existing photos
        $existingPhotos = $business->photo ? explode(',', $business->photo) : [];
        
        if ($request->photos) {
        
            foreach ($request->photos as $base64Image) {
        
                if (str_contains($base64Image, 'base64,')) {
                    $base64Image = explode('base64,', $base64Image)[1];
                }
        
                $imageData = base64_decode($base64Image);
        
                $fileName = 'business/photos/' . uniqid() . '.jpg';
        
                Storage::disk('public')->put($fileName, $imageData);
        
                $photoPaths[] = $fileName;
            }
        
            // OPTIONAL: delete old photos
            foreach ($existingPhotos as $oldPhoto) {
                if (Storage::disk('public')->exists(trim($oldPhoto))) {
                    Storage::disk('public')->delete(trim($oldPhoto));
                }
            }
        
            // Merge or replace (choose one)
            $finalPhotos = $photoPaths; // replace
            // $finalPhotos = array_merge($existingPhotos, $photoPaths); // append instead
        
            $business->update([
                'photo' => implode(',', $finalPhotos)
            ]);
        }

        $business->update($request->only([
            'business_name', 'business_type', 'category_id', 'description',
            'contact_phone', 'contact_email', 'website'
            , 'opening_time', 'closing_time'
        ]));

        // Email: business updated
        $this->notifications->createNotification(
            $request->user()->id,
            Notification::TYPE_PROFILE_UPDATE,
            'Business updated',
            'Your business "' . $business->business_name . '" details have been updated.',
            ['business_id' => $business->id],
            '/business/manage',
            Notification::PRIORITY_LOW,
            $business,
            ['in_app', 'email']
        );

        return response()->json([
            'success' => true,
            'message' => 'Business updated successfully',
            'data' => ['business' => $business]
        ]);
    }

    /**
     * Update business
     */
    public function update(Request $request, $id)
    {
        $business = Business::where('user_id', $request->user()->id)
            ->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'business_name' => 'sometimes|string|max:255',
            'business_type' => 'sometimes',
            'category_id' => 'sometimes|integer|exists:business_categories,id',
            'description' => 'sometimes|string',
            'contact_phone' => 'nullable|string|max:20',
            'contact_email' => 'nullable|email',

            // NEW ADDRESS FIELDS
            'country' => 'sometimes|string|max:100',
            'state' => 'sometimes|string|max:100',
            'district' => 'sometimes|string|max:100',
            'village' => 'nullable|string|max:100',
            'taluka' => 'nullable|string|max:100',
            'address' => 'nullable|string|max:500',
            'city' => 'sometimes|string|max:100',
            'pincode' => 'sometimes|digits:6',

            'website' => 'nullable|url',

            'photos' => 'nullable|array',
            'photos.*' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',

            'opening_time' => 'sometimes|date_format:H:i',
            'closing_time' => 'sometimes|date_format:H:i',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
        ]);

        if ($validator->fails()) {
            $errors = $validator->errors();

            return response()->json([
                'success' => false,
                'message' => $errors->first(),
                'errors' => $errors
            ], 422);
        }

        $photoPaths = [];

        // Existing photos
        $existingPhotos = $business->photo
            ? explode(',', $business->photo)
            : [];

        if ($request->hasFile('photos')) {

            foreach ($request->file('photos') as $photo) {
                $photoPaths[] = $photo->store('business/photos', 'public');
            }

            // Delete old photos
            foreach ($existingPhotos as $oldPhoto) {
                if (Storage::disk('public')->exists(trim($oldPhoto))) {
                    Storage::disk('public')->delete(trim($oldPhoto));
                }
            }

            $business->update([
                'photo' => implode(',', $photoPaths)
            ]);
        }

        // Update all fields
        $business->update($request->only([
            'business_name',
            'business_type',
            'category_id',
            'description',
            'contact_phone',
            'contact_email',

            'country',
            'state',
            'district',
            'village',
            'taluka',
            'address',
            'city',
            'pincode',

            'website',
            'opening_time',
            'closing_time',
            'latitude',
            'longitude'
        ]));

        // Notification
        $this->notifications->createNotification(
            $request->user()->id,
            Notification::TYPE_PROFILE_UPDATE,
            'Business updated',
            'Your business "' . $business->business_name . '" details have been updated.',
            ['business_id' => $business->id],
            '/business/manage',
            Notification::PRIORITY_LOW,
            $business,
            ['in_app', 'email']
        );

        return response()->json([
            'success' => true,
            'message' => 'Business updated successfully',
            'data' => [
                'business' => $business->fresh()
            ]
        ]);
    }

    /**
     * Add product to business
     */
    public function addProduct(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'business_id' => 'required|integer|exists:businesses,id',
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'cost' => 'nullable|numeric|min:0',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:5120',
            'images' => 'nullable|array|max:10',
            'images.*' => 'image|mimes:jpeg,png,jpg,webp,gif|max:5120',
        ]);

        if ($validator->fails()) {
            $errors = $validator->errors();
        
            return response()->json([
                'success' => false,
                'message' => $errors->first(), // 👈 get first error message
                'errors' => $errors
            ], 422);
        }

        // Verify business ownership
        $business = Business::where('id', $request->business_id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        // Handle image upload
        $imagePaths = $this->storeImages($request, 'products');
        $imagePath = $imagePaths[0] ?? null;

        $product = Product::create([
            'business_id' => $request->business_id,
            'name' => $request->name,
            'description' => $request->description,
            'cost' => $request->cost,
            'image_path' => $imagePath,
            'image_paths' => $imagePaths,
        ]);

        // Email: product added
        $this->notifications->createNotification(
            $request->user()->id,
            Notification::TYPE_BUSINESS_VERIFIED,
            'New product added',
            'A new product "' . $product->name . '" has been added to your business "' . $business->business_name . '".',
            [
                'business_id' => $business->id,
                'product_id' => $product->id,
            ],
            '/business/manage',
            Notification::PRIORITY_LOW,
            $product,
            ['in_app', 'email']
        );

        return response()->json([
            'success' => true,
            'message' => 'Product added successfully',
            'data' => ['product' => $product]
        ], 201);
    }

    /**
     * Add service to business
     */
    public function addService(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'business_id' => 'required|integer|exists:businesses,id',
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'cost' => 'nullable|numeric|min:0',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:5120',
            'images' => 'nullable|array|max:10',
            'images.*' => 'image|mimes:jpeg,png,jpg,webp,gif|max:5120',
        ]);

        if ($validator->fails()) {
            $errors = $validator->errors();
        
            return response()->json([
                'success' => false,
                'message' => $errors->first(), // 👈 get first error message
                'errors' => $errors
            ], 422);
        }

        // Verify business ownership
        $business = Business::where('id', $request->business_id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        // Handle image upload
        $imagePaths = $this->storeImages($request, 'services');
        $imagePath = $imagePaths[0] ?? null;

        $service = Service::create([
            'business_id' => $request->business_id,
            'name' => $request->name,
            'description' => $request->description,
            'cost' => $request->cost,
            'image_path' => $imagePath,
            'image_paths' => $imagePaths,
        ]);

        // Email: service added
        $this->notifications->createNotification(
            $request->user()->id,
            Notification::TYPE_BUSINESS_VERIFIED,
            'New service added',
            'A new service "' . $service->name . '" has been added to your business "' . $business->business_name . '".',
            [
                'business_id' => $business->id,
                'service_id' => $service->id,
            ],
            '/business/manage',
            Notification::PRIORITY_LOW,
            $service,
            ['in_app', 'email']
        );

        return response()->json([
            'success' => true,
            'message' => 'Service added successfully',
            'data' => ['service' => $service]
        ], 201);
    }

    /**
     * Get business products
     */
    public function getProducts($businessId)
    {
        $products = Product::where('business_id', $businessId)
            ->where('status', 'active')
            ->get();

        return response()->json([
            'success' => true,
            'data' => ['products' => $products]
        ]);
    }

    /**
     * Get a single active product by ID.
     */
    public function getProductById($id)
    {
        if (!ctype_digit((string) $id)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid product ID',
            ], 422);
        }

        $product = Product::with(['business.user', 'business.category'])
            ->where('status', 'active')
            ->find($id);

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Product not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Product fetched successfully',
            'data' => ['product' => $product],
        ]);
    }

    public function updateProduct(Request $request, $id)
    {
        $product = Product::whereHas('business', fn ($query) => $query->where('user_id', $request->user()->id))
            ->findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|required|string',
            'cost' => 'sometimes|nullable|numeric|min:0',
            'status' => 'sometimes|in:active,inactive',
            'images' => 'sometimes|array|max:10',
            'images.*' => 'image|mimes:jpeg,png,jpg,webp,gif|max:5120',
            'remove_image_paths' => 'sometimes|array',
            'remove_image_paths.*' => 'string|max:500',
        ]);

        $paths = $product->image_paths ?: array_values(array_filter([$product->image_path]));
        $remove = array_intersect($paths, $validated['remove_image_paths'] ?? []);
        foreach ($remove as $path) {
            Storage::disk('public')->delete($path);
        }
        $paths = array_values(array_diff($paths, $remove));
        $newPaths = $this->storeImages($request, 'products');
        $combinedPaths = array_values(array_merge($paths, $newPaths));
        $paths = array_slice($combinedPaths, 0, 10);
        $this->deleteImages(array_slice($combinedPaths, 10));

        $product->update(array_merge(
            $request->only(['name', 'description', 'cost', 'status']),
            ['image_path' => $paths[0] ?? null, 'image_paths' => $paths]
        ));

        return response()->json(['success' => true, 'message' => 'Product updated successfully', 'data' => ['product' => $product->fresh()]]);
    }

    public function deleteProduct(Request $request, $id)
    {
        $product = Product::whereHas('business', fn ($query) => $query->where('user_id', $request->user()->id))
            ->findOrFail($id);
        $this->deleteImages($product->image_paths ?: array_filter([$product->image_path]));
        $product->delete();

        return response()->json(['success' => true, 'message' => 'Product deleted successfully']);
    }

    /**
     * Get business services
     */
    public function getServices($businessId)
    {
        $services = Service::where('business_id', $businessId)
            ->where('status', 'active')
            ->get();

        return response()->json([
            'success' => true,
            'data' => ['services' => $services]
        ]);
    }

    /**
     * Get a single active service by ID.
     */
    public function getServiceById($id)
    {
        if (!ctype_digit((string) $id)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid service ID',
            ], 422);
        }

        $service = Service::with(['business.user', 'business.category'])
            ->where('status', 'active')
            ->find($id);

        if (!$service) {
            return response()->json([
                'success' => false,
                'message' => 'Service not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Service fetched successfully',
            'data' => ['service' => $service],
        ]);
    }

    public function updateService(Request $request, $id)
    {
        $service = Service::whereHas('business', fn ($query) => $query->where('user_id', $request->user()->id))
            ->findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|required|string',
            'cost' => 'sometimes|nullable|numeric|min:0',
            'status' => 'sometimes|in:active,inactive',
            'images' => 'sometimes|array|max:10',
            'images.*' => 'image|mimes:jpeg,png,jpg,webp,gif|max:5120',
            'remove_image_paths' => 'sometimes|array',
            'remove_image_paths.*' => 'string|max:500',
        ]);

        $paths = $service->image_paths ?: array_values(array_filter([$service->image_path]));
        $remove = array_intersect($paths, $validated['remove_image_paths'] ?? []);
        foreach ($remove as $path) {
            Storage::disk('public')->delete($path);
        }
        $paths = array_values(array_diff($paths, $remove));
        $newPaths = $this->storeImages($request, 'services');
        $combinedPaths = array_values(array_merge($paths, $newPaths));
        $paths = array_slice($combinedPaths, 0, 10);
        $this->deleteImages(array_slice($combinedPaths, 10));

        $service->update(array_merge(
            $request->only(['name', 'description', 'cost', 'status']),
            ['image_path' => $paths[0] ?? null, 'image_paths' => $paths]
        ));

        return response()->json(['success' => true, 'message' => 'Service updated successfully', 'data' => ['service' => $service->fresh()]]);
    }

    public function deleteService(Request $request, $id)
    {
        $service = Service::whereHas('business', fn ($query) => $query->where('user_id', $request->user()->id))
            ->findOrFail($id);
        $this->deleteImages($service->image_paths ?: array_filter([$service->image_path]));
        $service->delete();

        return response()->json(['success' => true, 'message' => 'Service deleted successfully']);
    }

    /** Create an enquiry for another user's product or service. */
    public function createEnquiry(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'nullable|required_without:service_id|integer|exists:products,id',
            'service_id' => 'nullable|required_without:product_id|integer|exists:services,id',
            'quantity' => 'sometimes|integer|min:1|max:4294967295',
            'price' => 'nullable|numeric|min:0|max:9999999999.99',
            'description' => 'required|string|max:2000',
        ]);
        abort_if(filled($validated['product_id'] ?? null) && filled($validated['service_id'] ?? null), 422, 'Send either product_id or service_id, not both.');

        $item = filled($validated['product_id'] ?? null)
            ? Product::with('business')->where('status', 'active')->findOrFail($validated['product_id'])
            : Service::with('business')->where('status', 'active')->findOrFail($validated['service_id']);
        abort_if($item->business->user_id === $request->user()->id, 422, 'You cannot enquire about your own business listing.');

        $enquiry = BusinessEnquiry::create([
            'user_id' => $request->user()->id,
            'business_id' => $item->business_id,
            'enquirable_type' => $item::class,
            'enquirable_id' => $item->id,
            'quantity' => $validated['quantity'] ?? 1,
            'price' => $validated['price'] ?? $item->cost,
            'description' => $validated['description'],
        ]);

        $this->notifications->createNotification(
            $item->business->user_id,
            'business_enquiry',
            'New enquiry for '.$item->name,
            $request->user()->name.' sent an enquiry for '.$item->name.'.',
            ['enquiry_id' => $enquiry->id, 'quantity' => $enquiry->quantity, 'business_id' => $item->business_id],
            '/dashboard/business/enquiries/'.$enquiry->id,
            Notification::PRIORITY_MEDIUM,
            $enquiry,
            ['in_app', 'push']
        );

        return response()->json([
            'success' => true,
            'message' => 'Enquiry sent successfully.',
            'data' => ['enquiry' => $this->enquiryQuery()->findOrFail($enquiry->id)],
        ], 201);
    }

    /** List enquiries sent by the user or received by their businesses. */
    public function enquiries(Request $request)
    {
        $items = $this->enquiryQuery()
            ->where(function ($query) use ($request) {
                $query->where('user_id', $request->user()->id)
                    ->orWhereHas('business', fn ($business) => $business->where('user_id', $request->user()->id));
            })
            ->latest()
            ->paginate(min(100, max(1, $request->integer('per_page', 20))));

        return response()->json(['success' => true, 'data' => $items]);
    }

    /** List every enquiry received for the authenticated user's products and services. */
    public function receivedEnquiries(Request $request)
    {
        $items = $this->enquiryQuery()
            ->whereHas('business', fn ($business) => $business->where('user_id', $request->user()->id))
            ->latest()
            ->paginate(min(100, max(1, $request->integer('per_page', 20))));

        return response()->json(['success' => true, 'data' => $items]);
    }

    /**
     * List product and service enquiries for one business.
     * The owner sees every received enquiry; other users see only enquiries
     * that they personally sent to this business.
     */
    public function businessEnquiries(Request $request, Business $business)
    {
        $isOwner = $business->user_id === $request->user()->id;
        $query = $this->enquiryQuery()->where('business_id', $business->id);
        if (! $isOwner) {
            $query->where('user_id', $request->user()->id);
        }

        $items = $query->latest()
            ->paginate(min(100, max(1, $request->integer('per_page', 20))));

        return response()->json([
            'success' => true,
            'data' => [
                'business' => $business->load('category'),
                'enquiries' => $items,
                'scope' => $isOwner ? 'received' : 'sent_by_me',
            ],
        ]);
    }

    /** List enquiries received for one product owned by the authenticated user. */
    public function productEnquiries(Request $request, Product $product)
    {
        $this->authorizeEnquiryItemOwner($request, $product);

        return $this->enquiriesForItem($request, $product);
    }

    /** List enquiries received for one service owned by the authenticated user. */
    public function serviceEnquiries(Request $request, Service $service)
    {
        $this->authorizeEnquiryItemOwner($request, $service);

        return $this->enquiriesForItem($request, $service);
    }

    /** Get one enquiry with requester, catalog item and business details. */
    public function enquiryDetails(Request $request, BusinessEnquiry $enquiry)
    {
        $enquiry->load(['user:id,name,email,phone,photo', 'business.user:id,name,email,phone', 'business.category', 'enquirable']);
        abort_unless($enquiry->user_id === $request->user()->id || $enquiry->business->user_id === $request->user()->id, 403, 'You cannot view this enquiry.');

        return response()->json(['success' => true, 'data' => ['enquiry' => $enquiry]]);
    }

    private function enquiryQuery()
    {
        return BusinessEnquiry::with([
            'user:id,name,email,phone,photo',
            'business.user:id,name,email,phone',
            'business.category',
            'enquirable',
        ]);
    }

    private function enquiriesForItem(Request $request, Product|Service $item)
    {
        $items = $this->enquiryQuery()
            ->where('enquirable_type', $item::class)
            ->where('enquirable_id', $item->id)
            ->latest()
            ->paginate(min(100, max(1, $request->integer('per_page', 20))));

        return response()->json([
            'success' => true,
            'data' => [
                'item' => $item->load('business'),
                'enquiries' => $items,
            ],
        ]);
    }

    private function authorizeEnquiryItemOwner(Request $request, Product|Service $item): void
    {
        $item->loadMissing('business');
        abort_unless($item->business && $item->business->user_id === $request->user()->id, 403, 'You cannot view enquiries for this listing.');
    }

    /**
     * Delete business
     */
    public function destroy(Request $request, $id)
    {
        $business = Business::where('user_id', $request->user()->id)
            ->findOrFail($id);

        $business->load(['products', 'services']);
        foreach ($business->products as $product) {
            $this->deleteImages($product->image_paths ?: array_filter([$product->image_path]));
        }
        foreach ($business->services as $service) {
            $this->deleteImages($service->image_paths ?: array_filter([$service->image_path]));
        }
        $business->delete();

        return response()->json([
            'success' => true,
            'message' => 'Business deleted successfully'
        ]);
    }

    private function storeImages(Request $request, string $directory): array
    {
        $files = $request->file('images', []);
        if ($request->hasFile('image')) {
            array_unshift($files, $request->file('image'));
        }

        return collect($files)->take(10)->map(fn ($file) => $file->store($directory, 'public'))->values()->all();
    }

    private function deleteImages(array $paths): void
    {
        foreach (array_unique(array_filter($paths)) as $path) {
            Storage::disk('public')->delete($path);
        }
    }
}
