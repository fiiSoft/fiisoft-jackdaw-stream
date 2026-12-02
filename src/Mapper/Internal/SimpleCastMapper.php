<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper\Internal;

use FiiSoft\Jackdaw\Mapper\Mapper;

trait SimpleCastMapper
{
    final public function equals(Mapper $other): bool
    {
        return $other === $this || $other instanceof $this && $other->mapperMode === $this->mapperMode;
    }
    
    final public function mergeWith(Mapper $other): bool
    {
        return $other instanceof $this;
    }
}