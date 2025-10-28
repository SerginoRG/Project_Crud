<?php

namespace App\Http\Controllers;

use App\Models\Presence;
use Illuminate\Http\Request;
use Carbon\Carbon;

class PresenceController extends Controller
{
    // Enregistrement de l'arrivée
    public function arrivee(Request $request)
    {
        // Log pour debug
        \Log::info('Arrivée request:', ['employe_id' => $request->employe_id]);

        $request->validate([
            'employe_id' => 'required|exists:employes,id_employe',
        ], [
            'employe_id.required' => 'L\'identifiant employé est requis.',
            'employe_id.exists' => 'Cet employé n\'existe pas dans la base de données.'
        ]);

        $now = Carbon::now();
        $date = $now->toDateString();
        $heure = $now->format('H:i');

        // Déterminer la période
        $periode = $now->hour < 12 ? 'matin' : 'apresmidi';

        // Déterminer le statut
        if ($periode === 'matin') {
            if ($heure >= '07:00' && $heure <= '08:15') {
                $statut = 'Présent';
            } elseif ($heure >= '08:16' && $heure <= '10:00') {
                $statut = 'En retard';
            } else {
                $statut = 'Absent';
            }
        } else {
            if ($heure >= '14:00' && $heure <= '15:15') {
                $statut = 'Présent';
            } elseif ($heure >= '15:16' && $heure <= '17:00') {
                $statut = 'En retard';
            } else {
                $statut = 'Absent';
            }
        }

        // Vérifie si une présence existe déjà pour aujourd'hui sans départ
        $presence = Presence::where('employe_id', $request->employe_id)
            ->whereDate('date_presence', $date)
            ->whereNull('heure_depart')
            ->first();

        if ($presence) {
            return response()->json([
                'message' => 'Vous avez déjà enregistré votre arrivée. Veuillez enregistrer votre départ d\'abord.',
                'has_arrival' => true
            ], 409);
        }

        $presence = Presence::create([
            'date_presence' => $date,
            'heure_arrivee' => $heure,
            'statut_presence' => $statut,
            'employe_id' => $request->employe_id,
        ]);

        return response()->json([
            'message' => 'Arrivée enregistrée avec succès.',
            'data' => $presence,
            'has_arrival' => true
        ], 201);
    }

    // Enregistrement du départ
    public function depart(Request $request)
    {
        // Log pour debug
        \Log::info('Départ request:', ['employe_id' => $request->employe_id]);

        $request->validate([
            'employe_id' => 'required|exists:employes,id_employe',
        ], [
            'employe_id.required' => 'L\'identifiant employé est requis.',
            'employe_id.exists' => 'Cet employé n\'existe pas dans la base de données.'
        ]);

        $now = Carbon::now();
        $date = $now->toDateString();
        $heure = $now->format('H:i');

        // Récupère la dernière présence du jour sans départ
        $presence = Presence::where('employe_id', $request->employe_id)
            ->whereDate('date_presence', $date)
            ->whereNull('heure_depart')
            ->latest('id_presence')
            ->first();

        if (!$presence) {
            return response()->json([
                'message' => 'Aucune arrivée trouvée pour aujourd\'hui.',
                'has_arrival' => false
            ], 404);
        }

        $presence->update(['heure_depart' => $heure]);

        return response()->json([
            'message' => 'Départ enregistré avec succès.',
            'data' => $presence,
            'has_arrival' => false
        ], 200);
    }

    // Vérifier l'état de la présence actuelle
    public function checkStatus($employe_id)
    {
        $date = Carbon::now()->toDateString();
        
        $presence = Presence::where('employe_id', $employe_id)
            ->whereDate('date_presence', $date)
            ->whereNull('heure_depart')
            ->latest('id_presence')
            ->first();

        return response()->json([
            'has_arrival' => $presence !== null,
            'presence' => $presence
        ]);
    }

    // Historique des présences de l'employé connecté
    public function historique($employe_id)
    {
        $presences = Presence::where('employe_id', $employe_id)
            ->orderBy('date_presence', 'desc')
            ->get();

        return response()->json($presences);
    }

    // Afficher toutes les présences (pour l'admin)
    public function index()
    {
        $presences = Presence::with('employe')
            ->orderBy('date_presence', 'desc')
            ->get();

        return response()->json($presences);
    }
}