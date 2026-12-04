@extends('layouts.app')

@section('content')
    <div class="container">
        <h1 class="h4 fw-semibold mb-4">General Settings</h1>

        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        <div class="card shadow-sm">
            <div class="card-body">
                <form action="{{ route('settings.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="row g-3">
                        @foreach ($fields as $key => $label)
                            @php
                                $isTextarea = str_contains($key, 'instructions') || str_contains($key, 'address');
                                $isFile = str_contains($key, 'logo') || str_contains($key, 'favicon');
                            @endphp
                            <div class="{{ $isTextarea ? 'col-12' : 'col-md-6' }}">
                                <label class="form-label text-muted text-uppercase small">{{ $label }}</label>
                                @if ($key === 'timezone')
                                    <select name="timezone" class="form-select">
                                        @foreach ($timezones as $tz)
                                            <option value="{{ $tz }}" @selected(old('timezone', $settings['timezone'] ?? 'Asia/Jakarta') === $tz)>
                                                {{ $tz }}
                                            </option>
                                        @endforeach
                                    </select>
                                @elseif ($isTextarea)
                                    <textarea
                                        name="{{ $key }}"
                                        class="form-control"
                                        rows="3"
                                    >{{ old($key, $settings[$key] ?? '') }}</textarea>
                                @elseif ($isFile)
                                    <input
                                        type="file"
                                        name="{{ $key }}"
                                        class="form-control"
                                        accept="image/*"
                                    >
                                    @if (!empty($settings[$key]))
                                        <small class="text-muted d-block mt-1">
                                            Current: <a href="{{ Storage::url($settings[$key]) }}" target="_blank">{{ basename($settings[$key]) }}</a>
                                        </small>
                                    @endif
                                @else
                                    <input
                                        type="text"
                                        name="{{ $key }}"
                                        class="form-control"
                                        value="{{ old($key, $settings[$key] ?? '') }}"
                                    >
                                @endif
                            </div>
                        @endforeach
                    </div>

                    <div class="d-flex justify-content-end mt-4">
                        <button type="submit" class="btn btn-primary">Save Settings</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
