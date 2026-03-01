<?php

declare(strict_types=1);

use App\Application\DTOs\TransferStockCommand;
use App\Application\UseCases\TransferStockUseCase;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[$from, $to, $item, $qty, $key] = array_slice($argv, 1) + [null, null, null, null, null];

try {
    /** @var TransferStockUseCase $useCase */
    $useCase = $app->make(TransferStockUseCase::class);

    $result = $useCase->execute(new TransferStockCommand(
        fromWarehouseId: (int) $from,
        toWarehouseId: (int) $to,
        inventoryItemId: (int) $item,
        quantity: (int) $qty,
        idempotencyKey: $key !== null ? (string) $key : null,
    ));

    fwrite(STDOUT, json_encode([
        'ok' => true,
        'transfer_id' => $result->transferId,
    ]).PHP_EOL);
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, $e::class.': '.$e->getMessage().PHP_EOL);
    exit(1);
}

