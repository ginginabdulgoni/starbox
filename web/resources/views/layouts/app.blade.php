<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'Starbox') }}</title>
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
        crossorigin="anonymous"
    >
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --sidebar-width: 260px;
            --sidebar-bg: linear-gradient(180deg, #0d1b3f, #0b3c72);
        }
        body {
            min-height: 100vh;
        }
        .app-shell {
            min-height: 100vh;
        }
        .app-sidebar {
            width: var(--sidebar-width);
            background: var(--sidebar-bg);
            color: #f8fafc;
            padding: 2rem 1.5rem;
        }
        .app-sidebar__brand {
            display: flex;
            align-items: center;
            gap: 0.85rem;
            margin-bottom: 2rem;
        }
        .app-sidebar__logo {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            background: rgba(255, 255, 255, 0.1);
            display: grid;
            place-items: center;
            overflow: hidden;
        }
        .app-sidebar__logo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .app-sidebar__logo--fallback {
            font-weight: 700;
            letter-spacing: 0.04em;
        }
        .app-sidebar__nav {
            list-style: none;
            padding-left: 0;
            margin: 0;
            display: flex;
            flex-direction: column;
            gap: 0.3rem;
        }
        .app-sidebar__section {
            text-transform: uppercase;
            font-size: 0.7rem;
            letter-spacing: 0.16em;
            opacity: 0.65;
            margin: 1.5rem 0 0.6rem;
        }
        .app-sidebar__link {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            padding: 0.55rem 0.85rem;
            border-radius: 0.75rem;
            color: inherit;
            text-decoration: none;
            font-weight: 500;
            transition: background 0.25s ease, color 0.25s ease;
        }
        .app-sidebar__link:hover,
        .app-sidebar__link.active {
            background: rgba(255, 255, 255, 0.15);
            color: #fff;
        }
        .app-sidebar__icon {
            width: 28px;
            height: 28px;
            border-radius: 0.5rem;
            background: rgba(255, 255, 255, 0.1);
            display: grid;
            place-items: center;
            font-size: 0.85rem;
        }
        .app-sidebar__footer {
            margin-top: auto;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            padding-top: 1.5rem;
        }
        .app-main {
            flex: 1;
            display: flex;
            flex-direction: column;
            background: #f5f7fb;
        }
        .app-topbar {
            background: #fff;
            padding: 1rem 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid rgba(15, 23, 42, 0.05);
        }
        .app-topbar__user {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .app-topbar__avatar {
            width: 36px;
            height: 36px;
            border-radius: 12px;
            background: #eef2ff;
            color: #1e293b;
            display: grid;
            place-items: center;
            font-weight: 700;
        }
        .app-topbar__user .dropdown-toggle::after {
            margin-left: 0.35rem;
        }
        .app-content {
            flex: 1;
            padding: 2rem;
        }
        @media (max-width: 992px) {
            .app-shell {
                flex-direction: column;
            }
            .app-sidebar {
                width: 100%;
                border-bottom-left-radius: 32px;
                border-bottom-right-radius: 32px;
            }
            .app-topbar {
                flex-direction: column;
                gap: 0.75rem;
                align-items: flex-start;
            }
            .app-content {
                padding: 1.5rem 1rem;
            }
        }
    </style>
</head>
<body class="bg-light">
    @auth
        @php
            $user = auth()->user();
            $appName = get_setting('app_name', config('app.name', 'StarBox'));
            $companyLogoPath = get_setting('logo', null);
            $companyLogoUrl = null;
            if ($companyLogoPath) {
                $trimmedLogo = ltrim($companyLogoPath, '/');
                if (\Illuminate\Support\Str::startsWith($trimmedLogo, ['http://', 'https://', '//', 'data:'])) {
                    $companyLogoUrl = $companyLogoPath;
                } elseif (\Illuminate\Support\Str::startsWith($trimmedLogo, 'storage/')) {
                    $companyLogoUrl = asset($trimmedLogo);
                } elseif (\Illuminate\Support\Facades\Storage::disk('public')->exists($trimmedLogo)) {
                    $companyLogoUrl = \Illuminate\Support\Facades\Storage::disk('public')->url($trimmedLogo);
                } elseif (file_exists(public_path($trimmedLogo))) {
                    $companyLogoUrl = asset($trimmedLogo);
                }
            }
            $primaryNav = [
                [
                    'label' => 'Dashboard',
                    'href' => route('dashboard'),
                    'icon' => '🏠',
                    'active' => request()->routeIs('dashboard'),
                ],
                [
                    'label' => 'Packages',
                    'href' => route('packages.index'),
                    'icon' => '📦',
                    'active' => request()->routeIs('packages.*'),
                ],
                [
                    'label' => 'Devices',
                    'href' => route('devices.index'),
                    'icon' => '💻',
                    'active' => request()->routeIs('devices.*'),
                ],
                [
                    'label' => 'Remox',
                    'href' => route('remox.index'),
                    'icon' => '🖥️',
                    'active' => request()->routeIs('remox.*'),
                ],
                [
                    'label' => 'MikroTik',
                    'href' => route('mikrotik.index'),
                    'icon' => '🌐',
                    'active' => request()->routeIs('mikrotik.*'),
                ],
            ];
            if ($user->wallet) {
                $primaryNav[] = [
                    'label' => 'Wallet Saya',
                    'href' => route('wallets.show', $user->wallet),
                    'icon' => '💳',
                    'active' => request()->routeIs('wallets.show'),
                ];
            }
            $adminNav = [];
            if ($user->role === 'admin') {
                $adminNav = [
                    [
                        'label' => 'Users',
                        'href' => route('users.index'),
                        'icon' => '👥',
                        'active' => request()->routeIs('users.*'),
                    ],
                    [
                        'label' => 'Services',
                        'href' => route('services.index'),
                        'icon' => '🧩',
                        'active' => request()->routeIs('services.*'),
                    ],
                    [
                        'label' => 'Integrations',
                        'href' => route('integrations.index'),
                        'icon' => '🔌',
                        'active' => request()->routeIs('integrations.*'),
                    ],
                    [
                        'label' => 'App Releases',
                        'href' => route('app-releases.index'),
                        'icon' => '🚀',
                        'active' => request()->routeIs('app-releases.*'),
                    ],
                    [
                        'label' => 'Settings',
                        'href' => route('settings.index'),
                        'icon' => '⚙️',
                        'active' => request()->routeIs('settings.index'),
                    ],
                    [
                        'label' => 'System Update',
                        'href' => route('system-update.index'),
                        'icon' => '🔄',
                        'active' => request()->routeIs('system-update.*'),
                    ],
                    [
                        'label' => 'Wallets',
                        'href' => route('wallets.index'),
                        'icon' => '🏦',
                        'active' => request()->routeIs('wallets.index'),
                    ],
                    [
                        'label' => 'Topup Accounts',
                        'href' => route('topup-accounts.index'),
                        'icon' => '🔁',
                        'active' => request()->routeIs('topup-accounts.*'),
                    ],
                ];
            }
        @endphp
        <div class="app-shell d-flex flex-column flex-lg-row">
            <aside class="app-sidebar d-flex flex-column">
                <div>
                    <div class="app-sidebar__brand">
                        <div class="app-sidebar__logo">
                            @if ($companyLogoUrl)
                                <img src="{{ $companyLogoUrl }}" alt="{{ $appName }} logo">
                            @else
                                <span class="app-sidebar__logo--fallback">{{ \Illuminate\Support\Str::of($appName)->substr(0, 2)->upper() }}</span>
                            @endif
                        </div>
                        <div>
                            <div class="fw-semibold">{{ $appName }}</div>
                            <small class="opacity-75">Control Center</small>
                        </div>
                    </div>
                    <p class="app-sidebar__section">Menu Utama</p>
                    <ul class="app-sidebar__nav">
                        @foreach ($primaryNav as $item)
                            <li>
                                <a href="{{ $item['href'] }}" class="app-sidebar__link {{ $item['active'] ? 'active' : '' }}">
                                    <span class="app-sidebar__icon">{{ $item['icon'] }}</span>
                                    <span>{{ $item['label'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    @if ($adminNav)
                        <p class="app-sidebar__section">Admin</p>
                        <ul class="app-sidebar__nav">
                            @foreach ($adminNav as $item)
                                <li>
                                    <a href="{{ $item['href'] }}" class="app-sidebar__link {{ $item['active'] ? 'active' : '' }}">
                                        <span class="app-sidebar__icon">{{ $item['icon'] }}</span>
                                        <span>{{ $item['label'] }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
                <div class="app-sidebar__footer">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <div class="app-sidebar__icon bg-white text-dark">{{ \Illuminate\Support\Str::of($user->name)->substr(0, 1)->upper() }}</div>
                        <div>
                            <div class="fw-semibold">{{ $user->name }}</div>
                            <small class="text-uppercase opacity-75">{{ $user->role }}</small>
                        </div>
                    </div>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-outline-light w-100 btn-sm">Logout</button>
                    </form>
                </div>
            </aside>
            <div class="app-main">
                <div class="app-topbar">
                    <div>
                        <h2 class="h5 mb-0 text-dark">Halo, {{ $user->name }}</h2>
                        <small class="text-muted">Kelola seluruh layanan Starbox dari satu tempat.</small>
                    </div>
                    <div class="dropdown app-topbar__user">
                        <button
                            class="btn btn-light border dropdown-toggle d-flex align-items-center gap-2"
                            type="button"
                            data-bs-toggle="dropdown"
                            aria-expanded="false"
                        >
                            <span class="app-topbar__avatar">{{ \Illuminate\Support\Str::of($user->name)->substr(0, 1)->upper() }}</span>
                            <div class="text-start">
                                <div class="fw-semibold text-dark">{{ $user->name }}</div>
                                <small class="text-muted text-uppercase">{{ $user->role }}</small>
                            </div>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="{{ route('profile.show') }}">Profile</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form action="{{ route('logout') }}" method="POST">
                                    @csrf
                                    <button class="dropdown-item text-danger" type="submit">Logout</button>
                                </form>
                            </li>
                        </ul>
                    </div>
                </div>
                <main class="app-content">
                    @yield('content')
                </main>
            </div>
        </div>
    @endauth

    @guest
        <nav class="navbar navbar-expand-lg bg-white border-bottom shadow-sm">
            <div class="container">
                <a class="navbar-brand" href="{{ route('landing') }}">{{ get_setting('app_name', config('app.name', 'Starbox')) }}</a>
                <div class="ms-auto d-flex gap-2">
                    <a class="btn btn-outline-primary btn-sm" href="{{ route('login') }}">Login</a>
                    <a class="btn btn-primary btn-sm" href="{{ route('register') }}">Register</a>
                </div>
            </div>
        </nav>
        <main class="py-4">
            @yield('content')
        </main>
    @endguest

    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
        crossorigin="anonymous"
    ></script>
    @stack('scripts')
</body>
</html>
