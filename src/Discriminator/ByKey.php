<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Discriminator;

use FiiSoft\Jackdaw\Discriminator\Internal\StatelessDiscriminator;

final class ByKey extends StatelessDiscriminator
{
    /**
     * @inheritDoc
     */
    public function classify($value, $key = null)
    {
        return $key;
    }
}