<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('app.name') }} - {{ $pageTitle ?? 'Dashboard' }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #111827;
            --primary-soft: #1f2937;
            --bg: #f8fafc;
            --surface: #ffffff;
            --border: #e5e7eb;
            --text: #111827;
            --muted: #6b7280;
            --radius-xl: 1.5rem;
            --shadow-sm: 0 8px 24px rgba(17, 24, 39, 0.04);
            --shadow-md: 0 18px 45px rgba(17, 24, 39, 0.08);
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: var(--bg);
            color: var(--text);
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }

        a {
            text-decoration: none;
        }

        .site-header {
            position: sticky;
            top: 0;
            z-index: 1000;
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(229, 231, 235, 0.85);
        }

        .site-header .container-fluid {
            max-width: 1360px;
        }

        .brand-mark {
            width: 2.25rem;
            height: 2.25rem;
            border-radius: 0.85rem;
            background: var(--primary);
            color: #fff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.95rem;
            box-shadow: var(--shadow-sm);
        }

        .brand-name {
            font-size: 1.05rem;
            font-weight: 700;
            color: var(--text);
            letter-spacing: -0.02em;
        }

        .nav-center {
            gap: 1.15rem;
        }

        .nav-link-custom,
        .dropdown-toggle-custom {
            position: relative;
            color: #374151;
            font-size: 0.95rem;
            font-weight: 500;
            padding: 0.2rem 0;
            border: 0;
            background: transparent;
            border-radius: 0;
            transition: color 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
        }

        .nav-link-custom::after,
        .dropdown-toggle-custom::after {
            content: "";
            position: absolute;
            left: 0;
            bottom: -0.35rem;
            width: 0;
            height: 2px;
            background: var(--primary);
            transition: width 0.2s ease;
        }

        .nav-link-custom:hover,
        .dropdown-toggle-custom:hover {
            color: var(--primary);
        }

        .nav-link-custom:hover::after,
        .dropdown-toggle-custom:hover::after {
            width: 100%;
        }

        .dropdown-toggle-custom {
            box-shadow: none !important;
        }

        .dropdown-toggle-custom[aria-expanded="true"] {
            color: var(--primary);
        }

        .dropdown-menu-custom {
            border: 1px solid var(--border);
            border-radius: 1rem;
            box-shadow: var(--shadow-md);
            padding: 0.75rem;
            min-width: 280px;
        }

        .dropdown-menu-custom .dropdown-item {
            border-radius: 0.85rem;
            padding: 0.7rem 0.9rem;
            font-size: 0.94rem;
        }

        .dropdown-menu-custom .dropdown-item:hover {
            background: #f3f4f6;
        }

        .btn-primary-custom {
            background: var(--primary);
            border: 1px solid var(--primary);
            color: #fff;
            border-radius: 999px;
            padding: 0.82rem 1.2rem;
            font-weight: 600;
            transition: all 0.2s ease;
        }

        .btn-primary-custom:hover {
            background: var(--primary-soft);
            border-color: var(--primary-soft);
            color: #fff;
        }

        .btn-ghost-custom {
            background: #fff;
            border: 1px solid var(--border);
            color: var(--text);
            border-radius: 999px;
            padding: 0.82rem 1.2rem;
            font-weight: 600;
            transition: all 0.2s ease;
        }

        .btn-ghost-custom:hover {
            background: #f9fafb;
            color: var(--text);
        }

        .page-shell {
            max-width: 1360px;
            margin: 0 auto;
            padding: 2rem 1.25rem 4rem;
        }

        .section-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-sm);
        }

        .page-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 1.25rem;
            padding: 1.5rem;
            box-shadow: var(--shadow-sm);
        }

        .section-heading {
            font-size: 0.82rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #6b7280;
            margin-bottom: 0.85rem;
        }

        .footer-bar {
            border-top: 1px solid var(--border);
            color: var(--muted);
            font-size: 0.92rem;
        }

        @media (max-width: 1199.98px) {
            .nav-center {
                display: none !important;
            }
        }

        @media (max-width: 991.98px) {
            .header-actions {
                display: none !important;
            }

            .page-shell {
                padding: 1.5rem 1rem 3rem;
            }
        }
    </style>
</head>
<body>
    <header class="site-header">
        <div class="container-fluid px-3 px-lg-4">
            <div class="d-flex align-items-center justify-content-between py-3">
                <div class="d-flex align-items-center gap-3">
                    <a href="{{ route('dashboard') }}" class="d-flex align-items-center gap-2">
                        <span class="brand-mark">OQ</span>
                        <span class="brand-name">OfficeIQ Pro</span>
                    </a>
                </div>

                <nav class="nav-center d-none d-xl-flex align-items-center">
                    <div class="dropdown">
                        <button class="btn dropdown-toggle dropdown-toggle-custom" data-bs-toggle="dropdown" aria-expanded="false">
                            All Tools
                        </button>
                        <ul class="dropdown-menu dropdown-menu-custom">
                            <li><a class="dropdown-item" href="{{ route('letters.create') }}">Create letter</a></li>
                            <li><a class="dropdown-item" href="{{ route('letters.index') }}">All letters</a></li>
                            <li><a class="dropdown-item" href="#">Fill & sign PDF</a></li>
                            <li><a class="dropdown-item" href="#">Edit PDF</a></li>
                            <li><a class="dropdown-item" href="#">Merge PDF</a></li>
                            <li><a class="dropdown-item" href="#">Crop PDF</a></li>
                            <li><a class="dropdown-item" href="#">Compress PDF</a></li>
                            <li><a class="dropdown-item" href="#">Delete pages</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="{{ route('assets.index') }}">Assets</a></li>
                            <li><a class="dropdown-item" href="{{ route('users.index') }}">Users</a></li>
                            <li><a class="dropdown-item" href="{{ route('settings.index') }}">Settings</a></li>
                        </ul>
                    </div>

                    <a href="{{ route('letters.create') }}" class="nav-link-custom">Create letter</a>
                    <a href="#" class="nav-link-custom">Fill & sign PDF</a>
                    <a href="#" class="nav-link-custom">Edit PDF</a>
                    <a href="#" class="nav-link-custom">Merge PDF</a>
                    <a href="#" class="nav-link-custom">Crop PDF</a>
                    <a href="#" class="nav-link-custom">Compress PDF</a>
                    <a href="#" class="nav-link-custom">Delete pages</a>
                </nav>

                <div class="header-actions d-flex align-items-center gap-3">
                    <a href="#" class="nav-link-custom">Pricing</a>
                    <a href="#" class="btn btn-primary-custom">Login</a>
                </div>
            </div>
        </div>
    </header>

    <main class="page-shell">
        @yield('content')
    </main>

    <footer class="footer-bar py-4">
        <div class="container-fluid px-3 px-lg-4" style="max-width: 1360px;">
            <div class="d-flex flex-column flex-md-row justify-content-between gap-2">
                <span>OfficeIQ Pro helps teams create, edit and manage business letters and PDF workflows.</span>
                <span>Built for room to grow.</span>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>