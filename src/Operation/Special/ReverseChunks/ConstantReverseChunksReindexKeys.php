<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Operation\Special\ReverseChunks;

use FiiSoft\Jackdaw\Internal\Signal;
use FiiSoft\Jackdaw\Operation\Collecting\Reverse\ReverseArrayIterator;

final class ConstantReverseChunksReindexKeys extends ConstantReverseChunks
{
    /** @var array<int, mixed> */
    private array $values = [];
    
    private ReverseArrayIterator $iterator;
    
    protected function __construct(int $chunkSize)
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
        $this->values[] = $signal->item->value;
        
        if (\count($this->values) === $this->chunkSize) {
            $signal->continueWith($this->iterator->with($this->values), $this->next);
            $this->values = [];
        }
    }
    
    public function streamingFinished(Signal $signal): bool
    {
        if (empty($this->values)) {
            return parent::streamingFinished($signal);
        }
        
        $signal->restartWith($this->iterator->with($this->values), $this->next);
        $this->values = [];
        
        return true;
    }
    
    public function buildStream(iterable $stream): iterable
    {
        foreach ($stream as $value) {
            $this->values[] = $value;
            
            if (\count($this->values) === $this->chunkSize) {
                yield from $this->iterator->with($this->values);
                
                $this->values = [];
            }
        }
        
        if (!empty($this->values)) {
            yield from $this->iterator->with($this->values);
            
            $this->values = [];
        }
    }
    
    public function destroy(): void
    {
        if (!$this->isDestroying) {
            
            $this->values = [];
            $this->iterator->destroy();
            
            parent::destroy();
        }
    }
}