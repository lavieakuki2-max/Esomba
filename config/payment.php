<?php
declare(strict_types=1);

return [
    'bank_name' => getenv('ESOMBA_BANK_NAME') ?: '',
    'account_usd' => getenv('ESOMBA_ACCOUNT_USD') ?: '',
    'account_cdf' => getenv('ESOMBA_ACCOUNT_CDF') ?: '',
    'swift' => getenv('ESOMBA_BANK_SWIFT') ?: '',
];
