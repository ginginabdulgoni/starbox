<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Riwayat Rilis · {{ config('app.name', 'Starbox') }}</title>
        <link
            href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
            rel="stylesheet"
        >
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-light">
        <div class="container py-5">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <p class="text-uppercase text-muted small mb-1">Starbox</p>
                    <h1 class="h3 fw-semibold mb-0">Riwayat Rilis</h1>
                </div>
                <a href="{{ route('landing') }}" class="btn btn-outline-secondary">Kembali ke landing</a>
            </div>

            <div class="row g-4">
                @forelse ($releases as $release)
                    <div class="col-md-6">
                        <div class="card h-100 shadow-sm border-0">
                            <div class="card-body d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h2 class="h5 mb-0">v{{ $release->version }}</h2>
                                    <span class="badge bg-secondary text-uppercase">{{ $release->channel }}</span>
                                </div>
                                <p class="text-muted small mb-3">Dirilis {{ $release->created_at?->format('d M Y') }}</p>

                                @unless ($release->hasDownloadFiles())
                                    <p class="text-muted small mb-3">File unduhan versi lama sudah dihapus untuk menghemat ruang. Gunakan versi terbaru.</p>
                                @endunless
                                <div class="row g-2 mb-3">
                                    @foreach ([
                                        ['label' => ' macOS', 'path' => $release->mac_path],
                                        ['label' => '🐧 Linux', 'path' => $release->linux_path],
                                        ['label' => '🪟 Windows', 'path' => $release->windows_path],
                                    ] as $download)
                                        @if ($download['path'])
                                            @php
                                                $url = \Illuminate\Support\Str::startsWith($download['path'], ['http://', 'https://'])
                                                    ? $download['path']
                                                    : (\Illuminate\Support\Str::startsWith($download['path'], 'storage/')
                                                        ? asset($download['path'])
                                                        : \Illuminate\Support\Facades\Storage::disk('public')->url($download['path']));
                                            @endphp
                                            <div class="col-sm-4">
                                                <a href="{{ $url }}" class="btn btn-outline-primary w-100">
                                                    {{ $download['label'] }}
                                                </a>
                                            </div>
                                        @endif
                                    @endforeach
                                </div>

                                @if ($release->changelog)
                                    <details class="mb-3">
                                        <summary class="text-muted small mb-2">Catatan rilis</summary>
                                        <div class="bg-light rounded p-3">
                                            @include('partials.release-changelog', ['release' => $release])
                                        </div>
                                    </details>
                                @endif

                                @if (!empty($release->metadata))
                                    <div class="card bg-light border-0">
                                        <div class="card-body p-3">
                                            <p class="text-uppercase text-muted small mb-2">Metadata</p>
                                            <ul class="list-unstyled mb-0 small text-muted">
                                                @foreach ($release->metadata as $metaKey => $metaValue)
                                                    <li class="mb-1">
                                                        <strong>{{ \Illuminate\Support\Str::headline($metaKey) }}:</strong>
                                                        @if (is_array($metaValue))
                                                            {{ collect($metaValue)->map(function ($val, $k) {
                                                                return is_array($val) ? $k.': '.json_encode($val) : $k.': '.$val;
                                                            })->join(', ') }}
                                                        @else
                                                            {{ $metaValue }}
                                                        @endif
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12">
                        <div class="alert alert-secondary mb-0">Belum ada rilis yang dipublikasikan.</div>
                    </div>
                @endforelse
            </div>

            <div class="mt-4">
                {{ $releases->links('pagination::bootstrap-5') }}
            </div>
        </div>
    </body>
</html>
