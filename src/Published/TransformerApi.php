<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Published;

use FiiSoft\Jackdaw\Transformer\TransformerReady;

interface TransformerApi extends TransformerReady
{
    /**
     * @param mixed $value
     * @param string|int $key
     * @return mixed
     */
    public function transform($value, $key);
}