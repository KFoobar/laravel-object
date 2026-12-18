<?php

namespace KFoobar\Support\Test\Unit;

use Exception;
use JsonException;
use JsonSerializable;
use KFoobar\Support\Facades\Obj;
use RuntimeException;
use stdClass;
use TypeError;

class ConversionTest extends TestCase
{
    public function testPreservingConversionRetainsEmptyObjectsNumericPropertyNamesAndLists(): void
    {
        $input = (object) ['empty' => (object) [], 'numbers' => (object) ['first', 'second'], 'list' => [1, 2]];
        $object = Obj::makePreserving($input, true);

        $this->assertInstanceOf(stdClass::class, $object->empty);
        $this->assertInstanceOf(stdClass::class, $object->numbers);
        $this->assertSame('first', $object->numbers->{'0'});
        $this->assertSame([1, 2], $object->list);
        $this->assertNotSame($input, $object);
        $this->assertInstanceOf(stdClass::class, Obj::makePreserving(new stdClass()));
        $this->assertInstanceOf(stdClass::class, Obj::makePreserving('{}'));
        $this->assertNull(Obj::makePreserving([]));
        $this->assertNull(Obj::makePreserving('[1,2]'));
    }

    public function testNumbersKeepTheirTypesAndLargeIntegersKeepEveryDigit(): void
    {
        $object = Obj::makePreserving(['price' => 1.0, 'count' => 1], true);
        $this->assertSame(1.0, $object->price);
        $this->assertSame(1, $object->count);
        $this->assertSame('922337203685477580812', Obj::makePreserving('{"id":922337203685477580812}')->id);
    }

    public function testMakeRetainsThePublishedNumericAndRootSemantics(): void
    {
        $this->assertNull(Obj::make(new stdClass()));
        $this->assertNull(Obj::make((object) ['first', 'second']));
        $this->assertSame([], Obj::make((object) ['empty' => new stdClass()])->empty);
        $this->assertSame(1, Obj::make(['amount' => 1.0])->amount);
        $this->assertTrue(is_float(Obj::make('{"id":922337203685477580812}')->id));
        $this->assertInstanceOf(stdClass::class, Obj::make('{}'));
    }

    public function testConversionFailuresRespectTheThrowFlagAndKeepTheirCause(): void
    {
        $recursive = new stdClass();
        $recursive->self = $recursive;

        foreach (['make', 'makePreserving'] as $method) {
            foreach (['{', $recursive, ['value' => INF], ['value' => "\xff"]] as $input) {
                $this->assertNull(Obj::$method($input));
                try {
                    Obj::$method($input, true);
                } catch (Exception $error) {
                    $this->assertInstanceOf(Exception::class, $error->getPrevious());
                    continue;
                }
                $this->fail('Expected a conversion exception.');
            }
        }
    }

    public function testSerializerExceptionsKeepTheirIdentityInMake(): void
    {
        foreach ([new RuntimeException('Serializer failed'), new JsonException('Serializer failed')] as $failure) {
            $serializer = new class($failure) implements JsonSerializable {
                private $failure;

                public function __construct(Exception $failure)
                {
                    $this->failure = $failure;
                }

                public function jsonSerialize(): array
                {
                    throw $this->failure;
                }
            };

            foreach ([['value' => $serializer], (object) ['value' => $serializer]] as $input) {
                foreach ([false, true] as $throw) {
                    try {
                        Obj::make($input, $throw);
                    } catch (Exception $error) {
                        $this->assertSame($failure, $error);
                        continue;
                    }
                    $this->fail('Expected the serializer exception.');
                }

                $this->assertNull(Obj::makePreserving($input));
                try {
                    Obj::makePreserving($input, true);
                } catch (Exception $error) {
                    $this->assertSame($failure, $error->getPrevious());
                    continue;
                }
                $this->fail('Expected a conversion exception.');
            }
        }
    }

    public function testProgrammingErrorsRemainVisible(): void
    {
        $serializer = new class implements JsonSerializable {
            public function jsonSerialize(): array
            {
                throw new TypeError('fixture type error');
            }
        };

        $this->expectException(TypeError::class);
        Obj::makePreserving(['value' => $serializer]);
    }
}
