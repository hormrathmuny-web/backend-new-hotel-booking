<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    public function index()
    {
        $services = Service::get();

        return view('backend.services.index', [
            'services' => $services,
        ]);
    }

    public function create()
    {
        return view('backend.services.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'icon' => ['required', 'string', 'max:100'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:2000'],
        ]);

        Service::create($data);

        return redirect()->route('backend.services.index');
    }
}
