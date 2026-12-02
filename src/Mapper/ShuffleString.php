<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper;

use FiiSoft\Jackdaw\Mapper\Internal\StatelessMapper;

final class ShuffleString extends StatelessMapper
{
    /**
     * @param string $value
     */
    public function map($value, $key = null): string
    {
        return \str_shuffle($value);
    }
    
    /**
     * @param string $key
     */
    public function mapKey($key, $value = null): string
    {
        return \str_shuffle($key);
    }
    
    protected function buildValueToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            yield $key => \str_shuffle($value);
        }
    }
    
    protected function buildValueToKeyMapper(iterable $stream): iterable
    {
        foreach ($stream as $value) {
            yield \str_shuffle($value) => $value;
        }
    }
    
    protected function buildKeyToKeyMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            yield \str_shuffle($key) => $value;
        }
    }
    
    protected function buildKeyToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $_) {
            yield $key => \str_shuffle($key);
        }
    }
}