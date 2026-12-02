<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper\Dictionary;

use FiiSoft\Jackdaw\Mapper\Dictionary;
use FiiSoft\Jackdaw\Mapper\Key;
use FiiSoft\Jackdaw\Mapper\Mapper;
use FiiSoft\Jackdaw\Mapper\Value;

final class MapperDictionary extends Dictionary
{
    private Mapper $orElse;
    
    /**
     * @param array<string|int, mixed> $dictionary
     */
    protected function __construct(array $dictionary, Mapper $default)
    {
        parent::__construct($dictionary);
        
        $this->orElse = $default;
    }
    
    /**
     * @inheritDoc
     */
    public function map($value, $key = null)
    {
        return (\is_string($value) || \is_int($value)) && isset($this->dictionary[$value])
            ? $this->dictionary[$value]
            : $this->orElse->map($value, $key);
    }
    
    public function mapKey($key, $value = null)
    {
        return (\is_string($key) || \is_int($key)) && isset($this->dictionary[$key])
            ? $this->dictionary[$key]
            : $this->orElse->mapKey($key, $value);
    }
    
    protected function buildValueToValueMapper(iterable $stream): iterable
    {
        if ($this->orElse instanceof Value) {
            foreach ($stream as $key => $value) {
                if ((\is_string($value) || \is_int($value)) && isset($this->dictionary[$value])) {
                    yield $key => $this->dictionary[$value];
                } else {
                    yield $key => $value;
                }
            }
        } elseif ($this->orElse instanceof Key) {
            foreach ($stream as $key => $value) {
                if ((\is_string($value) || \is_int($value)) && isset($this->dictionary[$value])) {
                    yield $key => $this->dictionary[$value];
                } else {
                    yield $key => $key;
                }
            }
        } else {
            foreach ($stream as $key => $value) {
                if ((\is_string($value) || \is_int($value)) && isset($this->dictionary[$value])) {
                    yield $key => $this->dictionary[$value];
                } else {
                    yield $key => $this->orElse->map($value, $key);
                }
            }
        }
    }
    
    protected function buildValueToKeyMapper(iterable $stream): iterable
    {
        if ($this->orElse instanceof Value) {
            foreach ($stream as $key => $value) {
                if ((\is_string($value) || \is_int($value)) && isset($this->dictionary[$value])) {
                    yield $this->dictionary[$value] => $value;
                } else {
                    yield $value => $value;
                }
            }
        } elseif ($this->orElse instanceof Key) {
            foreach ($stream as $key => $value) {
                if ((\is_string($value) || \is_int($value)) && isset($this->dictionary[$value])) {
                    yield $this->dictionary[$value] => $value;
                } else {
                    yield $key => $value;
                }
            }
        } else {
            foreach ($stream as $key => $value) {
                if ((\is_string($value) || \is_int($value)) && isset($this->dictionary[$value])) {
                    yield $this->dictionary[$value] => $value;
                } else {
                    yield $this->orElse->map($value, $key) => $value;
                }
            }
        }
    }
    
    protected function buildKeyToKeyMapper(iterable $stream): iterable
    {
        if ($this->orElse instanceof Key) {
            foreach ($stream as $key => $value) {
                if ((\is_string($key) || \is_int($key)) && isset($this->dictionary[$key])) {
                    yield $this->dictionary[$key] => $value;
                } else {
                    yield $key => $value;
                }
            }
        } elseif ($this->orElse instanceof Value) {
            foreach ($stream as $key => $value) {
                if ((\is_string($key) || \is_int($key)) && isset($this->dictionary[$key])) {
                    yield $this->dictionary[$key] => $value;
                } else {
                    yield $value => $value;
                }
            }
        } else {
            foreach ($stream as $key => $value) {
                if ((\is_string($key) || \is_int($key)) && isset($this->dictionary[$key])) {
                    yield $this->dictionary[$key] => $value;
                } else {
                    yield $this->orElse->map($key, $value) => $value;
                }
            }
        }
    }
    
    protected function buildKeyToValueMapper(iterable $stream): iterable
    {
        if ($this->orElse instanceof Key) {
            foreach ($stream as $key => $value) {
                if ((\is_string($key) || \is_int($key)) && isset($this->dictionary[$key])) {
                    yield $key => $this->dictionary[$key];
                } else {
                    yield $key => $key;
                }
            }
        } elseif ($this->orElse instanceof Value) {
            foreach ($stream as $key => $value) {
                if ((\is_string($key) || \is_int($key)) && isset($this->dictionary[$key])) {
                    yield $key => $this->dictionary[$key];
                } else {
                    yield $key => $value;
                }
            }
        } else {
            foreach ($stream as $key => $value) {
                if ((\is_string($key) || \is_int($key)) && isset($this->dictionary[$key])) {
                    yield $key => $this->dictionary[$key];
                } else {
                    yield $key => $this->orElse->map($key, $value);
                }
            }
        }
    }
    
    public function equals(Mapper $other): bool
    {
        return $other === $this || $other instanceof $this
            && $other->mapperMode === $this->mapperMode
            && $other->dictionary === $this->dictionary
            && $other->orElse->equals($this->orElse);
    }
}