<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper\Adapter;

use FiiSoft\Jackdaw\Mapper\Internal\BaseMapper;
use FiiSoft\Jackdaw\Mapper\Mapper;
use FiiSoft\Jackdaw\Memo\MemoReader;

final class MemoReaderAdapter extends BaseMapper
{
    private MemoReader $reader;
    
    public function __construct(MemoReader $reader)
    {
        $this->reader = $reader;
    }
    
    /**
     * @inheritDoc
     */
    public function map($value, $key = null)
    {
        return $this->reader->read();
    }
    
    /**
     * @inheritDoc
     */
    public function mapKey($key, $value = null)
    {
        return $this->reader->read();
    }
    
    protected function buildValueToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $_) {
            yield $key => $this->reader->read();
        }
    }
    
    protected function buildValueToKeyMapper(iterable $stream): iterable
    {
        return $this->buildKeyToKeyMapper($stream);
    }
    
    protected function buildKeyToKeyMapper(iterable $stream): iterable
    {
        foreach ($stream as $value) {
            yield $this->reader->read() => $value;
        }
    }
    
    protected function buildKeyToValueMapper(iterable $stream): iterable
    {
        return $this->buildValueToValueMapper($stream);
    }
    
    public function equals(Mapper $other): bool
    {
        return $other === $this || $other instanceof $this
            && $other->mapperMode === $this->mapperMode
            && $other->reader->equals($this->reader);
    }
}