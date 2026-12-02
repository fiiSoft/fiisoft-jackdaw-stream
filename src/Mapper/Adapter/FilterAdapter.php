<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper\Adapter;

use FiiSoft\Jackdaw\Filter\Filter;
use FiiSoft\Jackdaw\Mapper\Internal\BaseMapper;
use FiiSoft\Jackdaw\Mapper\Mapper;

final class FilterAdapter extends BaseMapper
{
    private Filter $filter;
    
    public function __construct(Filter $filter)
    {
        $this->filter = $filter;
    }
    
    /**
     * @param mixed $value
     * @param mixed $key
     * @return array<string|int, mixed>
     */
    public function map($value, $key = null): array
    {
        return \array_filter($value, fn($v, $k): bool => $this->filter->isAllowed($v, $k), \ARRAY_FILTER_USE_BOTH);
    }
    
    /**
     * @return array<string|int, mixed>
     */
    public function mapKey($key, $value = null): array
    {
        return \array_filter($key, fn($v, $k): bool => $this->filter->isAllowed($v, $k), \ARRAY_FILTER_USE_BOTH);
    }
    
    protected function buildValueToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            yield $key => \array_filter(
                $value,
                fn($v, $k): bool => $this->filter->isAllowed($v, $k),
                \ARRAY_FILTER_USE_BOTH
            );
        }
    }
    
    public function equals(Mapper $other): bool
    {
        return $other === $this || $other instanceof $this
            && $other->mapperMode === $this->mapperMode
            && $other->filter->equals($this->filter);
    }
}