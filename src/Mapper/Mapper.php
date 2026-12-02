<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper;

use FiiSoft\Jackdaw\Discriminator\DiscriminatorReady;
use FiiSoft\Jackdaw\Internal\StreamBuilder;
use FiiSoft\Jackdaw\Transformer\TransformerReady;

interface Mapper extends MapperReady, DiscriminatorReady, TransformerReady, StreamBuilder
{
    /**
     * @param mixed $value
     * @param mixed $key
     * @return mixed
     */
    public function map($value, $key = null);
    
    /**
     * @param mixed $key
     * @param mixed $value
     * @return mixed
     */
    public function mapKey($key, $value = null);
    
    /**
     * @return bool true when other mapper has been merged
     */
    public function mergeWith(Mapper $other): bool;
    
    /**
     * @return bool true when this and other mappers are the same, so they map arguments in identical way
     */
    public function equals(Mapper $other): bool;
    
    /**
     * Returns Mapper in specified operating mode. Immutable operation.
     *
     * @param int $mapperMode one of the MapperMode::* constants
     */
    public function inMode(int $mapperMode): Mapper;
    
    /**
     * @return int current operating mode of the mapper; one of the MapperMode::* constants
     */
    public function getMode(): int;
    
    /**
     * Mappers composition. Immutable operation.
     *
     * Created mapper: $m4 = $m1->then($m2)->then($m3)
     * allows to call $m4->map($v)
     * which is equal to $m3->map($m2->map($m1->map($v)))
     *
     * @param MapperReady|callable|iterable|array<string|int, MapperReady|callable|iterable|mixed>|mixed $next
     */
    public function then($next): Mapper;
}