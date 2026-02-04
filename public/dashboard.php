<?php
// public/dashboard.php

session_start();

// Redirect if not logged in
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
$email = $_SESSION['email'] ?? '';
$display_name = ucwords(strtolower($username));

// Handle task actions
$task_errors = [];
$task_success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_task' || $action === 'edit_task') {
        $title       = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $due_date    = trim($_POST['due_date'] ?? '');
        $priority    = $_POST['priority'] ?? 'medium';
        $status      = $_POST['status'] ?? 'pending';
        $task_id     = ($action === 'edit_task') ? (int)($_POST['task_id'] ?? 0) : 0;

        if (empty($title)) $task_errors[] = "Task title is required.";
        if (!empty($due_date) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $due_date)) {
            $task_errors[] = "Invalid due date format (use YYYY-MM-DD).";
        }

        if (empty($task_errors)) {
            try {
                if ($action === 'add_task') {
                    $stmt = $pdo->prepare("
                        INSERT INTO tasks (user_id, title, description, due_date, priority, status, created_at, updated_at)
                        VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())
                    ");
                    $stmt->execute([$_SESSION['user_id'], $title, $description, $due_date ?: null, $priority, $status]);
                    $task_success = "Task added successfully!";
                } else {
                    $stmt = $pdo->prepare("
                        UPDATE tasks SET title = ?, description = ?, due_date = ?, priority = ?, status = ?, updated_at = NOW()
                        WHERE id = ? AND user_id = ?
                    ");
                    $stmt->execute([$title, $description, $due_date ?: null, $priority, $status, $task_id, $_SESSION['user_id']]);
                    $task_success = "Task updated successfully!";
                }
            } catch (PDOException $e) {
                $task_errors[] = "Failed to save task: " . $e->getMessage();
            }
        }
    }

    elseif ($action === 'delete_task') {
        $task_id = (int)($_POST['task_id'] ?? 0);
        if ($task_id > 0) {
            try {
                $stmt = $pdo->prepare("DELETE FROM tasks WHERE id = ? AND user_id = ?");
                $stmt->execute([$task_id, $_SESSION['user_id']]);
                $task_success = "Task deleted successfully!";
            } catch (PDOException $e) {
                $task_errors[] = "Failed to delete: " . $e->getMessage();
            }
        }
    }

    elseif ($action === 'change_status') {
        $task_id = (int)($_POST['task_id'] ?? 0);
        $new_status = $_POST['new_status'] ?? 'pending';
        if ($task_id > 0 && in_array($new_status, ['pending', 'in_progress', 'completed'])) {
            try {
                $stmt = $pdo->prepare("UPDATE tasks SET status = ?, updated_at = NOW() WHERE id = ? AND user_id = ?");
                $stmt->execute([$new_status, $task_id, $_SESSION['user_id']]);
                $task_success = "Task status updated to " . ucfirst($new_status) . "!";
            } catch (PDOException $e) {
                $task_errors[] = "Failed to update status: " . $e->getMessage();
            }
        }
    }

    elseif ($action === 'clear_all_tasks') {
    try {
        $stmt = $pdo->prepare("DELETE FROM tasks WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $task_success = "All tasks cleared successfully!";
    } catch (PDOException $e) {
        $task_errors[] = "Failed to clear tasks: " . $e->getMessage();
    }
}
}

