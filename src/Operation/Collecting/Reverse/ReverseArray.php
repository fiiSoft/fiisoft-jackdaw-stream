<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Operation\Collecting\Reverse;

use FiiSoft\Jackdaw\Internal\Signal;

final class ReverseArray extends Reverse
{
    /** @var array<string|int, mixed> */
    private array $data = [];
    
    public function handle(Signal $signal): void
    {
        $this->data[$signal->item->key] = $signal->item->value;
    }
    
    public function buildStream(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            $this->data[$key] = $value;
        }
        
        if (empty($this->data)) {
            return [];
        }
        
        yield from new ReverseArrayIterator($this->data, $this->reindex);
        
        $this->data = [];
    }
    
    public function streamingFinished(Signal $signal): bool
    {
        if (empty($this->data)) {
            return parent::streamingFinished($signal);
        }
        
        $signal->restartWith(new ReverseArrayIterator($this->data, $this->reindex), $this->next);
        $this->data = [];
        
        return true;
    }
    
    public function destroy(): void
    {
        if (!$this->isDestroying) {
            $this->data = [];
            
            parent::destroy();
        }
    }
}