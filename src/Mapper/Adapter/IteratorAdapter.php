<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper\Adapter;

use FiiSoft\Jackdaw\Mapper\Adapter\GAState\GAState;
use FiiSoft\Jackdaw\Mapper\Adapter\GAState\GAStateStart;
use FiiSoft\Jackdaw\Mapper\Internal\BaseMapper;
use FiiSoft\Jackdaw\Mapper\Mapper;

final class IteratorAdapter extends BaseMapper
{
    private \Iterator $source;
    private GAState $state;
    
    public function __construct(\Iterator $source)
    {
        $this->source = $source;
        
        $this->initState();
    }
    
    /**
     * @inheritDoc
     */
    public function map($value, $key = null)
    {
        return $this->state->map($value);
    }
    
    /**
     * @inheritDoc
     */
    public function mapKey($key, $value = null)
    {
        return $this->state->map($key);
    }
    
    protected function buildValueToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            yield $key => $this->state->map($value);
        }
    }
    
    protected function buildValueToKeyMapper(iterable $stream): iterable
    {
        foreach ($stream as $value) {
            yield $this->state->map($value) => $value;
        }
    }
    
    protected function buildKeyToKeyMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            yield $this->state->map($key) => $value;
        }
    }
    
    protected function buildKeyToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $_) {
            yield $key => $this->state->map($key);
        }
    }
    
    public function equals(Mapper $other): bool
    {
        return $other === $this || $other instanceof $this
            && $other->mapperMode === $this->mapperMode
            && $other->source === $this->source;
    }
    
    public function __clone()
    {
        $this->initState();
    }
    
    private function initState(): void
    {
        $this->setGAState(new GAStateStart($this, $this->source));
    }
    
    public function setGAState(GAState $state): void
    {
        $this->state = $state;
    }
}