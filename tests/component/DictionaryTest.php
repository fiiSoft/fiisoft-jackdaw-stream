<?php declare(strict_types=1);

namespace FiiSoft\Test\Helper\component;

use FiiSoft\Jackdaw\Exception\InvalidParamException;
use FiiSoft\Jackdaw\Mapper\Mapper;
use FiiSoft\Jackdaw\Mapper\Mappers;
use FiiSoft\Jackdaw\Stream;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DictionaryTest extends TestCase
{
    public function test_mapper_dictionary_throws_exception_when_param_dictionary_is_empty(): void
    {
        $this->expectExceptionObject(InvalidParamException::byName('dictionary'));
        
        Mappers::dictionary([]);
    }
    
    public function test_dictionary_removes_idle_entries_from_dictionary_and_throws_exception_when_nothing_left(): void
    {
        $this->expectExceptionObject(InvalidParamException::byName('dictionary'));
        
        Mappers::dictionary(['a' => 'a']);
    }
    
    public function test_dictionary_removes_idle_entries_from_dictionary(): void
    {
        $dict = Mappers::dictionary(['a' => 'a', 'b' => 'c']);
        
        self::assertSame('a', $dict->map('a'));
        self::assertSame('c', $dict->map('b'));
    }
    
    public function test_merge_dictionary_preserving_with_another_dict_1(): void
    {
        //a->1, b->2 + c->3, d->4 = a->1, b->2, c->3, d->4 - no common keys, just merge
        
        $dict = Mappers::dictionary(['a' => 1, 'b' => 2]);
        $this->examineMergedDictionary($dict, 2);
        
        $this->mergeDictionaries($dict, ['c' => 3, 'd' => 4]);
        $this->examineMergedDictionary($dict, 4);
    }
    
    public function test_merge_dictionary_preserving_with_another_dict_2(): void
    {
        //a->1, b->2 + b->3, c->3 = a->1, b->2, c->3 - duplicated keys - omit new key
        
        $dict = Mappers::dictionary(['a' => 1, 'b' => 2]);
        $this->examineMergedDictionary($dict, 2);
        
        $this->mergeDictionaries($dict, ['b' => 3, 'c' => 3]);
        $this->examineMergedDictionary($dict, 3);
    }
    
    public function test_merge_dictionary_preserving_with_another_dict_3(): void
    {
        //a->1, b->2, c->2 + 2->3, d->4 = a->1, b->3, c->3, 2->3, d->4 - keys from $other are present as values in $this
        
        $dict = Mappers::dictionary(['a' => 1, 'b' => 2, 'c' => 2]);
        $this->examineMergedDictionary($dict, 2);
        
        $this->mergeDictionaries($dict, [2 => 3, 'd' => 4]);
        
        self::assertSame(1, $dict->map('a'));
        self::assertSame(3, $dict->map('b'));
        self::assertSame(3, $dict->map('c'));
        self::assertSame(3, $dict->map(2));
        self::assertSame(4, $dict->map('d'));
        
        self::assertSame('z', $dict->map('z'));
    }
    
    public function test_merge_dictionary_preserving_with_another_dict_4(): void
    {
        //a->1, b->2 + 2->b, 1->a = 0 - empty set
        
        $dict = Mappers::dictionary(['a' => 1, 'b' => 2]);
        $this->examineMergedDictionary($dict, 2);
        
        $this->mergeDictionaries($dict, [2 => 'b', 1 => 'a']);
        
        self::assertSame('a', $dict->map('a'));
        self::assertSame('b', $dict->map('b'));
        self::assertSame('z', $dict->map('z'));
    }
    
    public function test_merge_dictionary_preserving_with_another_dict_5(): void
    {
        //a->1, b->2 + 2->a, 1->b = a->b, b->a - swap
        
        $dict = Mappers::dictionary(['a' => 1, 'b' => 2]);
        $this->examineMergedDictionary($dict, 2);
        
        $this->mergeDictionaries($dict, [2 => 'a', 1 => 'b']);
        
        self::assertSame('b', $dict->map('a'));
        self::assertSame('a', $dict->map('b'));
        self::assertSame('z', $dict->map('z'));
    }
    
    public function test_merge_dictionary_preserving_with_another_dict_6(): void
    {
        //a->1, b->2, c->3, d->4 + 2->3, c->4, e->5, 4->d = a->1, b->3, c->3, 2->3, e->5
        
        $dict = Mappers::dictionary(['a' => 1, 'b' => 2, 'c' => 3, 'd' => 4]);
        
        $this->mergeDictionaries($dict, [2 => 3, 'c' => 4, 'e' => 5, 4 => 'd']);
        
        self::assertSame(1, $dict->map('a'));
        self::assertSame(3, $dict->map('b'));
        self::assertSame(3, $dict->map('c'));
        self::assertSame('d', $dict->map('d'));
        self::assertSame(5, $dict->map('e'));
        self::assertSame(3, $dict->map(2));
        self::assertSame('z', $dict->map('z'));
    }
    
    public function test_dictionary_mapper_cannot_merge_with_other_mappers(): void
    {
        self::assertFalse(Mappers::dictionary(['a' => 'b'])->mergeWith(Mappers::concat()));
        self::assertFalse(Mappers::dictionary(['a' => 'b', true])->mergeWith(Mappers::concat()));
    }
    
    private function examineMergedDictionary(Mapper $dict, int $step): void
    {
        switch ($step) {
            case 4: self::assertSame(4, $dict->map('d'));
            case 3: self::assertSame(3, $dict->map('c'));
            case 2: self::assertSame(2, $dict->map('b'));
            case 1: self::assertSame(1, $dict->map('a'));
        }
        
        self::assertSame('z', $dict->map('z'));
    }
    
    private function mergeDictionaries(Mapper $dict, array $other): void
    {
        self::assertTrue($dict->mergeWith(Mappers::dictionary($other)));
    }
    
    /**
     * @dataProvider getDataForTestOrderOfElementsFromStreamIsPreserved
     */
    #[DataProvider('getDataForTestOrderOfElementsFromStreamIsPreserved')]
    public function test_order_of_elements_from_stream_is_preserved(
        array $data, array $map1, array $map2, array $expected
    ): void
    {
        $first = Mappers::dictionary($map1);
        $second = Mappers::dictionary($map2);
        
        $result = Stream::from($data)->map($first)->toArrayAssoc();
        $result = Stream::from($result)->map($second)->toArrayAssoc();
        self::assertSame($expected, $result);
        
        self::assertTrue($first->mergeWith($second));
        $result = Stream::from($data)->map($first)->toArrayAssoc();
        self::assertSame($expected, $result);
    }

    public static function getDataForTestOrderOfElementsFromStreamIsPreserved(): \Generator
    {
        //data, map1, map2, expected
        
        yield 'a->1, b->2 + c->3, d->4 = a->1, b->2, c->3, d->4' => [
            ['a', 'b', 'c', 'd'],
            ['a' => 1, 'b' => 2], //1, 2, c, d
            ['c' => 3, 'd' => 4], //1, 2, 3, 4
            [1, 2, 3, 4]
        ];
        
        yield 'a->1, b->2 + b->3, c->3 = a->1, b->2, c->3' => [
            ['a', 'b', 'c', 'd', 'd', 'a', 'c', 'b'],
            ['a' => 1, 'b' => 2], // 1, 2, c, d, d, 1, c, 2
            ['b' => 3, 'c' => 3], // 1, 2, 3, d, d, 1, 3, 2
            [1, 2, 3, 'd', 'd', 1, 3, 2]
        ];
        
        yield 'a->1, b->2, c->2 + 2->3, d->4 = a->1, b->3, c->3, 2->3, d->4' => [
            ['a', 'b', 'c', 'd', 'a', 'c', 'b', 'd'],
            ['a' => 1, 'b' => 2, 'c' => 2], // 1, 2, 2, d, 1, 2, 2, d
            [2 => 3, 'd' => 4], // 1, 3, 3, 4, 1, 3, 3, 4
            [1, 3, 3, 4, 1, 3, 3, 4]
        ];
        
        yield 'a->1, b->2 + 2->b, 1->a = 0' => [
            ['a', 'b', 'c', 'a', 'b', 'c'],
            ['a' => 1, 'b' => 2], //1, 2, c, 1, 2, c
            [2 => 'b', 1 => 'a'], //a, b, c, a, b, c
            ['a', 'b', 'c', 'a', 'b', 'c']
        ];
        
        yield 'b->1, c->2 + 2->b, 1->c = b->c, c->b' => [
            ['a', 'b', 'c', 'd', 'd', 'c', 'b', 'a'],
            ['b' => 1, 'c' => 2], //a, 1, 2, d, d, 2, 1, a
            [2 => 'b', 1 => 'c'], //a, c, b, d, d, b, c, a
            ['a', 'c', 'b', 'd', 'd', 'b', 'c', 'a']
        ];
        
        yield 'a->1, b->2, c->3, d->4 + 2->3, c->4, e->5, 4->d = a->1, b->3, c->3, 2->3, e->5' => [
            ['a', 'b', 'c', 'd', 'e', 'a', 'b', 'c', 'd', 'e'],
            ['a' => 1, 'b' => 2, 'c' => 3, 'd' => 4], //1, 2, 3, 4, e, 1, 2, 3, 4, e
            [2 => 3, 'c' => 4, 'e' => 5, 4 => 'd'], //1, 3, 3, d, 5, 1, 3, 3, d, 5
            [1, 3, 3, 'd', 5, 1, 3, 3, 'd', 5]
        ];
        
        yield 'a->c, b->d + c->3, d->4' => [
            ['e', 'a', 'c', 'b'],
            ['a' => 'c', 'b' => 'd'], //e, c, c, d
            ['c' => 3, 'd' => 4], //e, 3, 3, 4
            ['e', 3, 3, 4]
        ];
        
        //a->1, b->2, c->3, d->4, e->f
        // + 2->b, 4->c, 3->b, f->g
        // = a->1, b->c, c->b, e->g, f->g
        yield 'complex_1' => [
            ['a', 'b', 'c', 'd', 'e', 'f', 'g', 'h'],
            ['a' => 1, 'b' => 2, 'c' => 3, 'd' => 4, 'e' => 'f'], //1, 2, 3, 4, f, f, g, h
            [2 => 'b', 4 => 'c', 3 => 'b', 'f' => 'g'], // 1, b, b, c, g, g, g, h
            [1, 'b', 'b', 'c', 'g', 'g', 'g', 'h']
        ];
        
        //a->1, b->2, c->3, d->4, e->f, g->5
        // + 2->b, 4->c, 3->b, f->g
        // = a->1, b->c, c->b, e->g, f->g
        yield 'complex_2' => [
            ['a', 'b', 'c', 'd', 'e', 'f', 'g', 'h'],
            ['a' => 1, 'b' => 2, 'c' => 3, 'd' => 4, 'e' => 'f', 'g' => 5], //1, 2, 3, 4, f, f, 5, h
            [2 => 'b', 4 => 'c', 3 => 'b', 'f' => 'g'], // 1, b, b, c, g, g, 5, h
            [1, 'b', 'b', 'c', 'g', 'g', 5, 'h']
        ];
    }
}