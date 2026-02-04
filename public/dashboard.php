<?php
// public/dashboard.php

session_start();

// Redirect to login if not authenticated
if (!isset($_SESSION['user_id'])) {
    header("Location: /");
    exit;
}

require_once __DIR__ . '/../vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

require_once __DIR__ . '/../src/Core/Database.php';

use App\Core\Database;

$pdo = Database::getConnection();

$username = $_SESSION['username'] ?? 'User';
// Convert to title case
$display_name = ucwords(strtolower($username));

// Handle new task submission
$task_errors = [];
$task_success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_task') {
    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $due_date    = trim($_POST['due_date'] ?? '');
    $priority    = $_POST['priority'] ?? 'medium';
    $status      = $_POST['status'] ?? 'pending';

    if (empty($title)) {
        $task_errors[] = "Task title is required.";
    }
    if (!empty($due_date) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $due_date)) {
        $task_errors[] = "Invalid due date format (use YYYY-MM-DD).";
    }

    if (empty($task_errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO tasks (
                    user_id, title, description, due_date, priority, status, created_at, updated_at
                ) VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())
            ");
            $stmt->execute([
                $_SESSION['user_id'],
                $title,
                $description,
                $due_date ?: null,
                $priority,
                $status
            ]);

            $task_success = "Task added successfully!";
        } catch (PDOException $e) {
            $task_errors[] = "Failed to add task: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en" class="dark scroll-smooth">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Dashboard • ToDo</title>

  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://cdn.jsdelivr.net/npm/daisyui@4.12.10/dist/full.min.css" rel="stylesheet" type="text/css" />

  <script>
    tailwind.config = {
      darkMode: 'class',
      theme: {
        extend: {
          colors: {
            primary: '#6366f1',
            primaryHover: '#4f46e5',
          }
        }
      }
    }
  </script>
</head>
<body class="min-h-screen bg-gradient-to-br from-gray-950 via-gray-900 to-black text-gray-100 font-sans antialiased">

  <!-- Header -->
  <header class="bg-gray-900/80 backdrop-blur-md border-b border-gray-800 sticky top-0 z-50">
    <div class="container mx-auto px-6 py-4 flex items-center justify-between">
      <h1 class="text-3xl font-bold bg-clip-text text-transparent bg-gradient-to-r from-indigo-400 to-indigo-600">
        ToDo
      </h1>

      <div class="flex items-center gap-6">
        <div class="dropdown dropdown-end">
          <label tabindex="0" class="btn btn-ghost btn-circle avatar">
            <div class="w-10 rounded-full">
              <img src="https://ui-avatars.com/api/?name=<?= urlencode($display_name) ?>&background=6366f1&color=fff" alt="avatar" />
            </div>
          </label>
          <ul tabindex="0" class="dropdown-content menu p-2 shadow-xl bg-gray-800 rounded-box w-52 mt-3">
            <li><a>Profile</a></li>
            <li><a>Settings</a></li>
            <li><a href="/logout.php" class="text-error">Logout</a></li>
          </ul>
        </div>
      </div>
    </div>
  </header>

  <!-- Main Content -->
  <main class="container mx-auto px-6 py-10 md:py-16">

    <!-- Welcome & Add Task -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-12 gap-6">
      <div>
        <h1 class="text-4xl md:text-5xl font-bold">
          Dashboard
        </h1>
        <p class="text-xl text-gray-300 mt-2">
          Welcome back, <span class="text-indigo-400 font-semibold"><?= htmlspecialchars($display_name) ?></span>
        </p>
      </div>

      <button class="btn btn-primary btn-lg" onclick="document.getElementById('add-task-modal').showModal()">
        + Add New Task
      </button>
    </div>

    <!-- Task Messages -->
    <?php if (!empty($task_errors)): ?>
      <div class="alert alert-error mb-8">
        <ul class="list-disc pl-5">
          <?php foreach ($task_errors as $err): ?>
            <li><?= htmlspecialchars($err) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <?php if ($task_success): ?>
      <div class="alert alert-success mb-8">
        <?= htmlspecialchars($task_success) ?>
      </div>
    <?php endif; ?>

    <!-- Tasks Placeholder / Future List -->
    <div class="card bg-gray-800/50 border border-gray-700 backdrop-blur-md p-8 rounded-2xl">
      <h3 class="text-2xl font-bold mb-6">Your Tasks</h3>
      <div class="text-center py-12 text-gray-400">
        <p class="text-xl mb-4">No tasks yet — add your first one!</p>
        <button class="btn btn-outline btn-lg" onclick="document.getElementById('add-task-modal').showModal()">
          Create Task
        </button>
      </div>
    </div>

  </main>

  <!-- Add Task Modal -->
  <dialog id="add-task-modal" class="modal">
    <div class="modal-box bg-gray-900 border border-gray-700 max-w-2xl">
      <form method="dialog">
        <button class="btn btn-sm btn-circle btn-ghost absolute right-2 top-2">✕</button>
      </form>
      <h3 class="font-bold text-2xl mb-6 text-indigo-300">Add New Task</h3>

      <form method="POST" class="space-y-6">
        <input type="hidden" name="action" value="add_task">

        <!-- Title -->
        <div>
          <label class="label">
            <span class="label-text text-gray-300 font-medium">Title <span class="text-error">*</span></span>
          </label>
          <input type="text" name="title" class="input input-bordered w-full bg-gray-800 border-gray-600 focus:border-indigo-500" placeholder="e.g. Finish portfolio project" required />
        </div>

        <!-- Description -->
        <div>
          <label class="label">
            <span class="label-text text-gray-300 font-medium">Description</span>
          </label>
          <textarea name="description" class="textarea textarea-bordered w-full bg-gray-800 border-gray-600 focus:border-indigo-500 h-32" placeholder="Details about the task..."></textarea>
        </div>

        <!-- Due Date -->
        <div>
          <label class="label">
            <span class="label-text text-gray-300 font-medium">Due Date</span>
          </label>
          <input type="date" name="due_date" class="input input-bordered w-full bg-gray-800 border-gray-600 focus:border-indigo-500" />
        </div>

        <!-- Priority -->
        <div>
          <label class="label">
            <span class="label-text text-gray-300 font-medium">Priority</span>
          </label>
          <select name="priority" class="select select-bordered w-full bg-gray-800 border-gray-600 focus:border-indigo-500">
            <option value="low">Low</option>
            <option value="medium" selected>Medium</option>
            <option value="high">High</option>
          </select>
        </div>

        <!-- Status -->
        <div>
          <label class="label">
            <span class="label-text text-gray-300 font-medium">Status</span>
          </label>
          <select name="status" class="select select-bordered w-full bg-gray-800 border-gray-600 focus:border-indigo-500">
            <option value="pending" selected>Pending</option>
            <option value="in_progress">In Progress</option>
            <option value="completed">Completed</option>
          </select>
        </div>

        <div class="modal-action mt-8">
          <button type="submit" class="btn btn-primary btn-lg">Add Task</button>
          <button type="button" class="btn btn-outline btn-lg" onclick="document.getElementById('add-task-modal').close()">Cancel</button>
        </div>
      </form>
    </div>
  </dialog>

  <!-- Footer -->
  <footer class="mt-20 pb-12 text-center text-sm text-gray-500 border-t border-gray-800 pt-8">
    © <?= date('Y') ?> ToDo • Built with focus in Pretoria
  </footer>

</body>
</html>