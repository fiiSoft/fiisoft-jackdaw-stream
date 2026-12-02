<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper;

use FiiSoft\Jackdaw\Exception\InvalidParamException;
use FiiSoft\Jackdaw\Mapper\Internal\BaseMapper;

final class MultiMapper extends BaseMapper
{
    /** @var Mapper[]  */
    private array $pattern;
    
    /**
     * @param array<string|int, MapperReady|callable|iterable|array<string|int, MapperReady|callable|iterable|mixed>|mixed> $pattern
     */
    public function __construct(array $pattern)
    {
        if (empty($pattern)) {
            throw InvalidParamException::byName('pattern');
        }
        
        $this->pattern = \array_map(static fn($item): Mapper => Mappers::getAdapter($item), $pattern);
    }
    
    /**
     * @param mixed $value
     * @param mixed $key
     * @return array<string|int, mixed>
     */
    public function map($value, $key = null): array
    {
        return \array_map(static fn(Mapper $mapper) => $mapper->map($value, $key), $this->pattern);
    }
    
    /**
     * @param mixed $key
     * @param mixed $value
     * @return array<int, mixed>
     */
    public function mapKey($key, $value = null): array
    {
        return \array_map(static fn(Mapper $mapper) => $mapper->mapKey($key, $value), $this->pattern);
    }
    
    protected function buildValueToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            yield $key => \array_map(static fn(Mapper $mapper) => $mapper->map($value, $key), $this->pattern);
        }
    }
    
    protected function buildKeyToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            yield $key => \array_map(static fn(Mapper $mapper) => $mapper->map($key, $value), $this->pattern);
        }
    }
    
    public function equals(Mapper $other): bool
    {
        if ($other === $this) {
            return true;
        }
        
        if ($other instanceof $this
            && $other->mapperMode === $this->mapperMode
            && \count($this->pattern) === \count($other->pattern)
        ) {
            $myKeys = \array_keys($this->pattern);
            
            if ($myKeys !== \array_keys($other->pattern)) {
                return false;
            }
            
            foreach ($myKeys as $key) {
                if (!$this->pattern[$key]->equals($other->pattern[$key])) {
                    return false;
                }
            }
            
            return true;
        }
        
        return false;
    }
}