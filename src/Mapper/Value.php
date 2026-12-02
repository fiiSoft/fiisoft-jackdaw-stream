<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper;

use FiiSoft\Jackdaw\Mapper\Internal\StatelessMapper;

final class Value extends StatelessMapper
{
    /**
     * @inheritDoc
     */
    public function map($value, $key = null)
    {
        return $value;
    }
    
    /**
     * @inheritDoc
     */
    public function mapKey($key, $value = null)
    {
        return $value;
    }
    
    protected function buildValueToValueMapper(iterable $stream): iterable
    {
        return $stream;
    }
    
    protected function buildValueToKeyMapper(iterable $stream): iterable
    {
        foreach ($stream as $value) {
            yield $value => $value;
        }
    }
    
    protected function buildKeyToValueMapper(iterable $stream): iterable
    {
        return $this->buildValueToValueMapper($stream);
    }
    
    protected function buildKeyToKeyMapper(iterable $stream): iterable
    {
        return $this->buildValueToKeyMapper($stream);
    }
    
    public function mergeWith(Mapper $other): bool
    {
        return $other instanceof self;
    }
}