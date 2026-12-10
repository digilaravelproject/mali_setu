<?php

namespace App\Http\Controllers;

use App\Models\Blog;
use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\JobPosting;
use App\Models\MatrimonyProfile;
use App\Models\VolunteerOpportunity;
use App\Models\VolunteerProfile;
use App\Models\Webinar;

class PublicHomeController extends Controller
{
    public function __invoke()
    {
        $featuredProfiles = MatrimonyProfile::approved()
            ->with('user:id,name,photo')
            ->latest('approved_at')
            ->limit(4)
            ->get();

        $featuredBusinesses = Business::approved()
            ->with('category:id,name')
            ->latest('verified_at')
            ->limit(4)
            ->get();

        $jobs = JobPosting::query()
            ->with('business:id,business_name')
            ->where('is_active', true)
            ->where('status', 'approved')
            ->where(fn ($query) => $query->whereNull('application_deadline')->orWhere('application_deadline', '>=', now()))
            ->latest()
            ->limit(4)
            ->get();

        $volunteerOpportunities = VolunteerOpportunity::query()
            ->where('status', 'active')
            ->where(fn ($query) => $query->whereNull('end_date')->orWhereDate('end_date', '>=', today()))
            ->orderBy('start_date')
            ->limit(3)
            ->get();

        $blogs = Blog::query()
            ->with(['user:id,name', 'category:id,name'])
            ->where('is_active', true)
            ->latest()
            ->limit(3)
            ->get();

        $webinars = Webinar::query()
            ->withCount('registrations')
            ->where('status', 'published')
            ->where('starts_at', '>=', now())
            ->orderBy('starts_at')
            ->limit(3)
            ->get();

        $stats = [
            'profiles' => MatrimonyProfile::approved()->count(),
            'businesses' => Business::approved()->count(),
            'jobs' => JobPosting::where('is_active', true)->where('status', 'approved')->count(),
            'volunteers' => VolunteerProfile::where('status', 'active')->count(),
        ];

        $businessCategories = BusinessCategory::where('is_active', true)
            ->withCount(['businesses' => fn ($query) => $query->where('verification_status', 'approved')])
            ->orderByDesc('businesses_count')
            ->limit(8)
            ->get();

        return view('landing_page', compact(
            'featuredProfiles',
            'featuredBusinesses',
            'jobs',
            'volunteerOpportunities',
            'blogs',
            'webinars',
            'stats',
            'businessCategories',
        ));
    }
}
