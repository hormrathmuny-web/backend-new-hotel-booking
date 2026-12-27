@extends('layouts.backend')

@section('header')
<!-- Page Header Start -->
{{-- CHANGED: asset() so the background image loads on every URL --}}
<div class="container-fluid page-header mb-5 p-0" style="background-image: url({{ asset('img/carousel-1.jpg') }});">
    <div class="container-fluid page-header-inner py-5">
        <div class="container text-center pb-5">
            <h1 class="display-3 text-white mb-3 animated slideInDown">Room Types</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb justify-content-center text-uppercase">
                    <li class="breadcrumb-item"><a href="#">Home</a></li>
                    <li class="breadcrumb-item"><a href="#">Pages</a></li>
                    <li class="breadcrumb-item text-white active" aria-current="page">Room Types</li>
                </ol>
            </nav>
        </div>
    </div>
</div>
<!-- Page Header End -->
@endsection

@section('content')
<div class="container-xxl py-5">
    <div class="container">
        <div class="text-center wow fadeInUp" data-wow-delay="0.1s">
            <h6 class="section-title text-center text-primary text-uppercase">Room Types</h6>
            <h1 class="mb-5">Create Room Type</h1>
        </div>

        {{-- ADDED: show validation errors --}}
        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- ADDED: enctype, required for file upload --}}
        <form method="POST" action="{{ route('backend.room-types.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="row g-3">

                {{-- CHANGED: thumbnail is now a file upload --}}
                <div class="col-md-6">
                    <label for="thumbnail" class="form-label">Thumbnail</label>
                    <input type="file" class="form-control" id="thumbnail" name="thumbnail" accept="image/*" required>                </div>

                {{-- CHANGED: number input; old() keeps the value after an error --}}
                <div class="col-md-6">
                    <label for="price" class="form-label">Price</label>
                    <input type="number" step="0.01" min="0" class="form-control" id="price" name="price" value="{{ old('price') }}" required>
                </div>

                {{-- CHANGED: fixed "require" to "required" --}}
                <div class="col-md-6">
                    <label for="name" class="form-label">Name</label>
                    <input type="text" class="form-control" id="name" name="name" value="{{ old('name') }}" required>
                </div>

                {{-- CHANGED: star is now a selector --}}
                <div class="col-md-6">
                    <label for="star" class="form-label">Star</label>
                    <select id="star" name="star" required>
                        <option value="">-- Select Star --</option>
                        @for ($i = 1; $i <= 5; $i++)
                            <option value="{{ $i }}" @selected(old('star') == $i)>{{ $i }} Star</option>
                        @endfor
                    </select>
                </div>

                {{-- CHANGED: accessories is now a multi selector --}}
                <div class="col-12">
                    <label for="accessories" class="form-label">Accessories</label>
                    <select id="accessories" name="accessories[]" multiple placeholder="Select accessories...">
                        @foreach (['WiFi', 'TV', 'Air Conditioner', 'Mini Bar', 'Bathtub', 'Balcony'] as $item)
                            <option value="{{ $item }}" @selected(in_array($item, old('accessories', [])))>{{ $item }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- CHANGED: fixed the label "for" attribute --}}
                <div class="col-12">
                    <label for="description" class="form-label">Description</label>
                    <textarea class="form-control" id="description" name="description" style="height: 150px">{{ old('description') }}</textarea>
                </div>

                <div class="col-12 text-center">
                    {{-- CHANGED: route now points to room types --}}
                    <a href="{{ route('backend.room-types.index') }}" class="me-3">Back to list</a>
                    <button class="btn btn-primary py-3 px-5" type="submit">Save</button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- ADDED: Tom Select library --}}
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>

{{-- ADDED: fix see-through dropdown and missing borders --}}
<style>
    .ts-dropdown {
        background-color: #fff !important;
        border: 1px solid #ced4da;
        z-index: 1050 !important;
    }
    .ts-wrapper .ts-control {
        background-color: #fff;
        border: 1px solid #ced4da !important;
        min-height: 48px;
        align-items: center;
    }
    .ts-dropdown .option.active {
        background-color: #FEA116;
        color: #fff;
    }
    .ts-wrapper.multi .ts-control > .item {
        background-color: #FEA116;
        color: #fff;
        border-radius: 4px;
    }
</style>

<script>
    // ADDED: accessories selector with removable tags
    new TomSelect('#accessories', {
        plugins: ['remove_button'],
        hideSelected: true,
        closeAfterSelect: false
    });

    // ADDED: star selector (click only, no typing)
    new TomSelect('#star', {
        controlInput: null
    });
</script>
@endsection
