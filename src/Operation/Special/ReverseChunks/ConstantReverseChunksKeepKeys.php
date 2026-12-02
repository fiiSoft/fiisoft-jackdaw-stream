<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Operation\Special\ReverseChunks;

use FiiSoft\Jackdaw\Internal\Item;
use FiiSoft\Jackdaw\Internal\Signal;
use FiiSoft\Jackdaw\Operation\Internal\Descriptor\ChangesTheOrder;
use FiiSoft\Jackdaw\Operation\Internal\ItemIterator\ItemsIterator;

final class ConstantReverseChunksKeepKeys extends ConstantReverseChunks implements ChangesTheOrder
{
    /** @var Item[] */
    private array $items = [];
    
    private ItemsIterator $iterator;
    
    protected function __construct(int $chunkSize)
    {
        parent::__construct($chunkSize, false);
    }
    
    public function prepare(): void
    {
        parent::prepare();
        
        $this->iterator = ItemsIterator::reversed();
    }
    
    public function handle(Signal $signal): void
    {
        $this->items[] = clone $signal->item;
        
        if (\count($this->items) === $this->chunkSize) {
            $signal->continueWith($this->iterator->with($this->items), $this->next);
            
            $this->items = [];
        }
    }
    
    public function streamingFinished(Signal $signal): bool
    {
        if (empty($this->items)) {
            return parent::streamingFinished($signal);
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
            
            if (\count($this->items) === $this->chunkSize) {
                yield from $this->iterator->with($this->items);
                
                $this->items = [];
            }
        }
        
        if (!empty($this->items)) {
            yield from $this->iterator->with($this->items);
            
            $this->items = [];
        }
    }
    
    public function destroy(): void
    {
        if (!$this->isDestroying) {
            
            $this->items = [];
            $this->iterator->destroy();
            
            parent::destroy();
        }
    }
}