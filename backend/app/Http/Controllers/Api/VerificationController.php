<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DocumentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VerificationController extends Controller
{
    public function __construct(
        protected DocumentService $documentService
    ) {}

    /**
     * GET /api/verification/{token}
     * Vérification publique de l'authenticité d'un document scolaire.
     * Route publique avec limitation de débit (throttle:30,1).
     */
    public function verifier(Request $request, string $token): JsonResponse
    {
        $data = $this->documentService->verifier($token);

        return response()->json([
            'data' => $data,
        ], 200);
    }
}
