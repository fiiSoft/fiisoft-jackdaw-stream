<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper\Adapter\GAState;

use FiiSoft\Jackdaw\Mapper\Adapter\IteratorAdapter;

final class GAStateStart extends GAState
{
    public function __construct(IteratorAdapter $mapper, \Iterator $source)
    {
        parent::__construct($mapper, $source);
    }
    
    /**
     * @inheritDoc
     */
    public function map($value)
    {
        $this->source->rewind();
        
        if ($this->source->valid()) {
            $this->transitToWork();
            
            return $this->source->current();
        }
        
        $this->transitToStop();
        
        return $value;
    }
}