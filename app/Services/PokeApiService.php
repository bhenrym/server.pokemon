<?php
// app/Services/PokeApiService.php
namespace App\Services;

use Illuminate\Support\Facades\Http;

class PokeApiService extends BaseApiService
{
    public function __construct()
    {
        parent::__construct('https://pokeapi.co/api/v2', [
            'timeout' => 8,
            'headers' => [
                'User-Agent' => 'Laravel-Http-Client/1.0',
            ],
        ]);
    }

    public function fetchPokemonsDetailed(array $query = []): array
    {
        // valores por defecto
        $defaults = ['offset' => 0, 'limit' => 10];
        $params = array_merge($defaults, $query);
        $params['offset'] = (int) $params['offset'];
        $params['limit']  = (int) $params['limit'];

        // 1) petición principal
        // TODO: manejar url en variable de entorno si cambia en el futuro
        $list = $this->get('/pokemon', $params);

        if (empty($list['results']) || !is_array($list['results'])) {
            return [];
        }

        $results = $list['results']; // array de { name, url }

        // 2) peticiones paralelas a cada url usando pool
        $poolResponses = Http::withHeaders($this->headers)
            ->withOptions(['timeout' => $this->timeout])
            ->pool(function ($pool) use ($results) {
                foreach ($results as $r) {
                    // hacemos GET directo a la url absoluta
                    $pool->get($r['url']);
                }
            });

        $final = [];
        foreach ($results as $i => $r) {
            $resp = $poolResponses[$i] ?? null;
            if ($resp && $resp->successful()) {
                $json = $resp->json() ?? [];

                // obtener primer tipo del pokemosn
                $type = null;
                if (!empty($json['types']) && is_array($json['types'])) {
                    // encontrar el type con slot=1 preferente o simplemente el primer elemento
                    usort($json['types'], fn($a, $b) => ($a['slot'] ?? 0) <=> ($b['slot'] ?? 0));
                    $type = $json['types'][0]['type']['name'] ?? null;
                }

                // obtener imagen sprites.front_default temporal
                $image = $json['sprites']['front_default'] ?? null;

                $final[] = [
                    'name'  => $r['name'] ?? ($json['name'] ?? null),
                    'types' => $type,
                    'image' => $image,
                ];
            } else {
                // si falla la pet individual, devolvemos datos parcialess
                $final[] = [
                    'name'  => $r['name'] ?? null,
                    'types' => null,
                    'image' => null,
                ];
            }
        }

        return $final;
    }
}
