<?php

namespace App\Http\Controllers;

use App\Models\Service;

class PageController extends Controller
{
    public function home()
    {
        return view('pages.home');
    }

    public function about()
    {
        return view('pages.about');
    }

    public function services()
    {
        $services = Service::get();

        return view('pages.services', [
            'services' => $services,
        ]);
    }

    // Show contact form to user
    public function contactForm()
    {
        return view('pages.contact_form');
    }

    // Accept contact form submission
    public function contact()
    {
        return redirect(route('pages.thank_you'));
    }

    public function thankYou()
    {
        return view('pages.thank_you');
    }
}
