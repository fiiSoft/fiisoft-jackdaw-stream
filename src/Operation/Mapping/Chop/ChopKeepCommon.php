<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Operation\Mapping\Chop;

use FiiSoft\Jackdaw\Internal\Signal;

trait ChopKeepCommon
{
    /** @var mixed */
    private $oldKey = null;
    
    /** @var mixed */
    private $key = null;
    
    public function handle(Signal $signal): void
    {
        $this->source = $signal->item->value;
        $this->key = $signal->item->key;
        
        $signal->continueWith($this, $this->next);
    }
    
    public function streamingFinished(Signal $signal): bool
    {
        if ($this->remnant === null) {
            return $this->next->streamingFinished($signal);
        }
        
        $signal->item->value = $this->remnant;
        $signal->item->key = $this->oldKey;
        
        $this->remnant = null;
        $this->next->handle($signal);
        
        return true;
    }
    
    public function destroy(): void
    {
        parent::destroy();
        
        $this->oldKey = $this->key = null;
    }
}