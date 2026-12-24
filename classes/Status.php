<?php
class Status extends Lookup
{
    public const PENDING     = 1;
    public const IN_PROGRESS = 2;
    public const COMPLETED   = 3;
    public const ON_HOLD     = 4;
    public const CANCELLED   = 5;

    protected static function meta(): array
    {
        return ['status', 'idStatus', 'labelStatus'];
    }

    public function isCompleted(): bool
    {
        return $this->id === self::COMPLETED;
    }

    /** CSS-класс: pending / in-progress / completed / on-hold */
    public function cssClass(): string
    {
        return str_replace(' ', '-', strtolower($this->label));
    }
}