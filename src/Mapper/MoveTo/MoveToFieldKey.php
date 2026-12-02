<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper\MoveTo;

use FiiSoft\Jackdaw\Internal\Helper;
use FiiSoft\Jackdaw\Mapper\Mapper;
use FiiSoft\Jackdaw\Mapper\MoveTo;

final class MoveToFieldKey extends MoveTo
{
    /** @var int|string */
    private $key;
    
    /**
     * @param string|int $field
     * @param string|int $key
     */
    protected function __construct($field, $key)
    {
        parent::__construct($field);
        
        $this->key = Helper::validField($key, 'key');
    }
    
    /**
     * @param mixed $value
     * @param mixed $key
     * @return array<string|int, mixed>
     */
    public function map($value, $key = null): array
    {
        return [
            $this->key  => $key,
            $this->field => $value,
        ];
    }
    
    /**
     * @param mixed $key
     * @param mixed $value
     * @return array<string|int, mixed>
     */
    public function mapKey($key, $value = null): array
    {
        return [
            $this->key  => $key,
            $this->field => $key,
        ];
    }
    
    protected function buildValueToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            yield $key => [$this->key => $key, $this->field => $value];
        }
    }
    
    public function equals(Mapper $other): bool
    {
        return $other === $this || $other instanceof $this
            && $other->mapperMode === $this->mapperMode
            && $other->field === $this->field
            && $other->key === $this->key;
    }
}