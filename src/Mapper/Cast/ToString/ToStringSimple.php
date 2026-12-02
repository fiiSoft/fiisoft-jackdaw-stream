<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper\Cast\ToString;

use FiiSoft\Jackdaw\Mapper\Internal\SimpleCastMapper;
use FiiSoft\Jackdaw\Mapper\Cast\ToString;

final class ToStringSimple extends ToString
{
    use SimpleCastMapper;
    
    /**
     * @inheritDoc
     */
    public function map($value, $key = null): string
    {
        return (string) $value;
    }
    
    /**
     * @inheritDoc
     */
    public function mapKey($key, $value = null): string
    {
        return (string) $key;
    }
    
    protected function buildValueToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            yield $key => (string) $value;
        }
    }
    
    protected function buildValueToKeyMapper(iterable $stream): iterable
    {
        foreach ($stream as $value) {
            yield (string) $value => $value;
        }
    }
    
    protected function buildKeyToKeyMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            yield (string) $key => $value;
        }
    }
    
    protected function buildKeyToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $_) {
            yield $key => (string) $key;
        }
    }
}