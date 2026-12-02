<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Memo\Adapter\Sequence;

use FiiSoft\Jackdaw\Memo\Entry;
use FiiSoft\Jackdaw\Reducer\Reducer;

final class InfiniteSequenceMemo extends BaseSequenceMemo
{
    /** @var Entry[] */
    private array $entries = [];
    
    /**
     * @inheritDoc
     */
    public function write($value, $key): void
    {
        $this->entries[] = new Entry($key, $value);
    }
    
    public function get(int $index): Entry
    {
        return $index >= 0 ? $this->entries[$index] : $this->entries[$index + \count($this->entries)];
    }
    
    public function count(): int
    {
        return \count($this->entries);
    }
    
    public function maxLength(): ?int
    {
        return null;
    }
    
    public function isEmpty(): bool
    {
        return empty($this->entries);
    }
    
    public function isFull(): bool
    {
        return false;
    }
    
    /**
     * @inheritDoc
     */
    public function valueOf(int $index)
    {
        return $this->get($index)->value;
    }
    
    /**
     * @inheritDoc
     */
    public function keyOf(int $index)
    {
        return $this->get($index)->key;
    }
    
    public function remove(int $index): Entry
    {
        if ($index < 0) {
            $index += \count($this->entries);
        }
        
        $removed = $this->entries[$index];
        unset($this->entries[$index]);
        
        if ($index < \count($this->entries)) {
            $this->entries = \array_values($this->entries);
        }
        
        return $removed;
    }
    
    /**
     * @inheritDoc
     */
    public function fold($initial, callable $reducer)
    {
        $acc = $initial;
        
        foreach ($this->entries as $entry) {
            $acc = $reducer($acc, $entry->value, $entry->key);
        }
        
        return $acc;
    }
    
    /**
     * @inheritDoc
     */
    protected function reduceByCallable(callable $reducer)
    {
        $acc = $this->entries[0]->value;
        
        for ($i = 1, $max = \count($this->entries); $i < $max; ++$i) {
            $acc = $reducer($acc, $this->entries[$i]->value);
        }
        
        return $acc;
    }
    
    /**
     * @inheritDoc
     */
    protected function reduceByReducer(Reducer $reducer)
    {
        foreach ($this->entries as $value) {
            $reducer->consume($value->value);
        }
        
        return $reducer->result();
    }
    
    public function clear(): void
    {
        parent::clear();
        
        $this->entries = [];
    }
    
    public function toArray(): array
    {
        $result = [];
        
        foreach ($this->entries as $entry) {
            $result[$entry->key] = $entry->value;
        }
        
        return $result;
    }
    
    public function getValues(): array
    {
        $result = [];
        
        foreach ($this->entries as $entry) {
            $result[] = $entry->value;
        }
        
        return $result;
    }
    
    public function getKeys(): array
    {
        $result = [];
        
        foreach ($this->entries as $entry) {
            $result[] = $entry->key;
        }
        
        return $result;
    }
    
    public function getIterator(): \Traversable
    {
        return (function () {
            foreach ($this->entries as $entry) {
                yield $entry->key => $entry->value;
            }
        })();
    }
    
    public function destroy(): void
    {
        $this->clear();
    }
}