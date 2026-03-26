<?php
/**
 * Common HTML header — included at top of every public page
 * $page_title must be set before including this file
 */
if (session_status() === PHP_SESSION_NONE) session_start();
$_page_title = isset($page_title) ? e($page_title) . ' | LearnHub' : 'LearnHub — Learn Anything';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $_page_title ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Sora:wght@400;600;700&display=swap">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css">
</head>
<body>

<!-- ═══════════ NAVBAR ═══════════ -->
<nav class="navbar navbar-expand-lg lms-navbar sticky-top">
  <div class="container">
    <!-- Brand -->
    <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="<?= BASE_URL ?>/index.php">
      <span class="brand-icon"><i class="bi bi-mortarboard-fill"></i></span>
      <span>Learn<span class="text-accent">Hub</span></span>
    </a>

    <!-- Search bar (desktop) -->
    <form class="d-none d-lg-flex flex-grow-1 mx-4" action="<?= BASE_URL ?>/courses.php" method="GET">
      <div class="input-group lms-search">
        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
        <input type="search" name="q" class="form-control border-start-0 ps-0"
               placeholder="Search for anything…"
               value="<?= e($_GET['q'] ?? '') ?>">
        <button class="btn btn-accent" type="submit">Search</button>
      </div>
    </form>

    <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navMain">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="navMain">
      <!-- Mobile search -->
      <form class="d-lg-none my-2" action="<?= BASE_URL ?>/courses.php" method="GET">
        <div class="input-group">
          <input type="search" name="q" class="form-control" placeholder="Search courses…" value="<?= e($_GET['q'] ?? '') ?>">
          <button class="btn btn-accent" type="submit"><i class="bi bi-search"></i></button>
        </div>
      </form>

      <ul class="navbar-nav ms-auto align-items-lg-center gap-1">
        <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/courses.php">Courses</a></li>

        <?php if (is_logged_in()): ?>
          <?php if (is_student()): ?>
            <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/student/dashboard.php">My Learning</a></li>
            <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/student/wishlist.php"><i class="bi bi-heart"></i></a></li>
          <?php elseif (is_instructor()): ?>
            <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/instructor/dashboard.php">Dashboard</a></li>
          <?php elseif (is_admin()): ?>
            <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/admin/dashboard.php">Admin Panel</a></li>
          <?php endif; ?>

          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle d-flex align-items-center gap-2" href="#" data-bs-toggle="dropdown">
              <span class="avatar-sm"><?= strtoupper(substr($_SESSION['user_name'] ?? 'U', 0, 1)) ?></span>
              <span class="d-none d-lg-inline"><?= e($_SESSION['user_name'] ?? '') ?></span>
            </a>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
              <li><span class="dropdown-item-text text-muted small"><?= e($_SESSION['user_email'] ?? '') ?></span></li>
              <li><hr class="dropdown-divider my-1"></li>
              <li><a class="dropdown-item" href="<?= BASE_URL ?>/profile.php"><i class="bi bi-person me-2"></i>Profile</a></li>
              <li><a class="dropdown-item text-danger" href="<?= BASE_URL ?>/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
            </ul>
          </li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/login.php">Log in</a></li>
          <li class="nav-item"><a class="btn btn-accent btn-sm px-3" href="<?= BASE_URL ?>/register.php">Sign up free</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
<!-- / NAVBAR -->

<main>
