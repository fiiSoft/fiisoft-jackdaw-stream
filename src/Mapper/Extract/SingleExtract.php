<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper\Extract;

use FiiSoft\Jackdaw\Internal\Helper;
use FiiSoft\Jackdaw\Mapper\Extract;
use FiiSoft\Jackdaw\Mapper\Mapper;

final class SingleExtract extends Extract
{
    /** @var string|int */
    private $field;
    
    /**
     * @param string|int $field
     * @param mixed|null $orElse
     */
    protected function __construct($field, $orElse = null)
    {
        parent::__construct($orElse);
        
        $this->field = Helper::validField($field, 'field');
    }
    
    /**
     * @inheritDoc
     */
    public function map($value, $key = null)
    {
        return $value[$this->field] ?? $this->orElse;
    }
    
    /**
     * @inheritDoc
     */
    public function mapKey($key, $value = null)
    {
        return $key[$this->field] ?? $this->orElse;
    }
    
    protected function buildValueToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            yield $key => $value[$this->field] ?? $this->orElse;
        }
    }
    
    protected function buildValueToKeyMapper(iterable $stream): iterable
    {
        foreach ($stream as $value) {
            yield $value[$this->field] ?? $this->orElse => $value;
        }
    }
    
    public function equals(Mapper $other): bool
    {
        return $other === $this || $other instanceof $this
            && $other->mapperMode === $this->mapperMode
            && $other->field === $this->field
            && $other->orElse === $this->orElse;
    }
}