@extends('layouts.app')

@section('content')
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-11">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h1 class="h4 fw-semibold mb-0">Layanan Terintegrasi</h1>
                    <a href="{{ route('services.create') }}" class="btn btn-primary">Tambah Layanan</a>
                </div>

                @if (session('status'))
                    <div class="alert alert-success">{{ session('status') }}</div>
                @endif

                <form method="GET" class="mb-3">
                    <div class="input-group">
                        <input
                            type="text"
                            name="search"
                            value="{{ request('search') }}"
                            class="form-control"
                            placeholder="Cari berdasarkan nama, slug, atau kategori"
                        >
                        <button class="btn btn-outline-secondary" type="submit">Cari</button>
                    </div>
                </form>

                <div class="card shadow-sm">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width:70px;">Icon</th>
                                    <th>Nama</th>
                                    <th>Kategori</th>
                                    <th>URL</th>
                                    <th>Status</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($services as $service)
                                    <tr>
                                        <td>
                                            @if ($service->icon_url)
                                                <img src="{{ $service->icon_url }}" alt="{{ $service->name }}" class="rounded" width="48" height="48">
                                            @else
                                                <span class="badge text-bg-secondary">N/A</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="fw-semibold">{{ $service->name }}</div>
                                            <div class="text-muted small">/{{ $service->slug }}</div>
                                        </td>
                                        <td>{{ $service->category ?? '-' }}</td>
                                        <td>
                                            <a href="{{ $service->url }}" target="_blank" rel="noopener" class="small">
                                                {{ \Illuminate\Support\Str::limit($service->url, 45) }}
                                            </a>
                                        </td>
                                        <td>
                                            @if ($service->is_active)
                                                <span class="badge text-bg-success">Aktif</span>
                                            @else
                                                <span class="badge text-bg-secondary">Nonaktif</span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            <div class="d-inline-flex gap-2">
                                                <a href="{{ route('services.edit', $service) }}" class="btn btn-outline-secondary btn-sm">Edit</a>
                                                <form action="{{ route('services.destroy', $service) }}" method="POST" onsubmit="return confirm('Hapus layanan ini?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-outline-danger btn-sm">Hapus</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center py-4 text-muted">Belum ada layanan yang didaftarkan.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="mt-3">
                    {{ $services->links('pagination::bootstrap-5') }}
                </div>
            </div>
        </div>
    </div>
@endsection
