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


class CompanyAuthController extends Controller
{
    //
    public function registerCompany(Request $request)
    {
        $request->validate([
            'companyName' => 'required|string|max:255',
            'contactName' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'phone' => 'required|string|max:20',
            'city' => 'required|string|max:100',
            'password' => 'required|min:6',
        ]);

        try {
            DB::beginTransaction();

            // 1. Créer la compagnie
            $company = Companie::create([
                'name' => $request->companyName,
                'email' => $request->email,
                'phone' => $request->phone,
            ]);

            // 2. Créer l'utilisateur responsable
            $user = User::create([
                'company_id' => $company->id,
                'name' => $request->contactName,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'role' => 'company',
            ]);

            // 👉 Option : statut validation (important)
            $company->update([
                'status' => 'pending' // ajoute ce champ dans ta table
            ]);

            DB::commit();

            return response()->json([
                'message' => 'Demande envoyée',
                'company' => $company
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'error' => 'Erreur serveur',
                'details' => $e->getMessage()
            ], 500);
        }
    }

    public function dashboard(Request $request)
    {
        $user = $request->user();
        $company = $user->company;

        if (!$company) {
            return response()->json(['message' => 'Aucune compagnie'], 404);
        }

        // 📊 KPIs
        $tickets = Reservation::whereHas('trip', function ($q) use ($company) {
            $q->where('company_id', $company->id);
        })->where('status', 'confirmed')->get();

        $revenue = $tickets->sum(function ($t) {
            return $t->trip->price ?? 0;
        });

        $stations = Station::where('company_id', $company->id)->count();

        $routes = Trip::where('company_id', $company->id)->count();

        // 🧾 Derniers tickets
        $recentTickets = Reservation::with(['trip.departureStation', 'trip.arrivalStation'])
            ->whereHas('trip', function ($q) use ($company) {
                $q->where('company_id', $company->id);
            })
            ->latest()
            ->take(8)
            ->get()
            ->map(function ($r) {
                return [
                    'id' => $r->id,
                    'passengerName' => $r->client_name,
                    'phone' => $r->client_phone,
                    'from' => $r->trip->departureStation->name,
                    'to' => $r->trip->arrivalStation->name,
                    'date' => $r->created_at->format('d/m/Y'),
                    'paymentMethod' => optional($r->payment)->method ?? 'N/A',
                    'price' => $r->trip->price,
                ];
            });

        return response()->json([
            'company' => $company,
            'stats' => [
                'tickets' => $tickets->count(),
                'revenue' => $revenue,
                'stations' => $stations,
                'routes' => $routes,
            ],
            'recentTickets' => $recentTickets
        ]);
    }

