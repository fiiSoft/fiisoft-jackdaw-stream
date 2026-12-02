<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper\MoveTo;

use FiiSoft\Jackdaw\Mapper\Mapper;
use FiiSoft\Jackdaw\Mapper\MoveTo;

final class MoveToField extends MoveTo
{
    /**
     * @param mixed $value
     * @param mixed $key
     * @return array<string|int, mixed>
     */
    public function map($value, $key = null): array
    {
        return [$this->field => $value];
    }
    
    /**
     * @return array<string|int, mixed>
     */
    public function mapKey($key, $value = null): array
    {
        return [$this->field => $key];
    }
    
    protected function buildValueToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            yield $key => [$this->field => $value];
        }
    }
    
    protected function buildKeyToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $_) {
            yield $key => [$this->field => $key];
        }
    }
    
    public function equals(Mapper $other): bool
    {
        return $other === $this || $other instanceof $this
            && $other->mapperMode === $this->mapperMode
            && $other->field === $this->field;
    }
}