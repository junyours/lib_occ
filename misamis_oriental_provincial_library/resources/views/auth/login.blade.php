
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
    <title>Login | Provincial Library</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        :root {
            --green-deep: #123B70;
            --green-mid: #2563EB;
            --green-bright: #3B82F6;
            --green-light: #DBEAFE;
            --green-pale: #EFF6FF;
            --cream: #F8FAFF;
            --charcoal: #172B4D;
            --muted: #64748B;
            --border: #BFDBFE;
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
            padding: 30px 0;
            background: linear-gradient(
                118deg,
                var(--cream) 0%,
                var(--cream) 48%,
                #E8F1FF 48%,
                #E8F1FF 100%
            );
        }

        /* BACKGROUND BLOBS */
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

        /* BACKGROUND DOTS */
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

        /* MAIN CARD */
        .card {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 440px;
            margin: 0 auto;
            padding: 0 20px;
        }

        /* LOGO SECTION */
        .logo-wrap {
            text-align: center;
            margin-bottom: 26px;
            animation: fadeUp .5s ease both;
        }

        .logo-ring {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 76px;
            height: 76px;
            border-radius: 20px;
            background: #fff;
            border: 2px solid var(--border);
            box-shadow: 0 6px 24px rgba(18,59,112,0.13);
            padding: 8px;
            margin-bottom: 14px;
        }

        .logo-ring img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .logo-title {
            font-family: 'DM Serif Display', serif;
            font-size: 1.75rem;
            color: var(--green-deep);
            line-height: 1.1;
        }

        .logo-sub {
            font-size: 0.82rem;
            color: var(--muted);
            margin-top: 4px;
            font-weight: 500;
        }

        /* FORM BOX */
        .form-box {
            background: rgba(255,255,255,0.94);
            backdrop-filter: blur(14px);
            border: 1px solid var(--border);
            border-radius: 24px;
            padding: 34px 32px 30px;
            box-shadow:
                0 16px 48px rgba(18,59,112,0.10),
                0 2px 8px rgba(0,0,0,0.04);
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
            margin-bottom: 26px;
        }

        /* LABELS */
        label {
            display: block;
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--green-deep);
            margin-bottom: 7px;
            letter-spacing: 0.03em;
            text-transform: uppercase;
        }

        /* INPUTS */
        input[type="text"],
        input[type="password"],
        input[type="email"] {
            display: block;
            width: 100%;
            min-height: 44px;
            padding: 11px 14px;
            border-radius: 10px;
            border: 1.5px solid var(--border);
            background: var(--green-pale);
            font-size: 0.92rem;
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
            box-shadow: 0 0 0 3px rgba(37,99,235,0.12);
        }

        input::placeholder {
            color: #94A3B8;
        }

        /* FIELD SPACING */
        .field {
            margin-bottom: 19px;
        }

        /* PASSWORD WRAPPER */
        .password-wrap {
            position: relative;
            width: 100%;
        }

        .password-wrap input {
            padding-right: 46px;
        }

        .toggle-btn {
            position: absolute;
            right: 13px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            padding: 0;
            color: var(--muted);
            display: flex;
            align-items: center;
            justify-content: center;
            transition: color 0.2s;
        }

        .toggle-btn:hover {
            color: var(--green-mid);
        }

        /* ERROR MESSAGE */
        .err {
            font-size: 0.74rem;
            color: #dc2626;
            margin-top: 5px;
            line-height: 1.4;
        }

        /* FORGOT PASSWORD */
        .forgot-row {
            display: flex;
            justify-content: flex-end;
            margin-top: -8px;
            margin-bottom: 22px;
        }

        .forgot-row a {
            font-size: 0.78rem;
            color: var(--green-mid);
            font-weight: 600;
            text-decoration: none;
            transition: color 0.18s;
        }

        .forgot-row a:hover {
            color: var(--green-deep);
            text-decoration: underline;
        }

        /* SUBMIT BUTTON */
        .btn-submit {
            width: 100%;
            padding: 13px;
            border-radius: 11px;
            background: var(--green-deep);
            color: #fff;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.92rem;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            border: none;
            cursor: pointer;
            box-shadow: 0 5px 18px rgba(18,59,112,0.28);
            transition: background 0.2s, transform 0.15s;
        }

        .btn-submit:hover {
            background: #0B2D56;
            transform: translateY(-1px);
        }

        .btn-submit:active {
            transform: translateY(0);
        }

        /* OR DIVIDER */
        .or-row {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 22px 0;
        }

        .or-line {
            flex: 1;
            height: 1px;
            background: var(--border);
        }

        .or-text {
            font-size: 0.72rem;
            color: var(--muted);
            font-weight: 600;
        }

        /* REGISTER LINK */
        .register-link {
            text-align: center;
            font-size: 0.84rem;
            color: var(--muted);
            line-height: 1.5;
        }

        .register-link a {
            color: var(--green-mid);
            font-weight: 700;
            text-decoration: none;
            transition: color 0.18s;
        }

        .register-link a:hover {
            color: var(--green-deep);
            text-decoration: underline;
        }

        /* FOOTER */
        .footer {
            text-align: center;
            font-size: 0.72rem;
            color: var(--muted);
            margin-top: 22px;
            line-height: 1.5;
            animation: fadeUp .5s ease both;
            animation-delay: .2s;
        }

        /* ANIMATION */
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

        /* RESPONSIVE */
        @media (max-width: 480px) {
            body {
                padding: 20px 0;
            }

            .card {
                padding: 0 15px;
            }

            .form-box {
                padding: 26px 20px 24px;
            }

            .logo-wrap {
                margin-bottom: 20px;
            }
        }
    </style>
