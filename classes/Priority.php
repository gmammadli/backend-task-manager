<?php
class Priority extends Lookup
{
    protected static function meta(): array
    {
        return ['priority', 'idPriority', 'labelPriority'];
    }

    public function cssClass(): string
    {
        return strtolower($this->label);
    }
}
