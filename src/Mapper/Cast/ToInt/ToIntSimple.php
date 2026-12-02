<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper\Cast\ToInt;

use FiiSoft\Jackdaw\Mapper\Internal\SimpleCastMapper;
use FiiSoft\Jackdaw\Mapper\Cast\ToInt;

final class ToIntSimple extends ToInt
{
    use SimpleCastMapper;
    
    /**
     * @inheritDoc
     */
    public function map($value, $key = null): int
    {
        return (int) $value;
    }
    
    /**
     * @inheritDoc
     */
    public function mapKey($key, $value = null): int
    {
        return (int) $key;
    }
    
    protected function buildValueToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            yield $key => (int) $value;
        }
    }
    
    protected function buildValueToKeyMapper(iterable $stream): iterable
    {
        foreach ($stream as $value) {
            yield (int) $value => $value;
        }
    }
    
    protected function buildKeyToKeyMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            yield (int) $key => $value;
        }
    }
    
    protected function buildKeyToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $_) {
            yield $key => (int) $key;
        }
    }
}