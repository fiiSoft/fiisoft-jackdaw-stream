<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Memo\Inspector\Logic;

use FiiSoft\Jackdaw\Exception\InvalidParamException;
use FiiSoft\Jackdaw\Memo\Inspector\BaseInspector;
use FiiSoft\Jackdaw\Memo\SequenceInspector;

abstract class LogicInspector extends BaseInspector
{
    /** @var SequenceInspector[]  */
    protected array $inspectors = [];
    
    final public function __construct(SequenceInspector ...$inspectors)
    {
        $inspectors = $this->normalize($this->unwrap($inspectors));
        
        if (\count($inspectors) < 2) {
            throw InvalidParamException::byName('inspectors');
        }
        
        $this->inspectors = $inspectors;
    }
    
    /**
     * @param SequenceInspector[] $inspectors
     * @return SequenceInspector[]
     */
    private function unwrap(array $inspectors): array
    {
        $result = [];
        
        foreach ($inspectors as $inspector) {
            if ($inspector instanceof static) {
                $result[] = $this->unwrap($inspector->inspectors);
            } else {
                $result[] = [$inspector];
            }
        }
        
        return \array_merge(...$result);
    }
    
    final public function equals(SequenceInspector $other): bool
    {
        if ($other === $this) {
            return true;
        }
        
        if (! $other instanceof $this) {
            return false;
        }
        
        if (\count($other->inspectors) !== \count($this->inspectors)) {
            return false;
        }
        
        for ($i = 0, $j = \count($this->inspectors); $i < $j; ++$i) {
            if (!$this->inspectors[$i]->equals($other->inspectors[$i])) {
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * @param SequenceInspector[] $inspectors
     * @return SequenceInspector[]
     */
    private function normalize(array $inspectors): array
    {
        $toRemove = [];
        
        for ($i = 0, $j = \count($inspectors); $i < $j; ++$i) {
            $current = $inspectors[$i];
            
            for ($k = $i + 1; $k < $j; ++$k) {
                if ($current->equals($inspectors[$k])) {
                    $toRemove[] = $k;
                }
            }
        }
        
        foreach ($toRemove as $key) {
            unset($inspectors[$key]);
        }
        
        return $inspectors;
    }
}