<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Discriminator\Internal;

use FiiSoft\Jackdaw\Discriminator\Discriminator;

abstract class StatelessDiscriminator implements Discriminator
{
    final public function equals(Discriminator $other): bool
    {
        return $other instanceof $this;
    }
}