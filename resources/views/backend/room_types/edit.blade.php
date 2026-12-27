@extends('layouts.backend')

@section('header')
<!-- Page Header Start -->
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
            <h1 class="mb-5">Edit Room Type</h1>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('backend.room-types.update', $roomType) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="row g-3">

                <div class="col-md-6">
                    <label for="thumbnail" class="form-label">Thumbnail</label>
                    <input type="file" class="form-control" id="thumbnail" name="thumbnail" accept="image/*">
                    @if ($roomType->thumbnail)
                        <img src="{{ asset('storage/' . $roomType->thumbnail) }}" width="120" class="img-thumbnail mt-2">
                    @endif
                </div>

                <div class="col-md-6">
                    <label for="price" class="form-label">Price</label>
                    <input type="number" step="0.01" min="0" class="form-control" id="price" name="price"
                           value="{{ old('price', $roomType->price) }}" required>
                </div>

                <div class="col-md-6">
                    <label for="name" class="form-label">Name</label>
                    <input type="text" class="form-control" id="name" name="name"
                           value="{{ old('name', $roomType->name) }}" required>
                </div>

                <div class="col-md-6">
                    <label for="star" class="form-label">Star</label>
                    <select id="star" name="star" required>
                        <option value="">-- Select Star --</option>
                        @for ($i = 1; $i <= 5; $i++)
                            <option value="{{ $i }}" @selected(old('star', $roomType->star) == $i)>{{ $i }} Star</option>
                        @endfor
                    </select>
                </div>

                <div class="col-12">
                    <label for="accessories" class="form-label">Accessories</label>
                    @php
                        $selected = old('accessories', $roomType->accessories ?? []);
                    @endphp
                    <select id="accessories" name="accessories[]" multiple placeholder="Select accessories...">
                        @foreach (['WiFi', 'TV', 'Air Conditioner', 'Mini Bar', 'Bathtub', 'Balcony'] as $item)
                            <option value="{{ $item }}" @selected(in_array($item, $selected))>{{ $item }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12">
                    <label for="description" class="form-label">Description</label>
                    <textarea class="form-control" id="description" name="description" style="height: 150px">{{ old('description', $roomType->description) }}</textarea>
                </div>

                <div class="col-12 text-center">
                    <a href="{{ route('backend.room-types.index') }}" class="me-3">Back to list</a>
                    <button class="btn btn-primary py-3 px-5" type="submit">Update</button>
                </div>
            </div>
        </form>
    </div>
</div>

<link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>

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
    new TomSelect('#accessories', {
        plugins: ['remove_button'],
        hideSelected: true,
        closeAfterSelect: false
    });

    new TomSelect('#star', {
        controlInput: null
    });
</script>
@endsection
