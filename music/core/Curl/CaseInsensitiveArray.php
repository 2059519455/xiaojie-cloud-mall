<?php

namespace Curl;

class CaseInsensitiveArray implements \ArrayAccess, \Countable, \Iterator
{

    
    private $data = array();

    
    private $keys = array();

        // Construct
    public function __construct(array $initial = null)
    {
        if ($initial !== null) {
            foreach ($initial as $key => $value) {
                $this->offsetSet($key, $value);
            }
        }
    }

        // Offset Set
    public function offsetSet($offset, $value)
    {
        if ($offset === null) {
            $this->data[] = $value;
        } else {
            $offsetlower = strtolower($offset);
            $this->data[$offsetlower] = $value;
            $this->keys[$offsetlower] = $offset;
        }
    }

        // Offset Exists
    public function offsetExists($offset)
    {
        return (bool) array_key_exists(strtolower($offset), $this->data);
    }

        // Offset Unset
    public function offsetUnset($offset)
    {
        $offsetlower = strtolower($offset);
        unset($this->data[$offsetlower]);
        unset($this->keys[$offsetlower]);
    }

        // Offset Get
    public function offsetGet($offset)
    {
        $offsetlower = strtolower($offset);
        return isset($this->data[$offsetlower]) ? $this->data[$offsetlower] : null;
    }

        // Count
    public function count()
    {
        return (int) count($this->data);
    }

        // Current
    public function current()
    {
        return current($this->data);
    }

        // Next
    public function next()
    {
        next($this->data);
    }

        // Key
    public function key()
    {
        $key = key($this->data);
        return isset($this->keys[$key]) ? $this->keys[$key] : $key;
    }

        // Valid
    public function valid()
    {
        return (bool) !(key($this->data) === null);
    }

        // Rewind
    public function rewind()
    {
        reset($this->data);
    }
}
