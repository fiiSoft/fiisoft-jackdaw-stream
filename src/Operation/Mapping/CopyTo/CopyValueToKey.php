<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Operation\Mapping\CopyTo;

use FiiSoft\Jackdaw\Internal\Signal;
use FiiSoft\Jackdaw\Operation\Internal\Descriptor\AffectsKey;
use FiiSoft\Jackdaw\Operation\Mapping\SimpleCopyTo;

final class CopyValueToKey extends SimpleCopyTo implements AffectsKey
{
    public function handle(Signal $signal): void
    {
        $signal->item->key = $signal->item->value;
        
        $this->next->handle($signal);
    }
    
    /**
     * @inheritDoc
     */
    public function buildStream(iterable $stream): iterable
    {
        foreach ($stream as $value) {
            yield $value => $value;
        }
    }
}