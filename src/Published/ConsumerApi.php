<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Published;

use FiiSoft\Jackdaw\Consumer\ConsumerReady;

interface ConsumerApi extends ConsumerReady
{
    /**
     * @param mixed $value
     * @param mixed $key
     */
    public function consume($value, $key): void;
}