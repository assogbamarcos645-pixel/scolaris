<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ContactController extends Controller
{
    /**
     * POST /api/contact
     * Reçoit une demande de démonstration, de devis ou de contact depuis le site public.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nom' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:150'],
            'telephone' => ['nullable', 'string', 'max:30'],
            'etablissement' => ['nullable', 'string', 'max:150'],
            'motif' => ['required', 'string', 'in:demo,devis,support,partenariat,autre'],
            'formule' => ['nullable', 'string', 'max:60'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
        ], [
            'nom.required' => 'Veuillez renseigner votre nom complet.',
            'email.required' => 'Veuillez renseigner une adresse e-mail valide.',
            'email.email' => 'Le format de l\'adresse e-mail est invalide.',
            'message.required' => 'Veuillez préciser votre besoin dans le message.',
            'message.min' => 'Votre message doit contenir au moins 10 caractères.',
        ]);

        Log::info('Demande de contact publique Scolaris', [
            'nom' => $validated['nom'],
            'email' => $validated['email'],
            'telephone' => $validated['telephone'] ?? null,
            'etablissement' => $validated['etablissement'] ?? null,
            'motif' => $validated['motif'],
            'formule' => $validated['formule'] ?? null,
            'ip' => $request->ip(),
        ]);

        return response()->json([
            'message' => 'Votre demande a bien été enregistrée. L\'équipe Scolaris vous répondra sous 24 heures ouvrées.',
            'reference' => 'SCOL-'.strtoupper(substr(md5($validated['email'].microtime()), 0, 8)),
        ], 201);
    }
}
