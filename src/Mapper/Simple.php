<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper;

use FiiSoft\Jackdaw\Mapper\Internal\BaseMapper;

final class Simple extends BaseMapper
{
    /** @var mixed */
    private $something;
    
    /**
     * @param mixed $something
     */
    public function __construct($something)
    {
        $this->something = $something;
    }
    
    /**
     * @inheritDoc
     */
    public function map($value, $key = null)
    {
        return $this->something;
    }
    
    /**
     * @inheritDoc
     */
    public function mapKey($key, $value = null)
    {
        return $this->something;
    }
    
    protected function buildValueToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $_) {
            yield $key => $this->something;
        }
    }
    
    protected function buildValueToKeyMapper(iterable $stream): iterable
    {
        return $this->buildKeyToKeyMapper($stream);
    }
    
    protected function buildKeyToKeyMapper(iterable $stream): iterable
    {
        foreach ($stream as $value) {
            yield $this->something => $value;
        }
    }
    
    protected function buildKeyToValueMapper(iterable $stream): iterable
    {
        return $this->buildValueToValueMapper($stream);
    }
    
    public function mergeWith(Mapper $other): bool
    {
        if ($other instanceof self) {
            $this->something = $other->something;
            return true;
        }
        
        return false;
    }
    
    public function equals(Mapper $other): bool
    {
        return $other === $this || $other instanceof $this
            && $other->mapperMode === $this->mapperMode
            && $other->something === $this->something;
    }
    
    /**
     * @return mixed
     */
    public function getValue()
    {
        return $this->something;
    }
}