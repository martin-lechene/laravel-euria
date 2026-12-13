<?php

namespace MartinLechene\Euria\Drivers;

use MartinLechene\Euria\Client\InfomaniakHttpClient;
use MartinLechene\Euria\Responses\ImageResponse;

class ImageDriver
{
    public function __construct(
        protected InfomaniakHttpClient $client,
    ) {}

    public function generate(
        string $prompt,
        ?string $model = null,
        array $options = [],
    ): ImageResponse {
        $model ??= config('euria.defaults.image', 'sdxl');

        // « count » et « format » sont des alias historiques de « n » et « size ».
        $aliases = ['count' => 'n', 'format' => 'size'];
        foreach ($aliases as $alias => $target) {
            if (array_key_exists($alias, $options)) {
                $options[$target] ??= $options[$alias];
                unset($options[$alias]);
            }
        }

        $data = $this->client->post('/1/ai/{product_id}/openai/images/generations', array_merge([
            'prompt' => $prompt,
            'model' => $model,
            'n' => config('euria.image.default_count', 1),
            'size' => config('euria.image.default_format', '1024x1024'),
        ], $options));

        return new ImageResponse($data);
    }
}
