<!doctype html>
<html lang="ar" dir="rtl" data-layout="vertical" data-topbar="light" data-sidebar="dark" data-sidebar-size="lg" data-sidebar-image="none" data-preloader="disable" data-layout-mode="light" data-layout-width="fluid" data-layout-position="fixed" data-layout-style="default" data-sidebar-visibility="show">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'حجوزات العيادات')</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <script src="{{ asset('backendtheme/assets/js/layout.js') }}"></script>
    <link href="{{ asset('backendtheme/assets/css/bootstrap-rtl.min.css') }}" rel="stylesheet" type="text/css">
    <link href="{{ asset('backendtheme/assets/css/icons.min.css') }}" rel="stylesheet" type="text/css">
    <link href="{{ asset('backendtheme/assets/css/app-rtl.min.css') }}" rel="stylesheet" type="text/css">
    <link href="{{ asset('backendtheme/assets/css/custom-rtl.min.css') }}" rel="stylesheet" type="text/css">
    <link rel="stylesheet" href="{{ asset('css/desk.css') }}">
    @livewireStyles
</head>
<body>
    @php($deskHome = auth()->check() ? route(\App\Enums\DeskLanding::for(auth()->user())->routeName()) : route('desk.login'))
    <div id="layout-wrapper">
        <header id="page-topbar">
            <div class="layout-width">
                <div class="navbar-header">
                    <div class="d-flex">
                        <div class="navbar-brand-box horizontal-logo">
                            <a href="{{ $deskHome }}" class="logo logo-dark">
                                <span class="logo-sm"><img src="{{ asset('backendtheme/assets/images/logo-sm.png') }}" alt="" height="22"></span>
                                <span class="logo-lg"><img src="{{ asset('backendtheme/assets/images/logo-dark.png') }}" alt="" height="17"></span>
                            </a>
                            <a href="{{ $deskHome }}" class="logo logo-light">
                                <span class="logo-sm"><img src="{{ asset('backendtheme/assets/images/logo-sm.png') }}" alt="" height="22"></span>
                                <span class="logo-lg"><img src="{{ asset('backendtheme/assets/images/logo-light.png') }}" alt="" height="17"></span>
                            </a>
                        </div>
                        <button type="button" class="btn btn-sm px-3 fs-16 header-item vertical-menu-btn topnav-hamburger" id="topnav-hamburger-icon">
                            <span class="hamburger-icon"><span></span><span></span><span></span></span>
                        </button>
                    </div>
                    @auth
                        <div class="d-flex align-items-center">
                            <span class="text-muted d-none d-md-inline">{{ auth()->user()->name }}</span>
                            <form method="POST" action="{{ route('desk.logout') }}" class="ms-2">
                                @csrf
                                <button class="btn btn-sm btn-soft-danger" type="submit">خروج</button>
                            </form>
                        </div>
                    @endauth
                </div>
            </div>
        </header>

        <div class="app-menu navbar-menu">
            <div class="navbar-brand-box">
                <a href="{{ $deskHome }}" class="logo logo-dark">
                    <span class="logo-sm"><img src="{{ asset('backendtheme/assets/images/logo-sm.png') }}" alt="" height="22"></span>
                    <span class="logo-lg"><img src="{{ asset('backendtheme/assets/images/logo-dark.png') }}" alt="" height="17"></span>
                </a>
                <a href="{{ $deskHome }}" class="logo logo-light">
                    <span class="logo-sm"><img src="{{ asset('backendtheme/assets/images/logo-sm.png') }}" alt="" height="22"></span>
                    <span class="logo-lg"><img src="{{ asset('backendtheme/assets/images/logo-light.png') }}" alt="" height="17"></span>
                </a>
                <button type="button" class="btn btn-sm p-0 fs-20 header-item float-end btn-vertical-sm-hover" id="vertical-hover">
                    <i class="ri-record-circle-line"></i>
                </button>
            </div>
            <div id="scrollbar">
                <div class="container-fluid">
                    <div id="two-column-menu"></div>
                    <ul class="navbar-nav" id="navbar-nav">
                        <li class="menu-title"><span>حجوزات العيادات</span></li>
                        @auth
                            @if (\App\Enums\DeskLanding::for(auth()->user()) === \App\Enums\DeskLanding::Dashboard)
                                <li class="nav-item">
                                    <a class="nav-link menu-link {{ request()->routeIs('desk.home') ? 'active' : '' }}" href="{{ route('desk.home') }}">
                                        <i class="ri-dashboard-2-line"></i> <span>اليوم</span>
                                    </a>
                                </li>
                            @endif
                            @can('bookings.view')
                                <li class="nav-item">
                                    <a class="nav-link menu-link {{ request()->routeIs('desk.bookings') ? 'active' : '' }}" href="{{ route('desk.bookings') }}">
                                        <i class="ri-calendar-check-line"></i> <span>الحجوزات</span>
                                    </a>
                                </li>
                            @endcan
                            @can('patients.view')
                                <li class="nav-item">
                                    <a class="nav-link menu-link {{ request()->routeIs('desk.patients') ? 'active' : '' }}" href="{{ route('desk.patients') }}">
                                        <i class="ri-user-heart-line"></i> <span>المرضى</span>
                                    </a>
                                </li>
                            @endcan
                            @can('queue.view')
                                <li class="nav-item">
                                    <a class="nav-link menu-link {{ request()->routeIs('desk.queue') ? 'active' : '' }}" href="{{ route('desk.queue') }}">
                                        <i class="ri-list-ordered"></i> <span>الانتظار</span>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link menu-link {{ request()->routeIs('desk.doctor') ? 'active' : '' }}" href="{{ route('desk.doctor') }}">
                                        <i class="ri-stethoscope-line"></i> <span>شاشة الدكتور</span>
                                    </a>
                                </li>
                            @endcan
                            @can('reports.view')
                                <li class="nav-item">
                                    <a class="nav-link menu-link {{ request()->routeIs('desk.reports') ? 'active' : '' }}" href="{{ route('desk.reports') }}">
                                        <i class="ri-file-chart-line"></i> <span>التقارير</span>
                                    </a>
                                </li>
                            @endcan
                            <li class="nav-item">
                                <a class="nav-link menu-link {{ request()->routeIs('desk.profile') ? 'active' : '' }}" href="{{ route('desk.profile') }}">
                                    <i class="ri-user-settings-line"></i> <span>حسابي</span>
                                </a>
                            </li>
                        @endauth
                    </ul>
                </div>
            </div>
        </div>
        <div class="vertical-overlay"></div>

        <div class="main-content">
            <div class="page-content">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-12">
                            <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                                <h4 class="mb-sm-0">@yield('title', 'حجوزات العيادات')</h4>
                            </div>
                        </div>
                    </div>
                    @yield('content')
                </div>
            </div>
            <footer class="footer">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-12">
                            <div class="text-sm-end d-none d-sm-block">حجوزات العيادات</div>
                        </div>
                    </div>
                </div>
            </footer>
        </div>
    </div>

    <script src="{{ asset('backendtheme/assets/libs/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('backendtheme/assets/libs/simplebar/simplebar.min.js') }}"></script>
    <script src="{{ asset('backendtheme/assets/libs/node-waves/waves.min.js') }}"></script>
    <script src="{{ asset('backendtheme/assets/libs/feather-icons/feather.min.js') }}"></script>
    <script src="{{ asset('backendtheme/assets/js/plugins.js') }}"></script>
    <script src="{{ asset('backendtheme/assets/js/app.js') }}"></script>
    @livewireScripts
</body>
</html>
