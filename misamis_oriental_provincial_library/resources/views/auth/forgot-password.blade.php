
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
    <title>Forgot Password | Provincial Library</title>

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

        /* Logo area */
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

        /* Top accent */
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

        /* Icon and heading row */
        .form-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 10px;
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

        /* Session status */
        .status-msg {
            font-size: 0.82rem;
            color: var(--green-mid);
            background: var(--green-light);
            border: 1px solid var(--border);
            border-radius: 9px;
            padding: 10px 14px;
            margin-bottom: 18px;
            font-weight: 600;
        }

        /* Labels */
        label {
            display: block;
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--green-deep);
            margin-bottom: 6px;
            letter-spacing: 0.03em;
            text-transform: uppercase;
        }

        /* Email input */
        input[type="email"] {
            width: 100%;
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

        input[type="email"]:focus {
            border-color: var(--green-mid);
            background: #fff;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }

        input::placeholder {
            color: #94A3B8;
        }

        .field {
            margin-bottom: 20px;
        }

        /* Validation error */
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

        /* Back to login */
        .back-link {
            text-align: center;
            font-size: 0.83rem;
            color: var(--muted);
        }

        .back-link a {
            color: var(--green-mid);
            font-weight: 700;
            text-decoration: none;
            transition: color 0.18s;
        }

        .back-link a:hover {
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

            <h1 class="logo-title">Reset Password</h1>
            <p class="logo-sub">Opol Community College Library</p>
        </div>

        <!-- Form box -->
        <div class="form-box">

            <!-- Session status -->
            @if (session('status'))
                <div class="status-msg">{{ session('status') }}</div>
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
                        <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
                        <polyline points="22,6 12,13 2,6"/>
                    </svg>
                </div>

                <h2 class="form-heading">Forgot your password?</h2>
            </div>

            <!-- Description -->
            <p class="form-desc">
                No problem. Enter your email address below and we'll send you a one-time password (OTP) to reset your account.
            </p>

            <!-- Forgot password form -->
            <form method="POST" action="{{ route('password.email') }}">
                @csrf

                <div class="field">
                    <label for="email">Email Address</label>

                    <input
                        type="email"
                        id="email"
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

                <!-- Send OTP -->
                <button type="submit" class="btn-submit">
                    Send OTP
                </button>

                <!-- OR divider -->
                <div class="or-row">
                    <div class="or-line"></div>
                    <span class="or-text">OR</span>
                    <div class="or-line"></div>
                </div>

                <!-- Back to login -->
                <p class="back-link">
                    Remember your password?
                    <a href="{{ route('login') }}">Back to login</a>
                </p>

            </form>
        </div>

        <!-- Footer -->
        <p class="footer">
            © {{ date('Y') }} Opol Community College Library.
            All rights reserved.
        </p>

    </div>

</body>
</html>
