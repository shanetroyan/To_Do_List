<?php
require 'config.php';

// Handle Form Submissions (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $dueDate = !empty($_POST['due_date']) ? $_POST['due_date'] : null;

    if ($action === 'add' && !empty(trim($_POST['title']))) {
        $stmt = $pdo->prepare("
            INSERT INTO tasks (title, category, priority, due_date) 
            VALUES (:title, :category, :priority, :due_date)
        ");
        $stmt->execute([
            ':title' => trim($_POST['title']),
            ':category' => $_POST['category'],
            ':priority' => $_POST['priority'],
            ':due_date' => $dueDate
        ]);
    } elseif ($action === 'edit' && !empty($_POST['id']) && !empty(trim($_POST['title']))) {
        $stmt = $pdo->prepare("
            UPDATE tasks 
            SET title = :title, category = :category, priority = :priority, due_date = :due_date 
            WHERE id = :id
        ");
        $stmt->execute([
            ':title' => trim($_POST['title']),
            ':category' => $_POST['category'],
            ':priority' => $_POST['priority'],
            ':due_date' => $dueDate,
            ':id' => (int)$_POST['id']
        ]);
    } elseif ($action === 'toggle' && !empty($_POST['id'])) {
        $stmt = $pdo->prepare("UPDATE tasks SET is_completed = NOT is_completed WHERE id = :id");
        $stmt->execute([':id' => (int)$_POST['id']]);
    } elseif ($action === 'delete' && !empty($_POST['id'])) {
        $stmt = $pdo->prepare("DELETE FROM tasks WHERE id = :id");
        $stmt->execute([':id' => (int)$_POST['id']]);
    }

    // Preserve the current view after submitting
    $redirectView = $_POST['current_view'] ?? 'all';
    header("Location: todolist.php?view=" . urlencode($redirectView));
    exit;
}

// Check if editing a task
$editTask = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM tasks WHERE id = :id");
    $stmt->execute([':id' => (int)$_GET['edit']]);
    $editTask = $stmt->fetch();
}

// Handle View Switching (GET)
$view = $_GET['view'] ?? 'all';
$allowedViews = ['all', 'overdue', 'today', 'week', 'upcoming', 'none'];
if (!in_array($view, $allowedViews)) {
    $view = 'all';
}

$today = date('Y-m-d');
$nextWeek = date('Y-m-d', strtotime('+7 days'));

$query = "SELECT * FROM tasks WHERE 1=1";
$params = [];

switch ($view) {
    case 'overdue':
        $query .= " AND due_date < :today AND is_completed = 0";
        $params[':today'] = $today;
        break;
    case 'today':
        $query .= " AND due_date = :today";
        $params[':today'] = $today;
        break;
    case 'week':
        $query .= " AND due_date BETWEEN :today AND :next_week";
        $params[':today'] = $today;
        $params[':next_week'] = $nextWeek;
        break;
    case 'upcoming':
        $query .= " AND due_date > :today";
        $params[':today'] = $today;
        break;
    case 'none':
        $query .= " AND due_date IS NULL";
        break;
    case 'all':
    default:
        break;
}

// Sort: incomplete first, soonest due date first (nulls last), then priority
$query .= " ORDER BY is_completed ASC, 
            CASE WHEN due_date IS NULL THEN 1 ELSE 0 END ASC,
            due_date ASC,
            FIELD(priority, 'High', 'Medium', 'Low') ASC,
            created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$tasks = $stmt->fetchAll();

