<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper\Cast\ToFloat;

use FiiSoft\Jackdaw\Mapper\Internal\SimpleCastMapper;
use FiiSoft\Jackdaw\Mapper\Cast\ToFloat;

final class ToFloatSimple extends ToFloat
{
    use SimpleCastMapper;
    
    /**
     * @inheritDoc
     */
    public function map($value, $key = null): float
    {
        return (float) $value;
    }
    
    /**
     * @inheritDoc
     */
    public function mapKey($key, $value = null): float
    {
        return (float) $key;
    }
    
    protected function buildValueToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            yield $key => (float) $value;
        }
    }
    
    protected function buildValueToKeyMapper(iterable $stream): iterable
    {
        foreach ($stream as $value) {
            yield (float) $value => $value;
        }
    }
    
    protected function buildKeyToKeyMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            yield (float) $key => $value;
        }
    }
    
    protected function buildKeyToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $_) {
            yield $key => (float) $key;
        }
    }
}