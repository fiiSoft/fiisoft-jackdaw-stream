<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Producer\Tech;

final class EmptyProducer extends BaseProducer
{
    /**
     * @inheritDoc
     */
    public function getIterator(): \Iterator
    {
        yield from [];
    }
}