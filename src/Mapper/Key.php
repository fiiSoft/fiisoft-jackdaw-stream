<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper;

use FiiSoft\Jackdaw\Mapper\Internal\StatelessMapper;

final class Key extends StatelessMapper
{
    /**
     * @inheritDoc
     */
    public function map($value, $key = null)
    {
        return $key;
    }
    
    /**
     * @inheritDoc
     */
    public function mapKey($key, $value = null)
    {
        return $key;
    }
    
    protected function buildValueToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $_) {
            yield $key => $key;
        }
    }
    
    protected function buildValueToKeyMapper(iterable $stream): iterable
    {
        return $this->buildKeyToKeyMapper($stream);
    }
    
    protected function buildKeyToValueMapper(iterable $stream): iterable
    {
        return $this->buildValueToValueMapper($stream);
    }
    
    protected function buildKeyToKeyMapper(iterable $stream): iterable
    {
        return $stream;
    }
    
    public function mergeWith(Mapper $other): bool
    {
        return $other instanceof self;
    }
}