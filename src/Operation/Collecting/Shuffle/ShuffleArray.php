<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Operation\Collecting\Shuffle;

use FiiSoft\Jackdaw\Internal\Signal;
use FiiSoft\Jackdaw\Operation\Special\Shuffle\Shuffle;

final class ShuffleArray extends ShuffleData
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
        
        yield from new ShuffleArrrayIterator($this->data);
        
        $this->data = [];
    }
    
    public function streamingFinished(Signal $signal): bool
    {
        if (empty($this->data)) {
            return parent::streamingFinished($signal);
        }
        
        $signal->restartWith(new ShuffleArrrayIterator($this->data), $this->next);
        $this->data = [];
        
        return true;
    }
    
    public function mergeWith(Shuffle $other): ?Shuffle
    {
        return $other instanceof ShuffleValues ? $other : null;
    }
    
    public function destroy(): void
    {
        if (!$this->isDestroying) {
            $this->data = [];
            
            parent::destroy();
        }
    }
}