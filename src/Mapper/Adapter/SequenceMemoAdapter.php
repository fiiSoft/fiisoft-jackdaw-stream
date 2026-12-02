<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper\Adapter;

use FiiSoft\Jackdaw\Mapper\Internal\BaseMapper;
use FiiSoft\Jackdaw\Mapper\Mapper;
use FiiSoft\Jackdaw\Memo\SequenceMemo;

final class SequenceMemoAdapter extends BaseMapper
{
    private SequenceMemo $memo;
    
    public function __construct(SequenceMemo $memo)
    {
        $this->memo = $memo;
    }
    
    /**
     * @param mixed $value
     * @param mixed $key
     * @return array<string|int, mixed>
     */
    public function map($value, $key = null): array
    {
        return $this->memo->toArray();
    }
    
    /**
     * @return array<string|int, mixed>
     */
    public function mapKey($key, $value = null): array
    {
        return $this->memo->toArray();
    }
    
    protected function buildValueToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            yield $key => $this->memo->toArray();
        }
    }
    
    public function equals(Mapper $other): bool
    {
        return $other === $this || $other instanceof $this
            && $other->mapperMode === $this->mapperMode
            && $other->memo === $this->memo;
    }
}