<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Memo\Inspector;

use FiiSoft\Jackdaw\Exception\InvalidParamException;
use FiiSoft\Jackdaw\Memo\Inspector\Adapter\CallableSequenceInspector;
use FiiSoft\Jackdaw\Memo\Inspector\Adapter\ExternalSequenceInspector;
use FiiSoft\Jackdaw\Memo\Inspector\Length\SequenceLengthIs;
use FiiSoft\Jackdaw\Memo\Inspector\Length\SequenceLengthIsAtLeast;
use FiiSoft\Jackdaw\Memo\Inspector\Length\SequenceLengthIsAtMost;
use FiiSoft\Jackdaw\Memo\Inspector\Length\SequenceLengthIsBetween;
use FiiSoft\Jackdaw\Memo\Inspector\Logic\InspectorAND;
use FiiSoft\Jackdaw\Memo\Inspector\Logic\InspectorOR;
use FiiSoft\Jackdaw\Memo\Inspector\State\SequenceIsEmpty;
use FiiSoft\Jackdaw\Memo\Inspector\State\SequenceIsFull;
use FiiSoft\Jackdaw\Memo\Inspector\State\SequenceIsNotEmpty;
use FiiSoft\Jackdaw\Memo\Inspector\State\SequenceIsNotFull;
use FiiSoft\Jackdaw\Memo\SequenceInspector;
use FiiSoft\Jackdaw\Memo\SequenceInspectorReady;
use FiiSoft\Jackdaw\Published\SequenceInspectorApi;
use FiiSoft\Jackdaw\ValueRef\IntProvider;

final class Inspectors
{
    public static function AND(SequenceInspector ...$inspectors): SequenceInspector
    {
        return new InspectorAND(...$inspectors);
    }
    
    public static function OR(SequenceInspector ...$inspectors): SequenceInspector
    {
        return new InspectorOR(...$inspectors);
    }
    
    public static function NOT(SequenceInspector $inspector): SequenceInspector
    {
        return $inspector->negate();
    }
    
    public static function isFull(): SequenceInspector
    {
        return new SequenceIsFull();
    }
    
    public static function isNotFull(): SequenceInspector
    {
        return new SequenceIsNotFull();
    }
    
    public static function isEmpty(): SequenceInspector
    {
        return new SequenceIsEmpty();
    }
    
    public static function isNotEmpty(): SequenceInspector
    {
        return new SequenceIsNotEmpty();
    }
    
    /**
     * @param IntProvider|callable|int $length
     */
    public static function lengthIs($length): SequenceInspector
    {
        return new SequenceLengthIs($length);
    }
    
    /**
     * @param IntProvider|callable|int $length
     */
    public static function lengthIsAtLeast($length): SequenceInspector
    {
        return new SequenceLengthIsAtLeast($length);
    }
    
    /**
     * @param IntProvider|callable|int $length
     */
    public static function lengthIsAtMost($length): SequenceInspector
    {
        return new SequenceLengthIsAtMost($length);
    }
    
    /**
     * It's a minLength <= length <= maxLength comparison.
     *
     * @param IntProvider|callable|int $minLength
     * @param IntProvider|callable|int $maxLength
     */
    public static function lengthIsBetween($minLength, $maxLength): SequenceInspector
    {
        return new SequenceLengthIsBetween($minLength, $maxLength);
    }
    
    public static function keysAndValuesMakePairs(): SequenceInspector
    {
        return new KeysAndValuesMakePairs();
    }
    
    public static function allValuesAreTheSame(): SequenceInspector
    {
        return new AllValuesAreTheSame();
    }
    
    public static function allValuesAreDifferent(): SequenceInspector
    {
        return new AllValuesAreDifferent();
    }
    
    /**
     * Callable must accept SequenceMemo object as the first argument, and return bool.
     *
     * @param SequenceInspectorReady|callable $inspector
     */
    public static function wrap($inspector): SequenceInspector
    {
        if (\is_callable($inspector)) {
            return new CallableSequenceInspector($inspector);
        }
        
        if ($inspector instanceof SequenceInspectorApi) {
            return new ExternalSequenceInspector($inspector);
        }
        
        if ($inspector instanceof SequenceInspector) {
            return $inspector;
        }
        
        throw InvalidParamException::describe('inspector', $inspector);
    }
}