<?php

declare(strict_types=1);

namespace Tweakwise\Magento2Tweakwise\Model\Serializer;

use InvalidArgumentException;
use Magento\Framework\Serialize\Serializer\Json;

/**
 * JSON serializer whose output is safe to print in a script block and in a single- or double-quoted
 * HTML attribute, because <, >, ', " and & inside strings are encoded as \u00XX escapes.
 */
class JsonHexAll extends Json
{
    /**
     * @param string|int|float|bool|array|null $data
     * @return string
     * @throws InvalidArgumentException
     */
    public function serialize($data): string
    {
        $result = json_encode($data, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
        if ($result === false) {
            throw new InvalidArgumentException('Unable to serialize value. Error: ' . json_last_error_msg());
        }

        return $result;
    }
}
