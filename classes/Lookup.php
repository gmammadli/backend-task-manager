<?php
/**
 * Базовый класс для простых справочников (id + название).
 * Имена таблиц и колонок задаются в наследниках в коде,
 * а все значения от пользователя идут только через prepared statements.
 */
abstract class Lookup
{
    public function __construct(
        protected int $id,
        protected string $label
    ) {}

    /** @return array{0:string,1:string,2:string} [таблица, колонка id, колонка названия] */
    abstract protected static function meta(): array;

    public function getId(): int      { return $this->id; }
    public function getLabel(): string { return $this->label; }

    /** @return static[] */
    public static function all(): array
    {
        [$table, $idCol, $labelCol] = static::meta();
        $rows = Database::get()
            ->query("SELECT `$idCol` AS id, `$labelCol` AS label FROM `$table` ORDER BY `$idCol`")
            ->fetchAll();
        return array_map(fn($r) => new static((int)$r['id'], $r['label']), $rows);
    }

    public static function find(int $id): ?static
    {
        [$table, $idCol, $labelCol] = static::meta();
        $st = Database::get()->prepare(
            "SELECT `$idCol` AS id, `$labelCol` AS label FROM `$table` WHERE `$idCol` = :id"
        );
        $st->execute([':id' => $id]);
        $r = $st->fetch();
        return $r ? new static((int)$r['id'], $r['label']) : null;
    }

    public static function exists(int $id): bool
    {
        return static::find($id) !== null;
    }
}
