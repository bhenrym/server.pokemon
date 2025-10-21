<?php
// app/Http/Controllers/PokemonController.php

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

    /**
     * GET /api/pokemons
     * Ej: /api/pokemons?offset=10&limit=10
     */
    public function index(Request $request)
    {
        $queryParams = $request->query();

        try {
            $data = $this->pokeService->fetchPokemons($queryParams);
            return response()->json($data, 200);
        } catch (\RuntimeException $e) {
            // Aquí devolvemos info útil para debugging (pero sin exponer secretos)
            return response()->json([
                'error' => 'Error al consumir API externa',
                'message' => $e->getMessage(),
            ], 502);
        } catch (\Throwable $e) {
            return response()->json([
                'error' => 'Error interno',
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
