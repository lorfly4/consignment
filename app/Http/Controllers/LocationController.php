<?php

namespace App\Http\Controllers;

use App\Models\Location;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function index(): View
    {
        $locations = Location::withCount('inventories')->orderBy('name')->paginate(15);

        return view('locations.index', compact('locations'));
    }

    public function create(): View
    {
        return view('locations.form', ['location' => new Location]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:locations,code'],
            'name' => ['required', 'string', 'max:150'],
        ]);
        $data['is_active'] = $request->boolean('is_active');
        Location::create($data);

        return redirect()->route('locations.index')->with('success', 'Lokasi berhasil ditambahkan.');
    }

    public function edit(Location $location): View
    {
        return view('locations.form', compact('location'));
    }

    public function update(Request $request, Location $location): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:locations,code,'.$location->id],
            'name' => ['required', 'string', 'max:150'],
        ]);
        $data['is_active'] = $request->boolean('is_active');
        $location->update($data);

        return redirect()->route('locations.index')->with('success', 'Data lokasi berhasil diperbarui.');
    }
}
