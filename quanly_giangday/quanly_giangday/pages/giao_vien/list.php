<?php
// Giả sử đã có kết nối $conn
// require_once 'database_connection.php';
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý Giáo viên</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        /* Toàn bộ CSS từ giao diện mẫu được giữ nguyên ở đây */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background-color: #f8fafc;
            color: #334155;
            line-height: 1.6;
        }

        .content {
            padding: 40px;
        }

        .content-title {
            font-size: 2rem;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 30px;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 15px;
        }

        .toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 20px;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            font-size: 14px;
            cursor: pointer;
        }

        .btn-primary {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(59, 130, 246, 0.4);
        }

        .btn-warning {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            color: white;
        }

        .btn-warning:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(245, 158, 11, 0.4);
        }

        .btn-danger {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white;
        }

        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(239, 68, 68, 0.4);
        }

        .search-box {
            position: relative;
            max-width: 300px;
        }

        .search-input {
            padding: 12px 45px 12px 15px;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .search-input:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .search-icon {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #6b7280;
        }

        .table-container {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.07);
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            background-color: #f9fafb;
        }

        th {
            padding: 20px 15px;
            text-align: left;
            font-weight: 700;
            color: #374151;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 2px solid #e5e7eb;
            white-space: nowrap;
        }

        td {
            padding: 18px 15px;
            border-bottom: 1px solid #f3f4f6;
            color: #374151;
            font-size: 14px;
            vertical-align: middle;
        }

        tbody tr:last-child td {
            border-bottom: none;
        }

        tbody tr:hover {
            background-color: #f8fafc;
        }

        .actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #6b7280;
        }

        .empty-state i {
            font-size: 4rem;
            color: #d1d5db;
            margin-bottom: 20px;
            display: block;
        }

        .empty-state h3 {
            font-size: 1.5rem;
            margin-bottom: 10px;
            color: #374151;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.06);
            border: 1px solid #e5e7eb;
            text-align: center;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: #4f46e5;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #6b7280;
            font-size: 14px;
            font-weight: 500;
        }

        @media (max-width: 768px) {
            .toolbar {
                flex-direction: column;
                align-items: stretch;
            }

            .search-box {
                max-width: none;
            }

            .table-container {
                overflow-x: auto;
            }

            table {
                min-width: 900px;
                /* Tăng chiều rộng tối thiểu cho bảng nhiều cột */
            }

            .content {
                padding: 20px;
            }

            .actions {
                justify-content: flex-start;
            }
        }

        .animate-fade-in {
            animation: fadeIn 0.6s ease-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>

<body>
    <div class="animate-fade-in">
        <div class="header">
            <h1><i class="fas fa-chalkboard-teacher"></i> Quản lý Thông tin Giáo viên</h1>
            <p>Hệ thống quản lý thông tin giáo viên</p>
        </div>
        <div class="content">



            <div class="stats">
                <div class="stat-card">
                    <div class="stat-number">
                        <?php
                        // Đếm tổng số giáo viên
                        $count_gv_sql = "SELECT COUNT(*) as total FROM giao_vien";
                        $count_gv_result = $conn->query($count_gv_sql);
                        echo $count_gv_result->fetch_assoc()['total'];
                        ?>
                    </div>
                    <div class="stat-label">Tổng số Giáo viên</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">
                        <?php
                        // Đếm tổng số khoa
                        $count_khoa_sql = "SELECT COUNT(*) as total FROM khoa";
                        $count_khoa_result = $conn->query($count_khoa_sql);
                        echo $count_khoa_result->fetch_assoc()['total'];
                        ?>
                    </div>
                    <div class="stat-label">Tổng số Khoa</div>
                </div>
            </div>

            <div class="toolbar">
                <a href="index.php?page=giao_vien/form" class="btn btn-primary">
                    <i class="fas fa-user-plus"></i>
                    Thêm Giáo viên mới
                </a>
                <div class="search-box">
                    <input type="text" class="search-input" placeholder="Tìm kiếm giáo viên (mã, tên, email...)"
                        id="searchInput">
                    <i class="fas fa-search search-icon"></i>
                </div>
            </div>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th><i class="fas fa-id-badge"></i> Mã GV</th>
                            <th><i class="fas fa-user"></i> Họ tên</th>
                            <th><i class="fas fa-calendar-alt"></i> Ngày sinh</th>
                            <th><i class="fas fa-envelope"></i> Email</th>
                            <th><i class="fas fa-phone"></i> Điện thoại</th>
                            <th><i class="fas fa-university"></i> Khoa</th>
                            <th><i class="fas fa-graduation-cap"></i> Bằng cấp</th>
                            <th><i class="fas fa-cogs"></i> Hành động</th>
                        </tr>
                    </thead>
                    <tbody id="tableBody">
                        <?php
                        // CẢI TIẾN: Xử lý xóa an toàn
                        if (isset($_GET['delete_id'])) {
                            $id = $_GET['delete_id'];

                            // Kiểm tra xem giáo viên có đang được phân công giảng dạy không
                            // (Giả sử có bảng `phan_cong_giang_day` với cột `giao_vien_id`)
                            $check_sql = "SELECT COUNT(*) as count FROM lop_hoc_phan WHERE giao_vien_id = ?";
                            $stmt_check = $conn->prepare($check_sql);
                            $stmt_check->bind_param("i", $id);
                            $stmt_check->execute();
                            $result_check = $stmt_check->get_result()->fetch_assoc();

                            if ($result_check['count'] > 0) {
                                echo "<script>alert('Không thể xóa Giáo viên này vì đang có lịch giảng dạy.'); window.location.href='index.php?page=giao_vien/list';</script>";
                            } else {
                                $delete_sql = "DELETE FROM giao_vien WHERE id = ?";
                                $stmt = $conn->prepare($delete_sql);
                                $stmt->bind_param("i", $id);
                                if ($stmt->execute()) {
                                    echo "<script>alert('Xóa giáo viên thành công!'); window.location.href='index.php?page=giao_vien/list';</script>";
                                } else {
                                    echo "<script>alert('Lỗi khi xóa: " . htmlspecialchars($conn->error) . "'); window.location.href='index.php?page=giao_vien/list';</script>";
                                }
                                $stmt->close();
                            }
                            $stmt_check->close();
                            exit();
                        }

                        // Lấy dữ liệu giáo viên
                        $sql = "SELECT gv.id, gv.ma_gv, gv.ho_ten, gv.ngay_sinh, gv.email, gv.dien_thoai, k.ten_viet_tat as ten_khoa, bc.ten_viet_tat as ten_bang_cap
                                FROM giao_vien gv
                                LEFT JOIN khoa k ON gv.khoa_id = k.id
                                LEFT JOIN bang_cap bc ON gv.bang_cap_id = bc.id
                                ORDER BY gv.id DESC";
                        $result = $conn->query($sql);

                        if ($result->num_rows > 0) {
                            while ($row = $result->fetch_assoc()) {
                                echo "<tr>";
                                echo "<td>" . htmlspecialchars($row["ma_gv"]) . "</td>";
                                echo "<td>" . htmlspecialchars($row["ho_ten"]) . "</td>";
                                echo "<td>" . date("d/m/Y", strtotime($row["ngay_sinh"])) . "</td>";
                                echo "<td>" . htmlspecialchars($row["email"]) . "</td>";
                                echo "<td>" . htmlspecialchars($row["dien_thoai"]) . "</td>";
                                echo "<td>" . htmlspecialchars($row["ten_khoa"]) . "</td>";
                                echo "<td>" . htmlspecialchars($row["ten_bang_cap"]) . "</td>";
                                echo "<td class='actions'>
                                        <a href='index.php?page=giao_vien/form&id=" . $row["id"] . "' class='btn btn-warning'>
                                            <i class='fas fa-edit'></i> Sửa
                                        </a>
                                        <a href='index.php?page=giao_vien/list&delete_id=" . $row["id"] . "' class='btn btn-danger' onclick='return confirm(\"Bạn có chắc chắn muốn xóa giáo viên " . htmlspecialchars($row['ho_ten']) . "?\")'>
                                            <i class='fas fa-trash'></i> Xóa
                                        </a>
                                      </td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='8' class='empty-state'>
                                    <i class='fas fa-chalkboard-teacher'></i>
                                    <h3>Chưa có giáo viên nào</h3>
                                    <p>Hãy thêm một giáo viên mới để bắt đầu quản lý.</p>
                                  </td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Chức năng tìm kiếm
            const searchInput = document.getElementById('searchInput');
            if (searchInput) {
                searchInput.addEventListener('input', function() {
                    const searchTerm = this.value.toLowerCase();
                    const rows = document.querySelectorAll('#tableBody tr');

                    rows.forEach(row => {
                        if (row.querySelector('.empty-state')) return;
                        const text = row.textContent.toLowerCase();
                        if (text.includes(searchTerm)) {
                            row.style.display = '';
                        } else {
                            row.style.display = 'none';
                        }
                    });
                });
            }

            // Hiệu ứng động cho các hàng trong bảng
            document.querySelectorAll('#tableBody tr').forEach((row, index) => {
                if (!row.querySelector('.empty-state')) {
                    row.style.animation = `fadeIn 0.5s ease-out ${index * 0.05}s both`;
                }
            });
        });
    </script>
</body>

</html>