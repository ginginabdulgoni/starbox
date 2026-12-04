@extends('layouts.app')

@section('content')
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h1 class="h4 fw-semibold mb-0">{{ $package->name }}</h1>
                    @if (auth()->user()?->role === 'admin')
                        <div class="d-flex gap-2">
                            <a href="{{ route('packages.edit', $package) }}" class="btn btn-outline-secondary btn-sm">Edit</a>
                            <form action="{{ route('packages.destroy', $package) }}" method="POST" onsubmit="return confirm('Delete this package?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                            </form>
                        </div>
                    @endif
                </div>

                @if (session('status'))
                    <div class="alert alert-success">{{ session('status') }}</div>
                @endif
                @if ($errors->any())
                    <div class="alert alert-danger">{{ $errors->first() }}</div>
                @endif

                @include('partials.free-access-announcement')

                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <p class="text-muted mb-2">{{ $package->description }}</p>
                        <div class="d-flex flex-column flex-md-row gap-3">
                            <span class="badge text-bg-primary">
                                {{ $package->price_display ?? ('Rp'.number_format($package->price, 0, ',', '.')) }}
                            </span>
                            <span class="badge text-bg-secondary">
                                {{ $package->is_device_limit_unlimited ? 'Unlimited devices' : $package->device_limit . ' devices' }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <h2 class="h6 mb-0">Plan details</h2>
                    </div>
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Billing cycle</span>
                            <span class="text-muted text-capitalize">{{ $package->billing_cycle }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Billing interval</span>
                            <span class="text-muted">{{ $package->billing_interval ?? 1 }} month(s)</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Device allowance</span>
                            <span class="text-muted">
                                {{ $package->is_device_limit_unlimited ? 'Unlimited devices' : $package->device_limit . ' devices' }}
                            </span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span>WhatsApp gateway device limit</span>
                            <span class="text-muted">{{ $package->limit_device_wa_gateway ?? '—' }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Auto reply limit</span>
                            <span class="text-muted">{{ $package->limit_auto_reply ?? '—' }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Broadcast per day limit</span>
                            <span class="text-muted">{{ $package->limit_broadcast_day ?? '—' }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Status</span>
                            <span class="{{ $package->is_active ? 'text-success' : 'text-muted' }}">
                                {{ $package->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Private service URL allowed</span>
                            <span class="text-muted">
                                {{ $package->allows_private_service ? 'Yes' : 'No' }}
                            </span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Android emulator</span>
                            <span class="text-muted">
                                {{ $package->allows_android_emulator ? 'Allowed' : 'Not allowed' }}
                            </span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span>iOS simulator</span>
                            <span class="text-muted">
                                {{ $package->allows_ios_simulator ? 'Allowed' : 'Not allowed' }}
                            </span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Last updated</span>
                            <span class="text-muted">{{ $package->updated_at?->diffForHumans() ?? '—' }}</span>
                        </li>
                    </ul>
                </div>

                @if (auth()->user()?->role === 'user' && $package->is_active)
                    @php
                        $authUser = auth()->user();
                        $isCurrentPlan = $authUser?->package_id === $package->id;
                        $isFreePlan = ($package->price ?? 0) <= 0;
                        $expiresAtUser = $authUser?->package_expires_at;
                        $canRenewFreePlan = ! $isCurrentPlan || ! $isFreePlan || ! $expiresAtUser || $expiresAtUser->isPast() || $expiresAtUser->lte(now()->addDays(2));
                    @endphp
                    <div class="card shadow-sm mt-4">
                        <div class="card-header bg-white">
                            <h2 class="h6 mb-0">Order atau perpanjang paket</h2>
                        </div>
                        <div class="card-body">
                            <p class="text-muted mb-3">
                                Saldo tersedia:
                                <strong>Rp{{ number_format($wallet->balance ?? 0, 0, ',', '.') }}</strong>
                                &middot; Points: {{ number_format($wallet->points ?? 0) }}
                            </p>
                            <div class="d-flex flex-column flex-md-row gap-3">
                                <form action="{{ route('packages.subscribe', $package) }}" method="POST" class="flex-fill">
                                    @csrf
                                    <button type="submit" class="btn btn-primary w-100">
                                        Order paket ini - {{ $package->price_display ?? 'Rp'.number_format($package->price, 0, ',', '.') }}
                                    </button>
                                </form>
                                @if ($isCurrentPlan)
                                    <form action="{{ route('packages.renew', $package) }}" method="POST" class="flex-fill">
                                        @csrf
                                        <button type="submit" class="btn btn-outline-primary w-100" @disabled(! $canRenewFreePlan)>
                                            Perpanjang paket - {{ $package->price_display ?? 'Rp'.number_format($package->price, 0, ',', '.') }}
                                        </button>
                                    </form>
                                @endif
                            </div>
                            <p class="text-muted small mt-3 mb-0">
                                Saldo akan otomatis terpotong saat order atau perpanjang. Pastikan saldo mencukupi.
                            </p>
                            @if ($isCurrentPlan && ! $canRenewFreePlan)
                                <p class="text-danger small mb-0">Paket gratis hanya bisa diperpanjang maksimal 2 hari sebelum masa aktif berakhir.</p>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
