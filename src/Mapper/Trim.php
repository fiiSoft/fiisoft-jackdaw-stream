<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper;

use FiiSoft\Jackdaw\Mapper\Internal\BaseMapper;

final class Trim extends BaseMapper
{
    private string $chars;
    
    public function __construct(string $chars = " \t\n\r\0\x0B")
    {
        $this->chars = $chars;
    }
    
    /**
     * @inheritDoc
     */
    public function map($value, $key = null): string
    {
        return \trim($value, $this->chars);
    }
    
    /**
     * @inheritDoc
     */
    public function mapKey($key, $value = null): string
    {
        return \trim($key, $this->chars);
    }
    
    protected function buildValueToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            yield $key => \trim($value, $this->chars);
        }
    }
    
    protected function buildValueToKeyMapper(iterable $stream): iterable
    {
        foreach ($stream as $value) {
            yield \trim($value, $this->chars) => $value;
        }
    }
    
    protected function buildKeyToKeyMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            yield \trim($key, $this->chars) => $value;
        }
    }
    
    protected function buildKeyToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $_) {
            yield $key => \trim($key, $this->chars);
        }
    }
    
    public function mergeWith(Mapper $other): bool
    {
        if ($other instanceof self) {
            $this->chars = \implode('', \array_unique(\mb_str_split($this->chars.$other->chars), \SORT_REGULAR));
            return true;
        }
        
        return false;
    }
    
    public function equals(Mapper $other): bool
    {
        return $other === $this || $other instanceof $this
            && $other->mapperMode === $this->mapperMode
            && $other->chars === $this->chars;
    }
}