$categories = ['Personal', 'Work', 'Shopping', 'Health', 'Other'];
$priorities = ['High', 'Medium', 'Low'];
$viewLabels = [
    'all' => 'All Tasks',
    'overdue' => 'Overdue',
    'today' => 'Due Today',
    'week' => 'Next 7 Days',
    'upcoming' => 'Upcoming',
    'none' => 'No Due Date'
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>To-Do List</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background-color: #e6f2ff;
            color: #1e3a5f;
            max-width: 860px;
            margin: 40px auto;
            padding: 0 20px;
        }
        .card {
            background: #f8fbff;
            padding: 20px;
            border-radius: 8px;
            border: 1px solid #cce3f6;
            box-shadow: 0 2px 10px rgba(30, 58, 95, 0.08);
            margin-bottom: 20px;
        }
        h1 { margin-top: 0; color: #0c4a6e; }

        /* Add/Edit Form */
        form.task-form {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }
        input[type="text"], input[type="date"], select {
            padding: 10px;
            border: 1px solid #93c5fd;
            border-radius: 5px;
            font-size: 14px;
            background-color: #ffffff;
            color: #1e3a5f;
        }
        input[type="text"]:focus, input[type="date"]:focus, select:focus {
            outline: none;
            border-color: #38bdf8;
            box-shadow: 0 0 0 2px rgba(56, 189, 248, 0.25);
        }
        input[type="text"] { flex: 1; min-width: 200px; }

        /* Buttons */
        button, .btn {
            padding: 10px 16px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            text-decoration: none;
            display: inline-block;
            transition: background-color 0.2s ease;
        }
        .btn-primary { background-color: #3b82f6; color: white; }
        .btn-primary:hover { background-color: #2563eb; }
        .btn-secondary { background-color: #dbeafe; color: #1e40af; }
        .btn-secondary:hover { background-color: #bfdbfe; }
        .btn-edit { background-color: #7dd3fc; color: #0c4a6e; padding: 6px 12px; font-size: 13px; }
        .btn-edit:hover { background-color: #38bdf8; }
        .btn-delete { background-color: #f87171; color: white; padding: 6px 12px; font-size: 13px; }
        .btn-delete:hover { background-color: #ef4444; }
        .btn-toggle { background-color: #0ea5e9; color: white; padding: 6px 12px; font-size: 13px; }
        .btn-toggle:hover { background-color: #0284c7; }

        /* Due Date View Tabs */
        .view-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 18px;
            padding-bottom: 12px;
            border-bottom: 1px solid #dbeafe;
        }
        .tab {
            padding: 8px 14px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            background-color: #dbeafe;
            color: #1e40af;
            transition: all 0.2s ease;
        }
        .tab:hover { background-color: #bfdbfe; }
        .tab.active {
            background-color: #0284c7;
            color: #ffffff;
        }

        /* Task List */
        .task-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 14px;
            border-bottom: 1px solid #dbeafe;
            gap: 10px;
        }
        .task-item:last-child { border-bottom: none; }
        .task-info { flex: 1; }
        .task-title { font-size: 16px; font-weight: 500; }
        .completed .task-title { text-decoration: line-through; color: #7da2c8; }

        .badges { margin-top: 6px; display: flex; flex-wrap: wrap; gap: 8px; }
        .badge {
            font-size: 12px;
            padding: 3px 8px;
            border-radius: 12px;
            font-weight: 600;
        }
        .badge-category { background-color: #dbeafe; color: #1e40af; }
        .badge-date { background-color: #e0f2fe; color: #0369a1; }
        .badge-overdue { background-color: #fee2e2; color: #b91c1c; }
        .badge-today { background-color: #bae6fd; color: #0c4a6e; border: 1px solid #38bdf8; }
        .priority-High { background-color: #fee2e2; color: #991b1b; }
        .priority-Medium { background-color: #fef3c7; color: #92400e; }
        .priority-Low { background-color: #e0f2fe; color: #075985; }

        .actions { display: flex; gap: 6px; }
        .actions form { margin: 0; }
    </style>
</head>
<body>

    <div class="card">
        <h1><?= $editTask ? 'Edit Task' : 'To-Do List' ?></h1>

        <form class="task-form" method="POST" action="todolist.php">
            <input type="hidden" name="action" value="<?= $editTask ? 'edit' : 'add' ?>">
            <input type="hidden" name="current_view" value="<?= htmlspecialchars($view) ?>">
            <?php if ($editTask): ?>
                <input type="hidden" name="id" value="<?= htmlspecialchars($editTask['id']) ?>">
            <?php endif; ?>

            <input type="text" name="title" placeholder="What needs to be done?"
                   value="<?= $editTask ? htmlspecialchars($editTask['title']) : '' ?>" required>

            <input type="date" name="due_date"
                   value="<?= $editTask && $editTask['due_date'] ? htmlspecialchars($editTask['due_date']) : '' ?>">

            <select name="category">
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat ?>" <?= ($editTask && $editTask['category'] === $cat) ? 'selected' : '' ?>>
                        <?= $cat ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="priority">
                <?php foreach ($priorities as $pri): ?>
                    <option value="<?= $pri ?>" <?= ($editTask && $editTask['priority'] === $pri) ? 'selected' : (($pri === 'Medium' && !$editTask) ? 'selected' : '') ?>>
                        <?= $pri ?> Priority
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="btn-primary">
                <?= $editTask ? 'Save Changes' : 'Add Task' ?>
            </button>

            <?php if ($editTask): ?>
                <a href="todolist.php?view=<?= urlencode($view) ?>" class="btn btn-secondary">Cancel</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="card">
        <!-- View Switcher Tabs -->
        <div class="view-tabs">
            <?php foreach ($viewLabels as $key => $label): ?>
                <a href="todolist.php?view=<?= $key ?>" class="tab <?= $view === $key ? 'active' : '' ?>">
                    <?= $label ?>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- Task List -->
        <?php if (empty($tasks)): ?>
            <p style="color: #64748b;">No tasks in "<?= htmlspecialchars($viewLabels[$view]) ?>".</p>
        <?php else: ?>
            <?php foreach ($tasks as $task): ?>
                <?php
                    $isOverdue = !$task['is_completed'] && $task['due_date'] && $task['due_date'] < $today;
                    $isToday = $task['due_date'] === $today;
                ?>
                <div class="task-item <?= $task['is_completed'] ? 'completed' : '' ?>">
                    <div class="task-info">
                        <div class="task-title"><?= htmlspecialchars($task['title']) ?></div>
                        <div class="badges">
                            <span class="badge badge-category"><?= htmlspecialchars($task['category']) ?></span>
                            <span class="badge priority-<?= htmlspecialchars($task['priority']) ?>">
                                <?= htmlspecialchars($task['priority']) ?>
                            </span>
                            <?php if ($task['due_date']): ?>
                                <?php if ($isOverdue): ?>
                                    <span class="badge badge-overdue">Overdue: <?= date('M j, Y', strtotime($task['due_date'])) ?></span>
                                <?php elseif ($isToday): ?>
                                    <span class="badge badge-today">Due Today</span>
                                <?php else: ?>
                                    <span class="badge badge-date">Due: <?= date('M j, Y', strtotime($task['due_date'])) ?></span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="actions">
                        <form method="POST" action="todolist.php">
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="id" value="<?= $task['id'] ?>">
                            <input type="hidden" name="current_view" value="<?= htmlspecialchars($view) ?>">
                            <button type="submit" class="btn-toggle">
                                <?= $task['is_completed'] ? 'Undo' : 'Done' ?>
                            </button>
                        </form>

                        <a href="todolist.php?view=<?= urlencode($view) ?>&edit=<?= $task['id'] ?>" class="btn btn-edit">Edit</a>

                        <form method="POST" action="index.php" onsubmit="return confirm('Delete this task?');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $task['id'] ?>">
                            <input type="hidden" name="current_view" value="<?= htmlspecialchars($view) ?>">
                            <button type="submit" class="btn-delete">Delete</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

</body>
</html>