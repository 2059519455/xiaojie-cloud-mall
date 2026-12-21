<?php

namespace Curl;

class Decoder
{
        // Decode JSON
    public static function decodeJson()
    {
        $args = func_get_args();

        // Call json_decode() without
        if (version_compare(PHP_VERSION, '5.4.0', '<')) {
            $args = array_slice($args, 0, 3);
        }

        $response = call_user_func_array('json_decode', $args);
        if ($response === null) {
            $response = $args['0'];
        }
        return $response;
    }

        // Decode XML
    public static function decodeXml($response)
    {
        $xml_obj = @simplexml_load_string($response);
        if (!($xml_obj === false)) {
            $response = $xml_obj;
        }
        return $response;
    }
}
