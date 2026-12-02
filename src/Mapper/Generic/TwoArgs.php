<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper\Generic;

use FiiSoft\Jackdaw\Mapper\GenericMapper;

final class TwoArgs extends GenericMapper
{
    /**
     * @inheritDoc
     */
    public function map($value, $key = null)
    {
        return ($this->callable)($value, $key);
    }
    
    /**
     * @inheritDoc
     */
    public function mapKey($key, $value = null)
    {
        return ($this->callable)($key, $value);
    }
    
    protected function buildValueToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            yield $key => ($this->callable)($value, $key);
        }
    }
    
    protected function buildValueToKeyMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            yield ($this->callable)($value, $key) => $value;
        }
    }
    
    protected function buildKeyToKeyMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            yield ($this->callable)($key, $value) => $value;
        }
    }
    
    protected function buildKeyToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            yield $key => ($this->callable)($key, $value);
        }
    }
}