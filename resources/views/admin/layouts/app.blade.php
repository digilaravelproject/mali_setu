<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('landing_page_logo.jpeg') }}">
    <title>@yield('title', 'Admin Dashboard') - Mali Setu</title>
    
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        :root {
            --primary-color: #84144f;
            --secondary-color: #aa1262;
            --sidebar-width: 280px;
            --header-height: 70px;
        }
        
        body {
            font-family: 'Nunito', sans-serif;
            background-color: #f8fafc;
        }
        
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            width: var(--sidebar-width);
            background: linear-gradient(135deg, var(--primary-color) 0%, #630837 100%);
            color: white;
            z-index: 1000;
            transition: all 0.3s ease;
            overflow-y: auto;
        }
        
        .sidebar-header {
            padding: 1.5rem;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .sidebar-brand {
            font-size: 1.5rem;
            font-weight: 700;
            color: white;
            text-decoration: none;
        }
        
        .sidebar-nav {
            padding: 1rem 0;
        }
        
        .nav-item {
            margin: 0.25rem 1rem;
        }
        
        .nav-link {
            display: flex;
            align-items: center;
            padding: 0.75rem 1rem;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .nav-link:hover,
        .nav-link.active {
            background-color: rgba(255,255,255,0.1);
            color: white;
            transform: translateX(5px);
        }
        
        .nav-link i {
            width: 20px;
            margin-right: 0.75rem;
            font-size: 1.1rem;
        }

        .nav-link[data-bs-toggle="collapse"] .fa-chevron-down {
            margin: 0 0 0 auto;
            transition: transform 0.25s ease;
        }

        .nav-link[data-bs-toggle="collapse"][aria-expanded="true"] .fa-chevron-down {
            transform: rotate(180deg);
        }
        
        .main-content {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
        }
        
        .top-header {
            position: relative;
            z-index: 1030;
            overflow: visible;
            background: white;
            height: var(--header-height);
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 2rem;
        }
        
        .content-area {
            padding: 2rem;
        }
        
        .stats-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border: none;
            transition: transform 0.3s ease;
        }
        
        .stats-card:hover {
            transform: translateY(-5px);
        }
        
        .stats-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
        }
        
        .stats-icon.users { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .stats-icon.business { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
        .stats-icon.matrimony { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }
        .stats-icon.payments { background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); }
        
        .stats-number {
            font-size: 2rem;
            font-weight: 700;
            color: #1f2937;
            margin: 0;
        }
        
        .stats-label {
            color: #6b7280;
            font-size: 0.875rem;
            margin: 0;
        }
        
        .stats-change {
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .stats-change.positive { color: #10b981; }
        .stats-change.negative { color: #ef4444; }
        
        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .card-header {
            background: white;
            border-bottom: 1px solid #e5e7eb;
            padding: 1.25rem 1.5rem;
            font-weight: 600;
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-primary:hover {
            background-color: #630837;
            border-color: #630837;
        }
        
        .table {
            border-radius: 8px;
            overflow: hidden;
        }
        
        .table thead th {
            background-color: #f8fafc;
            border: none;
            font-weight: 600;
            color: #374151;
        }
        
        .badge {
            font-size: 0.75rem;
            padding: 0.375rem 0.75rem;
        }
        
        .dropdown-menu {
            border: none;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            border-radius: 8px;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.show {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
            }
        }
        .location-sync-loader {
            position: fixed;
            inset: 0;
            z-index: 9999;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 1rem;
            background: rgba(20, 10, 16, .58);
            backdrop-filter: blur(4px);
        }
        .location-sync-loader.is-visible { display: flex; }
        .location-sync-loader-card {
            min-width: 260px;
            padding: 2rem 2.4rem;
            border-radius: 22px;
            color: #1f2937;
            text-align: center;
            background: #fff;
            box-shadow: 0 24px 70px rgba(0, 0, 0, .28);
        }
        .location-sync-spinner {
            width: 58px;
            height: 58px;
            margin: 0 auto 1rem;
            border: 6px solid #f4dce9;
            border-top-color: var(--primary-color);
            border-radius: 50%;
            animation: location-sync-spin .8s linear infinite;
        }
        @keyframes location-sync-spin { to { transform: rotate(360deg); } }
    </style>
    
    @stack('styles')
    <link href="{{ asset('css/mali-setu-theme.css') }}" rel="stylesheet">
</head>
<body class="ms-admin-shell">
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <a href="{{ route(auth()->user()->isSuperAdmin() ? 'admin.dashboard' : \App\Support\AdminPermissionRegistry::firstAccessibleRoute(auth()->user())) }}" class="sidebar-brand">
                <i class="fas fa-heart me-2"></i>
                Mali Setu
            </a>
        </div>
        
        <nav class="sidebar-nav">
            <div class="nav-item {{ auth()->user()->canAccessAdminModule('dashboard') ? '' : 'd-none' }}">
                <a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                    <i class="fas fa-tachometer-alt"></i>
                    Dashboard
                </a>
            </div>
            
            <div class="nav-item {{ auth()->user()->canAccessAdminModule('analytics') ? '' : 'd-none' }}">
                <a href="{{ route('admin.analytics') }}" class="nav-link {{ request()->routeIs('admin.analytics') ? 'active' : '' }}">
                    <i class="fas fa-chart-line"></i>
                    Analytics
                </a>
            </div>

            <div class="nav-item {{ auth()->user()->canAccessAdminModule('locations') ? '' : 'd-none' }}">
                <a class="nav-link d-flex justify-content-between align-items-center {{ request()->routeIs('admin.locations.*') ? 'active' : '' }}" data-bs-toggle="collapse" href="#locationsMenu" aria-expanded="{{ request()->routeIs('admin.locations.*') ? 'true' : 'false' }}">
                    <span><i class="fas fa-location-dot"></i> Locations</span><i class="fas fa-chevron-down"></i>
                </a>
                <div class="collapse {{ request()->routeIs('admin.locations.*') ? 'show' : '' }}" id="locationsMenu">
                    <div class="nav-item" style="margin-left:.6rem"><a href="{{ route('admin.locations.states.index') }}" class="nav-link {{ request()->routeIs('admin.locations.states.*') ? 'active' : '' }}"><i class="fas fa-flag"></i> States</a></div>
                    <div class="nav-item" style="margin-left:.6rem"><a href="{{ route('admin.locations.districts.index') }}" class="nav-link {{ request()->routeIs('admin.locations.districts.*') ? 'active' : '' }}"><i class="fas fa-map"></i> Districts</a></div>
                    <div class="nav-item" style="margin-left:.6rem"><a href="{{ route('admin.locations.talukas.index') }}" class="nav-link {{ request()->routeIs('admin.locations.talukas.*') ? 'active' : '' }}"><i class="fas fa-diagram-project"></i> Talukas</a></div>
                    <div class="nav-item" style="margin-left:.6rem"><a href="{{ route('admin.locations.localities.index') }}" class="nav-link {{ request()->routeIs('admin.locations.localities.*') ? 'active' : '' }}"><i class="fas fa-city"></i> City / Village</a></div>
                </div>
            </div>

            <div class="nav-item {{ auth()->user()->canAccessAdminModule('webinars') ? '' : 'd-none' }}">
                <a class="nav-link d-flex justify-content-between align-items-center {{ request()->routeIs('admin.webinars.*') ? 'active' : '' }}" data-bs-toggle="collapse" href="#webinarsMenu" aria-expanded="{{ request()->routeIs('admin.webinars.*') ? 'true' : 'false' }}">
                    <span><i class="fas fa-video"></i>Webinars</span><i class="fas fa-chevron-down"></i>
                </a>
                <div class="collapse {{ request()->routeIs('admin.webinars.*') ? 'show' : '' }}" id="webinarsMenu">
                    <div class="nav-item {{ auth()->user()->hasAdminPermission('webinars.list') ? '' : 'd-none' }}" style="margin-left:.6rem"><a href="{{ route('admin.webinars.index') }}" class="nav-link {{ request()->routeIs('admin.webinars.index') || request()->routeIs('admin.webinars.edit') ? 'active' : '' }}"><i class="fas fa-list"></i> All Webinars</a></div>
                    <div class="nav-item {{ auth()->user()->hasAdminPermission('webinars.create') ? '' : 'd-none' }}" style="margin-left:.6rem"><a href="{{ route('admin.webinars.create') }}" class="nav-link {{ request()->routeIs('admin.webinars.create') ? 'active' : '' }}"><i class="fas fa-plus-circle"></i> Create Webinar</a></div>
                </div>
            </div>

            <div class="nav-item {{ auth()->user()->canAccessAdminModule('homepage_heroes') ? '' : 'd-none' }}">
                <a href="{{ route('heroes.index') }}" 
                class="nav-link {{ request()->routeIs('heroes.*') ? 'active' : '' }}">
                    <i class="fas fa-image"></i>
                    <span>Homepage Heroes</span>
                </a>
            </div>
            
            <div class="nav-item {{ auth()->user()->hasAdminPermission('users.list') ? '' : 'd-none' }}">
                <a href="{{ route('admin.users.index') }}" class="nav-link {{ request()->routeIs('admin.users.*') && !request()->routeIs('admin.users.verification.*') ? 'active' : '' }}">
                    <i class="fas fa-users"></i>
                    User Management
                </a>
            </div>

            @if(auth()->user()->isSuperAdmin())
            <div class="nav-item">
                <a href="{{ route('admin.teams.index') }}" class="nav-link {{ request()->routeIs('admin.teams.*') ? 'active' : '' }}">
                    <i class="fas fa-user-shield"></i>
                    Teams
                </a>
            </div>
            @endif

            <div class="nav-item {{ auth()->user()->canAccessAdminModule('bloggers') ? '' : 'd-none' }}">
                <a class="nav-link d-flex justify-content-between align-items-center {{ request()->routeIs('admin.bloggers.*') || request()->routeIs('admin.blogs.access') ? 'active' : '' }}"
                   data-bs-toggle="collapse" href="#bloggersMenu" role="button" aria-expanded="{{ request()->routeIs('admin.bloggers.*') || request()->routeIs('admin.blogs.access') ? 'true' : 'false' }}" aria-controls="bloggersMenu">
                    <span><i class="fas fa-users-cog"></i> Manage Blogger</span>
                    <i class="fas fa-chevron-down"></i>
                </a>

                <div class="collapse {{ request()->routeIs('admin.bloggers.*') || request()->routeIs('admin.blogs.access') ? 'show' : '' }}" id="bloggersMenu">
                    <div class="nav-item {{ auth()->user()->hasAdminPermission('bloggers.list') || auth()->user()->hasAdminPermission('bloggers.create') ? '' : 'd-none' }}" style="margin-left: .6rem;">
                        <a href="{{ route('admin.bloggers.index') }}" class="nav-link {{ request()->routeIs('admin.bloggers.index') || request()->routeIs('admin.bloggers.create') || request()->routeIs('admin.bloggers.edit') ? 'active' : '' }}">
                            <i class="fas fa-user-plus"></i>
                            Add Blogger
                        </a>
                    </div>

                    <div class="nav-item {{ auth()->user()->hasAdminPermission('bloggers.access.view') ? '' : 'd-none' }}" style="margin-left: .6rem;">
                        <a href="{{ route('admin.blogs.access') }}" class="nav-link {{ request()->routeIs('admin.blogs.access') ? 'active' : '' }}">
                            <i class="fas fa-user-lock"></i>
                            Blog Access
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="nav-item {{ auth()->user()->hasAdminPermission('users.verification.list') ? '' : 'd-none' }}">
                <a href="{{ route('admin.users.verification.pending') }}" class="nav-link {{ request()->routeIs('admin.users.verification.*') ? 'active' : '' }}">
                    <i class="fas fa-certificate"></i>
                    Verifications
                </a>
            </div>

            <div class="nav-item {{ auth()->user()->canAccessAdminModule('plans') ? '' : 'd-none' }}">
                <a class="nav-link d-flex justify-content-between align-items-center {{ request()->routeIs('admin.plans.*') ? 'active' : '' }}"
                   data-bs-toggle="collapse" href="#plansMenu" role="button" aria-expanded="{{ request()->routeIs('admin.plans.*') ? 'true' : 'false' }}" aria-controls="plansMenu">
                    <span><i class="fas fa-list-alt"></i> Manage Plans</span>
                    <i class="fas fa-chevron-down"></i>
                </a>

                <div class="collapse {{ request()->routeIs('admin.plans.*') ? 'show' : '' }}" id="plansMenu">
                    <div class="nav-item {{ auth()->user()->hasAdminPermission('plans.business.list') ? '' : 'd-none' }}" style="margin-left: .6rem;">
                        <a href="{{ route('admin.plans.business.index') }}" class="nav-link {{ request()->routeIs('admin.plans.business.*') ? 'active' : '' }}">
                            <i class="fas fa-briefcase"></i>
                            Business Plans
                        </a>
                    </div>

                    <div class="nav-item {{ auth()->user()->hasAdminPermission('plans.matrimony.list') ? '' : 'd-none' }}" style="margin-left: .6rem;">
                        <a href="{{ route('admin.plans.matrimony.index') }}" class="nav-link {{ request()->routeIs('admin.plans.matrimony.*') ? 'active' : '' }}">
                            <i class="fas fa-user-friends"></i>
                            Matrimony Plans
                        </a>
                    </div>
                </div>
            </div>

            <div class="nav-item {{ auth()->user()->canAccessAdminModule('categories') ? '' : 'd-none' }}">
                <a href="{{ route('admin.category.index') }}" class="nav-link {{ request()->routeIs('admin.category.*') ? 'active' : '' }}">
                    <i class="fas fa-shopping-bag"></i>
                    Category
                </a>
            </div>
            
            <div class="nav-item {{ auth()->user()->canAccessAdminModule('businesses') ? '' : 'd-none' }}">
                <a class="nav-link d-flex align-items-center {{ request()->routeIs('admin.businesses.*') ? 'active' : '' }}" data-bs-toggle="collapse" href="#businessesMenu" aria-expanded="{{ request()->routeIs('admin.businesses.*') ? 'true' : 'false' }}">
                    <i class="fas fa-building"></i><span>Businesses</span><i class="fas fa-chevron-down dropdown-chevron"></i>
                </a>
                <div class="collapse {{ request()->routeIs('admin.businesses.*') ? 'show' : '' }}" id="businessesMenu">
                    <div class="nav-item {{ auth()->user()->hasAdminPermission('businesses.list') ? '' : 'd-none' }}" style="margin-left:.6rem"><a href="{{ route('admin.businesses.index') }}" class="nav-link"><i class="fas fa-list"></i> All Businesses</a></div>
                    <div class="nav-item {{ auth()->user()->hasAdminPermission('businesses.verification.list') ? '' : 'd-none' }}" style="margin-left:.6rem"><a href="{{ route('admin.businesses.verification') }}" class="nav-link"><i class="fas fa-check-circle"></i> Verification</a></div>
                </div>
            </div>

            <div class="nav-item {{ auth()->user()->canAccessAdminModule('jobs') ? '' : 'd-none' }}">
                <a class="nav-link d-flex align-items-center {{ request()->routeIs('admin.jobs.*') ? 'active' : '' }}"
                   data-bs-toggle="collapse" href="#jobsCareersMenu" role="button"
                   aria-expanded="{{ request()->routeIs('admin.jobs.*') ? 'true' : 'false' }}" aria-controls="jobsCareersMenu">
                    <i class="fas fa-briefcase"></i>
                    <span>Jobs &amp; Careers</span>
                    <i class="fas fa-chevron-down dropdown-chevron"></i>
                </a>
                <div class="collapse {{ request()->routeIs('admin.jobs.*') ? 'show' : '' }}" id="jobsCareersMenu">
                    <div class="nav-item {{ auth()->user()->hasAdminPermission('jobs.list') ? '' : 'd-none' }}" style="margin-left:.6rem"><a href="{{ route('admin.jobs.index') }}" class="nav-link {{ request()->routeIs('admin.jobs.index') || request()->routeIs('admin.jobs.edit') ? 'active' : '' }}"><i class="fas fa-list"></i> All Jobs</a></div>
                    <div class="nav-item {{ auth()->user()->hasAdminPermission('jobs.create') ? '' : 'd-none' }}" style="margin-left:.6rem"><a href="{{ route('admin.jobs.create') }}" class="nav-link {{ request()->routeIs('admin.jobs.create') ? 'active' : '' }}"><i class="fas fa-plus-circle"></i> Add Job</a></div>
                    <div class="nav-item {{ auth()->user()->hasAdminPermission('jobs.applications.list') ? '' : 'd-none' }}" style="margin-left:.6rem"><a href="{{ route('admin.jobs.applications') }}" class="nav-link {{ request()->routeIs('admin.jobs.applications*') ? 'active' : '' }}"><i class="fas fa-file-alt"></i> Applications</a></div>
                </div>
            </div>
            
            <div class="nav-item {{ auth()->user()->canAccessAdminModule('volunteers') ? '' : 'd-none' }}">
                <a class="nav-link d-flex align-items-center {{ request()->routeIs('admin.volunteers.*') ? 'active' : '' }}" data-bs-toggle="collapse" href="#volunteersMenu" aria-expanded="{{ request()->routeIs('admin.volunteers.*') ? 'true' : 'false' }}">
                    <i class="fas fa-hands-helping"></i><span>Volunteers</span><i class="fas fa-chevron-down dropdown-chevron"></i>
                </a>
                <div class="collapse {{ request()->routeIs('admin.volunteers.*') ? 'show' : '' }}" id="volunteersMenu">
                    <div class="nav-item {{ auth()->user()->hasAdminPermission('volunteers.list') ? '' : 'd-none' }}" style="margin-left:.6rem"><a href="{{ route('admin.volunteers.index') }}" class="nav-link {{ request()->routeIs('admin.volunteers.index') || request()->routeIs('admin.volunteers.registered-users') ? 'active' : '' }}"><i class="fas fa-users"></i> All Volunteers</a></div>
                    <div class="nav-item {{ auth()->user()->hasAdminPermission('volunteers.referrals.list') ? '' : 'd-none' }}" style="margin-left:.6rem"><a href="{{ route('admin.volunteers.referral-reports') }}" class="nav-link {{ request()->routeIs('admin.volunteers.referral-reports*') ? 'active' : '' }}"><i class="fas fa-chart-column"></i> Referral Reports</a></div>
                </div>
            </div>
            
            <div class="nav-item {{ auth()->user()->canAccessAdminModule('donations') ? '' : 'd-none' }}">
                <a class="nav-link d-flex align-items-center {{ request()->routeIs('admin.donations.*') ? 'active' : '' }}" data-bs-toggle="collapse" href="#contributionMenu" aria-expanded="{{ request()->routeIs('admin.donations.*') ? 'true' : 'false' }}">
                    <i class="fas fa-heart"></i><span>Contribution</span><i class="fas fa-chevron-down dropdown-chevron"></i>
                </a>
                <div class="collapse {{ request()->routeIs('admin.donations.*') ? 'show' : '' }}" id="contributionMenu">
                    <div class="nav-item {{ auth()->user()->hasAdminPermission('donations.list') ? '' : 'd-none' }}" style="margin-left:.6rem"><a href="{{ route('admin.donations.index') }}" class="nav-link"><i class="fas fa-list"></i> Contributions</a></div>
                    <div class="nav-item {{ auth()->user()->hasAdminPermission('donations.causes.list') ? '' : 'd-none' }}" style="margin-left:.6rem"><a href="{{ route('admin.donations.causes') }}" class="nav-link"><i class="fas fa-bullseye"></i> Causes</a></div>
                </div>
            </div>
            
            <div class="nav-item {{ auth()->user()->canAccessAdminModule('matrimony') ? '' : 'd-none' }}">
                <a class="nav-link d-flex justify-content-between align-items-center {{ request()->routeIs('admin.matrimony.*') ? 'active' : '' }}"
                   data-bs-toggle="collapse" href="#matrimonyMenu" aria-expanded="{{ request()->routeIs('admin.matrimony.*') ? 'true' : 'false' }}">
                    <span><i class="fas fa-heart"></i> Matrimony</span><i class="fas fa-chevron-down"></i>
                </a>
                <div class="collapse {{ request()->routeIs('admin.matrimony.*') ? 'show' : '' }}" id="matrimonyMenu">
                    <div class="nav-item {{ auth()->user()->hasAdminPermission('matrimony.profiles.list') ? '' : 'd-none' }}" style="margin-left:.6rem"><a href="{{ route('admin.matrimony.index') }}" class="nav-link {{ request()->routeIs('admin.matrimony.index') || request()->routeIs('admin.matrimony.show') || request()->routeIs('admin.matrimony.edit') ? 'active' : '' }}"><i class="fas fa-user-friends"></i> Matrimony Profiles</a></div>
                    <div class="nav-item {{ auth()->user()->hasAdminPermission('matrimony.connections.view') ? '' : 'd-none' }}" style="margin-left:.6rem"><a href="{{ route('admin.matrimony.connections') }}" class="nav-link {{ request()->routeIs('admin.matrimony.connections') ? 'active' : '' }}"><i class="fas fa-paper-plane"></i> Request Analysis</a></div>
                    <div class="nav-item {{ auth()->user()->hasAdminPermission('matrimony.chats.view') ? '' : 'd-none' }}" style="margin-left:.6rem"><a href="{{ route('admin.matrimony.chats') }}" class="nav-link {{ request()->routeIs('admin.matrimony.chats') ? 'active' : '' }}"><i class="fas fa-comments"></i> Chats</a></div>
                </div>
            </div>

            <div class="nav-item {{ auth()->user()->canAccessAdminModule('casts') ? '' : 'd-none' }}">
                <a href="{{ route('admin.casts.index') }}" class="nav-link {{ request()->routeIs('admin.casts.*') ? 'active' : '' }}">
                    <i class="fas fa-sitemap"></i>
                    Manage Casts
                </a>
            </div>

            <div class="nav-item {{ auth()->user()->canAccessAdminModule('blogs') ? '' : 'd-none' }}">
                <a class="nav-link d-flex justify-content-between align-items-center {{ request()->routeIs('admin.blogs.*') || request()->routeIs('admin.blog-categories.*') ? 'active' : '' }}"
                   data-bs-toggle="collapse" href="#blogsMenu" role="button" aria-expanded="{{ request()->routeIs('admin.blogs.*') || request()->routeIs('admin.blog-categories.*') ? 'true' : 'false' }}" aria-controls="blogsMenu">
                    <span><i class="fas fa-newspaper"></i> Manage Blogs</span>
                    <i class="fas fa-chevron-down"></i>
                </a>

                <div class="collapse {{ request()->routeIs('admin.blogs.*') || request()->routeIs('admin.blog-categories.*') ? 'show' : '' }}" id="blogsMenu">
                    <div class="nav-item {{ auth()->user()->hasAdminPermission('blogs.list') ? '' : 'd-none' }}" style="margin-left: .6rem;">
                        <a href="{{ route('admin.blogs.index') }}" class="nav-link {{ request()->routeIs('admin.blogs.index') || request()->routeIs('admin.blogs.create') || request()->routeIs('admin.blogs.edit') ? 'active' : '' }}">
                            <i class="fas fa-file-alt"></i>
                            Blogs
                        </a>
                    </div>

                    <div class="nav-item {{ auth()->user()->hasAdminPermission('blogs.categories.list') ? '' : 'd-none' }}" style="margin-left: .6rem;">
                        <a href="{{ route('admin.blog-categories.index') }}" class="nav-link {{ request()->routeIs('admin.blog-categories.*') ? 'active' : '' }}">
                            <i class="fas fa-tags"></i>
                            Category
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="nav-item {{ auth()->user()->canAccessAdminModule('education') ? '' : 'd-none' }}">
                <a href="{{ route('admin.educations.index') }}" class="nav-link {{ request()->routeIs('admin.educations.*') ? 'active' : '' }}">
                    <i class="fas fa-graduation-cap"></i>
                    Manage Education
                </a>
            </div>
            
            <div class="nav-item {{ auth()->user()->canAccessAdminModule('payments') ? '' : 'd-none' }}">
                <a class="nav-link d-flex align-items-center {{ request()->routeIs('admin.payments.*') ? 'active' : '' }}" data-bs-toggle="collapse" href="#paymentsMenu" aria-expanded="{{ request()->routeIs('admin.payments.*') ? 'true' : 'false' }}">
                    <i class="fas fa-credit-card"></i><span>Payments</span><i class="fas fa-chevron-down dropdown-chevron"></i>
                </a>
                <div class="collapse {{ request()->routeIs('admin.payments.*') ? 'show' : '' }}" id="paymentsMenu">
                    <div class="nav-item {{ auth()->user()->hasAdminPermission('payments.list') ? '' : 'd-none' }}" style="margin-left:.6rem"><a href="{{ route('admin.payments.index') }}" class="nav-link"><i class="fas fa-receipt"></i> Transactions</a></div>
                    <div class="nav-item {{ auth()->user()->hasAdminPermission('payments.analytics') ? '' : 'd-none' }}" style="margin-left:.6rem"><a href="{{ route('admin.payments.analytics') }}" class="nav-link"><i class="fas fa-chart-pie"></i> Analytics</a></div>
                </div>
            </div>
            
            <div class="nav-item {{ auth()->user()->canAccessAdminModule('reports') ? '' : 'd-none' }}">
                <a href="{{ route('admin.reports') }}" class="nav-link {{ request()->routeIs('admin.reports') ? 'active' : '' }}">
                    <i class="fas fa-file-pdf"></i>
                    Reports
                </a>
            </div>
            
            <div class="nav-item {{ auth()->user()->canAccessAdminModule('settings') ? '' : 'd-none' }}">
                <a class="nav-link d-flex justify-content-between align-items-center {{ request()->routeIs('admin.settings*') || request()->routeIs('admin.support-numbers.*') || request()->routeIs('admin.notifications.*') || request()->routeIs('admin.app-versions.*', 'admin.videos.*') ? 'active' : '' }}" data-bs-toggle="collapse" href="#settingsMenu" aria-expanded="{{ request()->routeIs('admin.settings*') || request()->routeIs('admin.support-numbers.*') || request()->routeIs('admin.notifications.*') || request()->routeIs('admin.app-versions.*', 'admin.videos.*') ? 'true' : 'false' }}">
                    <span><i class="fas fa-cog"></i> Settings</span><i class="fas fa-chevron-down"></i>
                </a>
                <div class="collapse {{ request()->routeIs('admin.settings*') || request()->routeIs('admin.support-numbers.*') || request()->routeIs('admin.notifications.*') || request()->routeIs('admin.app-versions.*', 'admin.videos.*') ? 'show' : '' }}" id="settingsMenu">
                    <div class="nav-item {{ auth()->user()->hasAdminPermission('settings.general.view') ? '' : 'd-none' }}" style="margin-left:.6rem"><a href="{{ route('admin.settings') }}" class="nav-link {{ request()->routeIs('admin.settings*') ? 'active' : '' }}"><i class="fas fa-sliders"></i> Other Settings</a></div>
                    <div class="nav-item {{ auth()->user()->hasAdminPermission('settings.support.view') ? '' : 'd-none' }}" style="margin-left:.6rem"><a href="{{ route('admin.support-numbers.index') }}" class="nav-link {{ request()->routeIs('admin.support-numbers.*') ? 'active' : '' }}"><i class="fas fa-headset"></i> Support Number</a></div>
                    <div class="nav-item {{ auth()->user()->hasAdminPermission('settings.notifications.list') ? '' : 'd-none' }}" style="margin-left:.6rem"><a href="{{ route('admin.notifications.index') }}" class="nav-link {{ request()->routeIs('admin.notifications.*') && !request()->routeIs('admin.notifications.logs.*') ? 'active' : '' }}"><i class="fas fa-bell"></i> Push Notifications</a></div>
                    <div class="nav-item {{ auth()->user()->hasAdminPermission('settings.notifications.list') ? '' : 'd-none' }}" style="margin-left:1.2rem"><a href="{{ route('admin.notifications.logs.index') }}" class="nav-link {{ request()->routeIs('admin.notifications.logs.*') ? 'active' : '' }}"><i class="fas fa-list-check"></i> Notification Logs</a></div>
                    @if(auth()->user()->hasAdminPermission('settings.videos.view'))
                        <div class="nav-item ms-2"><a href="{{ route('admin.videos.index') }}" class="nav-link {{ request()->routeIs('admin.videos.*') ? 'active' : '' }}"><i class="fas fa-circle-play"></i> Videos</a></div>
                    @endif
                    <div class="nav-item {{ auth()->user()->hasAdminPermission('settings.app_version.view') ? '' : 'd-none' }}" style="margin-left:.6rem"><a href="{{ route('admin.app-versions.index') }}" class="nav-link {{ request()->routeIs('admin.app-versions.*') ? 'active' : '' }}"><i class="fas fa-mobile-screen-button"></i> App Version</a></div>
                </div>
            </div>
        </nav>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Header -->
        <header class="top-header">
            <div class="d-flex align-items-center">
                <button class="btn btn-link d-md-none" id="sidebarToggle">
                    <i class="fas fa-bars"></i>
                </button>
                <h4 class="mb-0 ms-3">@yield('page-title', 'Dashboard')</h4>
            </div>
            
            <div class="dropdown">
                <button class="btn btn-light dropdown-toggle d-flex align-items-center px-3 py-2 border rounded-pill shadow-sm" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="text-decoration: none; color: #374151; font-weight: 500; transition: all 0.2s;">
                    @if(auth()->user()->photo)
                        <img src="{{ asset('storage/' . auth()->user()->photo) }}" alt="Avatar" class="rounded-circle me-2" style="width: 32px; height: 32px; object-fit: cover;">
                    @else
                        <div class="avatar-circle d-flex align-items-center justify-content-center bg-danger text-white rounded-circle me-2" style="width: 32px; height: 32px; font-weight: 600; font-size: 0.875rem;">
                            {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                        </div>
                    @endif
                    <span class="me-1">{{ auth()->user()->name }}</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end p-2 border-0 shadow-lg" style="border-radius: 12px; min-width: 200px;">
                    <li class="px-3 py-2 border-bottom mb-2">
                        <div class="fw-bold text-dark">{{ auth()->user()->name }}</div>
                        <div class="text-muted small" style="font-size: 0.75rem;">{{ auth()->user()->email }}</div>
                    </li>
                    <li><a class="dropdown-item rounded-2 py-2 px-3 d-flex align-items-center" href="{{ route('admin.profile') }}"><i class="fas fa-user text-muted me-2" style="width: 20px;"></i>Profile</a></li>
                    <li><hr class="dropdown-divider my-2"></li>
                    <li>
                        <form action="{{ route('admin.logout') }}" method="POST" class="d-inline">
                            @csrf
                            <button type="submit" class="dropdown-item rounded-2 py-2 px-3 d-flex align-items-center text-danger">
                                <i class="fas fa-sign-out-alt me-2" style="width: 20px;"></i>Logout
                            </button>
                        </form>
                    </li>
                </ul>
            </div>
        </header>
        
        <!-- Content Area -->
        <div class="content-area">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i>
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            
            @if(session('warning'))
                <div class="alert alert-warning alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    {{ session('warning') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            
            @yield('content')
        </div>
    </div>

    <div id="locationSyncLoader" class="location-sync-loader" role="status" aria-live="polite" aria-hidden="true">
        <div class="location-sync-loader-card">
            <div class="location-sync-spinner" aria-hidden="true"></div>
            <div class="fw-bold fs-5">Synchronizing locations</div>
            <div class="small text-muted mt-2">Please keep this page open. This may take a few minutes.</div>
        </div>
    </div>
    
    <!-- jQuery (required for legacy code) -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Sidebar toggle for mobile
        document.getElementById('sidebarToggle')?.addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('show');
        });

        const locationSyncLoader = document.getElementById('locationSyncLoader');
        document.querySelectorAll('form[action*="/admin/locations/sync"]').forEach(form => {
            form.addEventListener('submit', () => {
                locationSyncLoader?.classList.add('is-visible');
                locationSyncLoader?.setAttribute('aria-hidden', 'false');
                form.querySelectorAll('button[type="submit"], button:not([type])').forEach(button => button.disabled = true);
            });
        });
        window.addEventListener('pageshow', () => {
            locationSyncLoader?.classList.remove('is-visible');
            locationSyncLoader?.setAttribute('aria-hidden', 'true');
        });
        
        // Auto-hide alerts
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);

        $(document).ready(function() {
            // Character & input length constraints
            $(document).on('input', 'input[name="first_name"], input[name="middle_name"], input[name="last_name"], input[name="name"]', function() {
                let id = $(this).attr('id') || '';
                let placeholder = $(this).attr('placeholder') || '';
                if (id.includes('product') || id.includes('service') || id.includes('category') || id.includes('cast') || id.includes('blog') || id.includes('cause') || id.includes('plan')) {
                    return;
                }
                if (placeholder.toLowerCase().includes('product') || placeholder.toLowerCase().includes('service') || placeholder.toLowerCase().includes('category') || placeholder.toLowerCase().includes('cast') || placeholder.toLowerCase().includes('blog') || placeholder.toLowerCase().includes('cause') || placeholder.toLowerCase().includes('plan')) {
                    return;
                }
                let form = $(this).closest('form');
                if (form.length) {
                    let action = form.attr('action') || '';
                    if (action.includes('product') || action.includes('service') || action.includes('category') || action.includes('blog') || action.includes('cause') || action.includes('plan')) {
                        return;
                    }
                }
                this.value = this.value.replace(/[0-9]/g, '');
            });

            $(document).on('input', 'input[name="phone"], input[name="mobile"], input[name="contact_phone"], input[type="tel"]', function() {
                this.value = this.value.replace(/[^0-9]/g, '');
                if (this.value.length > 10) {
                    this.value = this.value.slice(0, 10);
                }
            });

            $(document).on('input', 'input[name="country"], input[name="state"], input[name="city"], input[name="taluka"], input[name="village"]', function() {
                this.value = this.value.replace(/[0-9]/g, '');
            });
        });
    </script>
    
    <!-- Shared matrimony photo preview -->
    <div class="modal fade" id="matrimonyPhotoPreviewModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl">
            <div class="modal-content bg-transparent border-0 shadow-none">
                <div class="modal-body p-2 text-center">
                    <div class="position-relative d-inline-block">
                        <img id="matrimonyPhotoPreviewImage" src="" alt="Matrimony profile photo" class="img-fluid rounded-4 shadow-lg" style="max-height:88vh; object-fit:contain; background:#fff;">
                        <button type="button" class="position-absolute d-flex align-items-center justify-content-center border-0 rounded-circle bg-dark text-white shadow" data-bs-dismiss="modal" aria-label="Close image preview" title="Close" style="top:12px; right:12px; width:42px; height:42px; z-index:3; font-size:1.25rem;">
                            <i class="fas fa-times" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.addEventListener('click', function (event) {
                const photo = event.target.closest('img');
                if (!photo || !photo.src.includes('/storage/matrimony/photos/')) return;

                event.preventDefault();
                document.getElementById('matrimonyPhotoPreviewImage').src = photo.src;
                bootstrap.Modal.getOrCreateInstance(document.getElementById('matrimonyPhotoPreviewModal')).show();
            });

            document.querySelectorAll('img[src*="/storage/matrimony/photos/"]').forEach(function (photo) {
                photo.style.cursor = 'zoom-in';
                photo.title = photo.title || 'Click to enlarge';
            });
        });
    </script>
    @unless(auth()->user()->isSuperAdmin())
    <script>
        // Remove links and forms for actions the current team member cannot use.
        // The middleware still enforces the same rules for direct URL requests.
        document.addEventListener('DOMContentLoaded', function () {
            const deniedRoutes = @json(\App\Support\AdminPermissionRegistry::deniedRouteRules(auth()->user()));
            const escapeRegex = value => value.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
            const matches = (path, method) => deniedRoutes.some(rule => {
                const pattern = '^' + rule.uri.split('/').map(part => part.startsWith('{') ? '[^/]+' : escapeRegex(part)).join('/') + '/?$';
                return rule.methods.includes(method.toUpperCase()) && new RegExp(pattern).test(path);
            });
            document.querySelectorAll('a[href]').forEach(link => {
                if (link.classList.contains('sidebar-brand')) return;
                if (!link.href || link.getAttribute('href').startsWith('#')) return;
                const url = new URL(link.href, window.location.origin);
                if (url.origin === window.location.origin && matches(url.pathname, 'GET')) link.classList.add('d-none');
            });
            document.querySelectorAll('form[action]').forEach(form => {
                const action = form.getAttribute('action');
                if (!action) return;
                const methodOverride = form.querySelector('input[name="_method"]')?.value;
                const method = methodOverride || form.getAttribute('method') || 'GET';
                const url = new URL(action, window.location.origin);
                if (url.origin === window.location.origin && matches(url.pathname, method)) form.classList.add('d-none');
            });
        });
    </script>
    @endunless
    <script>
        // Add consistent Excel/PDF exports to every admin data listing.
        document.addEventListener('DOMContentLoaded', function () {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
            const cleanText = value => (value || '').replace(/\s+/g, ' ').trim();
            const cellText = cell => {
                const copy = cell.cloneNode(true);
                copy.querySelectorAll('input, select, textarea').forEach(control => {
                    if (control.type === 'hidden') {
                        control.remove();
                        return;
                    }
                    let value = control.tagName === 'SELECT'
                        ? control.options[control.selectedIndex]?.text
                        : control.value;
                    control.replaceWith(document.createTextNode(value || ''));
                });
                copy.querySelectorAll('button, .btn, script, style').forEach(element => element.remove());
                copy.querySelectorAll('form').forEach(form => form.replaceWith(...form.childNodes));
                return cleanText(copy.innerText || copy.textContent);
            };
            const download = async (button, url, payloadFactory, extension) => {
                const original = button.innerHTML;
                button.disabled = true;
                button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Exporting';
                try {
                    const payload = await payloadFactory();
                    const response = await fetch(url, {
                        method: 'POST',
                        headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/octet-stream'},
                        body: JSON.stringify(payload),
                    });
                    if (!response.ok) throw new Error('Export failed with status ' + response.status);
                    const blob = await response.blob();
                    const disposition = response.headers.get('Content-Disposition') || '';
                    const match = disposition.match(/filename\*?=(?:UTF-8''|\")?([^\";]+)/i);
                    const filename = match ? decodeURIComponent(match[1].replace(/\"/g, '')) : `admin-export.${extension}`;
                    const link = document.createElement('a');
                    link.href = URL.createObjectURL(blob);
                    link.download = filename;
                    document.body.appendChild(link);
                    link.click();
                    link.remove();
                    URL.revokeObjectURL(link.href);
                } catch (error) {
                    window.alert('Unable to export this listing. ' + error.message);
                } finally {
                    button.disabled = false;
                    button.innerHTML = original;
                }
            };

            document.querySelectorAll('.content-area table:not([data-no-export])').forEach((table, index) => {
                const headerCells = [...table.querySelectorAll('thead tr:last-child th')];
                const bodyRows = [...table.querySelectorAll('tbody tr')];
                if (headerCells.length < 2 || !bodyRows.length) return;
                if (!bodyRows.some(row => row.cells.length >= headerCells.length)) return;
                const included = headerCells.map((cell, column) => ({cell, column}))
                    .filter(({cell}) => !/^(action|actions)$/i.test(cleanText(cell.innerText || cell.textContent)));
                if (!included.length) return;

                const rowsFrom = sourceTable => [...sourceTable.querySelectorAll('tbody tr')]
                    .filter(row => row.cells.length >= headerCells.length)
                    .map(row => included.map(({column}) => cellText(row.cells[column])));
                const payload = async () => {
                    let rows = rowsFrom(table);
                    const tableSection = table.closest('section, .card-body, .card') || table.parentElement;
                    const paginationEl = tableSection?.querySelector('.pagination')
                        || table.closest('.card')?.nextElementSibling?.querySelector('.pagination');
                    const hasPagination = Boolean(paginationEl) && !table.hasAttribute('data-export-current-only');
                    if (hasPagination) {
                        rows = [];
                        const firstPage = new URL(window.location.href);
                        const pageLink = paginationEl.querySelector('a[href]');
                        let pageParam = 'page';
                        if (pageLink) {
                            const linkParams = [...new URL(pageLink.href, window.location.href).searchParams.keys()];
                            pageParam = linkParams.find(key => key === 'page' || key.endsWith('_page')) || 'page';
                        }
                        firstPage.searchParams.set(pageParam, '1');
                        let nextUrl = firstPage.href;
                        const visited = new Set();
                        while (nextUrl && !visited.has(nextUrl) && rows.length < 10000) {
                            visited.add(nextUrl);
                            const response = await fetch(nextUrl, {headers: {'Accept': 'text/html'}});
                            if (!response.ok) throw new Error('Unable to read all listing pages');
                            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
                            const pageTable = page.querySelectorAll('.content-area table:not([data-no-export])')[index];
                            if (!pageTable) break;
                            rows.push(...rowsFrom(pageTable));
                            const pageTableSection = pageTable.closest('section, .card-body, .card') || pageTable.parentElement;
                            const pagePagination = pageTableSection?.querySelector('.pagination')
                                || pageTable.closest('.card')?.nextElementSibling?.querySelector('.pagination');
                            const next = pagePagination?.querySelector('a[rel="next"]');
                            const nextHref = next?.getAttribute('href');
                            nextUrl = nextHref ? new URL(nextHref, nextUrl).href : null;
                        }
                        rows = rows.slice(0, 10000);
                    }
                    const tableContainer = table.closest('section, .card');
                    const localHeading = tableContainer?.querySelector('.card-header h1, .card-header h2, .card-header h3, .card-header h4, .card-header h5, .card-header h6, h3, h4, h5, h6');
                    return {
                        title: cleanText(
                            table.getAttribute('data-export-title')
                            || localHeading?.innerText
                            || document.querySelector('.content-area h3')?.innerText
                            || document.querySelector('h4')?.innerText
                            || document.title
                        ),
                        headings: included.map(({cell}) => cleanText(cell.innerText || cell.textContent) || 'Column'),
                        rows,
                    };
                };
                const toolbar = document.createElement('div');
                toolbar.className = 'd-flex justify-content-end gap-2 mb-2 admin-table-export';
                toolbar.innerHTML = '<button type="button" class="btn btn-sm btn-outline-success"><i class="fas fa-file-excel me-1"></i>Export Excel</button><button type="button" class="btn btn-sm btn-outline-danger"><i class="fas fa-file-pdf me-1"></i>Export PDF</button>';
                const anchor = table.closest('.table-responsive') || table;
                anchor.parentNode.insertBefore(toolbar, anchor);
                const [excelButton, pdfButton] = toolbar.querySelectorAll('button');
                excelButton.addEventListener('click', () => download(excelButton, @json(route('admin.table-export.excel')), payload, 'xlsx'));
                pdfButton.addEventListener('click', () => download(pdfButton, @json(route('admin.table-export.pdf')), payload, 'pdf'));
            });
        });
    </script>
    @stack('scripts')
</body>
</html>
