<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Discriminator;

use FiiSoft\Jackdaw\Discriminator\Internal\StatelessDiscriminator;

final class ByValue extends StatelessDiscriminator
{
    /**
     * @inheritDoc
     */
    public function classify($value, $key = null)
    {
        return $value;
    }
}