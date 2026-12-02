<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Operation\Collecting\Shuffle;

use FiiSoft\Jackdaw\Producer\Tech\BaseProducer;

final class ShuffleArrrayIterator extends BaseProducer
{
    /** @var array<string|int, mixed> */
    private array $data;
    
    /**
     * @param array<string|int, mixed> $data
     */
    public function __construct(array $data)
    {
        $this->data = $data;
    }
    
    /**
     * @inheritDoc
     */
    public function getIterator(): \Iterator
    {
        $keys = \array_keys($this->data);
        \shuffle($keys);
        
        foreach ($keys as $key) {
            yield $key => $this->data[$key];
        }
    }
    
    public function destroy(): void
    {
        if (!$this->isDestroying) {
            $this->data = [];
            
            parent::destroy();
        }
    }
}