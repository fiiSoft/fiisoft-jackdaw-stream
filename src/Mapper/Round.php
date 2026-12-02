<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper;

use FiiSoft\Jackdaw\Exception\InvalidParamException;
use FiiSoft\Jackdaw\Mapper\Exception\MapperExceptionFactory;
use FiiSoft\Jackdaw\Mapper\Internal\BaseMapper;

final class Round extends BaseMapper
{
    private int $precision;
    
    public function __construct(int $precision = 2)
    {
        if ($precision < 0 || $precision > 16) {
            throw InvalidParamException::describe('precision', $precision);
        }
        
        $this->precision = $precision;
    }
    
    /**
     * @inheritDoc
     */
    public function map($value, $key = null)
    {
        if (\is_float($value)) {
            return \round($value, $this->precision);
        }
    
        if (\is_int($value)) {
            return $value;
        }
    
        if (\is_numeric($value)) {
            return \round((float) $value, $this->precision);
        }
        
        throw MapperExceptionFactory::unableToRoundValue($value);
    }
    
    /**
     * @inheritDoc
     */
    public function mapKey($key, $value = null)
    {
        if (\is_float($key)) {
            return \round($key, $this->precision);
        }
    
        if (\is_int($key)) {
            return $key;
        }
    
        if (\is_numeric($key)) {
            return \round((float) $key, $this->precision);
        }
        
        throw MapperExceptionFactory::unableToRoundValue($key);
    }
    
    protected function buildValueToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            if (\is_float($value)) {
                yield $key => \round($value, $this->precision);
            } elseif (\is_int($value)) {
                yield $key => $value;
            } elseif (\is_numeric($value)) {
                yield $key => \round((float) $value, $this->precision);
            } else {
                throw MapperExceptionFactory::unableToRoundValue($value);
            }
        }
    }
    
    protected function buildValueToKeyMapper(iterable $stream): iterable
    {
        foreach ($stream as $value) {
            if (\is_float($value)) {
                yield \round($value, $this->precision) => $value;
            } elseif (\is_int($value)) {
                yield $value => $value;
            } elseif (\is_numeric($value)) {
                yield \round((float) $value, $this->precision) => $value;
            } else {
                throw MapperExceptionFactory::unableToRoundValue($value);
            }
        }
    }
    
    protected function buildKeyToKeyMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            if (\is_float($key)) {
                yield \round($key, $this->precision) => $value;
            } elseif (\is_int($key)) {
                yield $key => $value;
            } elseif (\is_numeric($key)) {
                yield \round((float) $key, $this->precision) => $value;
            } else {
                throw MapperExceptionFactory::unableToRoundValue($key);
            }
        }
    }
    
    protected function buildKeyToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $_) {
            if (\is_float($key)) {
                yield $key => \round($key, $this->precision);
            } elseif (\is_int($key)) {
                yield $key => $key;
            } elseif (\is_numeric($key)) {
                yield $key => \round((float) $key, $this->precision);
            } else {
                throw MapperExceptionFactory::unableToRoundValue($key);
            }
        }
    }
    
    public function mergeWith(Mapper $other): bool
    {
        if ($other instanceof self) {
            if ($other->precision < $this->precision) {
                $this->precision = $other->precision;
            }
            
            return true;
        }
        
        return false;
    }
    
    public function equals(Mapper $other): bool
    {
        return $other === $this || $other instanceof $this
            && $other->mapperMode === $this->mapperMode
            && $other->precision === $this->precision;
    }
}