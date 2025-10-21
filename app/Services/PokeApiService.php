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
            'headers' => ['User-Agent' => 'Laravel-Http-Client/1.0'],
        ]);
    }

    /**
     * Obtiene la lista principal y luego los detalles de cada Pokémon.
     * Si se pasa $name, busca el Pokémon por nombre exacto.
     *
     * @param array $query ['limit'=>10, 'offset'=>0, 'name'=>null]
     * @return array
     */
    public function fetchPokemonsDetailed(array $query = []): array
    {
        $limit = (int) ($query['limit'] ?? 10);
        $offset = (int) ($query['offset'] ?? 0);
        $name = trim($query['name'] ?? '');

        // Búsqueda por nombre
        if ($name !== '') {
            try {
                $pokemon = $this->getByUrl($this->baseUri . '/pokemon/' . strtolower($name));
                $type = $pokemon['types'][0]['type']['name'] ?? null;
                $image = $pokemon['sprites']['front_default'] ?? null;

                return [
                    [
                        'name' => $pokemon['name'] ?? null,
                        'types' => $type,
                        'image' => $image,
                    ]
                ];
            } catch (\Throwable $e) {
                // No encontrado o error
                return [
                    'success' => false,
                    'message' => 'No se pudo obtener la información',
                ];
            }
        }

        // Petición normal con limit / offset
        $list = $this->get('/pokemon', ['limit' => $limit, 'offset' => $offset]);

        if (empty($list['results']) || !is_array($list['results'])) {
            return [
                'success' => false,
                'message' => 'No se pudo obtener la información',
            ];
        }

        $results = $list['results'];

        // Pool para detalles
        $poolResponses = Http::withHeaders($this->headers)
            ->withOptions(['timeout' => $this->timeout])
            ->pool(function ($pool) use ($results) {
                foreach ($results as $r) {
                    $pool->get($r['url']);
                }
            });

        $final = [];
        foreach ($results as $i => $r) {
            $resp = $poolResponses[$i] ?? null;
            if ($resp && $resp->successful()) {
                $json = $resp->json() ?? [];
                $type = $json['types'][0]['type']['name'] ?? null;
                $image = $json['sprites']['front_default'] ?? null;
                $final[] = [
                    'name' => $r['name'] ?? ($json['name'] ?? null),
                    'types' => $type,
                    'image' => $image,
                ];
            } else {
                $final[] = [
                    'name' => $r['name'] ?? null,
                    'types' => null,
                    'image' => null,
                ];
            }
        }

        return $final;
    }
}
