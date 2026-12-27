<?php

namespace App\Http\Controllers;

use App\Models\RoomType;

class RoomController extends Controller
{
    public function index()
    {
        $roomTypes = RoomType::all();

        return view('pages.rooms.index', compact('roomTypes'));
    }
}
