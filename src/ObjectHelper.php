<?php

namespace KFoobar\Support;

use Exception;
use JsonException;
use stdClass;

class ObjectHelper
{
    /** @return stdClass|null */
    public function make($data, bool $throw = false)
    {
        $json = null;
        $cause = null;

        if (is_string($data)) {
            $json = $data;
        } elseif (is_array($data) || $data instanceof stdClass) {
            $json = json_encode($data);
            if ($throw && $json === false) {
                $cause = new JsonException(json_last_error_msg(), json_last_error());
            }

            if ($data instanceof stdClass) {
                // The original conversion treats sequential object properties as list entries.
                $json = json_encode(json_decode((string) $json, true));
            }
        }

        if ($json !== null) {
            $value = json_decode((string) $json);
            if ($value instanceof stdClass) {
                return $value;
            }

            if ($throw && $cause === null && json_last_error() !== JSON_ERROR_NONE) {
                $cause = new JsonException(json_last_error_msg(), json_last_error());
            }
        }

        if ($throw) {
            throw new Exception('Unable to transform the given input into an object.', 0, $cause);
        }

        return null;
    }

    public function makePreserving($data, bool $throw = false): ?stdClass
    {
        try {
            if (is_string($data)) {
                $json = $data;
            } elseif (is_array($data) || $data instanceof stdClass) {
                $json = json_encode($data, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION);
            } else {
                $json = 'null';
            }

            $value = json_decode($json, false, 512, JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);

            if ($value instanceof stdClass) {
                return $value;
            }
        } catch (Exception $exception) {
            if ($throw) {
                throw new Exception('Unable to transform the given input into an object.', 0, $exception);
            }

            return null;
        }

        if ($throw) {
            throw new Exception('Unable to transform the given input into an object.');
        }

        return null;
    }
}
