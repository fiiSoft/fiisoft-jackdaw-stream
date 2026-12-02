<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Operation\Special;

use FiiSoft\Jackdaw\Exception\InvalidParamException;
use FiiSoft\Jackdaw\Internal\Item;
use FiiSoft\Jackdaw\Internal\Signal;
use FiiSoft\Jackdaw\Operation\Special\Shuffle\Shuffle;
use FiiSoft\Jackdaw\Operation\Special\Shuffle\ShuffleItems;

final class ShuffleChunks extends ShuffleItems
{
    private int $chunkSize;
    
    protected function __construct(int $chunkSize)
    {
        if ($chunkSize > 1) {
            $this->chunkSize = $chunkSize;
        } else {
            throw InvalidParamException::describe('chunkSize', $chunkSize);
        }
        
        parent::__construct();
    }
    
    public function handle(Signal $signal): void
    {
        $this->items[] = clone $signal->item;
        
        if (\count($this->items) === $this->chunkSize) {
            
            \shuffle($this->items);
            $signal->continueWith($this->iterator->with($this->items), $this->next);
            
            $this->items = [];
        }
    }
    
    public function streamingFinished(Signal $signal): bool
    {
        if (empty($this->items)) {
            return parent::streamingFinished($signal);
        }
        
        \shuffle($this->items);
        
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
                \shuffle($this->items);
                
                foreach ($this->items as $item) {
                    yield $item->key => $item->value;
                }
                
                $this->items = [];
            }
        }
        
        \shuffle($this->items);
        
        foreach ($this->items as $item) {
            yield $item->key => $item->value;
        }
        
        $this->items = [];
    }
    
    public function mergeWith(Shuffle $other): ?Shuffle
    {
        if ($other instanceof self) {
            $this->chunkSize = \max($this->chunkSize, $other->chunkSize);
            return null;
        }
        
        return $other;
    }
}