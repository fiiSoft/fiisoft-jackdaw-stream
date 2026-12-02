<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper\Internal;

use FiiSoft\Jackdaw\Mapper\Mapper;

abstract class StatelessMapper extends BaseMapper
{
    /**
     * @inheritDoc
     */
    final public function equals(Mapper $other): bool
    {
        return $other === $this || $other instanceof $this && $other->mapperMode === $this->mapperMode;
    }
}