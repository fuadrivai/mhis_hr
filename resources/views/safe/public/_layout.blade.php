<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#147D6F">
    <title>@yield('page_title', 'MHIS S.A.F.E. | Feel Safe, Be Kind, and Talk to Us!')</title>
    <style>
        :root {
            color-scheme: light;
            --bg-top: #eef8f5;
            --bg-bottom: #fbf9f6;
            --surface: #ffffff;
            --surface-soft: #f7fbfa;
            --surface-warm: #fffaf3;
            --sage: #147d6f;
            --sage-dark: #0e5f54;
            --sage-soft: #e4f4f1;
            --maroon: #7d1935;
            --maroon-soft: #fceef2;
            --amber: #c96f16;
            --amber-soft: #fff4e5;
            --ink: #1e293b;
            --muted: #64748b;
            --border: #dce7e4;
            --shadow: 0 18px 45px rgba(20, 95, 84, 0.08);
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            background: radial-gradient(circle at top right, #e5f5f1 0%, transparent 45%),
                        radial-gradient(circle at top left, #fff5eb 0%, transparent 40%),
                        linear-gradient(180deg, var(--bg-top) 0%, var(--bg-bottom) 60%, #ffffff 100%);
            color: var(--ink);
            font-family: "Segoe UI", -apple-system, BlinkMacSystemFont, Roboto, Arial, sans-serif;
            line-height: 1.6;
        }

        .top-bar {
            height: 5px;
            background: linear-gradient(90deg, var(--sage) 0%, #34b3a0 50%, var(--maroon) 100%);
        }

        .shell {
            width: min(100% - 28px, 840px);
            margin: 22px auto 46px;
        }

        .nav-header {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 18px;
            padding: 12px 18px;
            border-radius: 18px;
            background: rgba(255, 255, 255, 0.92);
            border: 1px solid var(--border);
            box-shadow: 0 6px 20px rgba(15, 23, 42, 0.04);
            backdrop-filter: blur(8px);
        }

        .brand-wrap {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: inherit;
        }

        .brand-logo {
            height: 40px;
            width: auto;
            object-fit: contain;
        }

        .brand-title {
            font-weight: 800;
            font-size: 15px;
            color: var(--maroon);
            line-height: 1.2;
        }

        .brand-sub {
            font-size: 11.5px;
            color: var(--muted);
        }

        .nav-actions {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .pill-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 999px;
            border: 1px solid var(--border);
            background: #ffffff;
            color: var(--sage-dark);
            text-decoration: none;
            font-size: 12.5px;
            font-weight: 700;
            transition: all 0.15s ease;
        }

        .pill-link:hover {
            border-color: var(--sage);
            background: var(--sage-soft);
        }

        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 24px;
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        .footer-note {
            margin-top: 22px;
            text-align: center;
            font-size: 12px;
            color: var(--muted);
        }

        @media (max-width: 600px) {
            .shell { width: min(100% - 18px, 840px); margin: 14px auto 32px; }
            .nav-header { padding: 10px 14px; }
            .brand-logo { height: 34px; }
        }
    </style>
    @stack('styles')
</head>
<body>
    <div class="top-bar"></div>
    <main class="shell">
        <header class="nav-header">
            <a href="{{ route('safe.public.report') }}" class="brand-wrap">
                <img class="brand-logo" src="{{ asset('images/logo-mh.png') }}" alt="Mutiara Harapan Islamic School">
                <div>
                    <div class="brand-title">MHIS S.A.F.E.</div>
                    <div class="brand-sub">Safe &amp; Confidential Space</div>
                </div>
            </a>

            <div class="nav-actions">
                @if (!request()->routeIs('safe.public.track*'))
                    <a href="{{ route('safe.public.track') }}" class="pill-link">Track Report</a>
                @else
                    <a href="{{ route('safe.public.report') }}" class="pill-link">New Report</a>
                @endif
            </div>
        </header>

        @yield('content')

        <p class="footer-note">
            Mutiara Harapan Islamic School &middot; Confidentiality protected under SOP-MHIS/SEC-X-001
        </p>
    </main>

    @stack('scripts')
</body>
</html>
