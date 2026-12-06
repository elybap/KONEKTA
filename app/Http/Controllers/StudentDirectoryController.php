<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class StudentDirectoryController extends Controller
{
    public function index(): View
    {
        return view('pages.students.index');
    }
}
