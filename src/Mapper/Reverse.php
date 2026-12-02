<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper;

use FiiSoft\Jackdaw\Mapper\Exception\MapperExceptionFactory;
use FiiSoft\Jackdaw\Mapper\Internal\StatelessMapper;

final class Reverse extends StatelessMapper
{
    /**
     * @inheritDoc
     */
    public function map($value, $key = null)
    {
        if (\is_array($value)) {
            return \array_reverse($value, true);
        }
    
        if (\is_string($value)) {
            return \strrev($value);
        }
        
        throw MapperExceptionFactory::unableToReverse($value);
    }
    
    /**
     * @inheritDoc
     */
    public function mapKey($key, $value = null)
    {
        if (\is_array($key)) {
            return \array_reverse($key, true);
        }
    
        if (\is_string($key)) {
            return \strrev($key);
        }
        
        throw MapperExceptionFactory::unableToReverse($key);
    }
    
    protected function buildValueToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            if (\is_array($value)) {
                yield $key => \array_reverse($value, true);
            } elseif (\is_string($value)) {
                yield $key => \strrev($value);
            } else {
                throw MapperExceptionFactory::unableToReverse($value);
            }
        }
    }
    
    protected function buildValueToKeyMapper(iterable $stream): iterable
    {
        foreach ($stream as $value) {
            if (\is_array($value)) {
                yield \array_reverse($value, true) => $value;
            } elseif (\is_string($value)) {
                yield \strrev($value) => $value;
            } else {
                throw MapperExceptionFactory::unableToReverse($value);
            }
        }
    }
    
    protected function buildKeyToKeyMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            if (\is_array($key)) {
                yield \array_reverse($key, true) => $value;
            } elseif (\is_string($key)) {
                yield \strrev($key) => $value;
            } else {
                throw MapperExceptionFactory::unableToReverse($key);
            }
        }
    }
    
    protected function buildKeyToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $_) {
            if (\is_array($key)) {
                yield $key => \array_reverse($key, true);
            } elseif (\is_string($key)) {
                yield $key => \strrev($key);
            } else {
                throw MapperExceptionFactory::unableToReverse($key);
            }
        }
    }
}