<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper;

use FiiSoft\Jackdaw\Mapper\Internal\BaseMapper;

final class Concat extends BaseMapper
{
    private string $separator;
    
    public function __construct(string $separator = '')
    {
        $this->separator = $separator;
    }
    
    /**
     * @inheritDoc
     */
    public function map($value, $key = null): string
    {
        return \implode($this->separator, $value);
    }
    
    /**
     * @inheritDoc
     */
    public function mapKey($key, $value = null): string
    {
        return \implode($this->separator, $key);
    }
    
    protected function buildValueToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            yield $key => \implode($this->separator, $value);
        }
    }
    
    protected function buildValueToKeyMapper(iterable $stream): iterable
    {
        foreach ($stream as $value) {
            yield \implode($this->separator, $value) => $value;
        }
    }
    
    public function equals(Mapper $other): bool
    {
        return $other === $this || $other instanceof $this
            && $other->mapperMode === $this->mapperMode
            && $other->separator === $this->separator;
    }
}