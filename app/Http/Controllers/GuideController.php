<?php

namespace App\Http\Controllers;

use App\Game\Mythic;
use App\Support\GameData;

class GuideController extends Controller
{
    public function index(GameData $data, Mythic $mythic)
    {
        return view('guide', [
            'game' => $data->forClient(),
            'mythicData' => $data->get('mythic'),
            'fateChart' => $mythic->chart(),
        ]);
    }
}