// Fetch tasks
try {
    $stmt = $pdo->prepare("SELECT * FROM tasks WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$_SESSION['user_id']]);
    $tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $task_errors[] = "Failed to load tasks: " . $e->getMessage();
    $tasks = [];
}

// Urgent tasks (due in next 3 days, not completed)
$urgent_tasks = [];
$three_days = date('Y-m-d', strtotime('+3 days'));
foreach ($tasks as $task) {
    if (!empty($task['due_date']) && $task['due_date'] <= $three_days && $task['status'] !== 'completed') {
        $urgent_tasks[] = $task;
    }
}

// Only show urgent modal once per session
$show_urgent_modal = !empty($urgent_tasks) && !isset($_SESSION['urgent_modal_shown']);
if ($show_urgent_modal) {
    $_SESSION['urgent_modal_shown'] = true;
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
            <li>
                <button onclick="document.getElementById('profile-modal').showModal()">
                    Profile
                </button>
            </li>
            <li>
                <button onclick="document.getElementById('settings-modal').showModal()">
                    Settings
                </button>
                </li>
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
        <h1 class="text-4xl md:text-5xl font-bold">Dashboard</h1>
        <p class="text-xl text-gray-300 mt-2">
          Welcome back, <span class="text-indigo-400 font-semibold"><?= htmlspecialchars($display_name) ?></span>
        </p>
      </div>
      <button class="btn btn-primary btn-lg" onclick="document.getElementById('add-task-modal').showModal()">
        + Add New Task
      </button>
    </div>

    <!-- Messages (auto-dismiss after 5s) -->
    <?php if (!empty($task_errors) || !empty($task_success)): ?>
      <div id="message-container" class="mb-8">
        <?php if (!empty($task_errors)): ?>
          <div class="alert alert-error">
            <ul class="list-disc pl-5">
              <?php foreach ($task_errors as $err): ?>
                <li><?= htmlspecialchars($err) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <?php if ($task_success): ?>
          <div class="alert alert-success">
            <?= htmlspecialchars($task_success) ?>
          </div>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <!-- Tasks List -->
    <div class="space-y-6">
      <h3 class="text-3xl font-bold mb-6">Your Tasks</h3>

      <?php if (empty($tasks)): ?>
        <div class="card bg-gray-800/50 border border-gray-700 backdrop-blur-md p-12 rounded-2xl text-center">
          <p class="text-2xl text-gray-400 mb-8">No tasks yet — add your first one!</p>
          <button class="btn btn-outline btn-lg" onclick="document.getElementById('add-task-modal').showModal()">
            Create Task
          </button>
        </div>
      <?php else: ?>
        <div class="space-y-5">
          <?php foreach ($tasks as $task): ?>
            <div class="card bg-gray-800/70 border border-gray-700 backdrop-blur-md rounded-2xl hover:border-indigo-500/50 transition-all duration-300 relative">
              <div class="card-body p-6 md:p-8">
                <div class="flex items-start gap-5">
                  <!-- Checkbox -->
                  <div class="form-control pt-1">
                    <label class="cursor-pointer label">
                      <input type="checkbox" class="checkbox checkbox-lg checkbox-success"
                             <?= $task['status'] === 'completed' ? 'checked' : '' ?>
                             onchange="openStatusModal(<?= $task['id'] ?>, this.checked)" />
                    </label>
                  </div>

                  <div class="flex-1">
                    <h4 class="text-2xl font-bold mb-3 <?= $task['status'] === 'completed' ? 'line-through opacity-70' : '' ?>">
                      <?= htmlspecialchars($task['title']) ?>
                    </h4>

                    <?php if (!empty($task['description'])): ?>
                      <p class="text-gray-300 mb-5 line-clamp-4">
                        <?= htmlspecialchars($task['description']) ?>
                      </p>
                    <?php endif; ?>

                    <div class="flex flex-wrap gap-3">
                      <?php if (!empty($task['due_date'])): ?>
                        <span class="badge badge-outline <?= strtotime($task['due_date']) < time() ? 'badge-error' : 'badge-warning' ?>">
                          Due: <?= htmlspecialchars($task['due_date']) ?>
                        </span>
                      <?php endif; ?>

                      <span class="badge badge-outline 
                            <?= $task['priority'] === 'high' ? 'badge-error' : ($task['priority'] === 'medium' ? 'badge-accent' : 'badge-success') ?>">
                            <?= ucfirst($task['priority']) ?>
                      </span>

                      <span class="badge badge-outline 
                            <?= $task['status'] === 'completed' ? 'badge-success' : ($task['status'] === 'in_progress' ? 'badge-info' : 'badge-primary') ?>">
                            <?= ucfirst(str_replace('_', ' ', $task['status'])) ?>
                      </span>
                    </div>
                  </div>

                  <!-- 3-dot menu -->
                  <div class="dropdown dropdown-end absolute top-6 right-6 z-10">
                    <label tabindex="0" class="btn btn-ghost btn-sm">
                      <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h.01M12 12h.01M19 12h.01M6 12a1 1 0 11-2 0 1 1 0 012 0zm7 0a1 1 0 11-2 0 1 1 0 012 0zm7 0a1 1 0 11-2 0 1 1 0 012 0z" />
                      </svg>
                    </label>
                    <ul tabindex="0" class="dropdown-content menu p-2 shadow-2xl bg-gray-900 rounded-box w-52 border border-gray-700">
                      <li>
                        <button onclick="openEditModal(<?= $task['id'] ?>, '<?= addslashes($task['title']) ?>', '<?= addslashes($task['description'] ?? '') ?>', '<?= $task['due_date'] ?? '' ?>', '<?= $task['priority'] ?>', '<?= $task['status'] ?>')">
                            Edit
                        </button>
                      </li>
                      <li>
                        <button class="text-error" onclick="confirmDelete(<?= $task['id'] ?>)">
                          Delete
                        </button>
                      </li>
                    </ul>
                  </div>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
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
        <div>
          <label class="label"><span class="label-text text-gray-300 font-medium">Title <span class="text-error">*</span></span></label>
          <input type="text" name="title" class="input input-bordered w-full bg-gray-800 border-gray-600 focus:border-indigo-500" placeholder="e.g. Finish portfolio project" required />
        </div>
        <div>
          <label class="label"><span class="label-text text-gray-300 font-medium">Description</span></label>
          <textarea name="description" class="textarea textarea-bordered w-full bg-gray-800 border-gray-600 focus:border-indigo-500 h-32" placeholder="Details about the task..."></textarea>
        </div>
        <div>
          <label class="label"><span class="label-text text-gray-300 font-medium">Due Date</span></label>
          <input type="date" name="due_date" class="input input-bordered w-full bg-gray-800 border-gray-600 focus:border-indigo-500" />
        </div>
        <div>
          <label class="label"><span class="label-text text-gray-300 font-medium">Priority</span></label>
          <select name="priority" class="select select-bordered w-full bg-gray-800 border-gray-600 focus:border-indigo-500">
            <option value="low">Low</option>
            <option value="medium" selected>Medium</option>
            <option value="high">High</option>
          </select>
        </div>
        <div>
          <label class="label"><span class="label-text text-gray-300 font-medium">Status</span></label>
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

  <!-- Edit Task Modal -->
  <dialog id="edit-task-modal" class="modal">
    <div class="modal-box bg-gray-900 border border-gray-700 max-w-2xl">
      <form method="dialog">
        <button class="btn btn-sm btn-circle btn-ghost absolute right-2 top-2">✕</button>
      </form>
      <h3 class="font-bold text-2xl mb-6 text-indigo-300">Edit Task</h3>

      <form method="POST" class="space-y-6">
        <input type="hidden" name="action" value="edit_task">
        <input type="hidden" name="task_id" id="edit_task_id">

        <div>
          <label class="label"><span class="label-text text-gray-300 font-medium">Title <span class="text-error">*</span></span></label>
          <input type="text" name="title" id="edit_title" class="input input-bordered w-full bg-gray-800 border-gray-600 focus:border-indigo-500" required />
        </div>

        <div>
          <label class="label"><span class="label-text text-gray-300 font-medium">Description</span></label>
          <textarea name="description" id="edit_description" class="textarea textarea-bordered w-full bg-gray-800 border-gray-600 focus:border-indigo-500 h-32"></textarea>
        </div>

        <div>
          <label class="label"><span class="label-text text-gray-300 font-medium">Due Date</span></label>
          <input type="date" name="due_date" id="edit_due_date" class="input input-bordered w-full bg-gray-800 border-gray-600 focus:border-indigo-500" />
        </div>

        <div>
          <label class="label"><span class="label-text text-gray-300 font-medium">Priority</span></label>
          <select name="priority" id="edit_priority" class="select select-bordered w-full bg-gray-800 border-gray-600 focus:border-indigo-500">
            <option value="low">Low</option>
            <option value="medium">Medium</option>
            <option value="high">High</option>
          </select>
        </div>

        <div>
          <label class="label"><span class="label-text text-gray-300 font-medium">Status</span></label>
          <select name="status" id="edit_status" class="select select-bordered w-full bg-gray-800 border-gray-600 focus:border-indigo-500">
            <option value="pending">Pending</option>
            <option value="in_progress">In Progress</option>
            <option value="completed">Completed</option>
          </select>
        </div>

        <div class="modal-action mt-8">
          <button type="submit" class="btn btn-primary btn-lg">Save Changes</button>
          <button type="button" class="btn btn-outline btn-lg" onclick="document.getElementById('edit-task-modal').close()">Cancel</button>
        </div>
      </form>
    </div>
  </dialog>

  <!-- Status Change Modal (for checkbox) -->
  <dialog id="status-modal" class="modal">
    <div class="modal-box bg-gray-900 border border-gray-700 max-w-md">
      <h3 class="font-bold text-xl mb-4 text-indigo-300">Change Status</h3>
      <p class="mb-6">Select the new status for this task:</p>

      <form method="POST" id="status-form" class="space-y-4">
        <input type="hidden" name="action" value="change_status">
        <input type="hidden" name="task_id" id="status_task_id">

        <select name="new_status" id="new_status_select" class="select select-bordered w-full bg-gray-800 border-gray-600 focus:border-indigo-500">
          <option value="pending">Pending</option>
          <option value="in_progress">In Progress</option>
          <option value="completed">Completed</option>
        </select>

        <div class="modal-action mt-8">
          <button type="submit" class="btn btn-primary">Confirm</button>
          <button type="button" class="btn btn-outline" onclick="document.getElementById('status-modal').close()">Cancel</button>
        </div>
      </form>
    </div>
  </dialog>

  <!-- Delete Confirmation Modal -->
<dialog id="delete-confirm-modal" class="modal">
  <div class="modal-box bg-gray-900 border border-red-700/50 max-w-md">
    <h3 class="font-bold text-xl mb-4 text-red-400">Confirm Delete</h3>
    <p class="mb-6">Are you sure you want to delete this task? This action cannot be undone.</p>

    <form method="POST" id="delete-form" class="flex justify-end gap-4">
      <input type="hidden" name="action" value="delete_task">
      <input type="hidden" name="task_id" id="delete_task_id">

      <button type="button" class="btn btn-outline" onclick="document.getElementById('delete-confirm-modal').close()">Cancel</button>
      <button type="submit" class="btn btn-error">Delete</button>
    </form>
  </div>
</dialog>

<!-- Profile Modal -->
<dialog id="profile-modal" class="modal">
  <div class="modal-box bg-gray-900 border border-gray-700 max-w-lg">
    <form method="dialog">
      <button class="btn btn-sm btn-circle btn-ghost absolute right-2 top-2">✕</button>
    </form>

    <h3 class="font-bold text-2xl mb-8 text-indigo-300 text-center">Your Profile</h3>

    <!-- Centered Avatar -->
    <div class="flex justify-center mb-6">
      <div class="avatar">
        <div class="w-28 rounded-full ring ring-primary ring-offset-base-100 ring-offset-2">
          <img src="https://ui-avatars.com/api/?name=<?= urlencode($display_name) ?>&background=6366f1&color=fff" alt="Profile Avatar" />
        </div>
      </div>
    </div>

    <!-- User Info -->
    <div class="space-y-4 text-center">
      <div>
        <p class="text-2xl font-semibold"><?= htmlspecialchars($display_name) ?></p>
        <p class="text-lg text-gray-400 mt-1">
          <?= htmlspecialchars($_SESSION['email'] ?? 'no email') ?>
        </p>
      </div>

      <div class="text-sm text-gray-500 mt-4">
        Member since <?= date('F j, Y', strtotime($_SESSION['created_at'] ?? 'now')) ?>
      </div>

      <!-- Tasks Created (real count) -->
      <?php
      // Count total tasks created by user
      $stmt = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE user_id = ?");
      $stmt->execute([$_SESSION['user_id']]);
      $task_count = $stmt->fetchColumn();
      ?>
      <div class="stats shadow bg-gray-800/70 mt-6 w-full max-w-xs mx-auto">
        <div class="stat place-items-center">
          <div class="stat-title text-gray-400">Tasks Created</div>
          <div class="stat-value text-primary text-4xl"><?= $task_count ?></div>
        </div>
      </div>
    </div>

    <!-- Actions -->
    <div class="modal-action mt-10 flex justify-center gap-4">
      <button class="btn btn-error btn-outline">Delete Account</button>
    </div>
  </div>
</dialog>

<!-- Settings modal -->
 <!-- Settings Modal -->
<dialog id="settings-modal" class="modal">
  <div class="modal-box bg-gray-900 border border-gray-700 max-w-lg">
    <form method="dialog">
      <button class="btn btn-sm btn-circle btn-ghost absolute right-2 top-2">✕</button>
    </form>
    <h3 class="font-bold text-2xl mb-6 text-indigo-300">Settings</h3>

    <div class="space-y-6">
      <div class="divider my-6">Account Actions</div>

      <div class="flex flex-col gap-4">
        <button class="btn btn-outline btn-warning" onclick="document.getElementById('clear-tasks-modal').showModal()">
          Clear All Tasks
        </button>
      </div>
    </div>

    <div class="modal-action mt-8">
      <button class="btn btn-outline" onclick="document.getElementById('settings-modal').close()">Cancel</button>
    </div>
  </div>
</dialog>

<!-- Clear All Tasks Confirmation Modal -->
<dialog id="clear-tasks-modal" class="modal">
  <div class="modal-box bg-gray-900 border border-red-700/50 max-w-md">
    <h3 class="font-bold text-xl mb-4 text-red-400">Clear All Tasks?</h3>
    <p class="mb-6">This will permanently delete <b>ALL</b> your tasks. This action cannot be undone.</p>

    <form method="POST" class="flex justify-end gap-4">
      <input type="hidden" name="action" value="clear_all_tasks">

      <button type="button" class="btn btn-outline" onclick="document.getElementById('clear-tasks-modal').close()">Cancel</button>
      <button type="submit" class="btn btn-error">Yes, Delete All</button>
    </form>
  </div>
</dialog>

  <!-- Urgent Tasks Modal (shows only once per session) -->
  <?php if ($show_urgent_modal): ?>
    <dialog id="urgent-tasks-modal" class="modal" open>
      <div class="modal-box bg-gray-900 border border-red-700/50 max-w-lg">
        <h3 class="font-bold text-2xl mb-4 text-red-400">Urgent Tasks Alert!</h3>
        <p class="text-gray-300 mb-6">These tasks are due soon (within 3 days):</p>
        <ul class="list-disc pl-6 space-y-2 text-gray-200">
          <?php foreach ($urgent_tasks as $task): ?>
            <li class="font-medium"><?= htmlspecialchars($task['title']) ?></li>
          <?php endforeach; ?>
        </ul>
        <div class="modal-action mt-8">
          <button class="btn btn-error" onclick="document.getElementById('urgent-tasks-modal').close()">Got it</button>
        </div>
      </div>
    </dialog>
  <?php endif; ?>

  <!-- Footer -->
  <footer class="mt-20 pb-12 text-center text-sm text-gray-500 border-t border-gray-800 pt-8">
    © <?= date('Y') ?> ToDo • Built with focus
  </footer>

  <!-- JavaScript -->
  <script>
    // Auto-dismiss messages after 5 seconds
    document.addEventListener('DOMContentLoaded', () => {
      const messages = document.querySelectorAll('.alert');
      messages.forEach(msg => {
        setTimeout(() => {
          msg.style.transition = 'opacity 1s';
          msg.style.opacity = '0';
          setTimeout(() => msg.remove(), 1000);
        }, 5000);
      });
    });

    // Status change modal
    function openStatusModal(taskId, isChecked) {
      const currentStatus = isChecked ? 'completed' : 'pending';
      const newStatus = isChecked ? 'completed' : 'pending';

      document.getElementById('status_task_id').value = taskId;
      document.getElementById('new_status_select').value = newStatus;

      document.getElementById('status-modal').showModal();
    }

    // Edit modal population
    function openEditModal(id, title, desc, due, prio, stat) {
      document.getElementById('edit_task_id').value = id;
      document.getElementById('edit_title').value = title;
      document.getElementById('edit_description').value = desc;
      document.getElementById('edit_due_date').value = due;
      document.getElementById('edit_priority').value = prio;
      document.getElementById('edit_status').value = stat;

      document.getElementById('edit-task-modal').showModal();
    }

    // Delete confirmation
    function confirmDelete(taskId) {
    document.getElementById('delete_task_id').value = taskId;
    document.getElementById('delete-confirm-modal').showModal();
    }
  </script>

</body>
</html>