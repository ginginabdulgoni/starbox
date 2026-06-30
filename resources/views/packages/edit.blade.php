@extends('layouts.app')

@section('content')
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <h1 class="h4 fw-semibold mb-3">Edit Package</h1>

                <div class="card shadow-sm">
                    <div class="card-body">
                        @if ($errors->any())
                            <div class="alert alert-danger">Please fix the errors below.</div>
                        @endif

                        <form method="POST" action="{{ route('packages.update', $package) }}">
                            @include('packages._form', ['package' => $package])
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
