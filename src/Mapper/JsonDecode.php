<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper;

use FiiSoft\Jackdaw\Internal\Helper;
use FiiSoft\Jackdaw\Mapper\Internal\BaseMapper;

final class JsonDecode extends BaseMapper
{
    private bool $associative;
    private int $flags;
    
    public function __construct(?int $flags = null, bool $associative = true)
    {
        $this->associative = $associative;
        $this->flags = Helper::jsonFlags($flags);
    }
    
    /**
     * @inheritDoc
     */
    public function map($value, $key = null)
    {
        return \json_decode($value, $this->associative, 512, $this->flags);
    }
    
    /**
     * @inheritDoc
     */
    public function mapKey($key, $value = null)
    {
        return \json_decode($key, $this->associative, 512, $this->flags);
    }
    
    protected function buildValueToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            yield $key => \json_decode($value, $this->associative, 512, $this->flags);
        }
    }
    
    protected function buildKeyToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $_) {
            yield $key => \json_decode($key, $this->associative, 512, $this->flags);
        }
    }
    
    public function equals(Mapper $other): bool
    {
        return $other === $this || $other instanceof $this
            && $other->mapperMode === $this->mapperMode
            && $other->flags === $this->flags
            && $other->associative === $this->associative;
    }
}