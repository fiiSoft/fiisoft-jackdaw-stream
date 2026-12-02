<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Operation\Special\Shuffle;

use FiiSoft\Jackdaw\Internal\Item;
use FiiSoft\Jackdaw\Operation\Collecting\Shuffle\ShuffleAll;
use FiiSoft\Jackdaw\Operation\Internal\ItemIterator\ItemsIterator;
use FiiSoft\Jackdaw\Operation\Special\ShuffleChunks;

abstract class ShuffleItems extends Shuffle
{
    final public static function create(?int $chunkSize = null): self
    {
        return $chunkSize === null ? new ShuffleAll() : new ShuffleChunks($chunkSize);
    }
    
    /** @var Item[] */
    protected array $items = [];
    
    protected ItemsIterator $iterator;
    
    protected function __construct()
    {
        $this->iterator = ItemsIterator::normal();
    }
    
    final protected function __clone()
    {
        $this->iterator = clone $this->iterator;
        
        parent::__clone();
    }
    
    final public function destroy(): void
    {
        if (!$this->isDestroying) {
            $this->iterator->destroy();
            $this->items = [];
            
            parent::destroy();
        }
    }
}