<?php
class Priority extends Lookup
{
    protected static function meta(): array
    {
        return ['priority', 'idPriority', 'labelPriority'];
    }

    /** CSS-класс для цветного бейджа: high / medium / low */
    public function cssClass(): string
    {
        return strtolower($this->label);
    }
}
