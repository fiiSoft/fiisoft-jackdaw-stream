<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper\Generic;

use FiiSoft\Jackdaw\Mapper\GenericMapper;

final class ZeroArg extends GenericMapper
{
    /**
     * @inheritDoc
     */
    public function map($value, $key = null)
    {
        return ($this->callable)();
    }
    
    /**
     * @inheritDoc
     */
    public function mapKey($key, $value = null)
    {
        return ($this->callable)();
    }
    
    protected function buildValueToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $_) {
            yield $key => ($this->callable)();
        }
    }
    
    protected function buildValueToKeyMapper(iterable $stream): iterable
    {
        foreach ($stream as $value) {
            yield ($this->callable)() => $value;
        }
    }
    
    protected function buildKeyToKeyMapper(iterable $stream): iterable
    {
        return $this->buildValueToKeyMapper($stream);
    }
    
    protected function buildKeyToValueMapper(iterable $stream): iterable
    {
        return $this->buildValueToValueMapper($stream);
    }
}