<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Operation\Mapping;

use FiiSoft\Jackdaw\Operation\Internal\BaseOperation;
use FiiSoft\Jackdaw\Operation\Mapping\Chop\ConstantChopKeepKeys;
use FiiSoft\Jackdaw\Operation\Mapping\Chop\ConstantChopReindexKeys;
use FiiSoft\Jackdaw\Operation\Mapping\Chop\VolatileChopKeepKeys;
use FiiSoft\Jackdaw\Operation\Mapping\Chop\VolatileChopReindexKeys;
use FiiSoft\Jackdaw\Producer\Producer;
use FiiSoft\Jackdaw\Stream;
use FiiSoft\Jackdaw\ValueRef\IntValue;

abstract class Chop extends BaseOperation implements Producer
{
    protected string $source = '';
    protected ?string $remnant = null;
    protected int $remainder = 0;
    
    final public static function create(IntValue $length, bool $reindex = true): self
    {
        if ($length->isConstant()) {
            return $reindex
                ? new ConstantChopReindexKeys($length->int())
                : new ConstantChopKeepKeys($length->int());
        }
     
        return $reindex
            ? new VolatileChopReindexKeys($length)
            : new VolatileChopKeepKeys($length);
    }
    
    protected function __construct()
    {
    }
    
    final public function stream(): Stream
    {
        //this method is here only to satisfied Producer interface
        //@codeCoverageIgnoreStart
        return Stream::from($this);
        //@codeCoverageIgnoreEnd
    }
    
    public function destroy(): void
    {
        parent::destroy();
        
        $this->source = '';
        $this->remnant = null;
    }
}