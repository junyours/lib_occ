<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    {{-- GLOBAL APPEARANCE SETTINGS --}}
    @php
        $adminSetting = \App\Models\AdminSetting::getGlobalSettings();

        $globalThemeColor = $adminSetting->theme_color;

        $globalLogo = $adminSetting->logo_path
            ? asset('storage/' . $adminSetting->logo_path)
            : asset('storage/images/adaptive-icon.png');
    @endphp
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
            --green-deep: {{ $globalThemeColor }};
            --green-mid: {{ $globalThemeColor }};
            --green-bright: #22c55e;
            --green-light: #dcfce7;
            --green-pale: #f0fdf4;

            --theme-primary: {{ $globalThemeColor }};

            --cream: #fffdf7;
            --charcoal: #1c2b22;
            --muted: #5a7265;
            --border: #c6e8d4;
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

<!-- ✅ GI-AYO ANG DOBLE NGA <body> TAG DINHI -->
<body
    x-data="{
        sidebarOpen: true,
        showAppearance: false,

        themeColor: @js($globalThemeColor),
        logoPreview: @js($globalLogo),
        savedThemeColor: @js($globalThemeColor),
        savedLogoPreview: @js($globalLogo),

        isSaving: false,
        isUploading: false,

        cancelAppearance() {
            this.themeColor = this.savedThemeColor;
            this.logoPreview = this.savedLogoPreview;
            window.applyPreviewTheme(this.savedThemeColor);

            const fileInput = document.getElementById('appearance-logo-input');
            if (fileInput) fileInput.value = '';

            this.showAppearance = false;
        },

        async saveAppearance(event) {
            if (!/^#[0-9A-Fa-f]{6}$/.test(this.themeColor)) {
                Swal.fire('Invalid Color', 'Please enter a valid HEX color.', 'warning');
                return;
            }

            this.isSaving = true;

            try {
                const formData = new FormData(event.target);
                formData.set('theme_color', this.themeColor);

                const response = await fetch(@js(route('admin.appearance.update')), {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                        'Accept': 'application/json'
                    },
                    body: formData
                });

                const data = await response.json();
                if (!response.ok) throw new Error(data.message || 'Failed to save appearance settings.');

                this.savedThemeColor = data.theme_color;
                this.themeColor = data.theme_color;
                this.savedLogoPreview = data.logo_url;
                this.logoPreview = data.logo_url;

                window.applyPreviewTheme(data.theme_color);

                document.querySelectorAll('img[alt^=Library]').forEach(img => {
                    img.src = data.logo_url;
                });

                document.getElementById('appearance-logo-input').value = '';
                this.showAppearance = false;
                Swal.fire('Saved!', data.message, 'success');

            } catch (error) {
                Swal.fire('Error', error.message, 'error');
            } finally {
                this.isSaving = false;
            }
        },

        async resetAppearance() {
            const confirmation = await Swal.fire({
                title: 'Reset Appearance?',
                text: 'Your theme color and uploaded logo will return to default.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, Reset',
                cancelButtonText: 'Cancel',
                confirmButtonColor: '#0f4c2a'
            });

            if (!confirmation.isConfirmed) return;

            this.isSaving = true;

            try {
                const response = await fetch(@js(route('admin.appearance.reset')), {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                        'Accept': 'application/json'
                    }
                });

                const data = await response.json();
                if (!response.ok) throw new Error(data.message || 'Failed to reset appearance settings.');

                this.themeColor = data.theme_color;
                this.savedThemeColor = data.theme_color;
                this.logoPreview = data.logo_url;
                this.savedLogoPreview = data.logo_url;

                window.applyPreviewTheme(data.theme_color);

                document.querySelectorAll('img[alt^=Library]').forEach(img => {
                    img.src = data.logo_url;
                });

                document.getElementById('appearance-logo-input').value = '';
                this.showAppearance = false;
                Swal.fire('Reset Complete', data.message, 'success');

            } catch (error) {
                Swal.fire('Error', error.message, 'error');
            } finally {
                this.isSaving = false;
            }
        }
    }"

    @open-appearance.window="
        showAppearance = true;
        themeColor = savedThemeColor;
        logoPreview = savedLogoPreview;
        applyPreviewTheme(themeColor);
    "

    x-init="
        window.applyPreviewTheme = (color) => {
            if (!/^#[0-9A-F]{6}$/i.test(color)) return;

            const r = parseInt(color.slice(1, 3), 16);
            const g = parseInt(color.slice(3, 5), 16);
            const b = parseInt(color.slice(5, 7), 16);

            const shade = (value, amount) =>
                Math.min(255, Math.max(0, value + amount));

            const toHex = value =>
                value.toString(16).padStart(2, '0');

            const midHex =
                '#' + toHex(shade(r, 30)) +
                toHex(shade(g, 30)) +
                toHex(shade(b, 30));

            const lightHex =
                '#' + toHex(shade(r, 150)) +
                toHex(shade(g, 150)) +
                toHex(shade(b, 150));

            const paleHex =
                '#' + toHex(shade(r, 200)) +
                toHex(shade(g, 200)) +
                toHex(shade(b, 200));

            const brightHex =
                '#' + toHex(shade(r, 80)) +
                toHex(shade(g, 80)) +
                toHex(shade(b, 80));

            document.documentElement.style.setProperty('--green-deep', color);
            document.documentElement.style.setProperty('--green-mid', midHex);
            document.documentElement.style.setProperty('--theme-primary', color);
            document.documentElement.style.setProperty('--green-light', lightHex);
            document.documentElement.style.setProperty('--green-pale', paleHex);
            document.documentElement.style.setProperty('--green-bright', brightHex);
        };

        applyPreviewTheme(themeColor);
    "
>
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
                    <img
                        src="{{ $globalLogo }}"
                        class="h-14 w-auto object-contain"
                        alt="Library Logo"
                    >
                    <div style="font-family:'DM Serif Display',serif;font-size:1.3rem;color:var(--green-deep);line-height:1.1;">Misamis Oriental Provincial Library</div>
                </div>
                <!-- ✅ GITANGGAL ANG EXTRA </div> DINHI -->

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
                            <button
                                type="button"
                                @click="
                                    open = false;
                                    window.dispatchEvent(new CustomEvent('open-appearance'));
                                "
                                class="w-full text-left px-4 py-2.5 text-sm"
                                style="background:none;border:none;cursor:pointer;color:var(--charcoal);font-family:'DM Sans',sans-serif;transition:background .12s;"
                            >
                                <i class="fas fa-palette w-4 mr-2" style="opacity:.5;"></i>
                                Appearance
                            </button>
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

<!-- APPEARANCE SETTINGS MODAL -->
<div
    x-show="showAppearance"
    x-cloak
    x-transition.opacity
    class="fixed inset-0 z-50 flex items-center justify-center p-4"
    style="background:rgba(0,0,0,.55);"
    @keydown.escape.window="cancelAppearance()"
>
    <div
        @click.away="cancelAppearance()"
        class="bg-white w-full max-w-lg rounded-2xl shadow-2xl overflow-hidden"
        style="max-height:90vh; overflow-y:auto;"
    >
        <!-- Header -->
        <div class="flex items-center justify-between px-6 py-5"
             style="background:var(--green-deep);">
            <div class="flex items-center gap-3 text-white">
                <i class="fas fa-palette text-xl"></i>
                <div>
                    <h2 class="font-bold text-lg">Appearance Settings</h2>
                    <p class="text-xs opacity-75">Customize your Admin Panel</p>
                </div>
            </div>

            <button type="button"
                    @click="cancelAppearance()"
                    class="text-white text-xl">
                &times;
            </button>
        </div>

        <form id="appearance-form"
              @submit.prevent="saveAppearance($event)"
              enctype="multipart/form-data"
              class="p-6 space-y-6">

            <!-- Theme Color -->
            <div>
                <label class="block text-sm font-semibold mb-3">
                    Theme Color
                </label>

                <div class="grid grid-cols-4 gap-3">
                    <template x-for="color in [
                        '#0f4c2a',
                        '#1d4ed8',
                        '#7c3aed',
                        '#be123c',
                        '#c2410c',
                        '#0f766e',
                        '#334155',
                        '#ca8a04'
                    ]" :key="color">
                        <button type="button"
                                @click="
                                    themeColor = color;
                                    applyPreviewTheme(color);
                                "
                                class="h-10 rounded-lg border-2"
                                :style="{
                                    backgroundColor: color,
                                    borderColor: themeColor === color ? '#111827' : 'transparent'
                                }">
                        </button>
                    </template>
                </div>

                <div class="flex items-center gap-3 mt-4">
                    <input type="color"
                           :value="themeColor"
                           @input="
                               themeColor = $event.target.value;
                               applyPreviewTheme(themeColor);
                           "
                           class="w-12 h-10 cursor-pointer">

                    <input type="text"
                           :value="themeColor"
                           @input="
                               themeColor = $event.target.value;
                               applyPreviewTheme(themeColor);
                           "
                           placeholder="#0f4c2a"
                           maxlength="7"
                           class="border rounded-lg px-3 py-2 text-sm w-full"
                           style="border-color:var(--border);">
                </div>
            </div>

            <!-- Logo Upload -->
            <div>
                <label class="block text-sm font-semibold mb-3">
                    Library Logo
                </label>

                <div class="border rounded-xl p-4 text-center"
                     style="border-color:var(--border);">
                    <img :src="logoPreview"
                         alt="Library Logo Preview"
                         class="h-20 max-w-full object-contain mx-auto mb-3">

                    <input type="file"
                           id="appearance-logo-input"
                           name="logo"
                           accept="image/png,image/jpeg"
                           @change="
                               const file = $event.target.files[0];

                               if (file) {
                                   if (file.size > 2 * 1024 * 1024) {
                                       alert('Maximum logo size is 2 MB.');
                                       $event.target.value = '';
                                   } else {
                                       logoPreview = URL.createObjectURL(file);
                                   }
                               }
                           "
                           class="block w-full text-sm">
                    <p class="text-xs mt-2" style="color:var(--muted);">
                        PNG or JPG · Maximum 2 MB
                    </p>
                </div>
            </div>

            <!-- Preview -->
            <div class="rounded-xl p-4"
                 style="background:var(--green-pale);">
                <p class="text-xs font-semibold mb-3"
                   style="color:var(--muted);">
                    LIVE PREVIEW
                </p>

                <div class="flex items-center gap-3">
                    <div class="rounded-lg px-4 py-3 text-white"
                         style="background:var(--green-deep);">
                        <i class="fas fa-home"></i>
                    </div>

                    <button type="button"
                            class="px-4 py-2 rounded-lg text-white text-sm"
                            style="background:var(--green-deep);">
                        Sample Button
                    </button>
                </div>
            </div>

            <!-- Actions -->
            <div class="flex flex-wrap justify-end gap-2 pt-3 border-t"
                 style="border-color:var(--border);">

                <button type="button"
                        @click="resetAppearance()"
                        class="px-4 py-2 rounded-lg text-sm border"
                        style="border-color:var(--border);">
                    Reset Default
                </button>

                <button type="button"
                        @click="cancelAppearance()"
                        class="px-4 py-2 rounded-lg text-sm border"
                        style="border-color:var(--border);">
                    Cancel
                </button>

                <button type="submit"
                        :disabled="isSaving"
                        class="px-5 py-2 rounded-lg text-sm text-white"
                        style="background:var(--green-deep);">
                    <span x-text="isSaving ? 'Saving...' : 'Save Changes'"></span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    if (navigator.userAgent.indexOf('Edg') !== -1 && !sessionStorage.getItem('edgeReloaded')) {
        sessionStorage.setItem('edgeReloaded', 'true');
        location.reload();
    }
</script>

</body>
</html>