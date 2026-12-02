<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper;

use FiiSoft\Jackdaw\Exception\InvalidParamException;
use FiiSoft\Jackdaw\Internal\Helper;
use FiiSoft\Jackdaw\Mapper\Internal\BaseMapper;

final class ReorderKeys extends BaseMapper
{
    /** @var array<string|int> */
    private array $fields;
    
    /**
     * @param array<string|int> $fields
     */
    public function __construct(array $fields)
    {
        if (Helper::areFieldsValid($fields)) {
            $this->fields = $fields;
        } else {
            throw InvalidParamException::describe('fields', $fields);
        }
    }
    
    /**
     * @return array<string|int, mixed>
     */
    public function map($value, $key = null): array
    {
        $result = [];
        
        foreach ($this->fields as $field) {
            $result[$field] = $value[$field];
            unset($value[$field]);
        }
        
        return $result + $value;
    }
    
    /**
     * @inheritDoc
     */
    public function mapKey($key, $value = null)
    {
        $result = [];
        
        foreach ($this->fields as $field) {
            $result[$field] = $key[$field];
            unset($key[$field]);
        }
        
        return $result + $key;
    }
    
    protected function buildValueToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            $result = [];
            
            foreach ($this->fields as $field) {
                $result[$field] = $value[$field];
                unset($value[$field]);
            }
            
            yield $key => $result + $value;
        }
    }
    
    public function equals(Mapper $other): bool
    {
        return $other === $this || $other instanceof $this
            && $other->mapperMode === $this->mapperMode
            && $other->fields === $this->fields;
    }
}