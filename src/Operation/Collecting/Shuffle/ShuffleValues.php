<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Operation\Collecting\Shuffle;

use FiiSoft\Jackdaw\Internal\DataAware;
use FiiSoft\Jackdaw\Internal\Signal;
use FiiSoft\Jackdaw\Operation\Special\Shuffle\Shuffle;
use FiiSoft\Jackdaw\Producer\Producers;

final class ShuffleValues extends ShuffleData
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
        
        \shuffle($this->values);
        
        if ($this->next instanceof DataAware) {
            $this->next->setCollectedData($this->values);
        } else {
            yield from $this->values;
        }
        
        $this->values = [];
    }
    
    public function streamingFinished(Signal $signal): bool
    {
        if (empty($this->values)) {
            return parent::streamingFinished($signal);
        }
        
        \shuffle($this->values);
        
        if ($this->next instanceof DataAware) {
            $this->next->setCollectedData($this->values);
            $this->values = [];
            
            return $this->next->streamingFinished($signal);
        }
        
        $signal->restartWith(Producers::getAdapter($this->values), $this->next);
        $this->values = [];
        
        return true;
    }
    
    public function mergeWith(Shuffle $other): ?Shuffle
    {
        return null;
    }
    
    public function destroy(): void
    {
        if (!$this->isDestroying) {
            $this->values = [];
            
            parent::destroy();
        }
    }
}