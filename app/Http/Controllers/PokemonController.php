<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\PokeApiService;

class PokemonController extends Controller
{
    protected PokeApiService $pokeService;

    public function __construct(PokeApiService $pokeService)
    {
        $this->pokeService = $pokeService;
    }

    public function index(Request $request)
    {
        $queryParams = $request->only(['limit', 'offset', 'name']);

        try {
            $data = $this->pokeService->fetchPokemonsDetailed($queryParams);

            // Manejo de error si viene 'success' falso
            if (isset($data['success']) && $data['success'] === false) {
                return response()->json($data, 404);
            }

            return response()->json($data, 200);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error interno: ' . $e->getMessage(),
            ], 500);
        }
    }
}
