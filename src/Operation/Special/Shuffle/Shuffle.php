<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Operation\Special\Shuffle;

use FiiSoft\Jackdaw\Operation\Internal\BaseOperation;
use FiiSoft\Jackdaw\Operation\Internal\Descriptor\ChangesTheOrder;

abstract class Shuffle extends BaseOperation implements ChangesTheOrder
{
    abstract public function mergeWith(Shuffle $other): ?Shuffle;
}