<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper\Cast\ToBool;

use FiiSoft\Jackdaw\Mapper\Internal\SimpleCastMapper;
use FiiSoft\Jackdaw\Mapper\Cast\ToBool;

final class ToBoolSimple extends ToBool
{
    use SimpleCastMapper;
    
    /**
     * @inheritDoc
     */
    public function map($value, $key = null): bool
    {
        return (bool) $value;
    }
    
    /**
     * @inheritDoc
     */
    public function mapKey($key, $value = null): bool
    {
        return (bool) $key;
    }
    
    protected function buildValueToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            yield $key => (bool) $value;
        }
    }
    
    protected function buildValueToKeyMapper(iterable $stream): iterable
    {
        foreach ($stream as $value) {
            yield (bool) $value => $value;
        }
    }
    
    protected function buildKeyToKeyMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            yield (bool) $key => $value;
        }
    }
    
    protected function buildKeyToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $_) {
            yield $key => (bool) $key;
        }
    }
}