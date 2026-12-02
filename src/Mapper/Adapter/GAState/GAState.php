<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper\Adapter\GAState;

use FiiSoft\Jackdaw\Mapper\Adapter\IteratorAdapter;

abstract class GAState
{
    protected \Iterator $source;
    
    private IteratorAdapter $mapper;
    
    protected function __construct(IteratorAdapter $mapper, \Iterator $source)
    {
        $this->source = $source;
        $this->mapper = $mapper;
    }
    
    final protected function transitToWork(): void
    {
        $this->mapper->setGAState(new GAStateWork($this->mapper, $this->source));
    }
    
    final protected function transitToStop(): void
    {
        $this->mapper->setGAState(new GAStateStop($this->mapper, $this->source));
    }
    
    /**
     * @param mixed $value
     * @return mixed
     */
    abstract public function map($value);
}