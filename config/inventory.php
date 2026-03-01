<?php

return [
    'cache_ttl_seconds' => (int) env('INVENTORY_CACHE_TTL_SECONDS', 60),
    'low_stock_threshold' => (int) env('INVENTORY_LOW_STOCK_THRESHOLD', 5),
];

