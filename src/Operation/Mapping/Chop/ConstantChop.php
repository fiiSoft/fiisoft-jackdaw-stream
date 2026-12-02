<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Operation\Mapping\Chop;

use FiiSoft\Jackdaw\Exception\InvalidParamException;
use FiiSoft\Jackdaw\Operation\Mapping\Chop;

abstract class ConstantChop extends Chop
{
    protected int $length;
    
    final protected function __construct(int $length)
    {
        parent::__construct();
        
        if ($length < 1) {
            throw InvalidParamException::describe('length', $length);
        }
        
        $this->length = $length;
    }
}