</head>

<body>

    <!-- DECORATIVE BLOBS AND DOTS -->
    <div class="blob blob-1"></div>
    <div class="blob blob-2"></div>

    <div class="dots" style="left:12px; top:38%;"></div>
    <div class="dots" style="right:12px; top:22%;"></div>

    <div class="card">

        <!-- LOGO -->
        <div class="logo-wrap">
            <div class="logo-ring">
                <img src="{{ $globalLogo }}" alt="Library Logo">
            </div>

            <h1 class="logo-title">Welcome Back</h1>
            <p class="logo-sub">Opol Community College Library</p>
        </div>

        <!-- FORM BOX -->
        <div class="form-box">

            <form method="POST" action="{{ route('login') }}">
                @csrf

                <!-- EMAIL ADDRESS -->
                <div class="field">

                    <label for="login">Email Address</label>

                    <input
                        type="text"
                        id="login"
                        name="email"
                        value="{{ old('email') }}"
                        placeholder="example@gmail.com"
                        required
                        autofocus
                    >

                    @error('email')
                        <p class="err">{{ $message }}</p>
                    @enderror

                </div>

                <!-- PASSWORD -->
                <div class="field">

                    <label for="password">Password</label>

                    <div class="password-wrap">

                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="••••••••"
                            required
                        >

                        <button
                            type="button"
                            onclick="togglePassword()"
                            id="toggle-btn"
                            class="toggle-btn"
                            aria-label="Toggle password visibility"
                        >

                            <svg
                                id="icon-show"
                                xmlns="http://www.w3.org/2000/svg"
                                width="18"
                                height="18"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            >
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>

                            <svg
                                id="icon-hide"
                                xmlns="http://www.w3.org/2000/svg"
                                width="18"
                                height="18"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                style="display:none;"
                            >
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

                <!-- FORGOT PASSWORD -->
                @if (Route::has('password.request'))
                    <div class="forgot-row">
                        <a href="{{ route('password.request') }}">
                            Forgot password?
                        </a>
                    </div>
                @endif

                <!-- LOGIN BUTTON -->
                <button type="submit" class="btn-submit">
                    Log In
                </button>

                <!-- DIVIDER -->
                <div class="or-row">
                    <div class="or-line"></div>
                    <span class="or-text">OR</span>
                    <div class="or-line"></div>
                </div>

                <!-- REGISTER LINK -->
                <p class="register-link">
                    Don't have an account?
                    <a href="{{ route('register') }}">Register here</a>
                </p>

            </form>
        </div>

        <!-- FOOTER -->
        <p class="footer">
            © {{ date('Y') }} Opol Community College. All rights reserved.
        </p>

    </div>

    <!-- PASSWORD VISIBILITY SCRIPT -->
    <script>
        function togglePassword() {
            const input = document.getElementById('password');
            const iconShow = document.getElementById('icon-show');
            const iconHide = document.getElementById('icon-hide');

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
