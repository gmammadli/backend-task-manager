<?php
require __DIR__ . '/includes/functions.php';

$id   = (isset($_GET['id']) && ctype_digit($_GET['id'])) ? (int)$_GET['id'] : 0;
$task = null;
if ($id > 0) {
    $task = Task::find($id);
    if ($task === null) {
        flash('error', 'Task not found.');
        redirect('index.php');
    }
}

// Ошибки и введённые данные после неудачной отправки (из сессии)
$errors = $_SESSION['errors'] ?? [];
$old    = $_SESSION['old'] ?? null;
unset($_SESSION['errors'], $_SESSION['old']);

$val = [
    'title'       => $task?->title ?? '',
    'description' => $task?->description ?? '',
    'due_date'    => $task?->dueDate ? fmt_date($task->dueDate) : '',   // dd.mm.yyyy
    'priority'    => (string)($task?->idPriority ?? ''),
    'category'    => (string)($task?->idCategory ?? ''),
    'status'      => (string)($task?->idStatus ?? Status::PENDING),
    'completion'  => (string)($task?->completion ?? 0),
    'tags'        => $task ? implode(', ', $task->tags) : '',
];
if (is_array($old)) {
    foreach ($val as $k => $_) {
        if (isset($old[$k])) $val[$k] = (string)$old[$k];
    }
}

function render_options(array $items, string $selected, ?string $placeholder = null): string
{
    $html = $placeholder !== null ? '<option value="">' . e($placeholder) . '</option>' : '';
    foreach ($items as $it) {
        $sel = ((string)$it->getId() === $selected) ? ' selected' : '';
        $html .= '<option value="' . (int)$it->getId() . '"' . $sel . '>' . e($it->getLabel()) . '</option>';
    }
    return $html;
}

function field_error(array $errors, string $key): string
{
    return isset($errors[$key])
        ? '<p class="field-error" id="err-' . e($key) . '">' . e($errors[$key]) . '</p>'
        : '';
}

function field_attrs(array $errors, string $key): string
{
    return isset($errors[$key])
        ? ' class="invalid" aria-invalid="true" aria-describedby="err-' . e($key) . '"'
        : '';
}

$pageTitle = $task ? 'Edit task' : 'Add task';
$active    = 'new';
require __DIR__ . '/includes/header.php';
?>
<section class="form-container" aria-labelledby="form-title">
    <h2 id="form-title"><?= $task ? 'Edit task #' . (int)$task->id : 'Add a new task' ?></h2>

    <form class="task-form" action="actions/save_task.php" method="post" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int)$id ?>">

        <div class="form-group">
            <label for="title" class="required">Title</label>
            <input type="text" id="title" name="title" maxlength="100" required
                   value="<?= e($val['title']) ?>" placeholder="Enter task title"<?= field_attrs($errors, 'title') ?>>
            <?= field_error($errors, 'title') ?>
        </div>

        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="4" maxlength="255"
                      placeholder="Enter task description"<?= field_attrs($errors, 'description') ?>><?= e($val['description']) ?></textarea>
            <?= field_error($errors, 'description') ?>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="due_date">Due date</label>
                <div class="date-field">
                    <input type="text" id="due_date" name="due_date" value="<?= e($val['due_date']) ?>"
                           placeholder="dd.mm.yyyy" inputmode="numeric" maxlength="10" autocomplete="off"<?= field_attrs($errors, 'due_date') ?>>
                    <button type="button" class="date-btn" id="dueCalendarBtn" aria-label="Choose due date from calendar" hidden>
                        <i class="fas fa-calendar-alt" aria-hidden="true"></i>
                    </button>
                    <input type="date" id="duePicker" class="date-picker" tabindex="-1" aria-hidden="true"
                           <?= $task ? '' : 'min="' . e(date('Y-m-d')) . '"' ?>>
                </div>
                <?= field_error($errors, 'due_date') ?>
            </div>
            <div class="form-group">
                <label for="completion">Completion (%)</label>
                <input type="number" id="completion" name="completion" min="0" max="100" step="5"
                       value="<?= e($val['completion']) ?>"<?= field_attrs($errors, 'completion') ?>>
                <?= field_error($errors, 'completion') ?>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="priority" class="required">Priority</label>
                <select id="priority" name="priority" required<?= field_attrs($errors, 'priority') ?>>
                    <?= render_options(Priority::all(), $val['priority'], 'Select priority') ?>
                </select>
                <?= field_error($errors, 'priority') ?>
            </div>
            <div class="form-group">
                <label for="category" class="required">Category</label>
                <select id="category" name="category" required<?= field_attrs($errors, 'category') ?>>
                    <?= render_options(Category::all(), $val['category'], 'Select category') ?>
                </select>
                <?= field_error($errors, 'category') ?>
            </div>
        </div>

        <div class="form-group">
            <label for="status">Status</label>
            <select id="status" name="status"<?= field_attrs($errors, 'status') ?>>
                <?= render_options(Status::all(), $val['status']) ?>
            </select>
            <?= field_error($errors, 'status') ?>
        </div>

        <div class="form-group">
            <label for="tags">Tags</label>
            <input type="text" id="tags" name="tags" value="<?= e($val['tags']) ?>"
                   placeholder="Enter tags separated by commas (e.g. exam, urgent)"<?= field_attrs($errors, 'tags') ?>>
            <?= field_error($errors, 'tags') ?>
        </div>

        <div class="form-row">
            <button type="submit" class="btn-submit">
                <i class="fas fa-save" aria-hidden="true"></i> <?= $task ? 'Save changes' : 'Add task' ?>
            </button>
            <a class="btn-link" href="index.php">Cancel</a>
        </div>
    </form>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>