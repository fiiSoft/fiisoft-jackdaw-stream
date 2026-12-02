<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper;

use FiiSoft\Jackdaw\Exception\InvalidParamException;
use FiiSoft\Jackdaw\Mapper\Internal\BaseMapper;

final class Split extends BaseMapper
{
    private string $separator;
    
    public function __construct(string $separator = ' ')
    {
        if ($separator !== '') {
            $this->separator = $separator;
        } else {
            throw InvalidParamException::byName('separator');
        }
    }
    
    /**
     * @param string $value
     * @param mixed $key
     * @return array<int, string>
     */
    public function map($value, $key = null): array
    {
        return \explode($this->separator, $value);
    }
    
    /**
     * @inheritDoc
     */
    public function mapKey($key, $value = null)
    {
        return \explode($this->separator, $key);
    }
    
    protected function buildValueToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            yield $key => \explode($this->separator, $value);
        }
    }
    
    protected function buildKeyToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            yield $key => \explode($this->separator, $key);
        }
    }
    
    public function equals(Mapper $other): bool
    {
        return $other === $this || $other instanceof $this
            && $other->mapperMode === $this->mapperMode
            && $other->separator === $this->separator;
    }
}