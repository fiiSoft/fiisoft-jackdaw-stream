<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Operation\Mapping\Map;

use FiiSoft\Jackdaw\Internal\Signal;
use FiiSoft\Jackdaw\Mapper\MapperMode;
use FiiSoft\Jackdaw\Mapper\MapperReady;
use FiiSoft\Jackdaw\Mapper\Mappers;

final class MapValueToKey extends MapToKey
{
    /**
     * @param MapperReady|callable|iterable|array<string|int, MapperReady|callable|iterable|mixed>|mixed $mapper
     */
    public function __construct($mapper)
    {
        parent::__construct(Mappers::getAdapter($mapper, MapperMode::VALUE_TO_KEY));
    }
    
    public function handle(Signal $signal): void
    {
        $signal->item->key = $this->mapper->map($signal->item->value, $signal->item->key);
        
        $this->next->handle($signal);
    }
}