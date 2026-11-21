<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Admin | Misamis Oriental Provincial Library</title>

    <script src="https://cdn.tailwindcss.com/3.4.1"></script>
    <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .swal2-popup { font-family: 'DM Sans', sans-serif !important; border-radius: 16px !important; }
    </style>
    <script>
        window.oldAlert = window.alert;
        window.alert = function(message) {
            Swal.fire({
                title: 'Notice',
                text: message,
                icon: 'info',
                confirmButtonColor: '#1a7a42',
                confirmButtonText: 'OK'
            });
        };
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        *, *::before, *::after { box-sizing: border-box; }

        :root {
            --green-deep:   #0f4c2a;
            --green-mid:    #1a7a42;
            --green-bright: #22c55e;
            --green-light:  #dcfce7;
            --green-pale:   #f0fdf4;
            --cream:        #fffdf7;
            --charcoal:     #1c2b22;
            --muted:        #5a7265;
            --border:       #c6e8d4;
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: #f4fbf6;
            color: var(--charcoal);
        }

        /* ── SIDEBAR ── */
        aside {
            background: var(--green-deep);
            transition: width .3s ease;
            overflow: hidden;
            flex-shrink: 0;
        }

        .sidebar-item {
            transition: background .15s, color .15s;
        }
        .sidebar-item:hover {
            background: rgba(255,255,255,.07) !important;
            color: #fff !important;
        }

        /* section labels */
        .sb-section {
            font-size: 0.62rem;
            font-weight: 700;
            letter-spacing: 0.09em;
            text-transform: uppercase;
            color: rgba(255,255,255,.3);
            padding: 12px 16px 4px;
            white-space: nowrap;
        }

        /* active nav item */
        .nav-active {
            background: rgba(255,255,255,.13) !important;
            color: #fff !important;
            position: relative;
        }
        .nav-active::before {
            content: '';
            position: absolute;
            left: 0; top: 20%; height: 60%;
            width: 3px;
            background: var(--green-bright);
            border-radius: 0 3px 3px 0;
        }

        /* sub-nav links */
        .sub-link {
            display: block;
            padding: 7px 16px;
            border-radius: 8px;
            font-size: 0.8rem;
            color: rgba(255,255,255,.5);
            text-decoration: none;
            transition: background .15s, color .15s;
            white-space: nowrap;
        }
        .sub-link:hover {
            background: rgba(255,255,255,.07);
            color: rgba(255,255,255,.9);
        }

        /* sidebar top border */
        .sb-top {
            border-bottom: 1px solid rgba(255,255,255,.08);
        }

        /* scrollbar */
        nav::-webkit-scrollbar { width: 3px; }
        nav::-webkit-scrollbar-track { background: transparent; }
        nav::-webkit-scrollbar-thumb { background: rgba(255,255,255,.1); border-radius: 4px; }

        /* ── TOPBAR ── */
        #topbar {
            background: #fff;
            border-bottom: 1px solid var(--border);
            position: sticky;
            top: 0;
            z-index: 20;
        }

        /* user dropdown */
        .user-pill {
            display: flex; align-items: center; gap: 10px;
            padding: 5px 12px 5px 5px;
            border-radius: 99px;
            border: 1px solid var(--border);
            background: var(--green-pale);
            cursor: pointer;
            transition: background .15s;
        }
        .user-pill:hover { background: var(--green-light); }

        .dropdown-menu a:hover { background: var(--green-pale); color: var(--green-deep); }
        .dropdown-menu button:hover { background: #fff5f5; color: #dc2626; }

        [x-cloak] { display: none !important; }

        /* ── PRINT STYLES ── */
        @media print {
            /* 1. Hide sidebar, topbar, and other UI chrome */
            aside,
            #topbar,
            .user-pill,
            .dropdown-menu,
            nav {
                display: none !important;
            }

            /* 2. Reset flex layout */
            .flex.h-screen,
            .h-screen,
            .overflow-hidden {
                display: block !important;
                height: auto !important;
                overflow: visible !important;
            }

            /* 3. Main content — full width */
            main {
                width: 100% !important;
                max-width: 100% !important;
                overflow: visible !important;
                padding: 0 !important;
                margin: 0 !important;
                background: #fff !important;
            }

            /* 4. Remove topbar container spacing */
            main > .px-6.pt-6 {
                display: none !important;
            }

            /* 5. Page content padding reset */
            main > .px-6.py-6 {
                padding: 0 !important;
                margin: 0 !important;
            }

            /* 6. Body reset */
            body {
                background: #fff !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            /* 7. Force color printing */
            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            /* 8. Page setup */
            @page {
                margin: 12mm;
                size: A4 portrait;
            }
        }
    </style>
</head>

<body x-data="{ sidebarOpen: true }">
<div class="flex h-screen overflow-hidden">

    <!-- ── SIDEBAR ── -->
    <aside class="text-white flex flex-col shadow-xl"
           :class="sidebarOpen ? 'w-64' : 'w-20'">

        <!-- Top -->
        <div class="sb-top px-5 py-4 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 overflow-hidden" :class="sidebarOpen ? '' : 'hidden'">
                <div class="overflow-hidden">
                    <div style="font-family:'DM Serif Display',serif;font-size:0.85rem;color:#fff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">Admin Panel</div>
                </div>
            </div>
            <button @click="sidebarOpen = !sidebarOpen"
                    class="flex-shrink-0 flex items-center justify-center w-8 h-8 rounded-lg"
                    style="background:rgba(255,255,255,.08);border:none;cursor:pointer;color:rgba(255,255,255,.7);"
                    onmouseover="this.style.background='rgba(255,255,255,.15)'"
                    onmouseout="this.style.background='rgba(255,255,255,.08)'">
                <i class="fas fa-bars" style="font-size:0.78rem;"></i>
            </button>
        </div>

        <!-- Nav -->
        <nav class="flex-1 py-3 overflow-y-auto overflow-x-hidden">

            <div class="sb-section" x-show="sidebarOpen">Main</div>

            <!-- Dashboard -->
            <a href="{{ route('admin.dashboard') }}"
               class="sidebar-item flex items-center gap-3 mx-2 px-3 py-2.5 rounded-lg {{ request()->routeIs('admin.dashboard') ? 'nav-active' : 'text-gray-300' }}"
               :class="sidebarOpen ? 'justify-start' : 'justify-center'">
                <i class="fas fa-home w-4 text-center flex-shrink-0"></i>
                <span x-show="sidebarOpen" style="font-size:0.86rem;">Dashboard</span>
            </a>

            <div class="sb-section" x-show="sidebarOpen">People</div>

            <!-- Staff -->
            <a href="{{ route('admin.staff.index') }}"
               class="sidebar-item flex items-center gap-3 mx-2 px-3 py-2.5 rounded-lg {{ request()->routeIs('admin.staff.*') ? 'nav-active' : 'text-gray-300' }}"
               :class="sidebarOpen ? 'justify-start' : 'justify-center'">
                <i class="fas fa-user-tie w-4 text-center flex-shrink-0"></i>
                <span x-show="sidebarOpen" style="font-size:0.86rem;">Staff</span>
            </a>

                        <!-- Borrowers Dropdown -->
            <div x-data="{ openBorrowers: false }" class="relative mx-2">
                <div class="flex items-center gap-1">
                    <a href="{{ route('admin.borrowers.index') }}"
                    class="sidebar-item flex items-center gap-3 px-3 py-2.5 rounded-lg flex-1 {{ request()->routeIs('admin.borrowers.*') && !request()->has('type') ? 'nav-active' : 'text-gray-300' }}"
                    :class="sidebarOpen ? 'justify-start' : 'justify-center'">
                        <i class="fas fa-users w-4 text-center flex-shrink-0"></i>
                        <span x-show="sidebarOpen" style="font-size:0.86rem;">Borrowers</span>
                    </a>
                    <button @click="openBorrowers = !openBorrowers"
                            x-show="sidebarOpen"
                            class="flex items-center justify-center w-7 h-7 rounded-lg flex-shrink-0"
                            style="background:none;border:none;cursor:pointer;color:rgba(255,255,255,.4);"
                            onmouseover="this.style.background='rgba(255,255,255,.07)';this.style.color='#fff'"
                            onmouseout="this.style.background='none';this.style.color='rgba(255,255,255,.4)'">
                        <i class="fas fa-chevron-down text-xs transition-transform" :class="openBorrowers ? 'rotate-180' : ''"></i>
                    </button>
                </div>
                <div x-show="openBorrowers" x-cloak class="mt-1 space-y-0.5" style="padding-left:28px;">
                    <a href="{{ route('admin.borrowers.index', ['type' => 'verified']) }}" class="sub-link">Verified Borrowers</a>
                    <a href="{{ route('admin.borrowers.index', ['type' => 'pending']) }}" class="sub-link">Pending Accounts</a>
                    <a href="{{ route('admin.borrowers.index', ['type' => 'rejected']) }}" class="sub-link">Rejected Accounts</a>
                    <!-- 👇 NEW: Manual Borrowing -->
                    <a href="{{ route('admin.manual-borrowings.index') }}" class="sub-link">Manual Borrowing</a>
                </div>
            </div>

            <div class="sb-section" x-show="sidebarOpen">Catalog</div>

            <!-- Books -->
            <a href="{{ route('admin.books.index') }}"
               class="sidebar-item flex items-center gap-3 mx-2 px-3 py-2.5 rounded-lg {{ request()->routeIs('admin.books.*') ? 'nav-active' : 'text-gray-300' }}"
               :class="sidebarOpen ? 'justify-start' : 'justify-center'">
                <i class="fas fa-book w-4 text-center flex-shrink-0"></i>
                <span x-show="sidebarOpen" style="font-size:0.86rem;">Collections</span>
            </a>

            <!-- Categories -->
            <a href="{{ route('admin.categories.index') }}"
               class="sidebar-item flex items-center gap-3 mx-2 px-3 py-2.5 rounded-lg {{ request()->routeIs('admin.categories.*') ? 'nav-active' : 'text-gray-300' }}"
               :class="sidebarOpen ? 'justify-start' : 'justify-center'">
                <i class="fas fa-tags w-4 text-center flex-shrink-0"></i>
                <span x-show="sidebarOpen" style="font-size:0.86rem;">Categories</span>
            </a>

            <!-- Floor Layouts -->
            <a href="{{ route('admin.floors.index') }}"
               class="sidebar-item flex items-center gap-3 mx-2 px-3 py-2.5 rounded-lg {{ request()->routeIs('admin.floors.*') ? 'nav-active' : 'text-gray-300' }}"
               :class="sidebarOpen ? 'justify-start' : 'justify-center'">
                <i class="fas fa-map w-4 text-center flex-shrink-0"></i>
                <span x-show="sidebarOpen" style="font-size:0.86rem;">Floor Layouts</span>
            </a>

            <!-- Circulation (Transactions) -->
            <a href="{{ route('admin.loans.index') }}"
               class="sidebar-item flex items-center gap-3 mx-2 px-3 py-2.5 rounded-lg {{ request()->routeIs('admin.loans.*') ? 'nav-active' : 'text-gray-300' }}"
               :class="sidebarOpen ? 'justify-start' : 'justify-center'">
                <i class="fas fa-exchange-alt w-4 text-center flex-shrink-0"></i>
                <span x-show="sidebarOpen" style="font-size:0.86rem;">Transactions</span>
            </a>

            <!-- ✅ NEW: Borrow Requests -->
            <a href="{{ route('admin.borrow-requests.index') }}"
               class="sidebar-item flex items-center gap-3 mx-2 px-3 py-2.5 rounded-lg {{ request()->routeIs('admin.borrow-requests.*') ? 'nav-active' : 'text-gray-300' }}"
               :class="sidebarOpen ? 'justify-start' : 'justify-center'">
                <i class="fas fa-hand-holding-heart w-4 text-center flex-shrink-0"></i>
                <span x-show="sidebarOpen" style="font-size:0.86rem;">Borrow Requests</span>
            </a>

            <div class="sb-section" x-show="sidebarOpen">Analytics</div>

            <!-- Reports Dropdown -->
            <div x-data="{ openReports: false }" class="relative mx-2">
                <div class="flex items-center gap-1">
                    <a href="{{ route('admin.reports.index') }}"
                       class="sidebar-item flex items-center gap-3 px-3 py-2.5 rounded-lg flex-1 {{ request()->routeIs('admin.reports.index') ? 'nav-active' : 'text-gray-300' }}"
                       :class="sidebarOpen ? 'justify-start' : 'justify-center'">
                        <i class="fas fa-chart-line w-4 text-center flex-shrink-0"></i>
                        <span x-show="sidebarOpen" style="font-size:0.86rem;">Reports</span>
                    </a>
                    <button @click="openReports = !openReports"
                            x-show="sidebarOpen"
                            class="flex items-center justify-center w-7 h-7 rounded-lg flex-shrink-0"
                            style="background:none;border:none;cursor:pointer;color:rgba(255,255,255,.4);"
                            onmouseover="this.style.background='rgba(255,255,255,.07)';this.style.color='#fff'"
                            onmouseout="this.style.background='none';this.style.color='rgba(255,255,255,.4)'">
                        <i class="fas fa-chevron-down text-xs transition-transform" :class="openReports ? 'rotate-180' : ''"></i>
                    </button>
                </div>
                <div x-show="openReports" x-cloak class="mt-1 space-y-0.5" style="padding-left:28px;">
                    <a href="{{ route('admin.reports.unreturned') }}" class="sub-link">Unreturned Books</a>
                    <a href="{{ route('admin.reports.inventory') }}" class="sub-link">Inventory Report</a>
                    <a href="{{ route('admin.reports.most-borrowed') }}" class="sub-link">Most Borrowed Books</a>
                    <a href="{{ route('admin.reports.borrowed-list') }}" class="sub-link">List of Borrowed Books</a>
                    <a href="{{ route('admin.reports.overdue') }}" class="sub-link">List of Overdue Books</a>
                    <a href="{{ route('admin.reports.lost-damaged') }}" class="sub-link">Lost and Damaged Books</a>
                </div>
            </div>

        </nav>

        <!-- Sidebar footer -->
        <div class="px-3 py-3" style="border-top:1px solid rgba(255,255,255,.08);">
            <div class="flex items-center gap-3 px-2 py-2 rounded-lg overflow-hidden"
                 :class="sidebarOpen ? 'justify-start' : 'justify-center'">
                <img src="https://ui-avatars.com/api/?background=1a7a42&color=fff&size=32&name={{ urlencode(auth()->user()->name) }}"
                     class="w-7 h-7 rounded-full flex-shrink-0">
                <div x-show="sidebarOpen" class="overflow-hidden">
                    <div style="font-size:0.78rem;font-weight:600;color:#fff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ auth()->user()->name }}</div>
                    <div style="font-size:0.65rem;color:rgba(255,255,255,.4);">Administrator</div>
                </div>
            </div>
        </div>

    </aside>

    <!-- ── MAIN ── -->
    <main class="flex-1 overflow-y-auto">

        <!-- Topbar -->
        <div class="px-6 pt-6">
            <div class="bg-white rounded-2xl shadow-sm px-6 py-4 flex items-center justify-between">

                <!-- Left: logo + name -->
                <div class="flex items-center gap-3">
                    <img src="{{ asset('storage/images/adaptive-icon.png') }}"
                        class="h-14 w-auto object-contain"
                        alt="Library Logo">
                    <div>
                        <div style="font-family:'DM Serif Display',serif;font-size:1.3rem;color:var(--green-deep);line-height:1.1;">Misamis Oriental Provincial Library</div>
                    </div>
                </div>

                <!-- Right -->
                <div class="flex items-center gap-4">

                    @include('components.notifications-dropdown')

                    <div class="relative" x-data="{ open: false }">
                        <div class="user-pill" @click="open = !open">
                            <img src="https://ui-avatars.com/api/?background=0f4c2a&color=fff&name={{ urlencode(auth()->user()->name) }}"
                                 class="h-8 w-8 rounded-full flex-shrink-0">
                            <div>
                                <div style="font-size:0.82rem;font-weight:600;color:var(--green-deep);">{{ auth()->user()->name }}</div>
                                <div style="font-size:0.68rem;color:var(--muted);">Administrator</div>
                            </div>
                            <i class="fas fa-chevron-down" style="font-size:0.58rem;color:var(--muted);"></i>
                        </div>

                        <div x-show="open" @click.away="open = false"
                             class="dropdown-menu absolute right-0 mt-2 w-48 rounded-xl shadow-lg border text-sm z-20"
                             style="display:none;background:#fff;border-color:var(--border);border-radius:12px;overflow:hidden;box-shadow:0 8px 24px rgba(15,76,42,0.10);">
                            <a href="{{ route('profile.edit') }}"
                               class="block px-4 py-2.5 text-sm"
                               style="color:var(--charcoal);text-decoration:none;transition:background .12s;">
                                <i class="fas fa-user w-4 mr-2" style="opacity:.5;"></i>Your Profile
                            </a>
                            <div style="height:1px;background:var(--border);margin:2px 0;"></div>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button class="w-full text-left px-4 py-2.5 text-sm"
                                        style="background:none;border:none;cursor:pointer;color:#dc2626;font-family:'DM Sans',sans-serif;transition:background .12s;">
                                    <i class="fas fa-sign-out-alt w-4 mr-2" style="opacity:.6;"></i>Logout
                                </button>
                            </form>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <!-- Page content -->
        <div class="px-6 py-6">
            @yield('content')
        </div>

    </main>

</div>

<script>
    if (navigator.userAgent.indexOf('Edg') !== -1 && !sessionStorage.getItem('edgeReloaded')) {
        sessionStorage.setItem('edgeReloaded', 'true');
        location.reload();
    }
</script>

</body>
</html>