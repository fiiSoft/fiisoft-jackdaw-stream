<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper\Adapter;

use FiiSoft\Jackdaw\Mapper\Internal\BaseMapper;
use FiiSoft\Jackdaw\Mapper\Mapper;
use FiiSoft\Jackdaw\Reducer\Reducer;

final class ReducerAdapter extends BaseMapper
{
    private Reducer $reducer;
    
    public function __construct(Reducer $reducer)
    {
        $this->reducer = $reducer;
    }
    
    /**
     * @inheritDoc
     */
    public function map($value, $key = null)
    {
        $this->reducer->reset();
        
        foreach ($value as $v) {
            $this->reducer->consume($v);
        }
        
        return $this->reducer->hasResult() ? $this->reducer->result() : null;
    }
    
    /**
     * @inheritDoc
     */
    public function mapKey($key, $value = null)
    {
        $this->reducer->reset();
        
        foreach ($key as $k) {
            $this->reducer->consume($k);
        }
        
        return $this->reducer->hasResult() ? $this->reducer->result() : null;
    }
    
    protected function buildValueToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            $this->reducer->reset();
            
            foreach ($value as $v) {
                $this->reducer->consume($v);
            }
     
            yield $key => $this->reducer->hasResult() ? $this->reducer->result() : null;
        }
    }
    
    protected function buildValueToKeyMapper(iterable $stream): iterable
    {
        foreach ($stream as $value) {
            $this->reducer->reset();
            
            foreach ($value as $v) {
                $this->reducer->consume($v);
            }
     
            yield $this->reducer->hasResult() ? $this->reducer->result() : null => $value;
        }
    }
    
    public function equals(Mapper $other): bool
    {
        return $other === $this || $other instanceof $this
            && $other->mapperMode === $this->mapperMode
            && $other->reducer->equals($this->reducer);
    }
}