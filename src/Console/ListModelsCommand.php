<?php

namespace MartinLechene\Euria\Console;

use Exception;
use Illuminate\Console\Command;
use MartinLechene\Euria\EuriaManager;

class ListModelsCommand extends Command
{
    protected $signature = 'euria:models {family=openai : openai, cohere ou anthropic}';

    protected $description = 'List available models on the Infomaniak API';

    public function handle(EuriaManager $euria): int
    {
        try {
            /** @var string $family */
            $family = $this->argument('family');
            $models = $euria->models($family);
        } catch (Exception $e) {
            $this->error('Error: ' . $e->getMessage());

            return 1;
        }

        $this->info('Available Infomaniak AI Services models (' . $this->argument('family') . '):');
        $this->table(
            ['Model', 'Owner'],
            array_map(fn ($model) => [$model['id'] ?? '?', $model['owned_by'] ?? ''], $models),
        );

        return 0;
    }
}
