<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Published;

use FiiSoft\Jackdaw\Filter\FilterReady;

interface FilterApi extends FilterReady
{
    /**
     * @param mixed $value what exactly is passed as an argument depends on the caller
     */
    public function accept($value): bool;
}