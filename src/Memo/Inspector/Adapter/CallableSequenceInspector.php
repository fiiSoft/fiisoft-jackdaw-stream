<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Memo\Inspector\Adapter;

use FiiSoft\Jackdaw\Memo\Inspector\BaseInspector;
use FiiSoft\Jackdaw\Memo\SequenceInspector;
use FiiSoft\Jackdaw\Memo\SequenceMemo;

final class CallableSequenceInspector extends BaseInspector
{
    /** @var callable */
    private $callable;
    
    public function __construct(callable $callable)
    {
        $this->callable = $callable;
    }
    
    public function inspect(SequenceMemo $sequence): bool
    {
        return ($this->callable)($sequence);
    }
    
    public function equals(SequenceInspector $other): bool
    {
        return $other === $this || $other instanceof $this && $other->callable === $this->callable;
    }
}