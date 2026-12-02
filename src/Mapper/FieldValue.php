<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper;

use FiiSoft\Jackdaw\Internal\Helper;
use FiiSoft\Jackdaw\Mapper\Internal\BaseMapper;
use FiiSoft\Jackdaw\Mapper\Internal\Descriptor\CanReplaceSimpleCopy;

final class FieldValue extends BaseMapper implements CanReplaceSimpleCopy
{
    /** @var string|int */
    private $field;
    
    /**
     * @param string|int $field
     */
    public function __construct($field)
    {
        $this->field = Helper::validField($field, 'field');
    }
    
    /**
     * @inheritDoc
     */
    public function map($value, $key = null)
    {
        return $value[$this->field];
    }
    
    /**
     * @inheritDoc
     */
    public function mapKey($key, $value = null)
    {
        return $key[$this->field];
    }
    
    protected function buildValueToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            yield $key => $value[$this->field];
        }
    }
    
    protected function buildValueToKeyMapper(iterable $stream): iterable
    {
        foreach ($stream as $value) {
            yield $value[$this->field] => $value;
        }
    }
    
    public function mergeWith(Mapper $other): bool
    {
        if ($other instanceof self) {
            $this->field = $other->field;
            return true;
        }
        
        return false;
    }
    
    public function equals(Mapper $other): bool
    {
        return $other === $this || $other instanceof $this
            && $other->mapperMode === $this->mapperMode
            && $other->field === $this->field;
    }
}