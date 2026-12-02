<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper;

use FiiSoft\Jackdaw\Internal\Helper;
use FiiSoft\Jackdaw\Mapper\Internal\BaseMapper;

final class MapField extends BaseMapper
{
    private Mapper $mapper;
    
    /** @var string|int */
    private $field;
    
    /**
     * @param string|int $field
     */
    public function __construct($field, Mapper $mapper)
    {
        $this->field = Helper::validField($field, 'field');
        $this->mapper = $mapper;
    }
    
    /**
     * @inheritDoc
     */
    public function map($value, $key = null)
    {
        $value[$this->field] = $this->mapper->map($value[$this->field], $key);
        
        return $value;
    }
    
    /**
     * @inheritDoc
     */
    public function mapKey($key, $value = null)
    {
        $key[$this->field] = $this->mapper->mapKey($key[$this->field], $value);
        
        return $key;
    }
    
    protected function buildValueToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            $value[$this->field] = $this->mapper->map($value[$this->field], $key);
            
            yield $key => $value;
        }
    }
    
    protected function buildValueToKeyMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            $copy = $value;
            $copy[$this->field] = $this->mapper->map($value[$this->field], $key);
            
            yield $copy => $value;
        }
    }
    
    protected function buildKeyToKeyMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            $key[$this->field] = $this->mapper->map($key[$this->field], $value);
            
            yield $key => $value;
        }
    }
    
    protected function buildKeyToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            $copy = $key;
            $copy[$this->field] = $this->mapper->map($key[$this->field], $value);
            
            yield $key => $copy;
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