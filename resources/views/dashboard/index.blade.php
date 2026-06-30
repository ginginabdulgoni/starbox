@extends('layouts.app')

@section('content')
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <h1 class="h3 fw-semibold mb-4">Starbox Dashboard</h1>

                @include('partials.free-access-announcement')

                @if (auth()->user()->role === 'admin')
                    <div class="row g-4 mb-4">
                        <div class="col-md-4">
                            <div class="card shadow-sm border-0 h-100">
                                <div class="card-body">
                                    <p class="text-muted text-uppercase small mb-1">Total Users</p>
                                    <p class="display-6 mb-1">{{ number_format($totalUsers ?? 0) }}</p>
                                    <div class="d-flex justify-content-between text-muted small">
                                        <span>Admin: {{ number_format($totalAdmins ?? 0) }}</span>
                                        <span>User: {{ number_format($totalMembers ?? 0) }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card shadow-sm border-0 h-100">
                                <div class="card-body">
                                    <p class="text-muted text-uppercase small mb-1">Devices</p>
                                    <p class="display-6 mb-1">{{ number_format($totalDevices ?? 0) }}</p>
                                    <div class="d-flex justify-content-between text-muted small">
                                        <span>Terdaftar: {{ number_format($devicesRegistered ?? 0) }}</span>
                                        <span>Anonim: {{ number_format($devicesAnonymous ?? 0) }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card shadow-sm border-0 h-100">
                                <div class="card-body">
                                    <p class="text-muted text-uppercase small mb-1">Status Akun</p>
                                    @php
                                        $totalSubscriptionAccounts = ($runningAccounts ?? 0) + ($expiredAccounts ?? 0);
                                    @endphp
                                    <p class="display-6 mb-1">{{ number_format($totalSubscriptionAccounts) }}</p>
                                    <div class="d-flex justify-content-between text-muted small">
                                        <span>Berjalan: {{ number_format($runningAccounts ?? 0) }}</span>
                                        <span>Expired: {{ number_format($expiredAccounts ?? 0) }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Device growth chart --}}
                    <div class="card shadow-sm border-0 mb-4">
                        <div class="card-header bg-white">
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <h2 class="h6 mb-0 me-auto">Pertumbuhan Device</h2>
                                <span class="badge bg-primary">{{ number_format($totalDevices ?? 0) }} total</span>
                            </div>
                            {{-- Filter bar --}}
                            <div class="d-flex flex-wrap align-items-end gap-2 mt-2" id="growthFilters">
                                {{-- Quick filters --}}
                                <div class="btn-group btn-group-sm" role="group">
                                    <button type="button" class="btn btn-primary growth-quick" data-mode="30days">30 Hari</button>
                                    <button type="button" class="btn btn-outline-primary growth-quick" data-mode="this_month">Bulan Ini</button>
                                    <button type="button" class="btn btn-outline-primary growth-quick" data-mode="this_year">Tahun Ini</button>
                                </div>

                                {{-- Month/year picker --}}
                                <div class="d-flex gap-1 align-items-center">
                                    <select class="form-select form-select-sm" id="growthMonth" style="width:auto">
                                        @foreach(range(1,12) as $m)
                                            <option value="{{ $m }}" {{ $m == now()->month ? 'selected' : '' }}>
                                                {{ \Carbon\Carbon::create(null, $m)->isoFormat('MMMM') }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <select class="form-select form-select-sm" id="growthYear" style="width:auto">
                                        @foreach(range(now()->year, now()->year - 4) as $y)
                                            <option value="{{ $y }}">{{ $y }}</option>
                                        @endforeach
                                    </select>
                                    <button class="btn btn-sm btn-outline-secondary" id="growthMonthYearBtn">Tampilkan</button>
                                </div>

                                {{-- Range picker --}}
                                <div class="d-flex gap-1 align-items-center">
                                    <input type="date" class="form-control form-control-sm" id="growthFrom"
                                        value="{{ now()->subDays(29)->format('Y-m-d') }}" style="width:auto">
                                    <span class="text-muted small">–</span>
                                    <input type="date" class="form-control form-control-sm" id="growthTo"
                                        value="{{ now()->format('Y-m-d') }}" style="width:auto">
                                    <button class="btn btn-sm btn-outline-secondary" id="growthRangeBtn">Tampilkan</button>
                                </div>
                            </div>
                            <p class="text-muted small mb-0 mt-1" id="growthTitle">30 Hari Terakhir</p>
                        </div>
                        <div class="card-body position-relative" style="min-height:180px">
                            <div id="growthSpinner" class="position-absolute top-50 start-50 translate-middle d-none">
                                <div class="spinner-border spinner-border-sm text-primary"></div>
                            </div>
                            <canvas id="deviceGrowthChart" height="90"></canvas>
                        </div>
                    </div>

                    <div class="card shadow-sm">
                        <div class="card-header bg-white">
                            <h2 class="h6 mb-0">Package Usage</h2>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table mb-0">
                                    <thead>
                                        <tr>
                                            <th>Package</th>
                                            <th>Price</th>
                                            <th>Device limit</th>
                                            <th>Users</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($packageStats ?? [] as $package)
                                            <tr>
                                            <td>{{ $package->name }}</td>
                                            <td>{{ $package->price_display ?? ('Rp'.number_format($package->price, 0, ',', '.')) }}</td>
                                            <td>
                                                @if ($package->is_device_limit_unlimited)
                                                    Unlimited
                                                @elseif(! is_null($package->device_limit))
                                                    {{ $package->device_limit }} devices
                                                @else
                                                    —
                                                @endif
                                            </td>
                                            <td>{{ $package->users_count }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="text-center text-muted py-4">No packages configured.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="card shadow-sm border-0">
                        <div class="card-body">
                            <p class="text-muted text-uppercase small mb-1">My Package</p>
                            <h2 class="h4">{{ $plan->name ?? 'No plan' }}</h2>
                            <p class="text-muted mb-3">
                                {{ $plan?->price_display ?? ($plan ? 'Rp'.number_format($plan->price, 0, ',', '.') : 'Upgrade your plan to unlock more devices.') }}
                            </p>
                            <dl class="row mb-0 gy-2">
                                <dt class="col-sm-4 text-muted">Device limit</dt>
                                <dd class="col-sm-8">
                                    @if ($plan?->is_device_limit_unlimited)
                                        Unlimited
                                    @elseif(! is_null($plan?->device_limit))
                                        {{ $plan->device_limit }} devices
                                    @else
                                        —
                                    @endif
                                </dd>
                                <dt class="col-sm-4 text-muted">Expires</dt>
                                <dd class="col-sm-8">
                                    {{ $expiresAt ? $expiresAt->diffForHumans() . ' (' . $expiresAt->format('d M Y') . ')' : '—' }}
                                </dd>
                            </dl>
                        </div>
                    </div>
                    @if ($plan)
                        @php
                            $planPrice = $plan->price ?? 0;
                            $needsBalance = $planPrice > 0;
                            $currentBalance = $wallet?->balance ?? 0;
                            $hasEnoughBalance = $wallet && $currentBalance >= $planPrice;
                            $isFreePlan = $planPrice <= 0;
                            $expiresAtValue = $expiresAt ?? null;
                            $canRenewFreePlan = ! $isFreePlan || ! $expiresAtValue || $expiresAtValue->isPast() || $expiresAtValue->lte(now()->addDays(2));
                        @endphp
                        <div class="card shadow-sm border-0 mt-4">
                            <div class="card-body">
                                <h2 class="h6 text-uppercase text-muted mb-3">Kelola Paket</h2>
                                <div class="d-flex flex-column flex-md-row gap-3">
                                    <form action="{{ route('packages.renew', $plan) }}" method="POST" class="flex-fill">
                                        @csrf
                                        <button
                                            type="submit"
                                            class="btn btn-primary w-100"
                                            @disabled(($needsBalance && ! $hasEnoughBalance) || ! $canRenewFreePlan)
                                        >
                                            Perpanjang paket
                                        </button>
                                    </form>
                                    <a href="{{ route('packages.index') }}" class="btn btn-outline-primary flex-fill">
                                        Ganti paket
                                    </a>
                                </div>
                                <p class="text-muted small mt-3 mb-0">
                                    Saldo dompet: <strong>Rp{{ number_format($currentBalance, 0, ',', '.') }}</strong>
                                    @if ($needsBalance)
                                        &middot; Biaya perpanjang: {{ $plan->price_display ?? 'Rp'.number_format($planPrice, 0, ',', '.') }}
                                    @endif
                                </p>
                                @if (! $wallet)
                                    <p class="text-danger small mb-0">Dompet belum tersedia, hubungi admin.</p>
                                @elseif ($needsBalance && ! $hasEnoughBalance)
                                    <p class="text-danger small mb-0">Saldo tidak mencukupi untuk perpanjang paket. Silakan top up terlebih dahulu.</p>
                                @endif
                                @if (! $canRenewFreePlan)
                                    <p class="text-danger small mb-0">Paket gratis hanya bisa diperpanjang maksimal 2 hari sebelum masa aktif berakhir.</p>
                                @endif
                            </div>
                        </div>
                    @endif
                    <div class="card shadow-sm border-0 mt-4">
                        <div class="card-body d-flex flex-column flex-md-row align-items-md-center justify-content-between">
                            <div>
                                <p class="text-muted text-uppercase small mb-1">Wallet balance</p>
                                <h2 class="h4 mb-0">Rp{{ number_format($wallet->balance ?? 0, 0, ',', '.') }}</h2>
                                <p class="text-muted mb-0">Points: {{ number_format($wallet->points ?? 0) }}</p>
                            </div>
                            @if ($wallet)
                                <a href="{{ route('wallets.show', $wallet) }}" class="btn btn-outline-primary mt-3 mt-md-0">Manage wallet</a>
                            @endif
                        </div>
                    </div>
                @endif

                <div id="dashboard-root" class="mt-4"></div>
            </div>
        </div>
    </div>

    @if (auth()->user()->role === 'admin')
        @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"></script>
        <script>
        (function () {
            const GROWTH_URL = '{{ route('dashboard.device-growth') }}';
            const CSRF       = '{{ csrf_token() }}';

            const ctx = document.getElementById('deviceGrowthChart');
            if (!ctx) return;

            // ── Initial data from server (avoids first AJAX round-trip) ───
            let initialLabels = @json($growthLabels ?? []);
            let initialData   = @json($growthData ?? []);

            let chart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: initialLabels,
                    datasets: [{
                        label: 'Device baru',
                        data: initialData,
                        backgroundColor: 'rgba(13, 110, 253, 0.15)',
                        borderColor: 'rgba(13, 110, 253, 0.8)',
                        borderWidth: 1.5,
                        borderRadius: 4,
                        fill: true,
                    }],
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: (c) => ` ${c.parsed.y} device baru`,
                            },
                        },
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { stepSize: 1, precision: 0 },
                        },
                    },
                },
            });

            const spinner   = document.getElementById('growthSpinner');
            const titleEl   = document.getElementById('growthTitle');
            const quickBtns = document.querySelectorAll('.growth-quick');

            function setActiveQuick(mode) {
                quickBtns.forEach(b => {
                    const isActive = b.dataset.mode === mode;
                    b.classList.toggle('btn-primary', isActive);
                    b.classList.toggle('btn-outline-primary', !isActive);
                });
            }

            async function fetchGrowth(params) {
                spinner.classList.remove('d-none');
                try {
                    const url = new URL(GROWTH_URL, location.origin);
                    Object.entries(params).forEach(([k, v]) => url.searchParams.set(k, v));
                    const res  = await fetch(url, { headers: { 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' } });
                    const json = await res.json();

                    chart.data.labels = json.labels;
                    chart.data.datasets[0].data = json.data;
                    chart.update();

                    if (titleEl) titleEl.textContent = json.title ?? '';
                } catch (e) {
                    console.error('Growth fetch error:', e);
                } finally {
                    spinner.classList.add('d-none');
                }
            }

            // ── Quick filter buttons ──────────────────────────────────────
            quickBtns.forEach(btn => {
                btn.addEventListener('click', () => {
                    const mode = btn.dataset.mode;
                    setActiveQuick(mode);
                    const params = { mode };
                    if (mode === 'this_year') {
                        params.year = document.getElementById('growthYear').value;
                    }
                    fetchGrowth(params);
                });
            });

            // ── Month/year picker ────────────────────────────────────────
            document.getElementById('growthMonthYearBtn')?.addEventListener('click', () => {
                setActiveQuick(null);
                fetchGrowth({
                    mode:  'month_year',
                    month: document.getElementById('growthMonth').value,
                    year:  document.getElementById('growthYear').value,
                });
            });

            // ── Range picker ─────────────────────────────────────────────
            document.getElementById('growthRangeBtn')?.addEventListener('click', () => {
                setActiveQuick(null);
                fetchGrowth({
                    mode: 'range',
                    from: document.getElementById('growthFrom').value,
                    to:   document.getElementById('growthTo').value,
                });
            });
        })();
        </script>
        @endpush
    @endif
@endsection
