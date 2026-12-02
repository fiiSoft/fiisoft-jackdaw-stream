<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Memo\Adapter\Sequence;

use FiiSoft\Jackdaw\Exception\InvalidParamException;
use FiiSoft\Jackdaw\Internal\Helper;
use FiiSoft\Jackdaw\Memo\Adapter\Sequence\Reader\KeyReader;
use FiiSoft\Jackdaw\Memo\Adapter\Sequence\Reader\PairReader;
use FiiSoft\Jackdaw\Memo\Adapter\Sequence\Reader\TupleReader;
use FiiSoft\Jackdaw\Memo\Adapter\Sequence\Reader\ValueReader;
use FiiSoft\Jackdaw\Memo\Inspector\Adapter\ExternalSequenceInspector;
use FiiSoft\Jackdaw\Memo\MemoReader;
use FiiSoft\Jackdaw\Memo\Sequence\Matcher\SequenceMatcherPredicate;
use FiiSoft\Jackdaw\Memo\Sequence\Predicate\SequenceCallablePredicate;
use FiiSoft\Jackdaw\Memo\Sequence\Predicate\SequenceExternalPredicate;
use FiiSoft\Jackdaw\Memo\Sequence\Predicate\SequenceObjectPredicate;
use FiiSoft\Jackdaw\Memo\SequenceInspector;
use FiiSoft\Jackdaw\Memo\SequenceMemo;
use FiiSoft\Jackdaw\Memo\SequencePredicate;
use FiiSoft\Jackdaw\Published\SequenceInspectorApi;
use FiiSoft\Jackdaw\Reducer\Reducer;
use FiiSoft\Jackdaw\Stream;

abstract class BaseSequenceMemo implements SequenceMemo
{
    /** @var MemoReader[] */
    private array $keyReaders = [];
    
    /** @var MemoReader[] */
    private array $valueReaders = [];
    
    /** @var MemoReader[] */
    private array $tupleReaders = [];
    
    /** @var MemoReader[] */
    private array $pairReaders = [];
    
    private int $index = -1;
    
    /**
     * @inheritDoc
     */
    final public function matches(array $pattern, $matcher = null): SequencePredicate
    {
        return new SequenceMatcherPredicate($this, $pattern, $matcher);
    }
    
    /**
     * @inheritDoc
     */
    final public function inspect($inspector): SequencePredicate
    {
        if (\is_callable($inspector)) {
            return new SequenceCallablePredicate($this, $inspector);
        }
        
        if ($inspector instanceof SequenceInspector) {
            if ($inspector instanceof ExternalSequenceInspector) {
                $inspector = $inspector->externalInspector();
            } else {
                return new SequenceObjectPredicate($this, $inspector);
            }
        }
        
        if ($inspector instanceof SequenceInspectorApi) {
            return new SequenceExternalPredicate($this, $inspector);
        }
        
        throw InvalidParamException::describe('inspector', $inspector);
    }
    
    /**
     * @inheritDoc
     */
    final public function reduce($reducer)
    {
        $this->assertReducerIsValid($reducer);
        
        if ($this->isEmpty()) {
            return null;
        }
        
        return $reducer instanceof Reducer ? $this->reduceByReducer($reducer) : $this->reduceByCallable($reducer);
    }
    
    /**
     * @param Reducer|callable $reducer
     */
    private function assertReducerIsValid($reducer): void
    {
        if ($reducer instanceof Reducer) {
            $reducer->reset();
            
            return;
        }
        
        if (\is_callable($reducer)) {
            if (Helper::getNumOfArgs($reducer) === 2) {
                return;
            }
            
            throw Helper::wrongNumOfArgsException('Reducer', Helper::getNumOfArgs($reducer), 2);
        }
        
        throw InvalidParamException::describe('Reducer', $reducer);
    }
    
    final public function key(int $index): MemoReader
    {
        if (!isset($this->keyReaders[$index])) {
            $this->keyReaders[$index] = new KeyReader($this, $index);
        }
        
        return $this->keyReaders[$index];
    }
    
    final public function value(int $index): MemoReader
    {
        if (!isset($this->valueReaders[$index])) {
            $this->valueReaders[$index] = new ValueReader($this, $index);
        }
        
        return $this->valueReaders[$index];
    }
    
    final public function tuple(int $index): MemoReader
    {
        if (!isset($this->tupleReaders[$index])) {
            $this->tupleReaders[$index] = new TupleReader($this, $index);
        }
        
        return $this->tupleReaders[$index];
    }
    
    final public function pair(int $index): MemoReader
    {
        if (!isset($this->pairReaders[$index])) {
            $this->pairReaders[$index] = new PairReader($this, $index);
        }
        
        return $this->pairReaders[$index];
    }
    
    /**
     * @inheritDoc
     */
    final public function append(iterable $elements): void
    {
        foreach ($elements as $key => $value) {
            $this->write($value, $key);
        }
    }
    
    /**
     * @inheritDoc
     */
    final public function add($value): void
    {
        $this->write($value, ++$this->index);
    }
    
    final public function length(): int
    {
        return $this->count();
    }
    
    final public function stream(): Stream
    {
        return Stream::from($this);
    }
    
    public function clear(): void
    {
        $this->index = -1;
    }
    
    /**
     * @return mixed
     */
    abstract protected function reduceByCallable(callable $reducer);
    
    /**
     * @return mixed
     */
    abstract protected function reduceByReducer(Reducer $reducer);
}
