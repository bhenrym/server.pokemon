<?php
// app/Services/PokeApiService.php

namespace App\Services;

class PokeApiService extends BaseApiService
{
    public function __construct()
    {
        parent::__construct('https://pokeapi.co/api/v2', [
            'timeout' => 6,
            'headers' => [
                // puedes añadir un User-Agent si lo deseas
                'User-Agent' => 'Laravel-Http-Client/1.0',
            ],
        ]);
    }

    /**
     * Obtiene la lista de pokemons (array) usando query params.
     */
    public function fetchPokemons(array $query = []): array
    {
        $defaults = [
            'offset' => 0,
            'limit'  => 20,
        ];

        $params = array_merge($defaults, $query);
        $params['offset'] = (int) $params['offset'];
        $params['limit']  = (int) $params['limit'];

        return $this->get('/pokemon', $params);
    }
}
