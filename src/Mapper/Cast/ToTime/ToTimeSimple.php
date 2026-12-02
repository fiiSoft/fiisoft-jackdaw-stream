<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper\Cast\ToTime;

use FiiSoft\Jackdaw\Mapper\Cast\ToTime;
use FiiSoft\Jackdaw\Mapper\Mapper;

final class ToTimeSimple extends ToTime
{
    /**
     * @inheritDoc
     */
    public function map($value, $key = null): \DateTimeImmutable
    {
        return $this->cast($value);
    }
    
    /**
     * @inheritDoc
     */
    public function mapKey($key, $value = null): \DateTimeImmutable
    {
        return $this->cast($key);
    }
    
    protected function buildValueToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            yield $key => $this->cast($value);
        }
    }
    
    protected function buildKeyToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $_) {
            yield $key => $this->cast($key);
        }
    }
    
    public function equals(Mapper $other): bool
    {
        return $other === $this || $other instanceof $this
            && $other->mapperMode === $this->mapperMode
            && $this->areFormatAndTimeZoneTheSameAsIn($other);
    }
    
    public function mergeWith(Mapper $other): bool
    {
        return $other instanceof $this && $this->areFormatAndTimeZoneTheSameAsIn($other);
    }
}