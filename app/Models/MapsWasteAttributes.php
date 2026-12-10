<?php

namespace App\Models;

trait MapsWasteAttributes
{
    public function getAttribute($key)
    {
        return parent::getAttribute(static::COLUMN_NAMES[$key] ?? $key);
    }

    public function setAttribute($key, $value)
    {
        return parent::setAttribute(static::COLUMN_NAMES[$key] ?? $key, $value);
    }
}
