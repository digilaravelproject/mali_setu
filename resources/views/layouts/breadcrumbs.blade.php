@php
    $routeName = request()->route()?->getName();
    $routeLabels = [
        'dashboard' => 'Dashboard',
        'blogs.index' => 'Blog Portal',
        'blogs.create' => 'Write a Blog',
        'blogs.show' => 'Blog Details',
        'blogs.edit' => 'Edit Blog',
        'webinars.index' => 'Webinars',
        'webinars.show' => 'Webinar Details',
        'webinars.my' => 'My Webinars',
        'matrimony.index' => 'Matrimony',
        'matrimony.create' => 'Create Matrimony Profile',
        'matrimony.edit' => 'Edit Matrimony Profile',
        'matrimony.browse' => 'Matrimony Profiles',
        'matrimony.show' => 'Matrimony Profile',
        'matrimony.requests' => 'Matrimony Requests',
        'matrimony.conversations' => 'Messages',
        'dashboard.business.index' => 'My Business',
        'dashboard.business.create' => 'Create Business',
        'dashboard.business.edit' => 'Edit Business',
        'dashboard.business.browse' => 'Business Directory',
        'dashboard.business.show' => 'Business Profile',
        'dashboard.jobs.applied' => 'Jobs',
        'subscriptions.index' => 'Subscriptions',
        'volunteers.index' => 'Volunteer',
        'volunteers.browse' => 'Volunteer Opportunities',
        'referrals.index' => 'Referrals',
        'dashboard.privacy-policy' => 'Privacy Policy',
        'dashboard.terms-conditions' => 'Terms & Conditions',
        'dashboard.contact-support' => 'Contact Support',
    ];
    $currentLabel = $routeLabels[$routeName] ?? Str::of((string) $routeName)->afterLast('.')->replace('-', ' ')->title();
@endphp

<nav class="ms-breadcrumb" aria-label="Breadcrumb">
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}"><i class="fa-solid fa-house me-1"></i>Dashboard</a>
        </li>
        @if($routeName !== 'dashboard')
            <li class="breadcrumb-item active" aria-current="page">{{ $currentLabel }}</li>
        @endif
    </ol>
</nav>
