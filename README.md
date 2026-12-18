# Laravel Object Helper

Convert a PHP array, a `stdClass` or a JSON object string into a detached `stdClass`. Requires PHP 8.3+ and Laravel 11, 12 or 13.

```sh
composer require kfoobar/laravel-object:^1.0
```

```php
use KFoobar\Support\Facades\Obj;

$product = Obj::make(['price' => 1.0, 'details' => new stdClass()], true);
$record = Obj::make('{"id":922337203685477580812}', true);
```

## Conversion contract

| Input | Result |
| --- | --- |
| Associative PHP array or JSON object | A `stdClass` with the original properties |
| Empty `stdClass` or JSON `{}` | Empty `stdClass` |
| Object with sequential numeric property names | Object retaining the property names |
| Empty PHP array, top-level list or JSON scalar | `null`, or an exception in throwing mode |
| Nested JSON lists and objects | Arrays and `stdClass` objects respectively |
| Integral float such as `1.0` | PHP float |
| JSON integer outside the platform integer range | Decimal string containing every digit |

Decimal and exponent values use PHP floating-point precision. Nested values must be JSON-serializable. Malformed JSON, invalid UTF-8, recursive PHP values and serializer exceptions follow the chosen error mode.

`make(mixed $data, bool $throw = false): ?stdClass` returns `null` on conversion failure. With `$throw = true` it throws `KFoobar\Support\Exceptions\ObjectConversionException`. An underlying JSON or serializer exception is available through `getPrevious()`. Programming errors raised by a serializer propagate in both modes.

The facade uses `KFoobar\Support\ObjectHelper`. The converter can also be constructed directly and has no Laravel runtime dependency.

## Upgrading from 0.2.x

`make()` now uses the preserving conversion rules. Code relying on floats becoming integers, empty objects becoming arrays or large integers becoming floats should handle the types in the table. The `makePreserving()` entry point from 0.2.x still works. Subclasses overriding `make()` must declare a compatible nullable `stdClass` return type.

## License

[MIT](LICENSE)
