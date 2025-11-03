<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/header.php';
?>

<div class="container">
    <?php require_once 'includes/sidebar.php'; ?>
    <main class="main-content">
        <?php
        // Lấy trang từ URL, vd: index.php?page=giao_vien/list
        $page = isset($_GET['page']) ? $_GET['page'] : 'home';
        $path = 'pages/' . $page . '.php';

        if (file_exists($path)) {
            include $path;
        } else {
            echo '<h1>Chào mừng đến với Hệ thống Quản lý Giảng dạy</h1>';
            echo '<p>Vui lòng chọn một chức năng từ menu bên trái.</p>';
        }
        ?>
    </main>
</div>