<?php
$current_page = isset($_GET['page']) ? $_GET['page'] : 'home';

function isActiveModule($module_prefix, $current_page)
{
    return strpos($current_page, $module_prefix) === 0 ? 'active' : '';
}

function isActive($page, $current_page)
{
    return $page === $current_page ? 'active' : '';
}
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sidebar Navigation</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            background-color: #f4f4f4;
            color: #333;
        }

        .header,
        .footer {
            background-color: #0056b3;
            color: white;
            text-align: center;
            padding: 0.5rem;
        }

        .container {
            display: flex;
            min-height: calc(100vh - 130px);
        }

        .sidebar {
            width: 280px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
            border-right: none;
            box-shadow: 4px 0 15px rgba(0, 0, 0, 0.1);
            position: relative;
            overflow: hidden;
        }

        .sidebar::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="20" cy="20" r="1" fill="white" opacity="0.05"/><circle cx="80" cy="40" r="1" fill="white" opacity="0.05"/><circle cx="40" cy="80" r="1" fill="white" opacity="0.05"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
            pointer-events: none;
        }

        .sidebar nav {
            position: relative;
            z-index: 1;
        }

        .sidebar nav ul {
            list-style-type: none;
            padding: 0;
            margin: 0;
        }

        .sidebar nav ul li {
            margin-bottom: 8px;
        }

        .sidebar nav ul li a {
            text-decoration: none;
            color: rgba(255, 255, 255, 0.9);
            display: block;
            padding: 12px 16px;
            border-radius: 12px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            font-weight: 500;
            letter-spacing: 0.5px;
        }

        .sidebar nav ul li a::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s;
        }

        .sidebar nav ul li a:hover::before {
            left: 100%;
        }

        .sidebar nav ul li a:hover {
            background: rgba(255, 255, 255, 0.15);
            transform: translateX(8px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
            border-color: rgba(255, 255, 255, 0.2);
        }

        .sidebar nav ul li a.active {
            background: rgba(255, 255, 255, 0.2);
            color: #fff;
            transform: translateX(8px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
            border-color: rgba(255, 255, 255, 0.3);
            font-weight: 600;
        }

        .sidebar nav ul li a.active::after {
            content: '';
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            width: 6px;
            height: 6px;
            background: #fff;
            border-radius: 50%;
            box-shadow: 0 0 10px rgba(255, 255, 255, 0.6);
        }

        .sidebar nav ul li strong {
            display: block;
            padding: 16px 0 12px 0;
            color: #fff;
            border-bottom: 2px solid rgba(255, 255, 255, 0.2);
            margin-bottom: 15px;
            font-size: 16px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            position: relative;
        }

        .sidebar nav ul li strong::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 60px;
            height: 2px;
            background: linear-gradient(90deg, #fff, transparent);
            border-radius: 2px;
        }

        .main-content {
            flex-grow: 1;
            padding: 20px;
            background-color: white;
        }

        h2,
        h3 {
            color: #0056b3;
            border-bottom: 2px solid #0056b3;
            padding-bottom: 5px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        table,
        th,
        td {
            border: 1px solid #ddd;
        }

        th,
        td {
            padding: 12px;
            text-align: left;
        }

        th {
            background-color: #e9ecef;
            font-weight: bold;
        }

        tr:nth-child(even) {
            background-color: #f8f9fa;
        }

        .btn {
            display: inline-block;
            padding: 8px 15px;
            font-size: 14px;
            cursor: pointer;
            text-align: center;
            text-decoration: none;
            outline: none;
            color: #fff;
            border: none;
            border-radius: 5px;
            margin: 5px 2px;
        }

        .btn-primary {
            background-color: #007bff;
        }

        .btn-primary:hover {
            background-color: #0069d9;
        }

        .btn-success {
            background-color: #28a745;
        }

        .btn-success:hover {
            background-color: #218838;
        }

        .btn-warning {
            background-color: #ffc107;
            color: #212529;
        }

        .btn-warning:hover {
            background-color: #e0a800;
        }

        .btn-danger {
            background-color: #dc3545;
        }

        .btn-danger:hover {
            background-color: #c82333;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }

        .form-group input[type="text"],
        .form-group input[type="date"],
        .form-group input[type="email"],
        .form-group input[type="number"],
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 8px;
            border: 1px solid #ccc;
            border-radius: 4px;
            box-sizing: border-box;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }
    </style>
</head>

<body>
    <div class="container">
        <aside class="sidebar">
            <nav>
                <ul>
                    <li><strong>1. Quản lý giáo viên</strong></li>
                    <li><a href="index.php?page=bang_cap/list"
                            class="<?php echo isActiveModule('bang_cap/', $current_page); ?>">1.1. Danh mục bằng cấp</a>
                    </li>
                    <li><a href="index.php?page=khoa/list"
                            class="<?php echo isActiveModule('khoa/', $current_page); ?>">1.2. Danh mục khoa</a></li>
                    <li><a href="index.php?page=giao_vien/list"
                            class="<?php echo isActiveModule('giao_vien/', $current_page); ?>">1.3. Thông tin giáo
                            viên</a></li>
                    <li><a href="index.php?page=thong_ke/gv"
                            class="<?php echo isActive('thong_ke/gv', $current_page); ?>">1.4. Thống kê giáo viên</a>
                    </li>

                    <li><strong>2. Quản lý lớp học phần</strong></li>
                    <li><a href="index.php?page=hoc_phan/list"
                            class="<?php echo isActiveModule('hoc_phan/', $current_page); ?>">2.1. Học phần</a></li>
                    <li><a href="index.php?page=ki_hoc/list"
                            class="<?php echo isActiveModule('ki_hoc/', $current_page); ?>">2.2. Kì học</a></li>
                    <li><a href="index.php?page=lop_hoc_phan/list"
                            class="<?php echo isActiveModule('lop_hoc_phan/', $current_page); ?>">2.3. Lớp học phần</a>
                    </li>
                    <li><a href="index.php?page=phan_cong/form"
                            class="<?php echo isActiveModule('phan_cong/', $current_page); ?>">2.4. Phân công giảng
                            viên</a></li>
                    <li><a href="index.php?page=thong_ke/lop"
                            class="<?php echo isActive('thong_ke/lop', $current_page); ?>">2.5. Thống kê lớp mở</a></li>

                    <li><strong>3. Thanh toán & Cấu hình</strong></li>
                    <li><a href="index.php?page=cau_hinh/setting"
                            class="<?php echo isActiveModule('cau_hinh/', $current_page); ?>">3.1. Thiết lập & Lịch
                            sử</a></li>
                    <li><a href="index.php?page=thanh_toan/tinh_tien"
                            class="<?php echo isActive('thanh_toan/tinh_tien', $current_page); ?>">3.2. Tính tiền
                            dạy</a></li>

                    <li><strong>4. Báo cáo</strong></li>
                    <li><a href="index.php?page=bao_cao/baocao_giaovien_nam"
                            class="<?php echo isActive('bao_cao/baocao_giaovien_nam', $current_page); ?>">4.1. Theo
                            năm</a></li>
                    <li><a href="index.php?page=bao_cao/baocao_giaovien_khoa"
                            class="<?php echo isActive('bao_cao/baocao_giaovien_khoa', $current_page); ?>">4.2. Theo
                            khoa</a></li>
                    <li><a href="index.php?page=bao_cao/baocao_giaovien_truong"
                            class="<?php echo isActive('bao_cao/baocao_giaovien_truong', $current_page); ?>">4.2. Theo
                            trường</a></li>
                </ul>
            </nav>
        </aside>
    </div>

    <script>
        function setActive(clickedElement) {
            const allLinks = document.querySelectorAll('.sidebar nav ul li a');
            allLinks.forEach(link => link.classList.remove('active'));
            clickedElement.classList.add('active');
        }
    </script>
</body>

</html>