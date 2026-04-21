<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Client;
use App\Models\Reservation;
use App\Models\Payment;
use App\Models\Ticket;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;

class ClientController extends Controller
{
    //

    public function registerClient(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'phone' => 'required|string|max:255|unique:clients',
            'password' => ['required']
        ]);

        try {
            DB::beginTransaction();

            // Créer l'utilisateur
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => 'traveler',
                'email_verified_at' => null
            ]);

            // Créer le client associé
            $client = Client::create([
                'user_id' => $user->id,
                'first_name' => explode(' ', $validated['name'])[0] ?? '', // Premier mot comme prénom
                'last_name' => explode(' ', $validated['name'])[1] ?? explode(' ', $validated['name'])[0] ?? '', // Deuxième mot ou même mot
                'phone' => $validated['phone'],
                'email' => $validated['email'],
                'loyalty_points' => 0
            ]);

            DB::commit();

            // Générer un token d'authentification (optionnel)
            $token = $user->createToken('auth_token')->plainTextToken;

            return response()->json([
                'success' => true,
                'message' => 'Compte créé avec succès',
                'data' => [
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                        'role' => $user->role
                    ],
                    'client' => $client,
                    'token' => $token
                ]
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la création du compte: ' . $e->getMessage()
            ], 500);
        }
    }

    public function reservations(Request $request)
    {
        $request->validate([
            'trip_id'      => 'required|exists:trips,id',
            'client_id'    => 'nullable|exists:users,id',  // users, pas clients
            'client_name'  => 'required|string|max:255',
            'client_phone' => 'required|string|max:255',
            'seats'        => 'required|integer|min:1|max:5',
            'amount'       => 'required|numeric|min:0',
            'method'       => 'required|in:Orange Money,MTN MoMo,Wave,Carte',
        ]);

        // Prendre le premier siège disponible du trip
        $seat = \App\Models\Seat::where('vehicule_id', function($q) use ($request) {
            $q->select('vehicule_id')->from('trips')->where('id', $request->trip_id);
        })->first();

        $reservation = Reservation::create([
            'trip_id'      => $request->trip_id,
            'seat_id'      => $seat->id,
            'client_id'    => $request->client_id,
            'client_name'  => $request->client_name,
            'client_phone' => $request->client_phone,
            'status'       => 'confirmed',
        ]);

        Payment::create([
            'reservation_id' => $reservation->id,
            'amount'         => $request->amount,
            'method'         => $request->method,
            'status'         => 'success',
        ]);

        $code = strtoupper(\Illuminate\Support\Str::random(10));
        $ticket = Ticket::create([
            'reservation_id' => $reservation->id,
            'code'           => $code,
            'qr_code'        => $code,
        ]);

        return response()->json([
            'reservation' => $reservation,
            'ticket'      => $ticket,
            ], 201);
        }
}
