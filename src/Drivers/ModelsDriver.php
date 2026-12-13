<?php

namespace MartinLechene\Euria\Drivers;

use MartinLechene\Euria\Client\InfomaniakHttpClient;

class ModelsDriver
{
    public function __construct(
        protected InfomaniakHttpClient $client,
    ) {}

    /**
     * Modèles du produit : « openai » (chat, embeddings), « cohere » (rerank) ou « anthropic » (messages).
     */
    public function list(string $family = 'openai'): array
    {
        $data = $this->client->get('/2/ai/{product_id}/' . $family . '/v1/models');

        /** @var array $models */
        $models = $data['data'] ?? [];

        return $models;
    }

    /**
     * Produits AI Services accessibles avec le jeton (GET /1/ai).
     */
    public function products(): array
    {
        $data = $this->client->get('/1/ai');

        /** @var array $products */
        $products = $data['data'] ?? [];

        return $products;
    }
}
