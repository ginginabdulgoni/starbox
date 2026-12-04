@extends('layouts.app')

@section('content')
    @php
        $isAdmin = $isAdmin ?? false;
    @endphp
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-11">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h1 class="h4 fw-semibold mb-0">Perangkat</h1>
                    <span class="text-muted small">{{ $devices->total() }} total laporan</span>
                </div>

                <div class="card shadow-sm mb-4 border-0">
                    <div class="card-body">
                        @if ($isAdmin)
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <div>
                                    <h2 class="h5 mb-1">Statistik 1 jam terakhir</h2>
                                    <p class="text-muted small mb-0">
                                        Berdasarkan <strong>Laporan Terakhir</strong> / <strong>updated_at</strong> sejak {{ $recentWindow->format('H:i') }} ({{ $statsTimezone }}).
                                    </p>
                                </div>
                                <span class="badge bg-primary">
                                    sejak {{ $recentWindow->diffForHumans() }}
                                </span>
                            </div>
                        @endif

                        <ul class="nav nav-tabs" role="tablist">
                              <li class="nav-item">
                                <button class="nav-link px-3 active" id="list-tab" data-bs-toggle="tab" data-bs-target="#list-pane" type="button" role="tab" aria-controls="list-pane" aria-selected="true">
                                    Daftar
                                </button>
                            </li>
                            @if ($isAdmin)
                                <li class="nav-item">
                                    <button class="nav-link px-3" id="stats-tab" data-bs-toggle="tab" data-bs-target="#stats-pane" type="button" role="tab" aria-controls="stats-pane" aria-selected="false">
                                        Statistik
                                    </button>
                                </li>
                            @endif
                          
                        </ul>

                        <div class="tab-content pt-3" id="deviceStatsTabContent">
                            @if ($isAdmin)
                                <div class="tab-pane fade" id="stats-pane" role="tabpanel" aria-labelledby="stats-tab">
                                <div class="row g-3">
                                    <div class="col-6 col-md-3">
                                        <div class="bg-light rounded-3 p-3 h-100">
                                            <p class="text-uppercase small text-muted mb-1">Linux</p>
                                            <div class="h3 mb-1">{{ number_format($platformTotals['linux']) }}</div>
                                            <p class="text-muted small mb-0">report aktif</p>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <div class="bg-light rounded-3 p-3 h-100">
                                            <p class="text-uppercase small text-muted mb-1">Windows</p>
                                            <div class="h3 mb-1">{{ number_format($platformTotals['windows']) }}</div>
                                            <p class="text-muted small mb-0">report aktif</p>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <div class="bg-light rounded-3 p-3 h-100">
                                            <p class="text-uppercase small text-muted mb-1">Darwin (mac)</p>
                                            <div class="h3 mb-1">{{ number_format($platformTotals['darwin']) }}</div>
                                            <p class="text-muted small mb-0">report aktif</p>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <div class="bg-light rounded-3 p-3 h-100">
                                            <p class="text-uppercase small text-muted mb-1">Total</p>
                                            <div class="h3 mb-1">{{ number_format($platformKnownTotal) }}</div>
                                            <p class="text-muted small mb-0">Linux + Windows + Darwin</p>
                                        </div>
                                    </div>
                                </div>
                                @if (!empty($platformBreakdown))
                                    <div class="row g-2 mt-3">
                                        <div class="col-12">
                                            <div class="border rounded-3 p-3">
                                                <div class="d-flex justify-content-between text-muted small mb-2">
                                                    <span>Rincian platform (1 jam terakhir)</span>
                                                    <span>Total</span>
                                                </div>
                                                <div class="row row-cols-2 row-cols-md-4 g-2">
                                                    @foreach ($platformBreakdown as $platform => $count)
                                                        <div class="col">
                                                            <div class="bg-light rounded-2 p-2 h-100">
                                                                <div class="d-flex justify-content-between align-items-center small">
                                                                    <span class="text-capitalize text-muted">{{ \Illuminate\Support\Str::of($platform)->replace('_', ' ') }}</span>
                                                                    <span class="fw-semibold">{{ number_format($count) }}</span>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                                <div class="row g-3 mt-3">
                                    <div class="col-12 col-md-4">
                                        <div class="border rounded-3 p-3 h-100">
                                            <p class="text-muted small text-uppercase mb-1">Total laporan (1 jam)</p>
                                            <div class="h3 mb-1">{{ number_format($recentTotal) }}</div>
                                            <p class="text-muted small mb-0">Dalam rentang {{ $recentWindow->diffForHumans() }} berdasarkan Laporan Terakhir / updated_at.</p>
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <div class="border rounded-3 p-3 h-100">
                                            <p class="text-muted small text-uppercase mb-1">Rentang waktu</p>
                                            <div class="h3 mb-1">{{ $recentWindow->format('H:i') }} — {{ $statsNow->format('H:i') }} ({{ $statsTimezone }})</div>
                                            <p class="text-muted small mb-0">Rentang 60 menit terakhir.</p>
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <div class="border rounded-3 p-3 h-100">
                                            <p class="text-muted small text-uppercase mb-1">Total seluruh waktu</p>
                                            <div class="h3 mb-1">{{ number_format($allTimeReports) }}</div>
                                            <p class="text-muted small mb-0">Total laporan yang tersimpan.</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="row g-3 mt-3">
                                    <div class="col-12 col-md-4">
                                        <div class="border rounded-3 p-3 h-100">
                                            <p class="text-muted small text-uppercase mb-1">Laporan</p>
                                            <div class="h3 mb-1">{{ number_format($recentKnown) }}</div>
                                            <p class="text-muted small mb-0">Dengan user terhubung · {{ number_format($recentAnonymous) }} anonim</p>
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <div class="border rounded-3 p-3 h-100">
                                            <p class="text-muted small text-uppercase mb-1">Rata-rata device/report</p>
                                            <div class="h3 mb-1">{{ $averageDevicesPerReport }}</div>
                                            <p class="text-muted small mb-0">{{ $devicePayloadTotal }} device payload dibagi {{ $recentTotal }} laporan</p>
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <div class="border rounded-3 p-3 h-100">
                                            <p class="text-muted small text-uppercase mb-1">Device payload</p>
                                            <div class="h3 mb-1">{{ number_format($devicePayloadTotal) }}</div>
                                            <p class="text-muted small mb-0">
                                                Active: {{ number_format($devicePayloadActive) }} · Stopped: {{ number_format($devicePayloadStopped) }}
                                            </p>
                                            <p class="text-muted small mb-0">Aktif {{ $devicePayloadActivePercent }}% dari {{ number_format($devicePayloadTotal) }} device payload (1 jam).</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="row g-3 mt-3">
                                    <div class="col-12">
                                        <div class="border rounded-3 p-3 h-100">
                                            <p class="text-muted small text-uppercase mb-1">WhatsApp gateway</p>
                                            <div class="h3 mb-1">{{ number_format($whatsappPayloadTotal) }}</div>
                                            <p class="text-muted small mb-0">
                                                Connected: {{ number_format($whatsappPayloadConnected) }} · Disconnected: {{ number_format($whatsappPayloadDisconnected) }}
                                            </p>
                                            <p class="text-muted small mb-0">Terhubung {{ $whatsappConnectedPercent }}% dari {{ number_format($whatsappPayloadTotal) }} gateway.</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="row g-3 mt-3">
                                    <div class="col-12 col-md-6">
                                        <div class="border rounded-3 p-3 h-100">
                                            <p class="text-muted small text-uppercase mb-1">ADB remote (1 jam)</p>
                                            <div class="h3 mb-1">{{ number_format($adbRemoteReports) }} laporan</div>
                                            <p class="text-muted small mb-0">{{ number_format($adbRemoteDevices) }} entri device pada payload ADB remote.</p>
                                            <p class="text-muted small mb-0">
                                                Connected: {{ number_format($adbRemoteConnected) }} · Disconnected: {{ number_format($adbRemoteDisconnected) }}
                                            </p>
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <div class="border rounded-3 p-3 h-100">
                                            <p class="text-muted small text-uppercase mb-1">ADB remote periode</p>
                                            <div class="h6 mb-1">Bulanan: {{ number_format($monthlySummary['adb_remote_reports']) }} laporan</div>
                                            <p class="text-muted small mb-0">
                                                Devices: {{ number_format($monthlySummary['adb_remote_devices']) }} · Connected: {{ number_format($monthlySummary['adb_remote_connected']) }} · Disconnected: {{ number_format($monthlySummary['adb_remote_disconnected']) }}
                                            </p>
                                            <div class="h6 mt-3 mb-1">Tahunan: {{ number_format($yearlySummary['adb_remote_reports']) }} laporan</div>
                                            <p class="text-muted small mb-0">
                                                Devices: {{ number_format($yearlySummary['adb_remote_devices']) }} · Connected: {{ number_format($yearlySummary['adb_remote_connected']) }} · Disconnected: {{ number_format($yearlySummary['adb_remote_disconnected']) }}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                                <div class="row g-3 mt-3">
                                    <div class="col-12 col-md-6">
                                        <div class="border rounded-3 p-3 h-100">
                                            <p class="text-muted small text-uppercase mb-1">Bulanan sejak {{ $monthStartDisplay->format('d M Y') }}</p>
                                            <div class="h3 mb-1">{{ number_format($monthlyReports) }} laporan</div>
                                            <p class="text-muted small mb-0">Device payload {{ number_format($monthlySummary['device_total']) }} · Aktif {{ $monthlyDeviceActivePercent }}%</p>
                                            <p class="text-muted small mb-0">WhatsApp gateway {{ number_format($monthlySummary['whatsapp_total']) }} · Connected {{ $monthlyWhatsAppConnectedPercent }}%</p>
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <div class="border rounded-3 p-3 h-100">
                                            <p class="text-muted small text-uppercase mb-1">Tahunan sejak {{ $yearStartDisplay->format('d M Y') }}</p>
                                            <div class="h3 mb-1">{{ number_format($yearlyReports) }} laporan</div>
                                            <p class="text-muted small mb-0">Device payload {{ number_format($yearlySummary['device_total']) }} · Aktif {{ $yearlyDeviceActivePercent }}%</p>
                                            <p class="text-muted small mb-0">WhatsApp gateway {{ number_format($yearlySummary['whatsapp_total']) }} · Connected {{ number_format($yearlyWhatsAppConnectedPercent) }}%</p>
                                        </div>
                                    </div>
                                </div>
                                </div>
                            @endif
                            <div class="tab-pane fade show active" id="list-pane" role="tabpanel" aria-labelledby="list-tab">
                                <form method="GET" action="{{ route('devices.index') }}" class="row g-3 align-items-end mb-3">
                                    <div class="col-auto">
                                        <label for="search" class="form-label small text-muted mb-1">Cari laporan</label>
                                        <input type="search" id="search" name="search" class="form-control form-control-sm" placeholder="ID Mesin, hostname, platform, pengguna" value="{{ $search }}">
                                    </div>
                                    @if (!empty($versionFilter))
                                        <input type="hidden" name="version" value="{{ $versionFilter }}">
                                    @endif
                                    <div class="col-auto">
                                        <label for="perPage" class="form-label small text-muted mb-1">Baris per halaman</label>
                                        <select id="perPage" name="perPage" class="form-select form-select-sm">
                                            @foreach([10, 20, 50, 100] as $option)
                                                <option value="{{ $option }}" @selected($perPage === $option)>{{ $option }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-auto">
                                        <button type="submit" class="btn btn-sm btn-primary">Terapkan</button>
                                    </div>
                                    @if ($search)
                                        <div class="col-12">
                                            <small class="text-muted">Menampilkan {{ $devices->count() }} dari {{ $devices->total() }} laporan untuk kata kunci "<strong>{{ $search }}</strong>".</small>
                                        </div>
                                    @endif
                                    @if (!empty($versionFilter))
                                        <div class="col-12">
                                            <small class="text-muted">Filter versi aktif: <strong>v{{ $versionFilter }}</strong>.</small>
                                        </div>
                                    @endif
                                </form>
                                @if ($isAdmin)
                                    <div class="row g-3 mb-3">
                                        <div class="col-6 col-md-3">
                                            <div class="bg-light rounded-3 p-3 h-100">
                                                <p class="text-uppercase small text-muted mb-1">Linux</p>
                                                <div class="h4 mb-0">{{ number_format($platformTotals['linux']) }}</div>
                                                <p class="text-muted small mb-0">platform</p>
                                            </div>
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <div class="bg-light rounded-3 p-3 h-100">
                                                <p class="text-uppercase small text-muted mb-1">Windows</p>
                                                <div class="h4 mb-0">{{ number_format($platformTotals['windows']) }}</div>
                                                <p class="text-muted small mb-0">platform</p>
                                            </div>
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <div class="bg-light rounded-3 p-3 h-100">
                                                <p class="text-uppercase small text-muted mb-1">Darwin</p>
                                                <div class="h4 mb-0">{{ number_format($platformTotals['darwin']) }}</div>
                                                <p class="text-muted small mb-0">platform</p>
                                            </div>
                                        </div>
                                        <div class="col-6 col-md-3">
                                        <div class="bg-light rounded-3 p-3 h-100">
                                            <p class="text-uppercase small text-muted mb-1">Total</p>
                                            <div class="h4 mb-0">{{ number_format($platformKnownTotal) }}</div>
                                            <p class="text-muted small mb-0">Linux + Windows + Darwin</p>
                                        </div>
                                    </div>
                                </div>
                                    <div class="row g-3 mb-3">
                                        <div class="col-6 col-md-3">
                                            <div class="border rounded-3 p-3 h-100">
                                                <p class="text-uppercase small text-muted mb-1">Device active</p>
                                                <div class="h4 mb-0">{{ number_format($devicePayloadActive) }}</div>
                                                <p class="text-muted small mb-0">Active web</p>
                                            </div>
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <div class="border rounded-3 p-3 h-100">
                                                <p class="text-uppercase small text-muted mb-1">Device stopped</p>
                                                <div class="h4 mb-0">{{ number_format($devicePayloadStopped) }}</div>
                                                <p class="text-muted small mb-0">Stopped web</p>
                                            </div>
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <div class="border rounded-3 p-3 h-100">
                                                <p class="text-uppercase small text-muted mb-1">WA connected</p>
                                                <div class="h4 mb-0">{{ number_format($whatsappPayloadConnected) }}</div>
                                                <p class="text-muted small mb-0">gateway</p>
                                            </div>
                                        </div>
                                    <div class="col-6 col-md-3">
                                        <div class="border rounded-3 p-3 h-100">
                                            <p class="text-uppercase small text-muted mb-1">WA disconnected</p>
                                            <div class="h4 mb-0">{{ number_format($whatsappPayloadDisconnected) }}</div>
                                            <p class="text-muted small mb-0">gateway</p>
                                        </div>
                                    </div>
                                </div>
                                    <div class="row g-3 mb-3">
                                    <div class="col-12 col-md-6">
                                        <div class="border rounded-3 p-3 h-100">
                                            <p class="text-uppercase small text-muted mb-1">ADB remote laporan (1 jam)</p>
                                            <div class="h4 mb-0">{{ number_format($adbRemoteReports) }}</div>
                                            <p class="text-muted small mb-0">{{ number_format($adbRemoteDevices) }} entri device dalam payload.</p>
                                            <p class="text-muted small mb-0">
                                                Connected: {{ number_format($adbRemoteConnected) }} · Disconnected: {{ number_format($adbRemoteDisconnected) }}
                                            </p>
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <div class="border rounded-3 p-3 h-100">
                                            <p class="text-uppercase small text-muted mb-1">ADB remote bulanan</p>
                                            <div class="h4 mb-0">{{ number_format($monthlySummary['adb_remote_reports']) }}</div>
                                            <p class="text-muted small mb-0">
                                                Devices: {{ number_format($monthlySummary['adb_remote_devices']) }} · Connected: {{ number_format($monthlySummary['adb_remote_connected']) }} · Disconnected: {{ number_format($monthlySummary['adb_remote_disconnected']) }}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                                @endif
                                {{-- ── Version cards ── --}}
                                @if (!empty($versionTotals))
                                <div class="mb-3">
                                    <p class="text-muted small text-uppercase mb-2" style="letter-spacing:.5px">Versi StarBox</p>
                                    <div class="d-flex flex-wrap gap-2">
                                        @php
                                            $versionCardUrl = function ($ver) {
                                                $query = request()->query();
                                                $current = $query['version'] ?? null;
                                                if ((string) $current === (string) $ver) {
                                                    unset($query['version']);
                                                } else {
                                                    $query['version'] = $ver;
                                                }
                                                $query['page'] = 1;
                                                return route('devices.index', $query);
                                            };
                                        @endphp
                                        @foreach ($versionTotals as $ver => $cnt)
                                            <a
                                                href="{{ $versionCardUrl($ver) }}"
                                                class="border rounded-2 px-3 py-2 d-flex align-items-center gap-2 text-decoration-none {{ (string)($versionFilter ?? '') === (string)$ver ? 'border-primary bg-primary-subtle' : '' }}"
                                                style="min-width:110px"
                                                title="{{ (string)($versionFilter ?? '') === (string)$ver ? 'Klik untuk hapus filter versi' : 'Klik untuk filter versi ini' }}"
                                            >
                                                <div>
                                                    <div class="fw-semibold small">v{{ $ver }}</div>
                                                    <div class="text-muted" style="font-size:11px">{{ number_format($cnt) }} perangkat</div>
                                                </div>
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                                @endif

                                {{-- ── Flash message ── --}}
                                @if (session('success'))
                                    <div class="alert alert-success alert-dismissible py-2 small" role="alert">
                                        {{ session('success') }}
                                        <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert"></button>
                                    </div>
                                @endif

                                {{-- ── Bulk delete toolbar ── --}}
                                <form id="bulkDeleteForm" method="POST" action="{{ route('devices.destroy-bulk') }}">
                                    @csrf @method('DELETE')
                                    <div class="d-flex align-items-center gap-2 mb-2" id="bulkBar" style="display:none!important">
                                        <span class="small text-muted" id="bulkCount">0 dipilih</span>
                                        <button type="button" class="btn btn-sm btn-outline-danger"
                                                onclick="confirmBulkDelete()"
                                                id="bulkDeleteBtn" disabled>
                                            🗑️ Hapus yang dipilih
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="clearSelection()">
                                            ✕ Batal
                                        </button>
                                    </div>

                                @php
                                    $sortUrl = fn($col) => request()->fullUrlWithQuery([
                                        'sort' => $col,
                                        'dir'  => ($sortColumn === $col && $sortDir === 'asc') ? 'desc' : 'asc',
                                        'page' => 1,
                                    ]);
                                    $sortIcon = fn($col) => $sortColumn === $col
                                        ? ($sortDir === 'asc' ? ' ↑' : ' ↓')
                                        : '';
                                @endphp
                                <div class="table-responsive">
                                    <table class="table align-middle mb-0">
                                        <thead>
                                            <tr>
                                                <th scope="col" style="width:36px">
                                                    <input type="checkbox" id="selectAll" class="form-check-input"
                                                           onchange="toggleSelectAll(this)">
                                                </th>
                                                <th scope="col">
                                                    <a href="{{ $sortUrl('machine_id') }}" class="text-decoration-none text-reset fw-semibold">
                                                        ID Mesin{!! $sortIcon('machine_id') !!}
                                                    </a>
                                                </th>
                                                <th scope="col">
                                                    <a href="{{ $sortUrl('hostname') }}" class="text-decoration-none text-reset fw-semibold">
                                                        Hostname{!! $sortIcon('hostname') !!}
                                                    </a>
                                                </th>
                                                <th scope="col">
                                                    <a href="{{ $sortUrl('platform') }}" class="text-decoration-none text-reset fw-semibold">
                                                        Platform{!! $sortIcon('platform') !!}
                                                    </a>
                                                </th>
                                                <th scope="col">
                                                    <a href="{{ $sortUrl('app_version') }}" class="text-decoration-none text-reset fw-semibold">
                                                        Versi{!! $sortIcon('app_version') !!}
                                                    </a>
                                                </th>
                                                <th scope="col">Perangkat Web</th>
                                                <th scope="col">Gateway WA</th>
                                                <th scope="col">Remox</th>
                                                <th scope="col">Username</th>
                                                <th scope="col">Pengguna</th>
                                                <th scope="col">
                                                    <a href="{{ $sortUrl('reported_at') }}" class="text-decoration-none text-reset fw-semibold">
                                                        Laporan Terakhir{!! $sortIcon('reported_at') !!}
                                                    </a>
                                                </th>
                                                <th scope="col">
                                                    <a href="{{ $sortUrl('updated_at') }}" class="text-decoration-none text-reset fw-semibold">
                                                        Updated{!! $sortIcon('updated_at') !!}
                                                    </a>
                                                </th>
                                                <th scope="col" style="width:80px">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse ($devices as $device)
                                                <tr>
                                                    <td>
                                                        <input type="checkbox" name="ids[]" value="{{ $device->id }}"
                                                               class="form-check-input row-check"
                                                               onchange="updateBulkBar()">
                                                    </td>
                                                    <td>
                                                        <a href="{{ route('devices.show', $device) }}" class="text-decoration-none">
                                                            {{ $device->machine_id ? \Illuminate\Support\Str::limit($device->machine_id, 18) : '—' }}
                                                        </a>
                                                    </td>
                                                    <td>{{ $device->hostname ?? '—' }}</td>
                                                    <td>{{ $device->platform ?? '—' }}</td>
                                                    <td>{{ $device->app_version ?? '—' }}</td>
                                                    @php
                                                        $webDevices = collect($device->devices_payload['devices'] ?? []);
                                                        $activeWebDevices = $webDevices->filter(fn ($entry) => str_contains(strtolower($entry['status'] ?? ''), 'active'))->count();
                                                        $stoppedWebDevices = $webDevices->filter(fn ($entry) => str_contains(strtolower($entry['status'] ?? ''), 'stop'))->count();
                                                        $whatsappDevices = collect($device->whatsapp_gateway_payload['devices'] ?? []);
                                                        $whatsappConnected = $whatsappDevices->filter(fn ($entry) => (bool) ($entry['connected'] ?? false))->count();
                                                        $whatsappDisconnected = $whatsappDevices->count() - $whatsappConnected;
                                                        $remoxTotal = (int) ($device->remox_payload['total'] ?? 0);
                                                    @endphp
                                                    <td>
                                                        @if ($device->devices_total)
                                                            {{ $device->devices_total }}
                                                            <div class="text-muted small">
                                                                Active: {{ $activeWebDevices }} · Stopped: {{ $stoppedWebDevices }}
                                                            </div>
                                                        @else
                                                            <span class="text-muted">N/A</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        @if ($whatsappDevices->isNotEmpty())
                                                            {{ $whatsappDevices->count() }} total
                                                            <div class="text-muted small">
                                                                Connected: {{ $whatsappConnected }} · Disconnected: {{ $whatsappDisconnected }}
                                                            </div>
                                                        @else
                                                            <span class="text-muted">N/A</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        @if ($remoxTotal > 0)
                                                            {{ $remoxTotal }} total
                                                        @else
                                                            <span class="text-muted">0</span>
                                                        @endif
                                                    </td>
                                                    <td>{{ $device->basic_payload['username'] ?? '—' }}</td>
                                                    <td>
                                                        {{ $device->user?->name ?? 'Belum terhubung' }}
                                                        @if ($device->user?->package)
                                                            <div class="text-muted small">{{ $device->user->package->name }}</div>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        {{ $device->reported_at
                                                            ? $device->reported_at->timezone($statsTimezone)->diffForHumans()
                                                            : '—' }}
                                                    </td>
                                                    <td>
                                                        {{ $device->updated_at
                                                            ? $device->updated_at->timezone($statsTimezone)->diffForHumans()
                                                            : '—' }}
                                                    </td>
                                                    <td>
                                                        <form method="POST" action="{{ route('devices.destroy', $device) }}"
                                                              onsubmit="return confirm('Hapus device {{ addslashes($device->hostname ?? $device->machine_id) }}?')">
                                                            @csrf @method('DELETE')
                                                            <button type="submit" class="btn btn-sm btn-outline-danger px-2" title="Hapus">🗑️</button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="13" class="text-center text-muted py-4">Belum ada laporan perangkat.</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                                </form>

                                <script>
                                function updateBulkBar() {
                                    const checked = document.querySelectorAll('.row-check:checked');
                                    const bar = document.getElementById('bulkBar');
                                    const btn = document.getElementById('bulkDeleteBtn');
                                    const cnt = document.getElementById('bulkCount');
                                    bar.style.display = checked.length ? '' : 'none';
                                    btn.disabled = checked.length === 0;
                                    cnt.textContent = checked.length + ' dipilih';
                                    document.getElementById('selectAll').indeterminate =
                                        checked.length > 0 && checked.length < document.querySelectorAll('.row-check').length;
                                }
                                function toggleSelectAll(cb) {
                                    document.querySelectorAll('.row-check').forEach(c => c.checked = cb.checked);
                                    updateBulkBar();
                                }
                                function clearSelection() {
                                    document.querySelectorAll('.row-check, #selectAll').forEach(c => c.checked = false);
                                    updateBulkBar();
                                }
                                function confirmBulkDelete() {
                                    const n = document.querySelectorAll('.row-check:checked').length;
                                    if (confirm(n + ' device akan dihapus permanen. Lanjutkan?')) {
                                        document.getElementById('bulkDeleteForm').submit();
                                    }
                                }
                                // Show bulk bar on first check
                                document.addEventListener('DOMContentLoaded', () => {
                                    document.getElementById('bulkBar').style.display = 'none';
                                });
                                </script>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-3">
                    {{ $devices->links('pagination::bootstrap-5') }}
                </div>
            </div>
        </div>
    </div>
@endsection
