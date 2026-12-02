<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Operation\Collecting\SortLimited;

use FiiSoft\Jackdaw\Comparator\Sorting\Sorting;
use FiiSoft\Jackdaw\Exception\InvalidParamException;
use FiiSoft\Jackdaw\Internal\Item;
use FiiSoft\Jackdaw\Internal\Signal;
use FiiSoft\Jackdaw\Operation\Collecting\SortLimited;
use FiiSoft\Jackdaw\Operation\Internal\ItemIterator\ItemsIterator;
use FiiSoft\Jackdaw\Operation\Internal\ItemIterator\IterationSpec;
use FiiSoft\Jackdaw\Producer\Producer;
use FiiSoft\Jackdaw\Stream;

final class MultiSortLimited extends SortLimited implements Producer
{
    /** @var \SplHeap<Item> */
    private \SplHeap $buffer;

    private Item $top;
    private ?IterationSpec $iterationSpec = null;
    
    /** @var Item[] */
    private array $items = [];
    
    private int $limit, $count = 0;
    private bool $reverseIteration = false;

    protected function __construct(int $limit, Sorting $sorting)
    {
        parent::__construct($sorting);

        if ($limit < 2) {
            throw InvalidParamException::describe('limit', $limit);
        }

        $this->limit = $limit;
        $this->buffer = new class extends \SplHeap { public function compare($value1, $value2): int { return 0; }};
    }

    public function handle(Signal $signal): void
    {
        if ($this->count < $this->limit) {
            $this->items[] = clone $signal->item;
            
            if (++$this->count === $this->limit) {
                $this->fillBuffer();
            }
        } elseif ($this->buffer->compare($signal->item, $this->top) < 0) {
            $this->buffer->extract();

            $this->top->key = $signal->item->key;
            $this->top->value = $signal->item->value;

            $this->buffer->insert($this->top);
            $this->top = $this->buffer->top();
        }
    }
    
    /**
     * @inheritDoc
     */
    public function streamingFinished(Signal $signal): bool
    {
        if (empty($this->items)) {
            return parent::streamingFinished($signal);
        }
        
        $this->restartWithSortedItems($signal, $this->sorting, $this->items);
        $this->items = [];
        
        return true;
    }
    
    public function buildStream(iterable $stream): iterable
    {
        $item = new Item();

        foreach ($stream as $item->key => $item->value) {
            if ($this->count < $this->limit) {
                $this->items[] = clone $item;

                if (++$this->count === $this->limit) {
                    $this->fillBuffer();
                }
            } elseif ($this->buffer->compare($item, $this->top) < 0) {
                $this->buffer->extract();

                $this->top->key = $item->key;
                $this->top->value = $item->value;

                $this->buffer->insert($this->top);
                $this->top = $this->buffer->top();
            }
        }

        if (empty($this->items)) {
            if ($this->isEmpty()) {
                return [];
            }

            yield from $this->createProducer();
        } else {
            yield from $this->sortedItems($this->sorting, $this->items);

            $this->items = [];
        }
    }
    
    private function fillBuffer(): void
    {
        $this->buffer = HeapFactory::createHeapForSorting($this->sorting);
        
        foreach ($this->items as $item) {
            $this->buffer->insert($item);
        }
        
        $this->top = $this->buffer->top();
        $this->items = [];
    }

    public function applyLimit(int $limit): bool
    {
        $limit = \min($this->limit, $limit);

        if ($limit !== $this->limit) {
            if ($limit < 2) {
                $this->limit = 1;
                return false;
            }

            $this->limit = $limit;
        }

        return true;
    }

    public function limit(): int
    {
        return $this->limit;
    }
    
    public function setIterationOffset(int $offset): void
    {
        $this->iterationSpec()->setSkip($offset);
    }
    
    public function reverseIteration(): void
    {
        $this->reverseIteration = !$this->reverseIteration;
    }

    protected function createProducer(): Producer
    {
        return $this;
    }
    
    /**
     * @inheritDoc
     */
    public function getIterator(): \Iterator
    {
        if ($this->reverseIteration) {
            $limit = $this->iterationSpec()->skip();
            if ($limit > 0) {
                yield from $this->limitedIterator($limit);
            } else {
                yield from $this->simpleIterator();
            }
        } else {
            yield from $this->customIterator();
        }
    }
    
    private function limitedIterator(int $limit): \Iterator
    {
        $cnt = 0;
        foreach ($this->buffer as $item) {
            if (++$cnt === $limit) {
                break;
            }
            yield $item->key => $item->value;
        }
    }
    
    private function simpleIterator(): \Iterator
    {
        foreach ($this->buffer as $item) {
            yield $item->key => $item->value;
        }
    }
    
    private function customIterator(): \Iterator
    {
        $items = [];
        foreach ($this->buffer as $item) {
            $items[] = $item;
        }
        
        yield from ItemsIterator::custom($items, $this->iterationSpec());
    }
    
    private function iterationSpec(): IterationSpec
    {
        if ($this->iterationSpec === null) {
            $this->iterationSpec = new IterationSpec(true);
        }
        
        return $this->iterationSpec;
    }

    protected function isEmpty(): bool
    {
        return $this->count === 0;
    }

    protected function __clone()
    {
        $this->buffer = clone $this->buffer;

        parent::__clone();
    }

    public function destroy(): void
    {
        if (!$this->isDestroying) {
            parent::destroy();

            foreach ($this->buffer as $_) {
                //noop
            }
        }
    }
    
    public function stream(): Stream
    {
        //this method is here only to satisfied Producer interface
        //@codeCoverageIgnoreStart
        return Stream::from($this);
        //@codeCoverageIgnoreEnd
    }
}