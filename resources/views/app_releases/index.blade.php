@extends('layouts.app')

@section('content')
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h4 fw-semibold mb-0">App Releases</h1>
            <a href="{{ route('app-releases.create') }}" class="btn btn-primary btn-sm">Add Release</a>
        </div>

        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        <div class="card shadow-sm">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Version</th>
                            <th>Channel</th>
                            <th>Uploaded</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($releases as $release)
                            <tr>
                                <td class="fw-semibold">{{ $release->version }}</td>
                                <td>{{ ucfirst($release->channel) }}</td>
                                <td>{{ $release->created_at?->diffForHumans() }}</td>
                                <td class="text-end">
                                    <a href="{{ route('app-releases.edit', $release) }}" class="btn btn-outline-secondary btn-sm">Edit</a>
                                    <form action="{{ route('app-releases.destroy', $release) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this release?');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-outline-danger btn-sm" type="submit">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">No releases published yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-4 d-flex justify-content-between align-items-center">
            <div>
                <a href="{{ route('releases.archive') }}" class="btn btn-link px-0">Lihat versi lama →</a>
            </div>
            {{ $releases->links('pagination::bootstrap-5') }}
        </div>
    </div>
@endsection
