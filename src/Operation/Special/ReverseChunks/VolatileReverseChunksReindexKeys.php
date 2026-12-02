<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Operation\Special\ReverseChunks;

use FiiSoft\Jackdaw\Internal\Signal;
use FiiSoft\Jackdaw\Operation\Collecting\Reverse\ReverseArrayIterator;
use FiiSoft\Jackdaw\ValueRef\IntValue;

final class VolatileReverseChunksReindexKeys extends VolatileReverseChunks
{
    /** @var array<int, mixed> */
    private array $values = [];
    
    private ?int $currentChunkSize = null;
    
    private ReverseArrayIterator $iterator;
    
    protected function __construct(IntValue $chunkSize)
    {
        parent::__construct($chunkSize, true);
    }
    
    public function prepare(): void
    {
        parent::prepare();
        
        $this->iterator = new ReverseArrayIterator([], $this->reindex);
    }
    
    public function handle(Signal $signal): void
    {
        if ($this->currentChunkSize === null) {
            $this->currentChunkSize = $this->chunkSize->int();
        }
        
        $this->values[] = $signal->item->value;
        
        if (\count($this->values) === $this->currentChunkSize) {
            $signal->continueWith($this->iterator->with($this->values), $this->next);
            $this->reset();
        }
    }
    
    public function streamingFinished(Signal $signal): bool
    {
        if (empty($this->values)) {
            return parent::streamingFinished($signal);
        }
        
        $signal->restartWith($this->iterator->with($this->values), $this->next);
        $this->reset();
        
        return true;
    }
    
    public function buildStream(iterable $stream): iterable
    {
        foreach ($stream as $value) {
            $this->values[] = $value;
            
            if ($this->currentChunkSize === null) {
                $this->currentChunkSize = $this->chunkSize->int();
            }
            
            if (\count($this->values) === $this->currentChunkSize) {
                yield from $this->iterator->with($this->values);
                
                $this->reset();
            }
        }
        
        if (!empty($this->values)) {
            yield from $this->iterator->with($this->values);
            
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
        $this->values = [];
        $this->currentChunkSize = null;
    }
}