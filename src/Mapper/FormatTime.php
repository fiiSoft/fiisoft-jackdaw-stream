<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper;

use FiiSoft\Jackdaw\Exception\InvalidParamException;
use FiiSoft\Jackdaw\Exception\UnsupportedValueException;
use FiiSoft\Jackdaw\Mapper\Internal\BaseMapper;

final class FormatTime extends BaseMapper
{
    private string $format;
    
    public function __construct(string $format = 'Y-m-d H:i:s')
    {
        if ($format === '') {
            throw InvalidParamException::describe('format', $format);
        }
        
        $this->format = $format;
    }
    
    /**
     * @inheritDoc
     */
    public function map($value, $key = null): string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format($this->format);
        }
        
        throw UnsupportedValueException::cannotCastNonTimeObjectToString($value);
    }
    
    /**
     * @inheritDoc
     */
    public function mapKey($key, $value = null): string
    {
        if ($key instanceof \DateTimeInterface) {
            return $key->format($this->format);
        }
        
        throw UnsupportedValueException::cannotCastNonTimeObjectToString($key);
    }
    
    protected function buildValueToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            if ($value instanceof \DateTimeInterface) {
                yield $key => $value->format($this->format);
            } else {
                throw UnsupportedValueException::cannotCastNonTimeObjectToString($value);
            }
        }
    }
    
    protected function buildValueToKeyMapper(iterable $stream): iterable
    {
        foreach ($stream as $value) {
            if ($value instanceof \DateTimeInterface) {
                yield $value->format($this->format) => $value;
            } else {
                throw UnsupportedValueException::cannotCastNonTimeObjectToString($value);
            }
        }
    }
    
    public function equals(Mapper $other): bool
    {
        return $other === $this || $other instanceof $this
            && $other->mapperMode === $this->mapperMode
            && $other->format === $this->format;
    }
}