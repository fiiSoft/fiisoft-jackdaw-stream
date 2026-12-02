<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Operation\Collecting;

use FiiSoft\Jackdaw\Internal\DataAware;
use FiiSoft\Jackdaw\Internal\Signal;
use FiiSoft\Jackdaw\Operation\Collecting\Gather\GatherKeepKeys;
use FiiSoft\Jackdaw\Operation\Collecting\Gather\GatherReindexKeys;
use FiiSoft\Jackdaw\Operation\Internal\BaseOperation;
use FiiSoft\Jackdaw\Operation\Internal\Descriptor\CollectsItems;
use FiiSoft\Jackdaw\Operation\Internal\Descriptor\ResetsKeys;
use FiiSoft\Jackdaw\Operation\Internal\Reindexable;
use FiiSoft\Jackdaw\Producer\Producers;

abstract class Gather extends BaseOperation implements Reindexable, CollectsItems, ResetsKeys
{
    /** @var array<string|int, mixed> */
    protected array $data = [];
    
    private bool $reindex;
    
    final public static function create(bool $reindex = false): self
    {
        return $reindex ? new GatherReindexKeys($reindex) : new GatherKeepKeys($reindex);
    }
    
    final protected function __construct(bool $reindex = false)
    {
        $this->reindex = $reindex;
    }
    
    final public function streamingFinished(Signal $signal): bool
    {
        if (empty($this->data)) {
            return parent::streamingFinished($signal);
        }
        
        $data = [$this->data];
        $this->data = [];
        
        if ($this->next instanceof DataAware) {
            $this->next->setCollectedData($data);
            $data = [];
        }
        
        $signal->restartWith(Producers::getAdapter($data), $this->next);
        
        return true;
    }
    
    final public function isReindexed(): bool
    {
        return $this->reindex;
    }
    
    final public function destroy(): void
    {
        if (!$this->isDestroying) {
            $this->data = [];
            
            parent::destroy();
        }
    }
    
    final public function reindexed(): self
    {
        return $this->reindex ? $this : self::create(true);
    }
    
    /**
     * @return iterable<int, array<string|int, mixed>>
     */
    final protected function collectedData(): iterable
    {
        if (empty($this->data)) {
            return [];
        }
        
        if ($this->next instanceof DataAware) {
            $this->next->setCollectedData([$this->data]);
        } else {
            yield 0 => $this->data;
        }
        
        $this->data = [];
    }
}