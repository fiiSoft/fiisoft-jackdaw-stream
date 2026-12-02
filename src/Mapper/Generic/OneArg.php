<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper\Generic;

use FiiSoft\Jackdaw\Mapper\GenericMapper;

final class OneArg extends GenericMapper
{
    /**
     * @inheritDoc
     */
    public function map($value, $key = null)
    {
        return ($this->callable)($value);
    }
    
    /**
     * @inheritDoc
     */
    public function mapKey($key, $value = null)
    {
        return ($this->callable)($key);
    }
    
    protected function buildValueToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            yield $key => ($this->callable)($value);
        }
    }
    
    protected function buildValueToKeyMapper(iterable $stream): iterable
    {
        foreach ($stream as $value) {
            yield ($this->callable)($value) => $value;
        }
    }
    
    protected function buildKeyToKeyMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            yield ($this->callable)($key) => $value;
        }
    }
    
    protected function buildKeyToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $_) {
            yield $key => ($this->callable)($key);
        }
    }
}