<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Operation\Collecting\Reverse;

use FiiSoft\Jackdaw\Operation\Internal\BaseOperation;
use FiiSoft\Jackdaw\Operation\Internal\Descriptor\ChangesTheOrder;
use FiiSoft\Jackdaw\Operation\Internal\Descriptor\CollectsItems;

abstract class Reverse extends BaseOperation implements CollectsItems, ChangesTheOrder
{
    protected bool $reindex = false;
    
    public function __construct(bool $reindex = false)
    {
        $this->reindex = $reindex;
    }
    
    final public function isReindexed(): bool
    {
        return $this->reindex;
    }
}