<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper\Dictionary;

use FiiSoft\Jackdaw\Mapper\Dictionary;
use FiiSoft\Jackdaw\Mapper\Mapper;

final class SimpleDictionary extends Dictionary
{
    /**
     * @inheritDoc
     */
    public function map($value, $key = null)
    {
        return (\is_string($value) || \is_int($value)) && isset($this->dictionary[$value])
            ? $this->dictionary[$value]
            : $value;
    }
    
    /**
     * @inheritDoc
     */
    public function mapKey($key, $value = null)
    {
        return (\is_string($key) || \is_int($key)) && isset($this->dictionary[$key])
            ? $this->dictionary[$key]
            : $key;
    }
    
    protected function buildValueToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            if ((\is_string($value) || \is_int($value)) && isset($this->dictionary[$value])) {
                yield $key => $this->dictionary[$value];
            } else {
                yield $key => $value;
            }
        }
    }
    
    protected function buildValueToKeyMapper(iterable $stream): iterable
    {
        foreach ($stream as $value) {
            if ((\is_string($value) || \is_int($value)) && isset($this->dictionary[$value])) {
                yield $this->dictionary[$value] => $value;
            } else {
                yield $value => $value;
            }
        }
    }
    
    protected function buildKeyToKeyMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            if ((\is_string($key) || \is_int($key)) && isset($this->dictionary[$key])) {
                yield $this->dictionary[$key] => $value;
            } else {
                yield $key => $value;
            }
        }
    }
    
    protected function buildKeyToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $_) {
            if ((\is_string($key) || \is_int($key)) && isset($this->dictionary[$key])) {
                yield $key => $this->dictionary[$key];
            } else {
                yield $key => $key;
            }
        }
    }
    
    public function equals(Mapper $other): bool
    {
        return $other === $this || $other instanceof $this
            && $other->mapperMode === $this->mapperMode
            && $other->dictionary === $this->dictionary;
    }
    
    public function mergeWith(Mapper $other): bool
    {
        if (! $other instanceof $this) {
            return false;
        }
        
        $newDict = [];
        
        foreach ($other->dictionary as $otherKey => $otherValue) {
            while (true) {
                $myKey = \array_search($otherKey, $this->dictionary, true);
                if ($myKey === false) {
                    break;
                }
                
                $newDict[$myKey] = $otherValue;
                unset($this->dictionary[$myKey]);
            }
            
            if (isset($this->dictionary[$otherKey])) {
                $newDict[$otherKey] = $this->dictionary[$otherKey];
            } else {
                $newDict[$otherKey] = $otherValue;
            }
        }
        
        $this->dictionary = self::normalizeDict($newDict + $this->dictionary);
        
        return true;
    }
}