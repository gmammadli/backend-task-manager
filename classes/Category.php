<?php
class Category extends Lookup
{
    protected static function meta(): array
    {
        return ['category', 'idCategory', 'labelCategory'];
    }
}
