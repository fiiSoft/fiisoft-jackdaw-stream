<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper;

use FiiSoft\Jackdaw\Mapper\Internal\BaseMapper;

final class ApplyForEach extends BaseMapper
{
    private Mapper $mapper;
    
    /**
     * @param MapperReady|callable|iterable|array<string|int, MapperReady|callable|iterable|mixed>|mixed $mapper
     */
    public function __construct($mapper)
    {
        $this->mapper = Mappers::getAdapter($mapper);
    }
    
    /**
     * @inheritDoc
     */
    public function map($value, $key = null)
    {
        foreach ($value as $k => $v) {
            $value[$k] = $this->mapper->map($v, $k);
        }
        
        return $value;
    }
    
    /**
     * @inheritDoc
     */
    public function mapKey($key, $value = null)
    {
        foreach ($key as $k => $v) {
            $key[$k] = $this->mapper->map($v, $k);
        }
        
        return $key;
    }
    
    protected function buildValueToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            foreach ($value as $k => $v) {
                $value[$k] = $this->mapper->map($v, $k);
            }
            
            yield $key => $value;
        }
    }
    
    public function equals(Mapper $other): bool
    {
        return $other === $this || $other instanceof $this
            && $other->mapperMode === $this->mapperMode
            && $other->mapper->equals($this->mapper);
    }
}