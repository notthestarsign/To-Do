<?php
// public/index.php

require_once __DIR__ . '/../vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

require_once __DIR__ . '/../src/Core/Database.php';

use App\Core\Database;

session_start();

// Handle form submissions
$errors = [];
$success = '';
$form_type = 'login'; // default to showing login form

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'register') {
        $name     = trim($_POST['name'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['password_confirm'] ?? '';

        if (empty($name) || empty($email) || empty($password)) {
            $errors[] = "All fields are required.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Invalid email format.";
        } elseif ($password !== $confirm) {
            $errors[] = "Passwords do not match.";
        } elseif (strlen($password) < 8) {
            $errors[] = "Password must be at least 8 characters.";
        } else {
            try {
                $pdo = Database::getConnection();

                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                if ($stmt->fetch()) {
                    $errors[] = "Email already registered.";
                } else {
                    $hash = password_hash($password, PASSWORD_DEFAULT);

                    $stmt = $pdo->prepare("
                        INSERT INTO users (username, email, password_hash, created_at)
                        VALUES (?, ?, ?, NOW())
                    ");
                    $stmt->execute([$name, $email, $hash]);

                    $success = "Account created successfully! You can now log in.";
                    $form_type = 'login'; // switch back to login form after success
                }
            } catch (PDOException $e) {
                $errors[] = "Database error: " . $e->getMessage();
            }
        }
    }

    elseif ($action === 'login') {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            $errors[] = "Email and password are required.";
        } else {
            try {
                $pdo = Database::getConnection();

                $stmt = $pdo->prepare("SELECT id, username, password_hash FROM users WHERE email = ?");
                $stmt->execute([$email]);
                $user = $stmt->fetch();

                if ($user && password_verify($password, $user['password_hash'])) {
                    // Login successful
                    $_SESSION['user_id']   = $user['id'];
                    $_SESSION['username']  = $user['username'];
                    $_SESSION['email']     = $email;
                    $_SESSION['success']   = "Welcome back, " . htmlspecialchars($user['username']) . "!";

                    // Redirect to dashboard after loading screen (handled in JS)
                    header("Refresh: 0; url=/dashboard.php");
                    exit;
                } else {
                    $errors[] = "Invalid email or password.";
                }
            } catch (PDOException $e) {
                $errors[] = "Database error: " . $e->getMessage();
            }
        }
    }
}

// If already logged in, redirect to dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: /dashboard.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en" class="dark scroll-smooth">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>ToDo • Modern Task Manager</title>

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

  <!-- Full-screen loading overlay -->
  <div id="loading-overlay" class="fixed inset-0 bg-black/90 flex items-center justify-center z-50 hidden">
    <div class="text-center">
      <span class="loading loading-spinner loading-lg text-primary"></span>
      <p class="mt-6 text-xl font-medium text-gray-200">Signing in securely... Redirecting in 3 seconds</p>
    </div>
  </div>

  <div class="container mx-auto px-6 py-12 md:py-20">

    <?php if (!empty($errors)): ?>
      <div class="alert alert-error mb-8 max-w-2xl mx-auto">
        <ul class="list-disc pl-5">
          <?php foreach ($errors as $err): ?>
            <li><?= htmlspecialchars($err) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['success'])): ?>
      <div class="alert alert-success mb-8 max-w-2xl mx-auto">
        <?= htmlspecialchars($_SESSION['success']) ?>
      </div>
      <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <!-- Hero -->
    <div class="text-center mb-16 md:mb-20">
      <h1 class="text-6xl md:text-8xl font-extrabold bg-clip-text text-transparent bg-gradient-to-r from-indigo-400 to-indigo-600 tracking-tight drop-shadow-lg">
        ToDo
      </h1>
      <p class="mt-6 text-2xl md:text-3xl text-gray-300 max-w-3xl mx-auto leading-relaxed">
        Simple. Elegant. Powerful.<br>
        Take control of your tasks — beautifully.
      </p>

      <div class="mt-12 flex flex-col sm:flex-row gap-6 justify-center">
        <button id="show-login" class="btn btn-primary btn-lg px-12 active">Log In</button>
        <button id="show-signup" class="btn btn-outline btn-lg px-12">Sign Up</button>
      </div>
    </div>

    <!-- Main content: Features left | Auth right -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 lg:gap-16 items-start max-w-6xl mx-auto">

      <!-- Left column: Features -->
      <div class="space-y-10 lg:sticky lg:top-10">
        <h2 class="text-4xl font-bold text-center lg:text-left mb-10 bg-gradient-to-r from-indigo-400 to-indigo-600 bg-clip-text text-transparent">
          Why Choose ToDo?
        </h2>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-1 gap-8">
          <div class="card bg-gray-800/40 border border-gray-700/50 backdrop-blur-md p-7 rounded-2xl hover:scale-[1.03] transition-all duration-300 shadow-lg hover:shadow-indigo-900/30">
            <div class="text-5xl mb-5">⚡</div>
            <h3 class="text-xl font-bold mb-3">Lightning Fast</h3>
            <p class="text-gray-400 leading-relaxed">Instant sync and zero lag — get things done without waiting.</p>
          </div>
          <div class="card bg-gray-800/40 border border-gray-700/50 backdrop-blur-md p-7 rounded-2xl hover:scale-[1.03] transition-all duration-300 shadow-lg hover:shadow-indigo-900/30">
            <div class="text-5xl mb-5">🎨</div>
            <h3 class="text-xl font-bold mb-3">Beautiful & Dark</h3>
            <p class="text-gray-400 leading-relaxed">Modern design built around dark mode — easy on the eyes.</p>
          </div>
          <div class="card bg-gray-800/40 border border-gray-700/50 backdrop-blur-md p-7 rounded-2xl hover:scale-[1.03] transition-all duration-300 shadow-lg hover:shadow-indigo-900/30">
            <div class="text-5xl mb-5">🔒</div>
            <h3 class="text-xl font-bold mb-3">Your Data, Your Rules</h3>
            <p class="text-gray-400 leading-relaxed">Private, secure, encrypted — nothing leaves your control.</p>
          </div>
          <div class="card bg-gray-800/40 border border-gray-700/50 backdrop-blur-md p-7 rounded-2xl hover:scale-[1.03] transition-all duration-300 shadow-lg hover:shadow-indigo-900/30">
            <div class="text-5xl mb-5">📱</div>
            <h3 class="text-xl font-bold mb-3">Works Everywhere</h3>
            <p class="text-gray-400 leading-relaxed">Fully responsive — phone, tablet, laptop, all perfect.</p>
          </div>
          <div class="card bg-gray-800/40 border border-gray-700/50 backdrop-blur-md p-7 rounded-2xl hover:scale-[1.03] transition-all duration-300 shadow-lg hover:shadow-indigo-900/30">
            <div class="text-5xl mb-5">🔔</div>
            <h3 class="text-xl font-bold mb-3">Smart Reminders</h3>
            <p class="text-gray-400 leading-relaxed">Never miss a deadline — gentle, effective notifications.</p>
          </div>
        </div>
      </div>

      <!-- Right column: Auth forms -->
      <div class="space-y-12">

        <!-- Login (default visible) -->
        <div id="login-form" class="block">
          <div class="card bg-gray-800/70 shadow-2xl border border-gray-700 backdrop-blur-lg rounded-2xl overflow-hidden">
            <div class="card-body p-10 md:p-12">
              <h2 class="text-3xl font-bold text-center mb-10 text-indigo-300">Welcome back</h2>

              <form class="space-y-6" method="POST" action="">
                <input type="hidden" name="action" value="login">

                <div>
                  <label class="label">
                    <span class="label-text text-gray-300 font-medium">Email</span>
                  </label>
                  <input type="email" name="email" class="input input-bordered w-full bg-gray-900/70 border-gray-600 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/50" placeholder="you@example.com" required />
                </div>

                <div>
                  <label class="label">
                    <span class="label-text text-gray-300 font-medium">Password</span>
                  </label>
                  <input type="password" name="password" class="input input-bordered w-full bg-gray-900/70 border-gray-600 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/50" placeholder="••••••••" required />
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 text-sm">
                  <label class="cursor-pointer flex items-center gap-3">
                    <input type="checkbox" class="checkbox checkbox-sm border-gray-500" />
                    <span class="text-gray-400">Remember me</span>
                  </label>
                  <a href="#" class="link link-primary text-indigo-400 hover:text-indigo-300">Forgot password?</a>
                </div>

                <button type="submit" class="btn btn-primary w-full btn-lg mt-4 shadow-lg shadow-indigo-900/30 hover:shadow-indigo-900/50 transition-shadow">
                  Sign In
                </button>
              </form>

              <div class="text-center mt-8 text-gray-400">
                Don't have an account? 
                <button id="switch-to-signup" class="text-indigo-400 hover:text-indigo-300 font-medium">Sign up now</button>
              </div>
            </div>
          </div>
        </div>

        <!-- Signup (hidden by default) -->
        <div id="signup-form" class="hidden">
          <div class="card bg-gray-800/70 shadow-2xl border border-gray-700 backdrop-blur-lg rounded-2xl overflow-hidden">
            <div class="card-body p-10 md:p-12">
              <h2 class="text-3xl font-bold text-center mb-10 text-indigo-300">Create your account</h2>

              <form class="space-y-6" method="POST" action="">
                <input type="hidden" name="action" value="register">

                <div>
                  <label class="label">
                    <span class="label-text text-gray-300 font-medium">Username</span>
                  </label>
                  <input type="text" name="name" class="input input-bordered w-full bg-gray-900/70 border-gray-600 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/50" placeholder="user123" required />
                </div>

                <div>
                  <label class="label">
                    <span class="label-text text-gray-300 font-medium">Email</span>
                  </label>
                  <input type="email" name="email" class="input input-bordered w-full bg-gray-900/70 border-gray-600 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/50" placeholder="you@example.com" required />
                </div>

                <div>
                  <label class="label">
                    <span class="label-text text-gray-300 font-medium">Password</span>
                  </label>
                  <input type="password" name="password" class="input input-bordered w-full bg-gray-900/70 border-gray-600 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/50" placeholder="••••••••" required />
                </div>

                <div>
                  <label class="label">
                    <span class="label-text text-gray-300 font-medium">Confirm Password</span>
                  </label>
                  <input type="password" name="password_confirm" class="input input-bordered w-full bg-gray-900/70 border-gray-600 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/50" placeholder="••••••••" required />
                </div>

                <button type="submit" class="btn btn-primary w-full btn-lg mt-4 shadow-lg shadow-indigo-900/30 hover:shadow-indigo-900/50 transition-shadow">
                  Create Account
                </button>
              </form>

              <div class="text-center mt-8 text-gray-400">
                Already have an account? 
                <button id="switch-to-login" class="text-indigo-400 hover:text-indigo-300 font-medium">Log in</button>
              </div>
            </div>
          </div>
        </div>

      </div>
    </div>

    <!-- Footer -->
    <footer class="mt-24 pb-12 text-center text-sm text-gray-500">
      © <?= date('Y') ?> ToDo • Built with focus
    </footer>

  </div>

  <!-- JavaScript -->
  <script src="assets/js/index.js" defer></script>

  <!-- Show loading screen and redirect after successful login -->
  <?php if (isset($_SESSION['success']) && strpos($_SESSION['success'], 'Welcome back') === 0): ?>
    <script>
      document.addEventListener('DOMContentLoaded', function() {
        // Show full-screen loading
        const overlay = document.getElementById('loading-overlay');
        overlay.classList.remove('hidden');

        // Wait 3 seconds, then redirect
        setTimeout(() => {
          window.location.href = '/dashboard.php';
        }, 3000);
      });
    </script>
  <?php endif; ?>

</body>
</html>