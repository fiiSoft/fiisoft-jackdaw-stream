<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Operation\Special\ReverseChunks;

use FiiSoft\Jackdaw\Internal\Item;
use FiiSoft\Jackdaw\Internal\Signal;
use FiiSoft\Jackdaw\Operation\Internal\Descriptor\ChangesTheOrder;
use FiiSoft\Jackdaw\Operation\Internal\ItemIterator\ItemsIterator;
use FiiSoft\Jackdaw\ValueRef\IntValue;

final class VolatileReverseChunksKeepKeys extends VolatileReverseChunks implements ChangesTheOrder
{
    /** @var Item[] */
    private array $items = [];
    
    private ?int $currentChunkSize = null;
    
    private ItemsIterator $iterator;
    
    protected function __construct(IntValue $chunkSize)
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
        if ($this->currentChunkSize === null) {
            $this->currentChunkSize = $this->chunkSize->int();
        }
        
        $this->items[] = clone $signal->item;
        
        if (\count($this->items) >= $this->currentChunkSize) {
            $signal->continueWith($this->iterator->with($this->items), $this->next);
            
            $this->reset();
        }
    }
    
    public function streamingFinished(Signal $signal): bool
    {
        if (empty($this->items)) {
            return parent::streamingFinished($signal);
        }
        
        $signal->restartWith($this->iterator->with($this->items), $this->next);
        $this->reset();
        
        return true;
    }
    
    public function buildStream(iterable $stream): iterable
    {
        $item = new Item();
        
        foreach ($stream as $item->key => $item->value) {
            $this->items[] = clone $item;
            
            if ($this->currentChunkSize === null) {
                $this->currentChunkSize = $this->chunkSize->int();
            }
            
            if (\count($this->items) === $this->currentChunkSize) {
                yield from $this->iterator->with($this->items);
                
                $this->reset();
            }
        }
        
        if (!empty($this->items)) {
            yield from $this->iterator->with($this->items);
            
            $this->reset();
        }
    }
    
    public function destroy(): void
    {
        if (!$this->isDestroying) {
            
            $this->reset();
            $this->iterator->destroy();
            
            parent::destroy();
        }
    }
    
    private function reset(): void
    {
        $this->items = [];
        $this->currentChunkSize = null;
    }
}