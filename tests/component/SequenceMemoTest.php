<?php declare(strict_types=1);

namespace FiiSoft\Test\Jackdaw;

use FiiSoft\Jackdaw\Exception\InvalidParamException;
use FiiSoft\Jackdaw\Filter\Filters;
use FiiSoft\Jackdaw\Internal\Helper;
use FiiSoft\Jackdaw\Matcher\MatchBy;
use FiiSoft\Jackdaw\Memo\Inspector\Inspectors;
use FiiSoft\Jackdaw\Memo\Memo;
use FiiSoft\Jackdaw\Memo\SequenceInspector;
use FiiSoft\Jackdaw\Memo\SequenceMemo;
use FiiSoft\Jackdaw\Published\SequenceInspectorApi;
use FiiSoft\Jackdaw\Reducer\Reducers;
use FiiSoft\Jackdaw\ValueRef\IntNum;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SequenceMemoTest extends TestCase
{
    private const SEQ_DATA = [4 => 'a', 3 => 'b', 2 => 'c'];
    
    public function test_limited_sequence_throws_exception_when_length_is_less_then_one(): void
    {
        $this->expectExceptionObject(InvalidParamException::byName('length'));

        $this->sequence(0);
    }
    
    public function test_empty_sequence_contains_zero_elements(): void
    {
        self::assertSame(0, $this->sequence(2)->count());
    }
    
    public function test_empty_sequence_is_empty(): void
    {
        self::assertTrue($this->sequence(3)->isEmpty());
    }
    
    public function test_empty_sequence_returns_empty_array(): void
    {
        self::assertSame([], $this->sequence(2)->toArray());
    }
    
    public function test_count_returns_number_of_currently_stored_elements(): void
    {
        //given
        $sequence = $this->sequence(2);
        
        //when
        $sequence->add('a');
        
        //then
        self::assertSame(1, $sequence->count());
        
        //when
        $sequence->add('b');
        
        //then
        self::assertSame(2, $sequence->count());
    }
    
    public function test_number_of_stored_elements_never_exceeds_set_length_of_sequence(): void
    {
        //given
        $sequence = $this->limitedSequence();
        
        //when
        $sequence->add('a');
        
        //then
        self::assertSame(3, $sequence->count());
    }
    
    public function test_sequence_with_at_least_one_stored_element_is_not_empty(): void
    {
        //given
        $sequence = $this->sequence(3);
        
        //when
        $sequence->add('a');
        
        //then
        self::assertFalse($sequence->isEmpty());
    }
    
    public function test_limited_sequence_can_tell_when_is_full(): void
    {
        $sequence = $this->sequence(2);
        self::assertFalse($sequence->isFull());
        
        $sequence->add('a');
        self::assertFalse($sequence->isFull());
        
        $sequence->add('b');
        self::assertTrue($sequence->isFull());
    }
    
    public function test_infinite_sequence_memo_is_never_full(): void
    {
        //given
        $sequence = $this->sequence();
        
        //when
        $sequence->add('a');
        
        //then
        self::assertFalse($sequence->isFull());
    }
    
    public function test_sequence_can_return_all_collected_elements_as_array(): void
    {
        self::assertSame(self::SEQ_DATA, $this->limitedSequence()->toArray());
    }
    
    public function test_limited_sequence_allows_to_remove_any_element_counting_from_head(): void
    {
        //given
        $sequence = $this->limitedSequence();
        $sequence->write('d', 1); //b, c, d
        
        self::assertSame([3 => 'b', 2 => 'c', 1 => 'd'], $sequence->toArray());
        self::assertSame(3, $sequence->count());
        
        //when
        $removed = $sequence->remove(1); //b, d
        
        //then
        self::assertTrue($removed->is(2, 'c'));
        self::assertSame(2, $sequence->count());
        self::assertSame([3 => 'b', 1 => 'd'], $sequence->toArray());
        
        //when
        $removed = $sequence->remove(1);
        
        //then
        self::assertTrue($removed->is(1, 'd'));
        self::assertSame(1, $sequence->count());
        self::assertSame([3 => 'b'], $sequence->toArray());
        
        //when
        $removed = $sequence->remove(0);
        
        //then
        self::assertTrue($removed->is(3, 'b'));
        self::assertSame(0, $sequence->count());
        self::assertSame([], $sequence->toArray());
        
        //when
        $this->fillSequence($sequence, self::SEQ_DATA);
        
        //then
        self::assertSame(self::SEQ_DATA, $sequence->toArray());
        self::assertSame(3, $sequence->count());
    }
    
    public function test_limited_sequence_can_remove_the_last_element_counting_from_head(): void
    {
        //given
        $sequence = $this->limitedSequence();
        $sequence->write('d', 1);
        
        //when
        $removed = $sequence->remove(2);
        
        //then
        self::assertTrue($removed->is(1, 'd'));
        self::assertSame(2, $sequence->count());
        self::assertSame([3 => 'b', 2 => 'c'], $sequence->toArray());
    }
    
    public function test_limited_sequence_can_remove_any_element_counting_from_tail(): void
    {
        //given
        $sequence = $this->limitedSequence();
        
        //when
        $removed = $sequence->remove(-1);
        
        //then
        self::assertTrue($removed->is(2, 'c'));
        self::assertSame(2, $sequence->count());
        self::assertSame([4 => 'a', 3 => 'b'], $sequence->toArray());
    }
    
    public function test_limited_sequence_not_full_yet_allows_to_remove_elements(): void
    {
        //given
        $sequence = $this->sequence(3);
        
        $sequence->write('a', 1);
        $sequence->write('b', 2);
        
        //when
        $removed = $sequence->remove(-2);
        
        //then
        self::assertTrue($removed->is(1, 'a'));
        self::assertSame([2 => 'b'], $sequence->toArray());
    }
    
    public function test_sequence_can_return_particular_element_as_simple_array_of_key_and_value(): void
    {
        //given
        $sequence = $this->limitedSequence();
        
        //when
        $first = $sequence->pair(0);
        $second = $sequence->pair(1);
        $third = $sequence->pair(2);
        
        //then
        self::assertSame([4 => 'a'], $first->read());
        self::assertSame([3 => 'b'], $second->read());
        self::assertSame([2 => 'c'], $third->read());
    }
    
    public function test_sequence_can_return_particular_element_as_tuple_with_key_and_array(): void
    {
        //given
        $sequence = $this->limitedSequence();
        
        //when
        $first = $sequence->tuple(0);
        $second = $sequence->tuple(1);
        $third = $sequence->tuple(2);
        
        //then
        self::assertSame([4, 'a'], $first->read());
        self::assertSame([3, 'b'], $second->read());
        self::assertSame([2, 'c'], $third->read());
    }
    
    public function test_sequence_can_return_element_as_pair_counting_from_the_end(): void
    {
        //given
        $sequence = $this->limitedSequence();
        
        //when
        $firstFromTheEnd = $sequence->pair(-1);
        $secondFromTheEnd = $sequence->pair(-2);
        $thirdFromTheEnd = $sequence->pair(-3);
        
        //then
        self::assertSame([2 => 'c'], $firstFromTheEnd->read());
        self::assertSame([3 => 'b'], $secondFromTheEnd->read());
        self::assertSame([4 => 'a'], $thirdFromTheEnd->read());
    }
    
    public function test_sequence_can_return_element_as_tuple_counting_from_the_end(): void
    {
        //given
        $sequence = $this->limitedSequence();
        
        //when
        $firstFromTheEnd = $sequence->tuple(-1);
        $secondFromTheEnd = $sequence->tuple(-2);
        $thirdFromTheEnd = $sequence->tuple(-3);
        
        //then
        self::assertSame([2, 'c'], $firstFromTheEnd->read());
        self::assertSame([3, 'b'], $secondFromTheEnd->read());
        self::assertSame([4, 'a'], $thirdFromTheEnd->read());
    }
    
    public function test_sequence_can_return_value_reader_of_particular_element(): void
    {
        //given
        $sequence = $this->limitedSequence();
        
        //when
        $firstValue = $sequence->value(0);
        $lastValue = $sequence->value(-1);
        
        //then
        self::assertSame('a', $firstValue->read());
        self::assertSame('c', $lastValue->read());
    }
    
    public function test_sequence_can_return_key_reader_of_particular_element(): void
    {
        //given
        $sequence = $this->limitedSequence();
        
        //when
        $firstKey = $sequence->key(0);
        $lastKey = $sequence->key(-1);
        
        //then
        self::assertSame(4, $firstKey->read());
        self::assertSame(2, $lastKey->read());
    }

    public function test_sequence_allows_to_clear_all_of_its_elements(): void
    {
        //given
        $sequence = $this->limitedSequence();
        
        //when
        $sequence->clear();
        
        //then
        self::assertSame([], $sequence->toArray());
        self::assertSame(0, $sequence->count());
        self::assertFalse($sequence->isFull());
        self::assertTrue($sequence->isEmpty());
    }

    public function test_sequence_allows_to_return_particular_element(): void
    {
        //given
        $sequence = $this->limitedSequence();
        
        //when
        $first = $sequence->get(0);
        $last = $sequence->get(-1);
        
        //then
        self::assertSame('a', $first->value);
        self::assertSame(4, $first->key);
        
        self::assertEquals('c', $last->value);
        self::assertEquals(2, $last->key);
    }
    
    public function test_limited_sequence_can_return_value_of_particular_element_directly(): void
    {
        self::assertSame('c', $this->limitedSequence()->valueOf(-1));
    }
    
    public function test_limited_sequence_can_return_key_of_particular_element_directly(): void
    {
        self::assertSame(4, $this->limitedSequence()->keyOf(0));
    }
    
    public function test_sequence_is_iterable(): void
    {
        $sequence = $this->sequence(2);
        
        self::assertSame([], \iterator_to_array($sequence));
        
        $sequence->write('a', 1);
        self::assertSame([1 => 'a'], \iterator_to_array($sequence));
        
        $sequence->write('b', 2);
        self::assertSame([1 => 'a', 2 => 'b'], \iterator_to_array($sequence));
        
        $sequence->write('c', 3);
        self::assertSame([2 => 'b', 3 => 'c'], \iterator_to_array($sequence));
    }
    
    public function test_limited_sequence_provides_fold_operation(): void
    {
        //given
        $sequence = $this->limitedSequence();
        
        //when
        $folded = $sequence->fold('*', static fn(string $acc, string $value, int $key): string => $acc.$value.$key);
        
        //then
        self::assertSame('*a4b3c2', $folded);
    }
    
    public function test_infinite_sequence_provides_fold_operation(): void
    {
        //given
        $sequence = $this->infiniteSequence();
        
        //when
        $folded = $sequence->fold('*', static fn(string $acc, string $value, int $key): string => $acc.$value.$key);
        
        //then
        self::assertSame('*a4b3c2', $folded);
    }
    
    public function test_limited_sequence_provides_reduce_operation(): void
    {
        //given
        $sequence = $this->limitedSequence();
        
        //when
        $reduced = $sequence->reduce(static fn(string $acc, string $value): string => $acc.$value);
        
        //then
        self::assertSame('abc', $reduced);
    }
    
    public function test_sequence_can_be_streamed(): void
    {
        //given
        $sequence = $this->limitedSequence();
        
        //when
        $result = $sequence->stream()->flip()->reduce(Reducers::sum())->get();
        
        //then
        self::assertSame(9, $result);
    }
    
    public function test_sequence_matches_compare_values_1(): void
    {
        $this->examineSequenceByValues(null);
    }
    
    public function test_sequence_matches_compare_values_2(): void
    {
        $this->examineSequenceByValues(MatchBy::values());
    }
    
    public function test_sequence_matches_compare_values_3(): void
    {
        $this->examineSequenceByValues(static fn($a, $b): bool => $a === $b);
    }
    
    public function test_sequence_matches_compare_values_4(): void
    {
        $this->examineSequenceByValues(MatchBy::values(static fn($a, $b): bool => $a === $b));
    }
    
    public function test_sequence_matches_compare_values_5(): void
    {
        $this->examineSequenceByValues(static fn($a, $b): int => $a <=> $b);
    }
    
    private function examineSequenceByValues($matcher): void
    {
        $sequence = $this->limitedSequence();
        
        self::assertFalse($sequence->matches([], $matcher)->evaluate());
        self::assertFalse($sequence->matches(['a'], $matcher)->evaluate());
        self::assertFalse($sequence->matches(['a', 'b'], $matcher)->evaluate());
        self::assertFalse($sequence->matches(['a', 'b', 'd'], $matcher)->evaluate());
        self::assertFalse($sequence->matches(['b', 'a', 'c'], $matcher)->evaluate());
        
        self::assertTrue($sequence->matches(['a', 'b', 'c'], $matcher)->evaluate());
    }
    
    public function test_sequence_matches_compare_values_6(): void
    {
        $sequence = $this->sequence(3);
        
        $sequence->write('A', 1);
        $sequence->write('b', 2);
        
        self::assertFalse($sequence->matches(['a', 'b'])->evaluate());
        
        self::assertFalse($sequence->matches(['a', 'c'], '\strcasecmp')->evaluate());
        self::assertFalse($sequence->matches(['a', 'c'], MatchBy::values('\strcasecmp'))->evaluate());
        
        self::assertTrue($sequence->matches(['a', 'B'], '\strcasecmp')->evaluate());
        self::assertTrue($sequence->matches(['a', 'B'], MatchBy::values('\strcasecmp'))->evaluate());
    }
    
    public function test_sequence_matches_compare_keys_1(): void
    {
        $this->examineSequenceByKeys(MatchBy::keys());
    }
    
    public function test_sequence_matches_compare_keys_2(): void
    {
        $this->examineSequenceByKeys(MatchBy::keys(static fn($a, $b): bool => $a === $b));
    }
    
    public function test_sequence_matches_compare_keys_3(): void
    {
        $this->examineSequenceByKeys(MatchBy::keys(static fn($a, $b): int => $a <=> $b));
    }
    
    private function examineSequenceByKeys($matcher): void
    {
        $sequence = $this->limitedSequence();
        
        self::assertFalse($sequence->matches([], $matcher)->evaluate());
        self::assertFalse($sequence->matches([4 => 'o'], $matcher)->evaluate());
        self::assertFalse($sequence->matches([4 => 'o', 3 => 'o'], $matcher)->evaluate());
        self::assertFalse($sequence->matches([4 => 'o', 3 => 'o', 1 => 'o'], $matcher)->evaluate());
        self::assertFalse($sequence->matches([4 => 'o', 2 => 'o', 3 => 'o'], $matcher)->evaluate());
        
        self::assertTrue($sequence->matches([4 => 'o', 3 => 'o', 2 => 'o'], $matcher)->evaluate());
    }
    
    public function test_sequence_matches_compare_keys_4(): void
    {
        $sequence = $this->sequence(3);
        
        $sequence->write(1, 'A');
        $sequence->write(2, 'b');
        
        self::assertFalse($sequence->matches(['a' => 0, 'c' => 0], MatchBy::keys('\strcasecmp'))->evaluate());
        self::assertTrue($sequence->matches(['a' => 0, 'B' => 0], MatchBy::keys('\strcasecmp'))->evaluate());
    }
    
    public function test_sequence_matches_compare_both_1(): void
    {
        $this->examineSequenceByValuesAndKeys(MatchBy::both());
    }
    
    public function test_sequence_matches_compare_both_2(): void
    {
        $this->examineSequenceByValuesAndKeys(MatchBy::both(static fn($a, $b): bool => $a === $b));
    }
    
    public function test_sequence_matches_compare_both_3(): void
    {
        $this->examineSequenceByValuesAndKeys(MatchBy::both(static fn($a, $b): int => $a <=> $b));
    }
    
    private function examineSequenceByValuesAndKeys($matcher): void
    {
        $sequence = $this->limitedSequence();
        
        self::assertFalse($sequence->matches([4 => 'a', 3 => 'b', 1 => 'c'], $matcher)->evaluate());
        self::assertFalse($sequence->matches([4 => 'a', 2 => 'c', 3 => 'b'], $matcher)->evaluate());
        self::assertFalse($sequence->matches([4 => 'a', 3 => 'c', 2 => 'e'], $matcher)->evaluate());
        
        self::assertTrue($sequence->matches(self::SEQ_DATA, $matcher)->evaluate());
    }
    
    public function test_sequence_matches_compare_full_1(): void
    {
        $this->examineSequenceFull(static fn($v1, $v2, $k1, $k2): bool => $v1 === $v2 && $k1 === $k2);
    }
    
    public function test_sequence_matches_compare_full_2(): void
    {
        $this->examineSequenceFull(static fn($v1, $v2, $k1, $k2): int => $v1 <=> $v2 ?: $k1 <=> $k2);
    }
    
    public function test_sequence_matches_compare_full_3(): void
    {
        $this->examineSequenceFull(MatchBy::full(static fn($v1, $v2, $k1, $k2): bool => $v1 === $v2 && $k1 === $k2));
    }
    
    public function test_sequence_matches_compare_full_4(): void
    {
        //int
        $this->examineSequenceFull(MatchBy::full(static fn($v1, $v2, $k1, $k2): int => $v1 <=> $v2 ?: $k1 <=> $k2));
    }
    
    private function examineSequenceFull($matcher): void
    {
        $sequence = $this->limitedSequence();
        
        self::assertFalse($sequence->matches([4 => 'a', 3 => 'b', 1 => 'c'], $matcher)->evaluate());
        self::assertFalse($sequence->matches([4 => 'a', 2 => 'c', 3 => 'b'], $matcher)->evaluate());
        self::assertFalse($sequence->matches([4 => 'a', 3 => 'c', 2 => 'e'], $matcher)->evaluate());
        
        self::assertTrue($sequence->matches(self::SEQ_DATA, $matcher)->evaluate());
    }
    
    public function test_empty_sequence_matches(): void
    {
        $sequence = $this->sequence(3);
        
        self::assertTrue($sequence->matches([])->evaluate());
        self::assertFalse($sequence->matches(['a'])->evaluate());
    }
    
    public function test_method_matches_throws_exception_when_matcher_is_invalid(): void
    {
        $this->expectExceptionObject(InvalidParamException::byName('matcher'));
        
        $this->limitedSequence()->matches(['a', 'b', 'c'], 15);
    }
    
    public function test_method_matches_throws_exception_when_matcher_requires_unsupported_number_of_args_1(): void
    {
        $this->expectExceptionObject(Helper::wrongNumOfArgsException('Matcher', 1, 2, 4));
        
        $this->limitedSequence()->matches(['a', 'b', 'c'], '\strtolower');
    }
    
    public function test_method_matches_throws_exception_when_matcher_requires_unsupported_number_of_args_2(): void
    {
        $this->expectExceptionObject(Helper::wrongNumOfArgsException('Matcher', 1, 2));
        
        $this->limitedSequence()->matches(['a', 'b', 'c'], MatchBy::values('\strtolower'));
    }
    
    public function test_sequence_throws_exception_when_argument_for_method_inspect_is_invalid(): void
    {
        $this->expectExceptionObject(InvalidParamException::byName('inspector'));
        
        $this->limitedSequence()->inspect(15);
    }
    
    public function test_infinite_sequence_memo_allows_to_get_value_and_key_of_stored_elements_directly(): void
    {
        $sequence = $this->sequence();
        
        $sequence->write('a', 1);
        
        self::assertSame('a', $sequence->valueOf(0));
        self::assertSame(1, $sequence->keyOf(0));
        
        self::assertSame('a', $sequence->valueOf(-1));
        self::assertSame(1, $sequence->keyOf(-1));
        
        $sequence->write('b', 2);
        
        self::assertSame('a', $sequence->valueOf(0));
        self::assertSame(1, $sequence->keyOf(0));
        
        self::assertSame('b', $sequence->valueOf(-1));
        self::assertSame(2, $sequence->keyOf(-1));
        
        $sequence->write('c', 3);
        
        self::assertSame('a', $sequence->valueOf(0));
        self::assertSame(1, $sequence->keyOf(0));
        
        self::assertSame('c', $sequence->valueOf(-1));
        self::assertSame(3, $sequence->keyOf(-1));
    }
    
    public function test_infinite_sequence_is_iterable(): void
    {
        $sequence = $this->infiniteSequence();
        
        $result = [];
        foreach ($sequence as $key => $value) {
            $result[$key] = $value;
        }
        
        self::assertSame(self::SEQ_DATA, $result);
    }
    
    public function test_sequence_of_length_1_keeps_only_the_last_element(): void
    {
        $sequence = $this->sequence(1);
     
        $sequence->write('a', 1);
        
        self::assertTrue($sequence->get(0)->is(1, 'a'));
        self::assertTrue($sequence->get(-1)->is(1, 'a'));
     
        $sequence->write('b', 2);
        
        self::assertTrue($sequence->get(0)->is(2, 'b'));
        self::assertTrue($sequence->get(-1)->is(2, 'b'));
    }
    
    public function test_sequence_of_length_1_throws_exception_when_index_is_invalid_on_get(): void
    {
        //Assert
        $this->expectExceptionObject(InvalidParamException::byName('index'));
        
        //Arrange
        $sequence = $this->sequence(1);
        $sequence->write('a', 1);
        
        //Act
        $sequence->get(2);
    }
    
    public function test_sequence_of_length_1_allows_to_remove_its_element(): void
    {
        //given
        $sequence = $this->sequence(1);
        $sequence->write('a', 1);
        
        //when
        $removed = $sequence->remove(0);
        
        //then
        self::assertTrue($removed->is(1, 'a'));
        
        self::assertTrue($sequence->isEmpty());
        self::assertFalse($sequence->isFull());
        self::assertSame(0, $sequence->count());
    }
    
    public function test_sequence_of_length_1_throws_exception_when_index_is_invalid_on_remove(): void
    {
        //Assert
        $this->expectExceptionObject(InvalidParamException::byName('index'));
        
        //Arrange
        $sequence = $this->sequence(1);
        $sequence->write('a', 1);
        
        //Act
        $sequence->remove(2);
    }
    
    public function test_sequence_of_length_1_allows_to_remove_hold_element(): void
    {
        //given
        $sequence = $this->sequence(1);
        $sequence->write('a', 1);
        
        //when
        $sequence->clear();
        
        //then
        self::assertTrue($sequence->isEmpty());
        self::assertFalse($sequence->isFull());
        self::assertSame(0, $sequence->count());
    }
    
    public function test_sequence_of_length_1_can_be_destroyed(): void
    {
        //given
        $sequence = $this->sequence(1);
        $sequence->write('a', 1);
        
        //when
        $sequence->destroy();
        
        //then
        self::assertTrue($sequence->isEmpty());
        self::assertFalse($sequence->isFull());
        self::assertSame(0, $sequence->count());
    }
    
    public function test_sequence_of_length_1_is_iterable(): void
    {
        //given
        $sequence = $this->sequence(1);
        $sequence->write('a', 1);
        
        //when
        $result = \iterator_to_array($sequence);
        
        //then
        self::assertSame([1 => 'a'], $result);
    }
    
    public function test_sequence_of_length_1_toArray(): void
    {
        $sequence = $this->sequence(1);
        $sequence->write('a', 1);
        
        self::assertSame([1 => 'a'], $sequence->toArray());
        self::assertSame(['a'], $sequence->getValues());
        self::assertSame([1], $sequence->getKeys());
    }
    
    public function test_limited_sequence_can_be_destroyed(): void
    {
        //given
        $sequence = $this->limitedSequence();
        
        //when
        $sequence->destroy();
        
        //then
        self::assertTrue($sequence->isEmpty());
        self::assertFalse($sequence->isFull());
        self::assertSame(0, $sequence->count());
    }
    
    public function test_evaluate_of_predicate_matches_of_destroyed_limited_sequence(): void
    {
        //given
        $sequence = $this->limitedSequence();
        $predicate = $sequence->matches(['a', 'b', 'c']);
        
        self::assertTrue($predicate->evaluate());
        
        //when
        $sequence->destroy();
        
        //then
        self::assertFalse($predicate->evaluate());
    }
    
    public function test_infinite_sequence_can_be_destroyed(): void
    {
        //given
        $sequence = $this->infiniteSequence();
        $sequence->write('a', 1);
        
        //when
        $sequence->destroy();
        
        //then
        self::assertTrue($sequence->isEmpty());
        self::assertFalse($sequence->isFull());
        self::assertSame(0, $sequence->count());
    }
    
    public function test_SequenceCallableInspector_equals(): void
    {
        $callable = static fn(SequenceMemo $memo): bool => $memo->valueOf(0) === 1;
        
        $seq = $this->sequence();
        $foo = $seq->inspect($callable);
        $bar = $seq->inspect($callable);
        
        self::assertTrue($foo->equals($foo));
        self::assertTrue($foo->equals($bar));
        
        self::assertFalse($foo->equals($seq->inspect(static fn(SequenceMemo $memo): bool => $memo->valueOf(0) === 1)));
        
        self::assertFalse($foo->equals($this->sequence()->inspect($callable)));
    }
    
    public function test_ExternalSequenceInspector_equals(): void
    {
        $external = new class implements SequenceInspectorApi {
            public function inspect(SequenceMemo $sequence): bool {
                return $sequence->valueOf(0) === $sequence->valueOf(-1);
            }
        };
        
        $inspector1 = Inspectors::wrap($external);
        $inspector2 = Inspectors::wrap($external);
        
        $inspector3 = Inspectors::wrap(new class implements SequenceInspectorApi {
            public function inspect(SequenceMemo $sequence): bool {
                return $sequence->valueOf(0) === $sequence->valueOf(-1);
            }
        });
        
        self::assertTrue($inspector1->equals($inspector1));
        self::assertTrue($inspector1->equals($inspector2));
        
        self::assertFalse($inspector1->equals($inspector3));
    }
    
    public function test_SequenceLengthIs_equals(): void
    {
        $noooo = 5;
        
        $seq = $this->sequence();
        $foo = $seq->inspect(Inspectors::lengthIs(5));
        
        self::assertTrue($foo->equals($foo));
        self::assertTrue($foo->equals($seq->inspect(Inspectors::lengthIs(5))));
        self::assertTrue($foo->equals($seq->inspect(Inspectors::lengthIs(IntNum::constant(5)))));
        
        self::assertFalse($foo->equals($seq->inspect(Inspectors::lengthIs(IntNum::readFrom($noooo)))));
        self::assertFalse($foo->equals($this->sequence()->inspect(Inspectors::lengthIs(5))));
        self::assertFalse($foo->equals($seq->inspect(Inspectors::isEmpty())));
    }
    
    public function test_SequenceIsEmpty_equals(): void
    {
        $seq = $this->sequence();
        $foo = $seq->inspect(Inspectors::isEmpty());
        
        self::assertTrue($foo->equals($foo));
        self::assertTrue($foo->equals($seq->inspect(Inspectors::isEmpty())));
        
        self::assertFalse($foo->equals($seq->inspect(Inspectors::isFull())));
        self::assertFalse($foo->equals($this->sequence()->inspect(Inspectors::isEmpty())));
    }
    
    public function test_SequenceIsNotEmpty_equals(): void
    {
        $seq = $this->sequence();
        $foo = $seq->inspect(Inspectors::isNotEmpty());
        
        self::assertTrue($foo->equals($foo));
        self::assertTrue($foo->equals($seq->inspect(Inspectors::isNotEmpty())));
        
        self::assertFalse($foo->equals($seq->inspect(Inspectors::isFull())));
        self::assertFalse($foo->equals($this->sequence()->inspect(Inspectors::isNotEmpty())));
    }
    
    public function test_SequenceIsFull_equals(): void
    {
        $seq = $this->sequence(3);
        $foo = $seq->inspect(Inspectors::isFull());
        
        self::assertTrue($foo->equals($foo));
        self::assertTrue($foo->equals($seq->inspect(Inspectors::isFull())));
        
        self::assertFalse($foo->equals($seq->inspect(Inspectors::isEmpty())));
        self::assertFalse($foo->equals($this->sequence()->inspect(Inspectors::isFull())));
    }
    
    public function test_SequenceIsNotFull_equals(): void
    {
        $seq = $this->sequence(3);
        $foo = $seq->inspect(Inspectors::isNotFull());
        
        self::assertTrue($foo->equals($foo));
        self::assertTrue($foo->equals($seq->inspect(Inspectors::isNotFull())));
        
        self::assertFalse($foo->equals($seq->inspect(Inspectors::isEmpty())));
        self::assertFalse($foo->equals($this->sequence()->inspect(Inspectors::isNotFull())));
    }
    
    public function test_sequence_value_equals(): void
    {
        $seq = $this->sequence();
        
        $first = $seq->value(0);
        $second = $seq->value(1);
        
        self::assertTrue($first->equals($first));
        self::assertFalse($first->equals($second));
        
        self::assertTrue($first->equals($seq->value(0)));
        self::assertFalse($first->equals($this->sequence()->value(0)));
    }
    
    public function test_sequence_key_equals(): void
    {
        $seq = $this->sequence();
        
        $first = $seq->key(0);
        $second = $seq->key(1);
        
        self::assertTrue($first->equals($first));
        self::assertFalse($first->equals($second));
        
        self::assertTrue($first->equals($seq->key(0)));
        self::assertFalse($first->equals($this->sequence()->key(0)));
    }
    
    public function test_sequence_pair_equals(): void
    {
        $seq = $this->sequence();
        
        $first = $seq->pair(0);
        $second = $seq->pair(1);
        
        self::assertTrue($first->equals($first));
        self::assertFalse($first->equals($second));
        
        self::assertTrue($first->equals($seq->pair(0)));
        self::assertFalse($first->equals($this->sequence()->pair(0)));
    }
    
    public function test_change_state_of_limited_sequence_in_runtime_is_reflected_by_predicate(): void
    {
        $seq = $this->sequence(4);
        $predicate = $seq->matches(['a', 'b', 'c', 'd']);
        
        $this->fillSequence($seq, ['a', 'b', 'c']); //a, b, c
        self::assertFalse($predicate->evaluate());
        
        $seq->remove(1); //a, c
        $this->fillSequence($seq, ['a', 'b', 'c']); //a, c, a -> a, c, a, b -> c, a, b, c
        
        self::assertFalse($predicate->evaluate());
        self::assertSame(['c', 'a', 'b', 'c'], $seq->getValues());
        
        $seq->remove(-1); //c, a, b
        self::assertFalse($predicate->evaluate());
        self::assertSame(['c', 'a', 'b'], $seq->getValues());
        
        $this->fillSequence($seq, ['c', 'd']); //c, a, b, c -> a, b, c, d
        self::assertTrue($predicate->evaluate());
        self::assertSame(['a', 'b', 'c', 'd'], $seq->getValues());
        
        $seq->clear();
        self::assertFalse($predicate->evaluate());
        
        self::assertFalse($predicate->evaluate());
        $this->fillSequence($seq, ['a', 'b', 'c', 'e']);
        
        $seq->remove(-1);
        $seq->write('d', 0);
        
        self::assertTrue($predicate->evaluate());
        self::assertSame(['a', 'b', 'c', 'd'], $seq->getValues());
        
        $seq->clear();
        
        self::assertFalse($predicate->evaluate());
        self::assertSame([], $seq->getValues());
    }
    
    public function test_change_state_of_infinite_sequence_in_runtime_is_reflected_by_predicate(): void
    {
        $seq = $this->sequence();
        $predicate = $seq->matches(['a', 'b', 'c', 'd']);
        
        $this->fillSequence($seq, ['a', 'b', 'c']);
        self::assertFalse($predicate->evaluate());
        
        $seq->remove(1); //a, c
        $this->fillSequence($seq, ['a', 'b', 'c']); //a, c, a -> a, c, a, b -> a, c, a, b, c
        
        self::assertFalse($predicate->evaluate());
        self::assertSame(['a', 'c', 'a', 'b', 'c'], $seq->getValues());
        
        $seq->remove(-1);
        self::assertFalse($predicate->evaluate());
        self::assertSame(['a', 'c', 'a', 'b'], $seq->getValues());
        
        $this->fillSequence($seq, ['c', 'd']); //a, c, a, b, c, d
        self::assertFalse($predicate->evaluate());
        self::assertSame(['a', 'c', 'a', 'b', 'c', 'd'], $seq->getValues());
        
        $seq->remove(1);
        $seq->remove(0); //a, b, c, d
        
        self::assertTrue($predicate->evaluate());
        self::assertSame(['a', 'b', 'c', 'd'], $seq->getValues());
        
        $seq->clear();
        
        self::assertFalse($predicate->evaluate());
        self::assertSame([], $seq->getValues());
    }
    
    /**
     * @dataProvider getDataForTestReduceOnEmptySequenceReturnsNull
     */
    #[DataProvider('getDataForTestReduceOnEmptySequenceReturnsNull')]
    public function test_reduce_on_empty_sequence_returns_null(SequenceMemo $sequence): void
    {
        self::assertNull($sequence->reduce(static fn(int $acc, int $v): int => $acc + $v));
        self::assertNull($sequence->reduce(Reducers::sum()));
    }
    
    public static function getDataForTestReduceOnEmptySequenceReturnsNull(): iterable
    {
        return [
            'single' => [Memo::sequence(1)],
            'limited' => [Memo::sequence(5)],
            'infinite' => [Memo::sequence()],
        ];
    }
    
    /**
     * @dataProvider getDataForTestReduceNonEmptySequenceByReducerAndCallable
     */
    #[DataProvider('getDataForTestReduceNonEmptySequenceByReducerAndCallable')]
    public function test_reduce_non_empty_sequence_by_reducer_and_callable(SequenceMemo $sequence): void
    {
        $reducer1 = static fn(int $acc, int $v): int => $acc + $v;
        $reducer2 = Reducers::sum();
        
        $sequence->add(1);
        $sequence->add(2);
        
        self::assertSame(3, $sequence->reduce($reducer1));
        self::assertSame(3, $sequence->reduce($reducer2));
        
        $sequence->add(3);
        $sequence->add(4);
        
        self::assertSame(10, $sequence->reduce($reducer1));
        self::assertSame(10, $sequence->reduce($reducer2));
    }
    
    public static function getDataForTestReduceNonEmptySequenceByReducerAndCallable(): iterable
    {
        return [
            'limited' => [Memo::sequence(10)],
            'infinite' => [Memo::sequence()],
        ];
    }
    
    public function test_sequence_throws_exception_when_callable_passed_to_reduce_is_invalid(): void
    {
        $this->expectExceptionObject(Helper::wrongNumOfArgsException('Reducer', 1, 2));
        
        $this->sequence()->reduce(static fn(int $a): int => $a);
    }
    
    public function test_sequence_reduce_throws_exception_when_param_reducer_is_invalid(): void
    {
        $this->expectExceptionObject(InvalidParamException::describe('Reducer', 'this_is_not_callable'));
        
        $this->sequence()->reduce('this_is_not_callable');
    }
    
    public function test_finite_sequence_can_tell_what_is_its_max_length(): void
    {
        $sequence = $this->sequence(10);
        self::assertSame(10, $sequence->maxLength());
        
        $sequence->append([1, 2, 3]);
        self::assertSame(10, $sequence->maxLength());
    }
    
    public function test_infinite_sequence_cannot_tell_what_is_its_max_length(): void
    {
        $sequence = $this->infiniteSequence();
        self::assertNull($sequence->maxLength());
        
        $sequence->append([1, 2, 3]);
        self::assertNull($sequence->maxLength());
    }
    
    public function test_inspector_sequence_is_empty(): void
    {
        $sequence = $this->sequence();
        $isEmpty = $sequence->inspect(Inspectors::isEmpty());
        
        self::assertTrue($isEmpty->evaluate());
        
        $sequence->add(1);
        
        self::assertFalse($isEmpty->evaluate());
    }
    
    public function test_inspector_sequence_is_not_empty(): void
    {
        $sequence = $this->sequence();
        $isNotEmpty = $sequence->inspect(Inspectors::isNotEmpty());
        
        self::assertFalse($isNotEmpty->evaluate());
        
        $sequence->write(1, 1);
        
        self::assertTrue($isNotEmpty->evaluate());
    }
    
    public function test_inspector_sequence_is_full(): void
    {
        $sequence = $this->sequence(3);
        $isFull = $sequence->inspect(Inspectors::isFull());
        
        self::assertFalse($isFull->evaluate());
        
        $sequence->append([1, 2, 3]);
        
        self::assertTrue($isFull->evaluate());
    }
    
    public function test_inspector_sequence_is_not_full(): void
    {
        $sequence = $this->sequence(3);
        $isNotFull = $sequence->inspect(Inspectors::isNotFull());
        
        self::assertTrue($isNotFull->evaluate());
        
        $sequence->append([1, 2, 3]);
        
        self::assertFalse($isNotFull->evaluate());
    }
    
    /**
     * @dataProvider getDataForTestNegateInspectors
     */
    #[DataProvider('getDataForTestNegateInspectors')]
    public function test_negate_inspectors(SequenceInspector $inspector): void
    {
        $negation = $inspector->negate();
        $doubleNegation = $negation->negate();
        
        self::assertFalse($inspector->equals($negation));
        self::assertTrue($inspector->equals($doubleNegation));
        
        $sequence = $this->sequence(5);
        $sequence->append([1, 2, 3]);
        
        $result1 = $sequence->inspect($inspector)->evaluate();
        $result2 = $sequence->inspect($negation)->evaluate();
        $result3 = $sequence->inspect($doubleNegation)->evaluate();
        
        self::assertNotSame($result1, $result2);
        self::assertSame($result1, $result3);
    }
    
    public static function getDataForTestNegateInspectors(): \Generator
    {
        yield 'isEmpty' => [Inspectors::isEmpty()];
        yield 'isNotEmpty' => [Inspectors::isNotEmpty()];
        yield 'isFull' => [Inspectors::isFull()];
        yield 'isNotFull' => [Inspectors::isNotFull()];
        yield 'lengthIs3' => [Inspectors::lengthIs(3)];
        yield 'lengthIs2' => [Inspectors::lengthIs(2)];
        yield 'allValuesTheSame' => [Inspectors::allValuesAreTheSame()];
        yield 'allValuesDifferent' => [Inspectors::allValuesAreDifferent()];
        yield 'keysAndValuesMakePairs' => [Inspectors::keysAndValuesMakePairs()];
    }
    
    public function test_logic_inspectors_and_negate(): void
    {
        $this->performTest204(Inspectors::isFull()->and(Inspectors::keysAndValuesMakePairs())->negate());
    }
    
    public function test_logic_inspectors_or(): void
    {
        $this->performTest204(Inspectors::isNotFull()->or(Inspectors::NOT(Inspectors::keysAndValuesMakePairs())));
    }
    
    public function test_logic_inspectors_orNot(): void
    {
        $this->performTest204(Inspectors::isNotFull()->orNot(Inspectors::keysAndValuesMakePairs()));
    }
    
    private function performTest204(SequenceInspector $inspector): void
    {
        $sequence = $this->sequence(3);
        $predicate = $sequence->inspect($inspector);
        
        $data = [0, 1, 1, 3, 4, 0, 6, 7, 8, 9, 0, 11];
        
        while ($predicate->evaluate()) {
            $key = \array_key_first($data);
            $value = $data[$key];
            unset($data[$key]);
            
            $sequence->write($value, $key);
        }
        
        self::assertSame([6 => 6, 7, 8], $sequence->toArray());
    }
    
    public function test_logic_inspectors_or_negate(): void
    {
        $inspector = Inspectors::isFull()
            ->or(Inspectors::wrap(static fn(SequenceMemo $seq): bool => $seq->valueOf(-1) === 0))
            ->negate();
        
        $this->performTest205($inspector);
    }
    
    public function test_logic_inspectors_andNot(): void
    {
        $inspector = Inspectors::isNotFull()
            ->andNot(Inspectors::wrap(static fn(SequenceMemo $seq): bool => $seq->valueOf(-1) === 0));
        
        $this->performTest205($inspector);
    }
    
    private function performTest205(SequenceInspector $inspector): void
    {
        $data = [9, 1, 1, 3, 4, 0, 6, 7, 8, 9, 0, 11];
        
        $sequence = $this->sequence(\count($data));
        $predicate = $sequence->inspect($inspector);
        
        do {
            $key = \array_key_first($data);
            $value = $data[$key];
            unset($data[$key]);
            
            $sequence->write($value, $key);
        } while ($predicate->evaluate());
        
        self::assertSame([9, 1, 1, 3, 4, 0], $sequence->toArray());
    }
    
    public function test_callable_inspector_equals(): void
    {
        $callable = static fn(SequenceMemo $seq): bool => $seq->count() <= 50;
        
        $inspector1 = Inspectors::wrap($callable);
        $inspector2 = Inspectors::wrap($callable);
        $inspector3 = Inspectors::wrap(static fn(SequenceMemo $seq): bool => $seq->count() <= 50);
        
        self::assertTrue($inspector1->equals($inspector1));
        self::assertTrue($inspector1->equals($inspector2));
        self::assertFalse($inspector1->equals($inspector3));
        self::assertFalse($inspector1->equals(Inspectors::isFull()));
    }
    
    public function test_use_of_instance_of_external_inspector(): void
    {
        $inspector = Inspectors::isFull()->and(
            Inspectors::wrap(new class implements SequenceInspectorApi {
                public function inspect(SequenceMemo $sequence): bool {
                    return $sequence->valueOf(0) === $sequence->valueOf(-1);
                }
            })
        );
        
        $sequence = $this->sequence(5);
        $predicate = $sequence->inspect($inspector);
        
        foreach ([1, 2, 1, 3, 4, 1, 5, 3, 1, 5, 7] as $key => $value) {
            $sequence->write($value, $key);
            
            if ($predicate->evaluate()) {
                break;
            }
        }
        
        self::assertSame([3 => 3, 4, 1, 5, 3], $sequence->toArray());
    }
    
    public function test_inspectors_wrap_returns_SequenceInspector_object(): void
    {
        $inspector = Inspectors::isEmpty();
        
        $wrapped = Inspectors::wrap($inspector);
        
        self::assertSame($inspector, $wrapped);
    }
    
    public function test_inspetors_wrap_throws_excetion_when_param_is_invalid(): void
    {
        $this->expectExceptionObject(InvalidParamException::describe('inspector', Filters::isEmpty()));
        
        Inspectors::wrap(Filters::isEmpty());
    }
    
    public function test_inspector_allValuesAreTheSame_returns_true_when_number_of_elements_is_less_than_2(): void
    {
        $inspector = Inspectors::allValuesAreTheSame();
        $sequence = $this->sequence();
        
        self::assertTrue($inspector->inspect($sequence));
        
        $sequence->add(1);
        self::assertTrue($inspector->inspect($sequence));
        
        $sequence->add(2);
        self::assertFalse($inspector->inspect($sequence));
    }
    
    public function test_inspector_allValuesAreDifferent_returns_true_when_number_of_elements_is_less_than_2(): void
    {
        $inspector = Inspectors::allValuesAreDifferent();
        $sequence = $this->sequence();
        
        self::assertTrue($inspector->inspect($sequence));
        
        $sequence->add(1);
        self::assertTrue($inspector->inspect($sequence));
        
        $sequence->add(1);
        self::assertFalse($inspector->inspect($sequence));
    }
    
    public function test_sequence_inspector_AND_throws_exception_when_list_of_arguments_is_invalid(): void
    {
        $this->expectExceptionObject(InvalidParamException::byName('inspectors'));
        
        $inspector = Inspectors::isFull();
        
        Inspectors::AND($inspector, $inspector);
    }
    
    public function test_sequence_inspector_OR_throws_exception_when_list_of_arguments_is_invalid(): void
    {
        $this->expectExceptionObject(InvalidParamException::byName('inspectors'));
        
        $inspector = Inspectors::isFull();
        
        Inspectors::OR($inspector, $inspector);
    }
    
    public function test_compose_sequence_logic_inspector_which_doesnt_make_sense(): void
    {
        $inspector = Inspectors::isFull()->and(Inspectors::isEmpty());
        $inspector = Inspectors::AND($inspector, $inspector);
        
        $sequence = $this->sequence(2);
        self::assertFalse($inspector->inspect($sequence));
        
        $sequence->add(1);
        self::assertFalse($inspector->inspect($sequence));
        
        $sequence->add(1);
        self::assertFalse($inspector->inspect($sequence));
    }
    
    public function test_logic_sequence_inspector_equals(): void
    {
        $inspector1 = Inspectors::isFull()->and(Inspectors::isNotEmpty());
        self::assertTrue($inspector1->equals($inspector1));
        
        $inspector2 = Inspectors::isFull()->and(Inspectors::isNotEmpty());
        self::assertTrue($inspector1->equals($inspector2));
        
        $inspector3 = $inspector2->and(Inspectors::isNotFull());
        self::assertFalse($inspector1->equals($inspector3));
        
        $inspector4 = Inspectors::isFull()->and(Inspectors::isEmpty());
        self::assertFalse($inspector1->equals($inspector4));
        
        self::assertFalse($inspector1->equals(Inspectors::isFull()));
    }
    
    public function test_inspector_NOT_equals(): void
    {
        $inspector1 = Inspectors::lengthIs(5)->negate();
        $inspector2 = Inspectors::lengthIs(5)->negate();
        $inspector3 = Inspectors::lengthIs(3)->negate();
        $inspector4 = Inspectors::isFull()->negate();
        
        self::assertTrue($inspector1->equals($inspector1));
        self::assertTrue($inspector1->equals($inspector2));
        
        self::assertFalse($inspector1->equals($inspector3));
        self::assertFalse($inspector1->equals($inspector4));
    }
    
    public function test_length_inspectors(): void
    {
        $sequence = $this->sequence(5);
        
        $isEmpty = $sequence->inspect(Inspectors::isEmpty());
        $isFull = $sequence->inspect(Inspectors::isFull());
        $lengthIs3 = $sequence->inspect(Inspectors::lengthIs(3));
        $lengthIsAtLeast2 = $sequence->inspect(Inspectors::lengthIsAtLeast(2));
        $lengthIsAtMost4 = $sequence->inspect(Inspectors::lengthIsAtMost(4));
        $lengthIsBetween1And3 = $sequence->inspect(Inspectors::lengthIsBetween(1, 3));
        
        self::assertTrue($isEmpty->evaluate());
        self::assertFalse($isFull->evaluate());
        self::assertFalse($lengthIs3->evaluate());
        self::assertFalse($lengthIsAtLeast2->evaluate());
        self::assertTrue($lengthIsAtMost4->evaluate());
        self::assertFalse($lengthIsBetween1And3->evaluate());
        
        $sequence->add('1st');
        
        self::assertFalse($isEmpty->evaluate());
        self::assertFalse($isFull->evaluate());
        self::assertFalse($lengthIs3->evaluate());
        self::assertFalse($lengthIsAtLeast2->evaluate());
        self::assertTrue($lengthIsAtMost4->evaluate());
        self::assertTrue($lengthIsBetween1And3->evaluate());
        
        $sequence->add('2nd');
        
        self::assertFalse($isEmpty->evaluate());
        self::assertFalse($isFull->evaluate());
        self::assertFalse($lengthIs3->evaluate());
        self::assertTrue($lengthIsAtLeast2->evaluate());
        self::assertTrue($lengthIsAtMost4->evaluate());
        self::assertTrue($lengthIsBetween1And3->evaluate());
        
        $sequence->add('3rd');
        
        self::assertFalse($isEmpty->evaluate());
        self::assertFalse($isFull->evaluate());
        self::assertTrue($lengthIs3->evaluate());
        self::assertTrue($lengthIsAtLeast2->evaluate());
        self::assertTrue($lengthIsAtMost4->evaluate());
        self::assertTrue($lengthIsBetween1And3->evaluate());
        
        $sequence->add('4th');
        
        self::assertFalse($isEmpty->evaluate());
        self::assertFalse($isFull->evaluate());
        self::assertFalse($lengthIs3->evaluate());
        self::assertTrue($lengthIsAtLeast2->evaluate());
        self::assertTrue($lengthIsAtMost4->evaluate());
        self::assertFalse($lengthIsBetween1And3->evaluate());
        
        $sequence->add('5th');
        
        self::assertFalse($isEmpty->evaluate());
        self::assertTrue($isFull->evaluate());
        self::assertFalse($lengthIs3->evaluate());
        self::assertTrue($lengthIsAtLeast2->evaluate());
        self::assertFalse($lengthIsAtMost4->evaluate());
        self::assertFalse($lengthIsBetween1And3->evaluate());
    }
    
    public function test_lengthIsAtLeast_equals(): void
    {
        $inspector = Inspectors::lengthIsAtLeast(1);
        
        self::assertTrue($inspector->equals($inspector));
        self::assertTrue($inspector->equals(Inspectors::lengthIsAtLeast(1)));
        self::assertFalse($inspector->equals(Inspectors::lengthIsAtLeast(2)));
        self::assertFalse($inspector->equals(Inspectors::isFull()));
    }
    
    public function test_lengthIsAtMostEast_equals(): void
    {
        $inspector = Inspectors::lengthIsAtMost(1);
        
        self::assertTrue($inspector->equals($inspector));
        self::assertTrue($inspector->equals(Inspectors::lengthIsAtMost(1)));
        self::assertFalse($inspector->equals(Inspectors::lengthIsAtMost(2)));
        self::assertFalse($inspector->equals(Inspectors::isFull()));
    }
    
    public function test_lengthIsBetween_equals(): void
    {
        $inspector = Inspectors::lengthIsBetween(1, 2);
        
        self::assertTrue($inspector->equals($inspector));
        self::assertTrue($inspector->equals(Inspectors::lengthIsBetween(1, 2)));
        self::assertFalse($inspector->equals(Inspectors::lengthIsBetween(1, 3)));
        self::assertFalse($inspector->equals(Inspectors::lengthIsBetween(0, 2)));
        self::assertFalse($inspector->equals(Inspectors::isFull()));
    }
    
    private function limitedSequence(): SequenceMemo
    {
        return $this->fillSequence($this->sequence(3), self::SEQ_DATA);
    }
    
    private function infiniteSequence(): SequenceMemo
    {
        return $this->fillSequence($this->sequence(), self::SEQ_DATA);
    }
    
    private function fillSequence(SequenceMemo $sequence, array $data): SequenceMemo
    {
        foreach ($data as $key => $value) {
            $sequence->write($value, $key);
        }
        
        return $sequence;
    }
    
    private function sequence(?int $length = null): SequenceMemo
    {
        return Memo::sequence($length);
    }
}