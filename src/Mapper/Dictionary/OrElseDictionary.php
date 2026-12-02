<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper\Dictionary;

use FiiSoft\Jackdaw\Mapper\Dictionary;
use FiiSoft\Jackdaw\Mapper\Mapper;

final class OrElseDictionary extends Dictionary
{
    /** @var mixed|null */
    private $default;
    
    /**
     * @param array<string|int, mixed> $dictionary
     * @param mixed|null $default
     */
    protected function __construct(array $dictionary, $default)
    {
        parent::__construct($dictionary);
        
        $this->default = $default;
    }
    
    /**
     * @inheritDoc
     */
    public function map($value, $key = null)
    {
        return (\is_string($value) || \is_int($value)) && isset($this->dictionary[$value])
            ? $this->dictionary[$value]
            : $this->default;
    }
    
    /**
     * @inheritDoc
     */
    public function mapKey($key, $value = null)
    {
        return (\is_string($key) || \is_int($key)) && isset($this->dictionary[$key])
            ? $this->dictionary[$key]
            : $this->default;
    }
    
    protected function buildValueToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            if ((\is_string($value) || \is_int($value)) && isset($this->dictionary[$value])) {
                yield $key => $this->dictionary[$value];
            } else {
                yield $key => $this->default;
            }
        }
    }
    
    protected function buildValueToKeyMapper(iterable $stream): iterable
    {
        foreach ($stream as $value) {
            if ((\is_string($value) || \is_int($value)) && isset($this->dictionary[$value])) {
                yield $this->dictionary[$value] => $value;
            } else {
                yield $this->default => $value;
            }
        }
    }
    
    protected function buildKeyToKeyMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            if ((\is_string($key) || \is_int($key)) && isset($this->dictionary[$key])) {
                yield $this->dictionary[$key] => $value;
            } else {
                yield $this->default => $value;
            }
        }
    }
    
    protected function buildKeyToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $_) {
            if ((\is_string($key) || \is_int($key)) && isset($this->dictionary[$key])) {
                yield $key => $this->dictionary[$key];
            } else {
                yield $key => $this->default;
            }
        }
    }
    
    public function equals(Mapper $other): bool
    {
        return $other === $this || $other instanceof $this
            && $other->mapperMode === $this->mapperMode
            && $other->default === $this->default
            && $other->dictionary === $this->dictionary;
    }
}