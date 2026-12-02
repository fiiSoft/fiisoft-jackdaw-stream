<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Memo\Inspector;

use FiiSoft\Jackdaw\Memo\SequenceInspector;
use FiiSoft\Jackdaw\Memo\SequenceMemo;

final class KeysAndValuesMakePairs extends BaseInspector
{
    public function inspect(SequenceMemo $sequence): bool
    {
        foreach ($sequence as $key => $value) {
            if ($key !== $value) {
                return false;
            }
        }
        
        return true;
    }
    
    public function equals(SequenceInspector $other): bool
    {
        return $other instanceof $this;
    }
}