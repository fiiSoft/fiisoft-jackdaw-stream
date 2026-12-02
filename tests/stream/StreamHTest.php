<?php declare(strict_types=1);

namespace FiiSoft\Test\Jackdaw;

use FiiSoft\Jackdaw\Collector\Collectors;
use FiiSoft\Jackdaw\Comparator\Comparators;
use FiiSoft\Jackdaw\Comparator\Sorting\By;
use FiiSoft\Jackdaw\Discriminator\Discriminators;
use FiiSoft\Jackdaw\Exception\StreamExceptionFactory;
use FiiSoft\Jackdaw\Filter\Filters;
use FiiSoft\Jackdaw\Handler\OnError;
use FiiSoft\Jackdaw\Internal\Check;
use FiiSoft\Jackdaw\Internal\Exception\PipeExceptionFactory;
use FiiSoft\Jackdaw\Mapper\Mappers;
use FiiSoft\Jackdaw\Memo\Memo;
use FiiSoft\Jackdaw\Operation\Collecting\Fork\Adapter\IdleForkHandler;
use FiiSoft\Jackdaw\Operation\Exception\OperationExceptionFactory;
use FiiSoft\Jackdaw\Operation\Special\Assert\AssertionFailed;
use FiiSoft\Jackdaw\Producer\Producer;
use FiiSoft\Jackdaw\Producer\Producers;
use FiiSoft\Jackdaw\Reducer\Reducers;
use FiiSoft\Jackdaw\Stream;
use FiiSoft\Jackdaw\ValueRef\IntNum;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class StreamHTest extends TestCase
{
    private const ROWSET = [
        ['id' => 2, 'name' => 'Sue', 'age' => 22],
        ['id' => 9, 'name' => 'Chris', 'age' => 17],
        ['id' => 6, 'name' => 'Joanna', 'age' => 15],
        ['id' => 5, 'name' => 'Chris', 'age' => 24],
        ['id' => 7, 'name' => 'Sue', 'age' => 18],
    ];
    
    public function test_mapper_skip_keep_keys(): void
    {
        $result = Stream::from(['a', 'b', 'c', 'd', 'e', 'f', 'g', 'h', 'i', 'j', 'k'])
            ->mapKey(Mappers::value())
            ->chunk(4)
            ->map(Mappers::skip(1))
            ->toArray();
        
        self::assertSame([
            ['b' => 'b', 'c' => 'c', 'd' => 'd'],
            ['f' => 'f', 'g' => 'g', 'h' => 'h'],
            ['j' => 'j', 'k' => 'k'],
        ], $result);
    }
    
    public function test_mapper_skip_reindex_keys(): void
    {
        $result = Stream::from(['a', 'b', 'c', 'd', 'e', 'f', 'g', 'h', 'i', 'j', 'k'])
            ->copyValueToKey()
            ->chunk(4)
            ->map(Mappers::skip(1, true))
            ->toArray();
        
        self::assertSame([
            ['b', 'c', 'd'],
            ['f', 'g', 'h'],
            ['j', 'k'],
        ], $result);
    }
    
    public function test_mapper_limit_keep_keys(): void
    {
        $result = Stream::from(['a', 'b', 'c', 'd', 'e', 'f', 'g', 'h', 'i', 'j', 'k'])
            ->copyValueToKey()
            ->chunk(4)
            ->map(Mappers::limit(3))
            ->toArray();
        
        self::assertSame([
            ['a' => 'a', 'b' => 'b', 'c' => 'c'],
            ['e' => 'e', 'f' => 'f', 'g' => 'g'],
            ['i' => 'i', 'j' => 'j', 'k' => 'k'],
        ], $result);
    }
    
    public function test_mapper_limit_reindex_keys(): void
    {
        $result = Stream::from(['a', 'b', 'c', 'd', 'e', 'f', 'g', 'h', 'i', 'j', 'k'])
            ->mapKey(Mappers::value())
            ->chunk(4)
            ->map(Mappers::limit(3, true))
            ->toArray();
        
        self::assertSame([
            ['a', 'b', 'c'],
            ['e', 'f', 'g'],
            ['i', 'j', 'k'],
        ], $result);
    }
    
    public function test_mapper_stack_skip_and_limit_with_slice_keep_keys(): void
    {
        $result = Stream::from(['a', 'b', 'c', 'd', 'e', 'f', 'g', 'h', 'i', 'j', 'k'])
            ->mapKey(Mappers::value())
            ->chunk(4)
            ->map(Mappers::skip(1))
            ->map(Mappers::limit(2))
            ->map(Mappers::slice(0, null, false))
            ->toArray();
        
        self::assertSame([
            ['b' => 'b', 'c' => 'c'],
            ['f' => 'f', 'g' => 'g'],
            ['j' => 'j', 'k' => 'k'],
        ], $result);
    }
    
    public function test_mapper_stack_skip_and_limit_with_slice_reindex_keys(): void
    {
        $result = Stream::from(['a', 'b', 'c', 'd', 'e', 'f', 'g', 'h', 'i', 'j', 'k'])
            ->mapKey(Mappers::value())
            ->chunk(4)
            ->map(Mappers::skip(1))
            ->map(Mappers::limit(2))
            ->map(Mappers::slice(0, null, true))
            ->toArray();
        
        self::assertSame([
            ['b', 'c'],
            ['f', 'g'],
            ['j', 'k'],
        ], $result);
    }
    
    public function test_slice_alternative(): void
    {
        $result = Stream::from(['a', 'b', 'c', 'd', 'e', 'f', 'g', 'h', 'i', 'j', 'k'])
            ->onError(OnError::abort())
            ->mapKey(Mappers::value())
            ->chunk(4)
            ->map(Mappers::slice(1, 2, true))
            ->toArray();
        
        self::assertSame([
            ['b', 'c'],
            ['f', 'g'],
            ['j', 'k'],
        ], $result);
    }
    
    public function test_stack_mappers_slice_reindex_keys_and_keep_keys(): void
    {
        $result = Stream::from(['a', 'b', 'c', 'd', 'e', 'f', 'g', 'h', 'i', 'j', 'k'])
            ->mapKey(Mappers::value())
            ->chunk(4)
            ->map(Mappers::limit(3, true))
            ->map(Mappers::skip(1))
            ->toArray();
        
        self::assertSame([
            [1 => 'b', 'c'],
            [1 => 'f', 'g'],
            [1 => 'j', 'k'],
        ], $result);
    }
    
    public function test_two_slice_mappers_with_other_mappers_between_them(): void
    {
        $this->performTest050(false);
    }
    
    public function test_two_slice_mappers_with_other_mappers_between_them_alternative(): void
    {
        $this->performTest050(true);
    }
    
    private function performTest050(bool $alternative): void
    {
        $stream = Stream::from(['a', 'b', 'c', 'd', 'e', 'f', 'g', 'h', 'i', 'j', 'k'])
            ->mapKey(Mappers::value())
            ->chunk(4)
            ->map(Mappers::limit(3))
            ->map(Mappers::reindexKeys())
            ->map(Mappers::forEach('\strtoupper'))
            ->map(Mappers::skip(1));
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([
            [1 => 'B', 'C'],
            [1 => 'F', 'G'],
            [1 => 'J', 'K'],
        ], $stream->toArray());
    }
    
    public function test_stream_with_slice_mapper_and_onerror_handler(): void
    {
        $result = Stream::from(['a', 'b', 'c', 'd', 'e', 'f', 'g', 'h', 'i', 'j', 'k'])
            ->onError(OnError::abort())
            ->chunk(5)
            ->map(Mappers::slice(2, 2))
            ->notEmpty()
            ->toArray();
        
        self::assertSame([
            [2 => 'c', 'd'],
            [7 => 'h', 'i'],
        ], $result);
    }
    
    public function test_stream_with_stacked_slice_mappers_with_different_offset(): void
    {
        $result = Stream::from(['a', 'b', 'c', 'd', 'e', 'f', 'g', 'h', 'i', 'j', 'k'])
            ->chunk(5)
            ->map(Mappers::skip(2))
            ->map(Mappers::skip(1))
            ->notEmpty()
            ->toArray();
        
        self::assertSame([
            [3 => 'd', 'e'],
            [8 => 'i', 'j'],
        ], $result);
    }
    
    public function test_stream_skipNth_2(): void
    {
        self::assertSame(
            [1, 3, 5, 7, 9, 11, 13, 15],
            Stream::from([1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15])->skipNth(2)->toArray()
        );
    }
    
    public function test_stream_skipNth_3(): void
    {
        $this->performTest051(false);
    }
    
    public function test_stream_skipNth_3_alternative(): void
    {
        $this->performTest051(true);
    }
    
    private function performTest051(bool $alternative): void
    {
        $stream = Stream::from([1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15])->skipNth(3);
        
        if ($alternative) {
            $stream->onError(OnError::skip());
        }
        
        self::assertSame([1, 2, 4, 5, 7, 8, 10, 11, 13, 14], $stream->toArray());
    }
    
    public function test_stream_skipNth_as_everyNth(): void
    {
        $data = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15];
        
        self::assertSame(
            Stream::from($data)->everyNth(2)->toArray(),
            Stream::from($data)->skipNth(2)->toArray()
        );
    }
    
    public function test_stream_stacked_skipNth_as_everyNth(): void
    {
        $data = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15];
        
        self::assertSame(
            Stream::from($data)->everyNth(3)->toArray(),
            Stream::from($data)->skipNth(3)->skipNth(2)->toArray()
        );
    }
    
    /**
     * @dataProvider getDataForTestStreamStackedTwoSkipNth
     */
    #[DataProvider('getDataForTestStreamStackedTwoSkipNth')]
    public function test_stream_stacked_two_skipNth(int $first, int $second, array $expected): void
    {
        self::assertSame(
            $expected,
            Stream::from([1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15])
                ->skipNth($first)
                ->skipNth($second)
                ->toArray()
        );
    }
    
    public static function getDataForTestStreamStackedTwoSkipNth(): array
    {
        return [
            //skipNth, skipNth, expected
            [3, 2, [1, 4, 7, 10, 13]],
            [3, 3, [1, 2, 5, 7, 10, 11, 14]],
            [4, 2, [1, 3, 6, 9, 11, 14]],
            [4, 3, [1, 2, 5, 6, 9, 10, 13, 14]],
            [4, 4, [1, 2, 3, 6, 7, 9, 11, 13, 14]],
            [4, 5, [1, 2, 3, 5, 7, 9, 10, 11, 14, 15]],
            [5, 2, [1, 3, 6, 8, 11, 13]],
            [5, 3, [1, 2, 4, 6, 8, 9, 12, 13]],
        ];
    }
    
    public function test_everyNth_skipNth_everyNth_skipNth(): void
    {
        $data = [
            1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25, 26, 27, 28,
            29, 30, 31, 32, 33, 34, 35, 36, 37, 38, 39, 40, 41, 42, 43, 44, 45, 46, 47, 48, 49, 50, 51, 52, 53, 54,
        ];
        
        $result = Stream::from($data)
            ->everyNth(2)
            ->skipNth(2)
            ->everyNth(3)
            ->skipNth(3)
            ->skipNth(2)
            ->toArray();
        
        self::assertSame([1, 37], $result);
    }
    
    public function test_everyNth_skipNth_everyNth_skipNth_step_by_step(): void
    {
        $data = [
            1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25, 26, 27, 28,
            29, 30, 31, 32, 33, 34, 35, 36, 37, 38, 39, 40, 41, 42, 43, 44, 45, 46, 47, 48, 49, 50, 51, 52, 53, 54,
        ];
        
        $data = Stream::from($data)->everyNth(2)->toArray();
        self::assertSame([
            1, 3, 5, 7, 9, 11, 13, 15, 17, 19, 21, 23, 25, 27, 29, 31, 33, 35, 37, 39, 41, 43, 45, 47, 49, 51, 53
        ], $data);
        
        $data = Stream::from($data)->skipNth(2)->toArray();
        self::assertSame([1, 5, 9, 13, 17, 21, 25, 29, 33, 37, 41, 45, 49, 53], $data);
        
        $data = Stream::from($data)->everyNth(3)->toArray();
        self::assertSame([1, 13, 25, 37, 49], $data);
        
        $data = Stream::from($data)->skipNth(3)->toArray();
        self::assertSame([1, 13, 37, 49], $data);
        
        $data = Stream::from($data)->skipNth(2)->toArray();
        self::assertSame([1, 37], $data);
    }
    
    public function test_forkMatch_simple(): void
    {
        $this->performTest052(false);
    }
    
    public function test_forkMatch_simple_alternative(): void
    {
        $this->performTest052(true);
    }
    
    private function performTest052(bool $alternative): void
    {
        $stream = Stream::from([6, 4, 3, 2, 4, 5, 7, 6, 7, 8, 6, 5, 3, 3, 5, 2, 4, 1, 3, 5, 5, 3, 2, 4, 4, 5, 8, 9])
            ->forkMatch(
                Discriminators::evenOdd(),
                [
                    'even' => Reducers::min(),
                    'odd' => Reducers::max(),
                ]
            );
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([
            'even' => 2,
            'odd' => 9,
        ], $stream->toArrayAssoc());
    }
    
    public function test_forkMatch_sophisticated(): void
    {
        $this->performTest053(false);
    }
    
    public function test_forkMatch_sophisticated_alternative(): void
    {
        $this->performTest053(true);
    }
    
    private function performTest053(bool $alternative): void
    {
        $discriminator = static function ($value): string {
            if (\is_string($value)) {
                return 'string';
            } elseif (\is_float($value)) {
                return 'float';
            } elseif (\is_int($value)) {
                return ($value & 1) === 0 ? 'even' : 'odd';
            } elseif (\is_bool($value)) {
                return 'bool';
            } else {
                return 'uknown';
            }
        };
        
        $stream = Stream::from([4, 'a', 3, null, 15.6, 'b', 'c', 9.24, false, 7, 'd', 6, true, 2.5, 'e', 5])
            ->forkMatch(
                $discriminator,
                [
                    'even' => Reducers::min(),
                    'odd' => Reducers::max(),
                    'string' => Stream::empty()->map('strtoupper')->reduce(Reducers::concat('|')),
                    'float' => Collectors::values(),
                    'bool' => Memo::sequence(),
                ],
                new IdleForkHandler()
            );
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([
            'even' => 4,
            'odd' => 7,
            'string' => 'A|B|C|D|E',
            'float' => [15.6, 9.24, 2.5],
            'bool' => [8 => false, 12 => true],
        ], $stream->toArrayAssoc());
    }
    
    public function test_forkMatch_throws_exception_when_handler_is_missing(): void
    {
        $this->expectExceptionObject(OperationExceptionFactory::handlerIsNotDefined('other'));
        
        Stream::from([5, 2, 3, 'a', 1, 4])
            ->forkMatch(static function ($value): string {
                if (\is_int($value)) {
                    return ($value & 1) === 0 ? 'even' : 'odd';
                } else {
                    return 'other';
                }
            }, [
                'even' => Collectors::values(),
                'odd' => Collectors::values(),
            ])
            ->run();
    }
    
    public function test_forkMatch_throws_exception_when_handler_is_missing_alternative(): void
    {
        $result = Stream::from([5, 2, 3, 'a', 1, 4])
            ->onError(OnError::skip())
            ->forkMatch(static function ($value): string {
                if (\is_int($value)) {
                    return ($value & 1) === 0 ? 'even' : 'odd';
                } else {
                    return 'other';
                }
            }, [
                'even' => Collectors::values(),
                'odd' => Collectors::values(),
            ])
            ->toArrayAssoc();
        
        self::assertSame([
            'even' => [2, 4],
            'odd' => [5, 3, 1],
        ], $result);
    }
    
    public function test_iterating_of_collectKey_returns_keys(): void
    {
        $this->performTest054(false);
    }
    
    public function test_iterating_of_collectKey_alternative(): void
    {
        $this->performTest054(true);
    }
    
    private function performTest054(bool $alternative): void
    {
        $keys = ['a', 'b', 'c', 'd', 'e', 'f'];
        
        $stream = Stream::from(\array_flip($keys));
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        $stream = $stream->collectKeys();
        
        self::assertSame($keys, \iterator_to_array($stream));
        self::assertSame($keys, $stream->toArrayAssoc());
        self::assertSame($keys, $stream->toArray());
        self::assertSame($keys, $stream->get());
        
        self::assertCount(\count($keys), $stream);
        
        $stream->destroy();
    }
    
    public function test_iterating_of_collectValues_returns_values_without_keys(): void
    {
        $this->performTest055(false);
    }
    
    public function test_iterating_of_collectValues_alternative(): void
    {
        $this->performTest055(true);
    }
    
    private function performTest055(bool $alternative): void
    {
        $data = [5 => 'a', 2 => 'b', 4 => 'c', 1 => 'd', 3 => 'e', 6 => 'f'];
        $values = \array_values($data);
        
        $stream = Stream::from($data);
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        $stream = $stream->collectValues();
        
        self::assertSame($values, \iterator_to_array($stream));
        self::assertSame($values, $stream->toArrayAssoc());
        self::assertSame($values, $stream->toArray());
        self::assertSame($values, $stream->get());
        
        self::assertCount(\count($values), $stream);
        
        $stream->destroy();
    }
    
    public function test_transform_result_into_iterator(): void
    {
        $data = ['a' => 3, 'b' => 4, 'c' => 1];
        
        $result = Stream::from($data)
            ->collect()
            ->transform(static fn(array $result): \Iterator => new \ArrayIterator($result));
        
        self::assertInstanceOf(\Iterator::class, $result->get());
        
        self::assertSame($data, \iterator_to_array($result));
        self::assertSame($data, \iterator_to_array($result));
    }
    
    public function test_consume_collect_iterate(): void
    {
        $stream = Stream::from(['e', 'f'])->reindex()->collect();
        
        $stream->consume(['a', 'b']);
        self::assertSame(['a', 'b', 'e', 'f'], \iterator_to_array($stream));
        
        $stream->consume(['c', 'd']);
        self::assertSame(['a', 'b', 'e', 'f', 'c', 'd'], \iterator_to_array($stream));
        
        $stream->consume(['g', 'h']);
        self::assertSame(['a', 'b', 'e', 'f', 'c', 'd', 'g', 'h'], $stream->toArray());
        
        $stream->consume(['i', 'j']);
        self::assertSame(['a', 'b', 'e', 'f', 'c', 'd', 'g', 'h', 'i', 'j'], $stream->get());
    }
    
    public function test_collector_consume_with_stacked_producer(): void
    {
        $stream = Stream::empty()->tokenize()->collectValues();
        $stream->consume(['a b c', 'd e']);
        
        self::assertSame(['a', 'b', 'c', 'd', 'e'], $stream->get());
    }
    
    public function test_iterate_stream_without_any_values_alternative(): void
    {
        self::assertEmpty(\iterator_to_array(Stream::from(['a', 'b', 'c'])->onError(OnError::abort())->onlyIntegers()));
    }
    
    public function test_iterate_stream_with_stacked_producer_and_onerror_handler(): void
    {
        $stream = Stream::from(['a b c', 'd e'])->onError(OnError::abort())->tokenize();
        
        self::assertSame(['a', 'b', 'c', 'd', 'e'], \iterator_to_array($stream));
    }
    
    public function test_iterate_stream_alternative_and_failed_assertion(): void
    {
        $this->expectExceptionObject(AssertionFailed::exception(null, 2, Check::VALUE));
        
        \iterator_to_array(Stream::from(['a', 'b', null, 'c', 'd'])->onError(OnError::skip())->assert('is_string'));
    }
    
    public function test_limit_0_should_execute_stream(): void
    {
        $actual = Stream::from([1, 2, 3, 4, 5])->countIn($counter)->limit(0)->toArray();
        
        self::assertEmpty($actual);
        self::assertSame(1, $counter);
    }
    
    public function test_limit_0_should_execute_stream_alternative(): void
    {
        $actual = Stream::from([1, 2, 3, 4, 5])->onError(OnError::abort())->countIn($counter)->limit(0)->toArray();
        
        self::assertEmpty($actual);
        self::assertSame(1, $counter);
    }
    
    public function test_forkMatch_with_Stream_as_fallback_handler(): void
    {
        $evenOdd = Discriminators::evenOdd();
        
        $discriminator = static function ($value) use ($evenOdd): ?string {
            if (\is_int($value)) {
                return $evenOdd->classify($value);
            }
            
            if (\is_string($value)) {
                return \ctype_lower($value) ? 'low' : 'big';
            }
            
            return null;
        };
        
        $handlers = [
            'even' => Stream::empty()->sort()->collectValues(),
            'odd' => Stream::empty()->sort()->collectValues(),
        ];
        
        $producer = ['N', 5, 'a', 8, 'h', 'e', false, 'D', 4, 'O', 1, 'q'];
        $prototype = Stream::empty()->onlyStrings()->map('strtolower')->sort()->reduce(Reducers::concat(','));
        $expected = ['even' => [4, 8], 'odd' => [1, 5], 'big' => 'd,n,o', 'low' => 'a,e,h,q'];
        
        self::assertSame(
            $expected,
            Stream::from($producer)
                ->forkMatch($discriminator, $handlers, $prototype)
                ->toArrayAssoc()
        );
        
        self::assertSame(
            $expected,
            Stream::from($producer)
                ->onError(OnError::abort())
                ->forkMatch($discriminator, $handlers, $prototype)
                ->toArrayAssoc()
        );
    }
    
    public function test_stream_with_transformation_set_on_LastOperation(): void
    {
        $producer = ['a', 'b', 1, 'c', 'd', 2, 'e'];
        
        $stream1 = Stream::from($producer)->onlyStrings()->count();
        self::assertSame(5, $stream1->get());
        
        $stream2 = Stream::from($producer)->onlyStrings()->reduce(Reducers::concat());
        
        $stream3 = $stream2->wrap(['f', 3, 'g', 4, 'h']);
        self::assertNotSame($stream2, $stream3);
        self::assertSame('fgh', $stream3->get());
        self::assertSame('abcde', $stream2->get());
        self::assertSame(5, $stream1->get());
        
        self::assertNotSame($stream1, $stream2);
        self::assertSame('abcde', $stream2->get());
        self::assertSame(5, $stream1->get());
        
        $stream4 = Stream::from($producer)->onlyStrings()->join([5, 'f', 6, 'g'])->reverse();
        self::assertNotSame($stream1, $stream4);
        self::assertSame('gfedcba', $stream4->toString());
        self::assertSame('fgh', $stream3->get());
        self::assertSame('abcde', $stream2->get());
        self::assertSame(5, $stream1->get());
        
        $stream5 = $stream2->transform('strtoupper');
        self::assertSame($stream2, $stream5);
        self::assertSame('ABCDE', $stream5->get());
        self::assertSame('fgh', $stream3->get());
        self::assertSame('ABCDE', $stream2->get());
        self::assertSame(5, $stream1->get());
    }
    
    public function test_stream_with_cache_works_like_always(): void
    {
        $stream = Stream::from(['a', 1, 'b', 2, 'c', 3, 'd', 4])
            ->onlyIntegers()
            ->countIn($counterBeforeCache)
            ->cache()
            ->countIn($counterAfterCache)
            ->count();
        
        self::assertSame(4, $stream->get());
        self::assertSame(4, $counterBeforeCache);
        self::assertSame(4, $counterAfterCache);
    }
    
    public function test_iterate_array_with_callback_filter_and_get_assoc_array(): void
    {
        self::assertSame(
            [1 => 1, 3 => 2, 5 => 3],
            Stream::from(['a', 1, 'b', 2, 'c', 3])->filter('is_int')->toArrayAssoc()
        );
    }
    
    public function test_iterate_array_and_filter_only_numbers_and_get_assoc_json(): void
    {
        self::assertSame(
            '{"0":"a","1":1,"2":"b","3":2,"4":"c","6":"d"}',
            Stream::from(['a', 1, 'b', 2, 'c', 3, 'd', 4])->filterWhen('is_int', Filters::lessThan(3))->toJsonAssoc()
        );
    }
    
    public function test_iterate_producer_and_agregate_keys_into_array(): void
    {
        $producer = Producers::combinedFrom(
            ['a', 'c', 'b', 'a', 'b', 'b', 'c', 'a', 'a', 'c', 'a'],
            [3,    2,   1,   5,   3,   7,   6,   0,   4,   5,   2]
        );
        
        self::assertSame([
            ['a' => 3, 'b' => 1],
            ['a' => 5, 'b' => 3],
            ['b' => 7, 'a' => 0],
        ], Stream::from($producer)->aggregate(['a', 'b'])->toArray(true));
    }
    
    public function test_iterate_sequential_int_producer_and_assert_every_number_is_less_than_5(): void
    {
        $this->expectExceptionObject(AssertionFailed::exception(5, 4, Check::VALUE));
        
        Producers::sequentialInt()->stream()->assert(Filters::lessThan(5))->run();
    }
    
    public function test_classify_even_odd_numbers_and_group_in_array(): void
    {
        self::assertSame([
            'odd' => [5, 3, 1],
            'even' => [2, 4],
        ], Stream::from([5, 2, 3, 4, 1])->classify(Discriminators::evenOdd())->group()->toArray());
    }
    
    public function test_collect_data_in_collector(): void
    {
        $all = Collectors::default();
        $numbers = Collectors::default(false);
        
        Stream::from(['a', 1, 'b', 2, 'c', 3, 'd', 4])
            ->collectIn($all)
            ->onlyIntegers()
            ->collectIn($numbers)
            ->run();
        
        self::assertSame(['a', 1, 'b', 2, 'c', 3, 'd', 4], $all->toArray());
        self::assertSame([1, 2, 3, 4], $numbers->toArray());
    }
    
    public function test_collectKeysIn(): void
    {
        $keys = [];
        
        Stream::from(['a' => 1, 'b' => 2, 'c' => 3])->collectKeysIn(Collectors::array($keys))->run();
        
        self::assertSame(['a', 'b', 'c'], $keys);
    }
    
    public function test_countIn_with_filter(): void
    {
        Stream::from(['a', 1, 'b', 2, 'c', 3, 'd', 4])->onlyIntegers()->countIn($countInts)->run();
        
        self::assertSame(4, $countInts);
    }
    
    public function test_everyNth_with_filter(): void
    {
        self::assertSame('ad', Stream::from(['a', 1, 'b', 2, 'c', 3, 'd', 4])->onlyStrings()->everyNth(3)->toString());
    }
    
    public function test_filterMany_unconditional(): void
    {
        $actual = Stream::from(['a', 1, 'b', 2, 'c', 3, 'd', 4, 'e', 5])
            ->onlyIntegers()
            ->greaterThan(1)
            ->lessThan(5)
            ->toArray();
        
        self::assertSame([2, 3, 4], $actual);
    }
    
    public function test_filterMany_conditional(): void
    {
        $actual = Stream::from(['a', 1, 'b', 2, 'c', 3, 'd', 4, 'e', 5])
            ->filterWhen('is_int', Filters::greaterThan(1))
            ->filterWhen('is_int', Filters::lessThan(5))
            ->omit('is_string')
            ->toArray();
        
        self::assertSame([2, 3, 4], $actual);
    }
    
    public function test_filterWhile(): void
    {
        self::assertSame(
            [1, 0, 1, -1],
            Stream::from([-3, -2, -1, 1, 0, 1, -1])->filterWhile(Filters::lessThan(1), false)->toArray()
        );
    }
    
    public function test_flip_with_filter(): void
    {
        $actual = Stream::from(['a', 'b', 'c', 'd'])
            ->filter(Filters::greaterThan(0), Check::KEY)
            ->flip()
            ->filter(Filters::lessThan(3))
            ->flip()
            ->toArrayAssoc();
        
        self::assertSame([1 => 'b', 2 => 'c'], $actual);
    }
    
    public function test_stream_forkMatch(): void
    {
        $this->performTest099(false);
    }

    public function test_stream_forkMatch_alternative(): void
    {
        $this->performTest099(true);
    }
    
    private function performTest099(bool $alternative): void
    {
        $stream = Stream::from([4, 'a', 3, 15.6, 'b', 'c', 9.24, 7, 'd', 6, 2.5, 'e', 5])
            ->forkMatch($this->forkMatchDiscriminator(), $this->forkMatchHandlers());
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame($this->expectedForkMatchStreamResult(), $stream->toArrayAssoc());
    }
    
    public function test_stream_collect_count_toArray_transform_toJson(): void
    {
        $this->performTest100(false);
    }
    
    public function test_stream_collect_count_toArray_transform_toJson_alternative(): void
    {
        $this->performTest100(true);
    }
    
    private function performTest100(bool $alternative): void
    {
        $stream = Stream::from([4, 'a', 3, 15.6, 'b', 'c', 9.24, 7, 'd', 6, 2.5, 'e', 5])
            ->forkMatch($this->forkMatchDiscriminator(), $this->forkMatchHandlers());
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        $stream = $stream->collect();
        
        self::assertSame(4, $stream->count());
        self::assertSame($this->expectedForkMatchStreamResult(), $stream->toArrayAssoc());
        
        $stream->transform(Mappers::forEach(static fn($v) => \is_array($v) ? \array_sum($v) : $v));
        
        self::assertSame([
            'even' => 4,
            'odd' => 7,
            'string' => 'A|B|C|D|E',
            'float' => \array_sum([15.6, 9.24, 2.5]),
        ], $stream->get());
        
        self::assertSame('{"even":4,"odd":7,"string":"A|B|C|D|E","float":27.34}', $stream->toJsonAssoc());
    }
    
    private function forkMatchDiscriminator(): callable
    {
        return static function ($value): string {
            if (\is_string($value)) {
                return 'string';
            } elseif (\is_float($value)) {
                return 'float';
            } elseif (\is_int($value)) {
                return ($value & 1) === 0 ? 'even' : 'odd';
            } elseif (\is_bool($value)) {
                return 'bool';
            } else {
                return 'uknown';
            }
        };
    }
    
    private function forkMatchHandlers(): array
    {
        return [
            'even' => Reducers::min(),
            'odd' => Reducers::max(),
            'string' => Stream::empty()->map('strtoupper')->reduce(Reducers::concat('|')),
            'float' => Collectors::values(),
        ];
    }
    
    private function expectedForkMatchStreamResult(): array
    {
        return [
            'even' => 4,
            'odd' => 7,
            'string' => 'A|B|C|D|E',
            'float' => [15.6, 9.24, 2.5],
        ];
    }
    
    public function test_cannot_add_operation_to_stream_case_1(): void
    {
        //Assert
        $this->expectExceptionObject(StreamExceptionFactory::cannotAddOperationToStartedStream());
        
        //Arrange
        $stream = Stream::from([1, 2, 3])->limit(2);
        $stream->run();
        
        //Act
        $stream->filter('is_int');
    }
    
    public function test_cannot_add_operation_to_stream_case_2(): void
    {
        //Assert
        $this->expectExceptionObject(StreamExceptionFactory::cannotAddOperationToStartedStream());
        
        //Arrange
        $stream = Stream::from([1, 2, 3]);
        $stream->toArray();
        
        //Act
        $stream->filter('is_int');
    }
    
    public function test_cannot_add_operation_to_stream_case_3(): void
    {
        //Assert
        $this->expectExceptionObject(StreamExceptionFactory::cannotExecuteStreamMoreThanOnce());
        
        //Arrange
        $stream = Stream::from([1, 2, 3])->reduce(Reducers::sum());
        $stream->get();
        
        //Act
        $stream->consume([5, 2, 3]);
    }
    
    public function test_cannot_add_operation_to_stream_case_4(): void
    {
        //Assert
        $this->expectExceptionObject(StreamExceptionFactory::cannotAddOperationToStartedStream());
        
        //Arrange
        $stream = Stream::from([1, 2, 'a', 3])->onlyIntegers();
        $stream->collectValues()->get();
        
        //Act
        $stream->greaterThan(1);
    }
    
    public function test_cannot_add_operation_to_stream_case_5(): void
    {
        //Assert
        $this->expectExceptionObject(StreamExceptionFactory::cannotAddOperationToStartedStream());
        
        //Arrange
        $stream = Stream::from([1, 2, 'a', 3])->onlyIntegers();
        $stream->collectValues()->get();
        
        //Act
        $stream->reduce(Reducers::sum());
    }
    
    public function test_cannot_add_operation_to_stream_case_6(): void
    {
        //Assert
        $this->expectExceptionObject(StreamExceptionFactory::cannotAddOperationToStartedStream());
        
        //Arrange
        $stream = Stream::from([1, 2, 'a', 3])->onlyIntegers();
        $stream->collectValues()->get();
        
        //Act
        $stream->collect();
    }
    
    public function test_cannot_add_operation_to_stream_case_7(): void
    {
        //Assert
        $this->expectExceptionObject(PipeExceptionFactory::cannotAddOperationToTheFinalOne());
        
        //Arrange
        $stream = Stream::from([1, 2, 'a', 3])->onlyIntegers();
        $stream->collectValues();
        
        //Act
        $stream->collect();
    }
    
    public function test_cannot_add_operation_to_stream_case_10(): void
    {
        //Assert
        $this->expectExceptionObject(PipeExceptionFactory::cannotAddOperationToTheFinalOne());
        
        //Arrange
        $stream = Stream::from([1, 2, 'a', 3])->onlyIntegers();
        $stream->collectValues();
        
        //Act
        $buffer = [];
        $stream->storeIn($buffer);
    }
    
    public function test_cannot_add_operation_to_stream_case_11(): void
    {
        //Assert
        $this->expectExceptionObject(StreamExceptionFactory::cannotAddOperationToStartedStream());
        
        //Arrange
        $stream = Stream::from([1, 2, 'a', 3])->onlyIntegers();
        $stream->toArray();
        
        //Act
        $buffer = [];
        $stream->storeIn($buffer);
    }
    
    public function test_sortLimited_not_full_with_reducer(): void
    {
        $this->performTest106(false);
    }
    
    public function test_sortLimited_not_full_with_reducer_and_onerror_handler(): void
    {
        $this->performTest106(true);
    }
    
    private function performTest106(bool $alternative): void
    {
        $stream = Stream::from([5, 1, 4, 6, 3, 2])->sort()->limit(10);
        
        if ($alternative) {
            $stream = $stream->onError(OnError::abort());
        }
        
        $stream = $stream->reduce(Reducers::sum());
        
        self::assertSame(\array_sum([5, 1, 4, 6, 3, 2]), $stream->get());
    }
    
    public function test_shuffleAll_toArray(): void
    {
        $this->performTest107(false);
    }
    
    public function test_shuffleAll_toArray_alternative(): void
    {
        $this->performTest107(true);
    }
    
    private function performTest107(bool $alternative): void
    {
        $data = [1, 2, 3, 4, 5, 6, 7];
        
        $stream = Stream::from($data)->shuffle();
        
        if ($alternative) {
            $stream = $stream->onError(OnError::abort());
        }
        
        $actual = $stream->toArray();
        self::assertCount(7, $actual);
        
        \sort($actual);
        self::assertSame($data, $actual);
    }
    
    public function test_sort_collectKeys(): void
    {
        $this->performTest109(false);
    }
    
    public function test_sort_collectKeys_alternatives(): void
    {
        $this->performTest109(true);
    }
    
    private function performTest109(bool $alternative): void
    {
        $stream = Stream::from(['b' => 1, 'c' => 2, 'a' => 3, 'd' => 4]);
        
        if ($alternative) {
            $stream = $stream->onError(OnError::abort());
        }
        
        $stream = $stream->sort(By::key())->collectKeys();
        
        self::assertSame(['a', 'b', 'c', 'd'], $stream->toArray());
    }
    
    public function test_categorize_keep_keys_collectKeys(): void
    {
        $this->performTest110(false);
    }
    
    public function test_categorize_keep_keys_collectKeys_alternatives(): void
    {
        $this->performTest110(true);
    }
    
    private function performTest110(bool $alternative): void
    {
        self::assertSame(
            ['a', 'b', 'c', 'd'],
            $this->streamWithRepeatedKeys($alternative)->categorizeByKey()->collectKeys()->toArray()
        );
    }
    
    public function test_categorize_keep_keys_collectValues(): void
    {
        $this->performTest111(false);
    }
    
    public function test_categorize_keep_keys_collectValues_alternatives(): void
    {
        $this->performTest111(true);
    }
    
    private function performTest111(bool $alternative): void
    {
        self::assertSame([
            [1, 5, 9],
            [2, 6, 10],
            [3, 7, 11],
            [4, 8, 12]
        ], $this->streamWithRepeatedKeys($alternative)->categorizeByKey()->toArray());
    }
    
    public function test_sortLimited_count_1(): void
    {
        $this->performTest112(false);
    }
    
    public function test_sortLimited_count_1_alternative(): void
    {
        $this->performTest112(true);
    }
    
    private function performTest112(bool $alternative): void
    {
        $stream = Stream::from([6, 3, 7, 2, 5, 3])->sort()->limit(10);
        
        if ($alternative) {
            $stream = $stream->onError(OnError::abort());
        }
        
        self::assertSame(6, $stream->count()->get());
    }
    
    public function test_sortLimited_count_2(): void
    {
        $this->performTest113(false);
    }
    
    public function test_sortLimited_count_2_alternative(): void
    {
        $this->performTest113(true);
    }
    
    private function performTest113(bool $alternative): void
    {
        $stream = Stream::from([6, 3, 7, 2, 5, 3])->sort()->limit(4);
        
        if ($alternative) {
            $stream = $stream->onError(OnError::abort());
        }
        
        self::assertSame(4, $stream->count()->get());
    }
    
    public function test_shuffle_first(): void
    {
        $this->performTest114(false);
    }
    
    public function test_shuffle_first_alternative(): void
    {
        $this->performTest114(true);
    }
    
    public function performTest114(bool $alternative): void
    {
        $stream = Stream::from([1, 2, 3, 4, 5])->shuffle();
        
        if ($alternative) {
            $stream = $stream->onError(OnError::abort());
        }
        
        self::assertNotNull($stream->first()->get());
    }
    
    public function test_shuffle_empty_first(): void
    {
        $this->performTest115(false);
    }
    
    public function test_shuffle_empty_first_alternative(): void
    {
        $this->performTest115(true);
    }
    
    public function performTest115(bool $alternative): void
    {
        $stream = Stream::empty()->shuffle();
        
        if ($alternative) {
            $stream = $stream->onError(OnError::abort());
        }
        
        self::assertNull($stream->first()->get());
    }
    
    public function test_categorize_first(): void
    {
        $this->performTest116(false);
    }
    
    public function test_categorize_first_alternative(): void
    {
        $this->performTest116(true);
    }
    
    public function performTest116(bool $alternative): void
    {
        $first = $this->streamWithRepeatedKeys($alternative)->categorizeByKey()->first();
        
        self::assertSame([1, 5, 9], $first->get());
        self::assertSame('a', $first->key());
    }
    
    public function test_categorize_last(): void
    {
        $this->performTest117(false);
    }
    
    public function test_categorize_last_alternative(): void
    {
        $this->performTest117(true);
    }
    
    public function performTest117(bool $alternative): void
    {
        $last = $this->streamWithRepeatedKeys($alternative)->categorizeByKey()->last();
        
        self::assertSame([4, 8, 12], $last->get());
        self::assertSame('d', $last->key());
    }
    
    public function test_categorize_empty_first(): void
    {
        self::assertNull(Stream::from(['a'])->onlyIntegers()->categorizeByKey()->first()->get());
        self::assertNull(
            Stream::from(['a'])->onlyIntegers()->onError(OnError::abort())->categorizeByKey()->first()->get()
        );
    }
    
    public function test_categorize_empty_last(): void
    {
        self::assertNull(Stream::from(['a'])->onlyIntegers()->categorizeByKey()->last()->get());
        self::assertNull(
            Stream::from(['a'])->onlyIntegers()->onError(OnError::abort())->categorizeByKey()->last()->get()
        );
    }
    
    private function streamWithRepeatedKeys(bool $alternative): Stream
    {
        $stream = Producers::cyclic(['a', 'b', 'c', 'd'])->stream()->limit(12)->reindex(1)->flip();
        
        if ($alternative) {
            $stream = $stream->onError(OnError::abort());
        }
        
        return $stream;
    }
    
    public function test_reduce_largest_and_its_equivalents(): void
    {
        $expected = [1, 5, 8, 11, 13];
        $values = ['b', 'a', 'e', 'b', 'c', 'a', 'd', 'e', 'a', 'c', 'b', 'a', 'c', 'a'];
        
        self::assertSame(
            $expected,
            Stream::from($values)->flip()->categorizeByKey()->reduce(Reducers::largest())->get()
        );
        
        self::assertSame(
            $expected,
            Stream::from($values)->flip()->categorizeByKey()->sort(By::sizeDesc())->first()->get()
        );
        
        self::assertSame(
            $expected,
            Stream::from($values)->flip()->categorizeByKey()->collect()->transform(Reducers::largest())->get()
        );
    }
    
    public function test_reduce_smallest_and_its_equivalents(): void
    {
        $expected = [6];
        $values = ['b', 'a', 'e', 'b', 'c', 'a', 'd', 'e', 'a', 'c', 'b', 'a', 'c', 'a'];
        
        self::assertSame(
            $expected,
            Stream::from($values)->flip()->categorizeByKey()->reduce(Reducers::smallest())->get()
        );
        
        self::assertSame(
            $expected,
            Stream::from($values)->flip()->categorizeByKey()->sort(By::sizeAsc())->first()->get()
        );
        
        self::assertSame(
            $expected,
            Stream::from($values)->flip()->categorizeByKey()->collect()->transform(Reducers::smallest())->get()
        );
    }
    
    public function test_unique_with_various_types_of_elements(): void
    {
        self::assertSame(
            [5, '5', '5.0', 5.0, '5.00', '5.000'],
            Stream::from([5, '5', '5.0', 5.0, 5, '5', '5.0', 5.0, 5, '5.00', 5.000, '5.000'])->unique()->toArray()
        );
    }
    
    public function test_unique_by_field_in_different_ways(): void
    {
        $expected = [
            ['id' => 2, 'name' => 'Sue', 'age' => 22],
            ['id' => 9, 'name' => 'Chris', 'age' => 17],
            ['id' => 6, 'name' => 'Joanna', 'age' => 15],
        ];
        
        self::assertSame($expected, Stream::from(self::ROWSET)->unique(Discriminators::byField('name'))->toArray());
        self::assertSame($expected, Stream::from(self::ROWSET)->unique(Comparators::field('name'))->toArray());
        self::assertSame($expected, Stream::from(self::ROWSET)->unique(By::field('name'))->toArray());
    }
    
    public function test_sort_by_single_field_asc_in_different_ways(): void
    {
        $expected = [
            ['id' => 6, 'name' => 'Joanna', 'age' => 15],
            ['id' => 9, 'name' => 'Chris', 'age' => 17],
            ['id' => 7, 'name' => 'Sue', 'age' => 18],
            ['id' => 2, 'name' => 'Sue', 'age' => 22],
            ['id' => 5, 'name' => 'Chris', 'age' => 24],
        ];
        
        self::assertSame($expected, Stream::from(self::ROWSET)->sortBy('age')->toArray());
        self::assertSame($expected, Stream::from(self::ROWSET)->sortBy('age asc')->toArray());
        
        self::assertSame($expected, Stream::from(self::ROWSET)->sort(By::field('age'))->toArray());
        self::assertSame($expected, Stream::from(self::ROWSET)->sort(By::field('age asc'))->toArray());
        self::assertSame($expected, Stream::from(self::ROWSET)->sort(By::fieldAsc('age'))->toArray());
    }
    
    public function test_sort_by_single_field_desc_in_different_ways(): void
    {
        $expected = [
            ['id' => 5, 'name' => 'Chris', 'age' => 24],
            ['id' => 2, 'name' => 'Sue', 'age' => 22],
            ['id' => 7, 'name' => 'Sue', 'age' => 18],
            ['id' => 9, 'name' => 'Chris', 'age' => 17],
            ['id' => 6, 'name' => 'Joanna', 'age' => 15],
        ];
        
        self::assertSame($expected, Stream::from(self::ROWSET)->sortBy('age desc')->toArray());
        self::assertSame($expected, Stream::from(self::ROWSET)->sortBy('age')->reverse()->toArray());
        
        self::assertSame($expected, Stream::from(self::ROWSET)->sort(By::field('age desc'))->toArray());
        self::assertSame($expected, Stream::from(self::ROWSET)->sort(By::fieldDesc('age'))->toArray());
        self::assertSame($expected, Stream::from(self::ROWSET)->sort(By::field('age', true))->toArray());
        
        self::assertSame($expected, Stream::from(self::ROWSET)->rsort(By::field('age'))->toArray());
    }
    
    public function test_sort_by_many_fields(): void
    {
        $rowset = self::ROWSET;
        $rowset[] = ['id' => 3, 'name' => 'Chris', 'age' => 17];
        
        $expected = [
            ['id' => 6, 'name' => 'Joanna', 'age' => 15],
            ['id' => 9, 'name' => 'Chris', 'age' => 17],
            ['id' => 3, 'name' => 'Chris', 'age' => 17],
            ['id' => 7, 'name' => 'Sue', 'age' => 18],
            ['id' => 2, 'name' => 'Sue', 'age' => 22],
            ['id' => 5, 'name' => 'Chris', 'age' => 24],
        ];
        
        self::assertSame($expected, Stream::from($rowset)->sortBy('age', 'name')->toArray());
        self::assertSame($expected, Stream::from($rowset)->sort(By::fields(['age', 'name']))->toArray());
    }
    
    public function test_reindex_reverse_1(): void
    {
        $this->performTest118(false);
    }
    
    public function test_reindex_reverse_1_alternative(): void
    {
        $this->performTest118(true);
    }
    
    private function performTest118(bool $alternative): void
    {
        $producer = $this->reverseTestsProducer();
        $stream = $this->reverseTestsStream($producer, $alternative)->reindex()->reverse();
        
        self::assertSame([3 => 'd', 2 => 'c', 1 => 'b', 0 => 'a'], $stream->toArrayAssoc());
        
        $stream->destroy();
        $producer->destroy();
    }
    
    public function test_reindex_reverse_2(): void
    {
        $this->performTest119(false);
    }
    
    public function test_reindex_reverse_2_alternative(): void
    {
        $this->performTest119(true);
    }
    
    private function performTest119(bool $alternative): void
    {
        $producer = $this->reverseTestsProducer();
        $stream = $this->reverseTestsStream($producer, $alternative)->reindex(1)->reverse();
        
        self::assertSame([4 => 'd', 3 => 'c', 2 => 'b', 1 => 'a'], $stream->toArrayAssoc());
        
        $stream->destroy();
        $producer->destroy();
    }
    
    public function test_reindex_reverse_empty(): void
    {
        $this->performTest124(false);
    }
    
    public function test_reindex_reverse_empty_alternative(): void
    {
        $this->performTest124(true);
    }
    
    private function performTest124(bool $alternative): void
    {
        $producer = Producers::from([]);
        
        self::assertEmpty($this->reverseTestsStream($producer, $alternative)->reindex()->reverse()->toArray());
        self::assertEmpty($this->reverseTestsStream($producer, $alternative)->reindex(1)->reverse()->toArray());
    }
    
    public function test_reverse_reindex_1(): void
    {
        $this->performTest120(false);
    }
    
    public function test_reverse_reindex_1_alternative(): void
    {
        $this->performTest120(true);
    }
    
    private function performTest120(bool $alternative): void
    {
        $producer = $this->reverseTestsProducer();
        $stream = $this->reverseTestsStream($producer, $alternative)->reverse()->reindex();
        
        self::assertSame(['d', 'c', 'b', 'a'], $stream->toArrayAssoc());
        
        $stream->destroy();
        $producer->destroy();
    }
    
    public function test_reverse_reindex_2(): void
    {
        $this->performTest121(false);
    }
    
    public function test_reverse_reindex_2_alternative(): void
    {
        $this->performTest121(true);
    }
    
    private function performTest121(bool $alternative): void
    {
        $producer = $this->reverseTestsProducer();
        $stream = $this->reverseTestsStream($producer, $alternative)->reverse()->reindex(1);
        
        self::assertSame([1 => 'd', 'c', 'b', 'a'], $stream->toArrayAssoc());
        
        $stream->destroy();
        $producer->destroy();
    }
    
    public function test_reverse_reindex_empty(): void
    {
        $this->performTest123(false);
    }
    
    public function test_reverse_reindex_empty_alternative(): void
    {
        $this->performTest123(true);
    }
    
    private function performTest123(bool $alternative): void
    {
        $producer = Producers::from([]);
        
        self::assertEmpty($this->reverseTestsStream($producer, $alternative)->reverse()->reindex()->toArray());
        self::assertEmpty($this->reverseTestsStream($producer, $alternative)->reverse()->reindex(1)->toArray());
    }
    
    public function test_reindex_reverse_reindex(): void
    {
        $this->performTest122(false);
    }
    
    public function test_reindex_reverse_reindex_alternative(): void
    {
        $this->performTest122(true);
    }
    
    private function performTest122(bool $alternative): void
    {
        $result1 = ['d', 'c', 'b', 'a'];
        $result2 = [1 => 'd', 'c', 'b', 'a'];
        $result3 = [0 => 'd', 2 => 'c', 4 => 'b', 6 => 'a'];
        $result4 = [1 => 'd', 3 => 'c', 5 => 'b', 7 => 'a'];
        
        $producer = $this->reverseTestsProducer();
        
        $stream = $this->reverseTestsStream($producer, $alternative);
        self::assertSame($result1, $stream->reindex()->reverse()->reindex()->toArrayAssoc());
        
        $stream = $this->reverseTestsStream($producer, $alternative);
        self::assertSame($result1, $stream->reindex(1)->reverse()->reindex()->toArrayAssoc());
        
        $stream = $this->reverseTestsStream($producer, $alternative);
        self::assertSame($result2, $stream->reindex()->reverse()->reindex(1)->toArrayAssoc());
        
        $stream = $this->reverseTestsStream($producer, $alternative);
        self::assertSame($result2, $stream->reindex(1)->reverse()->reindex(1)->toArrayAssoc());
        
        $stream = $this->reverseTestsStream($producer, $alternative);
        self::assertSame($result3, $stream->reindex()->reverse()->reindex(0, 2)->toArrayAssoc());
        
        $stream = $this->reverseTestsStream($producer, $alternative);
        self::assertSame($result3, $stream->reindex(1)->reverse()->reindex(0, 2)->toArrayAssoc());
        
        $stream = $this->reverseTestsStream($producer, $alternative);
        self::assertSame($result4, $stream->reindex()->reverse()->reindex(1, 2)->toArrayAssoc());
        
        $stream = $this->reverseTestsStream($producer, $alternative);
        self::assertSame($result4, $stream->reindex(1)->reverse()->reindex(1, 2)->toArrayAssoc());
    }
    
    public function test_reverse_limit(): void
    {
        self::assertSame(
            [[2, 'd'], [2, 'c']],
            $this->reverseTestsProducer()->stream()->reverse()->limit(2)->makeTuple()->toArray()
        );
    }
    
    public function test_reverse_reindex_1_limit(): void
    {
        self::assertSame(
            ['d', 'c'],
            $this->reverseTestsProducer()->stream()->reverse()->reindex()->limit(2)->toArrayAssoc()
        );
    }
    
    public function test_reverse_reindex_2_limit(): void
    {
        self::assertSame(
            [1 => 'd', 'c'],
            $this->reverseTestsProducer()->stream()->reverse()->reindex(1)->limit(2)->toArrayAssoc()
        );
    }
    
    public function test_reverse_reindexDefault_shuffle(): void
    {
        //1a 1b 2c 2d -> 2d 2c 1b 1a -> 0d 1c 2b 3a
        $result = $this->reverseTestsProducer()->stream()->reverse()->reindex()->shuffle()->toArrayAssoc();
        
        self::assertCount(4, $result);
        
        foreach (['d', 'c', 'b', 'a'] as $key => $value) {
            self::assertTrue(isset($result[$key]) && $result[$key] === $value, 'key: '.$key.', value: '.$value);
        }
    }
    
    public function test_reverse_reindexCustom_shuffle(): void
    {
        //1a 1b 2c 2d -> 2d 2c 1b 1a -> 1d 3c 5b 7a
        $result = $this->reverseTestsProducer()->stream()->reverse()->reindex(1, 2)->shuffle()->toArrayAssoc();
        
        self::assertCount(4, $result);
        
        foreach ([1 => 'd', 3 => 'c', 5 => 'b', 7 => 'a'] as $key => $value) {
            self::assertTrue(isset($result[$key]) && $result[$key] === $value, 'key: '.$key.', value: '.$value);
        }
    }
    
    public function test_reverse_reindex_limit(): void
    {
        $this->performTest125(false);
    }

    public function test_reverse_reindex_limit_alternative(): void
    {
        $this->performTest125(true);
    }

    private function performTest125(bool $alternative): void
    {
        $producer = $this->reverseTestsProducer();
        $stream = $this->reverseTestsStream($producer, $alternative);

        self::assertSame(['d', 'c'], $stream->reverse()->reindex()->limit(2)->toArrayAssoc());
    }
    
    public function test_sort_skip_limit(): void
    {
        $this->performTest126(false);
    }
    
    public function test_sort_skip_limit_alternative(): void
    {
        $this->performTest126(true);
    }
    
    private function performTest126(bool $alternative): void
    {
        $stream = Stream::from(['y', 'b', 's', 'q', 'j', 'e', 'c', 'z', 'o', 'l', 'a', 'h', 'd'])
            ->sort()
            ->skip(5)
            ->limit(5);
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([11 => 'h', 4 => 'j', 9 => 'l', 8 => 'o', 3 => 'q'], $stream->toArrayAssoc());
    }
    
    public function test_sortLimited_limit_zero(): void
    {
        $stream = Stream::from(['y', 'b', 's', 'q', 'j', 'e', 'c', 'z', 'o', 'l', 'a', 'h', 'd'])->best(5)->limit(0);
        
        self::assertSame([], $stream->toArrayAssoc());
    }
    
    public function test_sortLimited_limit_one(): void
    {
        $stream = Stream::from(['y', 'b', 's', 'q', 'j', 'e', 'c', 'z', 'o', 'l', 'a', 'h', 'd'])->best(5)->limit(1);
        
        self::assertSame([10 => 'a'], $stream->toArrayAssoc());
    }
    
    public function test_sortLimited_limit_two(): void
    {
        $stream = Stream::from(['y', 'b', 's', 'q', 'j', 'e', 'c', 'z', 'o', 'l', 'a', 'h', 'd'])->best(5)->limit(2);
        
        self::assertSame([10 => 'a', 1 => 'b'], $stream->toArrayAssoc());
    }
    
    public function test_sort_limit_zero(): void
    {
        $stream = Stream::from(['y', 'b', 's', 'q', 'j', 'e', 'c', 'z', 'o', 'l', 'a', 'h', 'd'])->sort()->limit(0);
        
        self::assertSame([], $stream->toArrayAssoc());
    }
    
    public function test_sort_limit_tail_reverse(): void
    {
        $this->performTest127(false);
    }
    
    public function test_sort_limit_tail_reverse_alternative(): void
    {
        $this->performTest127(true);
    }
    
    private function performTest127(bool $alternative): void
    {
        $stream = Stream::from(['y', 'b', 's', 'q', 'j', 'e', 'c', 'z', 'o', 'l', 'a', 'h', 'd'])
            ->sort()     //a, b, c, d, e, h, j, l, o, q, s, y, z
            ->limit(9)   //a, b, c, d, e, h, j, l, o
            ->tail(4)    //h, j, l, o
            ->reverse(); //o, l, j, h
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([8 => 'o', 9 => 'l', 4 => 'j', 11 => 'h'], $stream->toArrayAssoc());
    }
    
    public function test_rsort_limit_tail_reverse(): void
    {
        $this->performTest128(false);
    }
    
    public function test_rsort_limit_tail_reverse_alternative(): void
    {
        $this->performTest128(true);
    }
    
    private function performTest128(bool $alternative): void
    {
        $stream = Stream::from(['y', 'b', 's', 'q', 'j', 'e', 'c', 'z', 'o', 'l', 'a', 'h', 'd'])
            ->rsort()    //z, y, s, q, o, l, j, h, e, d, c, b, a
            ->limit(9)   //z, y, s, q, o, l, j, h, e
            ->tail(4)    //l, j, h, e
            ->reverse(); //e, h, j, l
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([5 => 'e', 11 => 'h', 4 => 'j', 9 => 'l'], $stream->toArrayAssoc());
    }

    private function reverseTestsProducer(): Producer
    {
        return Producers::combinedFrom([1, 1, 2, 2], ['a', 'b', 'c', 'd']);
    }
    
    private function reverseTestsStream(Producer $producer, bool $alternative): Stream
    {
        $stream = $producer->stream();
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        return $stream;
    }
    
    public function test_reverseArray(): void
    {
        $this->performTest129(false);
    }
    
    public function test_reverseArray_alternative(): void
    {
        $this->performTest129(true);
    }
    
    private function performTest129(bool $alternative): void
    {
        $stream = Stream::from(['a' => 3, 'b' => 2, 'c' => 1])->reverseArray();
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame(['c' => 1, 'b' => 2, 'a' => 3], $stream->toArrayAssoc());
        
        $stream->destroy();
    }
    
    public function test_reverseArray_should_not_be_used_with_nonunique_keys_in_the_stream(): void
    {
        self::assertSame(
            ['e' => 6, 'c' => 4, 'b' => 5, 'a' => 3],
            Producers::combinedFrom(['a', 'b', 'a', 'c', 'b', 'e'], [1, 2, 3, 4, 5, 6])
                ->stream()
                ->reverseArray()
                ->toArrayAssoc()
        );
    }
    
    public function test_reverseValues_reindex_keys(): void
    {
        $this->performTest130(false);
    }
    
    public function test_reverseValues_reindex_keys_alternative(): void
    {
        $this->performTest130(true);
    }
    
    private function performTest130(bool $alternative): void
    {
        $stream = Stream::from(['a' => 1, 'b' => 2, 'c' => 3])->reverseValues(true);
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([3, 2, 1], $stream->toArrayAssoc());
        
        $stream->destroy();
    }
    
    public function test_reverseValues_keep_element_number(): void
    {
        $this->performTest131(false);
    }
    
    public function test_reverseValues_keep_element_number_alternative(): void
    {
        $this->performTest131(true);
    }
    
    private function performTest131(bool $alternative): void
    {
        $stream = Stream::from(['a' => 1, 'b' => 2, 'c' => 3])->reverseValues(false);
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([2 => 3, 1 => 2, 0 => 1], $stream->toArrayAssoc());
        
        $stream->destroy();
    }
    
    public function test_reverseChunks_constant_keep_keys(): void
    {
        $this->performTest132(false);
    }
    
    public function test_reverseChunks_constant_keep_keys_alternative(): void
    {
        $this->performTest132(true);
    }
    
    private function performTest132(bool $alternative): void
    {
        $stream = Stream::from(['a' => 1, 'b' => 2, 'c' => 3, 'd' => 4, 'e' => 5, 'f' => 6, 'g' => 7]);
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame(
            ['b' => 2, 'a' => 1, 'd' => 4, 'c' => 3, 'f' => 6, 'e' => 5, 'g' => 7],
            $stream->reverseChunks(2)->toArrayAssoc()
        );
        
        $stream->destroy();
    }
    
    public function test_reverseChunks_volatile_keep_keys(): void
    {
        $this->performTest133(false);
    }
    
    public function test_reverseChunks_volatile_keep_keys_alternative(): void
    {
        $this->performTest133(true);
    }
    
    private function performTest133(bool $alternative): void
    {
        $stream = Stream::from(['a' => 1, 'b' => 2, 'c' => 3, 'd' => 4, 'e' => 5, 'f' => 6, 'g' => 7]);
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        $stream = $stream->reverseChunks(IntNum::consecutive([1, 2, 3, 4, 5]));
        
        self::assertSame(
            ['a' => 1, 'c' => 3, 'b' => 2, 'f' => 6, 'e' => 5, 'd' => 4, 'g' => 7],
            $stream->toArrayAssoc()
        );
        
        $stream->destroy();
    }
    
    public function test_reverseChunks_constant_reindex_keys(): void
    {
        $this->performTest134(false);
    }
    
    public function test_reverseChunks_constant_reindex_keys_alternative(): void
    {
        $this->performTest134(true);
    }
    
    private function performTest134(bool $alternative): void
    {
        $stream = Stream::from(['a' => 1, 'b' => 2, 'c' => 3, 'd' => 4, 'e' => 5, 'f' => 6, 'g' => 7]);
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame(
            [[0, 2], [1, 1], [0, 4], [1, 3], [0, 6], [1, 5], [0, 7]],
            $stream->reverseChunks(2, true)->makeTuple()->toArray()
        );
        
        $stream->destroy();
    }
    
    public function test_reverseChunks_volatile_reindex_keys(): void
    {
        $this->performTest135(false);
    }
    
    public function test_reverseChunks_volatile_reindex_keys_alternative(): void
    {
        $this->performTest135(true);
    }
    
    private function performTest135(bool $alternative): void
    {
        $stream = Stream::from(['a' => 1, 'b' => 2, 'c' => 3, 'd' => 4, 'e' => 5, 'f' => 6, 'g' => 7]);
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame(
            [[0, 1], [0, 3], [1, 2], [0, 6], [1, 5], [2, 4], [0, 7]],
            $stream->reverseChunks(IntNum::consecutive([1, 2, 3, 4, 5]), true)->makeTuple()->toArray()
        );
        
        $stream->destroy();
    }
    
    public function test_reverseChunks_constant_keep_keys_exact_size(): void
    {
        $this->performTest136(false);
    }
    
    public function test_reverseChunks_constant_keep_keys_exact_size_alternative(): void
    {
        $this->performTest136(true);
    }
    
    private function performTest136(bool $alternative): void
    {
        $stream = Stream::from(['a' => 1, 'b' => 2, 'c' => 3, 'd' => 4, 'e' => 5, 'f' => 6]);
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame(
            ['b' => 2, 'a' => 1, 'd' => 4, 'c' => 3, 'f' => 6, 'e' => 5],
            $stream->reverseChunks(2)->toArrayAssoc()
        );
        
        $stream->destroy();
    }
    
    public function test_reverseChunks_volatile_keep_keys_exact_size(): void
    {
        $this->performTest137(false);
    }
    
    public function test_reverseChunks_volatile_keep_keys_exact_size_alternative(): void
    {
        $this->performTest137(true);
    }
    
    private function performTest137(bool $alternative): void
    {
        $stream = Stream::from(['a' => 1, 'b' => 2, 'c' => 3, 'd' => 4, 'e' => 5, 'f' => 6]);
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        $stream = $stream->reverseChunks(IntNum::consecutive([1, 2, 3, 4, 5]));
        
        self::assertSame(
            ['a' => 1, 'c' => 3, 'b' => 2, 'f' => 6, 'e' => 5, 'd' => 4],
            $stream->toArrayAssoc()
        );
        
        $stream->destroy();
    }
    
    public function test_reverseChunks_constant_reindex_keys_exact_size(): void
    {
        $this->performTest138(false);
    }
    
    public function test_reverseChunks_constant_reindex_keys_exact_size_alternative(): void
    {
        $this->performTest138(true);
    }
    
    private function performTest138(bool $alternative): void
    {
        $stream = Stream::from(['a' => 1, 'b' => 2, 'c' => 3, 'd' => 4, 'e' => 5, 'f' => 6]);
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame(
            [[0, 2], [1, 1], [0, 4], [1, 3], [0, 6], [1, 5]],
            $stream->reverseChunks(2, true)->makeTuple()->toArray()
        );
        
        $stream->destroy();
    }
    
    public function test_reverseChunks_volatile_reindex_keys_exact_size(): void
    {
        $this->performTest139(false);
    }
    
    public function test_reverseChunks_volatile_reindex_keys_exact_size_alternative(): void
    {
        $this->performTest139(true);
    }
    
    private function performTest139(bool $alternative): void
    {
        $stream = Stream::from(['a' => 1, 'b' => 2, 'c' => 3, 'd' => 4, 'e' => 5, 'f' => 6]);
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame(
            [[0, 1], [0, 3], [1, 2], [0, 6], [1, 5], [2, 4]],
            $stream->reverseChunks(IntNum::consecutive([1, 2, 3, 4, 5]), true)->makeTuple()->toArray()
        );
        
        $stream->destroy();
    }
}
