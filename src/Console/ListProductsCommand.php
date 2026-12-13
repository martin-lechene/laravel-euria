<?php

namespace MartinLechene\Euria\Console;

use Exception;
use Illuminate\Console\Command;
use MartinLechene\Euria\EuriaManager;

class ListProductsCommand extends Command
{
    protected $signature = 'euria:products';

    protected $description = 'List the Infomaniak AI Services products (product ids) available to your token';

    public function handle(EuriaManager $euria): int
    {
        try {
            $products = $euria->products();
        } catch (Exception $e) {
            $this->error('Error: ' . $e->getMessage());

            return 1;
        }

        $this->table(
            ['Product id', 'Name'],
            array_map(fn ($product) => [$product['id'] ?? '?', $product['name'] ?? $product['customer_name'] ?? ''], $products),
        );

        return 0;
    }
}
