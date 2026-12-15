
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
    <title>Verify OTP | Provincial Library</title>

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
            overflow-x: hidden;
            overflow-y: auto;

            background: linear-gradient(
                118deg,
                var(--cream) 0%,
                var(--cream) 48%,
                #E8F1FF 48%,
                #E8F1FF 100%
            );

            padding: 30px 0;
        }

        /* Decorative blobs */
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

        /* Decorative dots */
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

        /* Main card */
        .card {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 440px;
            margin: 0 auto;
            padding: 0 20px;
        }

        /* Logo */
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
            background: var(--cream);
            border: 2px solid var(--border);
            box-shadow: 0 6px 24px rgba(18, 59, 112, 0.13);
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

        /* Form box */
        .form-box {
            background: rgba(248, 250, 255, 0.90);
            backdrop-filter: blur(14px);
            border: 1px solid var(--border);
            border-radius: 24px;
            padding: 32px 36px 28px;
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
            margin-bottom: 22px;
        }

        /* Icon header */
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

        /* Banners */
        .banner {
            font-size: 0.82rem;
            border-radius: 9px;
            padding: 10px 14px;
            margin-bottom: 16px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .banner svg {
            width: 16px;
            height: 16px;
            flex-shrink: 0;
        }

        .banner-success {
            background: var(--green-light);
            border: 1px solid var(--border);
            color: var(--green-mid);
        }

        .banner-debug {
            background: #EFF6FF;
            border: 1px solid #93C5FD;
            color: #1E40AF;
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

        /* OTP input */
        .otp-input {
            width: 100%;
            padding: 14px;
            border-radius: 10px;
            border: 1.5px solid var(--border);
            background: var(--green-pale);
            font-size: 1.6rem;
            font-family: 'DM Sans', sans-serif;
            font-weight: 700;
            color: var(--charcoal);
            letter-spacing: 0.35em;
            text-align: center;
            outline: none;
            transition:
                border-color 0.2s,
                box-shadow 0.2s,
                background 0.2s;
        }

        .otp-input:focus {
            border-color: var(--green-mid);
            background: #fff;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }

        .otp-input::placeholder {
            color: #94A3B8;
            letter-spacing: 0.2em;
            font-size: 1rem;
            font-weight: 400;
        }

        .field {
            margin-bottom: 20px;
        }

        .err {
            font-size: 0.74rem;
            color: #dc2626;
            margin-top: 5px;
        }

        /* Submit button */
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
            box-shadow: 0 5px 18px rgba(18, 59, 112, 0.28);
            transition: background 0.2s, transform 0.15s;
        }

        .btn-submit:hover {
            background: #0B2D59;
            transform: translateY(-1px);
        }

        .btn-submit:active {
            transform: translateY(0);
        }

        /* OR divider */
        .or-row {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 20px 0;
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

        /* Resend OTP */
        .resend-row {
            text-align: center;
            font-size: 0.83rem;
            color: var(--muted);
        }

        .resend-row button {
            background: none;
            border: none;
            cursor: pointer;
            padding: 0;
            color: var(--green-mid);
            font-weight: 700;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.83rem;
            text-decoration: none;
            transition: color 0.18s;
        }

        .resend-row button:hover {
            color: var(--green-deep);
            text-decoration: underline;
        }

        /* Footer */
        .footer {
            text-align: center;
            font-size: 0.7rem;
            color: var(--muted);
            margin-top: 20px;
            animation: fadeUp .5s ease both;
            animation-delay: .2s;
        }

        /* Animation */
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

        /* Responsive */
        @media (max-width: 480px) {
            .card {
                padding: 0 16px;
            }

            .form-box {
                padding: 28px 22px 26px;
            }

            .logo-title {
                font-size: 1.45rem;
            }

            .blob-1 {
                right: -150px;
            }
        }
    </style>
</head>

<body>

    <!-- Decorative blobs and dots -->
    <div class="blob blob-1"></div>
    <div class="blob blob-2"></div>

    <div class="dots" style="left:12px; top:38%;"></div>
    <div class="dots" style="right:12px; top:22%;"></div>

    <div class="card">

        <!-- Logo -->
        <div class="logo-wrap">
            <div class="logo-ring">
                <img src="{{ $globalLogo }}" alt="Library Logo">
            </div>

            <h1 class="logo-title">Verify OTP</h1>
            <p class="logo-sub">Opol Community College Library</p>
        </div>

        <div class="form-box">

            <!-- Development OTP banner -->
            @if(session('debug_otp'))
                <div class="banner banner-debug">
                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <circle cx="12" cy="12" r="10"/>
                        <line x1="12" y1="8" x2="12" y2="12"/>
                        <line x1="12" y1="16" x2="12.01" y2="16"/>
                    </svg>

                    Development mode — your OTP is
                    <strong style="font-family:monospace;letter-spacing:0.1em;">
                        {{ session('debug_otp') }}
                    </strong>
                </div>
            @endif

            <!-- Success banner -->
            @if(session('success'))
                <div class="banner banner-success">
                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                        <polyline points="22 4 12 14.01 9 11.01"/>
                    </svg>

                    {{ session('success') }}
                </div>
            @endif

            <!-- Form header -->
            <div class="form-header">
                <div class="form-icon">
                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <rect x="5" y="11" width="14" height="10" rx="2" ry="2"/>
                        <path d="M8 11V7a4 4 0 0 1 8 0v4"/>
                    </svg>
                </div>

                <h2 class="form-heading">Enter your OTP</h2>
            </div>

            <p class="form-desc">
                We've sent a 6-digit one-time password to your email address.
                Enter it below to continue.
            </p>

            <!-- OTP verification form -->
            <form method="POST" action="{{ route('otp.verify') }}">
                @csrf

                <div class="field">
                    <label for="otp">One-Time Password</label>

                    <input
                        type="text"
                        id="otp"
                        name="otp"
                        class="otp-input"
                        placeholder="······"
                        maxlength="6"
                        inputmode="numeric"
                        autocomplete="one-time-code"
                        required
                        autofocus
                    >

                    @error('otp')
                        <p class="err">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="btn-submit">
                    Verify OTP
                </button>
            </form>

            <!-- OR divider -->
            <div class="or-row">
                <div class="or-line"></div>
                <span class="or-text">OR</span>
                <div class="or-line"></div>
            </div>

            <!-- Resend OTP -->
            <div class="resend-row">
                Didn't receive the code?&nbsp;

                <form
                    method="POST"
                    action="{{ route('otp.resend') }}"
                    style="display:inline;"
                >
                    @csrf
                    <button type="submit">Resend OTP</button>
                </form>
            </div>

        </div>

        <!-- Footer -->
        <p class="footer">
            © {{ date('Y') }} Opol Community College Library.
            All rights reserved.
        </p>

    </div>

</body>
</html>
