<?php
/**
 * Задача: чтение, фильтрация, создание, изменение, удаление, архив, теги.
 */
class Task
{
    /** Белый список сортировки: ORDER BY нельзя параметризовать, поэтому только известные колонки. */
    public const SORTABLE = [
        'title'      => 't.titleTask',
        'category'   => 'c.labelCategory',
        'priority'   => 't.idPriority',
        'status'     => 't.idStatus',
        'due'        => 't.dueDateTask',
        'created'    => 't.createdAtTask',
        'completion' => 't.completionTask',
    ];

    private const BASE_SQL =
        'SELECT t.*, p.labelPriority, c.labelCategory, s.labelStatus,
                GROUP_CONCAT(tg.labelTag ORDER BY tg.labelTag SEPARATOR ",") AS tagList
         FROM task t
         JOIN priority p ON p.idPriority = t.idPriority
         JOIN category c ON c.idCategory = t.idCategory
         JOIN status   s ON s.idStatus   = t.idStatus
         LEFT JOIN task_tag tt ON tt.idTask = t.idTask
         LEFT JOIN tag tg      ON tg.idTag  = tt.idTag';

    private const GROUP_SQL =
        ' GROUP BY t.idTask, p.labelPriority, c.labelCategory, s.labelStatus';

    public function __construct(
        public readonly int $id,
        public readonly string $title,
        public readonly ?string $description,
        public readonly ?string $dueDate,
        public readonly string $createdAt,
        public readonly ?string $updatedAt,
        public readonly int $completion,
        public readonly bool $isArchived,
        public readonly int $idPriority,
        public readonly int $idCategory,
        public readonly int $idStatus,
        public readonly string $priorityLabel,
        public readonly string $categoryLabel,
        public readonly string $statusLabel,
        public readonly array $tags
    ) {}

    private static function fromRow(array $r): self
    {
        return new self(
            (int)$r['idTask'], $r['titleTask'], $r['descriptionTask'], $r['dueDateTask'],
            $r['createdAtTask'], $r['updatedAtTask'], (int)$r['completionTask'],
            (bool)$r['isArchived'], (int)$r['idPriority'], (int)$r['idCategory'], (int)$r['idStatus'],
            $r['labelPriority'], $r['labelCategory'], $r['labelStatus'],
            $r['tagList'] !== null && $r['tagList'] !== '' ? explode(',', $r['tagList']) : []
        );
    }

    // ---------- Вспомогательные методы ----------

    public function isOverdue(): bool
    {
        return $this->dueDate !== null
            && $this->dueDate < date('Y-m-d')
            && !in_array($this->idStatus, [Status::COMPLETED, Status::CANCELLED], true);
    }

    public function priorityClass(): string { return strtolower($this->priorityLabel); }
    public function statusClass(): string   { return str_replace(' ', '-', strtolower($this->statusLabel)); }

    // ---------- Чтение ----------

    public static function find(int $id): ?self
    {
        $st = Database::get()->prepare(self::BASE_SQL . ' WHERE t.idTask = :id' . self::GROUP_SQL);
        $st->execute([':id' => $id]);
        $r = $st->fetch();
        return $r ? self::fromRow($r) : null;
    }

    /**
     * Поиск с фильтрами. Ключи $f: q, priority, category, status, tag,
     * date_from, date_to, overdue. Все значения идут через prepared statements.
     * @return self[]
     */
    public static function search(array $f = [], string $sort = 'due', string $dir = 'asc', bool $archived = false): array
    {
        $where  = ['t.isArchived = :arch'];
        $params = [':arch' => $archived ? 1 : 0];

        $q = trim((string)($f['q'] ?? ''));
        if ($q !== '') {
            // В emulate_prepares=false одно имя параметра нельзя использовать дважды
            $where[] = '(t.titleTask LIKE :q1 OR t.descriptionTask LIKE :q2
                         OR EXISTS (SELECT 1 FROM task_tag qx JOIN tag qy ON qy.idTag = qx.idTag
                                    WHERE qx.idTask = t.idTask AND qy.labelTag LIKE :q3))';
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
        }

        foreach (['priority' => 'idPriority', 'category' => 'idCategory', 'status' => 'idStatus'] as $key => $col) {
            if (isset($f[$key]) && ctype_digit((string)$f[$key])) {
                $where[] = "t.$col = :$key";
                $params[":$key"] = (int)$f[$key];
            }
        }

