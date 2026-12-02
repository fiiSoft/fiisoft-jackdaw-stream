<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Operation\Mapping\Map;

use FiiSoft\Jackdaw\Internal\Signal;
use FiiSoft\Jackdaw\Mapper\MapperMode;
use FiiSoft\Jackdaw\Mapper\MapperReady;
use FiiSoft\Jackdaw\Mapper\Mappers;

final class MapKeyToValue extends MapToValue
{
    /**
     * @param MapperReady|callable|iterable|array<string|int, MapperReady|callable|iterable|mixed>|mixed $mapper
     */
    public function __construct($mapper)
    {
        parent::__construct(Mappers::getAdapter($mapper, MapperMode::KEY_TO_VALUE));
    }
    
    public function handle(Signal $signal): void
    {
        $signal->item->value = $this->mapper->mapKey($signal->item->key, $signal->item->value);
        
        $this->next->handle($signal);
    }
}