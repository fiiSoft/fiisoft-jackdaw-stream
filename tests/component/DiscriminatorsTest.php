<?php declare(strict_types=1);

namespace FiiSoft\Test\Jackdaw;

use FiiSoft\Jackdaw\Discriminator\Alternately;
use FiiSoft\Jackdaw\Discriminator\Discriminators;
use FiiSoft\Jackdaw\Discriminator\Exception\DiscriminatorExceptionFactory;
use FiiSoft\Jackdaw\Exception\InvalidParamException;
use FiiSoft\Jackdaw\Exception\UnsupportedValueException;
use FiiSoft\Jackdaw\Filter\Filters;
use FiiSoft\Jackdaw\Internal\Check;
use FiiSoft\Jackdaw\Mapper\Mappers;
use FiiSoft\Jackdaw\Memo\Memo;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DiscriminatorsTest extends TestCase
{
    /**
     * @dataProvider getDataForTestGetAdapterThrowsExceptionOnInvalidArgument
     */
    #[DataProvider('getDataForTestGetAdapterThrowsExceptionOnInvalidArgument')]
    public function test_getAdapter_throws_exception_on_invalid_argument($discriminator): void
    {
        $this->expectExceptionObject(InvalidParamException::byName('discriminator'));
        
        Discriminators::getAdapter($discriminator);
    }
    
    public static function getDataForTestGetAdapterThrowsExceptionOnInvalidArgument(): array
    {
        return [
            [[]], //empty array
            ['foo'], //any string
            [1], //any int
        ];
    }
    
    public function test_getAdapter_returns_Alternately_discriminator_when_simple_array_is_passed(): void
    {
        self::assertInstanceOf(Alternately::class, Discriminators::getAdapter(['foo', 'bar']));
    }
    
    public function test_GenericDiscriminator_throws_exception_when_callable_accepts_wrong_number_of_arguments(): void
    {
        $this->expectExceptionObject(DiscriminatorExceptionFactory::invalidParamClassifier(3));
        
        Discriminators::getAdapter(static fn($a,$b,$c): bool => true)->classify(15, 1);
    }
    
    public function test_GenericDiscriminator_can_call_callable_with_two_arguments(): void
    {
        self::assertSame('151', Discriminators::getAdapter(static fn($a, $b): string => $a.$b)->classify(15, 1));
    }
    
    public function test_EvenOdd_can_evaluate_key(): void
    {
        self::assertSame('odd', Discriminators::evenOdd(Check::KEY)->classify('a', 5));
        self::assertSame('even', Discriminators::evenOdd(Check::KEY)->classify('a', 6));
    }
    
    public function test_EvenOdd_can_evaluate_both_value_and_key_together(): void
    {
        foreach ([Check::BOTH, Check::ANY] as $mode) {
            $evenOdd = Discriminators::evenOdd($mode);
    
            self::assertSame('even_even', $evenOdd->classify(4, 4));
            self::assertSame('odd_odd', $evenOdd->classify(3, 3));
            self::assertSame('even_odd', $evenOdd->classify(4, 3));
            self::assertSame('odd_even', $evenOdd->classify(3, 4));
        }
    }
    
    public function test_Condition_can_be_used_as_Discriminator(): void
    {
        $discriminator = Discriminators::getAdapter(Filters::getAdapter(static fn(int $v): bool => $v === 1));
        
        self::assertTrue($discriminator->classify(1, 1));
        self::assertFalse($discriminator->classify(2, 1));
    }
    
    public function test_field_of_array_can_be_used_as_Discriminator_thanks_to_dedicated_methods(): void
    {
        $discriminator = Discriminators::prepare('sex');
        self::assertSame('male', $discriminator->classify(['sex' => 'male']));
        
        $discriminator = Discriminators::byField('sex');
        self::assertSame('female', $discriminator->classify(['sex' => 'female']));
    }
    
    public function test_key_of_stream_element_can_be_used_as_discriminator(): void
    {
        self::assertSame('bbb', Discriminators::byKey()->classify('aaa', 'bbb'));
    }
    
    public function test_Mapper_can_be_used_as_Discriminator(): void
    {
        $discriminator = Discriminators::getAdapter(Mappers::field('gender'));
        
        self::assertSame('man', $discriminator->classify(['id' => 5, 'gender' => 'man']));
        self::assertSame('woman', $discriminator->classify(['id' => 7, 'gender' => 'woman']));
    }
    
    public function test_Alternately_throws_exception_when_argument_classifiers_is_empy(): void
    {
        $this->expectExceptionObject(InvalidParamException::byName('classifiers'));
        
        Discriminators::alternately([]);
    }
    
    public function test_Alternately_discriminator(): void
    {
        $discriminator = Discriminators::alternately(['one', 'two', 'three']);
        
        $classifiers = [];
        
        for ($i = 0; $i < 8; ++$i) {
            $classifiers[] = $discriminator->classify('any', 'thing');
        }
        
        self::assertSame(['one', 'two', 'three', 'one', 'two', 'three', 'one', 'two'], $classifiers);
    }
    
    public function test_YesNo_throws_exception_when_arguments_yes_and_no_are_the_same(): void
    {
        $this->expectExceptionObject(DiscriminatorExceptionFactory::paramsYesAndNoCannotBeTheSame());
        
        Discriminators::yesNo('is_string', 'foo', 'foo');
    }
    
    public function test_YesNo_throws_exception_when_param_yes_is_empty_string(): void
    {
        $this->expectExceptionObject(InvalidParamException::byName('yes'));
        
        Discriminators::yesNo('is_string', '', 'foo');
    }
    
    public function test_YesNo_throws_exception_when_param_no_is_empty_string(): void
    {
        $this->expectExceptionObject(InvalidParamException::byName('no'));
        
        Discriminators::yesNo('is_string', 'foo', '');
    }
    
    public function test_DayOfWeek_throws_exception_when_argument_is_invalid(): void
    {
        $this->expectExceptionObject(UnsupportedValueException::cannotCastNonTimeObjectToString('foo'));
        
        Discriminators::dayOfWeek()->classify('foo');
    }
    
    public function test_yesNo_equals(): void
    {
        $sut = Discriminators::yesNo('is_string');
        
        self::assertTrue($sut->equals($sut));
        self::assertTrue($sut->equals(Discriminators::yesNo('is_string')));
        
        self::assertFalse($sut->equals(Discriminators::yesNo('is_string', 'y')));
        self::assertFalse($sut->equals(Discriminators::yesNo('is_string', 'yes', 'n')));
        self::assertFalse($sut->equals(Discriminators::yesNo('\is_string')));
        
        $sut1 = Discriminators::yesNo(static fn($v): bool => \is_string($v));
        $sut2 = Discriminators::yesNo(static fn($v): bool => \is_string($v));
        
        self::assertFalse($sut1->equals($sut2));
        
        $callable = static fn($v): bool => \is_string($v);
        $sut1 = Discriminators::yesNo($callable);
        $sut2 = Discriminators::yesNo($callable);
        
        self::assertTrue($sut1->equals($sut2));
        
        self::assertFalse($sut->equals(Discriminators::byValue()));
    }
    
    public function test_readFrom_equals(): void
    {
        $v1 = 1;
        $sut1 = Discriminators::readFrom($v1);
        $sut2 = Discriminators::readFrom($v1);
        
        $v2 = 1;
        $sut3 = Discriminators::readFrom($v2);
        
        self::assertTrue($sut1->equals($sut1));
        self::assertTrue($sut1->equals($sut2));
        
        self::assertFalse($sut1->equals($sut3));
        
        self::assertFalse($sut3->equals(Discriminators::byKey()));
    }
    
    public function test_alternately_equals(): void
    {
        $sut1 = Discriminators::alternately(['a', 1]);
        $sut2 = Discriminators::alternately(['a']);
        $sut3 = Discriminators::alternately(['a', 1]);
        
        self::assertTrue($sut1->equals($sut1));
        self::assertTrue($sut1->equals($sut3));
        
        self::assertFalse($sut1->equals($sut2));
        self::assertFalse($sut1->equals(Discriminators::byValue()));
    }
    
    public function test_byValue_equals(): void
    {
        $sut1 = Discriminators::byValue();
        $sut2 = Discriminators::byValue();
        $sut3 = Discriminators::byKey();
        
        self::assertTrue($sut1->equals($sut1));
        self::assertTrue($sut1->equals($sut2));
        
        self::assertFalse($sut1->equals($sut3));
    }
    
    public function test_byField_equals(): void
    {
        $sut1 = Discriminators::byField('a');
        $sut2 = Discriminators::byField('a');
        $sut3 = Discriminators::byField('a', 'b');
        $sut4 = Discriminators::byField('b');
        
        self::assertTrue($sut1->equals($sut1));
        self::assertTrue($sut1->equals($sut2));
        
        self::assertFalse($sut1->equals($sut3));
        self::assertFalse($sut1->equals($sut4));
        self::assertFalse($sut1->equals(Discriminators::byValue()));
    }
    
    public function test_FilterAdapter_equals(): void
    {
        $sut1 = Discriminators::getAdapter(Filters::isString());
        $sut2 = Discriminators::getAdapter(Filters::isString());
        $sut3 = Discriminators::getAdapter(Filters::isBool());
        $sut4 = Discriminators::byValue();
        
        self::assertTrue($sut1->equals($sut1));
        self::assertTrue($sut1->equals($sut2));
        
        self::assertFalse($sut1->equals($sut3));
        self::assertFalse($sut1->equals($sut4));
    }
    
    public function test_MapperAdapter_equals(): void
    {
        $sut1 = Discriminators::getAdapter(Mappers::split());
        $sut2 = Discriminators::getAdapter(Mappers::split());
        $sut3 = Discriminators::getAdapter(Mappers::concat());
        $sut4 = Discriminators::byValue();
        
        self::assertTrue($sut1->equals($sut1));
        self::assertTrue($sut1->equals($sut2));
        
        self::assertFalse($sut1->equals($sut3));
        self::assertFalse($sut1->equals($sut4));
    }
    
    public function test_MemoReaderAdapter_equals(): void
    {
        $memo1 = Memo::value();
        $memo2 = Memo::value();
        $memo3 = Memo::key();
        
        $sut1 = Discriminators::getAdapter($memo1);
        $sut2 = Discriminators::getAdapter($memo1);
        $sut3 = Discriminators::getAdapter($memo3);
        $sut4 = Discriminators::byValue();
        $sut5 = Discriminators::getAdapter($memo2);
        
        self::assertTrue($sut1->equals($sut1));
        self::assertTrue($sut1->equals($sut2));
        
        self::assertFalse($sut1->equals($sut3));
        self::assertFalse($sut1->equals($sut4));
        self::assertFalse($sut1->equals($sut5));
    }
}