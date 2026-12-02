<?php declare(strict_types=1);

namespace FiiSoft\Test\Helper\component;

use FiiSoft\Jackdaw\Collector\Collectors;
use FiiSoft\Jackdaw\Discriminator\Discriminators;
use FiiSoft\Jackdaw\Filter\Adapter\ExternalFilterAdapter;
use FiiSoft\Jackdaw\Filter\Filters;
use FiiSoft\Jackdaw\Handler\OnError;
use FiiSoft\Jackdaw\Internal\Check;
use FiiSoft\Jackdaw\Mapper\Adapter\ExternalMapperAdapter;
use FiiSoft\Jackdaw\Mapper\Adapter\FilterAdapter;
use FiiSoft\Jackdaw\Mapper\Internal\StatelessMapper;
use FiiSoft\Jackdaw\Mapper\MapperMode;
use FiiSoft\Jackdaw\Mapper\MapperReady;
use FiiSoft\Jackdaw\Mapper\Mappers;
use FiiSoft\Jackdaw\Mapper\Simple;
use FiiSoft\Jackdaw\Matcher\Adapter\ExternalMatcherAdapter;
use FiiSoft\Jackdaw\Matcher\MatchBy;
use FiiSoft\Jackdaw\Memo\Inspector\Inspectors;
use FiiSoft\Jackdaw\Memo\Memo;
use FiiSoft\Jackdaw\Memo\SequenceMemo;
use FiiSoft\Jackdaw\Published\ConsumerApi;
use FiiSoft\Jackdaw\Published\DiscriminatorApi;
use FiiSoft\Jackdaw\Published\FilterApi;
use FiiSoft\Jackdaw\Published\MapperApi;
use FiiSoft\Jackdaw\Published\MatcherApi;
use FiiSoft\Jackdaw\Published\SequenceInspectorApi;
use FiiSoft\Jackdaw\Published\TransformerApi;
use FiiSoft\Jackdaw\Stream;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PublishedApiTest extends TestCase
{
    public array $externalConsumerData = [];
    
    public function test_ExternalFilter_equals(): void
    {
        $external = $this->ExternalFilter1();
        
        $filter = Filters::getAdapter($external);
        self::assertInstanceOf(ExternalFilterAdapter::class, $filter);
        
        self::assertTrue($filter->equals($filter));
        self::assertTrue($filter->equals(Filters::getAdapter($external)));
        self::assertFalse($filter->equals(Filters::getAdapter($this->ExternalFilter1())));
        self::assertFalse($filter->equals(Filters::isEmpty()));
        
        $checkKey = $filter->checkKey();
        self::assertSame(Check::KEY, $checkKey->getMode());
        self::assertNotSame($filter, $checkKey);
        self::assertFalse($filter->equals($checkKey));
    }
    
    public function test_ExternalMapper_equals(): void
    {
        $externalMapper = $this->ExternalMapper();
        $mapper = Mappers::getAdapter($externalMapper);
        self::assertInstanceOf(ExternalMapperAdapter::class, $mapper);
        
        self::assertTrue($mapper->equals($mapper));
        self::assertTrue($mapper->equals(Mappers::getAdapter($externalMapper)));
        self::assertFalse($mapper->equals(Mappers::getAdapter($this->ExternalMapper())));
        self::assertFalse($mapper->equals(Mappers::getAdapter(static fn(int $a): int => $a + 1)));
        self::assertFalse($mapper->equals($mapper->inMode(MapperMode::KEY_TO_KEY)));
    }
    
    public function test_ExternalMarcher_equals(): void
    {
        $externalMatcher = $this->ExternalMatcher();
        $matcher = MatchBy::getAdapter($externalMatcher);
        self::assertInstanceOf(ExternalMatcherAdapter::class, $matcher);
        
        self::assertTrue($matcher->equals($matcher));
        self::assertTrue($matcher->equals(MatchBy::getAdapter($externalMatcher)));
        
        self::assertFalse($matcher->equals(MatchBy::getAdapter($this->ExternalMatcher())));
        self::assertFalse($matcher->equals(MatchBy::values()));
    }
    
    public function test_ExternalDiscriminator_equals(): void
    {
        $externalDiscriminator = $this->ExternalDiscriminator();
        $discriminator = Discriminators::getAdapter($externalDiscriminator);
        
        self::assertTrue($discriminator->equals($discriminator));
        self::assertTrue($discriminator->equals(Discriminators::getAdapter($externalDiscriminator)));
        self::assertFalse($discriminator->equals(Discriminators::getAdapter($this->ExternalDiscriminator())));
        self::assertFalse($discriminator->equals(Discriminators::evenOdd()));
    }
    
    public function test_ExternalSequenceInspector_predicate_equals_1(): void
    {
        $externalInspector = $this->ExternalSequenceInspector();
        $sequence = Memo::sequence();
        $predicate = $sequence->inspect($externalInspector);
        
        self::assertTrue($predicate->equals($predicate));
        self::assertTrue($predicate->equals($sequence->inspect($externalInspector)));
        self::assertFalse($predicate->equals(Memo::sequence()->inspect($externalInspector)));
        self::assertFalse($predicate->equals($sequence->inspect($this->ExternalSequenceInspector())));
    }
    
    public function test_ExternalSequenceInspector_predicate_equals_2(): void
    {
        $externalInspector = $this->ExternalSequenceInspector();
        $inspector = Inspectors::wrap($externalInspector);
        $sequence = Memo::sequence();
        $predicate = $sequence->inspect($inspector);
        
        self::assertTrue($predicate->equals($predicate));
        self::assertTrue($predicate->equals($sequence->inspect($inspector)));
        self::assertTrue($predicate->equals($sequence->inspect($externalInspector)));
    }
    
    public function test_ExternalFilter_Filter_Mapper_equals(): void
    {
        $externalFilter = $this->ExternalFilter1();
        $filter = Filters::getAdapter($externalFilter);

        $mapper = Mappers::getAdapter($filter);
        self::assertInstanceOf(FilterAdapter::class, $mapper);
        
        self::assertTrue($mapper->equals($mapper));
        self::assertTrue($mapper->equals(Mappers::getAdapter($filter)));
        self::assertTrue($mapper->equals(Mappers::getAdapter(Filters::getAdapter($externalFilter))));
        self::assertFalse($mapper->equals(Mappers::getAdapter(Filters::getAdapter($this->ExternalFilter1()))));
    }
    
    public function test_ExternalFilter_cannot_be_used_as_Mapper_directly(): void
    {
        self::assertInstanceOf(Simple::class, Mappers::getAdapter($this->ExternalFilter1()));
    }
    
    public function test_double_negation_on_ExternalFilter(): void
    {
        $filter = $this->ExternalFilter1();
        
        $filter = Filters::NOT($filter);
        $filter = Filters::NOT($filter);
        
        self::assertTrue($filter->isAllowed('a', 1));
        self::assertFalse($filter->isAllowed(1, 'a'));
        
        $filter = $filter->checkKey();
        
        self::assertFalse($filter->isAllowed('a', 1));
        self::assertTrue($filter->isAllowed(1, 'a'));
        
        $filter = $filter->checkBoth();
        
        self::assertFalse($filter->isAllowed(1, 'a'));
        self::assertFalse($filter->isAllowed('a', 1));
        self::assertTrue($filter->isAllowed('b', 'a'));
        
        $filter = $filter->checkAny();
        
        self::assertTrue($filter->isAllowed('a', 1));
        self::assertTrue($filter->isAllowed(1, 'a'));
        self::assertFalse($filter->isAllowed(1, 2));
    }
    
    /**
     * @dataProvider getDataForTestFilterByExternalFilter
     */
    #[DataProvider('getDataForTestFilterByExternalFilter')]
    public function test_filter_ExternalFilter(int $mode, array $expected): void
    {
        $data = [1 => 2, 3 => 'a', 'foo' => 'bar', 'x' => 4];
        $filter = $this->ExternalFilter1();
        
        $stream = Stream::prototype($data)->filter($filter, $mode);
        
        self::assertSame($expected, $stream->toArrayAssoc());
        self::assertSame($expected, $stream->onError(OnError::abort())->toArrayAssoc());
        
        self::assertSame($expected, Stream::from($data)->filter($filter, $mode)->toArrayAssoc());
        
        self::assertSame(
            $expected,
            Stream::from($data)->onError(OnError::abort())->filter($filter, $mode)->toArrayAssoc()
        );
    }
    
    public static function getDataForTestFilterByExternalFilter(): \Generator
    {
        //mode, expected
        yield 'value' => [Check::VALUE, [3 => 'a', 'foo' => 'bar']];
        
        yield 'key' => [Check::KEY, ['foo' => 'bar', 'x' => 4]];
        
        yield 'both' => [Check::BOTH, ['foo' => 'bar']];
        
        yield 'any' => [Check::ANY, [3 => 'a', 'foo' => 'bar', 'x' => 4]];
    }
    
    /**
     * @dataProvider getDataForTestFilterByExternalFilterNegation
     */
    #[DataProvider('getDataForTestFilterByExternalFilterNegation')]
    public function test_filter_ExternalFilter_negation(int $mode, array $expected): void
    {
        $data = [1 => 2, 3 => 'a', 'foo' => 'bar', 'x' => 4];
        
        $filter = $this->ExternalFilter1();
        $filter = Filters::NOT($filter);
        
        $stream = Stream::prototype($data)->filter($filter, $mode);
        
        self::assertSame($expected, $stream->toArrayAssoc());
        self::assertSame($expected, $stream->onError(OnError::abort())->toArrayAssoc());
        
        self::assertSame($expected, Stream::from($data)->filter($filter, $mode)->toArrayAssoc());
        
        self::assertSame(
            $expected,
            Stream::from($data)->onError(OnError::abort())->filter($filter, $mode)->toArrayAssoc()
        );
    }
    
    public static function getDataForTestFilterByExternalFilterNegation(): \Generator
    {
        //mode, expected
        yield 'value' => [Check::VALUE, [1 => 2, 'x' => 4]];
        
        yield 'key' => [Check::KEY, [1 => 2, 3 => 'a']];
        
        yield 'both' => [Check::BOTH, [1 => 2]];
        
        yield 'any' => [Check::ANY, [1 => 2, 3 => 'a', 'x' => 4]];
    }
    
    public function test_map_ExternalFilter(): void
    {
        $this->performTest219(false);
    }
    
    public function test_map_ExternalFilter_alternative(): void
    {
        $this->performTest219(true);
    }
    
    private function performTest219(bool $alternative): void
    {
        $data = [[5, 7, 8, 2, 4, 3, 6, 1, 9]];
        $expected = [[5, 7, 8, 4 => 4, 6 => 6]];
        $filter = Filters::getAdapter($this->ExternalFilter2());
        
        $this->examineStream($alternative, $expected, Stream::from($data)->map($filter));
        $this->examineStream($alternative, $expected, Stream::prototype($data)->map($filter));
    }
    
    public function test_mapKey_ExternalFilter(): void
    {
        $this->performTest220(false);
    }
    
    public function test_mapKey_ExternalFilter_alternative(): void
    {
        $this->performTest220(true);
    }
    
    private function performTest220(bool $alternative): void
    {
        $data = [[5, 7, 8, 2, 4, 3, 6, 1, 9]];
        $expected = [[[5, 7, 8, 4 => 4, 6 => 6], [5, 7, 8, 2, 4, 3, 6, 1, 9]]];
        $filter = Filters::getAdapter($this->ExternalFilter2());
        
        $this->examineStream(
            $alternative,
            $expected,
            Stream::from($data)->mapKey($filter)->makeTuple()
        );
        
        $this->examineStream(
            $alternative,
            $expected,
            Stream::prototype($data)->mapKey($filter)->makeTuple()
        );
    }
    
    public function test_key_ExternalFilter(): void
    {
        $this->performTest221(false);
    }
    
    public function test_key_ExternalFilter_alternative(): void
    {
        $this->performTest221(true);
    }
    
    private function performTest221(bool $alternative): void
    {
        $data = [[5, 7, 8, 2, 4, 3, 6, 1, 9]];
        $expected = [[[5, 7, 8, 4 => 4, 6 => 6], 0]];
        $filter = Filters::getAdapter($this->ExternalFilter2());
        
        $this->examineStream(
            $alternative,
            $expected,
            Stream::from($data)->flip()->key($filter)->makeTuple()
        );
        
        $this->examineStream(
            $alternative,
            $expected,
            Stream::prototype($data)->flip()->key($filter)->makeTuple()
        );
    }
    
    public function test_keyToValue_ExternalFilter(): void
    {
        $this->performTest222(false);
    }
    
    public function test_keyToValue_ExternalFilter_alternative(): void
    {
        $this->performTest222(true);
    }
    
    private function performTest222(bool $alternative): void
    {
        $data = [[5, 7, 8, 2, 4, 3, 6, 1, 9]];
        $expected = [[[5, 7, 8, 2, 4, 3, 6, 1, 9], [5, 7, 8, 4 => 4, 6 => 6]]];
        $filter = Filters::getAdapter($this->ExternalFilter2());
        
        $this->examineStream(
            $alternative,
            $expected,
            Stream::from($data)->flip()->keyToValue($filter)->makeTuple()
        );
        
        $this->examineStream(
            $alternative,
            $expected,
            Stream::prototype($data)->flip()->keyToValue($filter)->makeTuple()
        );
    }
    
    /**
     * @dataProvider getMapperInstanceForMappingTest
     */
    #[DataProvider('getMapperInstanceForMappingTest')]
    public function test_map_MapperReady(MapperReady $mapper): void
    {
        $this->examineMapResult([2, 4, 6], Stream::prototype([1, 2, 3])->map($mapper));
    }
    
    /**
     * @dataProvider getMapperInstanceForMappingTest
     */
    #[DataProvider('getMapperInstanceForMappingTest')]
    public function test_mapKey_MapperReady(MapperReady $mapper): void
    {
        $this->examineMapResult([2 => 1, 4 => 2, 6 => 3], Stream::prototype([1, 2, 3])->mapKey($mapper));
    }
    
    /**
     * @dataProvider getMapperInstanceForMappingTest
     */
    #[DataProvider('getMapperInstanceForMappingTest')]
    public function test_key_MapperReady(MapperReady $mapper): void
    {
        $this->examineMapResult(
            [2 => 'a', 4 => 'b', 6 => 'c'],
            Stream::prototype([1 => 'a', 2 => 'b', 3 => 'c'])->key($mapper)
        );
    }
    
    /**
     * @dataProvider getMapperInstanceForMappingTest
     */
    #[DataProvider('getMapperInstanceForMappingTest')]
    public function test_keyToValue_MapperReady(MapperReady $mapper): void
    {
        $this->examineMapResult([0, 2, 4], Stream::prototype([1, 2, 3])->keyToValue($mapper));
    }
    
    private function examineMapResult(array $expected, Stream $stream): void
    {
        self::assertSame($expected, $stream->toArrayAssoc());
        self::assertSame($expected, $stream->onError(OnError::abort())->toArrayAssoc());
    }
    
    public static function getMapperInstanceForMappingTest(): \Generator
    {
        $internal = new class extends StatelessMapper {
            public function map($value, $key = null) {
                return 2 * $value;
            }
            public function mapKey($key, $value = null) {
                return 2 * $key;
            }
        };
        
        yield 'internal' => [$internal];
        
        $external = new class implements MapperApi {
            public function map($value) {
                return 2 * $value;
            }
        };
        
        yield 'external' => [$external];
    }
    
    public function test_call_ExternalConsumer(): void
    {
        $this->performTest223(false);
    }
    
    public function test_call_ExternalConsumer_alternative(): void
    {
        $this->performTest223(true);
    }
    
    private function performTest223(bool $alternative): void
    {
        $data = ['a', 'b', 'c'];
        $stream = Stream::from($data)->call($this->ExternalConsumer());
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        $stream->run();
        
        self::assertSame($data, $this->externalConsumerData);
    }
    
    public function test_matches_ExternalMatcher(): void
    {
        $this->performTest224(false);
    }
    
    public function test_matches_ExternalMatcher_alternative(): void
    {
        $this->performTest224(true);
    }
    
    private function performTest224(bool $alternative): void
    {
        $sequence = Memo::sequence(3);
        $stream = Stream::from([0 => 1, 1 => 2, 2 => 4, 3 => 4, 4 => 7, 5 => 6])->remember($sequence);
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        $result = $stream->find($sequence->matches([2, 1, 3], MatchBy::getAdapter($this->ExternalMatcher())));
        
        self::assertTrue($result->found());
        self::assertSame([2 => 4, 3 => 4, 4 => 7], $sequence->toArray());
    }
    
    public function test_ExternalSequenceInspector(): void
    {
        $this->performTest225(false);
    }
    
    public function test_ExternalSequenceInspector_alternative(): void
    {
        $this->performTest225(true);
    }
    
    private function performTest225(bool $alternative): void
    {
        $sequence = Memo::sequence(3);
        $stream = Stream::from([2, 5, 3, 4, 3, 2])->remember($sequence);
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        $result = $stream->find($sequence->inspect($this->ExternalSequenceInspector()));
        
        self::assertTrue($result->found());
        self::assertSame([2 => 3, 4, 3], $sequence->toArray());
    }
    
    public function test_ExternalTransformer(): void
    {
        $this->performTest226(false);
    }
    
    public function test_ExternalTransformer_alternative(): void
    {
        $this->performTest226(true);
    }
    
    private function performTest226(bool $alternative): void
    {
        $stream = Stream::from([1, 2, 3]);
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        $stream = $stream->collect()->transform($this->ExternalTransformer());
        
        self::assertSame('test', $stream->get());
    }
    
    public function test_ExternalDiscriminator(): void
    {
        $this->performTest227(false);
    }
    
    public function test_ExternalDiscriminator_alternative(): void
    {
        $this->performTest227(true);
    }
    
    private function performTest227(bool $alternative): void
    {
        $stream = Stream::from([0 => 5, 1 => 1, 2 => 4, 3 => 3])
            ->fork($this->ExternalDiscriminator(), Collectors::default());
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([
            'different' => [0 => 5, 2 => 4],
            'same' => [1 => 1, 3 => 3],
        ], $stream->toArrayAssoc());
    }
    
    private function examineStream(bool $alternative, array $expected, Stream $stream): void
    {
        if ($alternative) {
            $stream = $stream->onError(OnError::abort());
        }
        
        self::assertSame($expected, $stream->toArrayAssoc());
    }
    
    private function ExternalDiscriminator(): DiscriminatorApi
    {
        return new class implements DiscriminatorApi {
            public function classify($value, $key) {
                return $value === $key ? 'same' : 'different';
            }
        };
    }
    
    private function ExternalTransformer(): TransformerApi
    {
        return new class implements TransformerApi {
            public function transform($value, $key) {
                return 'test';
            }
        };
    }
    
    private function ExternalSequenceInspector(): SequenceInspectorApi
    {
        return new class implements SequenceInspectorApi {
            public function inspect(SequenceMemo $sequence): bool {
                return $sequence->length() > 1 && $sequence->valueOf(0) === $sequence->valueOf(-1);
            }
        };
    }
    
    private function ExternalMatcher(): MatcherApi
    {
        return new class implements MatcherApi {
            public function matches($value1, $value2, $key1, $key2): bool {
                return $value2 === $value1 - $key1;
            }
        };
    }
    
    private function ExternalMapper(): MapperApi
    {
        return new class implements MapperApi {
            public function map($value) {
                return $value;
            }
        };
    }
    
    private function ExternalFilter1(): FilterApi
    {
        return new class implements FilterApi {
            public function accept($value): bool {
                return \is_string($value);
            }
        };
    }
    
    private function ExternalFilter2(): FilterApi
    {
        return new class implements FilterApi {
            public function accept($value): bool {
                return $value >= 4 && $value <= 8;
            }
        };
    }
    
    private function ExternalConsumer(): ConsumerApi
    {
        $consumer = new class implements ConsumerApi {
            public array $collected = [];
            
            public function setContainer(array &$container): void {
                $this->collected = &$container;
            }
            
            public function consume($value, $key): void {
                $this->collected[$key] = $value;
            }
        };
        
        $consumer->setContainer($this->externalConsumerData);
        $this->externalConsumerData = [];
        
        return $consumer;
    }
}