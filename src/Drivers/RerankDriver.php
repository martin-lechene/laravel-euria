<?php

namespace MartinLechene\Euria\Drivers;

use MartinLechene\Euria\Client\InfomaniakHttpClient;

class RerankDriver
{
    public function __construct(
        protected InfomaniakHttpClient $client,
    ) {}

    /**
     * Classe des documents par pertinence (API compatible Cohere v2). Retourne la liste « results »
     * ([index, relevance_score]) triée par score décroissant.
     *
     * @param  array<int, string>  $documents
     */
    public function rerank(string $query, array $documents, ?string $model = null, array $options = []): array
    {
        $model ??= config('euria.defaults.rerank', 'BAAI/bge-reranker-v2-m3');

        $data = $this->client->post('/2/ai/{product_id}/cohere/v2/rerank', array_merge([
            'model' => $model,
            'query' => $query,
            'documents' => array_values($documents),
        ], $options));

        /** @var array $results */
        $results = $data['results'] ?? [];

        return $results;
    }
}
