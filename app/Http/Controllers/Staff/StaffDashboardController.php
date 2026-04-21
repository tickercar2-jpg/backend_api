<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Reservation;
use App\Models\Station;
use App\Models\Trip;
use App\Models\Staff;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;

class StaffDashboardController extends Controller
{
    //
    public function index(Request $request): JsonResponse
    {
        // ── 1. Récupérer le profil staff authentifié ───────────────────────
        $user = $request->user(); // User (role = 'staff')

        $staff = Staff::where('user_id', $user->id)
            ->where('is_active', true)
            ->first();

        if (!$staff) {
            return response()->json([
                'message' => 'Profil staff introuvable ou inactif.',
            ], 403);
        }

        $stationId = $staff->station_id;
        $companyId = $staff->company_id;
        $today     = Carbon::today();

        // ── 2. Trajets du jour de la gare du staff ─────────────────────────
        //
        // On récupère tous les trips dont :
        //   - departure_station_id = gare du staff
        //   - company_id           = compagnie du staff
        //
        // NOTE : La table trips n'a pas de colonne "date" dans votre schéma.
        // Si vous ajoutez une colonne `departure_date date` à la table trips,
        // décommentez le whereDate() ci-dessous.
        // En attendant, on retourne tous les trajets de la gare.
        $todayTrips = Trip::with([
                'departureStation:id,name,city',
                'arrivalStation:id,name,city',
                'vehicule:id,name,total_seats',
            ])
            ->where('company_id', $companyId)
            ->where('departure_station_id', $stationId)
            // ->whereDate('departure_date', $today)  // ← activer si colonne date ajoutée
            ->get()
            ->map(function (Trip $trip) {
                // Calculer les places disponibles dynamiquement
                $booked = $trip->reservations()
                    ->whereIn('status', ['pending', 'confirmed'])
                    ->count();

                $trip->available_seats = max(0, $trip->vehicule->total_seats - $booked);

                return $trip;
            });

        // ── 3. Réservations en attente (toute la compagnie) ────────────────
        $pendingReservations = Reservation::with([
                'seat:id,number',
                'client:id,first_name,last_name,phone',
                'trip:id,departure_station_id,arrival_station_id,departure_time',
                'trip.departureStation:id,name,city',
                'trip.arrivalStation:id,name,city',
            ])
            ->whereHas('trip', function ($q) use ($companyId) {
                $q->where('company_id', $companyId);
            })
            ->where('status', 'pending')
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        // ── 4. Stats résumées ──────────────────────────────────────────────

        // Réservations confirmées ce mois (compagnie entière)
        $confirmedMonth = Reservation::whereHas('trip', function ($q) use ($companyId) {
                $q->where('company_id', $companyId);
            })
            ->where('status', 'confirmed')
            ->whereYear('created_at', $today->year)
            ->whereMonth('created_at', $today->month)
            ->count();

        // Tickets scannés aujourd'hui
        // (nécessite une colonne scanned_at dans tickets ou une table scan_logs)
        // Pour l'instant, on compte les tickets créés aujourd'hui sur la gare du staff
        $scannedToday = \App\Models\Ticket::whereHas('reservation.trip', function ($q) use ($stationId) {
                $q->where('departure_station_id', $stationId);
            })
            ->whereDate('created_at', $today)
            ->count();

        // ── 5. Retour JSON ─────────────────────────────────────────────────
        return response()->json([
            'stats' => [
                'todayTrips'     => $todayTrips->count(),
                'pendingRes'     => $pendingReservations->count(),
                'confirmedMonth' => $confirmedMonth,
                'scannedToday'   => $scannedToday,
            ],
            'today_trips'          => $todayTrips->values(),
            'pending_reservations' => $pendingReservations->values(),
        ]);
    }
}
