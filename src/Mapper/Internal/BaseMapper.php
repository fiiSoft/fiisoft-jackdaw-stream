<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper\Internal;

use FiiSoft\Jackdaw\Mapper\Mapper;
use FiiSoft\Jackdaw\Mapper\MapperMode;
use FiiSoft\Jackdaw\Mapper\Mappers;

abstract class BaseMapper implements Mapper
{
    /** @var int working mode */
    protected int $mapperMode = MapperMode::VALUE_TO_VALUE;
    
    /**
     * @inheritDoc
     */
    public function mergeWith(Mapper $other): bool
    {
        return false;
    }
    
    /**
     * @inheritDoc
     */
    final public function inMode(int $mapperMode): Mapper
    {
        $mapperMode = OperatingMode::get($mapperMode);
        
        if ($this->mapperMode === $mapperMode) {
            return $this;
        }
        
        $copy = clone $this;
        $copy->mapperMode = $mapperMode;
        
        return $copy;
    }
    
    /**
     * @inheritDoc
     */
    final public function buildStream(iterable $stream): iterable
    {
        switch ($this->mapperMode) {
            case MapperMode::VALUE_TO_VALUE: return $this->buildValueToValueMapper($stream);
            case MapperMode::VALUE_TO_KEY: return $this->buildValueToKeyMapper($stream);
            case MapperMode::KEY_TO_KEY: return $this->buildKeyToKeyMapper($stream);
            default: return $this->buildKeyToValueMapper($stream);
        }
    }
    
    /**
     * @param iterable<mixed, mixed> $stream
     * @return iterable<mixed, mixed>
     */
    protected function buildValueToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            yield $key => $this->map($value, $key);
        }
    }
    
    /**
     * @param iterable<mixed, mixed> $stream
     * @return iterable<mixed, mixed>
     */
    protected function buildValueToKeyMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            yield $this->map($value, $key) => $value;
        }
    }
    
    /**
     * @param iterable<mixed, mixed> $stream
     * @return iterable<mixed, mixed>
     */
    protected function buildKeyToKeyMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            yield $this->mapKey($key, $value) => $value;
        }
    }
    
    /**
     * @param iterable<mixed, mixed> $stream
     * @return iterable<mixed, mixed>
     */
    protected function buildKeyToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            yield $key => $this->mapKey($key, $value);
        }
    }
    
    /**
     * @inheritDoc
     */
    final public function then($next): Mapper
    {
        if ($next === $this) {
            return $this;
        }
        
        if (! $next instanceof Mapper) {
            $next = Mappers::getAdapter($next, $this->mapperMode);
        }
        
        return ChainOfMappers::create($this, $next);
    }
    
    final public function getMode(): int
    {
        return $this->mapperMode;
    }
}