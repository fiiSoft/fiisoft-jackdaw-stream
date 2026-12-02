<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Operation\Collecting;

use FiiSoft\Jackdaw\Internal\Item;
use FiiSoft\Jackdaw\Internal\Signal;
use FiiSoft\Jackdaw\Operation\Internal\BaseUnique;
use FiiSoft\Jackdaw\Operation\Internal\ItemIterator\ItemsIterator;

final class UniqueLast extends BaseUnique
{
    /** @var Item[] */
    private array $items = [];
    
    public function handle(Signal $signal): void
    {
        $this->items[] = clone $signal->item;
    }
    
    public function streamingFinished(Signal $signal): bool
    {
        if (empty($this->items)) {
            return false;
        }
        
        $signal->restartWith($this->buildUniqueItemsIterator(), $this->next);
        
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
        
        yield from $this->buildUniqueItemsIterator();
    }
    
    private function buildUniqueItemsIterator(): ItemsIterator
    {
        $reversed = [];
        
        for ($i = \count($this->items) - 1; $i >= 0; --$i) {
            $item = $this->items[$i];
            
            if ($this->checker->check($item)) {
                $reversed[] = $item;
            }
        }
        
        $this->items = [];
        $this->checker->destroy();
        
        return ItemsIterator::reversed($reversed);
    }
    
    public function destroy(): void
    {
        $this->items = [];
        
        parent::destroy();
    }
}