<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper;

use FiiSoft\Jackdaw\Internal\Helper;
use FiiSoft\Jackdaw\Mapper\Internal\StatelessMapper;

final class Shuffle extends StatelessMapper
{
    /**
     * @inheritDoc
     */
    public function map($value, $key = null)
    {
        if (\is_array($value)) {
            return Helper::shuffleKeepKeys($value);
        }
        
        if (\is_string($value)) {
            return \str_shuffle($value);
        }
        
        if ($value instanceof \Traversable) {
            return Helper::shuffleKeepKeys(\iterator_to_array($value));
        }
        
        return $value;
    }
    
    /**
     * @inheritDoc
     */
    public function mapKey($key, $value = null)
    {
        if (\is_array($key)) {
            return Helper::shuffleKeepKeys($key);
        }
        
        if (\is_string($key)) {
            return \str_shuffle($key);
        }
        
        if ($key instanceof \Traversable) {
            return Helper::shuffleKeepKeys(\iterator_to_array($key));
        }
        
        return $key;
    }
    
    protected function buildValueToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            if (\is_array($value)) {
                yield $key => Helper::shuffleKeepKeys($value);
            } elseif (\is_string($value)) {
                yield $key => \str_shuffle($value);
            } elseif ($value instanceof \Traversable) {
                yield $key => Helper::shuffleKeepKeys(\iterator_to_array($value));
            } else {
                yield $key => $value;
            }
        }
    }
}