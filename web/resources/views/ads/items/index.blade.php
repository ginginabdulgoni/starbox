@extends('layouts.app')

@section('content')
    <div class="container-fluid">
        <div class="row justify-content-center">
            <div class="col-12">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h1 class="h4 fw-semibold mb-0">Produk Iklan</h1>
                    <a href="{{ route('ads-items.create') }}" class="btn btn-primary">Tambah Produk</a>
                </div>

                @if (session('status'))
                    <div class="alert alert-success">{{ session('status') }}</div>
                @endif

                <form method="GET" class="row g-3 mb-3">
                    <div class="col-md-4">
                        <input
                            type="text"
                            name="search"
                            value="{{ request('search') }}"
                            class="form-control"
                            placeholder="Cari nama atau toko"
                        >
                    </div>
                    <div class="col-md-3">
                        <select name="source_id" class="form-select">
                            <option value="">Semua Sumber</option>
                            @foreach ($sources as $source)
                                <option value="{{ $source->id }}" @selected(request('source_id') == $source->id)>
                                    {{ $source->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 d-grid">
                        <button class="btn btn-outline-secondary" type="submit">Filter</button>
                    </div>
                </form>

                <div class="card shadow-sm">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Produk</th>
                                    <th>Sumber</th>
                                    <th>Harga</th>
                                    <th>Kategori</th>
                                    <th>Shortlink</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($items as $item)
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-3">
                                                <img src="{{ $item->image }}" alt="{{ $item->name }}" class="rounded" width="72" height="72" style="object-fit: cover;">
                                                <div>
                                                    <div class="fw-semibold">{{ $item->name }}</div>
                                                    <div class="text-muted small">Index: {{ $item->index_no }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>{{ $item->source?->name ?? '—' }}</td>
                                        <td>
                                            <div class="fw-semibold">Rp {{ number_format($item->price, 0, ',', '.') }}</div>
                                            @if ($item->original_price && $item->original_price !== $item->price)
                                                <small class="text-muted">Sebelumnya: Rp {{ number_format($item->original_price, 0, ',', '.') }}</small>
                                            @endif
                                        </td>
                                        <td>
                                            @forelse ($item->categories as $category)
                                                <span class="badge text-bg-light border">{{ $category->name }}</span>
                                            @empty
                                                <span class="text-muted small">-</span>
                                            @endforelse
                                        </td>
                                        <td>
                                            @if ($item->short_url)
                                                <a href="{{ $item->short_url }}" target="_blank" rel="noopener" class="small">{{ \Illuminate\Support\Str::limit($item->short_url, 35) }}</a>
                                            @else
                                                <span class="text-muted small">-</span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            <div class="d-inline-flex gap-2">
                                                <a href="{{ route('ads-items.edit', $item) }}" class="btn btn-outline-secondary btn-sm">Edit</a>
                                                <form action="{{ route('ads-items.destroy', $item) }}" method="POST" onsubmit="return confirm('Hapus produk ini?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-outline-danger btn-sm">Hapus</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center py-4 text-muted">Belum ada produk iklan.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="mt-3">
                    {{ $items->links('pagination::bootstrap-5') }}
                </div>
            </div>
        </div>
    </div>
@endsection
