<?php

namespace App\Http\Controllers;

use App\Models\PresentationSetup;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index()
    {
        return view('welcome');
    }

    public function studentCategories()
    {
        $presentationSetups = PresentationSetup::with('category')
            ->where('registration_status', 'open')
            ->whereHas('category', function ($query) {
                $query->where('status', 'active');
            })
            ->orderByDesc('created_at')
            ->get();

        return view('student.categories.index', compact('presentationSetups'));
    }
}