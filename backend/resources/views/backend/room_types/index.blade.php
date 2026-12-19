@extends('layouts.backend')

@section('header')
<!-- Page Header Start -->
<div class="container-fluid page-header mb-5 p-0" style="background-image: url(img/carousel-1.jpg);">
    <div class="container-fluid page-header-inner py-5">
        <div class="container text-center pb-5">
            <h1 class="display-3 text-white mb-3 animated slideInDown">Services</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb justify-content-center text-uppercase">
                    <li class="breadcrumb-item"><a href="#">Home</a></li>
                    <li class="breadcrumb-item"><a href="#">Pages</a></li>
                    <li class="breadcrumb-item text-white active" aria-current="page">Services</li>
                </ol>
            </nav>
        </div>
    </div>
</div>
<!-- Page Header End -->
@endsection

@section('content')
<!-- Service Start -->
<div class="container-xxl py-5">
    <div class="container">
        <div class="text-center wow fadeInUp" data-wow-delay="0.1s">
            <h6 class="section-title text-center text-primary text-uppercase">Our Services</h6>
            <h1 class="mb-5">Room Type Management</h1>
        </div>
        <div class="row g-4">
            <table class="table table-bordered table-responsive">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Thumbnail</th>
                        <th>Price</th>
                        <th>Name</th>
                        <th>Star</th>
                        <th>Accessories</th>
                        <th>Description</th>
                        <th>
                            <a href="{{ route('backend.room-types.create') }}" class="btn btn-primary">
                                + New
                            </a>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($roomTypes as $roomType)
                    <tr>
                        <td>{{ $roomType->id }}</td>
                        <td>{{ $roomType->thumbnail }}</td>
                        <td>{{ $roomType->price }}</td>
                        <td>{{ $roomType->name }}</td>
                        <td>{{ $roomType->star }}</td>
                        <td>
                            <ul>
                                @forelse ($roomType->accessories as $key => $value)
                                <li>
                                    <strong>{{ $key }}:</strong> {{ $value ?? 'N/A' }}
                                </li>
                                @empty
                                <li>No items found.</li>
                                @endforelse
                            </ul>
                        </td>
                        <td>{{ $roomType->description }}</td>
                        <td class="text-nowrap">
                                <a href="{{ route('backend.room-types.edit', $roomType) }}" class="btn btn-warning btn-sm">
                                Edit
                            </a>

                            <form action="{{ route('backend.room-types.destroy', $roomType) }}" method="POST"
                                class="d-inline" onsubmit="return confirm('Are you sure you want to delete?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                            </form>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
<!-- Service End -->

@endsection
