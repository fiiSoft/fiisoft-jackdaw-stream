<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper\Extract;

use FiiSoft\Jackdaw\Exception\InvalidParamException;
use FiiSoft\Jackdaw\Internal\Helper;
use FiiSoft\Jackdaw\Mapper\Extract;
use FiiSoft\Jackdaw\Mapper\Mapper;

final class MultiExtract extends Extract
{
    /** @var array<string|int> */
    private array $fields;
    
    /**
     * @param array<string|int> $fields
     * @param mixed|null $orElse
     */
    protected function __construct(array $fields, $orElse = null)
    {
        parent::__construct($orElse);
        
        if (Helper::areFieldsValid($fields)) {
            $this->fields = $fields;
        } else {
            throw InvalidParamException::describe('fields', $fields);
        }
    }
    
    /**
     * @param mixed $value
     * @param mixed $key
     * @return array<string|int, mixed>
     */
    public function map($value, $key = null): array
    {
        $result = [];
        
        foreach ($this->fields as $field) {
            $result[$field] = $value[$field] ?? $this->orElse;
        }
        
        return $result;
    }
    
    /**
     * @return array<string|int, mixed>
     */
    public function mapKey($key, $value = null): array
    {
        $result = [];
        
        foreach ($this->fields as $field) {
            $result[$field] = $key[$field] ?? $this->orElse;
        }
        
        return $result;
    }
    
    protected function buildValueToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            $result = [];
            
            foreach ($this->fields as $field) {
                $result[$field] = $value[$field] ?? $this->orElse;
            }
            
            yield $key => $result;
        }
    }
    
    public function equals(Mapper $other): bool
    {
        return $other === $this || $other instanceof $this
            && $other->mapperMode === $this->mapperMode
            && $other->fields === $this->fields
            && $other->orElse === $this->orElse;
    }
}