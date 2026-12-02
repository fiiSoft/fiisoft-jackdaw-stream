<?php declare(strict_types=1);

namespace FiiSoft\Test\Jackdaw;

use FiiSoft\Jackdaw\Discriminator\Discriminators;
use FiiSoft\Jackdaw\Exception\InvalidParamException;
use FiiSoft\Jackdaw\Exception\UnsupportedValueException;
use FiiSoft\Jackdaw\Filter\Filters;
use FiiSoft\Jackdaw\Internal\Check;
use FiiSoft\Jackdaw\Mapper\Adapter\ReducerAdapter;
use FiiSoft\Jackdaw\Mapper\Cast\ToBool;
use FiiSoft\Jackdaw\Mapper\Cast\ToFloat;
use FiiSoft\Jackdaw\Mapper\Cast\ToInt;
use FiiSoft\Jackdaw\Mapper\Cast\ToString;
use FiiSoft\Jackdaw\Mapper\Cast\ToTime;
use FiiSoft\Jackdaw\Mapper\Concat;
use FiiSoft\Jackdaw\Mapper\Exception\MapperExceptionFactory;
use FiiSoft\Jackdaw\Mapper\Internal\ChainOfMappers;
use FiiSoft\Jackdaw\Mapper\Internal\OperatingMode;
use FiiSoft\Jackdaw\Mapper\JsonDecode;
use FiiSoft\Jackdaw\Mapper\JsonEncode;
use FiiSoft\Jackdaw\Mapper\Mapper;
use FiiSoft\Jackdaw\Mapper\MapperMode;
use FiiSoft\Jackdaw\Mapper\MapperReady;
use FiiSoft\Jackdaw\Mapper\Mappers;
use FiiSoft\Jackdaw\Mapper\ReindexKeys\ReindexKeysSimple;
use FiiSoft\Jackdaw\Mapper\ReverseArray;
use FiiSoft\Jackdaw\Mapper\ReverseString;
use FiiSoft\Jackdaw\Mapper\ShuffleArray;
use FiiSoft\Jackdaw\Mapper\ShuffleString;
use FiiSoft\Jackdaw\Mapper\Split;
use FiiSoft\Jackdaw\Mapper\Trim;
use FiiSoft\Jackdaw\Memo\Memo;
use FiiSoft\Jackdaw\Reducer\Reducers;
use FiiSoft\Jackdaw\Stream;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MappersTest extends TestCase
{
    /**
     * @dataProvider getDataForTestExtractThrowsExceptionOnInvalidParam
     */
    #[DataProvider('getDataForTestExtractThrowsExceptionOnInvalidParam')]
    public function test_Extract_throws_exception_on_invalid_param($fields): void
    {
        $this->expectExceptionObject(InvalidParamException::byName('field'));
        
        Mappers::extract($fields);
    }
    
    public function test_Split_throws_exception_when_separator_is_invalid(): void
    {
        $this->expectExceptionObject(InvalidParamException::byName('separator'));
        
        Mappers::split('');
    }
    
    public static function getDataForTestExtractThrowsExceptionOnInvalidParam(): \Generator
    {
        $fields = [
            [],
            '',
            true,
            [''],
            [[]],
            [false],
        ];
    
        foreach ($fields as $field) {
            yield [$field];
        }
    }
    
    public function test_GenericMapper_throws_exception_when_callable_does_not_accept_required_num_of_arguments(): void
    {
        $this->expectExceptionObject(MapperExceptionFactory::invalidParamMapper(3));
        
        Mappers::getAdapter(static fn($a, $b, $c): bool => true)->map('a');
    }
    
    public function test_GenericMapper_can_call_callable_without_arguments(): void
    {
        self::assertSame('foo', Mappers::getAdapter(static fn(): string => 'foo')->map('bar'));
    }
    
    public function test_GenericMapper_can_call_callable_without_arguments_when_iterate_stream(): void
    {
        $mapper = Mappers::getAdapter(static fn(): string => 'foo');
        
        $result = [];
        foreach ($mapper->buildStream([1, 2, 3]) as $key => $value) {
            $result[$key] = $value;
        }
        
        self::assertSame(['foo', 'foo', 'foo'], $result);
    }
    
    public function test_JsonDecode(): void
    {
        self::assertSame([['a' => 1, 'b' => 2]], Mappers::jsonDecode()->map('[{"a":1,"b":2}]'));
    }
    
    public function test_JsonEncode(): void
    {
        self::assertSame('[{"a":1,"b":2}]', Mappers::jsonEncode()->map([['a' => 1, 'b' => 2]]));
    }
    
    public function test_JsonEncode_can_iterate_stream(): void
    {
        $data = [
            ['a' => 1, 'b' => 2],
            ['c' => 3, 'd' => 4],
        ];
        
        $result = [];
        foreach (Mappers::jsonEncode()->buildStream($data) as $key => $value) {
            $result[$key] = $value;
        }
        
        self::assertSame(['{"a":1,"b":2}', '{"c":3,"d":4}'], $result);
    }
    
    public function test_JsonDecode_can_iterate_stream(): void
    {
        $data = ['{"a":1,"b":2}', '{"c":3,"d":4}'];
        
        $result = [];
        foreach (Mappers::jsonDecode()->buildStream($data) as $key => $value) {
            $result[$key] = $value;
        }
        
        self::assertSame([
            ['a' => 1, 'b' => 2],
            ['c' => 3, 'd' => 4],
        ], $result);
    }
    
    public function test_ToTime_can_map_simple_value_and_also_fields_in_arrays(): void
    {
        self::assertEquals(
            new \DateTimeImmutable('1999-05-25 06:30:00'),
            Mappers::toTime()->map('1999-05-25 06:30:00')
        );
        
        self::assertEquals(
            ['field' => new \DateTimeImmutable('2050-12-10')],
            Mappers::toTime(['field'])->map(['field' => '2050-12-10'])
        );
    }
    
    /**
     * @dataProvider getDataForTestToTimeThrowsExceptionWhenCannotMapValue
     */
    #[DataProvider('getDataForTestToTimeThrowsExceptionWhenCannotMapValue')]
    public function test_ToTime_throws_exception_when_cannot_map_value($wrongArg): void
    {
        $this->expectExceptionObject(MapperExceptionFactory::cannotCreateTimeObjectFrom($wrongArg));
        
        Mappers::toTime()->map($wrongArg);
    }
    
    public static function getDataForTestToTimeThrowsExceptionWhenCannotMapValue(): array
    {
        return [
            [''],
            [null],
            [false],
            [15.0],
            [['foo']],
            [new \stdClass()],
        ];
    }
    
    public function test_ToTime_throws_exception_when_cannot_map_string_of_unknown_format(): void
    {
        $this->expectExceptionObject(MapperExceptionFactory::cannotCreateTimeObjectFromString('2020-05-05', 'd.m.Y'));
        
        Mappers::toTime(null, 'd.m.Y')->map('2020-05-05');
    }
    
    public function test_ToTime_fields_throws_exception_when_param_fields_is_empty(): void
    {
        $fields = [];
        
        $this->expectExceptionObject(InvalidParamException::describe('fields', $fields));
        
        ToTime::create([]);
    }
    
    public function test_ToString_can_map_simple_value_and_also_fields_in_arrays(): void
    {
        self::assertSame('15', Mappers::toString()->map(15));
        self::assertSame(['field' => '5'], Mappers::toString(['field'])->map(['field' => 5]));
    }
    
    public function test_ToBool_can_map_simple_value_and_also_fields_in_arrays(): void
    {
        self::assertTrue(Mappers::toBool()->map(15));
        self::assertSame(['field' => true], Mappers::toBool(['field'])->map(['field' => 5]));
    }
    
    public function test_ToFloat(): void
    {
        self::assertSame(15.45, Mappers::toFloat()->map('15.45'));
    }
    
    public function test_FormatTime_throws_exception_when_param_format_is_empty(): void
    {
        $this->expectExceptionObject(InvalidParamException::byName('format'));
        
        Mappers::formatTime('');
    }
    
    public function test_FormatTime_throws_exception_when_value_is_not_proper_object(): void
    {
        $this->expectExceptionObject(UnsupportedValueException::cannotCastNonTimeObjectToString('foo'));
        
        Mappers::formatTime()->map('foo');
    }
    
    public function test_FormatTime_throws_exception_when_key_is_not_proper_object(): void
    {
        $this->expectExceptionObject(UnsupportedValueException::cannotCastNonTimeObjectToString('foo'));
        
        Mappers::formatTime()->mapKey('foo');
    }
    
    public function test_FormatTime_can_map_DateTimeInterface_into_string(): void
    {
        $dt = new \DateTimeImmutable('2000-03-10');
        
        self::assertSame('2000-03-10 00:00:00', Mappers::formatTime()->map($dt));
        self::assertSame('2000-03-10', Mappers::formatTime('Y-m-d')->map($dt));
        self::assertSame('Fri', Mappers::formatTime('D')->map($dt));
    }
    
    public function test_Remove_throws_exception_on_invalid_param(): void
    {
        $this->expectExceptionObject(InvalidParamException::byName('fields'));
        
        Mappers::remove([]);
    }
    
    public function test_Remove_from_array(): void
    {
        $mapper = Mappers::remove('id');
        
        self::assertSame(['name' => 'Joe'], $mapper->map(['id' => 1, 'name' => 'Joe']));
    }
    
    public function test_Remove_from_Traversable_map(): void
    {
        $mapper = Mappers::remove('id');
        
        $value = new \ArrayObject(['id' => 1, 'name' => 'Joe']);
        
        self::assertEquals(new \ArrayObject(['name' => 'Joe']), $mapper->map($value));
    }
    
    public function test_Remove_from_Traversable_key(): void
    {
        $mapper = Mappers::remove('id');
        
        $value = new \ArrayObject(['id' => 1, 'name' => 'Joe']);
        
        self::assertEquals(new \ArrayObject(['name' => 'Joe']), $mapper->mapKey($value));
    }
    
    public function test_Remove_from_Traversable_in_iterable_stream(): void
    {
        $item = new \ArrayObject(['id' => 1, 'name' => 'Joe']);
        
        $result = [];
        foreach (Mappers::remove('id')->buildStream([$item]) as $key => $value) {
            $result[$key] = $value;
        }
        
        self::assertEquals([new \ArrayObject(['name' => 'Joe'])], $result);
    }
    
    public function test_Remove_map_throws_exception_on_invalid_argument(): void
    {
        $this->expectExceptionObject(MapperExceptionFactory::cannotRemoveFieldFrom(new \stdClass()));
        
        Mappers::remove('id')->map(new \stdClass());
    }
    
    public function test_Remove_key_throws_exception_on_invalid_argument(): void
    {
        $this->expectExceptionObject(MapperExceptionFactory::cannotRemoveFieldFrom(new \stdClass()));
        
        Mappers::remove('id')->mapKey(new \stdClass());
    }
    
    public function test_Remove_throws_exception_on_invalid_argument_when_iterate_over_stream(): void
    {
        $this->expectExceptionObject(MapperExceptionFactory::cannotRemoveFieldFrom(new \stdClass()));
        
        foreach (Mappers::remove('id')->buildStream([new \stdClass()]) as $_) {
            //noop
        }
    }
    
    public function test_Reverse_map_can_handle_array(): void
    {
        self::assertSame([3 => 'd', 2 => 'c', 1 => 'b', 0 => 'a'], Mappers::reverse()->map(['a', 'b', 'c', 'd']));
    }
    
    public function test_Reverse_key_can_handle_array(): void
    {
        self::assertSame([3 => 'd', 2 => 'c', 1 => 'b', 0 => 'a'], Mappers::reverse()->mapKey(['a', 'b', 'c', 'd']));
    }
    
    public function test_Reverse_can_handle_string(): void
    {
        self::assertSame('dcba', Mappers::reverse()->map('abcd'));
    }
    
    public function test_Reverse_map_throws_exception_on_invalid_argument(): void
    {
        $this->expectExceptionObject(MapperExceptionFactory::unableToReverse(15));
        
        Mappers::reverse()->map(15);
    }
    
    public function test_Reverse_key_throws_exception_on_invalid_argument(): void
    {
        $this->expectExceptionObject(MapperExceptionFactory::unableToReverse(15));
        
        Mappers::reverse()->mapKey(15);
    }
    
    public function test_ToInt(): void
    {
        self::assertSame(16, Mappers::toInt()->map('16'));
    }
    
    public function test_ToInt_throws_exception_on_invalid_param(): void
    {
        $this->expectExceptionObject(InvalidParamException::byName('fields'));
        
        Mappers::toInt([]);
    }
    
    public function test_ToInt_with_many_fields(): void
    {
        $actual = Mappers::toInt(['id', 'pid'])->map(['id' => '1', 'pid' => '3', 'other' => 'str']);
        
        self::assertSame(['id' => 1, 'pid' => 3, 'other' => 'str'], $actual);
    }
    
    public function test_ToFloat_throws_exception_on_invalid_param(): void
    {
        $this->expectExceptionObject(InvalidParamException::byName('fields'));
        
        Mappers::toFloat([]);
    }
    
    public function test_ToFloat_with_many_fields(): void
    {
        $actual = Mappers::toFloat(['val1', 'val2'])->map(['val1' => '10', 'val2' => '3.5', 'other' => 'str']);
        
        self::assertSame(['val1' => 10.0, 'val2' => 3.5, 'other' => 'str'], $actual);
    }
    
    public function test_ToFloat_with_many_fields_iterate_stream(): void
    {
        $mapper = Mappers::toFloat(['val1', 'val2'])->buildStream([
            ['val1' => '10', 'val2' => '3.5', 'other' => 'foo'],
            ['val1' => '3', 'val2' => '8.9', 'other' => 'bar'],
        ]);
        
        $result = [];
        foreach ($mapper as $key => $value) {
            $result[$key] = $value;
        }
        
        self::assertSame([
            ['val1' => 10.0, 'val2' => 3.5, 'other' => 'foo'],
            ['val1' => 3.0, 'val2' => 8.9, 'other' => 'bar'],
        ], $result);
    }
    
    public function test_Append(): void
    {
        self::assertSame(['z' => 2, 'a' => 15], Mappers::append('a', 15)->map(2, 'z'));
    }
    
    public function test_Append_replaces_existing_key(): void
    {
        self::assertSame(['a' => 15], Mappers::append('a', 15)->map(2, 'a'));
    }
    
    public function test_Append_can_reduce_array_to_single_field(): void
    {
        self::assertSame([1, 2, 3, 'sum' => 6], Mappers::append('sum', Reducers::sum())->map([1, 2, 3]));
    }
    
    public function test_Simple(): void
    {
        self::assertSame('g', Mappers::simple('g')->map(5, 'a'));
    }
    
    public function test_Simple_iterable_stream(): void
    {
        $result = [];
        foreach (Mappers::simple('foo')->buildStream([6, 'a', true]) as $key => $value) {
            $result[$key] = $value;
        }
        
        self::assertSame(['foo', 'foo', 'foo'], $result);
    }
    
    public function test_MoveTo_creates_array_with_key_from_value(): void
    {
        $mapper = Mappers::moveTo('key');
        
        self::assertSame(['key' => 15], $mapper->map(15));
        self::assertSame(['key' => [2, 3]], $mapper->map([2, 3]));
    }
    
    public function test_MoveTo_creates_array_with_value_and_key_moved_to_fields(): void
    {
        $mapper = Mappers::moveTo('value', 'key');
        
        self::assertSame(['key' => 4, 'value' => 'foo'], $mapper->map('foo', 4));
    }
    
    public function test_MoveTo_throws_exception_when_param_field_is_invalid(): void
    {
        $this->expectExceptionObject(InvalidParamException::byName('field'));
        
        Mappers::moveTo('');
    }
    
    public function test_MoveTo_throws_exception_when_param_key_is_invalid(): void
    {
        $this->expectExceptionObject(InvalidParamException::byName('key'));
    
        Mappers::moveTo('field', '');
    }
    
    public function test_Round(): void
    {
        self::assertSame(5.47, Mappers::round()->map(5.4689));
        self::assertSame(5.47, Mappers::round()->map('5.4689'));
        
        self::assertSame(5.0, Mappers::round()->map(5.0));
        self::assertSame(5.0, Mappers::round()->map('5.0'));
        
        self::assertSame(5, Mappers::round()->map(5));
    }
    
    public function test_Round_can_iterate_stream(): void
    {
        $result = [];
        foreach (Mappers::round()->buildStream([5.4689, 5.0, 5, '5.27']) as $key => $value) {
            $result[$key] = $value;
        }
        
        self::assertSame([5.47, 5.0, 5, 5.27], $result);
    }
    
    public function test_Round_map_throws_exception_when_argument_is_invalid_1(): void
    {
        $value = 'this is not a number';
        $this->expectExceptionObject(MapperExceptionFactory::unableToRoundValue($value));
        
        Mappers::round()->map($value);
    }
    
    public function test_Round_key_throws_exception_when_argument_is_invalid_1(): void
    {
        $value = 'this is not a number';
        $this->expectExceptionObject(MapperExceptionFactory::unableToRoundValue($value));
        
        Mappers::round()->mapKey($value);
    }
    
    public function test_Round_throws_exception_when_argument_is_invalid_2(): void
    {
        $value = 'this is not a number';
        $this->expectExceptionObject(MapperExceptionFactory::unableToRoundValue($value));
        
        foreach (Mappers::round()->buildStream([5, '8', $value, 3.245]) as $_) {
            //noop
        }
    }
    
    public function test_Round_throws_exception_when_argument_is_invalid_3(): void
    {
        $value = 'this is not a number';
        $this->expectExceptionObject(MapperExceptionFactory::unableToRoundValue($value));
        
        $mapper = Mappers::round()->inMode(MapperMode::VALUE_TO_KEY);
        
        foreach ($mapper->buildStream([5, '8', $value, 3.245]) as $_) {
            //noop
        }
    }
    
    public function test_Round_throws_exception_when_argument_is_invalid_4(): void
    {
        $value = 'this is not a number';
        $this->expectExceptionObject(MapperExceptionFactory::unableToRoundValue($value));
        
        Stream::from([5, '8', $value, 3.245])->flip()->keyToValue(Mappers::round())->run();
    }
    
    public function test_Round_throws_exception_when_argument_is_invalid_5(): void
    {
        $value = 'this is not a number';
        $this->expectExceptionObject(MapperExceptionFactory::unableToRoundValue($value));
        
        Stream::from([5, '8', $value, 3.245])->flip()->key(Mappers::round())->run();
    }
    
    public function test_getAdapter_can_create_Mapper_from_various_arguments(): void
    {
        self::assertInstanceOf(ToInt::class, Mappers::getAdapter('intval'));
        self::assertInstanceOf(ToInt::class, Mappers::getAdapter('\intval'));
        
        self::assertInstanceOf(ToString::class, Mappers::getAdapter('strval'));
        self::assertInstanceOf(ToString::class, Mappers::getAdapter('\strval'));
        
        self::assertInstanceOf(ToFloat::class, Mappers::getAdapter('floatval'));
        self::assertInstanceOf(ToFloat::class, Mappers::getAdapter('\floatval'));
        
        self::assertInstanceOf(ToBool::class, Mappers::getAdapter('boolval'));
        self::assertInstanceOf(ToBool::class, Mappers::getAdapter('\boolval'));
        
        self::assertInstanceOf(Concat::class, Mappers::getAdapter('implode'));
        self::assertInstanceOf(Concat::class, Mappers::getAdapter('\implode'));
        
        self::assertInstanceOf(Split::class, Mappers::getAdapter('explode'));
        self::assertInstanceOf(Split::class, Mappers::getAdapter('\explode'));
        
        self::assertInstanceOf(JsonEncode::class, Mappers::getAdapter('json_encode'));
        self::assertInstanceOf(JsonEncode::class, Mappers::getAdapter('\json_encode'));
        
        self::assertInstanceOf(JsonDecode::class, Mappers::getAdapter('json_decode'));
        self::assertInstanceOf(JsonDecode::class, Mappers::getAdapter('\json_decode'));
        
        self::assertInstanceOf(Trim::class, Mappers::getAdapter('trim'));
        self::assertInstanceOf(Trim::class, Mappers::getAdapter('\trim'));
        
        self::assertInstanceOf(ReindexKeysSimple::class, Mappers::getAdapter('array_values'));
        self::assertInstanceOf(ReindexKeysSimple::class, Mappers::getAdapter('\array_values'));
        
        self::assertInstanceOf(ReverseArray::class, Mappers::getAdapter('array_reverse'));
        self::assertInstanceOf(ReverseArray::class, Mappers::getAdapter('\array_reverse'));
        
        self::assertInstanceOf(ReverseString::class, Mappers::getAdapter('strrev'));
        self::assertInstanceOf(ReverseString::class, Mappers::getAdapter('\strrev'));
        
        self::assertInstanceOf(ShuffleArray::class, Mappers::getAdapter('shuffle'));
        self::assertInstanceOf(ShuffleArray::class, Mappers::getAdapter('\shuffle'));
        
        self::assertInstanceOf(ShuffleString::class, Mappers::getAdapter('str_shuffle'));
        self::assertInstanceOf(ShuffleString::class, Mappers::getAdapter('\str_shuffle'));
        
        self::assertInstanceOf(ReducerAdapter::class, Mappers::getAdapter(Reducers::max()));
    }
    
    public function test_MapField_throws_exception_when_param_field_is_invalid(): void
    {
        $this->expectExceptionObject(InvalidParamException::byName('field'));
    
        Mappers::mapField('', Mappers::reverse());
    }
    
    public function test_Complete_replaces_only_null_or_missing_keys(): void
    {
        $mapper = Mappers::complete('name', 'anonymous');
        
        self::assertSame(['id' => 3, 'name' => 'Ole'], $mapper->map(['id' => 3, 'name' => 'Ole']));
        self::assertSame(['id' => 3, 'name' => 'anonymous'], $mapper->map(['id' => 3, 'name' => null]));
        self::assertSame(['id' => 3, 'name' => 'anonymous'], $mapper->map(['id' => 3]));
    }
    
    public function test_Complete_throws_exception_when_param_field_is_invalid(): void
    {
        $this->expectExceptionObject(InvalidParamException::byName('field'));
        
        Mappers::complete('', Mappers::reverse());
    }
    
    public function test_Complete_with_scalar_value(): void
    {
        $expected = [1 => 'string', 'reversed' => 'gnirts'];
        
        self::assertSame($expected, Mappers::complete('reversed', 'strrev')->map('string', 1));
    }
    
    public function test_Complete_can_reduce_array_value_to_single_field(): void
    {
        self::assertSame([1, 2, 3, 'sum' => 6], Mappers::complete('sum', Reducers::sum())->map([1, 2, 3]));
    }
    
    public function test_Append_throws_exception_when_param_field_is_invalid(): void
    {
        $this->expectExceptionObject(InvalidParamException::byName('field'));
        
        Mappers::append('', Mappers::reverse());
    }
    
    public function test_Tokenize_changes_string_to_array(): void
    {
        $result = Mappers::tokenize(' ')->map(' this is   string to  tokenize  by space ');
        
        self::assertSame(['this', 'is', 'string', 'to', 'tokenize', 'by', 'space'], $result);
    }
    
    public function test_Remap_throws_exception_when_param_keys_is_empty(): void
    {
        $this->expectExceptionObject(InvalidParamException::byName('keys'));
        
        Mappers::remap([]);
    }
    
    public function test_Remap_throws_exception_when_param_keys_contains_invalid_key(): void
    {
        $this->expectExceptionObject(InvalidParamException::byName('keys'));
        
        Mappers::remap(['' => 'foo']);
    }
    
    public function test_Remap_throws_exception_when_param_keys_contains_invalid_value(): void
    {
        $this->expectExceptionObject(InvalidParamException::byName('keys'));
        
        Mappers::remap(['foo' => '']);
    }
    
    public function test_Remap_can_merge_with_other_Remap_mapper(): void
    {
        $first = Mappers::remap([2 => 'foo']);
        $second = Mappers::remap(['foo' => 'bar', 1 => 'moo']);
        
        $data = [1 => 'world', 2 => 'hello'];
        $expected = ['moo' => 'world', 'bar' => 'hello'];
        
        self::assertSame($expected, $first->then($second)->map($data));
        
        self::assertTrue($first->mergeWith($second));
        self::assertSame($expected, $first->map($data));
    }
    
    public function test_mappers_cannot_merge_with_incompatible_mappers(): void
    {
        self::assertFalse(Mappers::remap(['foo' => 'bar'])->mergeWith(Mappers::concat()));
        self::assertFalse(Mappers::remove('foo')->mergeWith(Mappers::concat()));
        self::assertFalse(Mappers::round()->mergeWith(Mappers::concat()));
        self::assertFalse(Mappers::trim()->mergeWith(Mappers::concat()));
        self::assertFalse(Mappers::simple('foo')->mergeWith(Mappers::concat()));
        self::assertFalse(Mappers::toBool()->mergeWith(Mappers::concat()));
    }
    
    public function test_remap_as_swap(): void
    {
        $mapper = Mappers::remap(['f' => 'b', 'b' => 'f']);
        
        self::assertSame(['b' => 'foo', 'f' => 'bar'], $mapper->map(['f' => 'foo', 'b' => 'bar']));
    }
    
    public function test_Remove_can_merge_with_other_Remove_mapper(): void
    {
        $first = Mappers::remove('foo');
        $second = Mappers::remove('bar');
        
        self::assertTrue($first->mergeWith($second));
        
        self::assertSame(['zoe' => 3], $first->map(['foo' => 1, 'bar' => 2, 'zoe' => 3]));
    }
    
    public function test_Round_throws_exception_when_param_precision_is_too_low(): void
    {
        $this->expectExceptionObject(InvalidParamException::byName('precision'));
        
        Mappers::round(-1);
    }
    
    public function test_Round_throws_exception_when_param_precision_is_too_high(): void
    {
        $this->expectExceptionObject(InvalidParamException::byName('precision'));
        
        Mappers::round(17);
    }
    
    public function test_Round_can_merge_with_other_Round_mapper(): void
    {
        $first = Mappers::round(5);
        $second = Mappers::round(3);
        
        self::assertTrue($first->mergeWith($second));
        
        self::assertSame(4.286, $first->map(4.286356));
    }
    
    public function test_Simple_can_merge_with_other_Simple_mapper(): void
    {
        $first = Mappers::simple('foo');
        $second = Mappers::simple('bar');
        
        self::assertTrue($first->mergeWith($second));
        
        self::assertSame('bar', $first->map('zoe'));
    }
    
    public function test_Trim_can_merge_with_other_Trim_mapper(): void
    {
        $first = Mappers::trim('.');
        $second = Mappers::trim(',');
    
        self::assertTrue($first->mergeWith($second));
    
        self::assertSame('foo', $first->map(',.foo,.'));
    }
    
    public function test_ToBool_can_merge_with_other_ToBool_mapper(): void
    {
        $first = Mappers::toBool('foo');
        $second = Mappers::toBool('bar');
    
        self::assertTrue($first->mergeWith($second));
    
        self::assertSame(['foo' => true, 'bar' => false], $first->map(['foo' => 1, 'bar' => 0]));
    }
    
    public function test_ToInt_can_merge_with_other_ToInt_mapper(): void
    {
        $first = Mappers::toInt('foo');
        $second = Mappers::toInt('bar');
    
        self::assertTrue($first->mergeWith($second));
    
        self::assertSame(['foo' => 1, 'bar' => 2], $first->map(['foo' => 1.0, 'bar' => 2.0]));
    }
    
    public function test_ToFloat_can_merge_with_other_ToFloat_mapper(): void
    {
        $first = Mappers::toFloat('foo');
        $second = Mappers::toFloat('bar');
    
        self::assertTrue($first->mergeWith($second));
    
        self::assertSame(['foo' => 1.0, 'bar' => 0.0], $first->map(['foo' => 1, 'bar' => 0]));
    }
    
    public function test_ToString_can_merge_with_other_ToString_mapper(): void
    {
        $first = Mappers::toString('foo');
        $second = Mappers::toString('bar');
    
        self::assertTrue($first->mergeWith($second));
    
        self::assertSame(['foo' => '1', 'bar' => '0'], $first->map(['foo' => 1, 'bar' => 0]));
    }
    
    public function test_ToTime_fields_can_merge_with_other_ToTime_fields_mapper(): void
    {
        $first = Mappers::toTime('foo');
        $second = Mappers::toTime('bar');
    
        self::assertTrue($first->mergeWith($second));
    
        self::assertEquals(
            ['foo' => new \DateTimeImmutable('2020-01-01'), 'bar' => new \DateTimeImmutable('2020-12-12')],
            $first->map(['foo' => '2020-01-01', 'bar' => '2020-12-12'])
        );
    }
    
    public function test_ToTime_simple_can_merge_with_other_ToTime_simple_mapper(): void
    {
        $first = Mappers::toTime();
        $second = Mappers::toTime();
    
        self::assertTrue($first->mergeWith($second));
        self::assertEquals(new \DateTimeImmutable('2020-01-01'), $first->map('2020-01-01'));
    }
    
    public function test_ToTime_simple_merge(): void
    {
        self::assertTrue(Mappers::toTime(null, 'ddmmYY')->mergeWith(Mappers::toTime(null, 'ddmmYY')));
     
        self::assertTrue(
            Mappers::toTime(null, null, 'Europe/Paris')->mergeWith(Mappers::toTime(null, null, 'Europe/Paris'))
        );
        
        $currentTimeZone = \date_default_timezone_get();
        
        self::assertTrue(Mappers::toTime()->mergeWith(Mappers::toTime(null, null, $currentTimeZone)));
        self::assertTrue(Mappers::toTime(null, null, $currentTimeZone)->mergeWith(Mappers::toTime()));
        
        self::assertFalse(Mappers::toTime()->mergeWith(Mappers::toTime('foo')));
        self::assertFalse(Mappers::toTime()->mergeWith(Mappers::toTime(null, 'ddmmYY')));
        self::assertFalse(
            Mappers::toTime(null, null, 'Europe/Paris')->mergeWith(Mappers::toTime(null, null, 'Europe/London'))
        );
    }
    
    public function test_two_different_simple_cast_mappers_dont_merge(): void
    {
        $toBool = Mappers::toBool();
        $toFloat = Mappers::toFloat();
        $toInt = Mappers::toInt();
        $toString = Mappers::toString();
        $toTime = Mappers::toTime();
        
        self::assertFalse($toBool->mergeWith($toFloat));
        self::assertFalse($toFloat->mergeWith($toInt));
        self::assertFalse($toInt->mergeWith($toString));
        self::assertFalse($toString->mergeWith($toTime));
        self::assertFalse($toTime->mergeWith($toBool));
    }
    
    public function test_two_different_field_cast_mappers_dont_merge(): void
    {
        $toBool = Mappers::toBool('foo');
        $toFloat = Mappers::toFloat('bar');
        $toInt = Mappers::toInt('zoo');
        $toString = Mappers::toString('joe');
        $toTime = Mappers::toTime('olo');
        
        self::assertFalse($toBool->mergeWith($toFloat));
        self::assertFalse($toFloat->mergeWith($toInt));
        self::assertFalse($toInt->mergeWith($toString));
        self::assertFalse($toString->mergeWith($toTime));
        self::assertFalse($toTime->mergeWith($toBool));
    }
    
    public function test_ToArray_changes_every_argument_into_array(): void
    {
        $withoutKey = Mappers::toArray();
        
        self::assertSame(['a'], $withoutKey->map('a'));
        self::assertSame([4], $withoutKey->map(4));
        self::assertSame(['foo' => 'bar'], $withoutKey->map(['foo' => 'bar']));
        self::assertSame(['foo' => 'bar'], $withoutKey->map(new \ArrayObject(['foo' => 'bar'])));
        
        $withKey = Mappers::toArray(true);
        
        self::assertSame([1 => 'a'], $withKey->map('a', 1));
        self::assertSame([1 => 4], $withKey->map(4, 1));
        self::assertSame(['foo' => 'bar'], $withKey->map(['foo' => 'bar'], 1));
        self::assertSame(['foo' => 'bar'], $withKey->map(new \ArrayObject(['foo' => 'bar']), 1));
    }
    
    public function test_ToArray_build_iterable_stream_append_keys(): void
    {
        $data = [1 => 'a', 3 => 4, 5 => ['foo' => 'bar'], 7 => new \ArrayObject(['joe' => 'doe'])];
        
        $result = [];
        foreach (Mappers::toArray(true)->buildStream($data) as $key => $value) {
            $result[$key] = $value;
        }
        
        self::assertSame([1 => [1 => 'a'], 3 => [3 => 4], 5 => ['foo' => 'bar'], 7 => ['joe' => 'doe']], $result);
    }
    
    public function test_ToArray_build_iterable_stream_dont_append_keys(): void
    {
        $data = [1 => 'a', 3 => 4, 5 => ['foo' => 'bar'], 7 => new \ArrayObject(['joe' => 'doe'])];
        
        $result = [];
        foreach (Mappers::toArray()->buildStream($data) as $key => $value) {
            $result[$key] = $value;
        }
        
        self::assertSame([1 => ['a'], 3 => [4], 5 => ['foo' => 'bar'], 7 => ['joe' => 'doe']], $result);
    }
    
    public function test_Shuffle_map_can_mix_elements_in_arrays(): void
    {
        $array = \range(1, 1000);
        
        self::assertNotSame($array, Mappers::shuffle()->map($array));
    }
    
    public function test_Shuffle_key_can_mix_elements_in_arrays(): void
    {
        $array = \range(1, 1000);
        
        self::assertNotSame($array, Mappers::shuffle()->mapKey($array));
    }
    
    public function test_Shuffle_can_mix_chars_in_strings(): void
    {
        $string = \str_repeat(\implode('', \range('a', 'z')), 10);
        
        $result = Mappers::shuffle()->map($string);
        
        self::assertIsString($result);
        self::assertSame(\strlen($string), \strlen($result));
        self::assertNotSame($string, $result);
    }
    
    public function test_Shuffle_map_can_transform_iterator_into_array_with_mixed_elements(): void
    {
        $array = \range(1, 1000);
        $iterator = new \ArrayIterator($array);
        
        self::assertNotSame($array, Mappers::shuffle()->map($iterator));
    }
    
    public function test_Shuffle_key_can_transform_iterator_into_array_with_mixed_elements(): void
    {
        $array = \range(1, 1000);
        $iterator = new \ArrayIterator($array);
        
        self::assertNotSame($array, Mappers::shuffle()->mapKey($iterator));
    }
    
    public function test_split(): void
    {
        self::assertSame(['a', 'b', 'c'], Mappers::split()->map('a b c', 1));
    }
    
    public function test_Filter_used_as_mapper_allows_to_remove_elements_in_arrays_1(): void
    {
        $data = ['a', 1, 'b', 2, 'c', 3];
        
        self::assertSame([1 => 1, 3 => 2, 5 => 3], Mappers::getAdapter(Filters::isInt())->map($data));
    }
    
    public function test_Filter_used_as_mapper_allows_to_remove_elements_in_arrays_2(): void
    {
        $data = ['a', 1, 'b', 2, 'c', 3];
        
        self::assertSame([1 => 1, 5 => 3], Mappers::getAdapter(Filters::onlyIn([1, 3]))->map($data));
    }
    
    public function test_FieldValue_throws_exception_when_param_field_is_invalid(): void
    {
        $this->expectExceptionObject(InvalidParamException::byName('field'));
        
        Mappers::field(false);
    }
    
    public function test_FieldValue_allows_to_merge_only_with_other_FieldValue_mapper(): void
    {
        $first = Mappers::field('foo');
        $second = Mappers::field('bar');
        
        self::assertTrue($first->mergeWith($second));
        self::assertFalse($first->mergeWith(Mappers::simple('zoo')));
        
        self::assertSame(2, $first->map(['foo' => 1, 'bar' => 2]));
    }
    
    public function test_Value_simply_returns_value(): void
    {
        self::assertSame('foo', Mappers::value()->map('foo'));
    }
    
    public function test_Key_simply_returns_key(): void
    {
        self::assertSame(1, Mappers::key()->map('foo', 1));
    }
    
    public function test_Value_can_merge_only_with_other_Value(): void
    {
        self::assertTrue(Mappers::value()->mergeWith(Mappers::value()));
        self::assertFalse(Mappers::value()->mergeWith(Mappers::key()));
    }
    
    public function test_Key_can_merge_only_with_other_Key(): void
    {
        self::assertTrue(Mappers::key()->mergeWith(Mappers::key()));
        self::assertFalse(Mappers::key()->mergeWith(Mappers::value()));
    }
    
    public function test_MultiMapper_throws_exception_when_initial_array_is_empty(): void
    {
        $this->expectExceptionObject(InvalidParamException::byName('pattern'));
        
        Mappers::getAdapter([]);
    }
    
    public function test_Replace(): void
    {
        self::assertSame('abc', Mappers::replace(' ', '')->map('a b c'));
    }
    
    public function test_Replace_can_map_stream(): void
    {
        $result = [];
        foreach (Mappers::replace('a', '*')->buildStream(['ooao', 'eeea', 'aiiia']) as $key => $value) {
            $result[$key] = $value;
        }
        
        self::assertSame(['oo*o', 'eee*', '*iii*'], $result);
    }
    
    public function test_Replace_throws_exception_on_wrong_type_of_param_search(): void
    {
        $this->expectExceptionObject(InvalidParamException::byName('search'));
        
        Mappers::replace(5, '');
    }
    
    public function test_Replace_throws_exception_on_wrong_type_of_param_replace(): void
    {
        $this->expectExceptionObject(InvalidParamException::byName('replace'));
        
        Mappers::replace(' ', 5);
    }
    
    public function test_Replace_throws_exception_when_param_search_is_empty(): void
    {
        $this->expectExceptionObject(InvalidParamException::byName('search'));
        
        Mappers::replace('', '');
    }
    
    public function test_FieldValue_can_handle_ArrayAccess_implementations(): void
    {
        self::assertSame('a', Mappers::field('foo')->map(new \ArrayObject(['foo' => 'a'])));
    }
    
    public function test_MapField_can_handle_ArrayAccess_implementations(): void
    {
        self::assertEquals(
            new \ArrayObject(['foo' => 6]),
            Mappers::mapField('foo', static fn(int $v): int => $v * 2)->map(new \ArrayObject(['foo' => 3]))
        );
    }
    
    public function test_Increment_can_increment_integer_values(): void
    {
        self::assertSame(7, Mappers::increment(2)->map(5));
    }
    
    public function test_Increment_can_decrement_integer_values(): void
    {
        self::assertSame(3, Mappers::decrement(2)->map(5));
    }
    
    public function test_Increment_throws_exception_when_param_step_is_zero(): void
    {
        $this->expectExceptionObject(InvalidParamException::byName('step'));
        
        Mappers::increment(0);
    }
    
    public function test_mapper_skip_throws_exception_when_param_length_is_less_than_1(): void
    {
        $this->expectExceptionObject(InvalidParamException::describe('length', 0));
        
        Mappers::skip(0);
    }
    
    public function test_mapper_slice_throws_exception_when_param_offset_is_less_than_0(): void
    {
        $this->expectExceptionObject(InvalidParamException::describe('offset', -1));
        
        Mappers::slice(-1);
    }
    
    public function test_mapper_slice_throws_exception_when_param_length_is_less_than_1(): void
    {
        $this->expectExceptionObject(InvalidParamException::describe('length', 0));
        
        Mappers::slice(0, 0);
    }
    
    public function test_when_skip_limit_slice_mappers_are_equal(): void
    {
        self::assertTrue(Mappers::skip(1)->equals(Mappers::skip(1)));
        self::assertTrue(Mappers::skip(1)->equals(Mappers::slice(1)));
        
        self::assertTrue(Mappers::limit(3)->equals(Mappers::limit(3)));
        self::assertTrue(Mappers::limit(3)->equals(Mappers::slice(0, 3)));
        
        self::assertTrue(Mappers::slice(0)->equals(Mappers::slice(0)));
        self::assertTrue(Mappers::slice(2, 5)->equals(Mappers::slice(2, 5)));
    }
    
    public function test_when_skip_limit_slice_mappers_are_not_equal(): void
    {
        self::assertFalse(Mappers::skip(1)->equals(Mappers::skip(2)));
        self::assertFalse(Mappers::skip(1)->equals(Mappers::skip(1, true)));
        self::assertFalse(Mappers::skip(1)->equals(Mappers::slice(2)));
        self::assertFalse(Mappers::skip(1)->equals(Mappers::slice(1, null, true)));
        
        self::assertFalse(Mappers::limit(3)->equals(Mappers::limit(2)));
        self::assertFalse(Mappers::limit(3)->equals(Mappers::limit(3, true)));
        self::assertFalse(Mappers::limit(3)->equals(Mappers::slice(0, 2)));
        self::assertFalse(Mappers::limit(3)->equals(Mappers::slice(0, 3, true)));
        
        self::assertFalse(Mappers::slice(0)->equals(Mappers::slice(0, 1)));
        self::assertFalse(Mappers::slice(0)->equals(Mappers::slice(0, null, true)));
        self::assertFalse(Mappers::slice(2, 5)->equals(Mappers::slice(2, 5, true)));
    }
    
    public function test_ApplyForEach_equals(): void
    {
        $mapper = Mappers::forEach(Mappers::toInt());
        
        self::assertTrue($mapper->equals($mapper));
        self::assertTrue($mapper->equals(Mappers::forEach(Mappers::toInt())));
        
        self::assertFalse($mapper->equals(Mappers::forEach('strtoupper')));
        self::assertFalse($mapper->equals(Mappers::concat()));
    }
    
    public function test_ReorderKeys_throws_exception_when_param_fields_is_invalid(): void
    {
        $this->expectExceptionObject(InvalidParamException::byName('fields'));
        
        Mappers::reorderKeys([]);
    }
    
    public function test_ReorderKeys_keeps_the_remaining_keys_at_the_end(): void
    {
        self::assertSame(
            ['a' => 8, 'e' => 9, 'g' => 5, 'n' => 3],
            Mappers::reorderKeys(['a', 'e'])->map(['g' => 5, 'e' => 9, 'n' => 3, 'a' => 8])
        );
    }
    
    public function test_changing_mapper_operating_mode_has_no_effect_on_method_mapKey(): void
    {
        self::assertSame('C', $this->getMapperInMode(MapperMode::VALUE_TO_VALUE)->mapKey('c', 2));
        self::assertSame('C', $this->getMapperInMode(MapperMode::VALUE_TO_KEY)->mapKey('c', 2));
        self::assertSame('C', $this->getMapperInMode(MapperMode::KEY_TO_VALUE)->mapKey('c', 2));
        self::assertSame('C', $this->getMapperInMode(MapperMode::KEY_TO_KEY)->mapKey('c', 2));
    }
    
    public function test_changing_mapper_operating_mode_has_no_effect_on_method_map(): void
    {
        self::assertSame('C', $this->getMapperInMode(MapperMode::VALUE_TO_VALUE)->map('c', 2));
        self::assertSame('C', $this->getMapperInMode(MapperMode::VALUE_TO_KEY)->map('c', 2));
        self::assertSame('C', $this->getMapperInMode(MapperMode::KEY_TO_VALUE)->map('c', 2));
        self::assertSame('C', $this->getMapperInMode(MapperMode::KEY_TO_KEY)->map('c', 2));
    }
    
    public function test_use_mapper_in_valueToValue_mode_as_iterator(): void
    {
        $mapper = $this->getMapperInMode(MapperMode::VALUE_TO_VALUE);
     
        $this->examineMapper($mapper, ['a', 'b', 'c'], ['A', 'B', 'C']);
    }
    
    public function test_use_mapper_in_valueToKey_mode_as_iterator(): void
    {
        $mapper = $this->getMapperInMode(MapperMode::VALUE_TO_KEY);
     
        $this->examineMapper($mapper, ['a', 'b', 'c'], ['A' => 'a', 'B' => 'b', 'C' => 'c']);
    }
    
    public function test_use_mapper_in_keyToValue_mode_as_iterator(): void
    {
        $mapper = $this->getMapperInMode(MapperMode::KEY_TO_VALUE);
        
        $this->examineMapper($mapper, ['a' => 0, 'b' => 1, 'c' => 2], ['a' => 'A', 'b' => 'B', 'c' => 'C']);
    }
    
    public function test_use_mapper_in_keyToKey_mode_as_iterator(): void
    {
        $mapper = $this->getMapperInMode(MapperMode::KEY_TO_KEY);
     
        $this->examineMapper($mapper, ['a' => 0, 'b' => 1, 'c' => 2], ['A' => 0, 'B' => 1, 'C' => 2]);
    }
    
    private function getMapperInMode(int $mapperMode): Mapper
    {
        return Mappers::getAdapter('strtoupper')->inMode($mapperMode);
    }
    
    private function examineMapper(Mapper $mapper, iterable $data, array $expected): void
    {
        $result = [];
        foreach ($mapper->buildStream($data) as $key => $value) {
            $result[$key] = $value;
        }
        
        self::assertSame($expected, $result);
    }
    
    public function test_mapper_throws_exception_when_param_mapperMode_is_invalid(): void
    {
        $this->expectExceptionObject(OperatingMode::invalidMapperModeException(5));
        
        Mappers::reverse()->inMode(5);
    }
    
    public function test_mappers_composition_in_valueToValue_mode(): void
    {
        $mapper = $this->compositionMapper();
        
        $this->assertCompositionMapperMapsValuesAsExpected($mapper);
    }
    
    public function test_mappers_composition_iterate_in_valueToValue_mode(): void
    {
        $mapper = $this->compositionMapper();
        
        $result = [];
        foreach ($mapper->buildStream([5, ' FOO ', ' fOO_5']) as $val) {
            $result[] = $val;
        }
        
        self::assertSame(['5', 'foo', 'foo|5'], $result);
    }
    
    public function test_mappers_composition_in_keyToKey_mode(): void
    {
        $mapper = $this->compositionMapper(MapperMode::KEY_TO_KEY);
        
        $this->assertCompositionMapperMapsKeysAsExpected($mapper);
    }
    
    public function test_mappers_composition_iterate_in_keyToKey_mode(): void
    {
        $mapper = $this->compositionMapper(MapperMode::KEY_TO_KEY);
        
        $result = [];
        foreach ($mapper->buildStream([5 => 1, ' FOO ' => 2, ' fOO_5' => 3]) as $key => $val) {
            $result[$key] = $val;
        }
        
        self::assertSame(['5' => 1, 'foo' => 2, 'foo|5' => 3], $result);
    }
    
    public function test_mappers_composition_in_keyToValue_mode(): void
    {
        $mapper = $this->compositionMapper(MapperMode::KEY_TO_VALUE);
        
        $this->assertCompositionMapperMapsKeysAsExpected($mapper);
    }
    
    public function test_mappers_composition_iterate_in_keyToValue_mode(): void
    {
        $mapper = $this->compositionMapper(MapperMode::KEY_TO_VALUE);
        
        $this->examineKeyToValueMapperAgainstIterable($mapper);
    }
    
    private function examineKeyToValueMapperAgainstIterable(Mapper $mapper): void
    {
        $result = [];
        foreach ($mapper->buildStream([5 => 1, ' FOO ' => 2, ' fOO_5' => 3]) as $key => $val) {
            $result[$key] = $val;
        }
        
        self::assertSame([5 => '5', ' FOO ' => 'foo', ' fOO_5' => 'foo|5'], $result);
    }
    
    public function test_mappers_composition_in_valueToKey_mode(): void
    {
        $mapper = $this->compositionMapper(MapperMode::VALUE_TO_KEY);
        
        $this->assertCompositionMapperMapsValuesAsExpected($mapper);
    }
    
    public function test_mappers_composition_iterate_in_valueToKey_mode(): void
    {
        $mapper = $this->compositionMapper(MapperMode::VALUE_TO_KEY);
        
        $this->examineValueToKeyMapperAgainstIterable($mapper);
    }
    
    private function examineValueToKeyMapperAgainstIterable(Mapper $mapper): void
    {
        $result = [];
        foreach ($mapper->buildStream([1 => 5, 2 => ' FOO ', 3 => ' fOO_5']) as $key => $val) {
            $result[$key] = $val;
        }
        
        self::assertSame(['5' => 5, 'foo' => ' FOO ', 'foo|5' => ' fOO_5'], $result);
    }
    
    private function assertCompositionMapperMapsValuesAsExpected(Mapper $mapper): void
    {
        self::assertSame('', $mapper->map(''));
        self::assertSame('5', $mapper->map(5));
        self::assertSame('foo', $mapper->map(' FOO '));
        self::assertSame('foo|5', $mapper->map(' FOO_5 '));
    }
    
    private function assertCompositionMapperMapsKeysAsExpected(Mapper $mapper): void
    {
        self::assertSame('', $mapper->mapKey(''));
        self::assertSame('5', $mapper->mapKey(5));
        self::assertSame('foo', $mapper->mapKey(' FOO '));
        self::assertSame('foo|5', $mapper->mapKey(' FOO_5 '));
    }
    
    private function compositionMapper(int $mode = MapperMode::VALUE_TO_VALUE): Mapper
    {
        return Mappers::toString()
            ->then('trim')
            ->then('strtolower')
            ->then(static fn(string $v): string => \str_replace('_', '|', $v))
            ->inMode($mode);
    }
    
    public function test_cannot_compose_mappers_in_different_operating_modes_1(): void
    {
        $this->expectExceptionObject(MapperExceptionFactory::cannotStackMappersWithDifferentOperatingModes());
        
        Mappers::toString()->then(Mappers::split()->inMode(MapperMode::KEY_TO_KEY));
    }
    
    public function test_cannot_compose_mappers_in_different_operating_modes_2(): void
    {
        $this->expectExceptionObject(MapperExceptionFactory::cannotStackMappersWithDifferentOperatingModes());
        
        Mappers::toString()
            ->then(Mappers::concat())
            ->then(Mappers::split()->inMode(MapperMode::KEY_TO_KEY));
    }
    
    public function test_compose_of_the_mapper_with_itself_is_protected(): void
    {
        $mapper = Mappers::toString();
        
        self::assertSame($mapper, $mapper->then($mapper));
    }
    
    public function test_compose_of_the_ChainOfMappers_with_itself_is_protected(): void
    {
        $mapper = Mappers::toString()->then(Mappers::concat());
        
        self::assertSame($mapper, $mapper->then($mapper));
    }
    
    public function test_at_least_two_mappers_are_required_to_build_ChainOfMappers(): void
    {
        $this->expectExceptionObject(InvalidParamException::byName('mappers'));
        
        ChainOfMappers::create(Mappers::skip(1));
    }
    
    public function test_ChainOfMappers_can_be_always_merged_with_itself(): void
    {
        $mapper = Mappers::toString()->then(Mappers::concat());
        
        self::assertTrue($mapper->mergeWith($mapper));
    }
    
    public function test_ChainOfMappers_can_always_merge_any_other_mapper_in_the_same_working_mode(): void
    {
        $mapper = $this->ChainOfMappers();
        
        self::assertTrue($mapper->mergeWith(Mappers::getAdapter('strtolower')));
        self::assertTrue($mapper->mergeWith(Mappers::getAdapter(
            static fn(string $v): string => \str_replace('_', '|', $v)
        )));
        
        $this->assertCompositionMapperMapsValuesAsExpected($mapper);
    }
    
    public function test_ChainOfMappers_cannot_merge_other_mapper_in_diffferent_working_mode(): void
    {
        $mapper = $this->ChainOfMappers();
        
        self::assertFalse($mapper->mergeWith(Mappers::concat()->inMode(MapperMode::VALUE_TO_KEY)));
        self::assertFalse($mapper->mergeWith(Mappers::concat()->inMode(MapperMode::KEY_TO_VALUE)));
        self::assertFalse($mapper->mergeWith(Mappers::concat()->inMode(MapperMode::KEY_TO_KEY)));
    }
    
    public function test_merge_two_ChainOfMappers_instances_1(): void
    {
        $chain1 = $this->ChainOfMappers();
        
        $chain2 = Mappers::getAdapter('strtolower')->then(Mappers::getAdapter(
            static fn(string $v): string => \str_replace('_', '|', $v)
        ));
        
        self::assertTrue($chain1->mergeWith($chain2));
        
        $this->assertCompositionMapperMapsValuesAsExpected($chain1);
    }
    
    public function test_merge_two_ChainOfMappers_instances_2(): void
    {
        $chain1 = $this->ChainOfMappers()->inMode(MapperMode::KEY_TO_VALUE);
        
        $chain2 = Mappers::getAdapter('strtolower')->then(Mappers::getAdapter(
            static fn(string $v): string => \str_replace('_', '|', $v)
        ))->inMode(MapperMode::KEY_TO_VALUE);
        
        self::assertTrue($chain1->mergeWith($chain2));
        
        $this->assertCompositionMapperMapsKeysAsExpected($chain1);
        $this->examineKeyToValueMapperAgainstIterable($chain1);
    }
    
    public function test_merge_two_ChainOfMappers_instances_3(): void
    {
        $chain1 = $this->ChainOfMappers()->inMode(MapperMode::VALUE_TO_KEY);
        
        $chain2 = Mappers::getAdapter('strtolower')->then(Mappers::getAdapter(
            static fn(string $v): string => \str_replace('_', '|', $v)
        ))->inMode(MapperMode::VALUE_TO_KEY);
        
        self::assertTrue($chain1->mergeWith($chain2));
        
        $this->assertCompositionMapperMapsValuesAsExpected($chain1);
        $this->examineValueToKeyMapperAgainstIterable($chain1);
    }
    
    public function test_equals_of_ChainOfMappers_1(): void
    {
        $mapper = $this->ChainOfMappers();
        
        self::assertTrue($mapper->equals($mapper));
    }
    
    public function test_equals_of_ChainOfMappers_2(): void
    {
        $mapper = $this->ChainOfMappers();
        $other = $this->ChainOfMappers();

        self::assertTrue($mapper->equals($other));
    }
    
    public function test_equals_of_ChainOfMappers_3(): void
    {
        $mapper = $this->ChainOfMappers();
        $other = $mapper->inMode(MapperMode::VALUE_TO_KEY);
        
        self::assertFalse($mapper->equals($other));
    }
    
    public function test_equals_of_ChainOfMappers_4(): void
    {
        $mapper = $this->ChainOfMappers();
        $other = $mapper->then(Mappers::concat());
        
        self::assertFalse($mapper->equals($other));
    }
    
    public function test_equals_of_ChainOfMappers_5(): void
    {
        $mapper = $this->ChainOfMappers();
        
        $first = $mapper->then(Mappers::concat());
        $second = $mapper->then(Mappers::toString());
        
        self::assertFalse($first->equals($second));
    }
    
    public function test_equals_of_ChainOfMappers_6(): void
    {
        $mapper = $this->ChainOfMappers();
        
        self::assertFalse($mapper->equals(Mappers::increment()));
    }
    
    private function ChainOfMappers(): Mapper
    {
        return Mappers::toString()->then(Mappers::trim());
    }
    
    public function test_iterate_mapper_value(): void
    {
        $expected1 = ['a' => 1, 'b' => 2];
        $expected2 = [1 => 1, 2 => 2];
        
        $this->examineMapperInAllModes(
            Mappers::value(), ['a' => 1, 'b' => 2], $expected1, $expected2, $expected2, $expected1
        );
    }
    
    public function test_iterate_mapper_key(): void
    {
        $expected1 = ['a' => 'a', 'b' => 'b'];
        $expected2 = ['a' => 1, 'b' => 2];
        
        $this->examineMapperInAllModes(
            Mappers::key(), ['a' => 1, 'b' => 2], $expected1, $expected2, $expected2, $expected1
        );
    }
    
    public function test_iterate_mapper_trim(): void
    {
        $this->examineMapperInAllModes(
            Mappers::trim(),
            [' a ' => ' b ', ' c ' => ' d '],
            [' a ' => 'b', ' c ' => 'd'],
            ['b' => ' b ', 'd' => ' d '],
            ['a' => ' b ', 'c' => ' d '],
            [' a ' => 'a', ' c ' => 'c']
        );
    }
    
    private function examineMapperInAllModes(
        Mapper $mapper, array $data, array $val2val, array $val2key, array $key2key, array $key2val
    ): void
    {
        $this->examineMapper($mapper, $data, $val2val);
        $this->examineMapper($mapper->inMode(MapperMode::VALUE_TO_KEY), $data, $val2key);
        $this->examineMapper($mapper->inMode(MapperMode::KEY_TO_VALUE), $data, $key2val);
        $this->examineMapper($mapper->inMode(MapperMode::KEY_TO_KEY), $data, $key2key);
    }
    
    /**
     * @dataProvider getDataForTestMapperEquals
     */
    #[DataProvider('getDataForTestMapperEquals')]
    public function test_mapper_equals(MapperReady ...$mappers): void
    {
        foreach ($mappers as $index => $mapper) {
            $mappers[$index] = Mappers::getAdapter($mapper);
        }
        
        /* @var $mappers Mapper[] */
        [$mapper1, $mapper2] = \array_slice($mappers, 0, 2);
        $differentMappers = \array_slice($mappers, 2);
        
        self::assertTrue($mapper1->equals($mapper1));
        self::assertTrue($mapper1->equals($mapper2));
        
        self::assertFalse($mapper1->equals(Mappers::getAdapter(static fn(int $a): int => $a + 1)));
        self::assertFalse($mapper1->equals($mapper1->inMode(MapperMode::KEY_TO_KEY)));
        
        foreach ($differentMappers as $differentMapper) {
            self::assertFalse($mapper1->equals($differentMapper));
        }
    }
    
    public static function getDataForTestMapperEquals(): \Generator
    {
        //mapper1 and mapper2 are equal mappers, all further are different
        
        yield 'discriminatorAdapter' => [
            Mappers::getAdapter(Discriminators::dayOfWeek()),
            Mappers::getAdapter(Discriminators::dayOfWeek()),
            Mappers::getAdapter(Discriminators::byValue())
        ];
        
        yield 'filterAdapter' => [
            Mappers::getAdapter(Filters::isString()),
            Mappers::getAdapter(Filters::isString()),
            Mappers::getAdapter(Filters::isBool()),
            Mappers::getAdapter(Filters::isString(Check::KEY))
        ];
        
        $iterator = new \ArrayIterator();
        yield 'iteratorAdapter' => [
            Mappers::getAdapter($iterator),
            Mappers::getAdapter($iterator),
            Mappers::getAdapter(new \ArrayIterator())
        ];
        
        $memoValue = Memo::value();
        yield 'memoReaderAdapter_value' => [
            Mappers::getAdapter($memoValue),
            Mappers::getAdapter($memoValue),
            Mappers::getAdapter(Memo::value())
        ];
        
        $memoKey = Memo::key();
        yield 'memoReaderAdapter_key' => [
            Mappers::getAdapter($memoKey),
            Mappers::getAdapter($memoKey),
            Mappers::getAdapter(Memo::key())
        ];
        
        $memoFull = Memo::full();
        yield 'memoReaderAdapter_full' => [
            Mappers::getAdapter($memoFull->tuple()),
            Mappers::getAdapter($memoFull->tuple()),
            Mappers::getAdapter($memoFull->value()),
            Mappers::getAdapter(Memo::full()->tuple())
        ];
        
        yield 'reducerAdapter' => [
            Mappers::getAdapter(Reducers::average()),
            Mappers::getAdapter(Reducers::average()),
            Mappers::getAdapter(Reducers::average(2)),
            Mappers::getAdapter(Reducers::count())
        ];
        
        $sequence = Memo::sequence();
        yield 'sequenceAdapter' => [
            Mappers::getAdapter($sequence),
            Mappers::getAdapter($sequence),
            Mappers::getAdapter(Memo::sequence())
        ];
        
        yield 'toArray' => [
            Mappers::toArray(),
            Mappers::toArray(),
            Mappers::toArray(true)
        ];
        
        yield 'toBool_fields' => [
            Mappers::toBool('foo'),
            Mappers::toBool('foo'),
            Mappers::toBool('x'),
            Mappers::toBool()
        ];
        
        yield 'toBool_simple' => [
            Mappers::toBool(),
            Mappers::toBool(),
            Mappers::toBool('foo'),
        ];
        
        yield 'toFloat_fields' => [
            Mappers::toFloat('foo'),
            Mappers::toFloat('foo'),
            Mappers::toFloat('x'),
            Mappers::toFloat()
        ];
        
        yield 'toFloat_simple' => [
            Mappers::toFloat(),
            Mappers::toFloat(),
            Mappers::toFloat('foo'),
        ];
        
        yield 'toInt_fields' => [
            Mappers::toInt('foo'),
            Mappers::toInt('foo'),
            Mappers::toInt('x'),
            Mappers::toInt()
        ];
        
        yield 'toInt_simple' => [
            Mappers::toInt(),
            Mappers::toInt(),
            Mappers::toInt('foo'),
        ];
        
        yield 'toString_simple' => [
            Mappers::toString(),
            Mappers::toString(),
            Mappers::toString('foo'),
        ];
        
        yield 'toString_fields' => [
            Mappers::toString(['foo', 'bar']),
            Mappers::toString(['bar', 'foo']),
            Mappers::toString('bar'),
            Mappers::toString(),
        ];
        
        yield 'toTime_fields' => [
            Mappers::toTime('foo', null, 'Europe/Warsaw'),
            Mappers::toTime('foo', null, 'Europe/Warsaw'),
            Mappers::toTime('foo', 'Y-m-d', 'Europe/Warsaw'),
            Mappers::toTime('foo', null, 'Europe/London'),
            Mappers::toTime('x', null, 'Europe/Warsaw')
        ];
        
        yield 'toTime_simple' => [
            Mappers::toTime(null, null, 'Europe/London'),
            Mappers::toTime(null, null, 'Europe/London'),
            Mappers::toTime(null, 'Ymd', 'Europe/London'),
            Mappers::toTime(null, null, 'Europe/Paris')
        ];
        
        $append = static fn(int $a, int $b) => $a * $b;
        yield 'append' => [
            Mappers::append('a', $append),
            Mappers::append('a', $append),
            Mappers::append('b', $append),
            Mappers::append('a', static fn(int $a, int $b) => $a * $b)
        ];
        
        $byArgs = static fn(int $a, int $b) => $a * $b;
        yield 'byArgs' => [
            Mappers::byArgs($byArgs),
            Mappers::byArgs($byArgs),
            Mappers::byArgs(static fn(int $a, int $b) => $a * $b),
        ];
        
        yield 'complete' => [
            Mappers::complete('a', 'strtolower'),
            Mappers::complete('a', 'strtolower'),
            Mappers::complete('a', 'trim'),
            Mappers::complete('b', 'strtolower')
        ];
        
        yield 'concat' => [
            Mappers::concat(),
            Mappers::concat(),
            Mappers::concat('|')
        ];
        
        yield 'decrement' => [
            Mappers::decrement(),
            Mappers::decrement(),
            Mappers::decrement(2)
        ];
        
        yield 'dictionary' => [
            Mappers::dictionary(['a' => 'b']),
            Mappers::dictionary(['a' => 'b']),
            Mappers::dictionary(['a' => 'c']),
            Mappers::dictionary(['a' => 'b', 'c' => 'd']),
            Mappers::dictionaryOrElse(['a' => 'b'], null)
        ];
        
        yield 'dictionaryOrElse_simple' => [
            Mappers::dictionaryOrElse(['a' => 1, 'b' => 2], 3),
            Mappers::dictionaryOrElse(['b' => 2, 'a' => 1], 3),
            Mappers::dictionaryOrElse(['a' => 1, 'b' => 2], 'foo'),
            Mappers::dictionaryOrElse(['a' => 1, 'b' => 10], 3),
        ];
        
        yield 'dictionaryOrElse_mapper' => [
            Mappers::dictionaryOrElse(['a' => 1, 'b' => 2], 'strtoupper'),
            Mappers::dictionaryOrElse(['b' => 2, 'a' => 1], 'strtoupper'),
            Mappers::dictionaryOrElse(['a' => 1, 'b' => 2], 'strtolower'),
            Mappers::dictionaryOrElse(['a' => 1, 'b' => 10], 'strtoupper'),
        ];
        
        yield 'extract_multi' => [
            Mappers::extract(['a', 'b']),
            Mappers::extract(['a', 'b']),
            Mappers::extract(['a', 'b'], 'bar'),
            Mappers::extract(['a', 'c']),
            Mappers::extract(['a'])
        ];
        
        yield 'extract_single' => [
            Mappers::extract('foo'),
            Mappers::extract('foo'),
            Mappers::extract('foo', 'bar'),
            Mappers::extract('bar')
        ];
        
        yield 'field' => [
            Mappers::field('a'),
            Mappers::field('a'),
            Mappers::field('x')
        ];
        
        yield 'formatTime' => [
            Mappers::formatTime(),
            Mappers::formatTime(),
            Mappers::formatTime('Y-m-d')
        ];
        
        yield 'increment' => [
            Mappers::increment(),
            Mappers::increment(),
            Mappers::increment(2)
        ];
        
        yield 'jsonDecode' => [
            Mappers::jsonDecode(),
            Mappers::jsonDecode(),
            Mappers::jsonDecode(\JSON_BIGINT_AS_STRING),
            Mappers::jsonDecode(null, false)
        ];
        
        yield 'jsonEncode' => [
            Mappers::jsonEncode(),
            Mappers::jsonEncode(),
            Mappers::jsonEncode(\JSON_BIGINT_AS_STRING)
        ];
        
        yield 'multiMapper' => [
            Mappers::getAdapter(['lower' => 'strtolower', 'upper' => 'strtoupper']),
            Mappers::getAdapter(['lower' => 'strtolower', 'upper' => 'strtoupper']),
            Mappers::getAdapter(['upper' => 'strtoupper', 'lower' => 'strtolower']),
            Mappers::getAdapter(['lower' => 'strtoupper', 'upper' => 'strtolower']),
            Mappers::getAdapter(['lower' => 'strtolower', 'trim']),
            Mappers::getAdapter(['strtolower', 'strtoupper', 'trim']),
        ];
        
        yield 'extractWhen' => [
            Mappers::extractWhen('is_string'),
            Mappers::extractWhen('is_string'),
            Mappers::extractWhen('is_int'),
            Mappers::extractWhen('is_string', Check::KEY),
            Mappers::removeWhen('is_string')
        ];
        
        yield 'mapField' => [
            Mappers::mapField('a', 'strtolower'),
            Mappers::mapField('a', 'strtolower'),
            Mappers::mapField('a', 'trim'),
            Mappers::mapField('b', 'strtolower')
        ];
        
        yield 'moveTo_key' => [
            Mappers::moveTo('foo', 'key'),
            Mappers::moveTo('foo', 'key'),
            Mappers::moveTo('bar'),
            Mappers::moveTo('foo', 'boo')
        ];
        
        yield 'moveTo' => [
            Mappers::moveTo('foo'),
            Mappers::moveTo('foo'),
            Mappers::moveTo('bar'),
            Mappers::moveTo('foo', 'key'),
        ];
        
        $v1 = 1;
        $v2 = 1;
        yield 'readFrom' => [
            Mappers::readFrom($v1),
            Mappers::readFrom($v1),
            Mappers::readFrom($v2)
        ];
        
        yield 'reindexKeys_1' => [
            Mappers::reindexKeys(),
            Mappers::reindexKeys(),
            Mappers::reindexKeys(1),
            Mappers::reindexKeys(0, 2)
        ];
        
        yield 'reindexKeys_2' => [
            Mappers::reindexKeys(1),
            Mappers::reindexKeys(1),
            Mappers::reindexKeys(1, 2),
            Mappers::reindexKeys()
        ];
        
        yield 'remap' => [
            Mappers::remap(['a' => 'b']),
            Mappers::remap(['a' => 'b']),
            Mappers::remap(['a' => 'c']),
            Mappers::remap(['a' => 'b', 'c' => 'd'])
        ];
        
        yield 'remove_1' => [
            Mappers::remove('a'),
            Mappers::remove(['a']),
            Mappers::remove('b')
        ];
        
        yield 'remove_2' => [
            Mappers::remove(['a', 'b']),
            Mappers::remove(['b', 'a']),
            Mappers::remove(['b'])
        ];
        
        yield 'reorderKeys' => [
            Mappers::reorderKeys(['foo', 'bar']),
            Mappers::reorderKeys(['foo', 'bar']),
            Mappers::reorderKeys(['bar', 'foo']),
            Mappers::reorderKeys(['foo', 'bar', 'zoo']),
        ];
        
        yield 'replace' => [
            Mappers::replace('a', 'X'),
            Mappers::replace('a', 'X'),
            Mappers::replace('a', 'o'),
            Mappers::replace('o', 'X')
        ];
        
        yield 'round' => [
            Mappers::round(),
            Mappers::round(),
            Mappers::round(1)
        ];
        
        yield 'split' => [
            Mappers::split(),
            Mappers::split(),
            Mappers::split(',')
        ];
        
        yield 'tokenize' => [
            Mappers::tokenize(),
            Mappers::tokenize(),
            Mappers::tokenize('|')
        ];
    }
    
    public function test_map_reverse_throws_exception_on_invalid_value_1(): void
    {
        $this->expectExceptionObject(MapperExceptionFactory::unableToReverse(15));
        
        Stream::from(['aaaa', ['a', 'b', 'c'], 15])->map(Mappers::reverse())->run();
    }
    
    public function test_map_reverse_throws_exception_on_invalid_value_2(): void
    {
        $this->expectExceptionObject(MapperExceptionFactory::unableToReverse(15));
        
        Stream::from(['aaaa', ['a', 'b', 'c'], 15])->mapKey(Mappers::reverse())->run();
    }
    
    public function test_map_reverse_throws_exception_on_invalid_value_3(): void
    {
        $this->expectExceptionObject(MapperExceptionFactory::unableToReverse(15));
        
        Stream::from(['aaaa', ['a', 'b', 'c'], 15])->flip()->key(Mappers::reverse())->run();
    }
    
    public function test_map_reverse_throws_exception_on_invalid_value_4(): void
    {
        $this->expectExceptionObject(MapperExceptionFactory::unableToReverse(15));
        
        Stream::from(['aaaa', ['a', 'b', 'c'], 15])->flip()->keyToValue(Mappers::reverse())->run();
    }
    
    public function test_map_reverse_throws_exception_on_invalid_value_5(): void
    {
        $this->expectExceptionObject(MapperExceptionFactory::unableToReverse(15));
        
        Mappers::reverse()->map(15);
    }
    
    public function test_map_formatTime_throws_exception_on_invalid_argument(): void
    {
        $this->expectExceptionObject(UnsupportedValueException::cannotCastNonTimeObjectToString('tomorrow'));
        
        Stream::from([new \DateTime('now'), 'tomorrow', new \DateTimeImmutable('yesterday')])
            ->map(Mappers::formatTime())
            ->run();
    }
    
    public function test_mapKey_formatTime_throws_exception_on_invalid_argument(): void
    {
        $this->expectExceptionObject(UnsupportedValueException::cannotCastNonTimeObjectToString('tomorrow'));
        
        Stream::from([new \DateTime('now'), 'tomorrow', new \DateTimeImmutable('yesterday')])
            ->mapKey(Mappers::formatTime())
            ->run();
    }
    
    public function test_Shuffle_with_non_shufflable_argument(): void
    {
        $shuffle = Mappers::shuffle();
        
        self::assertSame(5, $shuffle->map(5));
        self::assertSame(5, $shuffle->mapKey(5));
    }
}