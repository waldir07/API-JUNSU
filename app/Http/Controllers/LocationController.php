<?php

namespace App\Http\Controllers;

use App\Models\Location;

class LocationController extends Controller
{
    public function index()
    {
        $locations = Location::select('id', 'code', 'name')->get();

        return response()->json([
            'data' => $locations
        ]);
    }
}
