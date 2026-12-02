<?php declare(strict_types=1);

namespace FiiSoft\Test\Helper\stream;

use FiiSoft\Jackdaw\Comparator\Comparison\Compare;
use FiiSoft\Jackdaw\Discriminator\Discriminators;
use FiiSoft\Jackdaw\Filter\Filters;
use FiiSoft\Jackdaw\Filter\Time\Day;
use FiiSoft\Jackdaw\Handler\OnError;
use FiiSoft\Jackdaw\Mapper\Mapper;
use FiiSoft\Jackdaw\Mapper\Mappers;
use FiiSoft\Jackdaw\Memo\Memo;
use FiiSoft\Jackdaw\Producer\Producer;
use FiiSoft\Jackdaw\Producer\Producers;
use FiiSoft\Jackdaw\Reducer\Reducers;
use FiiSoft\Jackdaw\Stream;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class StreamKTest extends TestCase
{
    public function test_stream_mapper_value(): void
    {
        $mapper = Mappers::value();
        $data = Producers::getAdapter(['a' => 1]);
        
        $val2val = ['a' => 1];
        $val2key = [1 => 1];
        $key2key = [1 => 1];
        $key2val = ['a' => 1];
        
        $this->examineMapperVariation1($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_key(): void
    {
        $mapper = Mappers::key();
        $data = Producers::getAdapter(['a' => 1]);
        
        $val2val = ['a' => 'a'];
        $val2key = ['a' => 1];
        $key2key = ['a' => 1];
        $key2val = ['a' => 'a'];
        
        $this->examineMapperVariation1($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_trim(): void
    {
        $mapper = Mappers::trim();
        $data = Producers::getAdapter([' a ' => ' b ']);
        
        $val2val = [' a ' => 'b'];
        $val2key = ['b' => ' b '];
        $key2key = ['a' => ' b '];
        $key2val = [' a ' => 'a'];
        
        $this->examineMapperVariation1($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_tokenize(): void
    {
        $mapper = Mappers::tokenize();
        $data = Producers::getAdapter(['a b' => 'c d']);
        
        $val2val = [['a b', ['c', 'd']]];
        $val2key = [[['c', 'd'], 'c d']];
        $key2key = [[['a', 'b'], 'c d']];
        $key2val = [['a b', ['a', 'b']]];
        
        $this->examineMapperVariation2($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_split(): void
    {
        $mapper = Mappers::split();
        $data = Producers::getAdapter(['a b' => 'c d']);
        
        $val2val = [['a b', ['c', 'd']]];
        $val2key = [[['c', 'd'], 'c d']];
        $key2key = [[['a', 'b'], 'c d']];
        $key2val = [['a b', ['a', 'b']]];
        
        $this->examineMapperVariation2($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_simple(): void
    {
        $mapper = Mappers::simple(3);
        $data = Producers::getAdapter(['a' => 'c']);
        
        $val2val = ['a' => 3];
        $val2key = [3 => 'c'];
        $key2key = [3 => 'c'];
        $key2val = ['a' => 3];
        
        $this->examineMapperVariation1($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_round_float(): void
    {
        $mapper = Mappers::round(0);
        $data = Producers::combinedFrom([5.39], [2.82]);
        
        $val2val = [[5.39, 3.0]];
        $val2key = [[3.0, 2.82]];
        $key2key = [[5.0, 2.82]];
        $key2val = [[5.39, 5.0]];
     
        $this->examineMapperVariation2($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_round_numeric(): void
    {
        $mapper = Mappers::round(0);
        $data = Producers::getAdapter(['5.39' => '6.26']);
        
        $val2val = [['5.39', 6.0]];
        $val2key = [[6.0, '6.26']];
        $key2key = [[5.0, '6.26']];
        $key2val = [['5.39', 5.0]];
        
        $this->examineMapperVariation2($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_round_integer(): void
    {
        $mapper = Mappers::round(0);
        $data = Producers::getAdapter([5 => 6]);
        
        $val2val = [5 => 6];
        $val2key = [6 => 6];
        $key2key = [5 => 6];
        $key2val = [5 => 5];
        
        $this->examineMapperVariation1($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_reverse_string(): void
    {
        $mapper = Mappers::reverse();
        $data = Producers::getAdapter(['ab' => 'cd']);
        
        $val2val = ['ab' => 'dc'];
        $val2key = ['dc' => 'cd'];
        $key2key = ['ba' => 'cd'];
        $key2val = ['ab' => 'ba'];
        
        $this->examineMapperVariation1($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_replace(): void
    {
        $mapper = Mappers::replace('a', 'X');
        $data = Producers::getAdapter(['ab' => 'ac']);
        
        $val2val = ['ab' => 'Xc'];
        $val2key = ['Xc' => 'ac'];
        $key2key = ['Xb' => 'ac'];
        $key2val = ['ab' => 'Xb'];
        
        $this->examineMapperVariation1($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_reorderKeys(): void
    {
        $mapper = Mappers::reorderKeys(['b', 'a']);
        $key = ['a' => 1, 'b' => 2];
        $value = ['a' => 2, 'b' => 3];
        $data = Producers::combinedFrom([$key], [$value]);
        
        $val2val = [[$key, ['b' => 3, 'a' => 2]]];
        $val2key = [[['b' => 3, 'a' => 2], $value]];
        $key2key = [[['b' => 2, 'a' => 1], $value]];
        $key2val = [[$key, ['b' => 2, 'a' => 1]]];
        
        $this->examineMapperVariation2($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_remove(): void
    {
        $mapper = Mappers::remove('a');
        $key = ['a' => 1, 'b' => 2];
        $value = ['a' => 2, 'c' => 3];
        $data = Producers::combinedFrom([$key], [$value]);
        
        $val2val = [[$key, ['c' => 3]]];
        $val2key = [[['c' => 3], $value]];
        $key2key = [[['b' => 2], $value]];
        $key2val = [[$key, ['b' => 2]]];
        
        $this->examineMapperVariation2($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_remap(): void
    {
        $mapper = Mappers::remap(['a' => 'x']);
        $key = ['a' => 1];
        $value = ['a' => 2];
        $data = Producers::combinedFrom([$key], [$value]);
        
        $val2val = [[$key, ['x' => 2]]];
        $val2key = [[['x' => 2], $value]];
        $key2key = [[['x' => 1], $value]];
        $key2val = [[$key, ['x' => 1]]];
        
        $this->examineMapperVariation2($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_readFrom(): void
    {
        $var = 1;
        $mapper = Mappers::readFrom($var);
        $data = Producers::getAdapter(['a' => 'a']);
        
        $val2val = ['a' => 1];
        $val2key = [1 => 'a'];
        $key2key = [1 => 'a'];
        $key2val = ['a' => 1];
        
        $this->examineMapperVariation1($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_mapField(): void
    {
        $mapper = Mappers::mapField('a', '\strtoupper');
        $key = ['a' => 'c'];
        $value = ['a' => 'b'];
        $data = Producers::combinedFrom([$key], [$value]);
        
        $val2val = [[$key, ['a' => 'B']]];
        $val2key = [[['a' => 'B'], $value]];
        $key2key = [[['a' => 'C'], $value]];
        $key2val = [[$key, ['a' => 'C']]];
        
        $this->examineMapperVariation2($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_jsonEncode(): void
    {
        $mapper = Mappers::jsonEncode();
        $key = [1, 'a'];
        $value = [2, 3];
        $data = Producers::combinedFrom([$key], [$value]);
        
        $val2val = [[$key, '[2,3]']];
        $val2key = [['[2,3]', $value]];
        $key2key = [['[1,"a"]', $value]];
        $key2val = [[$key, '[1,"a"]']];
        
        $this->examineMapperVariation2($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_jsonDecode(): void
    {
        $mapper = Mappers::jsonDecode();
        $data = Producers::getAdapter(['[1,"a"]' => '[2,3]']);
        
        $val2val = [['[1,"a"]', [2, 3]]];
        $val2key = [[[2, 3], '[2,3]']];
        $key2key = [[[1, 'a'], '[2,3]']];
        $key2val = [['[1,"a"]', [1, 'a']]];
        
        $this->examineMapperVariation2($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_increment(): void
    {
        $mapper = Mappers::increment(5);
        $data = Producers::getAdapter([1 => 2, 3 => 4]);
        
        $val2val = [1 => 7, 3 => 9];
        $val2key = [7 => 2, 9 => 4];
        $key2key = [6 => 2, 8 => 4];
        $key2val = [1 => 6, 3 => 8];
        
        $this->examineMapperVariation1($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_formatTime(): void
    {
        $mapper = Mappers::formatTime('Y-m-d');
        
        $dt1 = new \DateTime('2015-05-05');
        $dt2 = new \DateTimeImmutable('2000-01-01');
        
        $data = Producers::combinedFrom([$dt1], [$dt2]);
        
        $val2val = [[$dt1, '2000-01-01']];
        $val2key = [['2000-01-01', $dt2]];
        $key2key = [['2015-05-05', $dt2]];
        $key2val = [[$dt1, '2015-05-05']];
        
        $this->examineMapperVariation2($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_field(): void
    {
        $mapper = Mappers::field('a');
        $key = ['a' => 'b'];
        $value = ['a' => 'e'];
        $data = Producers::combinedFrom([$key], [$value]);
        
        $val2val = [[$key, 'e']];
        $val2key = [['e', $value]];
        $key2key = [['b', $value]];
        $key2val = [[$key, 'b']];
        
        $this->examineMapperVariation2($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_concat(): void
    {
        $mapper = Mappers::concat();
        $key = ['a', 'b'];
        $value = ['c', 'e'];
        $data = Producers::combinedFrom([$key], [$value]);
        
        $val2val = [[$key, 'ce']];
        $val2key = [['ce', $value]];
        $key2key = [['ab', $value]];
        $key2val = [[$key, 'ab']];
        
        $this->examineMapperVariation2($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_complete(): void
    {
        $mapper = Mappers::complete(2, Mappers::concat());
        $key = ['a', 'b'];
        $value = ['c', 'e'];
        $data = Producers::combinedFrom([$key], [$value]);
        
        $val2val = [[$key, ['c', 'e', 'ce']]];
        $val2key = [[['c', 'e', 'ce'], $value]];
        $key2key = [[['a', 'b', 'ab'], $value]];
        $key2val = [[$key, ['a', 'b', 'ab']]];
        
        $this->examineMapperVariation2($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_byArgs(): void
    {
        $mapper = Mappers::byArgs(static fn(int $a, int $b): int => $a * $b);
        $key = ['a' => 2, 'b' => 3];
        $value = ['c' => 3, 'e' => 3];
        $data = Producers::combinedFrom([$key], [$value]);
        
        $val2val = [[$key, 9]];
        $val2key = [[9, $value]];
        $key2key = [[6, $value]];
        $key2val = [[$key, 6]];
        
        $this->examineMapperVariation2($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_reindexKeys_simple(): void
    {
        $mapper = Mappers::reindexKeys();
        $key = [2 => 'a', 3 => 'b'];
        $value = [4 => 'c', 5 => 'e'];
        $data = Producers::combinedFrom([$key], [$value]);
        
        $val2val = [[$key, ['c', 'e']]];
        $val2key = [[['c', 'e'], $value]];
        $key2key = [[['a', 'b'], $value]];
        $key2val = [[$key, ['a', 'b']]];
        
        $this->examineMapperVariation2($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_reindexKeys_complex_numerical(): void
    {
        $mapper = Mappers::reindexKeys(1, 2);
        $key = [2 => 'a', 3 => 'b'];
        $value = [4 => 'c', 5 => 'e'];
        $data = Producers::combinedFrom([$key], [$value]);
        
        $val2val = [[$key, [1 => 'c', 3 => 'e']]];
        $val2key = [[[1 => 'c', 3 => 'e'], $value]];
        $key2key = [[[1 => 'a', 3 => 'b'], $value]];
        $key2val = [[$key, [1 => 'a', 3 => 'b']]];
        
        $this->examineMapperVariation2($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_reindexKeys_complex_assoc(): void
    {
        $mapper = Mappers::reindexKeys(1, 2);
        $key = ['w' => 'a', 'x' => 'b'];
        $value = ['y' => 'c', 'z' => 'e'];
        $data = Producers::combinedFrom([$key], [$value]);
        
        $val2val = [[$key, [1 => 'c', 3 => 'e']]];
        $val2key = [[[1 => 'c', 3 => 'e'], $value]];
        $key2key = [[[1 => 'a', 3 => 'b'], $value]];
        $key2val = [[$key, [1 => 'a', 3 => 'b']]];
        
        $this->examineMapperVariation2($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_moveTo_field(): void
    {
        $mapper = Mappers::moveTo('value');
        $data = Producers::getAdapter(['k' => 'v']);
        
        $val2val = [['k', ['value' => 'v']]];
        $val2key = [[['value' => 'v'], 'v']];
        $key2key = [[['value' => 'k'], 'v']];
        $key2val = [['k', ['value' => 'k']]];
        
        $this->examineMapperVariation2($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_moveTo_field_key(): void
    {
        $mapper = Mappers::moveTo('value', 'key');
        $data = Producers::getAdapter(['k' => 'v']);

        $val2val = [['k', ['key' => 'k', 'value' => 'v']]];
        $val2key = [[['key' => 'k', 'value' => 'v'], 'v']];
        $key2val = [['k', ['key' => 'k', 'value' => 'k']]];
        $key2key = [[['key' => 'k', 'value' => 'k'], 'v']];

        $this->examineMapperVariation2($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_conditionalExtract_1(): void
    {
        $mapper = Mappers::extractWhen('is_int');
        $key = [1 => 'a', 2 => 2];
        $value = [3 => 'b', 4 => 3];
        $data = Producers::combinedFrom([$key], [$value]);

        $val2val = [[$key, [4 => 3]]];
        $val2key = [[[4 => 3], $value]];
        $key2val = [[$key, [2 => 2]]];
        $key2key = [[[2 => 2], $value]];

        $this->examineMapperVariation2($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_conditionalExtract_2(): void
    {
        $mapper = Mappers::removeWhen('is_int');
        $key = [1 => 'a', 2 => 2];
        $value = [3 => 'b', 4 => 3];
        $data = Producers::combinedFrom([$key], [$value]);

        $val2val = [[$key, [3 => 'b']]];
        $val2key = [[[3 => 'b'], $value]];
        $key2val = [[$key, [1 => 'a']]];
        $key2key = [[[1 => 'a'], $value]];

        $this->examineMapperVariation2($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_multiMapper(): void
    {
        $mapper = Mappers::multiMap(['strtoupper', 'strtolower']);
        $data = Producers::getAdapter(['Foo' => 'Bar']);

        $val2val = [['Foo', ['BAR', 'bar']]];
        $val2key = [[['BAR', 'bar'], 'Bar']];
        $key2val = [['Foo', ['FOO', 'foo']]];
        $key2key = [[['FOO', 'foo'], 'Bar']];

        $this->examineMapperVariation2($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_callback_zeroArg(): void
    {
        $mapper = Mappers::getAdapter(static fn(): string => 'foo');
        $data = Producers::getAdapter([3 => 5]);

        $val2val = [3 => 'foo'];
        $val2key = ['foo' => 5];
        $key2val = [3 => 'foo'];
        $key2key = ['foo' => 5];

        $this->examineMapperVariation1($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_callback_oneArg(): void
    {
        $mapper = Mappers::getAdapter(static fn(int $v): string => (string) $v);
        $data = Producers::getAdapter([3 => 5]);

        $val2val = [3 => '5'];
        $val2key = ['5' => 5];
        $key2val = [3 => '3'];
        $key2key = ['3' => 5];

        $this->examineMapperVariation1($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_callback_twoArgs(): void
    {
        $mapper = Mappers::getAdapter(static fn(int $v, int $k): int => $v - $k);
        $data = Producers::getAdapter([3 => 5]);

        $val2val = [3 => 2];
        $val2key = [2 => 5];
        $key2val = [3 => -2];
        $key2key = [-2 => 5];

        $this->examineMapperVariation1($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_extract_single(): void
    {
        $mapper = Mappers::extract('a');
        $key = ['a' => 1, 'b' => 2];
        $value = ['a' => 3, 'c' => 4];
        $data = Producers::combinedFrom([$key], [$value]);

        $val2val = [[$key, 3]];
        $val2key = [[3, $value]];
        $key2val = [[$key, 1]];
        $key2key = [[1, $value]];

        $this->examineMapperVariation2($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_extract_multi(): void
    {
        $mapper = Mappers::extract(['a', 'b']);
        $key = ['a' => 1, 'b' => 2, 'c' => 3];
        $value = ['a' => 4, 'b' => 5, 'c' => 6];
        $data = Producers::combinedFrom([$key], [$value]);

        $val2val = [[$key, ['a' => 4, 'b' => 5]]];
        $val2key = [[['a' => 4, 'b' => 5], $value]];
        $key2val = [[$key, ['a' => 1, 'b' => 2]]];
        $key2key = [[['a' => 1, 'b' => 2], $value]];

        $this->examineMapperVariation2($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_toArray_1(): void
    {
        $mapper = Mappers::toArray();
        $key = new \ArrayIterator([1 => 2]);
        $value = new \ArrayIterator([3 => 4]);
        $data = Producers::combinedFrom([$key], [$value]);

        $val2val = [[$key, [3 => 4]]];
        $val2key = [[[3 => 4], $value]];
        $key2val = [[$key, [1 => 2]]];
        $key2key = [[[1 => 2], $value]];

        $this->examineMapperVariation2($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_toArray_2(): void
    {
        $mapper = Mappers::toArray();
        $key = [1 => 2];
        $value = [3 => 4];
        $data = Producers::combinedFrom([$key], [$value]);

        $val2val = [[$key, $value]];
        $val2key = [[$value, $value]];
        $key2val = [[$key, $key]];
        $key2key = [[$key, $value]];

        $this->examineMapperVariation2($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_toArray_3(): void
    {
        $mapper = Mappers::toArray();
        $data = Producers::getAdapter(['a' => 'b']);

        $val2val = [['a', ['b']]];
        $val2key = [[['b'], 'b']];
        $key2val = [['a', ['a']]];
        $key2key = [[['a'], 'b']];

        $this->examineMapperVariation2($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_toArray_4(): void
    {
        $mapper = Mappers::toArray(true);
        $data = Producers::getAdapter(['a' => 'b']);

        $val2val = [['a', ['a' => 'b']]];
        $val2key = [[['a' => 'b'], 'b']];
        $key2val = [['a', ['a' => 'a']]];
        $key2key = [[['a' => 'a'], 'b']];

        $this->examineMapperVariation2($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_toTime_simple(): void
    {
        $mapper = Mappers::toTime(null, null, 'Europe/Paris');
        $data = Producers::combinedFrom(['2010-01-10'], ['2020-02-20']);

        $key = new \DateTimeImmutable('2010-01-10', new \DateTimeZone('Europe/Paris'));
        $value = new \DateTimeImmutable('2020-02-20', new \DateTimeZone('Europe/Paris'));
        
        $val2val = [['2010-01-10', $value]];
        $val2key = [[$value, '2020-02-20']];
        $key2val = [['2010-01-10', $key]];
        $key2key = [[$key, '2020-02-20']];

        $this->examineMapperVariation3($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_toTime_field(): void
    {
        $mapper = Mappers::toTime('foo', null, 'Europe/Paris');
        $keyBefore = ['foo' => '2010-01-10'];
        $valueBefore = ['foo' => '2020-02-20'];
        $data = Producers::combinedFrom([$keyBefore], [$valueBefore]);

        $keyAfter = ['foo' => new \DateTimeImmutable('2010-01-10', new \DateTimeZone('Europe/Paris'))];
        $valueAfter = ['foo' => new \DateTimeImmutable('2020-02-20', new \DateTimeZone('Europe/Paris'))];
        
        $val2val = [[$keyBefore, $valueAfter]];
        $val2key = [[$valueAfter, $valueBefore]];
        $key2val = [[$keyBefore, $keyAfter]];
        $key2key = [[$keyAfter, $valueBefore]];

        $this->examineMapperVariation3($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_toInt_simple(): void
    {
        $mapper = Mappers::toInt();
        $data = Producers::getAdapter(['3' => '5']);
        
        $val2val = ['3' => 5];
        $val2key = [5 => '5'];
        $key2val = ['3' => 3];
        $key2key = [3 => '5'];
        
        $this->examineMapperVariation1($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_toInt_field(): void
    {
        $mapper = Mappers::toInt('foo');
        $key = ['foo' => '2'];
        $value = ['foo' => '4'];
        $data = Producers::combinedFrom([$key], [$value]);
        
        $val2val = [[$key, ['foo' => 4]]];
        $val2key = [[['foo' => 4], $value]];
        $key2val = [[$key, ['foo' => 2]]];
        $key2key = [[['foo' => 2], $value]];
        
        $this->examineMapperVariation2($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_toFloat_simple(): void
    {
        $mapper = Mappers::toFloat();
        $data = Producers::getAdapter(['3.4' => '5.8']);
        
        $val2val = [['3.4', 5.8]];
        $val2key = [[5.8, '5.8']];
        $key2val = [['3.4', 3.4]];
        $key2key = [[3.4, '5.8']];
        
        $this->examineMapperVariation2($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_toFloat_field(): void
    {
        $mapper = Mappers::toFloat('foo');
        $key = ['foo' => '2.75'];
        $value = ['foo' => '4.35'];
        $data = Producers::combinedFrom([$key], [$value]);
        
        $val2val = [[$key, ['foo' => 4.35]]];
        $val2key = [[['foo' => 4.35], $value]];
        $key2val = [[$key, ['foo' => 2.75]]];
        $key2key = [[['foo' => 2.75], $value]];
        
        $this->examineMapperVariation2($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_toBool_simple(): void
    {
        $mapper = Mappers::toBool();
        $data = Producers::getAdapter([1 => 0]);
        
        $val2val = [[1, false]];
        $val2key = [[false, 0]];
        $key2val = [[1, true]];
        $key2key = [[true, 0]];
        
        $this->examineMapperVariation2($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_toBool_field(): void
    {
        $mapper = Mappers::toBool('foo');
        $key = ['foo' => ''];
        $value = ['foo' => 'yes'];
        $data = Producers::combinedFrom([$key], [$value]);
        
        $val2val = [[$key, ['foo' => true]]];
        $val2key = [[['foo' => true], $value]];
        $key2val = [[$key, ['foo' => false]]];
        $key2key = [[['foo' => false], $value]];
        
        $this->examineMapperVariation2($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_sequenceAdapter(): void
    {
        $sequence = Memo::sequence(5);
        $sequence->append(['a' => 15, 'b' => 8]);
        
        $mapper = Mappers::getAdapter($sequence);
        $data = Producers::getAdapter(['k' => 'v']);
        
        $expected = ['a' => 15, 'b' => 8];
        
        $val2val = [['k', $expected]];
        $val2key = [[$expected, 'v']];
        $key2val = [['k', $expected]];
        $key2key = [[$expected, 'v']];
        
        $this->examineMapperVariation2($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_reducerAdapter(): void
    {
        $mapper = Mappers::getAdapter(Reducers::average());
        $key = [1, 3];
        $value = [6, 4];
        $data = Producers::combinedFrom([$key], [$value]);
        
        $val2val = [[$key, 5]];
        $val2key = [[5, $value]];
        $key2val = [[$key, 2]];
        $key2key = [[2, $value]];
        
        $this->examineMapperVariation2($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_memoReaderAdapter_full_value(): void
    {
        $memo = Memo::full();
        $memo->write('foo', 'bar');
        
        $mapper = Mappers::getAdapter($memo->value());
        $data = Producers::getAdapter([1 => 2]);
        
        $val2val = [1 => 'foo'];
        $val2key = ['foo' => 2];
        $key2val = [1 => 'foo'];
        $key2key = ['foo' => 2];
        
        $this->examineMapperVariation1($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_memoReaderAdapter_full_key(): void
    {
        $memo = Memo::full();
        $memo->write('foo', 'bar');
        
        $mapper = Mappers::getAdapter($memo->key());
        $data = Producers::getAdapter([1 => 2]);
        
        $val2val = [1 => 'bar'];
        $val2key = ['bar' => 2];
        $key2val = [1 => 'bar'];
        $key2key = ['bar' => 2];
        
        $this->examineMapperVariation1($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_memoReaderAdapter_full_tuple(): void
    {
        $memo = Memo::full();
        $memo->write('foo', 'bar');
        
        $mapper = Mappers::getAdapter($memo->tuple());
        $data = Producers::getAdapter([1 => 2]);
        
        $replacement = ['bar', 'foo'];
        
        $val2val = [[1, $replacement]];
        $val2key = [[$replacement, 2]];
        $key2val = [[1, $replacement]];
        $key2key = [[$replacement, 2]];
        
        $this->examineMapperVariation2($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_iteratorAdapter(): void
    {
        $iterator = new \InfiniteIterator(new \ArrayIterator([1, 2]));
        
        $mapper = Mappers::getAdapter($iterator);
        $data = Producers::getAdapter(['foo' => 'bar', 'ala' => 'bama']);
        
        $val2val = ['foo' => 1, 'ala' => 2];
        $val2key = [1 => 'bar', 2 => 'bama'];
        $key2val = ['foo' => 1, 'ala' => 2];
        $key2key = [1 => 'bar', 2 => 'bama'];
        
        $this->examineMapperVariation1($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_filterAdapter(): void
    {
        $filter = Filters::isString();
        
        $mapper = Mappers::getAdapter($filter);
        $key = ['a', 5, 'b', 2];
        $value = [3, 'c', 4, 'd'];
        $data = Producers::combinedFrom([$key], [$value]);
        
        $mappedValue = [1 => 'c', 3 => 'd'];
        $mappedKey = ['a', 2 => 'b'];
        
        $val2val = [[$key, $mappedValue]];
        $val2key = [[$mappedValue, $value]];
        $key2val = [[$key, $mappedKey]];
        $key2key = [[$mappedKey, $value]];
        
        $this->examineMapperVariation2($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_discriminatorAdapter(): void
    {
        $mapper = Mappers::getAdapter(Discriminators::dayOfWeek());
        $key = new \DateTime('1990-10-01');
        $value = new \DateTime('2003-07-12');
        $data = Producers::combinedFrom([$key], [$value]);
        
        $val2val = [[$key, Day::SAT]];
        $val2key = [[Day::SAT, $value]];
        $key2val = [[$key, Day::MON]]; //
        $key2key = [[Day::MON, $value]];
        
        $this->examineMapperVariation2($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_dictionary(): void
    {
        $mapper = Mappers::dictionary(['a' => 1, 'b' => 2]);
        $data = Producers::getAdapter(['a' => 'b', 'c' => 'd']);
        
        $val2val = ['a' => 2, 'c' => 'd'];
        $val2key = [2 => 'b', 'd' => 'd'];
        $key2key = [1 => 'b', 'c' => 'd'];
        $key2val = ['a' => 1, 'c' => 'c'];
        
        $this->examineMapperVariation1($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_dictionaryOrElse_simple(): void
    {
        $mapper = Mappers::dictionaryOrElse(['a' => 1, 'b' => 2], 3);
        $data = Producers::getAdapter(['a' => 'b', 'c' => 'd']);
        
        $val2val = ['a' => 2, 'c' => 3];
        $val2key = [2 => 'b', 3 => 'd'];
        $key2key = [1 => 'b', 3 => 'd'];
        $key2val = ['a' => 1, 'c' => 3];
        
        $this->examineMapperVariation1($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_dictionaryOrElse_mapper(): void
    {
        $mapper = Mappers::dictionaryOrElse(['a' => 1, 'b' => 2], '\strtoupper');
        $data = Producers::getAdapter(['a' => 'b', 'c' => 'd']);
        
        $val2val = ['a' => 2, 'c' => 'D'];
        $val2key = [2 => 'b', 'D' => 'd'];
        $key2key = [1 => 'b', 'C' => 'd'];
        $key2val = ['a' => 1, 'c' => 'C'];
        
        $this->examineMapperVariation1($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_dictionaryOrElse_value(): void
    {
        $mapper = Mappers::dictionaryOrElse(['a' => 1, 'b' => 2], Mappers::value());
        $data = Producers::getAdapter(['a' => 'b', 'c' => 'd']);
        
        $val2val = ['a' => 2, 'c' => 'd'];
        $val2key = [2 => 'b', 'd' => 'd'];
        $key2key = [1 => 'b', 'd' => 'd'];
        $key2val = ['a' => 1, 'c' => 'd'];
        
        $this->examineMapperVariation1($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_dictionaryOrElse_key(): void
    {
        $mapper = Mappers::dictionaryOrElse(['a' => 1, 'b' => 2], Mappers::key());
        $data = Producers::getAdapter(['a' => 'b', 'c' => 'd']);
        
        $val2val = ['a' => 2, 'c' => 'c'];
        $val2key = [2 => 'b', 'c' => 'd'];
        $key2key = [1 => 'b', 'c' => 'd'];
        $key2val = ['a' => 1, 'c' => 'c'];
        
        $this->examineMapperVariation1($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_toString_simple(): void
    {
        $mapper = Mappers::toString();
        $data = Producers::getAdapter([1 => 2, 3 => 4]);
        
        $val2val = [1 => '2', 3 => '4'];
        $val2key = ['2' => 2, '4' => 4];
        $key2key = ['1' => 2, '3' => 4];
        $key2val = [1 => '1', 3 => '3'];
        
        $this->examineMapperVariation1($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_toString_fields(): void
    {
        $mapper = Mappers::toString('foo');
        $key = ['foo' => 1, 'bar' => 2];
        $value = ['foo' => 3, 'bar' => 4];
        $data = Producers::combinedFrom([$key], [$value]);
        
        $expectedKey = ['foo' => '1', 'bar' => 2];
        $expectedValue = ['foo' => '3', 'bar' => 4];
        
        $val2val = [[$key, $expectedValue]];
        $val2key = [[$expectedValue, $value]];
        $key2key = [[$expectedKey, $value]];
        $key2val = [[$key, $expectedKey]];
        
        $this->examineMapperVariation2($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_compound_mapper(): void
    {
        $mapper = Mappers::toString()
            ->then('trim')
            ->then('strtolower')
            ->then(static fn(string $v): string => \str_replace('_', '|', $v));
        
        $data = Producers::getAdapter([1 => 5, ' BaR_1 ' => ' fOO_5']);
        
        $val2val = [1 => '5', ' BaR_1 ' => 'foo|5'];
        $val2key = ['5' => 5, 'foo|5' => ' fOO_5'];
        $key2key = ['1' => 5, 'bar|1' => ' fOO_5'];
        $key2val = [1 => '1', ' BaR_1 ' => 'bar|1'];
        
        $this->examineMapperVariation1($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_stringReverse(): void
    {
        $mapper = Mappers::stringReverse();
        
        $data = Producers::getAdapter(['foo' => 'bar']);
        
        $val2val = ['foo' => 'rab'];
        $val2key = ['rab' => 'bar'];
        $key2key = ['oof' => 'bar'];
        $key2val = ['foo' => 'oof'];
        
        $this->examineMapperVariation1($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_stringShuffle(): void
    {
        $mapper = Mappers::stringShuffle();
        $key = 'qwertyuiop';
        $value = 'asdfghjkl';
        $data = Producers::getAdapter([$key => $value]);
        
        $val2val = $data->stream()->map($mapper)->first();
        self::assertSame($key, $val2val->key());
        self::assertStringIsShuffled($value, $val2val->value());

        $val2key = $data->stream()->mapKey($mapper)->first();
        self::assertStringIsShuffled($value, $val2key->key());
        self::assertSame($value, $val2key->value());
        
        $key2key = $data->stream()->key($mapper)->first();
        self::assertStringIsShuffled($key, $key2key->key());
        self::assertSame($value, $key2key->value());
        
        $key2val = $data->stream()->keyToValue($mapper)->first() ;
        self::assertSame($key, $key2val->key());
        self::assertStringIsShuffled($key, $key2val->value());
    }
    
    public function test_stream_mapper_stringShuffle_alternative(): void
    {
        $mapper = Mappers::stringShuffle();
        $key = 'qwertyuiop';
        $value = 'asdfghjkl';
        $data = Producers::getAdapter([$key => $value]);
        
        $val2val = $data->stream()->onError(OnError::abort())->map($mapper)->first();
        self::assertSame($key, $val2val->key());
        self::assertStringIsShuffled($value, $val2val->value());
        
        $val2key = $data->stream()->onError(OnError::abort())->mapKey($mapper)->first();
        self::assertStringIsShuffled($value, $val2key->key());
        self::assertSame($value, $val2key->value());
        
        $key2key = $data->stream()->onError(OnError::abort())->key($mapper)->first();
        self::assertStringIsShuffled($key, $key2key->key());
        self::assertSame($value, $key2key->value());
        
        $key2val = $data->stream()->onError(OnError::abort())->keyToValue($mapper)->first() ;
        self::assertSame($key, $key2val->key());
        self::assertStringIsShuffled($key, $key2val->value());
    }
    
    private static function assertStringIsShuffled(string $expected, string $actual): void
    {
        self::assertNotSame($expected, $actual);
        
        $str1 = \str_split($expected);
        \sort($str1);
        
        $str2 = \str_split($actual);
        \sort($str2);
        
        self::assertSame($str1, $str2);
    }
    
    public function test_stream_mapper_arrayReverse(): void
    {
        $mapper = Mappers::arrayReverse();
        $key = ['foo' => 1, 'bar' => 2];
        $value = ['ala' => 3, 'ola' => 4];
        $data = Producers::combinedFrom([$key], [$value]);
        
        $expectedKey = ['bar' => 2, 'foo' => 1];
        $expectedValue = ['ola' => 4, 'ala' => 3];
        
        $val2val = [[$key, $expectedValue]];
        $val2key = [[$expectedValue, $value]];
        $key2key = [[$expectedKey, $value]];
        $key2val = [[$key, $expectedKey]];
        
        $this->examineMapperVariation2($data, $mapper, $val2val, $val2key, $key2key, $key2val);
    }
    
    public function test_stream_mapper_arrayShuffle(): void
    {
        $mapper = Mappers::arrayShuffle();
        $key = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12];
        $value = ['q', 'w', 'e', 'r', 't', 'y', 'u', 'i', 'o', 'p', 'a', 's'];
        $data = Producers::combinedFrom([$key], [$value]);
        
        $val2val = $data->stream()->map($mapper)->makeTuple()->first()->get();
        self::assertSame($key, $val2val[0]);
        self::assertArrayIsShuffled($value, $val2val[1]);
        
        $val2key = $data->stream()->mapKey($mapper)->makeTuple()->first()->get();
        self::assertArrayIsShuffled($value, $val2key[0]);
        self::assertSame($value, $val2key[1]);
        
        $key2key = $data->stream()->key($mapper)->makeTuple()->first()->get();
        self::assertArrayIsShuffled($key, $key2key[0]);
        self::assertSame($value, $key2key[1]);
        
        $key2val = $data->stream()->keyToValue($mapper)->makeTuple()->first()->get();
        self::assertSame($key, $key2val[0]);
        self::assertArrayIsShuffled($key, $key2val[1]);
    }
    
    public function test_stream_mapper_arrayShuffle_alternative(): void
    {
        $mapper = Mappers::arrayShuffle();
        $key = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12];
        $value = ['q', 'w', 'e', 'r', 't', 'y', 'u', 'i', 'o', 'p', 'a', 's'];
        $data = Producers::combinedFrom([$key], [$value]);
        
        $val2val = $data->stream()->onError(OnError::abort())->map($mapper)->makeTuple()->first()->get();
        self::assertSame($key, $val2val[0]);
        self::assertArrayIsShuffled($value, $val2val[1]);
        
        $val2key = $data->stream()->onError(OnError::abort())->mapKey($mapper)->makeTuple()->first()->get();
        self::assertArrayIsShuffled($value, $val2key[0]);
        self::assertSame($value, $val2key[1]);
        
        $key2key = $data->stream()->onError(OnError::abort())->key($mapper)->makeTuple()->first()->get();
        self::assertArrayIsShuffled($key, $key2key[0]);
        self::assertSame($value, $key2key[1]);
        
        $key2val = $data->stream()->onError(OnError::abort())->keyToValue($mapper)->makeTuple()->first()->get();
        self::assertSame($key, $key2val[0]);
        self::assertArrayIsShuffled($key, $key2val[1]);
    }
    
    private static function assertArrayIsShuffled(array $expected, array $actual): void
    {
        self::assertNotSame($expected, $actual);
        
        \ksort($actual);
        self::assertSame($expected, $actual);
    }
    
    private function examineMapperVariation1(
        Producer $data, Mapper $mapper, array $val2val, array $val2key, array $key2key, array $key2val
    ): void
    {
        //key: normal, value: normal, result: normal
        
        self::assertSame($val2val, $data->stream()->map($mapper)->toArrayAssoc());
        self::assertSame($val2val, $data->stream()->onError(OnError::abort())->map($mapper)->toArrayAssoc());

        self::assertSame($key2val, $data->stream()->keyToValue($mapper)->toArrayAssoc());
        self::assertSame($key2val, $data->stream()->onError(OnError::abort())->keyToValue($mapper)->toArrayAssoc());

        self::assertSame($val2key, $data->stream()->mapKey($mapper)->toArrayAssoc());
        self::assertSame($val2key, $data->stream()->onError(OnError::abort())->mapKey($mapper)->toArrayAssoc());

        self::assertSame($key2key, $data->stream()->key($mapper)->toArrayAssoc());
        self::assertSame($key2key, $data->stream()->onError(OnError::abort())->key($mapper)->toArrayAssoc());
    }
    
    private function examineMapperVariation2(
        Producer $data, Mapper $mapper, array $val2val, array $val2key, array $key2key, array $key2val
    ): void
    {
        //key: normal, value: normal, result: special
        //key: special, value: special, result: normal
        //key: special, value: special, result: special
        
        self::assertSame($val2val, $data->stream()->map($mapper)->makeTuple()->toArray());
        self::assertSame($val2val, $data->stream()->onError(OnError::abort())->map($mapper)->makeTuple()->toArray());

        self::assertSame($key2val, $data->stream()->keyToValue($mapper)->makeTuple()->toArray());
        self::assertSame($key2val, $data->stream()->onError(OnError::abort())->keyToValue($mapper)->makeTuple()->toArray());

        self::assertSame($val2key, $data->stream()->mapKey($mapper)->makeTuple()->toArray());
        self::assertSame($val2key, $data->stream()->onError(OnError::abort())->mapKey($mapper)->makeTuple()->toArray());

        self::assertSame($key2key, $data->stream()->key($mapper)->makeTuple()->toArray());
        self::assertSame($key2key, $data->stream()->onError(OnError::abort())->key($mapper)->makeTuple()->toArray());
    }
    
    private function examineMapperVariation3(
        Producer $data, Mapper $mapper, array $val2val, array $val2key, array $key2key, array $key2val
    ): void
    {
        //key: normal, value: normal, result: special
        //key: special, value: special, result: normal
        //key: special, value: special, result: special
        
        self::assertEquals($val2val, $data->stream()->map($mapper)->makeTuple()->toArray());
        self::assertEquals($val2val, $data->stream()->onError(OnError::abort())->map($mapper)->makeTuple()->toArray());

        self::assertEquals($key2val, $data->stream()->keyToValue($mapper)->makeTuple()->toArray());
        self::assertEquals($key2val, $data->stream()->onError(OnError::abort())->keyToValue($mapper)->makeTuple()->toArray());

        self::assertEquals($val2key, $data->stream()->mapKey($mapper)->makeTuple()->toArray());
        self::assertEquals($val2key, $data->stream()->onError(OnError::abort())->mapKey($mapper)->makeTuple()->toArray());

        self::assertEquals($key2key, $data->stream()->key($mapper)->makeTuple()->toArray());
        self::assertEquals($key2key, $data->stream()->onError(OnError::abort())->key($mapper)->makeTuple()->toArray());
    }
    
    public function test_map_using_iterator(): void
    {
        $data = [1 => 2, 3 => 4, 5 => 6, 7 => 8];
        $iterator = new \ArrayIterator(['foo', 'bar']);
        
        self::assertSame(
            [1 => 'foo', 3 => 'bar', 5 => 6, 7 => 8],
            Stream::from($data)->map($iterator)->toArrayAssoc()
        );
        
        self::assertSame(
            ['foo' => 2, 'bar' => 4, 6 => 6, 8 => 8],
            Stream::from($data)->mapKey($iterator)->toArrayAssoc()
        );
        
        self::assertSame(
            ['foo' => 2, 'bar' => 4, 5 => 6, 7 => 8],
            Stream::from($data)->key($iterator)->toArrayAssoc()
        );
        
        self::assertSame(
            [1 => 'foo', 3 => 'bar', 5 => 5, 7 => 7],
            Stream::from($data)->keyToValue($iterator)->toArrayAssoc()
        );
    }
    
    public function test_map_using_empty_iterator(): void
    {
        self::assertSame([1, 2, 3], Stream::from([1, 2, 3])->map(new \ArrayIterator([]))->toArrayAssoc());
    }
    
    public function test_keyToValue_with_Key_mapper(): void
    {
        $this->performTest206(false);
    }
    
    public function test_keyToValue_with_Key_mapper_alternative(): void
    {
        $this->performTest206(true);
    }
    
    private function performTest206(bool $alternative): void
    {
        $stream = Stream::from(['a' => 1, 'b' => 2])->keyToValue(Mappers::key());
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame(['a' => 'a', 'b' => 'b'], $stream->toArrayAssoc());
    }
    
    public function test_slice_arrays_values(): void
    {
        $this->performTest207(false);
    }
    
    public function test_slice_arrays_values_alternative(): void
    {
        $this->performTest207(true);
    }
    
    private function performTest207(bool $alternative): void
    {
        $data = [[1, 2, 3, 4, 5, 6, 7, 8, 9]];
        
        $stream = Stream::from($data)
            ->map(Mappers::limit(8)) //0 => 1, 2, 3, 4, 5, 6, 7, 8
            ->map(Mappers::skip(1))  //1 => 2, 3, 4, 5, 6, 7, 8
            ->map(Mappers::limit(6)) //1 => 2, 3, 4, 5, 6, 7
            ->map(Mappers::skip(2))  //3 => 4, 5, 6, 7
            ->map(Mappers::limit(3)) //3 => 4, 5, 6
            ->map(Mappers::skip(1)); //4 => 5, 6
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([[4 => 5, 6]], $stream->toArray());
    }
    
    public function test_slice_arrays_values_reindex_1(): void
    {
        $this->performTest208(false);
    }

    public function test_slice_arrays_values_reindex_1_alternative(): void
    {
        $this->performTest208(true);
    }

    private function performTest208(bool $alternative): void
    {
        $data = [[1, 2, 3, 4, 5, 6, 7, 8, 9]];
        
        $stream = Stream::from($data)
            ->map(Mappers::limit(8, true)) //0 => 1, 2, 3, 4, 5, 6, 7, 8
            ->map(Mappers::skip(1))  //1 => 2, 3, 4, 5, 6, 7, 8
            ->map(Mappers::limit(6)) //1 => 2, 3, 4, 5, 6, 7
            ->map(Mappers::skip(2))  //3 => 4, 5, 6, 7
            ->map(Mappers::limit(3)) //3 => 4, 5, 6
            ->map(Mappers::skip(1)); //4 => 5, 6
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([[4 => 5, 6]], $stream->toArray());
    }
    
    public function test_slice_arrays_values_reindex_2(): void
    {
        $this->performTest209(false);
    }

    public function test_slice_arrays_values_reindex_2_alternative(): void
    {
        $this->performTest209(true);
    }

    private function performTest209(bool $alternative): void
    {
        $data = [[1, 2, 3, 4, 5, 6, 7, 8, 9]];
        
        $stream = Stream::from($data)
            ->map(Mappers::limit(8)) //0 => 1, 2, 3, 4, 5, 6, 7, 8
            ->map(Mappers::skip(1, true))  //0 => 2, 3, 4, 5, 6, 7, 8
            ->map(Mappers::limit(6)) //0 => 2, 3, 4, 5, 6, 7
            ->map(Mappers::skip(2))  //2 => 4, 5, 6, 7
            ->map(Mappers::limit(3)) //2 => 4, 5, 6
            ->map(Mappers::skip(1)); //3 => 5, 6
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([[3 => 5, 6]], $stream->toArray());
    }
    
    public function test_slice_arrays_values_reindex_3(): void
    {
        $this->performTest210(false);
    }

    public function test_slice_arrays_values_reindex_3_alternative(): void
    {
        $this->performTest210(true);
    }

    private function performTest210(bool $alternative): void
    {
        $data = [[1, 2, 3, 4, 5, 6, 7, 8, 9]];
        
        $stream = Stream::from($data)
            ->map(Mappers::limit(8)) //0 => 1, 2, 3, 4, 5, 6, 7, 8
            ->map(Mappers::skip(1))  //1 => 2, 3, 4, 5, 6, 7, 8
            ->map(Mappers::limit(6, true)) //0 => 2, 3, 4, 5, 6, 7
            ->map(Mappers::skip(2))  //2 => 4, 5, 6, 7
            ->map(Mappers::limit(3)) //2 => 4, 5, 6
            ->map(Mappers::skip(1)); //3 => 5, 6
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([[3 => 5, 6]], $stream->toArray());
    }
    
    public function test_slice_arrays_values_reindex_4(): void
    {
        $this->performTest211(false);
    }

    public function test_slice_arrays_values_reindex_4_alternative(): void
    {
        $this->performTest211(true);
    }

    private function performTest211(bool $alternative): void
    {
        $data = [[1, 2, 3, 4, 5, 6, 7, 8, 9]];
        
        $stream = Stream::from($data)
            ->map(Mappers::limit(8)) //0 => 1, 2, 3, 4, 5, 6, 7, 8
            ->map(Mappers::skip(1))  //1 => 2, 3, 4, 5, 6, 7, 8
            ->map(Mappers::limit(6)) //1 => 2, 3, 4, 5, 6, 7
            ->map(Mappers::skip(2, true))  //0 => 4, 5, 6, 7
            ->map(Mappers::limit(3)) //0 => 4, 5, 6
            ->map(Mappers::skip(1)); //1 => 5, 6
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([[1 => 5, 6]], $stream->toArray());
    }
    
    public function test_slice_arrays_values_reindex_5(): void
    {
        $this->performTest212(false);
    }

    public function test_slice_arrays_values_reindex_5_alternative(): void
    {
        $this->performTest212(true);
    }

    private function performTest212(bool $alternative): void
    {
        $data = [[1, 2, 3, 4, 5, 6, 7, 8, 9]];
        
        $stream = Stream::from($data)
            ->map(Mappers::limit(8)) //0 => 1, 2, 3, 4, 5, 6, 7, 8
            ->map(Mappers::skip(1))  //1 => 2, 3, 4, 5, 6, 7, 8
            ->map(Mappers::limit(6)) //1 => 2, 3, 4, 5, 6, 7
            ->map(Mappers::skip(2))  //3 => 4, 5, 6, 7
            ->map(Mappers::limit(3, true)) //0 => 4, 5, 6
            ->map(Mappers::skip(1)); //1 => 5, 6
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([[1 => 5, 6]], $stream->toArray());
    }
    
    public function test_slice_arrays_values_reindex_6(): void
    {
        $this->performTest213(false);
    }

    public function test_slice_arrays_values_reindex_6_alternative(): void
    {
        $this->performTest213(true);
    }

    private function performTest213(bool $alternative): void
    {
        $data = [[1, 2, 3, 4, 5, 6, 7, 8, 9]];
        
        $stream = Stream::from($data)
            ->map(Mappers::limit(8)) //0 => 1, 2, 3, 4, 5, 6, 7, 8
            ->map(Mappers::skip(1))  //1 => 2, 3, 4, 5, 6, 7, 8
            ->map(Mappers::limit(6)) //1 => 2, 3, 4, 5, 6, 7
            ->map(Mappers::skip(2))  //3 => 4, 5, 6, 7
            ->map(Mappers::limit(3)) //3 => 4, 5, 6
            ->map(Mappers::skip(1, true)); //0 => 5, 6
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([[0 => 5, 6]], $stream->toArray());
    }
    
    public function test_flip_copyKeyToValue(): void
    {
        $this->performTest214(false);
    }
    
    public function test_flip_copyKeyToValue_alternative(): void
    {
        $this->performTest214(true);
    }
    
    public function performTest214(bool $alternative): void
    {
        $stream = Stream::from(['a' => 1, 'b' => 2])->flip()->copyKeyToValue();
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([1 => 1, 2 => 2], $stream->toArrayAssoc());
    }
    
    public function test_flip_copyValueToKey(): void
    {
        $this->performTest215(false);
    }
    
    public function test_flip_copyValueToKey_alternative(): void
    {
        $this->performTest215(true);
    }
    
    public function performTest215(bool $alternative): void
    {
        $stream = Stream::from(['a' => 1, 'b' => 2])->flip()->copyValueToKey();
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame(['a' => 'a', 'b' => 'b'], $stream->toArrayAssoc());
    }
    
    public function test_uniqueLast_value(): void
    {
        $this->performTest216(false);
    }
    
    public function test_uniqueLast_value_alternative(): void
    {
        $this->performTest216(true);
    }
    
    private function performTest216(bool $alternative): void
    {
        $stream = Stream::from([1, '2', 3, '4', 5, '1', 2, '3', 4, '5', 1, '2', 3, '4', 5])->uniqueLast();
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([5 => '1', 2, '3', 4, '5', 1, '2', 3, '4', 5,], $stream->toArrayAssoc());
        
        $stream->destroy();
    }
    
    public function test_uniqueLast_key(): void
    {
        $this->performTest217(false);
    }
    
    public function test_uniqueLast_key_alternative(): void
    {
        $this->performTest217(true);
    }
    
    private function performTest217(bool $alternative): void
    {
        $producer = Producers::combinedFrom(
            [1, '2', 3, '4', 5, '1', 2, '3', 4, '5', 1, '2', 3, '4', 5],
            Producers::sequentialInt()
        );
        
        $stream = $producer->stream()->uniqueLast(Compare::keys())->makeTuple();
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame(
            [['1', 6], [2, 7], ['3', 8], [4, 9], ['5', 10], [1, 11], ['2', 12], [3, 13], ['4', 14], [5, 15]],
            $stream->toArrayAssoc()
        );
        
        $stream->destroy();
    }
    
    public function test_uniqueLast_empty(): void
    {
        $this->performTest218(false);
    }
    
    public function test_uniqueLast_empty_alternative(): void
    {
        $this->performTest218(true);
    }
    
    private function performTest218(bool $alternative): void
    {
        $stream = Stream::empty()->uniqueLast();
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertEmpty($stream->toArrayAssoc());
        
        $stream->destroy();
    }
    
    public function test_map_arrayReverse_map_reindexKeys_default(): void
    {
        $this->performTest228(false);
    }
    
    public function test_map_arrayReverse_map_reindexKeys_default_alternative(): void
    {
        $this->performTest228(true);
    }
    
    private function performTest228(bool $alternative): void
    {
        $stream = Stream::from([['a' => 1, 'b' => 2], ['c' => 3, 'd' => 4]])
            ->map(Mappers::arrayReverse())
            ->map(Mappers::reindexKeys());
        
        if ($alternative) {
            $stream->onError(OnError::abort());
        }
        
        self::assertSame([[2, 1], [4, 3]], $stream->toArrayAssoc());
    }
    
    public function test_map_Shuffle_on_non_shuffleable_values_do_nothing_to_them(): void
    {
        $data = [1 => 'a', 'b' => 2, 3 => 3, 'c' => 'c'];
        self::assertSame($data, Stream::from($data)->map(Mappers::shuffle())->key(Mappers::shuffle())->toArrayAssoc());
    }
    
    public function test_stack_filter_and_omitReps(): void
    {
        $filter = Filters::number()->between(2, 6);
        $data = [1, 5, 3, 3, 7, 6, 2, 2, 4, 3, 8, 8, 5, 4];
        $expected = [1 => 5, 2 => 3, 5 => 6, 6 => 2, 8 => 4, 9 => 3, 12 => 5, 13 => 4];
        
        //filter  : 1=>5, 2=>3, 3=>3, 5=>6, 6=>2, 7=>2, 8=>4, 9=>3, 12=>5, 13=>4
        //omitReps: 1=>5, 2=>3, 5=>6, 6=>2, 8=>4, 9=>3, 12=>5, 13=>4
        self::assertSame($expected, Stream::from($data)->filter($filter)->omitReps()->toArrayAssoc());
        
        //omitReps: 0=>1, 1=>5, 2=>3, 4=>7, 5=>6, 6=>2, 8=>4, 9=>3, 10=>8, 12=>5, 13=>4
        //filter:   1=>5, 2=>3, 5=>6, 6=>2, 8=>4, 9=>3, 12=>5, 13=>4
        self::assertSame($expected, Stream::from($data)->omitReps()->filter($filter)->toArrayAssoc());
    }
    
    public function test_stack_filter_and_unique(): void
    {
        $filter = Filters::number()->between(2, 6);
        $data = [1, 5, 3, 3, 7, 6, 2, 2, 4, 3, 8, 8, 5, 4];
        $expected = [1 => 5, 2 => 3, 5 => 6, 6 => 2, 8 => 4];
        
        //filter: 1=>5, 2=>3, 3=>3, 5=>6, 6=>2, 7=>2, 8=>4, 9=>3, 12=>5, 13=>4
        //unique: 1=>5, 2=>3, 5=>6, 6=>2, 8=>4
        self::assertSame($expected, Stream::from($data)->filter($filter)->unique()->toArrayAssoc());
        
        //unique: 0=>1, 1=>5, 2=>3, 4=>7, 5=>6, 6=>2, 8=>4, 10=>8
        //filter: 1=>5, 2=>3, 5=>6, 6=>2, 8=>4
        self::assertSame($expected, Stream::from($data)->unique()->filter($filter)->toArrayAssoc());
    }
    
    public function test_stack_filter_and_uniqueLast(): void
    {
        $filter = Filters::number()->between(2, 6);
        $data = [1, 5, 3, 3, 7, 6, 2, 2, 4, 3, 8, 8, 5, 4];
        $expected = [5 => 6, 7 => 2, 9 => 3, 12 => 5, 13 => 4];
        
        //filter    : 1=>5, 2=>3, 3=>3, 5=>6, 6=>2, 7=>2, 8=>4, 9=>3, 12=>5, 13=>4
        //uniqueLast: 5=>6, 7=>2, 9=>3, 12=>5, 13=>4
        self::assertSame($expected, Stream::from($data)->filter($filter)->uniqueLast()->toArrayAssoc());
        
        //uniqueLast: 0=>1, 4=>7, 5=>6, 7=>2, 9=>3, 11=>8, 12=>5, 13=>4
        //filter    : 5=>6, 7=>2, 9=>3, 12=>5, 13=>4
        self::assertSame($expected, Stream::from($data)->uniqueLast()->filter($filter)->toArrayAssoc());
    }
    
    public function test_stack_omitReps_and_uniqueLast(): void
    {
        //0=>1, 1=>5, 2=>3, 3=>3, 4=>7, 5=>6, 6=>2, 7=>2, 8=>4, 9=>3, 10=>8, 11=>8, 12=>5, 13=>4
        $data = [1, 5, 3, 3, 7, 6, 2, 2, 4, 3, 8, 8, 5, 4];
        
        //omitReps  : 0=>1, 1=>5, 2=>3, 4=>7, 5=>6, 6=>2, 8=>4, 9=>3, 10=>8, 12=>5, 13=>4
        //uniqueLast: 0=>1, 4=>7, 5=>6, 6=>2, 9=>3, 10=>8, 12=>5, 13=>4
        self::assertSame(
            [0 => 1, 4 => 7, 5 => 6, 6 => 2, 9 => 3, 10 => 8, 12 => 5, 13 => 4],
            Stream::from($data)->omitReps()->uniqueLast()->toArrayAssoc()
        );
        
        //uniqueLast: 0=>1, 4=>7, 5=>6, 7=>2, 9=>3, 11=>8, 12=>5, 13=>4
        //omitReps  : 0=>1, 4=>7, 5=>6, 7=>2, 9=>3, 11=>8, 12=>5, 13=>4
        self::assertSame(
            [0 => 1, 4 => 7, 5 => 6, 7 => 2, 9 => 3, 11 => 8, 12 => 5, 13 => 4],
            Stream::from($data)->uniqueLast()->omitReps()->toArrayAssoc()
        );
    }
}