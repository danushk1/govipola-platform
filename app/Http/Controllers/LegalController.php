<?php

namespace App\Http\Controllers;

use App\Services\BrandManager;
use Illuminate\View\View;

class LegalController extends Controller
{
    public function terms(): View
    {
        return view('legal.terms');
    }

    public function privacy(): View
    {
        return view('legal.privacy');
    }

    public function pointsPolicy(): View
    {
        return view('legal.points-policy');
    }

    public function about(BrandManager $brand): View
    {
        return view('legal.about', compact('brand'));
    }

    public function contact(BrandManager $brand): View
    {
        return view('legal.contact', compact('brand'));
    }

    public function help(BrandManager $brand): View
    {
        return view('legal.help', compact('brand'));
    }
}
