<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Operation\Collecting\Shuffle;

use FiiSoft\Jackdaw\Internal\DataAware;
use FiiSoft\Jackdaw\Internal\Item;
use FiiSoft\Jackdaw\Internal\Signal;
use FiiSoft\Jackdaw\Operation\Internal\Descriptor\CollectsItems;
use FiiSoft\Jackdaw\Operation\Special\Shuffle\Shuffle;
use FiiSoft\Jackdaw\Operation\Special\Shuffle\ShuffleItems;

final class ShuffleAll extends ShuffleItems implements CollectsItems
{
    public function handle(Signal $signal): void
    {
        $this->items[] = clone $signal->item;
    }
    
    public function streamingFinished(Signal $signal): bool
    {
        if (empty($this->items)) {
            return parent::streamingFinished($signal);
        }
        
        \shuffle($this->items);
        
        if ($this->next instanceof DataAware) {
            $this->next->setCollectedItems($this->items);
            $this->items = [];
            
            return $this->next->streamingFinished($signal);
        }
        
        $signal->restartWith($this->iterator->with($this->items), $this->next);
        $this->items = [];
        
        return true;
    }
    
    public function buildStream(iterable $stream): iterable
    {
        $item = new Item();
        
        foreach ($stream as $item->key => $item->value) {
            $this->items[] = clone $item;
        }
        
        if (empty($this->items)) {
            return [];
        }
        
        \shuffle($this->items);
        
        if ($this->next instanceof DataAware) {
            $this->next->setCollectedItems($this->items);
        } else {
            foreach ($this->items as $item) {
                yield $item->key => $item->value;
            }
        }
        
        $this->items = [];
    }
    
    public function mergeWith(Shuffle $other): ?Shuffle
    {
        return $other instanceof ShuffleItems ? null : $other;
    }
}