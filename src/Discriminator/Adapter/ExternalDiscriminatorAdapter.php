<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Discriminator\Adapter;

use FiiSoft\Jackdaw\Discriminator\Discriminator;
use FiiSoft\Jackdaw\Published\DiscriminatorApi;

final class ExternalDiscriminatorAdapter implements Discriminator
{
    private DiscriminatorApi $discriminator;
    
    public function __construct(DiscriminatorApi $discriminator)
    {
        $this->discriminator = $discriminator;
    }
    
    public function classify($value, $key = null)
    {
        return $this->discriminator->classify($value, $key);
    }
    
    public function equals(Discriminator $other): bool
    {
        return $other === $this || $other instanceof $this && $other->discriminator === $this->discriminator;
    }
}