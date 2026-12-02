<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper;

use FiiSoft\Jackdaw\Exception\InvalidParamException;
use FiiSoft\Jackdaw\Internal\Helper;
use FiiSoft\Jackdaw\Mapper\Exception\MapperExceptionFactory;
use FiiSoft\Jackdaw\Mapper\Internal\BaseMapper;

final class Remove extends BaseMapper
{
    /** @var array<string|int> */
    private array $fields = [];
    
    /**
     * @param array<string|int>|string|int $fields
     */
    public function __construct($fields)
    {
        if (Helper::areFieldsValid($fields)) {
            $this->setFields(\is_array($fields) ? $fields : [$fields]);
        } else {
            throw InvalidParamException::describe('fields', $fields);
        }
    }
    
    /**
     * @param array<string|int> $fields
     */
    private function setFields(array $fields): void
    {
        $this->fields = \array_fill_keys($fields, 0);
        
        \ksort($this->fields);
    }
    
    /**
     * @inheritDoc
     */
    public function map($value, $key = null)
    {
        if (\is_array($value)) {
            return \array_diff_key($value, $this->fields);
        }
    
        if ($value instanceof \ArrayAccess) {
            foreach ($this->fields as $field => $_) {
                unset($value[$field]);
            }
            
            return $value;
        }
    
        throw MapperExceptionFactory::cannotRemoveFieldFrom($value);
    }
    
    /**
     * @inheritDoc
     */
    public function mapKey($key, $value = null)
    {
        if (\is_array($key)) {
            return \array_diff_key($key, $this->fields);
        }
    
        if ($key instanceof \ArrayAccess) {
            foreach ($this->fields as $field => $_) {
                unset($key[$field]);
            }
            
            return $key;
        }
    
        throw MapperExceptionFactory::cannotRemoveFieldFrom($key);
    }
    
    protected function buildValueToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            if (\is_array($value)) {
                yield $key => \array_diff_key($value, $this->fields);
            } elseif ($value instanceof \ArrayAccess) {
                foreach ($this->fields as $field => $_) {
                    unset($value[$field]);
                }
                
                yield $key => $value;
            } else {
                throw MapperExceptionFactory::cannotRemoveFieldFrom($value);
            }
        }
    }
    
    public function mergeWith(Mapper $other): bool
    {
        if ($other instanceof self) {
            $this->fields += $other->fields;
            \ksort($this->fields);
            return true;
        }
        
        return false;
    }
    
    public function equals(Mapper $other): bool
    {
        return $other === $this || $other instanceof $this
            && $other->mapperMode === $this->mapperMode
            && $other->fields === $this->fields;
    }
}