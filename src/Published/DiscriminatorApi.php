<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Published;

use FiiSoft\Jackdaw\Discriminator\DiscriminatorReady;

interface DiscriminatorApi extends DiscriminatorReady
{
    /**
     * @param mixed $value
     * @param mixed $key
     * @return string|int|bool used to classify an item into a certain group; the bool-type result is cast to int
     */
    public function classify($value, $key);
}