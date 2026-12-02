<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Operation\Mapping\Chop;

use FiiSoft\Jackdaw\Operation\Mapping\Chop;
use FiiSoft\Jackdaw\ValueRef\IntValue;

abstract class VolatileChop extends Chop
{
    protected IntValue $length;
    
    protected int $size = 0;
    
    final protected function __construct(IntValue $length)
    {
        parent::__construct();
        
        $this->length = $length;
    }
}