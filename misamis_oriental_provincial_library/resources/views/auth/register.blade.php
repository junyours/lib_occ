
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @php
        $adminSetting = \App\Models\AdminSetting::getGlobalSettings();

        $globalLogo = $adminSetting->logo_path
            ? asset('storage/' . $adminSetting->logo_path)
            : asset('storage/images/adaptive-icon.png');
    @endphp

    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Register | Provincial Library</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        :root {
            --green-deep:   #123B70;
            --green-mid:    #2563EB;
            --green-bright: #3B82F6;
            --green-light:  #DBEAFE;
            --green-pale:   #EFF6FF;
            --cream:        #F8FAFF;
            --charcoal:     #172B4D;
            --muted:        #64748B;
            --border:       #BFDBFE;
        }

        html, body {
            min-height: 100%;
            font-family: 'DM Sans', sans-serif;
            background: var(--cream);
            color: var(--charcoal);
        }

        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow-x: hidden;
            padding: 24px 0;
            background: linear-gradient(
                118deg,
                var(--cream) 0%,
                var(--cream) 48%,
                #E8F1FF 48%,
                #E8F1FF 100%
            );
        }

        .blob {
            position: fixed;
            border-radius: 50%;
            filter: blur(80px);
            pointer-events: none;
            z-index: 0;
        }

        .blob-1 {
            width: 380px;
            height: 380px;
            background: #93C5FD;
            opacity: 0.28;
            top: -120px;
            right: 60px;
        }

        .blob-2 {
            width: 240px;
            height: 240px;
            background: #60A5FA;
            opacity: 0.16;
            bottom: 20px;
            left: -50px;
        }

        .dots {
            position: fixed;
            width: 80px;
            height: 110px;
            background-image: radial-gradient(
                circle,
                #2563EB 1.1px,
                transparent 1.1px
            );
            background-size: 13px 13px;
            opacity: 0.12;
            pointer-events: none;
        }

        .card {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 480px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .logo-wrap {
            text-align: center;
            margin-bottom: 14px;
            animation: fadeUp .5s ease both;
        }

        .logo-ring {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 56px;
            height: 56px;
            border-radius: 14px;
            background: var(--cream);
            border: 2px solid var(--border);
            box-shadow: 0 4px 16px rgba(18, 59, 112, 0.13);
            padding: 6px;
            margin-bottom: 8px;
        }

        .logo-ring img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .logo-title {
            font-family: 'DM Serif Display', serif;
            font-size: 1.45rem;
            color: var(--green-deep);
            line-height: 1.1;
        }

        .logo-sub {
            font-size: 0.76rem;
            color: var(--muted);
            margin-top: 2px;
            font-weight: 500;
        }

        .form-box {
            background: rgba(248, 250, 255, 0.94);
            backdrop-filter: blur(14px);
            border: 1px solid var(--border);
            border-radius: 22px;
            padding: 24px 28px 22px;
            box-shadow:
                0 16px 48px rgba(18, 59, 112, 0.10),
                0 2px 8px rgba(0, 0, 0, 0.04);
            animation: fadeUp .5s ease both;
            animation-delay: .1s;
        }

        .form-box::before {
            content: '';
            display: block;
            height: 3px;
            background: linear-gradient(
                90deg,
                var(--green-deep),
                var(--green-bright)
            );
            border-radius: 99px;
            margin-bottom: 20px;
        }

        label {
            display: block;
            font-size: 0.74rem;
            font-weight: 600;
            color: var(--green-deep);
            margin-bottom: 5px;
            letter-spacing: 0.03em;
            text-transform: uppercase;
        }

        input[type="text"],
        input[type="password"],
        input[type="email"] {
            width: 100%;
            min-width: 0;
            padding: 9px 12px;
            border-radius: 9px;
            border: 1.5px solid var(--border);
            background: var(--green-pale);
            font-size: 0.88rem;
            font-family: 'DM Sans', sans-serif;
            color: var(--charcoal);
            outline: none;
            transition:
                border-color 0.2s,
                box-shadow 0.2s,
                background 0.2s;
        }

        input[type="text"]:focus,
        input[type="password"]:focus,
        input[type="email"]:focus {
            border-color: var(--green-mid);
            background: #fff;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }

        input::placeholder {
            color: #94A3B8;
        }

        .field {
            margin-bottom: 12px;
        }

        .field-row {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
            gap: 12px;
            margin-bottom: 12px;
        }

        .err {
            font-size: 0.72rem;
            color: #dc2626;
            margin-top: 4px;
        }

        .pw-wrap {
            position: relative;
        }

        .pw-wrap input {
            padding-right: 40px;
        }

        .pw-toggle {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            padding: 0;
            color: var(--muted);
            display: flex;
            align-items: center;
        }

        .pw-toggle:hover {
            color: var(--green-mid);
        }

        .admin-check {
            display: flex;
            align-items: center;
            gap: 8px;
            background: var(--green-light);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 9px 12px;
            margin-bottom: 14px;
        }

        .admin-check input[type="checkbox"] {
            width: 15px;
            height: 15px;
            accent-color: var(--green-deep);
            cursor: pointer;
            flex-shrink: 0;
        }

        .admin-check label {
            font-size: 0.75rem;
            color: var(--green-deep);
            margin: 0;
            text-transform: none;
            letter-spacing: 0;
            cursor: pointer;
            font-weight: 600;
        }

        .btn-submit {
            width: 100%;
            padding: 11px;
            border-radius: 10px;
            background: var(--green-deep);
            color: #fff;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.88rem;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            border: none;
            cursor: pointer;
            box-shadow: 0 5px 18px rgba(18, 59, 112, 0.25);
            transition: background 0.2s, transform 0.15s;
        }

        .btn-submit:hover {
            background: #0B2D57;
            transform: translateY(-1px);
        }

        .btn-submit:active {
            transform: translateY(0);
        }

        .or-row {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 15px 0;
        }

        .or-line {
            flex: 1;
            height: 1px;
            background: var(--border);
        }

        .or-text {
            font-size: 0.7rem;
            color: var(--muted);
            font-weight: 600;
        }

        .login-link {
            text-align: center;
            font-size: 0.82rem;
            color: var(--muted);
        }

        .login-link a {
            color: var(--green-mid);
            font-weight: 700;
            text-decoration: none;
            transition: color 0.18s;
        }

        .login-link a:hover {
            color: var(--green-deep);
            text-decoration: underline;
        }

        .footer {
            text-align: center;
            font-size: 0.7rem;
            color: var(--muted);
            margin-top: 14px;
            animation: fadeUp .5s ease both;
            animation-delay: .2s;
        }

        @keyframes fadeUp {
            from {
                opacity: 0;
                transform: translateY(16px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (max-width: 480px) {
            .card {
                padding: 0 14px;
            }

            .form-box {
                padding: 20px 18px;
            }

            .field-row {
                gap: 9px;
            }

            input[type="text"],
            input[type="password"],
            input[type="email"] {
                font-size: 0.82rem;
            }
        }

        @media (max-width: 350px) {
            .field-row {
                grid-template-columns: 1fr;
                gap: 0;
            }
        }
    </style>
</head>

<body>

    <div class="blob blob-1"></div>
    <div class="blob blob-2"></div>
    <div class="dots" style="left:12px; top:38%;"></div>
    <div class="dots" style="right:12px; top:22%;"></div>

    <div class="card">

        <div class="logo-wrap">
            <div class="logo-ring">
                <img src="{{ $globalLogo }}" alt="Library Logo">
            </div>

            <h1 class="logo-title">Create Account</h1>
            <p class="logo-sub">Opol Community College Library</p>
        </div>

        <div class="form-box">
            <form method="POST" action="{{ route('register') }}">
                @csrf

                <!-- First Name + Last Name -->
                <div class="field-row">
                    <div>
                        <label for="first_name">First Name</label>
                        <input
                            type="text"
                            id="first_name"
                            name="first_name"
                            value="{{ old('first_name') }}"
                            placeholder="e.g., Juan"
                            required
                            autofocus
                        >

                        @error('first_name')
                            <p class="err">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="last_name">Last Name</label>
                        <input
                            type="text"
                            id="last_name"
                            name="last_name"
                            value="{{ old('last_name') }}"
                            placeholder="e.g., Dela Cruz"
                            required
                        >

                        @error('last_name')
                            <p class="err">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Middle Name -->
                <div class="field">
                    <label for="middle_name">Middle Name</label>
                    <input
                        type="text"
                        id="middle_name"
                        name="middle_name"
                        value="{{ old('middle_name') }}"
                        placeholder="e.g., Santos (optional)"
                    >

                    @error('middle_name')
                        <p class="err">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Email -->
                <div class="field">
                    <label for="email">Email Address</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="{{ old('email') }}"
                        placeholder="e.g., juan@example.com"
                        required
                    >

                    @error('email')
                        <p class="err">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Password + Confirm Password -->
                <div class="field-row">
                    <div>
                        <label for="password">Password</label>

                        <div class="pw-wrap">
                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="••••••••"
                                required
                            >

                            <button
                                type="button"
                                onclick="togglePassword('password','icon-pw')"
                                class="pw-toggle"
                                aria-label="Toggle password visibility"
                            >
                                <svg id="icon-pw-show" xmlns="http://www.w3.org/2000/svg" width="16" height="16"
                                    viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>

                                <svg id="icon-pw-hide" xmlns="http://www.w3.org/2000/svg" width="16" height="16"
                                    viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                    style="display:none;">
                                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/>
                                    <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/>
                                    <line x1="1" y1="1" x2="23" y2="23"/>
                                </svg>
                            </button>
                        </div>

                        @error('password')
                            <p class="err">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_confirmation">Confirm Password</label>

                        <div class="pw-wrap">
                            <input
                                type="password"
                                id="password_confirmation"
                                name="password_confirmation"
                                placeholder="••••••••"
                                required
                            >

                            <button
                                type="button"
                                onclick="togglePassword('password_confirmation','icon-confirm')"
                                class="pw-toggle"
                                aria-label="Toggle confirm password visibility"
                            >
                                <svg id="icon-confirm-show" xmlns="http://www.w3.org/2000/svg" width="16" height="16"
                                    viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>

                                <svg id="icon-confirm-hide" xmlns="http://www.w3.org/2000/svg" width="16" height="16"
                                    viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                    style="display:none;">
                                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/>
                                    <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/>
                                    <line x1="1" y1="1" x2="23" y2="23"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Admin checkbox -->
                @if(\App\Models\User::where('role', 'admin')->count() === 0)
                    <div class="admin-check">
                        <input
                            type="checkbox"
                            id="register_as_admin"
                            name="register_as_admin"
                        >

                        <label for="register_as_admin">
                            Register as Administrator (first user only)
                        </label>
                    </div>
                @endif

                <!-- Submit -->
                <button type="submit" class="btn-submit">
                    Create Account
                </button>

                <!-- Divider -->
                <div class="or-row">
                    <div class="or-line"></div>
                    <span class="or-text">OR</span>
                    <div class="or-line"></div>
                </div>

                <!-- Login link -->
                <p class="login-link">
                    Already have an account?
                    <a href="{{ route('login') }}">Log in here</a>
                </p>

            </form>
        </div>

        <p class="footer">
            © {{ date('Y') }} Opol Community College Library. All rights reserved.
        </p>

    </div>

    <script>
        function togglePassword(inputId, iconPrefix) {
            const input = document.getElementById(inputId);
            const iconShow = document.getElementById(iconPrefix + '-show');
            const iconHide = document.getElementById(iconPrefix + '-hide');

            if (input.type === 'password') {
                input.type = 'text';
                iconShow.style.display = 'none';
                iconHide.style.display = 'block';
            } else {
                input.type = 'password';
                iconShow.style.display = 'block';
                iconHide.style.display = 'none';
            }
        }
    </script>

</body>
</html>
