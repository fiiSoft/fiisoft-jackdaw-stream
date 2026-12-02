<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Operation\Internal\ItemIterator;

use FiiSoft\Jackdaw\Internal\Item;
use FiiSoft\Jackdaw\Producer\Tech\BaseProducer;

final class ItemsIterator extends BaseProducer
{
    /** @var Item[] */
    private array $items;
    
    private IterationSpec $spec;
    
    /**
     * @param Item[] $items
     */
    public static function normal(array $items = []): self
    {
        return new self($items);
    }
    
    /**
     * @param Item[] $items
     */
    public static function reversed(array $items = []): self
    {
        return new self($items, new IterationSpec(true));
    }
    
    /**
     * @param Item[] $items
     */
    public static function custom(array $items, IterationSpec $spec): self
    {
        return new self($items, $spec);
    }
    
    /**
     * @param Item[] $items
     */
    private function __construct(array $items = [], ?IterationSpec $spec = null)
    {
        $this->items = $items;
        $this->spec = $spec ?? new IterationSpec();
    }
    
    public function getIterator(): \Generator
    {
        $params = $this->spec->computeIterationParams(\count($this->items));
        
        if ($params->isReversed) {
            for ($i = $params->first; $i >= $params->last; --$i) {
                yield $this->items[$i]->key => $this->items[$i]->value;
            }
        } elseif ($params->isNormal) {
            foreach ($this->items as $x) {
                yield $x->key => $x->value;
            }
        } else {
            for ($i = $params->first; $i <= $params->last; ++$i) {
                yield $this->items[$i]->key => $this->items[$i]->value;
            }
        }
        
        $this->items = [];
    }
    
    /**
     * @param array<Item> $items
     */
    public function with(array $items): self
    {
        $this->items = $items;
        
        return $this;
    }
    
    public function destroy(): void
    {
        $this->items = [];
    }
}