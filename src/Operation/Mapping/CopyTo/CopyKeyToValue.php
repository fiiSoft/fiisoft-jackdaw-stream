<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Operation\Mapping\CopyTo;

use FiiSoft\Jackdaw\Internal\Signal;
use FiiSoft\Jackdaw\Operation\Internal\Descriptor\AffectsValue;
use FiiSoft\Jackdaw\Operation\Mapping\SimpleCopyTo;

final class CopyKeyToValue extends SimpleCopyTo implements AffectsValue
{
    public function handle(Signal $signal): void
    {
        $signal->item->value = $signal->item->key;
        
        $this->next->handle($signal);
    }
    
    /**
     * @inheritDoc
     */
    public function buildStream(iterable $stream): iterable
    {
        foreach ($stream as $key => $_) {
            yield $key => $key;
        }
    }
}