        $tag = trim((string)($f['tag'] ?? ''));
        if ($tag !== '') {
            $where[] = 'EXISTS (SELECT 1 FROM task_tag x JOIN tag y ON y.idTag = x.idTag
                                WHERE x.idTask = t.idTask AND y.labelTag = :tag)';
            $params[':tag'] = mb_strtolower($tag);
        }

        foreach (['date_from' => '>=', 'date_to' => '<='] as $key => $op) {
            $d = DateTime::createFromFormat('Y-m-d', (string)($f[$key] ?? ''));
            if ($d && $d->format('Y-m-d') === $f[$key]) {
                $where[] = "t.dueDateTask $op :$key";
                $params[":$key"] = $f[$key];
            }
        }

        if (!empty($f['overdue'])) {
            $where[] = 't.dueDateTask < CURDATE() AND t.idStatus NOT IN (' . Status::COMPLETED . ', ' . Status::CANCELLED . ')';
        }

        $col = self::SORTABLE[$sort] ?? self::SORTABLE['due'];
        $dir = strtolower($dir) === 'desc' ? 'DESC' : 'ASC';

        $sql = self::BASE_SQL . ' WHERE ' . implode(' AND ', $where) . self::GROUP_SQL
             . " ORDER BY ($col IS NULL) ASC, $col $dir, t.idTask DESC";

        $st = Database::get()->prepare($sql);
        $st->execute($params);
        return array_map([self::class, 'fromRow'], $st->fetchAll());
    }

    // ---------- Валидация ----------

    /** Превращает "25.12.2026" или "2026-12-25" в "2026-12-25". Неверная дата даёт null. */
    public static function parseDate(string $value): ?string
    {
        if (preg_match('/^(\d{1,2})\.(\d{1,2})\.(\d{4})$/', $value, $m)) {
            [$d, $mo, $y] = [(int)$m[1], (int)$m[2], (int)$m[3]];
        } elseif (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m)) {
            [$y, $mo, $d] = [(int)$m[1], (int)$m[2], (int)$m[3]];
        } else {
            return null;
        }
        return checkdate($mo, $d, $y) ? sprintf('%04d-%02d-%02d', $y, $mo, $d) : null;
    }

    /**
     * Проверяет и очищает данные формы.
     * @param string $createdDate дата создания Y-m-d (для новой задачи сегодня)
     * @return array{0:array,1:array} [ошибки, очищенные данные]
     */
    public static function validate(array $in, string $createdDate): array
    {
        $errors = [];

        $title = trim((string)($in['title'] ?? ''));
        if ($title === '') {
            $errors['title'] = 'Title is required.';
        } elseif (mb_strlen($title) > 100) {
            $errors['title'] = 'Title must be at most 100 characters.';
        }

        $desc = trim((string)($in['description'] ?? ''));
        if (mb_strlen($desc) > 255) {
            $errors['description'] = 'Description must be at most 255 characters.';
        }

        $due = trim((string)($in['due_date'] ?? ''));
        if ($due !== '') {
            $iso = self::parseDate($due);          // принимает 25.12.2026 и 2026-12-25
            if ($iso === null) {
                $errors['due_date'] = 'Invalid date. Use dd.mm.yyyy.';
            } elseif ($iso < $createdDate) {
                $errors['due_date'] = 'Due date cannot be before the creation date.';
            } else {
                $due = $iso;
            }
        }

        $idPriority = (int)($in['priority'] ?? 0);
        if (!Priority::exists($idPriority)) $errors['priority'] = 'Choose a valid priority.';

        $idCategory = (int)($in['category'] ?? 0);
        if (!Category::exists($idCategory)) $errors['category'] = 'Choose a valid category.';

        $idStatus = (int)($in['status'] ?? Status::PENDING);
        if (!Status::exists($idStatus)) $errors['status'] = 'Choose a valid status.';

        $completionRaw = $in['completion'] ?? 0;
        $completion = filter_var($completionRaw, FILTER_VALIDATE_INT);
        if ($completion === false || $completion < 0 || $completion > 100) {
            $errors['completion'] = 'Completion must be between 0 and 100.';
            $completion = 0;
        }

        $tags = Tag::parseInput((string)($in['tags'] ?? ''));
        if (count($tags) > 10) $errors['tags'] = 'Maximum 10 tags.';

        return [$errors, [
            'title'       => $title,
            'description' => $desc === '' ? null : $desc,
            'due_date'    => $due === '' ? null : $due,
            'idPriority'  => $idPriority,
            'idCategory'  => $idCategory,
            'idStatus'    => $idStatus,
            'completion'  => $completion,
            'tags'        => $tags,
        ]];
    }

    // ---------- Бизнес-правила ----------

    /**
     * Согласует статус и процент выполнения.
     * @param self|null $old задача до изменения (null при создании)
     */
    private static function applyRules(array $d, ?self $old): array
    {
        $wasDone = $old !== null && $old->idStatus === Status::COMPLETED;
        $isDone  = $d['idStatus'] === Status::COMPLETED;

        if ($isDone && !$wasDone) {
            $d['completion'] = 100;                       // стала Completed, значит 100%
        } elseif ($isDone && $wasDone && $d['completion'] < 100) {
            $d['idStatus'] = $d['completion'] > 0 ? Status::IN_PROGRESS : Status::PENDING; // процент снизили
        } elseif (!$isDone && $wasDone && $d['completion'] === 100) {
            $d['completion'] = 0;                         // задачу переоткрыли
        } elseif (!$isDone && $d['completion'] === 100) {
            $d['idStatus'] = Status::COMPLETED;           // 100% значит Completed
        }

        if ($d['idStatus'] === Status::PENDING && $d['completion'] > 0) {
            $d['idStatus'] = Status::IN_PROGRESS;         // начата работа
        }
        return $d;
    }

    // ---------- Запись ----------

    public static function create(array $d): int
    {
        $d   = self::applyRules($d, null);
        $pdo = Database::get();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare(
                'INSERT INTO task (titleTask, descriptionTask, dueDateTask, createdAtTask, updatedAtTask,
                                   completedAtTask, completionTask, isArchived, idPriority, idCategory, idStatus)
                 VALUES (:title, :descr, :due, NOW(), NOW(),
                         IF(:done = 1, NOW(), NULL), :compl, 0, :prio, :cat, :stat)'
            );
            $st->execute([
                ':title' => $d['title'], ':descr' => $d['description'], ':due' => $d['due_date'],
                ':compl' => $d['completion'], ':prio' => $d['idPriority'],
                ':cat' => $d['idCategory'], ':stat' => $d['idStatus'],
                ':done' => $d['idStatus'] === Status::COMPLETED ? 1 : 0,
            ]);
            $id = (int)$pdo->lastInsertId();
            self::syncTags($pdo, $id, $d['tags']);
            $pdo->commit();
            return $id;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function update(int $id, array $d): bool
    {
        $old = self::find($id);
        if ($old === null) return false;

        $d   = self::applyRules($d, $old);
        $pdo = Database::get();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare(
                'UPDATE task SET titleTask = :title, descriptionTask = :descr, dueDateTask = :due,
                        updatedAtTask = NOW(),
                        completedAtTask = IF(:done = 1, COALESCE(completedAtTask, NOW()), NULL),
                        completionTask = :compl,
                        idPriority = :prio, idCategory = :cat, idStatus = :stat
                 WHERE idTask = :id'
            );
            $st->execute([
                ':title' => $d['title'], ':descr' => $d['description'], ':due' => $d['due_date'],
                ':compl' => $d['completion'], ':prio' => $d['idPriority'],
                ':cat' => $d['idCategory'], ':stat' => $d['idStatus'], ':id' => $id,
                ':done' => $d['idStatus'] === Status::COMPLETED ? 1 : 0,
            ]);
            self::syncTags($pdo, $id, $d['tags']);
            $pdo->commit();
            return true;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /** Быстрая смена статуса (из дашборда) с теми же бизнес-правилами. */
    public static function setStatus(int $id, int $idStatus): bool
    {
        $t = self::find($id);
        if ($t === null || !Status::exists($idStatus)) return false;

        return self::update($id, [
            'title' => $t->title, 'description' => $t->description, 'due_date' => $t->dueDate,
            'idPriority' => $t->idPriority, 'idCategory' => $t->idCategory,
            'idStatus' => $idStatus, 'completion' => $t->completion, 'tags' => $t->tags,
        ]);
    }

    public static function setArchived(int $id, bool $archived): bool
    {
        $st = Database::get()->prepare(
            'UPDATE task SET isArchived = :a, updatedAtTask = NOW() WHERE idTask = :id'
        );
        $st->execute([':a' => $archived ? 1 : 0, ':id' => $id]);
        return $st->rowCount() > 0;
    }

    public static function delete(int $id): bool
    {
        $st = Database::get()->prepare('DELETE FROM task WHERE idTask = :id'); // task_tag удалится каскадом
        $st->execute([':id' => $id]);
        return $st->rowCount() > 0;
    }

    /** Пересоздаёт связи many-to-many задачи с тегами. */
    private static function syncTags(PDO $pdo, int $idTask, array $labels): void
    {
        $pdo->prepare('DELETE FROM task_tag WHERE idTask = :id')->execute([':id' => $idTask]);
        $ins = $pdo->prepare('INSERT IGNORE INTO task_tag (idTask, idTag) VALUES (:t, :g)');
        foreach ($labels as $label) {
            $ins->execute([':t' => $idTask, ':g' => Tag::findOrCreate($label)]);
        }
    }
}