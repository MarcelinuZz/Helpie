<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Place;
use Illuminate\Http\Request;

class PlaceRequestController extends Controller
{
    public function index()
    {
        $pending = Place::with('photos', 'owner')->where('status', 'pending')->oldest()->paginate(10);

        return view('admin.requests', compact('pending'));
    }

    public function approve(Request $request, Place $place)
    {
        $changed = Place::whereKey($place->id)->where('status', 'pending')->update([
            'status' => 'approved',
            'approved_at' => now(),
            'reviewed_by' => $request->user()->id,
        ]);

        return redirect()->route('requests.index')->with('status', $changed
            ? $place->name.' is approved and now appears on Home.'
            : 'This place has already been approved.');
    }
}
