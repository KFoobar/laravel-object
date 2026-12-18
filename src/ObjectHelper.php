<?php

namespace KFoobar\Support;

use Exception;
use KFoobar\Support\Exceptions\ObjectConversionException;
use stdClass;

class ObjectHelper
{
    /** @throws ObjectConversionException */
    public function make(mixed $data, bool $throw = false): ?stdClass
    {
        try {
            $json = match (true) {
                is_string($data) => $data,
                is_array($data), $data instanceof stdClass => json_encode($data, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION),
                default => throw new ObjectConversionException('Expected an array, a JSON string or a stdClass.'),
            };

            $value = json_decode($json, false, 512, JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);

            if (!$value instanceof stdClass) {
                throw new ObjectConversionException('The root must represent an object.');
            }

            return $value;
        } catch (Exception $exception) {
            if (!$throw) {
                return null;
            }

            if ($exception instanceof ObjectConversionException) {
                throw $exception;
            }

            throw new ObjectConversionException('Unable to convert the input to an object.', 0, $exception);
        }
    }

    public function makePreserving(mixed $data, bool $throw = false): ?stdClass
    {
        return $this->make($data, $throw);
    }
}
