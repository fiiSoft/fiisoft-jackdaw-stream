<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper;

use FiiSoft\Jackdaw\Internal\Helper;
use FiiSoft\Jackdaw\Mapper\Internal\StatelessMapper;

final class ShuffleArray extends StatelessMapper
{
    /**
     * @param array<string|int, mixed> $value
     * @param mixed $key
     * @return array<string|int, mixed>
     */
    public function map($value, $key = null): array
    {
        return Helper::shuffleKeepKeys($value);
    }
    
    /**
     * @param array<string|int, mixed> $key
     * @param mixed $value
     * @return array<string|int, mixed>
     */
    public function mapKey($key, $value = null): array
    {
        return Helper::shuffleKeepKeys($key);
    }
    
    protected function buildValueToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            yield $key => Helper::shuffleKeepKeys($value);
        }
    }
}