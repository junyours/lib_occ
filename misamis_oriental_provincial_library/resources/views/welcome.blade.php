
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
    <title>Library System | Misamis Oriental Provincial Library</title>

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
            overflow: hidden;
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--cream);
            color: var(--charcoal);
        }

        .page {
            width: 100vw;
            height: 100vh;
            display: flex;
            flex-direction: column;
            position: relative;
            overflow: hidden;
            background: linear-gradient(
                118deg,
                var(--cream) 0%,
                var(--cream) 48%,
                #EAF2FF 48%,
                #EAF2FF 100%
            );
        }

        .blob {
            position: absolute;
            border-radius: 50%;
            filter: blur(80px);
            pointer-events: none;
            z-index: 0;
        }

        .blob-1 {
            width: 420px;
            height: 420px;
            background: #93C5FD;
            opacity: 0.30;
            top: -140px;
            right: 80px;
        }

        .blob-2 {
            width: 260px;
            height: 260px;
            background: #60A5FA;
            opacity: 0.18;
            bottom: 20px;
            left: -50px;
        }

        .blob-3 {
            width: 180px;
            height: 180px;
            background: #BFDBFE;
            opacity: 0.25;
            bottom: 60px;
            right: 140px;
        }

        .wave {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            z-index: 0;
            line-height: 0;
            pointer-events: none;
        }

        .dots {
            position: absolute;
            width: 80px;
            height: 110px;
            background-image: radial-gradient(
                circle,
                #2563EB 1.1px,
                transparent 1.1px
            );
            background-size: 13px 13px;
            opacity: 0.13;
            z-index: 0;
            pointer-events: none;
        }

        /* ── NAVBAR ── */

        .navbar {
            position: relative;
            z-index: 50;
            background: rgba(248, 250, 255, 0.92);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--border);
            flex-shrink: 0;
        }

        .nav-inner {
            max-width: 1280px;
            margin: 0 auto;
            padding: 12px 40px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 14px;
            text-decoration: none;
        }

        .brand-logo {
            width: 62px;
            height: 62px;
            border-radius: 16px;
            background: var(--cream);
            border: 1.5px solid var(--border);
            box-shadow: 0 3px 12px rgba(18, 59, 112, 0.11);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 5px;
            flex-shrink: 0;
        }

        .brand-logo img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .brand-text strong {
            display: block;
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--green-deep);
            line-height: 1.2;
        }

        .brand-text span {
            font-size: 0.88rem;
            color: var(--muted);
            font-weight: 500;
        }

        .nav-btns {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .btn-login {
            padding: 10px 28px;
            border-radius: 11px;
            border: 1.5px solid var(--border);
            color: var(--green-deep);
            font-size: 0.95rem;
            font-weight: 600;
            background: var(--cream);
            text-decoration: none;
            transition: border-color 0.2s, color 0.2s;
        }

        .btn-login:hover {
            border-color: var(--green-mid);
            color: var(--green-mid);
        }

        .btn-register {
            padding: 10px 28px;
            border-radius: 11px;
            background: var(--green-deep);
            color: #fff;
            font-size: 0.95rem;
            font-weight: 600;
            text-decoration: none;
            box-shadow: 0 3px 10px rgba(18, 59, 112, 0.26);
            transition: background 0.2s;
        }

        .btn-register:hover {
            background: #0B2B50;
        }

        /* ── HERO ── */

        .hero {
            flex: 1;
            min-height: 0;
            position: relative;
            z-index: 10;
            max-width: 1280px;
            width: 100%;
            margin: 0 auto;
            padding: 0 40px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 56px;
            align-items: center;
        }

        /* ── LEFT ── */

        .tag {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: var(--green-light);
            color: var(--green-mid);
            font-size: 0.82rem;
            font-weight: 700;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            padding: 6px 16px;
            border-radius: 99px;
            border: 1px solid var(--border);
            margin-bottom: 18px;
        }

        .tag-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: var(--green-bright);
            flex-shrink: 0;
        }

        .headline {
            font-family: 'DM Serif Display', serif;
            font-size: clamp(2.6rem, 4.2vw, 4rem);
            line-height: 1.06;
            color: var(--green-deep);
        }

        .headline em {
            font-style: italic;
            color: var(--green-mid);
        }

        .divider {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 20px 0;
        }

        .divider-line {
            height: 2px;
            width: 42px;
            background: var(--green-bright);
            border-radius: 99px;
        }

        .divider-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: var(--green-mid);
        }

        .hero-desc {
            font-size: 1.08rem;
            color: var(--muted);
            line-height: 1.8;
            max-width: 420px;
        }

        .cta-row {
            display: flex;
            gap: 14px;
            flex-wrap: wrap;
            margin-top: 28px;
        }

        .cta-primary {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            padding: 13px 28px;
            border-radius: 12px;
            background: var(--green-mid);
            color: #fff;
            font-weight: 700;
            font-size: 1rem;
            text-decoration: none;
            box-shadow: 0 5px 18px rgba(37, 99, 235, 0.28);
            transition: background 0.2s, transform 0.15s;
        }

        .cta-primary:hover {
            background: var(--green-deep);
            transform: translateY(-2px);
        }

        .cta-secondary {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            padding: 13px 28px;
            border-radius: 12px;
            background: transparent;
            color: var(--green-deep);
            font-weight: 700;
            font-size: 1rem;
            text-decoration: none;
            border: 2px solid var(--border);
            transition: border-color 0.2s, background 0.2s, transform 0.15s;
        }

        .cta-secondary:hover {
            border-color: var(--green-mid);
            background: var(--green-pale);
            transform: translateY(-2px);
        }

        /* STATS */

        .stats {
            display: flex;
            gap: 0;
            margin-top: 32px;
            padding-top: 26px;
            border-top: 1px solid var(--border);
        }

        .stat {
            flex: 1;
            padding-right: 24px;
            border-right: 1px solid var(--border);
            margin-right: 24px;
        }

        .stat:last-child {
            border-right: none;
            margin-right: 0;
            padding-right: 0;
        }

        .stat-num {
            font-family: 'DM Serif Display', serif;
            font-size: 2rem;
            color: var(--green-deep);
            line-height: 1;
        }

        .stat-label {
            font-size: 0.82rem;
            color: var(--muted);
            margin-top: 5px;
            font-weight: 500;
        }

        /* ── RIGHT ── */

        .hero-right {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .img-frame {
            position: relative;
            border-radius: 28px;
            overflow: hidden;
            width: 100%;
            max-width: 500px;
            box-shadow:
                0 20px 56px rgba(18, 59, 112, 0.15),
                0 4px 16px rgba(0, 0, 0, 0.07);
        }

        .img-frame::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(
                90deg,
                var(--green-deep),
                var(--green-bright)
            );
            z-index: 2;
        }

        .img-frame img {
            width: 100%;
            height: calc(100vh - 180px);
            max-height: 440px;
            object-fit: cover;
            display: block;
        }

        .img-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(
                to top,
                rgba(18, 59, 112, 0.28) 0%,
                transparent 50%
            );
        }

        .seal {
            position: absolute;
            bottom: -28px;
            right: -24px;
            width: 160px;
            height: 160px;
            border-radius: 50%;
            background: var(--cream);
            border: 4px solid var(--green-light);
            box-shadow: 0 10px 36px rgba(18, 59, 112, 0.18);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 10px;
            z-index: 10;
        }

        .seal img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            border-radius: 50%;
        }

        /* ── ANIMATIONS ── */

        @keyframes fadeUp {
            from {
                opacity: 0;
                transform: translateY(22px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeLeft {
            from {
                opacity: 0;
                transform: translateX(30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .fu {
            animation: fadeUp 0.60s ease both;
        }

        .fl {
            animation: fadeLeft 0.65s ease both;
        }

        .d1 { animation-delay: 0.04s; }
        .d2 { animation-delay: 0.16s; }
        .d3 { animation-delay: 0.28s; }
        .d4 { animation-delay: 0.40s; }
        .d5 { animation-delay: 0.52s; }
        .d6 { animation-delay: 0.64s; }

    </style>
</head>

<body>

<div class="page">

    <div class="blob blob-1"></div>
    <div class="blob blob-2"></div>
    <div class="blob blob-3"></div>

    <div class="dots" style="left:14px; top:42%;"></div>
    <div class="dots" style="right:14px; top:28%;"></div>

    <div class="wave">
        <svg
            viewBox="0 0 1440 90"
            xmlns="http://www.w3.org/2000/svg"
            preserveAspectRatio="none"
            style="display:block; height:90px;"
        >
            <path
                d="M0,55 C320,90 640,20 960,58 C1120,76 1300,40 1440,55 L1440,90 L0,90Z"
                fill="#BFDBFE"
                opacity="0.50"
            />

            <path
                d="M0,72 C400,48 800,90 1200,65 C1320,57 1400,78 1440,72 L1440,90 L0,90Z"
                fill="#DBEAFE"
                opacity="0.40"
            />
        </svg>
    </div>

    <!-- ══ NAVBAR ══ -->

    <nav class="navbar">
        <div class="nav-inner">

            <a href="#" class="brand">

                <div class="brand-logo">
                    <img src="{{ $globalLogo }}" alt="Library Logo">
                </div>

                <div class="brand-text">
                    <strong>Opol Community College</strong>
                    <span>OCC Library</span>
                </div>

            </a>

            <div class="nav-btns">
                <a href="{{ route('login') }}" class="btn-login">Log in</a>
                <a href="{{ route('register') }}" class="btn-register">Register</a>
            </div>

        </div>
    </nav>

    <!-- ══ HERO ══ -->

    <div class="hero">

        <!-- LEFT -->

        <div>

            <div class="tag fu d1">
                <span class="tag-dot"></span>
                Est. 2012 · Opol Community College
            </div>

            <h1 class="headline fu d2">
                Opol Community<br>
                <em>College</em><br>
                Library
            </h1>

            <div class="divider fu d3">
                <div class="divider-line"></div>
                <div class="divider-dot"></div>
            </div>

            <p class="hero-desc fu d3">
                Empowering communities by providing accessible knowledge, learning resources, and modern library services.
            </p>

            <!-- <a href="https://www.facebook.com/MisamisOrientalProvicialLibrary" -->

            <div class="cta-row fu d4">

                <a
                    href="https://www.facebook.com/profile.php?id=100057022617130"
                    target="_blank"
                    class="cta-primary"
                >
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>
                    </svg>

                    Visit Us

                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <path d="M5 12h14M12 5l7 7-7 7"/>
                    </svg>
                </a>

                <a
                    href="https://www.misamisoriental.gov.ph/library-office/"
                    target="_blank"
                    class="cta-secondary"
                >
                    <svg
                        width="18"
                        height="18"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2.2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/>
                        <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
                    </svg>

                    Learn More

                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <path d="M5 12h14M12 5l7 7-7 7"/>
                    </svg>
                </a>

            </div>

            <div class="stats fu d5">

                <div class="stat">
                    <p class="stat-num">4962</p>
                    <p class="stat-label">Books &amp; Resources</p>
                </div>

                <div class="stat">
                    <p class="stat-num">Est. 2012</p>
                    <p class="stat-label">Years of Service</p>
                </div>

                <div class="stat">
                    <p class="stat-num">Free</p>
                    <p class="stat-label">Open to All OCC Student</p>
                </div>

            </div>

        </div>

        <!-- RIGHT -->

        <div class="hero-right fl d1">

            <div class="dots" style="top:-16px; left:-14px; position:absolute;"></div>
            <div class="dots" style="bottom:-16px; right:-14px; position:absolute;"></div>

            <div class="img-frame">

                <img
                    src="{{ asset('storage/images/oc.jpg') }}"
                    alt="Misamis Oriental Provincial Library Building"
                >

                <div class="img-overlay"></div>

            </div>

            <div class="seal">
                <img src="{{ $globalLogo }}" alt="Official Seal">
            </div>

        </div>

    </div>

</div>
</body>
</html>
