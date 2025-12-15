<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Check if user is logged in
$isLoggedIn = isLoggedIn();
$userRole = getUserRole();

// Determine which page to show
$page = $_GET['page'] ?? 'landing';

// If not logged in and trying to access protected pages, redirect to landing
if (!$isLoggedIn && !in_array($page, ['landing', 'login', 'register', 'restaurants', 'restaurant_stats'])) {
    $page = 'landing';
}

// Map pages to actual files
$pageMap = [
    'landing' => 'pages/landing/index.php',
    'restaurants' => 'pages/landing/restaurants.php',
    'restaurant_stats' => 'pages/landing/restaurant_stats.php',
    'login' => 'pages/auth/login.php',
    'register' => 'pages/auth/register.php',
    'logout' => 'pages/auth/logout.php',
    
    // Member pages
    'member-home' => 'pages/member/dashboard.php',
    'member-tasks' => 'pages/member/tasks.php',
    'member-store' => 'pages/member/store.php',
    'member-bank' => 'pages/member/bank.php',
    'member-statistics' => 'pages/member/statistics.php',
    'member-profile' => 'pages/member/profile.php',
    
    // Admin pages
    'admin-home' => 'pages/admin/dashboard.php',
    'admin-restaurants' => 'pages/admin/restaurants.php',
    'admin-categories' => 'pages/admin/categories.php',
    'admin-store' => 'pages/admin/store.php',
    'admin-design' => 'pages/admin/design.php',
    'admin-reports' => 'pages/admin/reports.php',
    'admin-users' => 'pages/admin/users.php',
    'admin-tasks' => 'pages/admin/tasks.php',
    'admin-comments' => 'pages/admin/comments.php',
    
    // Owner pages
    'owner-home' => 'pages/owner/dashboard.php',
    'owner-ratings' => 'pages/owner/ratings.php',
    'owner-reports' => 'pages/owner/reports.php',
    'owner-profile' => 'pages/owner/profile.php'
];

// Default to landing if page not found
if (!isset($pageMap[$page])) {
    $page = 'landing';
}

// Include the header
include 'includes/header.php';

// Include the page content
if (file_exists($pageMap[$page])) {
    include $pageMap[$page];
} else {
    echo '<div class="container py-5">
            <div class="alert alert-danger">
                <h4>الصفحة غير موجودة</h4>
                <p>عذراً، الصفحة التي تبحث عنها غير موجودة.</p>
                <a href="index.php" class="btn btn-primary">العودة للرئيسية</a>
            </div>
          </div>';
}

// Include the footer
include 'includes/footer.php';
?>