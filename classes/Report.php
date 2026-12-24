<?php
/**
 * Отчёты для страницы статистики. Все расчёты в SQL (агрегатные функции).
 * Фильтры: date_from, date_to (по дате создания), category, priority, status.
 */
class Report
{
    /** Белый список измерений: [таблица, колонка id, колонка названия]. */
    private const DIMENSIONS = [
        'status'   => ['status',   'idStatus',   'labelStatus'],
        'priority' => ['priority', 'idPriority', 'labelPriority'],
        'category' => ['category', 'idCategory', 'labelCategory'],
    ];

    /** @return array{0:string,1:array} [WHERE-условие, параметры] */
    private static function where(array $f): array
    {
        $w = ['1 = 1'];
        $p = [];

        foreach (['category' => 'idCategory', 'priority' => 'idPriority', 'status' => 'idStatus'] as $key => $col) {
            if (isset($f[$key]) && ctype_digit((string)$f[$key])) {
                $w[] = "t.$col = :$key";
                $p[":$key"] = (int)$f[$key];
            }
        }
        foreach (['date_from' => '>=', 'date_to' => '<='] as $key => $op) {
            $d = DateTime::createFromFormat('Y-m-d', (string)($f[$key] ?? ''));
            if ($d && $d->format('Y-m-d') === $f[$key]) {
                $w[] = "DATE(t.createdAtTask) $op :$key";
                $p[":$key"] = $f[$key];
            }
        }
        return [implode(' AND ', $w), $p];
    }

    private static function run(string $sql, array $params): array
    {
        $st = Database::get()->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    /** Ключевые показатели. */
    public static function kpis(array $f): array
    {
        [$where, $p] = self::where($f);
        $done = Status::COMPLETED;
        $canc = Status::CANCELLED;
        $r = self::run(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(t.idStatus = $done), 0) AS completed,
                    COALESCE(SUM(t.idStatus = $canc), 0) AS cancelled,
                    COALESCE(ROUND(AVG(t.completionTask)), 0) AS avg_completion,
                    COALESCE(SUM(t.idStatus NOT IN ($done, $canc) AND t.dueDateTask < CURDATE()), 0) AS overdue
             FROM task t WHERE $where", $p
        )[0];
        $r = array_map('intval', $r);
        // отменённые задачи в процент выполнения не входят
        $counted = $r['total'] - $r['cancelled'];
        $r['rate'] = $counted > 0 ? (int)round($r['completed'] / $counted * 100) : 0;
        return $r;
    }

    /** Распределение задач по статусу / приоритету / категории. */
    public static function distribution(string $dim, array $f): array
    {
        if (!isset(self::DIMENSIONS[$dim])) {
            throw new InvalidArgumentException('Unknown dimension');
        }
        [$table, $idCol, $labelCol] = self::DIMENSIONS[$dim];
        [$where, $p] = self::where($f);

        $rows = self::run(
            "SELECT l.`$labelCol` AS label, COUNT(t.idTask) AS n
             FROM task t JOIN `$table` l ON l.`$idCol` = t.`$idCol`
             WHERE $where
             GROUP BY l.`$idCol`, l.`$labelCol`
             ORDER BY l.`$idCol`", $p
        );
        return [
            'labels' => array_column($rows, 'label'),
            'values' => array_map('intval', array_column($rows, 'n')),
        ];
    }

    /** Продуктивность по месяцам: создано и завершено задач. */
    public static function monthly(array $f): array
    {
        [$where, $p] = self::where($f);
        $done = Status::COMPLETED;

        $created = self::run(
            "SELECT DATE_FORMAT(t.createdAtTask, '%Y-%m') AS ym, COUNT(*) AS n
             FROM task t WHERE $where GROUP BY ym ORDER BY ym", $p
        );
        $completed = self::run(
            "SELECT DATE_FORMAT(t.completedAtTask, '%Y-%m') AS ym, COUNT(*) AS n
             FROM task t WHERE $where AND t.idStatus = $done AND t.completedAtTask IS NOT NULL
             GROUP BY ym ORDER BY ym", $p
        );

        $c = array_column($created, 'n', 'ym');
        $d = array_column($completed, 'n', 'ym');
        $months = array_unique(array_merge(array_keys($c), array_keys($d)));
        sort($months);

        return [
            'labels'    => $months,
            'created'   => array_map(fn($m) => (int)($c[$m] ?? 0), $months),
            'completed' => array_map(fn($m) => (int)($d[$m] ?? 0), $months),
        ];
    }
}