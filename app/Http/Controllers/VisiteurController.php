<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Companie;
use App\Models\User;
use App\Models\Reservation;
use App\Models\Station;
use App\Models\Trip;
use App\Models\Staff;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\Vehicule;
use Illuminate\Support\Facades\Auth;

class VisiteurController extends Controller
{
    //

    public function accueil()
    {
        $companies = Companie::with(['stations', 'trips'])->get();

        // Compter les stations et trajets par compagnie
        $companiesData = $companies->map(function($company) {
            return [
                'id' => $company->id,
                'name' => $company->name,
                'email' => $company->email,
                'phone' => $company->phone,
                'logo' => $company->logo,
                'status' => $company->status,
                'stations_count' => $company->stations->count(),
                'routes_count' => $company->trips->count(),
                'color' => $this->generateCompanyColor($company->id) // Fonction pour générer une couleur
            ];
        });

        return response()->json([
            'companies' => $companiesData,
            'stats' => [
                'stations' => Station::count(),
                'routes' => Trip::count(),
                'vehicles' => Vehicule::count()
            ],
            'routes' => Trip::with(['company', 'departureStation', 'arrivalStation'])->get(),
            'stations' => Station::with('company')->get(),
        ]);
    }

    private function generateCompanyColor($id)
    {
        $colors = ['#FF6B6B', '#4ECDC4', '#45B7D1', '#96CEB4', '#FFEAA7', '#DDA0DD'];
        return $colors[$id % count($colors)];
    }

    // TRIPS

        /**
     * Liste des trajets avec filtres
     */
    public function indextrips(Request $request): JsonResponse
    {
        $query = Trip::with(['company', 'departureStation', 'arrivalStation', 'vehicule']);

        // Filtres
        if ($request->has('from')) {
            $query->whereHas('departureStation', function($q) use ($request) {
                $q->where('city', 'like', '%' . $request->from . '%');
            });
        }

        if ($request->has('to')) {
            $query->whereHas('arrivalStation', function($q) use ($request) {
                $q->where('city', 'like', '%' . $request->to . '%');
            });
        }

        if ($request->has('company_id')) {
            $query->where('company_id', $request->company_id);
        }

        if ($request->has('date')) {
            // Si vous avez une colonne date dans trips
            $query->whereDate('departure_time', $request->date);
        }

        $trips = $query->get();

        // Calculer les places disponibles
        $tripsData = $trips->map(function($trip) {
            $reservedSeats = Reservation::where('trip_id', $trip->id)
                ->where('status', 'confirmed')
                ->count();

            return [
                'id' => $trip->id,
                'company_id' => $trip->company_id,
                'departure_station_id' => $trip->departure_station_id,
                'arrival_station_id' => $trip->arrival_station_id,
                'vehicule_id' => $trip->vehicule_id,
                'departure_time' => $trip->departure_time,
                'arrival_time' => $trip->arrival_time,
                'price' => $trip->price,
                'departure_station' => [
                    'id' => $trip->departureStation->id,
                    'name' => $trip->departureStation->name,
                    'city' => $trip->departureStation->city,
                ],
                'arrival_station' => [
                    'id' => $trip->arrivalStation->id,
                    'name' => $trip->arrivalStation->name,
                    'city' => $trip->arrivalStation->city,
                ],
                'vehicule' => [
                    'total_seats' => $trip->vehicule->total_seats,
                ],
                'available_seats' => $trip->vehicule->total_seats - $reservedSeats,
            ];
        });

        return response()->json($tripsData);
    }

    /**
     * Créer un trajet (company seulement)
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'company_id' => 'required|exists:companies,id',
            'departure_station_id' => 'required|exists:stations,id',
            'arrival_station_id' => 'required|exists:stations,id',
            'vehicule_id' => 'required|exists:vehicules,id',
            'departure_time' => 'required|date_format:H:i',
            'arrival_time' => 'nullable|date_format:H:i',
            'price' => 'required|numeric|min:0',
        ]);

        $trip = Trip::create($validated);

        return response()->json($trip, 201);
    }

    /**
     * Mettre à jour un trajet
     */
    public function update(Request $request, $id): JsonResponse
    {
        $trip = Trip::findOrFail($id);

        $validated = $request->validate([
            'departure_station_id' => 'exists:stations,id',
            'arrival_station_id' => 'exists:stations,id',
            'vehicule_id' => 'exists:vehicules,id',
            'departure_time' => 'date_format:H:i',
            'arrival_time' => 'nullable|date_format:H:i',
            'price' => 'numeric|min:0',
        ]);

        $trip->update($validated);

        return response()->json($trip);
    }

    /**
     * Supprimer un trajet
     */
    public function destroy($id): JsonResponse
    {
        $trip = Trip::findOrFail($id);
        $trip->delete();

        return response()->json(['message' => 'Trajet supprimé']);
    }
}
