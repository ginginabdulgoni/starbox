@extends('layouts.app')

@section('content')
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-9">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <h1 class="h4 mb-1">Device Detail</h1>
                        <p class="text-muted mb-0">Machine ID: {{ $device->machine_id ?? '—' }}</p>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge text-bg-secondary">
                            {{ $device->reported_at?->diffForHumans() ?? 'Belum ada laporan' }}
                        </span>
                        <a href="{{ route('devices.remote', $device) }}"
                           class="btn btn-sm btn-success"
                           target="_blank"
                           title="Buka remote viewer di tab baru">
                            🖥️ Remote
                        </a>
                    </div>
                </div>

                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <dl class="row mb-0 gy-3">
                            <dt class="col-sm-3 text-muted">Hostname</dt>
                            <dd class="col-sm-9">{{ $device->hostname ?? '—' }}</dd>

                            <dt class="col-sm-3 text-muted">Platform</dt>
                            <dd class="col-sm-9">
                                {{ $device->platform ?? '—' }} {{ $device->release ? '('.$device->release.')' : '' }}
                            </dd>

                            <dt class="col-sm-3 text-muted">App Version</dt>
                            <dd class="col-sm-9">{{ $device->app_version ?? '—' }}</dd>

                            <dt class="col-sm-3 text-muted">User Agent</dt>
                            <dd class="col-sm-9">
                                <code class="text-wrap d-block">{{ $device->user_agent ?? '—' }}</code>
                            </dd>

                            <dt class="col-sm-3 text-muted">Terhubung ke User</dt>
                            <dd class="col-sm-9">{{ $device->user?->name ?? 'Belum terhubung' }}</dd>

                            <dt class="col-sm-3 text-muted">Total Devices (laporan)</dt>
                            <dd class="col-sm-9">
                                {{ $device->devices_total ?? 'Tidak tersedia' }}
                            </dd>
                        </dl>
                    </div>
                </div>

                @if ($device->user)
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-white">
                            <h2 class="h6 mb-0">Owner</h2>
                        </div>
                        <div class="card-body">
                            <dl class="row mb-0 gy-2">
                                <dt class="col-sm-4 text-muted">User</dt>
                                <dd class="col-sm-8">{{ $device->user->name }}</dd>
                                <dt class="col-sm-4 text-muted">Package</dt>
                                <dd class="col-sm-8">{{ $device->user->package?->name ?? '—' }}</dd>
                                <dt class="col-sm-4 text-muted">Package expires</dt>
                                <dd class="col-sm-8">
                                    {{ $device->user->package_expires_at ? $device->user->package_expires_at->format('d M Y') : '—' }}
                                </dd>
                            </dl>
                        </div>
                    </div>
                @endif
 @if (auth()->user()->role === 'admin')
                <div class="row g-4">
                    <div class="col-md-6">
                        <div class="card shadow-sm h-100">
                            <div class="card-header bg-white">
                                <h2 class="h6 mb-0">Basic Payload</h2>
                            </div>
                            <div class="card-body">
                                @if ($device->basic_payload)
                                    <pre class="small mb-0">{{ json_encode($device->basic_payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                @else
                                    <p class="text-muted mb-0">Tidak ada data.</p>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="card shadow-sm h-100">
                            <div class="card-header bg-white">
                                <h2 class="h6 mb-0">Network Payload</h2>
                            </div>
                            <div class="card-body">
                                @if ($device->network_payload)
                                    <pre class="small mb-0">{{ json_encode($device->network_payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                @else
                                    <p class="text-muted mb-0">Tidak ada data.</p>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card shadow-sm mt-4">
                    <div class="card-header bg-white">
                        <h2 class="h6 mb-0">Devices Payload</h2>
                    </div>
                    <div class="card-body">
                        @if ($device->devices_payload)
                            <pre class="small mb-0">{{ json_encode($device->devices_payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                        @else
                            <p class="text-muted mb-0">Tidak ada data.</p>
                        @endif
                    </div>
                </div>
                <div class="card shadow-sm mt-4">
                    <div class="card-header bg-white">
                        <h2 class="h6 mb-0">Android Emulator Payload</h2>
                    </div>
                    <div class="card-body">
                        @if ($device->android_emulators_payload)
                            <pre class="small mb-0">{{ json_encode($device->android_emulators_payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                        @else
                            <p class="text-muted mb-0">Tidak ada data.</p>
                        @endif
                    </div>
                </div>
                <div class="card shadow-sm mt-4">
                    <div class="card-header bg-white">
                        <h2 class="h6 mb-0">WhatsApp Gateway Payload</h2>
                    </div>
                    <div class="card-body">
                        @if ($device->whatsapp_gateway_payload)
                            <pre class="small mb-0">{{ json_encode($device->whatsapp_gateway_payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                        @else
                            <p class="text-muted mb-0">Tidak ada data.</p>
                        @endif
                    </div>
                </div>
                 @endif
            </div>
        </div>
    </div>
@endsection
