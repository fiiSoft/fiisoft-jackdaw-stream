<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper;

use FiiSoft\Jackdaw\Internal\Helper;
use FiiSoft\Jackdaw\Mapper\Internal\BaseMapper;

final class Complete extends BaseMapper
{
    private Mapper $mapper;
    
    /** @var string|int */
    private $field;
    
    /**
     * @param string|int $field
     * @param MapperReady|callable|iterable|array<string|int, MapperReady|callable|iterable|mixed>|mixed $mapper
     */
    public function __construct($field, $mapper)
    {
        $this->field = Helper::validField($field, 'field');
        $this->mapper = Mappers::getAdapter($mapper);
    }
    
    /**
     * @inheritDoc
     */
    public function map($value, $key = null)
    {
        if (\is_array($value) || $value instanceof \ArrayAccess) {
            if (!isset($value[$this->field])) {
                $value[$this->field] = $this->mapper->map($value, $key);
            }
            
            return $value;
        }
        
        return [
            $key => $value,
            $this->field => $this->mapper->map($value, $key),
        ];
    }
    
    /**
     * @inheritDoc
     */
    public function mapKey($key, $value = null)
    {
        if (\is_array($key) || $key instanceof \ArrayAccess) {
            if (!isset($key[$this->field])) {
                $key[$this->field] = $this->mapper->mapKey($key, $value);
            }
            
            return $key;
        }
        
        return [
            $key => $key,
            $this->field => $this->mapper->mapKey($key, $value),
        ];
    }
    
    protected function buildValueToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            if (\is_array($value) || $value instanceof \ArrayAccess) {
                if (!isset($value[$this->field])) {
                    $value[$this->field] = $this->mapper->map($value, $key);
                }
            } else {
                $value = [
                    $key => $value,
                    $this->field => $this->mapper->map($value, $key),
                ];
            }
            
            yield $key => $value;
        }
    }
    
    public function equals(Mapper $other): bool
    {
        return $other === $this || $other instanceof $this
            && $other->mapperMode === $this->mapperMode
            && $other->field === $this->field
            && $other->mapper->equals($this->mapper);
    }
}