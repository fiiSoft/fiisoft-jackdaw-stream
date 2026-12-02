<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Operation\Collecting\Reverse;

use FiiSoft\Jackdaw\Internal\Signal;

final class ReverseValues extends Reverse
{
    /** @var array<int, mixed> */
    private array $values = [];
    
    public function handle(Signal $signal): void
    {
        $this->values[] = $signal->item->value;
    }
    
    public function buildStream(iterable $stream): iterable
    {
        foreach ($stream as $value) {
            $this->values[] = $value;
        }
        
        if (empty($this->values)) {
            return [];
        }
        
        yield from new ReverseValuesIterator($this->values, $this->reindex);
        
        $this->values = [];
    }
    
    public function streamingFinished(Signal $signal): bool
    {
        if (empty($this->values)) {
            return parent::streamingFinished($signal);
        }
        
        $signal->restartWith(new ReverseValuesIterator($this->values, $this->reindex), $this->next);
        $this->values = [];
        
        return true;
    }
    
    public function reindexKeys(): void
    {
        $this->reindex = true;
    }
    
    public function destroy(): void
    {
        if (!$this->isDestroying) {
            $this->values = [];
            
            parent::destroy();
        }
    }
}