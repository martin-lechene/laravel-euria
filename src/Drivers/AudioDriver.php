<?php

namespace MartinLechene\Euria\Drivers;

use MartinLechene\Euria\Client\InfomaniakHttpClient;
use MartinLechene\Euria\Exceptions\EuriaException;
use MartinLechene\Euria\Responses\AudioResponse;

class AudioDriver
{
    public function __construct(
        protected InfomaniakHttpClient $client,
    ) {}

    /**
     * Transcrit un fichier audio. La route Infomaniak est asynchrone : par défaut on attend le résultat
     * (options « wait », « poll_interval », « max_wait »). Avec wait=false, la réponse ne contient que le batch_id.
     */
    public function transcribe(
        string $audioPath,
        ?string $model = null,
        array $options = [],
    ): AudioResponse {
        $wait = (bool) ($options['wait'] ?? true);
        $pollInterval = (float) ($options['poll_interval'] ?? 2.0);
        $maxWait = (float) ($options['max_wait'] ?? 300.0);
        unset($options['wait'], $options['poll_interval'], $options['max_wait']);

        $batchId = $this->dispatch($audioPath, $model, $options);

        if (! $wait) {
            return new AudioResponse(['batch_id' => $batchId]);
        }

        return $this->waitFor($batchId, $pollInterval, $maxWait);
    }

    /**
     * Envoie le fichier et retourne l'identifiant du batch asynchrone.
     */
    public function dispatch(string $audioPath, ?string $model = null, array $options = []): string
    {
        $model ??= config('euria.defaults.audio', 'whisper');

        $handle = fopen($audioPath, 'r');
        if ($handle === false) {
            throw new EuriaException("Unable to open audio file: {$audioPath}");
        }

        $multipart = [
            ['name' => 'model', 'contents' => $model],
            ['name' => 'file', 'contents' => $handle, 'filename' => basename($audioPath)],
        ];

        // language, prompt, response_format, timestamp_granularities[], chunk_length, etc.
        foreach ($options as $name => $value) {
            if (is_array($value)) {
                foreach ($value as $item) {
                    $multipart[] = ['name' => $name . '[]', 'contents' => is_scalar($item) ? (string) $item : ''];
                }

                continue;
            }

            $multipart[] = ['name' => (string) $name, 'contents' => is_bool($value) ? ($value ? 'true' : 'false') : (is_scalar($value) ? (string) $value : '')];
        }

        $data = $this->client->postMultipart('/1/ai/{product_id}/openai/audio/transcriptions', $multipart);

        // Anciennes réponses synchrones (texte direct) : on les renvoie telles quelles.
        $batchId = $data['batch_id'] ?? $data['data']['batch_id'] ?? null;
        if (! is_string($batchId) || $batchId === '') {
            throw new EuriaException('Transcription response has no batch_id.');
        }

        return $batchId;
    }

    /**
     * Statut brut d'un batch (status, url, file_name, data…).
     */
    public function result(string $batchId): array
    {
        $response = $this->client->get('/1/ai/{product_id}/results/' . $batchId);

        /** @var array $data */
        $data = $response['data'] ?? $response;

        return $data;
    }

    public function waitFor(string $batchId, float $pollInterval = 2.0, float $maxWait = 300.0): AudioResponse
    {
        $start = microtime(true);

        while (true) {
            $result = $this->result($batchId);
            $status = $result['status'] ?? 'pending';

            if ($status === 'success') {
                return new AudioResponse(array_merge($this->normalise($result['data'] ?? null), ['batch_id' => $batchId]));
            }

            if (in_array($status, ['failed', 'cancelled'], true)) {
                throw new EuriaException("Transcription {$batchId} {$status}.");
            }

            if ((microtime(true) - $start) >= $maxWait) {
                throw new EuriaException("Transcription {$batchId} still {$status} after {$maxWait}s.");
            }

            if ($pollInterval > 0) {
                usleep((int) ($pollInterval * 1_000_000));
            }
        }
    }

    /**
     * Le champ « data » peut être une chaîne ou un tableau (json / verbose_json).
     */
    protected function normalise(mixed $data): array
    {
        if (is_string($data)) {
            $decoded = json_decode($data, true);

            return is_array($decoded) ? $decoded : ['text' => $data];
        }

        return is_array($data) ? $data : [];
    }
}
