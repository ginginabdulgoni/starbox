@extends('layouts.app')

@section('content')
    <div class="container-fluid">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-3 mb-4">
            <div>
                <h1 class="h3 mb-1">System Update</h1>
                <p class="text-muted mb-0">Perbarui source code aplikasi langsung dari repository GitHub.</p>
            </div>

            @if ($repository)
                <form method="POST" action="{{ route('system-update.update') }}">
                    @csrf
                    <button
                        type="submit"
                        class="btn btn-primary"
                        @disabled($repository['hasLocalChanges'])
                        onclick="return confirm('Pull update terbaru dari GitHub sekarang?')"
                    >
                        ↻ Pull Update dari GitHub
                    </button>
                </form>
            @endif
        </div>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        @if ($error)
            <div class="alert alert-danger">
                <strong>Repository tidak dapat dibaca.</strong>
                <div class="small mt-1">{{ $error }}</div>
            </div>
        @endif

        @if ($repository)
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <div class="text-muted small">Branch aktif</div>
                            <div class="fw-semibold"><code>{{ $repository['branch'] }}</code></div>
                        </div>
                        <div class="col-md-4">
                            <div class="text-muted small">Commit saat ini</div>
                            <div class="fw-semibold"><code>{{ $repository['currentCommit'] }}</code></div>
                        </div>
                        <div class="col-md-4">
                            <div class="text-muted small">Status update</div>
                            @if ($repository['hasLocalChanges'])
                                <span class="badge text-bg-warning">Ada perubahan lokal</span>
                            @else
                                <span class="badge text-bg-success">Siap diperbarui</span>
                            @endif
                        </div>
                        <div class="col-12">
                            <div class="text-muted small">Repository</div>
                            <div class="text-break"><code>{{ $repository['remote'] }}</code></div>
                        </div>
                    </div>

                    @if ($repository['hasLocalChanges'])
                        <div class="alert alert-warning mb-0 mt-3">
                            Pull dinonaktifkan sampai seluruh perubahan lokal di-commit atau diselesaikan.
                        </div>
                    @endif
                </div>
            </div>

            @if (session('update_output'))
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white fw-semibold">Hasil update terakhir</div>
                    <div class="card-body">
                        <pre class="bg-light border rounded p-3 mb-0 small text-wrap">{{ session('update_output') }}</pre>
                    </div>
                </div>
            @endif

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white">
                    <h2 class="h5 mb-0">10 Commit Terakhir</h2>
                </div>
                <div class="list-group list-group-flush">
                    @forelse ($repository['commits'] as $commit)
                        <div class="list-group-item py-3">
                            <div class="d-flex flex-column flex-md-row justify-content-between gap-2">
                                <div>
                                    <div class="fw-semibold">{{ $commit['subject'] }}</div>
                                    <div class="small text-muted mt-1">
                                        <code>{{ $commit['shortHash'] }}</code>
                                        · {{ $commit['author'] }}
                                    </div>
                                </div>
                                <time class="small text-muted text-md-end" datetime="{{ $commit['date'] }}">
                                    {{ \Illuminate\Support\Carbon::parse($commit['date'])->translatedFormat('d M Y, H:i') }}
                                </time>
                            </div>
                        </div>
                    @empty
                        <div class="list-group-item text-muted">Belum ada commit.</div>
                    @endforelse
                </div>
            </div>
        @endif
    </div>
@endsection
