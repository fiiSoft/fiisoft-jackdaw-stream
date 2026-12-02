<?php declare(strict_types=1);

namespace FiiSoft\Test\Helper\stream;

use FiiSoft\Jackdaw\Consumer\Consumers;
use FiiSoft\Jackdaw\Handler\OnError;
use FiiSoft\Jackdaw\Mapper\MapperMode;
use FiiSoft\Jackdaw\Mapper\Mappers;
use FiiSoft\Jackdaw\Memo\Inspector\Inspectors;
use FiiSoft\Jackdaw\Memo\Memo;
use FiiSoft\Jackdaw\Producer\Producers;
use FiiSoft\Jackdaw\Stream;
use FiiSoft\Jackdaw\ValueRef\IntNum;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class StreamJTest extends TestCase
{
    public function test_shuffleChunks_empty_stream_alternative(): void
    {
        $result = Stream::empty()->shuffle(3)->onError(OnError::abort())->toArray();
        
        self::assertEmpty($result);
    }
    
    public function test_shuffleAll_reindexDefault(): void
    {
        $this->performTest140(false);
    }
    
    public function test_shuffleAll_reindexDefault_alternative(): void
    {
        $this->performTest140(true);
    }
    
    private function performTest140(bool $alternative): void
    {
        $stream = Stream::from(['a' => 'a', 'b' => 'b', 'c' => 'c', 'd' => 'd'])->shuffle()->reindex();
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        $this->examineShuffledArray($stream->toArrayAssoc(), ['a', 'b', 'c', 'd'], false);
    }
    
    public function test_shuffleArray(): void
    {
        $this->performTest141(false);
    }
    
    public function test_shuffleArray_alternative(): void
    {
        $this->performTest141(true);
    }
    
    private function performTest141(bool $alternative): void
    {
        $stream = Stream::from(['a', 'a', 'b', 'b', 'c', 'c'])->flip()->shuffleArray();

        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        $this->examineShuffledArray($stream->toArrayAssoc(), ['a' => 1, 'b' => 3, 'c' => 5], true);
        
        $stream->destroy();
    }
    
    public function test_shuffleValues(): void
    {
        $this->performTest142(false);
    }
    
    public function test_shuffleValues_alternative(): void
    {
        $this->performTest142(true);
    }
    
    private function performTest142(bool $alternative): void
    {
        $stream = Stream::from(['a', 'b', 'c', 'd', 'e'])
            ->mapKey(Mappers::value())
            ->shuffleValues();

        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        $this->examineShuffledArray($stream->toArrayAssoc(), ['a', 'b', 'c', 'd', 'e'], false);
        
        $stream->destroy();
    }
    
    public function test_shuffleArray_empty(): void
    {
        $this->performTest143(false);
    }
    
    public function test_shuffleArray_empty_alternative(): void
    {
        $this->performTest143(true);
    }
    
    private function performTest143(bool $alternative): void
    {
        $stream = Stream::empty()->shuffleArray();

        if ($alternative) {
            $stream->onError(OnError::abort());
        }

        self::assertEmpty($stream->toArrayAssoc());
    }
    
    public function test_shuffleValues_empty(): void
    {
        $this->performTest144(false);
    }
    
    public function test_shuffleValues_empty_alternative(): void
    {
        $this->performTest144(true);
    }
    
    private function performTest144(bool $alternative): void
    {
        $stream = Stream::empty()->shuffleValues();

        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertEmpty($stream->toArrayAssoc());
    }
    
    public function test_shuffleArray_map(): void
    {
        $this->performTest145(false);
    }
    
    public function test_shuffleArray_map_alternative(): void
    {
        $this->performTest145(true);
    }
    
    private function performTest145(bool $alternative): void
    {
        $stream = Stream::from(['a', 'b', 'c', 'd'])
            ->flip()
            ->shuffleArray()
            ->key('\strtoupper')
            ->map(Mappers::increment(1));
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        $this->examineShuffledArray($stream->toArrayAssoc(), ['A' => 1, 'B' => 2, 'C' => 3, 'D' => 4], true);
    }
    
    public function test_shuffleValues_map(): void
    {
        $this->performTest146(false);
    }
    
    public function test_shuffleValues_map_alternative(): void
    {
        $this->performTest146(true);
    }
    
    private function performTest146(bool $alternative): void
    {
        $stream = $stream = Stream::from(['a', 'b', 'c', 'd', 'e'])
            ->mapKey(Mappers::value())
            ->shuffleValues()
            ->map('\strtoupper');

        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        $this->examineShuffledArray($stream->toArrayAssoc(), ['A', 'B', 'C', 'D', 'E'], false);
    }
    
    public function test_key_method(): void
    {
        $this->performTest147(false);
    }
    
    public function test_key_method_alternative(): void
    {
        $this->performTest147(true);
    }
    
    private function performTest147(bool $alternative): void
    {
        $stream = Stream::from(['a', 'b', 'c'])->flip()->key('\strtoupper');
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        $this->examineShuffledArray($stream->toArrayAssoc(), ['A' => 0, 'B' => 1, 'C' => 2], true);
    }
    
    private function examineShuffledArray(array $result, array $expected, bool $keepKeys): void
    {
        self::assertCount(\count($expected), $result);
        
        if ($keepKeys) {
            foreach ($expected as $expectedKey => $expectedValue) {
                self::assertTrue(isset($result[$expectedKey]) && $result[$expectedKey] === $expectedValue);
            }
        } else {
            foreach ($expected as $expectedKey => $expectedValue) {
                self::assertArrayHasKey($expectedKey, $result);
                self::assertContains($expectedValue, $result);
            }
        }
    }
    
    public function test_direct_changing_of_mapper_operating_mode_has_no_effect_for_a_stream(): void
    {
        $data = Producers::getAdapter([1, 2, 3]);
        $mapper = Mappers::increment(2);
        $expected = [3, 4, 5];
        
        self::assertSame($expected, $data->stream()->map($mapper)->toArrayAssoc());
        self::assertSame($expected, $data->stream()->map($mapper->inMode(MapperMode::VALUE_TO_VALUE))->toArrayAssoc());
        self::assertSame($expected, $data->stream()->map($mapper->inMode(MapperMode::VALUE_TO_KEY))->toArrayAssoc());
        self::assertSame($expected, $data->stream()->map($mapper->inMode(MapperMode::KEY_TO_VALUE))->toArrayAssoc());
        self::assertSame($expected, $data->stream()->map($mapper->inMode(MapperMode::KEY_TO_KEY))->toArrayAssoc());
    }
    
    public function test_use_callable_one_arg_as_key_mapper(): void
    {
        $this->performTest148(false);
    }
    
    public function test_use_callable_one_arg_as_key_mapper_alternative(): void
    {
        $this->performTest148(true);
    }
    
    private function performTest148(bool $alternative): void
    {
        $stream = Stream::from(['a', 'b', 'c'])
            ->flip()
            ->key(static fn(string $key): string => \strtoupper($key).$key)
            ->flip();
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame('Aa,Bb,Cc', $stream->toString(','));
    }
    
    public function test_use_callable_two_args_as_key_mapper(): void
    {
        $this->performTest149(false);
    }
    
    public function test_use_callable_two_args_as_key_mapper_alternative(): void
    {
        $this->performTest149(true);
    }
    
    private function performTest149(bool $alternative): void
    {
        $stream = Stream::from(['a', 'b', 'c'])
            ->flip()
            ->key(static fn(string $key, int $val): string => $key.$val)
            ->flip();
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame('a0,b1,c2', $stream->toString(','));
    }
    
    public function test_key_with_mapper_value(): void
    {
        $this->performTest150(false);
    }
    
    public function test_key_with_mapper_value_alternative(): void
    {
        $this->performTest150(true);
    }
    
    private function performTest150(bool $alternative): void
    {
        $stream = Stream::from(['a', 'b', 'c'])->key(Mappers::value());
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame(['a' => 'a', 'b' => 'b', 'c' => 'c'], $stream->toArrayAssoc());
    }
    
    public function test_mapKey_with_mapper_value(): void
    {
        $this->performTest151(false);
    }
    
    public function test_mapKey_with_mapper_value_alternative(): void
    {
        $this->performTest151(true);
    }
    
    private function performTest151(bool $alternative): void
    {
        $stream = Stream::from(['a', 'b', 'c'])->mapKey(Mappers::value());
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame(['a' => 'a', 'b' => 'b', 'c' => 'c'], $stream->toArrayAssoc());
    }
    
    public function test_key_with_mapper_reverse(): void
    {
        $this->performTest152(false);
    }
    
    public function test_key_with_mapper_reverse_alternative(): void
    {
        $this->performTest152(true);
    }
    
    private function performTest152(bool $alternative): void
    {
        $stream = Stream::from(['abc', 'def', 'ghi'])->flip()->key(Mappers::reverse());
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame(['cba', 'fed', 'ihg'], $stream->collectKeys()->get());
    }
    
    public function test_key_with_mapper_toInt(): void
    {
        $this->performTest153(false);
    }
    
    public function test_key_with_mapper_toInt_alternative(): void
    {
        $this->performTest153(true);
    }
    
    private function performTest153(bool $alternative): void
    {
        $stream = Stream::from(['8', '2', '3'])->flip()->key(Mappers::toInt());
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame('[8,2,3]', $stream->collectKeys()->toJsonAssoc());
    }
    
    public function test_key_with_mapper_toString(): void
    {
        $this->performTest154(false);
    }
    
    public function test_key_with_mapper_toString_alternative(): void
    {
        $this->performTest154(true);
    }
    
    private function performTest154(bool $alternative): void
    {
        $stream = Stream::from([8, 2, 3])->flip()->key(Mappers::toString());
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame('["8","2","3"]', $stream->collectKeys()->toJsonAssoc());
    }
    
    public function test_key_with_mapper_toFloat(): void
    {
        $this->performTest155(false);
    }
    
    public function test_key_with_mapper_toFloat_alternative(): void
    {
        $this->performTest155(true);
    }
    
    private function performTest155(bool $alternative): void
    {
        $stream = Stream::from(['8.4', '2.5', '3.1'])->flip()->key(Mappers::toFloat());
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame('[8.4,2.5,3.1]', $stream->collectKeys()->toJsonAssoc());
    }
    
    public function test_key_with_mapper_toBool(): void
    {
        $this->performTest156(false);
    }
    
    public function test_key_with_mapper_toBool_alternative(): void
    {
        $this->performTest156(true);
    }
    
    private function performTest156(bool $alternative): void
    {
        $stream = Stream::from(['0', '', '1'])->flip()->key(Mappers::toBool());
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame('[false,false,true]', $stream->collectKeys()->toJsonAssoc());
    }
    
    public function test_key_with_mapper_toTime(): void
    {
        $this->performTest157(false);
    }
    
    public function test_key_with_mapper_toTime_alternative(): void
    {
        $this->performTest157(true);
    }
    
    private function performTest157(bool $alternative): void
    {
        $stream = Stream::from(['25.07.2020', new \DateTime('2008-03-12'), 1793271483])->flip()->key(Mappers::toTime());
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        $stream = $stream
            ->collectKeys()
            ->stream()
            ->map(static fn(\DateTimeInterface $dt): string => $dt->format('Y-m-d'));
        
        self::assertSame(['2020-07-25', '2008-03-12', '2026-10-29'], $stream->toArray());
    }
    
    public function test_key_with_mapper_toArray(): void
    {
        $this->performTest158(false);
    }
    
    public function test_key_with_mapper_toArray_alternative(): void
    {
        $this->performTest158(true);
    }
    
    private function performTest158(bool $alternative): void
    {
        $stream = Stream::from(['a', 'b', 'c'])->flip()->key(Mappers::toArray());
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame('[["a"],["b"],["c"]]', $stream->collectKeys()->toJsonAssoc());
    }
    
    public function test_key_with_mapper_concat(): void
    {
        $this->performTest159(false);
    }
    
    public function test_key_with_mapper_concat_alternative(): void
    {
        $this->performTest159(true);
    }
    
    private function performTest159(bool $alternative): void
    {
        $stream = Stream::from([['a', 'b', 'c'], ['d', 'e', 'f']])->flip()->key(Mappers::concat());
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame('["abc","def"]', $stream->collectKeys()->toJsonAssoc());
    }
    
    public function test_key_with_mapper_split(): void
    {
        $this->performTest160(false);
    }
    
    public function test_key_with_mapper_split_alternative(): void
    {
        $this->performTest160(true);
    }
    
    private function performTest160(bool $alternative): void
    {
        $stream = Stream::from(['a b c', 'd e f'])->flip()->key(Mappers::split());
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([['a', 'b', 'c'], ['d', 'e', 'f']], $stream->collectKeys()->toArray());
    }
    
    public function test_key_with_mapper_replace(): void
    {
        $this->performTest161(false);
    }
    
    public function test_key_with_mapper_replace_alternative(): void
    {
        $this->performTest161(true);
    }
    
    private function performTest161(bool $alternative): void
    {
        $stream = Stream::from(['a b c', 'd e f'])->flip()->key(Mappers::replace([' b ', ' e '], ['x', 'y']));
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame('axc,dyf', $stream->collectKeys()->toString(','));
    }
    
    public function test_key_with_mapper_shuffle(): void
    {
        $this->performTest162(false);
    }
    
    public function test_key_with_mapper_shuffle_alternative(): void
    {
        $this->performTest162(true);
    }
    
    private function performTest162(bool $alternative): void
    {
        $stream = Stream::from(['abc', 'def', 'ghi', 'jkl'])->flip()->key(Mappers::shuffle());
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertNotSame('abcdefghijkl', $stream->collectKeys()->toString());
    }
    
    public function test_key_with_mapper_extract(): void
    {
        $this->performTest163(false);
    }
    
    public function test_key_with_mapper_extract_alternative(): void
    {
        $this->performTest163(true);
    }
    
    private function performTest163(bool $alternative): void
    {
        $stream = Stream::from([
                ['id' => 3, 'name' => 'Olo'],
                ['id' => 6, 'name' => 'Elo'],
            ])
            ->flip()
            ->key(Mappers::extract('id'));
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([3, 6], $stream->collectKeys()->toArray());
    }
    
    public function test_key_with_mapper_append(): void
    {
        $this->performTest164(false);
    }
    
    public function test_key_with_mapper_append_alternative(): void
    {
        $this->performTest164(true);
    }
    
    private function performTest164(bool $alternative): void
    {
        $stream = Stream::from([
                ['id' => 3, 'name' => 'Olo'],
                ['id' => 6, 'name' => 'Elo'],
            ])
            ->flip()
            ->key(Mappers::append('lc', static fn(array $r): string => \strtolower($r['name'])));
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([
            ['id' => 3, 'name' => 'Olo', 'lc' => 'olo'],
            ['id' => 6, 'name' => 'Elo', 'lc' => 'elo'],
        ], $stream->collectKeys()->toArray());
    }
    
    public function test_key_with_mapper_complete(): void
    {
        $this->performTest165(false);
    }
    
    public function test_key_with_mapper_complete_alternative(): void
    {
        $this->performTest165(true);
    }
    
    private function performTest165(bool $alternative): void
    {
        $stream = Stream::from([
                ['id' => 3, 'name' => 'Olo', 'foo' => 'bar'],
                ['id' => 6, 'name' => 'Elo'],
            ])
            ->flip()
            ->key(Mappers::complete('foo', 'zoo'));
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([
            ['id' => 3, 'name' => 'Olo', 'foo' => 'bar'],
            ['id' => 6, 'name' => 'Elo', 'foo' => 'zoo'],
        ], $stream->collectKeys()->toArray());
    }
    
    public function test_key_with_mapper_simple(): void
    {
        $this->performTest166(false);
    }
    
    public function test_key_with_mapper_simple_alternative(): void
    {
        $this->performTest166(true);
    }
    
    private function performTest166(bool $alternative): void
    {
        $stream = Stream::from([1, 2, 3])->key(5)->makeTuple();
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([[5, 1], [5, 2], [5, 3]], $stream->toArray());
    }
    
    public function test_key_with_mapper_remove(): void
    {
        $this->performTest167(false);
    }
    
    public function test_key_with_mapper_remove_alternative(): void
    {
        $this->performTest167(true);
    }
    
    private function performTest167(bool $alternative): void
    {
        $stream = Stream::from([
                ['id' => 3, 'name' => 'Olo', 'foo' => 'bar'],
                ['id' => 6, 'name' => 'Elo', 'foo' => 'zoo'],
            ])
            ->flip()
            ->key(Mappers::remove('foo'));
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([
            ['id' => 3, 'name' => 'Olo'],
            ['id' => 6, 'name' => 'Elo'],
        ], $stream->collectKeys()->toArray());
    }
    
    public function test_key_with_mapper_jsonEncodeDecode(): void
    {
        $this->performTest168(false);
    }
    
    public function test_key_with_mapper_jsonEncodeDecode_alternative(): void
    {
        $this->performTest168(true);
    }
    
    private function performTest168(bool $alternative): void
    {
        $stream = Stream::from([
                ['id' => 3, 'name' => 'Olo'],
                ['id' => 6, 'name' => 'Elo'],
            ])
            ->map(Mappers::jsonEncode())
            ->flip()
            ->key(Mappers::jsonDecode());
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([
            ['id' => 3, 'name' => 'Olo'],
            ['id' => 6, 'name' => 'Elo'],
        ], $stream->collectKeys()->toArray());
    }
    
    public function test_key_with_mapper_moveTo(): void
    {
        $this->performTest169(false);
    }
    
    public function test_key_with_mapper_moveTo_alternative(): void
    {
        $this->performTest169(true);
    }
    
    private function performTest169(bool $alternative): void
    {
        $stream = Stream::from(['a', 'b'])
            ->flip()
            ->key(Mappers::moveTo('key'));
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([
            ['key' => 'a'],
            ['key' => 'b'],
        ], $stream->collectKeys()->toArrayAssoc());
    }
    
    public function test_key_with_mapper_mapField(): void
    {
        $this->performTest170(false);
    }
    
    public function test_key_with_mapper_mapField_alternative(): void
    {
        $this->performTest170(true);
    }
    
    private function performTest170(bool $alternative): void
    {
        $stream = Stream::from([
                ['id' => 3, 'name' => 'Olo'],
                ['id' => 6, 'name' => 'Elo'],
            ])
            ->flip()
            ->key(Mappers::mapField('name', '\strtolower'));
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([
            ['id' => 3, 'name' => 'olo'],
            ['id' => 6, 'name' => 'elo'],
        ], $stream->collectKeys()->toArrayAssoc());
    }
    
    public function test_key_with_mapper_round(): void
    {
        $this->performTest171(false);
    }
    
    public function test_key_with_mapper_round_alternative(): void
    {
        $this->performTest171(true);
    }
    
    private function performTest171(bool $alternative): void
    {
        $stream = Stream::from([5.26, 7.83])
            ->flip()
            ->key(Mappers::round(1));
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([5.3, 7.8], $stream->collectKeys()->toArrayAssoc());
    }
    
    public function test_compare_how_operation_tokenize_and_mapper_tokenize_work(): void
    {
        $stream = Stream::prototype(['ala bama', 'okla homa']);
        
        //operation
        self::assertSame(['ala', 'bama', 'okla', 'homa'], $stream->tokenize()->toArrayAssoc());
        
        //mapper
        self::assertSame([
            ['ala', 'bama'],
            ['okla', 'homa'],
        ], $stream->map(Mappers::tokenize())->toArrayAssoc());
    }
    
    public function test_key_with_mapper_tokenize(): void
    {
        $this->performTest172(false);
    }
    
    public function test_key_with_mapper_tokenize_alternative(): void
    {
        $this->performTest172(true);
    }
    
    private function performTest172(bool $alternative): void
    {
        $stream = Stream::from(['ala bama', 'okla homa'])->flip()->key(Mappers::tokenize());
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([
            ['ala', 'bama'],
            ['okla', 'homa'],
        ], $stream->collectKeys()->toArrayAssoc());
    }
    
    public function test_key_with_mapper_trim(): void
    {
        $this->performTest173(false);
    }
    
    public function test_key_with_mapper_trim_alternative(): void
    {
        $this->performTest173(true);
    }
    
    private function performTest173(bool $alternative): void
    {
        $stream = Stream::from([' foo ', ' bar '])->flip()->key(Mappers::trim());
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame(['foo', 'bar'], $stream->collectKeys()->toArrayAssoc());
    }
    
    public function test_key_with_mapper_remap(): void
    {
        $this->performTest174(false);
    }
    
    public function test_key_with_mapper_remap_alternative(): void
    {
        $this->performTest174(true);
    }
    
    private function performTest174(bool $alternative): void
    {
        $stream = Stream::from([
                ['id' => 3, 'name' => 'Olo'],
                ['id' => 6, 'name' => 'Elo'],
            ])
            ->flip()
            ->key(Mappers::remap(['name' => 'nick']));
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([
            ['id' => 3, 'nick' => 'Olo'],
            ['id' => 6, 'nick' => 'Elo'],
        ], $stream->collectKeys()->toArrayAssoc());
    }
    
    public function test_key_with_mapper_fieldValue(): void
    {
        $this->performTest175(false);
    }
    
    public function test_key_with_mapper_fieldValue_alternative(): void
    {
        $this->performTest175(true);
    }
    
    private function performTest175(bool $alternative): void
    {
        $stream = Stream::from([
                ['id' => 3, 'name' => 'Olo'],
                ['id' => 6, 'name' => 'Elo'],
            ])
            ->flip()
            ->key(Mappers::field('name'));
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame(['Olo', 'Elo'], $stream->collectKeys()->toArrayAssoc());
    }
    
    public function test_copy_key_to_value(): void
    {
        $this->performTest176(false);
    }
    
    public function test_copy_key_to_value_alternative(): void
    {
        $this->performTest176(true);
    }
    
    private function performTest176(bool $alternative): void
    {
        $stream = Stream::from(['a' => 1, 'b' => 2, 'c' => 3])->map(Mappers::key());
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame(['a' => 'a', 'b' => 'b', 'c' => 'c'], $stream->toArrayAssoc());
    }
    
    public function test_key_with_mapper_readFrom(): void
    {
        $this->performTest177(false);
    }
    
    public function test_key_with_mapper_readFrom_alternative(): void
    {
        $this->performTest177(true);
    }
    
    private function performTest177(bool $alternative): void
    {
        $key = 5;
        
        $stream = Stream::from(['a' => 1, 'b' => 2, 'c' => 3])
            ->key(Mappers::readFrom($key))
            ->call(static function (int $val) use (&$key) {
                $key += $val;
            });
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([5 => 1, 6 => 2, 8 => 3], $stream->toArrayAssoc());
    }
    
    public function test_key_with_mapper_arrayColumn(): void
    {
        $this->performTest178(false);
    }
    
    public function test_key_with_mapper_arrayColumn_alternative(): void
    {
        $this->performTest178(true);
    }
    
    private function performTest178(bool $alternative): void
    {
        $stream = Stream::from([
                [
                    ['id' => 3, 'name' => 'Olo'],
                    ['id' => 6, 'name' => 'Elo']
                ], [
                    ['id' => 2, 'name' => 'Foo'],
                    ['id' => 7, 'name' => 'Bar']
                ],
            ])
            ->flip()
            ->key(Mappers::arrayColumn('name', 'id'));
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([
            [3 => 'Olo', 6 => 'Elo'],
            [2 => 'Foo', 7 => 'Bar'],
        ], $stream->collectKeys()->toArrayAssoc());
    }
    
    
    public function test_key_with_mapper_increment(): void
    {
        $this->performTest179(false);
    }
    
    public function test_key_with_mapper_increment_alternative(): void
    {
        $this->performTest179(true);
    }
    
    private function performTest179(bool $alternative): void
    {
        $stream = Stream::from([1 => 'a', 4 => 'b'])->key(Mappers::increment(2));
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([3 => 'a', 6 => 'b'], $stream->toArrayAssoc());
    }
    
    public function test_key_with_mapper_decrement(): void
    {
        $this->performTest180(false);
    }
    
    public function test_key_with_mapper_decrement_alternative(): void
    {
        $this->performTest180(true);
    }
    
    private function performTest180(bool $alternative): void
    {
        $stream = Stream::from([3 => 'a', 6 => 'b'])->key(Mappers::decrement(2));
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([1 => 'a', 4 => 'b'], $stream->toArrayAssoc());
    }
    
    public function test_flip_with_mappers(): void
    {
        $this->performTest181(false);
    }
    
    public function test_flip_with_mappers_alternative(): void
    {
        $this->performTest181(true);
    }
    
    private function performTest181(bool $alternative): void
    {
        $stream = Stream::from(['a' => 3, 'b' => 6])
            ->flip() //3 => a, 6 => b
            ->key(Mappers::key()) //same
            ->map(Mappers::value()) //same
            ->map(Mappers::key()) //3 => 3, 6 => 6
            ->key(Mappers::increment()) //4 => 3, 7 => 6
            ->map(Mappers::decrement()); //4 => 2, 7 => 5
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([4 => 2, 7 => 5], $stream->toArrayAssoc());
    }
    
    public function test_flip_with_mappers_2(): void
    {
        $this->performTest182(false);
    }
    
    public function test_flip_with_mappers_2_alternative(): void
    {
        $this->performTest182(true);
    }
    
    private function performTest182(bool $alternative): void
    {
        $stream = Stream::from(['a' => 3, 'b' => 6])
            ->flip() //3 => a, 6 => b
            ->key(Mappers::value()) //a => a, b => b
            ->map('\strtoupper') //a => A, b => B
            ;
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame(['a' => 'A', 'b' => 'B'], $stream->toArrayAssoc());
    }
    
    public function test_key_with_mapper_formatTime(): void
    {
        $this->performTest183(false);
    }
    
    public function test_key_with_mapper_formatTime_alternative(): void
    {
        $this->performTest183(true);
    }
    
    private function performTest183(bool $alternative): void
    {
        $stream = Stream::from([4 => '2015-06-12 06:12:48', 8 => '2022-03-30 15:25:30'])
            ->castToTime()
            ->flip()
            ->key(Mappers::formatTime('d.m.Y'));
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame(['12.06.2015' => 4, '30.03.2022' => 8], $stream->toArrayAssoc());
    }
    
    public function test_key_with_mapper_reindexKeys_simple(): void
    {
        $this->performTest184(false);
    }
    
    public function test_key_with_mapper_reindexKeys_simple_alternative(): void
    {
        $this->performTest184(true);
    }
    
    private function performTest184(bool $alternative): void
    {
        $stream = Stream::from([
                ['id' => 3, 'name' => 'Olo'],
                ['id' => 6, 'name' => 'Elo'],
            ])
            ->flip()
            ->key(Mappers::reindexKeys());
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([
            [3, 'Olo'],
            [6, 'Elo'],
        ], $stream->collectKeys()->toArrayAssoc());
    }
    
    public function test_key_with_mapper_reindexKeys_complex(): void
    {
        $this->performTest185(false);
    }
    
    public function test_key_with_mapper_reindexKeys_complex_alternative(): void
    {
        $this->performTest185(true);
    }
    
    private function performTest185(bool $alternative): void
    {
        $stream = Stream::from([
                ['id' => 3, 'name' => 'Olo'],
                ['id' => 6, 'name' => 'Elo'],
            ])
            ->flip()
            ->key(Mappers::reindexKeys(1, 2));
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([
            [1 => 3, 3 => 'Olo'],
            [1 => 6, 3 => 'Elo'],
        ], $stream->collectKeys()->toArrayAssoc());
    }
    
    public function test_key_with_mapper_reoderKeys(): void
    {
        $this->performTest186(false);
    }
    
    public function test_key_with_mapper_reoderKeys_alternative(): void
    {
        $this->performTest186(true);
    }
    
    private function performTest186(bool $alternative): void
    {
        $stream = Stream::from([
                ['id' => 3, 'name' => 'Olo'],
                ['id' => 6, 'name' => 'Elo'],
            ])
            ->flip()
            ->key(Mappers::reorderKeys(['name', 'id']));
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([
            ['name' => 'Olo', 'id' => 3],
            ['name' => 'Elo', 'id' => 6],
        ], $stream->collectKeys()->toArrayAssoc());
    }
    
    public function test_key_with_mapper_byArgs(): void
    {
        $this->performTest187(false);
    }
    
    public function test_key_with_mapper_byArgs_alternative(): void
    {
        $this->performTest187(true);
    }
    
    private function performTest187(bool $alternative): void
    {
        $stream = Stream::from([
                4 => ['id' => 3, 'name' => 'Olo'],
                5 => ['id' => 6, 'name' => 'Elo'],
            ])
            ->flip()
            ->key(Mappers::byArgs(static fn(int $id, string $name): string => $id.'|'.$name));
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame(['3|Olo' => 4, '6|Elo' => 5], $stream->toArrayAssoc());
    }
    
    public function test_key_with_mapper_skip(): void
    {
        $this->performTest188(false);
    }
    
    public function test_key_with_mapper_skip_alternative(): void
    {
        $this->performTest188(true);
    }
    
    private function performTest188(bool $alternative): void
    {
        $stream = Stream::from([
                ['id' => 3, 'name' => 'Olo'],
                ['id' => 6, 'name' => 'Elo'],
            ])
            ->flip()
            ->key(Mappers::skip(1));
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([['name' => 'Olo'], ['name' => 'Elo']], $stream->collectKeys()->toArrayAssoc());
    }
    
    public function test_key_with_mapper_limit(): void
    {
        $this->performTest189(false);
    }
    
    public function test_key_with_mapper_limit_alternative(): void
    {
        $this->performTest189(true);
    }
    
    private function performTest189(bool $alternative): void
    {
        $stream = Stream::from([
                ['id' => 3, 'name' => 'Olo'],
                ['id' => 6, 'name' => 'Elo'],
            ])
            ->flip()
            ->key(Mappers::limit(1));
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([['id' => 3], ['id' => 6]], $stream->collectKeys()->toArrayAssoc());
    }
    
    public function test_key_with_mapper_slice(): void
    {
        $this->performTest190(false);
    }
    
    public function test_key_with_mapper_slice_alternative(): void
    {
        $this->performTest190(true);
    }
    
    private function performTest190(bool $alternative): void
    {
        $stream = Stream::from([
                ['p1', 3, 5, 'ee5'],
                ['p1', 6, 2, 'dg2'],
            ])
            ->flip()
            ->key(Mappers::slice(1, 2, true));
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([[3, 5], [6, 2]], $stream->collectKeys()->toArrayAssoc());
    }
    
    public function test_key_with_mapper_forEach(): void
    {
        $this->performTest191(false);
    }
    
    public function test_key_with_mapper_forEach_alternative(): void
    {
        $this->performTest191(true);
    }
    
    private function performTest191(bool $alternative): void
    {
        $stream = Stream::from([
                ['p1', 'Nd2', 'h3O', 'ee5'],
                ['p1', 'W23', 'r15', 'dG2'],
            ])
            ->flip()
            ->key(Mappers::forEach('\strtolower'));
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([
            ['p1', 'nd2', 'h3o', 'ee5'],
            ['p1', 'w23', 'r15', 'dg2'],
        ], $stream->collectKeys()->toArrayAssoc());
    }
    
    public function test_map_dict(): void
    {
        $this->performTest192(false);
    }
    
    public function test_map_dict_alternative(): void
    {
        $this->performTest192(true);
    }
    
    private function performTest192(bool $alternative): void
    {
        $dict = ['a' => 1, 'b' => 2, 'c' => 3, 'd' => 4];
        $stream = Stream::from(['a', 'b', 'a', 'f', 'c', 'b', 'd', 'c', 'e', 'a'])
            ->map(Mappers::dictionaryOrElse($dict, 0));
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([1, 2, 1, 0, 3, 2, 4, 3, 0, 1], $stream->toArrayAssoc());
    }
    
    public function test_mapKey_dict(): void
    {
        $this->performTest193(false);
    }
    
    public function test_mapKey_dict_alternative(): void
    {
        $this->performTest193(true);
    }
    
    private function performTest193(bool $alternative): void
    {
        $dict = ['a' => 1, 'b' => 2, 'c' => 3, 'd' => 4];
        $stream = Stream::from(['a', 'b', 'a', 'f', 'c', 'b', 'd', 'c', 'e', 'a'])
            ->mapKey(Mappers::dictionaryOrElse($dict, 0));
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([1 => 'a', 2 => 'b', 0 => 'e', 3 => 'c', 4 => 'd'], $stream->toArrayAssoc());
    }
    
    public function test_key_dict(): void
    {
        $this->performTest194(false);
    }
    
    public function test_key_dict_alternative(): void
    {
        $this->performTest194(true);
    }
    
    private function performTest194(bool $alternative): void
    {
        $dict = ['a' => 1, 'b' => 2, 'c' => 3, 'd' => 4];
        $stream = Stream::from(['a', 'b', 'a', 'f', 'c', 'b', 'd', 'c', 'e', 'a'])
            ->flip()
            ->key(Mappers::dictionaryOrElse($dict, 0));
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([1 => 9, 2 => 5, 0 => 8, 3 => 7, 4 => 6], $stream->toArrayAssoc());
    }
    
    public function test_keyToValue_dict(): void
    {
        $this->performTest195(false);
    }
    
    public function test_keyToValue_dict_alternative(): void
    {
        $this->performTest195(true);
    }
    
    private function performTest195(bool $alternative): void
    {
        $dict = ['a' => 1, 'b' => 2, 'c' => 3, 'd' => 4];
        $stream = Stream::from(['a', 'b', 'a', 'f', 'c', 'b', 'd', 'c', 'e', 'a'])
            ->flip()
            ->keyToValue(Mappers::dictionaryOrElse($dict, 0));
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame(['a' => 1, 'b' => 2, 'f' => 0, 'c' => 3, 'd' => 4, 'e' => 0], $stream->toArrayAssoc());
    }
    
    public function test_stream_triplets_from_array(): void
    {
        $this->performTest196(false);
    }
    
    public function test_stream_triplets_from_array_alternative(): void
    {
        $this->performTest196(true);
    }
    
    private function performTest196(bool $alternative): void
    {
        $stream = Stream::from(['a', 'b', 'a', 'c', 'b', 'd', 'b', 'a'])->chunk(3)->concat();
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame(['aba', 'cbd', 'ba'], $stream->toArray());
    }
    
    public function test_stream_triplets_from_strings_using_iterate_operation(): void
    {
        $this->performTest197(false);
    }
    
    public function test_stream_triplets_from_strings_using_iterate_operation_alternative(): void
    {
        $this->performTest197(true);
    }
    
    private function performTest197(bool $alternative): void
    {
        $stream = Stream::from(['abacbdceao', 'sfaerdu'])
            ->iterate(static fn(string $v): array => \str_split($v))
            ->chunk(3)
            ->concat();
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame(['aba', 'cbd', 'cea', 'osf', 'aer', 'du'], $stream->toArray());
    }
    
    public function test_stream_triplets_from_strings_using_constant_chop_reindex_keys(): void
    {
        $this->performTest198(false);
    }
    
    public function test_stream_triplets_from_strings_using_constant_chop_reindex_keys_alternative(): void
    {
        $this->performTest198(true);
    }
    
    private function performTest198(bool $alternative): void
    {
        $stream = Stream::from(['abacbdce', 'amp', 'no', 'w', 'aga'])->chop(3);
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame(['aba', 'cbd', 'cea', 'mpn', 'owa', 'ga'], $stream->toArrayAssoc());
    }
    
    public function test_stream_triplets_from_strings_using_constant_chop_keep_keys(): void
    {
        $this->performTest199(false);
    }
    
    public function test_stream_triplets_from_strings_using_constant_chop_keep_keys_alternative(): void
    {
        $this->performTest199(true);
    }
    
    private function performTest199(bool $alternative): void
    {
        $stream = Stream::from([5 => 'abacbdce', 2 => 'amp', 6 => 'no', 3 => 'w', 4 => 'ado', 1 => 'pca'])
            ->chop(3, false)
            ->categorizeByKey();
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([
            5 => ['aba', 'cbd', 'cea'],
            2 => ['mpn'],
            6 => ['owa'],
            4 => ['dop'],
            1 => ['ca']
        ], $stream->toArrayAssoc());
    }
    
    public function test_stream_triplets_from_strings_using_volatile_chop_reindex_keys(): void
    {
        $this->performTest200(false);
    }
    
    public function test_stream_triplets_from_strings_using_volatile_chop_reindex_keys_alternative(): void
    {
        $this->performTest200(true);
    }
    
    private function performTest200(bool $alternative): void
    {
        $length = 1;
        
        $stream = Stream::from(['abacbdce', 'amp', 'now', 'aga', 'uo', 'vizbn'])
            ->chop(IntNum::readFrom($length))
            ->call(Consumers::changeIntBy($length, 1));
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame(['a', 'ba', 'cbd', 'ceam', 'pnowa', 'gauovi', 'zbn'], $stream->toArrayAssoc());
    }
    
    public function test_stream_triplets_from_strings_using_volatile_chop_keep_keys(): void
    {
        $this->performTest201(false);
    }

    public function test_stream_triplets_from_strings_using_volatile_chop_keep_keys_alternative(): void
    {
        $this->performTest201(true);
    }
    
    private function performTest201(bool $alternative): void
    {
        $length = 1;
        
        $stream = Stream::from([5 => 'abacbdce', 2 => 'amp', 6 => 'nowado', 1 => 'pca'])
            ->chop(IntNum::readFrom($length), false)
            ->call(Consumers::changeIntBy($length, 1))
            ->categorizeByKey();
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([
            5 => ['a', 'ba', 'cbd', 'ceam'],
            2 => ['pnowa'],
            6 => ['dopca']
        ], $stream->toArrayAssoc());
        
        $stream->destroy();
    }
    
    public function test_stream_mapper_round_float(): void
    {
        $mapper = Mappers::round(0);
        $stream = Stream::prototype([[5.39, 6.26], [2.82, 3.63]])->unpackTuple();
        
        $val2val = [[5.39, 6.0], [2.82, 4.0]];
        $val2key = [[6.0, 6.26], [4.0, 3.63]];
        $key2key = [[5.0, 6.26], [3.0, 3.63]];
        $key2val = [[5.39, 5.0], [2.82, 3.0]];
        
        self::assertSame($val2val, $stream->map($mapper)->makeTuple()->toArray());
        self::assertSame($val2key, $stream->mapKey($mapper)->makeTuple()->toArray());
        self::assertSame($key2key, $stream->key($mapper)->makeTuple()->toArray());
        self::assertSame($key2val, $stream->keyToValue($mapper)->makeTuple()->toArray());
        
        self::assertSame($val2val, $stream->map($mapper)->makeTuple()->onError(OnError::abort())->toArray());
        self::assertSame($val2key, $stream->mapKey($mapper)->makeTuple()->onError(OnError::abort())->toArray());
        self::assertSame($key2key, $stream->key($mapper)->makeTuple()->onError(OnError::abort())->toArray());
        self::assertSame($key2val, $stream->keyToValue($mapper)->makeTuple()->onError(OnError::abort())->toArray());
    }
    
    public function test_extract_value_of_field_from_nested_arrays(): void
    {
        $data = [
            4 => ['foo' => ['bar' => 5]],
            3 => ['foo' => ['bar' => 2]],
        ];
        
        self::assertSame(
            [4 => 5, 3 => 2],
            Stream::from($data)->map(Mappers::field('foo')->then(Mappers::field('bar')))->toArrayAssoc()
        );
    }
    
    public function test_stream_subsitute(): void
    {
        $dictionary = ['x' => 'o', 'c' => 'o'];
        $stream = Stream::prototype(['f', 'x', 'c']);
        
        self::assertSame('foo', $stream->substitute($dictionary)->toString());
        self::assertSame('foo', $stream->substitute($dictionary)->onError(OnError::abort())->toString());
    }
    
    public function test_stream_subsituteOrElse_simple(): void
    {
        $dictionary = ['x' => 'o', 'c' => 'o'];
        $stream = Stream::prototype(['f', 'x', 'c']);
        
        self::assertSame('boo', $stream->substituteOrElse($dictionary, 'b')->toString());
        self::assertSame('boo', $stream->substituteOrElse($dictionary, 'b')->onError(OnError::abort())->toString());
    }
    
    public function test_stream_subsituteOrElse_mapper(): void
    {
        $dictionary = ['x' => 'o', 'c' => 'o'];
        $stream = Stream::prototype(['f', 'x', 'c']);
        
        self::assertSame(
            'Foo', $stream->substituteOrElse($dictionary, 'strtoupper')->toString()
        );
        self::assertSame(
            'Foo', $stream->substituteOrElse($dictionary, 'strtoupper')->onError(OnError::abort())->toString()
        );
    }
    
    public function test_append_value_to_key(): void
    {
        $this->performTest202(false);
    }
    
    public function test_append_value_to_key_alternative(): void
    {
        $this->performTest202(true);
    }
    
    private function performTest202(bool $alternative): void
    {
        $stream = Stream::from(['a' => 1, 'b' => 2])
            ->key(Mappers::append('uc', 'strtoupper'))
            ->makeTuple();
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([
            [['a' => 'a', 'uc' => 'A'], 1],
            [['b' => 'b', 'uc' => 'B'], 2],
        ], $stream->toArray());
    }
    
    public function test_complete_value_to_key(): void
    {
        $this->performTest203(false);
    }
    
    public function test_complete_value_to_key_alternative(): void
    {
        $this->performTest203(true);
    }
    
    private function performTest203(bool $alternative): void
    {
        $stream = Stream::from(['a' => 1, 'b' => 2])
            ->key(Mappers::complete('uc', 'strtoupper'))
            ->makeTuple();
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([
            [['a' => 'a', 'uc' => 'A'], 1],
            [['b' => 'b', 'uc' => 'B'], 2],
        ], $stream->toArray());
    }
    
    public function test_find_sequence_of_unique_values(): void
    {
        $data = [1, 2, 3, 1, 2, 1, 2, 3, 4, 1, 2, 3, 1, 2, 3, 4, 5, 1, 2, 3, 4, 1, 1, 2, 3, 4, 5, 1, 2, 3];
        $seq = Memo::sequence(5);
        
        $stream = Stream::from($data)
            ->remember($seq)
            ->find($seq->inspect(Inspectors::isFull()->and(Inspectors::allValuesAreDifferent())));
        
        self::assertTrue($stream->found());
        self::assertSame([12 => 1, 2, 3, 4, 5], $seq->toArray());
    }
    
    public function test_find_sequence_of_identical_values(): void
    {
        $data = [1, 2, 1, 3, 2, 1, 1, 2, 1, 1, 1, 2, 1, 1, 1, 1, 1, 2, 1, 3, 1, 1, 2, 1, 2, 2, 2, 1, 2];
        $seq = Memo::sequence(5);
        
        $stream = Stream::from($data)
            ->remember($seq)
            ->find($seq->inspect(Inspectors::isFull()->and(Inspectors::allValuesAreTheSame())));
        
        self::assertTrue($stream->found());
        self::assertSame([12 => 1, 1, 1, 1, 1], $seq->toArray());
    }
}