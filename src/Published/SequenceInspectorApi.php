<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Published;

use FiiSoft\Jackdaw\Memo\SequenceInspectorReady;
use FiiSoft\Jackdaw\Memo\SequenceMemo;

interface SequenceInspectorApi extends SequenceInspectorReady
{
    public function inspect(SequenceMemo $sequence): bool;
}