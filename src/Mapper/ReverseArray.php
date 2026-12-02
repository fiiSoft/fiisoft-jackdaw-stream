<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper;

use FiiSoft\Jackdaw\Mapper\Internal\StatelessMapper;

final class ReverseArray extends StatelessMapper
{
    /**
     * @param array<string|int, mixed> $value
     * @param mixed $key
     * @return array<string|int, mixed>
     */
    public function map($value, $key = null): array
    {
        return \array_reverse($value, true);
    }
    
    /**
     * @param array<string|int, mixed> $key
     * @param mixed $value
     * @return array<string|int, mixed>
     */
    public function mapKey($key, $value = null): array
    {
        return \array_reverse($key, true);
    }
    
    protected function buildValueToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            yield $key => \array_reverse($value, true);
        }
    }
}