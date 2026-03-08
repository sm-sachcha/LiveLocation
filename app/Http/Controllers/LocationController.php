<?php

namespace App\Http\Controllers;

use Illuminate\Auth\Events\Validated;
use Illuminate\Http\Request;
use App\Events\LocationUpdated;

class LocationController extends Controller
{
    public function index()
    {
        return view('location-tracker');
    }

    public function update(Request $request)
    {
        $request->validate([
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
        ]);

        $userId = session()->getId();
        $latitude = $request->latitude;
        $longitude = $request->longitude;

        // Broadcast event
        event(new LocationUpdated($userId, $latitude, $longitude));

        return response()->json(['status' => 'ok']);
    }


}
