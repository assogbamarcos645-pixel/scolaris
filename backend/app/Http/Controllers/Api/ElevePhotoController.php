<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UploadElevePhotoRequest;
use App\Http\Resources\EleveResource;
use App\Models\Eleve;
use App\Services\ElevePhotoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ElevePhotoController extends Controller
{
    public function __construct(
        protected ElevePhotoService $elevePhotoService
    ) {}

    /**
     * POST /api/eleves/{eleve}/photo
     * Upload et redimensionnement de la photo d'un élève (max 300x400).
     * Rôles : admin, directeur.
     */
    public function store(UploadElevePhotoRequest $request, Eleve $eleve): JsonResponse
    {
        $this->elevePhotoService->enregistrer($request->file('photo'), $eleve);

        return (new EleveResource($eleve->fresh()))
            ->response()
            ->setStatusCode(200);
    }

    /**
     * DELETE /api/eleves/{eleve}/photo
     * Suppression de la photo d'un élève.
     * Rôles : admin, directeur.
     */
    public function destroy(Request $request, Eleve $eleve): JsonResponse
    {
        $this->elevePhotoService->supprimer($eleve);

        return response()->json([
            'message' => 'Photo de l\'élève supprimée avec succès.',
            'data' => new EleveResource($eleve->fresh()),
        ], 200);
    }
}
