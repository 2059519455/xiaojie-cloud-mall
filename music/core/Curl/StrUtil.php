<?php

namespace Curl;

class StrUtil
{
        // Return true when $haystack
    public static function startsWith($haystack, $needle)
    {
        return mb_substr($haystack, 0, mb_strlen($needle)) === $needle;
    }
}
