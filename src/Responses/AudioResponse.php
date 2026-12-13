<?php

namespace MartinLechene\Euria\Responses;

use Stringable;

class AudioResponse implements Stringable
{
    public readonly string $text;

    public readonly ?string $language;

    public readonly ?float $duration;

    public readonly ?string $batchId;

    public function __construct(array $data)
    {
        $this->text = (string) ($data['text'] ?? '');
        $this->language = $data['language'] ?? null;
        $this->duration = isset($data['duration']) ? (float) $data['duration'] : null;
        $this->batchId = $data['batch_id'] ?? null;
    }

    public function __toString(): string
    {
        return $this->text;
    }
}
