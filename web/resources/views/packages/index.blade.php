@extends('layouts.app')

@section('content')
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h1 class="h4 fw-semibold mb-0">Packages</h1>
                    @if (auth()->user()?->role === 'admin')
                        <a href="{{ route('packages.create') }}" class="btn btn-primary btn-sm">Add Package</a>
                    @endif
                </div>

                @if ($errors->any())
                    <div class="alert alert-danger">{{ $errors->first() }}</div>
                @endif

                @include('partials.free-access-announcement')

                <div class="row g-4">
                    @forelse ($packages as $package)
                        <div class="col-md-6">
                            <div class="card h-100 shadow-sm">
                                <div class="card-body d-flex flex-column">
                                    <h2 class="h5">{{ $package->name }}</h2>
                                    <p class="text-muted small mb-3">{{ $package->description }}</p>
                                    <p class="fw-semibold mb-1">{{ $package->price_display ?? ('Rp'.number_format($package->price, 0, ',', '.')) }}</p>
                                    <p class="text-muted small mb-4">
                                        {{ $package->is_device_limit_unlimited ? 'Unlimited devices' : $package->device_limit . ' devices' }}
                                    </p>
                                    <p class="text-muted small mb-4">
                                        <strong>WA gateway:</strong> {{ $package->limit_device_wa_gateway ?? '—' }} ·
                                        <strong>Auto reply:</strong> {{ $package->limit_auto_reply ?? '—' }} ·
                                        <strong>Broadcast/day:</strong> {{ $package->limit_broadcast_day ?? '—' }} ·
                                        <strong>Remox cloud:</strong> {{ $package->limit_remox_connections !== null ? $package->limit_remox_connections : '∞' }}
                                    </p>
                                    <div class="mt-auto d-flex justify-content-between align-items-center">
                                        <a href="{{ route('packages.show', $package) }}" class="text-decoration-none fw-semibold">
                                            View details →
                                        </a>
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
                                    <div class="d-flex gap-2 mt-3 flex-wrap">
                                        @if ($package->allows_private_service)
                                            <span class="badge text-bg-success align-self-start">Private service</span>
                                        @endif
                                        @if ($package->allows_android_emulator)
                                            <span class="badge text-bg-info align-self-start">Android emulator</span>
                                        @endif
                                        @if ($package->allows_ios_simulator)
                                            <span class="badge text-bg-warning align-self-start text-dark">iOS simulator</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-12">
                            <div class="alert alert-secondary mb-0">No packages defined yet.</div>
                        </div>
                    @endforelse
                </div>

                <div class="mt-3">
                    {{ $packages->links('pagination::bootstrap-5') }}
                </div>
            </div>
        </div>
    </div>
@endsection