    public function index(Request $request)
    {
        return Station::where('company_id', $request->user()->company->id)->get();
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'city' => 'required',
            'phone' => 'required',
        ]);

        $station = Station::create([
            'company_id' => $request->user()->company->id,
            'name' => $request->name,
            'city' => $request->city,
            'address' => $request->address,
            'tel' => $request->phone,
        ]);

        return response()->json($station, 201);
    }

    public function destroy($id)
    {
        $station = Station::findOrFail($id);

        // sécurité
        if ($station->company_id !== auth()->user()->company->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $station->delete();

        return response()->json(['message' => 'Deleted']);
    }

    //staff

    public function indexstaff(Request $request)
    {
        $companyId = $request->user()->company_id;

        return Staff::with('user', 'station')
            ->where('company_id', $companyId)
            ->get()
            ->map(function ($s) {
                return [
                    'id' => $s->id,
                    'first_name' => $s->first_name,
                    'last_name' => $s->last_name,
                    'email' => $s->user->email,
                    'phone' => $s->phone,
                    'avatar' => $s->user->avatar,
                    'role' => $s->user->role,
                    'position' => $s->position,
                    'station_id' => $s->station_id,
                    'company_id' => $s->company_id,
                    'is_active' => $s->is_active,
                    'workos_id' => $s->user->workos_id,
                ];
            });
    }

    public function storestaff(Request $request)
    {
        $request->validate([
            'first_name' => 'required',
            'last_name' => 'required',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6'
        ]);

        DB::beginTransaction();

        try {
            $user = User::create([
                'name' => $request->first_name . ' ' . $request->last_name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'role' => "staff",
                'company_id' => $request->user()->company_id,
                'avatar' => $request->avatar,
            ]);

            $staff = Staff::create([
                'user_id' => $user->id,
                'company_id' => $request->user()->company_id,
                'station_id' => $request->station_id,
                'first_name' => $request->first_name,
                'last_name' => $request->last_name,
                'phone' => $request->phone,
                'role' => $request->role,
                'position' => $request->position,
                'is_active' => $request->is_active ?? true,
            ]);

            DB::commit();

            return response()->json(['message' => 'Staff créé'], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function updatestaff(Request $request, $id)
    {
        $staff = Staff::findOrFail($id);
        $user = $staff->user;

        DB::beginTransaction();

        try {
            $user->update([
                'email' => $request->email,
                'role' => $request->role,
                'avatar' => $request->avatar,
                'workos_id' => $request->workos_id,
            ]);

            if ($request->password) {
                $user->update([
                    'password' => Hash::make($request->password)
                ]);
            }

            $staff->update([
                'first_name' => $request->first_name,
                'last_name' => $request->last_name,
                'phone' => $request->phone,
                'position' => $request->position,
                'station_id' => $request->station_id,
                'is_active' => $request->is_active,
            ]);

            DB::commit();

            return response()->json(['message' => 'Mis à jour']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Erreur'], 500);
        }
    }

    public function destroystaff($id)
    {
        $staff = Staff::findOrFail($id);

        $staff->user()->delete(); // supprime user aussi
        $staff->delete();

        return response()->json(['message' => 'Supprimé']);
    }


    //trips

    public function gettrip(Request $request)
    {
        $query = Trip::with(['departureStation', 'arrivalStation', 'vehicule']);

        // Filtrer par compagnie
        $companyId = $request->user()->company_id ?? $request->get('company_id');
        if ($companyId) {
            $query->where('company_id', $companyId);
        }

        // Filtres optionnels
        if ($request->has('departure_station_id')) {
            $query->where('departure_station_id', $request->departure_station_id);
        }

        if ($request->has('arrival_station_id')) {
            $query->where('arrival_station_id', $request->arrival_station_id);
        }

        if ($request->has('date')) {
            $query->whereDate('departure_time', $request->date);
        }

        $trips = $query->orderBy('departure_time', 'asc')->get();

        return response()->json([
            'success' => true,
            'data' => $trips
        ]);
    }

    public function storeTrip(Request $request)
    {
        $validated = $request->validate([
            // Champs existants
            'departure_station_id' => 'nullable|exists:stations,id',
            'arrival_station_id' => 'nullable|exists:stations,id|different:departure_station_id',
            'vehicule_id' => 'required|exists:vehicules,id',
            'departure_time' => 'required|date_format:H:i',
            'arrival_time' => 'nullable|date_format:H:i|after:departure_time',
            'price' => 'required|numeric|min:0|max:9999999',

            // Nouveaux champs
            'from_city' => 'required|string|max:100',
            'to_city' => 'required|string|max:100|different:from_city',
            'days' => 'required|string|max:50',
            'duration' => 'nullable|string|max:10',
        ], [
            // Messages d'erreur pour les champs existants
            'departure_station_id.exists' => 'La gare de départ n\'existe pas',
            'arrival_station_id.exists' => 'La gare d\'arrivée n\'existe pas',
            'arrival_station_id.different' => 'Les gares de départ et d\'arrivée doivent être différentes',
            'vehicule_id.required' => 'Le véhicule est requis',
            'vehicule_id.exists' => 'Le véhicule n\'existe pas',
            'departure_time.required' => 'L\'heure de départ est requise',
            'departure_time.date_format' => 'Format d\'heure de départ invalide (HH:MM)',
            'arrival_time.date_format' => 'Format d\'heure d\'arrivée invalide (HH:MM)',
            'arrival_time.after' => 'L\'heure d\'arrivée doit être après l\'heure de départ',
            'price.required' => 'Le prix est requis',
            'price.numeric' => 'Le prix doit être un nombre',
            'price.min' => 'Le prix doit être supérieur à 0',
            'price.max' => 'Le prix est trop élevé',

            // Messages d'erreur pour les nouveaux champs
            'from_city.required' => 'La ville de départ est requise',
            'from_city.max' => 'La ville de départ ne peut pas dépasser 100 caractères',
            'to_city.required' => 'La ville d\'arrivée est requise',
            'to_city.max' => 'La ville d\'arrivée ne peut pas dépasser 100 caractères',
            'to_city.different' => 'Les villes de départ et d\'arrivée doivent être différentes',
            'days.required' => 'Les jours d\'exploitation sont requis',
            'days.max' => 'Les jours d\'exploitation ne peuvent pas dépasser 50 caractères',
            'duration.max' => 'La durée ne peut pas dépasser 10 caractères',
        ]);

        $companyId = Auth::user()->company_id;

        // Vérification optionnelle des stations (si fournies)
        if (!empty($validated['departure_station_id'])) {
            $departureStation = Station::find($validated['departure_station_id']);
            if ($departureStation && $departureStation->company_id !== $companyId) {
                return response()->json([
                    'success' => false,
                    'message' => 'La gare de départ doit appartenir à votre compagnie'
                ], 403);
            }
        }

        if (!empty($validated['arrival_station_id'])) {
            $arrivalStation = Station::find($validated['arrival_station_id']);
            if ($arrivalStation && $arrivalStation->company_id !== $companyId) {
                return response()->json([
                    'success' => false,
                    'message' => 'La gare d\'arrivée doit appartenir à votre compagnie'
                ], 403);
            }
        }

        // Vérification du véhicule
        $vehicle = Vehicule::find($validated['vehicule_id']);
        if ($vehicle->company_id !== $companyId) {
            return response()->json([
                'success' => false,
                'message' => 'Le véhicule doit appartenir à votre compagnie'
            ], 403);
        }

        // Vérifier que le véhicule n'est pas déjà utilisé à la même heure
        $existingTrip = Trip::where('vehicule_id', $validated['vehicule_id'])
            ->where('departure_time', $validated['departure_time'])
            ->where(function($query) use ($validated) {
                // Pour les trajets récurrents (basés sur les jours)
                if (!empty($validated['days'])) {
                    $query->whereRaw("FIND_IN_SET(?, days) > 0", [$validated['days']]);
                }
            })
            ->exists();

        if ($existingTrip) {
            return response()->json([
                'success' => false,
                'message' => 'Ce véhicule est déjà programmé pour un autre trajet à cette heure'
            ], 409);
        }

        // Validation du format des jours
        $validDays = $this->validateDaysFormat($validated['days']);
        if (!$validDays) {
            return response()->json([
                'success' => false,
                'message' => 'Le format des jours d\'exploitation est invalide. Format accepté: Lun,Mar,Mer ou Lun-Dim'
            ], 422);
        }

        // Création du trajet avec les nouveaux champs
        $trip = Trip::create([
            'company_id' => $companyId,
            'departure_station_id' => $validated['departure_station_id'] ?? null,
            'arrival_station_id' => $validated['arrival_station_id'] ?? null,
            'from' => $validated['from_city'],
            'to' => $validated['to_city'],
            'vehicule_id' => $validated['vehicule_id'],
            'departure_time' => $validated['departure_time'],
            'arrival_time' => $validated['arrival_time'] ?? null,
            'days' => $validated['days'],
            'duration' => $validated['duration'] ?? null,
            'price' => $validated['price'],
        ]);

        // Charger les relations pour la réponse
        $trip->load(['departureStation', 'arrivalStation', 'vehicule']);

        return response()->json([
            'success' => true,
            'message' => 'Trajet créé avec succès',
            'data' => $trip
        ], 201);
    }

    /**
     * Valider le format des jours d'exploitation
     */
    private function validateDaysFormat($days)
    {
        // Format accepté: "Lun,Mar,Mer" ou "Lun-Dim" ou "Lun-Sam"
        if (preg_match('/^(Lun|Mar|Mer|Jeu|Ven|Sam|Dim)(-(Lun|Mar|Mer|Jeu|Ven|Sam|Dim))?$/', $days)) {
            return true;
        }

        // Format avec virgules
        $dayPattern = '/^(Lun|Mar|Mer|Jeu|Ven|Sam|Dim)(,(Lun|Mar|Mer|Jeu|Ven|Sam|Dim))*$/';
        if (preg_match($dayPattern, $days)) {
            $daysArray = explode(',', $days);
            // Vérifier qu'il n'y a pas de doublons
            return count($daysArray) === count(array_unique($daysArray));
        }

        return false;
    }

    public function destroytrip($id)
    {
        $trip = Trip::findOrFail($id);

        if ($trip->company_id !== auth()->user()->company->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $trip->delete();

        return response()->json(['message' => 'Deleted']);
    }
}
