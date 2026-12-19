@extends('layouts.backend')

@section('header')
<div class="container-fluid page-header mb-5 p-0" style="background-image: url(img/carousel-1.jpg);">
    <div class="container-fluid page-header-inner py-5">
        <div class="container text-center pb-5">
            <h1 class="display-3 text-white mb-3 animated slideInDown">Rooms</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb justify-content-center text-uppercase">
                    <li class="breadcrumb-item"><a href="{{ route('pages.home') }}">Home</a></li>
                    <li class="breadcrumb-item text-white active" aria-current="page">Rooms</li>
                </ol>
            </nav>
        </div>
    </div>
</div>
@endsection

@section('content')
<div class="container-xxl py-5">
    <div class="container">
        <div class="text-center">
            <h6 class="section-title text-center text-primary text-uppercase">Room Management</h6>
            <h1 class="mb-5">Rooms</h1>
        </div>
        <div class="row g-4">
            <table class="table table-bordered table-responsive">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Title</th>
                        <th>Floor</th>
                        <th>Room Type</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rooms as $room)
                    <tr>
                        <td>{{ $room->id }}</td>
                        <td>{{ $room->title }}</td>
                        <td>{{ $room->floor }}</td>
                        <td>{{ $room->roomType?->name ?? 'Unknown' }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="text-center">No rooms found.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
