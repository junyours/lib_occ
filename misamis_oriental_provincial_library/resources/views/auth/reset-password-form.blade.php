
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
    <title>Reset Password | Provincial Library</title>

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
            height: 100%;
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
            overflow: hidden;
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
            background-image: radial-gradient(circle, #2563EB 1.1px, transparent 1.1px);
            background-size: 13px 13px;
            opacity: 0.12;
            pointer-events: none;
        }

        .card {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 440px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .logo-wrap {
            text-align: center;
            margin-bottom: 20px;
            animation: fadeUp .5s ease both;
        }

        .logo-ring {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 64px;
            height: 64px;
            border-radius: 16px;
            background: #fff;
            border: 2px solid var(--border);
            box-shadow: 0 6px 24px rgba(18,59,112,0.13);
            padding: 8px;
            margin-bottom: 12px;
        }

        .logo-ring img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .logo-title {
            font-family: 'DM Serif Display', serif;
            font-size: 1.6rem;
            color: var(--green-deep);
            line-height: 1.1;
        }

        .logo-sub {
            font-size: 0.78rem;
            color: var(--muted);
            margin-top: 3px;
            font-weight: 500;
        }

        .form-box {
            background: rgba(255,255,255,0.92);
            backdrop-filter: blur(14px);
            border: 1px solid var(--border);
            border-radius: 24px;
            padding: 32px 36px 28px;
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
            margin-bottom: 22px;
        }

        .form-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 8px;
        }

        .form-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: var(--green-light);
            border: 1px solid var(--border);
            flex-shrink: 0;
        }

        .form-icon svg {
            width: 20px;
            height: 20px;
            stroke: var(--green-deep);
        }

        .form-heading {
            font-family: 'DM Serif Display', serif;
            font-size: 1.2rem;
            color: var(--green-deep);
            line-height: 1.2;
        }

        .form-desc {
            font-size: 0.83rem;
            color: var(--muted);
            line-height: 1.55;
            margin-bottom: 22px;
        }

        .banner-success {
            font-size: 0.82rem;
            border-radius: 9px;
            padding: 10px 14px;
            margin-bottom: 16px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
            background: var(--green-light);
            border: 1px solid var(--border);
            color: var(--green-deep);
        }

        .banner-success svg {
            width: 16px;
            height: 16px;
            flex-shrink: 0;
            stroke: var(--green-mid);
        }

        label {
            display: block;
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--green-deep);
            margin-bottom: 6px;
            letter-spacing: 0.03em;
            text-transform: uppercase;
        }

        input[type="password"] {
            width: 100%;
            padding: 11px 44px 11px 14px;
            border-radius: 10px;
            border: 1.5px solid var(--border);
            background: var(--green-pale);
            font-size: 0.92rem;
            font-family: 'DM Sans', sans-serif;
            color: var(--charcoal);
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s, background 0.2s;
        }

        input[type="password"]:focus {
            border-color: var(--green-mid);
            background: #fff;
            box-shadow: 0 0 0 3px rgba(37,99,235,0.12);
        }

        input::placeholder {
            color: #94A3B8;
        }

        .field {
            margin-bottom: 18px;
        }

        .err {
            font-size: 0.74rem;
            color: #dc2626;
            margin-top: 5px;
        }

        .pw-wrap {
            position: relative;
        }

        .pw-toggle {
            position: absolute;
            right: 12px;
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

        .btn-submit {
            width: 100%;
            padding: 12px;
            border-radius: 11px;
            background: var(--green-deep);
            color: #fff;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.9rem;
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

        .footer {
            text-align: center;
            font-size: 0.7rem;
            color: var(--muted);
            margin-top: 20px;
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
            body {
                overflow-y: auto;
                padding: 25px 0;
            }

            .form-box {
                padding: 26px 22px;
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
            <h1 class="logo-title">Reset Password</h1>
            <p class="logo-sub">Opol Community College Library</p>
        </div>

        <div class="form-box">

            @if(session('success'))
                <div class="banner-success">
                    <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                        <polyline points="22 4 12 14.01 9 11.01"/>
                    </svg>
                    {{ session('success') }}
                </div>
            @endif

            <div class="form-header">
                <div class="form-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                    </svg>
                </div>
                <h2 class="form-heading">Set a new password</h2>
            </div>

            <p class="form-desc">
                Choose a strong password for your account. Make sure it's something you haven't used before.
            </p>

            <form method="POST" action="{{ route('password.custom.update') }}">
                @csrf

                <input type="hidden" name="email" value="{{ $email }}">

                <div class="field">
                    <label for="password">New Password</label>

                    <div class="pw-wrap">
                        <input type="password"
                               id="password"
                               name="password"
                               placeholder="Create a strong password"
                               required>

                        <button type="button"
                                onclick="togglePassword('password','icon-pw')"
                                class="pw-toggle"
                                aria-label="Toggle password visibility">

                            <svg id="icon-pw-show" xmlns="http://www.w3.org/2000/svg" width="18" height="18"
                                 viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                 stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>

                            <svg id="icon-pw-hide" xmlns="http://www.w3.org/2000/svg" width="18" height="18"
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

                <div class="field">
                    <label for="password_confirmation">Confirm Password</label>

                    <div class="pw-wrap">
                        <input type="password"
                               id="password_confirmation"
                               name="password_confirmation"
                               placeholder="Confirm your password"
                               required>

                        <button type="button"
                                onclick="togglePassword('password_confirmation','icon-confirm')"
                                class="pw-toggle"
                                aria-label="Toggle confirm password visibility">

                            <svg id="icon-confirm-show" xmlns="http://www.w3.org/2000/svg" width="18" height="18"
                                 viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                 stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>

                            <svg id="icon-confirm-hide" xmlns="http://www.w3.org/2000/svg" width="18" height="18"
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

                <button type="submit" class="btn-submit">
                    Reset Password
                </button>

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
