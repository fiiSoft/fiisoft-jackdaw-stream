<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Operation\Filtering;

use FiiSoft\Jackdaw\Internal\Item;
use FiiSoft\Jackdaw\Internal\Signal;
use FiiSoft\Jackdaw\Operation\Internal\BaseUnique;

final class Unique extends BaseUnique
{
    public function handle(Signal $signal): void
    {
        if ($this->checker->check($signal->item)) {
            $this->next->handle($signal);
        }
    }
    
    public function buildStream(iterable $stream): iterable
    {
        $item = new Item();
        
        foreach ($stream as $item->key => $item->value) {
            if ($this->checker->check($item)) {
                yield $item->key => $item->value;
            }
        }
    }
}