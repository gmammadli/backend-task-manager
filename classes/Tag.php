<?php
class Tag extends Lookup
{
    protected static function meta(): array
    {
        return ['tag', 'idTag', 'labelTag'];
    }

    /** Теги одной задачи. @return Tag[] */
    public static function forTask(int $idTask): array
    {
        $st = Database::get()->prepare(
            'SELECT t.idTag AS id, t.labelTag AS label
             FROM tag t JOIN task_tag tt ON tt.idTag = t.idTag
             WHERE tt.idTask = :id ORDER BY t.labelTag'
        );
        $st->execute([':id' => $idTask]);
        return array_map(fn($r) => new Tag((int)$r['id'], $r['label']), $st->fetchAll());
    }

    /** Находит тег по названию или создаёт новый. Возвращает его id. */
    public static function findOrCreate(string $label): int
    {
        $label = mb_strtolower(trim($label));
        $pdo = Database::get();
        $st = $pdo->prepare('SELECT idTag FROM tag WHERE labelTag = :l');
        $st->execute([':l' => $label]);
        $id = $st->fetchColumn();
        if ($id !== false) {
            return (int)$id;
        }
        $ins = $pdo->prepare('INSERT INTO tag (labelTag) VALUES (:l)');
        $ins->execute([':l' => $label]);
        return (int)$pdo->lastInsertId();
    }

    /** Превращает "exam, urgent,  exam" в уникальный массив ['exam','urgent']. */
    public static function parseInput(string $input): array
    {
        $parts = array_map(fn($p) => mb_strtolower(trim($p)), explode(',', $input));
        $parts = array_filter($parts, fn($p) => $p !== '' && mb_strlen($p) <= 30);
        return array_values(array_unique($parts));
    }
}
