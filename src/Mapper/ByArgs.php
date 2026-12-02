<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper;

use FiiSoft\Jackdaw\Mapper\Internal\BaseMapper;

final class ByArgs extends BaseMapper
{
    /** @var callable */
    private $mapper;
    
    public function __construct(callable $mapper)
    {
        $this->mapper = $mapper;
    }
    
    /**
     * @inheritDoc
     */
    public function map($value, $key = null)
    {
        return ($this->mapper)(...\array_values($value));
    }
    
    /**
     * @inheritDoc
     */
    public function mapKey($key, $value = null)
    {
        return ($this->mapper)(...\array_values($key));
    }
    
    protected function buildValueToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            yield $key => ($this->mapper)(...\array_values($value));
        }
    }
    
    protected function buildValueToKeyMapper(iterable $stream): iterable
    {
        foreach ($stream as $value) {
            yield ($this->mapper)(...\array_values($value)) => $value;
        }
    }
    
    public function equals(Mapper $other): bool
    {
        return $other === $this || $other instanceof $this
            && $other->mapperMode === $this->mapperMode
            && $other->mapper === $this->mapper;
    }
}