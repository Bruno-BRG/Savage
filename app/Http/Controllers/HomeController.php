<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\Character;

class HomeController extends Controller
{
    public function index()
    {
        return view('home', [
            'campaigns' => Campaign::withCount(['characters', 'journal'])->latest('updated_at')->get(),
            'characters' => Character::with('campaign:id,name')->latest('updated_at')->get(),
        ]);
    }
}
