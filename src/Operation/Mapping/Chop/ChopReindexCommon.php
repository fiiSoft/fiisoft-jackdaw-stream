<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Operation\Mapping\Chop;

use FiiSoft\Jackdaw\Internal\Signal;

trait ChopReindexCommon
{
    private int $index = -1;
    
    public function handle(Signal $signal): void
    {
        $this->source = $signal->item->value;
        
        $signal->continueWith($this, $this->next);
    }
    
    public function streamingFinished(Signal $signal): bool
    {
        if ($this->remnant === null) {
            return $this->next->streamingFinished($signal);
        }
        
        $signal->item->value = $this->remnant;
        $signal->item->key = ++$this->index;
        
        $this->remnant = null;
        $this->next->handle($signal);
        
        return true;
    }
}