# Laravel Object Helper

Convert a PHP array, a `stdClass` or a JSON object string to a detached `stdClass`. The package supports PHP 7.3+ and Laravel 5.5–10.

```sh
composer require kfoobar/laravel-object:^0.2
```

## Conversion

```php
use KFoobar\Support\Facades\Obj;

$product = Obj::makePreserving(['price' => 1.0, 'details' => new stdClass()]);
$record = Obj::makePreserving('{"id":922337203685477580812}', true);
```

`makePreserving()` retains empty and numerically keyed objects, nested lists, integers and floats. JSON integers outside the platform's integer range become decimal strings. The root must represent an object. An empty PHP array and a JSON list return `null`. An empty `stdClass` and `'{}'` produce empty objects. Nested values must be JSON-serializable.

`Obj::make($data, $throw = false)` retains 0.2 conversion rules. For example, an integral PHP float can become an integer, an out-of-range JSON integer becomes a float, and a PHP object with sequential numeric properties can be interpreted as a list. Use `makePreserving()` when these distinctions matter.

Both methods return `null` for invalid input. Pass `true` to throw an exception with any JSON error as its cause. If a nested serializer throws an exception, `make()` propagates it in both modes. `makePreserving()` returns `null` or chains that exception in throwing mode. Programming errors raised by a serializer propagate. Outside Laravel, use `new KFoobar\Support\ObjectHelper()` directly.

## License

[MIT](LICENSE)
