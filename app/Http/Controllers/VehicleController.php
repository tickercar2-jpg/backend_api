<?php

namespace App\Http\Controllers;

use App\Models\Vehicule;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;

class VehicleController extends Controller
{
    /**
     * Display a listing of the vehicles.
     */
    public function index(Request $request)
    {
        $query = Vehicule::query();

        // Filter by company (assuming company_id comes from auth or request)
        $companyId = $request->user()->company_id;
        if ($companyId) {
            $query->byCompany($companyId);
        }

        // Optional filters
        if ($request->has('min_seats')) {
            $query->minSeats($request->min_seats);
        }

        if ($request->has('max_seats')) {
            $query->maxSeats($request->max_seats);
        }

        if ($request->has('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        $vehicles = $query->orderBy('created_at', 'desc')->get();

        return response()->json([
            'success' => true,
            'data' => $vehicles
        ]);
    }

    /**
     * Store a newly created vehicle.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|min:2|max:255',
            'total_seats' => 'required|integer|min:1|max:200',
            'company_id' => 'sometimes|exists:companies,id'
        ]);

        // If company_id not provided, use from authenticated user
        if (!isset($validated['company_id']) && Auth::check()) {
            $validated['company_id'] = Auth::user()->company_id;
        }

        $vehicle = Vehicule::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Véhicule créé avec succès',
            'data' => $vehicle
        ], 201);
    }

    /**
     * Display the specified vehicle.
     */
    public function show($id)
    {
        $vehicle = Vehicule::findOrFail($id);

        // Check authorization
        $this->authorizeVehicleAccess($vehicle);

        return response()->json([
            'success' => true,
            'data' => $vehicle
        ]);
    }

    /**
     * Update the specified vehicle.
     */
    public function update(Request $request, $id)
    {
        $vehicle = Vehicule::findOrFail($id);

        // Check authorization
        $this->authorizeVehicleAccess($vehicle);

        $validated = $request->validate([
            'name' => 'sometimes|required|string|min:2|max:255',
            'total_seats' => 'sometimes|required|integer|min:1|max:200'
        ]);

        $vehicle->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Véhicule mis à jour avec succès',
            'data' => $vehicle
        ]);
    }

    /**
     * Remove the specified vehicle.
     */
    public function destroy($id)
    {
        $vehicle = Vehicule::findOrFail($id);

        // Check authorization
        $this->authorizeVehicleAccess($vehicle);

        $vehicle->delete();

        return response()->json([
            'success' => true,
            'message' => 'Véhicule supprimé avec succès'
        ]);
    }

    /**
     * Get vehicles statistics.
     */
    public function stats(Request $request)
    {
        $query = Vehicule::query();

        $companyId = $request->user()->company_id ?? $request->get('company_id');
        if ($companyId) {
            $query->byCompany($companyId);
        }

        $stats = [
            'total' => $query->count(),
            'total_seats' => $query->sum('total_seats'),
            'avg_seats' => round($query->avg('total_seats') ?? 0),
            'max_seats' => $query->max('total_seats') ?? 0,
            'min_seats' => $query->min('total_seats') ?? 0,
            'by_type' => [
                'minibus' => $query->clone()->where('total_seats', '<=', 10)->count(),
                'minicar' => $query->clone()->whereBetween('total_seats', [11, 20])->count(),
                'medium' => $query->clone()->whereBetween('total_seats', [21, 35])->count(),
                'large' => $query->clone()->whereBetween('total_seats', [36, 50])->count(),
                'articulated' => $query->clone()->where('total_seats', '>', 50)->count(),
            ]
        ];

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Authorize vehicle access (check if belongs to user's company).
     */
    private function authorizeVehicleAccess($vehicle)
    {
        $user = Auth::user();
        if ($user && $user->company_id && $vehicle->company_id !== $user->company_id) {
            abort(403, 'Vous n\'êtes pas autorisé à accéder à ce véhicule');
        }
    }
}
