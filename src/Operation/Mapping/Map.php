<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Operation\Mapping;

use FiiSoft\Jackdaw\Mapper\Internal\ChainOfMappers;
use FiiSoft\Jackdaw\Mapper\Mapper;
use FiiSoft\Jackdaw\Mapper\ReindexKeys\ReindexKeysSimple;
use FiiSoft\Jackdaw\Mapper\Slice;
use FiiSoft\Jackdaw\Operation\Internal\BaseOperation;

abstract class Map extends BaseOperation
{
    protected Mapper $mapper, $last;
    
    protected function __construct(Mapper $mapper)
    {
        $this->mapper = $mapper;
        $this->last = $mapper;
    }
    
    final public function buildStream(iterable $stream): iterable
    {
        return $this->mapper->buildStream($stream);
    }
    
    final public function mapper(): Mapper
    {
        return $this->mapper;
    }
    
    final public function mergeWith(Map $other): bool
    {
        if ($other instanceof $this) {
            return $this->customMerge($other)
                || $this->generalMerge($other)
                || $this->chainMerge($other);
        }
        
        return false;
    }
    
    protected function customMerge(Map $other): bool
    {
        if ($this->last instanceof Slice && $other->mapper instanceof ReindexKeysSimple) {
            $this->last->reindex();
            return true;
        }
        
        return false;
    }
    
    private function generalMerge(Map $other): bool
    {
        return $this->last->mergeWith($other->mapper);
    }
    
    private function chainMerge(Map $other): bool
    {
        if ($this->mapper instanceof ChainOfMappers) {
            return $this->mapper->mergeWith($other->mapper);
        }
        
        $this->last = $other->mapper;
        $this->mapper = ChainOfMappers::create($this->mapper, $other->mapper);
        
        return true;
    }
    
    protected function __clone()
    {
        parent::__clone();
        
        $this->mapper = clone $this->mapper;
        $this->last = clone $this->last;
    }
}