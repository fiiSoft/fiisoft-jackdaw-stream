<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper;

use FiiSoft\Jackdaw\Mapper\Internal\StatelessMapper;

final class ReverseString extends StatelessMapper
{
    /**
     * @param string $value
     */
    public function map($value, $key = null): string
    {
        return \strrev($value);
    }
    
    /**
     * @param string $key
     */
    public function mapKey($key, $value = null): string
    {
        return \strrev($key);
    }
    
    protected function buildValueToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            yield $key => \strrev($value);
        }
    }
    
    protected function buildValueToKeyMapper(iterable $stream): iterable
    {
        foreach ($stream as $value) {
            yield \strrev($value) => $value;
        }
    }
    
    protected function buildKeyToKeyMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            yield \strrev($key) => $value;
        }
    }
    
    protected function buildKeyToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $_) {
            yield $key => \strrev($key);
        }
    }
}