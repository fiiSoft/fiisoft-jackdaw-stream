<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Discriminator;

use FiiSoft\Jackdaw\Internal\Helper;

final class Reference implements Discriminator
{
    /** @var mixed REFERENCE */
    private $discriminator;
    
    /**
     * @param mixed $discriminator REFERENCE
     */
    public function __construct(&$discriminator)
    {
        $this->discriminator = &$discriminator;
    }
    
    /**
     * @inheritDoc
     */
    public function classify($value, $key = null)
    {
        return $this->discriminator;
    }
    
    public function equals(Discriminator $other): bool
    {
        return $other === $this || $other instanceof $this
            && Helper::areReferencesTheSame($other->discriminator, $this->discriminator);
    }
}