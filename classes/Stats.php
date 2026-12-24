<?php
/**
 * Сводная статистика. Все расчёты идут через SQL-агрегаты (COUNT, SUM, GROUP BY).
 */
class Stats
{
    /** Общие числа по неархивным задачам. */
    public static function summary(): array
    {
        $done = Status::COMPLETED;
        $canc = Status::CANCELLED;
        $open = "NOT IN ($done, $canc)"; // задача ещё в работе
        $high = 1; // idPriority = High
        $sql = "SELECT
                  COUNT(*)                                                                  AS total,
                  COALESCE(SUM(idStatus $open), 0)                                          AS active,
                  COALESCE(SUM(idStatus = $done), 0)                                        AS completed,
                  COALESCE(SUM(idStatus = $canc), 0)                                        AS cancelled,
                  COALESCE(SUM(idStatus $open AND idPriority = $high), 0)                AS high,
                  COALESCE(SUM(idStatus $open AND dueDateTask < CURDATE()), 0)           AS overdue,
                  COALESCE(SUM(idStatus $open AND dueDateTask
                               BETWEEN CURDATE() AND CURDATE() + INTERVAL 7 DAY), 0)        AS upcoming,
                  COALESCE(SUM(idStatus = $done AND DATE(completedAtTask) = CURDATE()), 0)    AS completed_today
                FROM task WHERE isArchived = 0";
        $r = Database::get()->query($sql)->fetch();
        $r = array_map('intval', $r);
        // отменённые задачи в процент выполнения не входят
        $counted = $r['total'] - $r['cancelled'];
        $r['rate'] = $counted > 0 ? (int)round($r['completed'] / $counted * 100) : 0;
        return $r;
    }

    /** Количество задач по каждому статусу (включая статусы с нулём задач). */
    public static function byStatus(): array
    {
        return Database::get()->query(
            'SELECT s.idStatus AS id, s.labelStatus AS label, COUNT(t.idTask) AS n
             FROM status s
             LEFT JOIN task t ON t.idStatus = s.idStatus AND t.isArchived = 0
             GROUP BY s.idStatus, s.labelStatus
             ORDER BY s.idStatus'
        )->fetchAll();
    }
}