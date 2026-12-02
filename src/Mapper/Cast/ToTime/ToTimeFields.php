<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper\Cast\ToTime;

use FiiSoft\Jackdaw\Exception\InvalidParamException;
use FiiSoft\Jackdaw\Mapper\Cast\ToTime;
use FiiSoft\Jackdaw\Mapper\Mapper;

final class ToTimeFields extends ToTime
{
    /** @var array<string|int> */
    private array $fields;
    
    /**
     * @param array<string|int>|string|int $fields
     */
    protected function __construct($fields)
    {
        if ($fields === null || $fields === []) {
            throw InvalidParamException::describe('fields', $fields);
        }
        
        $this->fields = \is_array($fields) ? $fields : [$fields];
    }
    
    /**
     * @inheritDoc
     */
    public function map($value, $key = null)
    {
        foreach ($this->fields as $field) {
            $value[$field] = $this->cast($value[$field]);
        }
        
        return $value;
    }
    
    /**
     * @inheritDoc
     */
    public function mapKey($key, $value = null)
    {
        foreach ($this->fields as $field) {
            $key[$field] = $this->cast($key[$field]);
        }
        
        return $key;
    }
    
    protected function buildValueToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            foreach ($this->fields as $field) {
                $value[$field] = $this->cast($value[$field]);
            }
            
            yield $key => $value;
        }
    }
    
    public function equals(Mapper $other): bool
    {
        return $other === $this || $other instanceof $this
            && $other->mapperMode === $this->mapperMode
            && $this->fields === $other->fields
            && $this->areFormatAndTimeZoneTheSameAsIn($other);
    }
    
    public function mergeWith(Mapper $other): bool
    {
        if ($other instanceof $this && $this->areFormatAndTimeZoneTheSameAsIn($other)) {
            $this->fields = \array_unique(\array_merge($this->fields, $other->fields), \SORT_REGULAR);
            return true;
        }
        
        return false;
    }
}