<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper\Internal;

use FiiSoft\Jackdaw\Exception\InvalidParamException;
use FiiSoft\Jackdaw\Mapper\Mapper;

trait FieldCastMapper
{
    /** @var array<string|int> */
    protected array $fields;
    
    /**
     * @param array<string|int>|string|int $fields
     */
    final protected function __construct($fields)
    {
        if ($fields === null || $fields === []) {
            throw InvalidParamException::describe('fields', $fields);
        }
        
        $this->fields = \is_array($fields) ? $fields : [$fields];
        \sort($this->fields);
    }
    
    final public function equals(Mapper $other): bool
    {
        return $other === $this || $other instanceof $this
            && $other->mapperMode === $this->mapperMode
            && $this->fields === $other->fields;
    }
    
    final public function mergeWith(Mapper $other): bool
    {
        if ($other instanceof $this) {
            $this->fields = \array_unique(\array_merge($this->fields, $other->fields), \SORT_REGULAR);
            \sort($this->fields);
            return true;
        }
        
        return false;
    }
}