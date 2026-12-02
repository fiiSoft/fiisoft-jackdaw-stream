<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Memo\Inspector\Adapter;

use FiiSoft\Jackdaw\Memo\Inspector\BaseInspector;
use FiiSoft\Jackdaw\Memo\SequenceInspector;
use FiiSoft\Jackdaw\Memo\SequenceMemo;
use FiiSoft\Jackdaw\Published\SequenceInspectorApi;

final class ExternalSequenceInspector extends BaseInspector
{
    private SequenceInspectorApi $inspector;
    
    public function __construct(SequenceInspectorApi $inspector)
    {
        $this->inspector = $inspector;
    }
    
    public function inspect(SequenceMemo $sequence): bool
    {
        return $this->inspector->inspect($sequence);
    }
    
    public function equals(SequenceInspector $other): bool
    {
        return $other === $this || $other instanceof $this && $other->inspector === $this->inspector;
    }
    
    public function externalInspector(): SequenceInspectorApi
    {
        return $this->inspector;
    }
}