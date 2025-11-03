<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý Bằng cấp</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        /* CSS styles remain the same as you provided */
        .content {
            padding: 40px;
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
            width: 100%;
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
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            border: 1px solid #f3f4f6;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
        }

        th {
            padding: 20px 15px;
            text-align: left;
            font-weight: 700;
            color: #374151;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 2px solid #e5e7eb;
        }

        td {
            padding: 18px 15px;
            border-bottom: 1px solid #f3f4f6;
            color: #374151;
            font-size: 14px;
        }

        tbody tr {
            transition: all 0.3s ease;
        }

        tbody tr:hover {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            transform: scale(1.01);
        }

        .id-badge {
            background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
            color: white;
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 12px;
            display: inline-block;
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

        .empty-state p {
            margin: 0;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            border: 1px solid #e5e7eb;
            text-align: center;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: #3b82f6;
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
                min-width: 600px;
            }

            .content {
                padding: 20px;
            }

            .actions {
                justify-content: center;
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
    <div class=" animate-fade-in">
        <div class="header">
            <h1><i class="fas fa-graduation-cap"></i> Quản lý Bằng cấp</h1>
            <p>Hệ thống quản lý thông tin bằng cấp giáo viên</p>
        </div>

        <div class="content">
            <div class="stats">
                <div class="stat-card">
                    <div class="stat-number">
                        <?php
                        $count_sql = "SELECT COUNT(*) as total FROM bang_cap";
                        $count_result = $conn->query($count_sql);
                        $total_degrees = $count_result->fetch_assoc()['total'];
                        echo $total_degrees;
                        ?>
                    </div>
                    <div class="stat-label">Tổng số bằng cấp</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">
                        <?php
                        $teacher_sql = "SELECT COUNT(DISTINCT bang_cap_id) as used_degrees FROM giao_vien WHERE bang_cap_id IS NOT NULL";
                        $teacher_result = $conn->query($teacher_sql);
                        $used_degrees = $teacher_result->fetch_assoc()['used_degrees'];
                        echo $used_degrees;
                        ?>
                    </div>
                    <div class="stat-label">Bằng cấp đang sử dụng</div>
                </div>
            </div>

            <div class="toolbar">
                <a href="index.php?page=bang_cap/form" class="btn btn-primary">
                    <i class="fas fa-plus"></i>
                    Thêm Bằng cấp mới
                </a>

                <div class="search-box">
                    <input type="text" class="search-input" placeholder="Tìm kiếm bằng cấp..." id="searchInput">
                    <i class="fas fa-search search-icon"></i>
                </div>
            </div>

            <div class="table-container">
                <table id="degreesTable">
                    <thead>
                        <tr>
                            <th><i class="fas fa-hashtag"></i> STT</th>
                            <th><i class="fas fa-file-text"></i> Tên đầy đủ</th>
                            <th><i class="fas fa-tag"></i> Tên viết tắt</th>
                            <th><i class="fas fa-cogs"></i> Hành động</th>
                        </tr>
                    </thead>
                    <tbody id="tableBody">
                        <?php
                        // Xử lý xóa
                        if (isset($_GET['delete_id'])) {
                            $id = $_GET['delete_id'];
                            // Cẩn thận: Kiểm tra xem bằng cấp có đang được giáo viên nào sử dụng không trước khi xóa
                            $check_sql = "SELECT COUNT(*) as count FROM giao_vien WHERE bang_cap_id = ?";
                            $stmt_check = $conn->prepare($check_sql);
                            $stmt_check->bind_param("i", $id);
                            $stmt_check->execute();
                            $result_check = $stmt_check->get_result()->fetch_assoc();

                            if ($result_check['count'] > 0) {
                                echo "<script>alert('Không thể xóa bằng cấp này vì đang có giáo viên sử dụng.'); window.location.href='index.php?page=bang_cap/list';</script>";
                            } else {
                                $delete_sql = "DELETE FROM bang_cap WHERE id = ?";
                                $stmt = $conn->prepare($delete_sql);
                                $stmt->bind_param("i", $id);
                                if ($stmt->execute()) {
                                    echo "<script>alert('Xóa thành công!'); window.location.href='index.php?page=bang_cap/list';</script>";
                                } else {
                                    echo "<script>alert('Lỗi khi xóa: " . $conn->error . "');</script>";
                                }
                                $stmt->close();
                            }
                            $stmt_check->close();
                        }

                        $sql = "SELECT * FROM bang_cap ORDER BY id ASC"; // Sắp xếp để STT ổn định
                        $result = $conn->query($sql);

                        if ($result->num_rows > 0) {
                            $stt = 1; // **SỬA ĐỔI: Khởi tạo biến đếm STT**
                            while ($row = $result->fetch_assoc()) {
                                echo "<tr>";
                                // **SỬA ĐỔI: Hiển thị STT thay vì ID**
                                echo "<td><span class='id-badge'>" . $stt . "</span></td>";
                                echo "<td>" . htmlspecialchars($row["ten_day_du"]) . "</td>";
                                echo "<td>" . htmlspecialchars($row["ten_viet_tat"]) . "</td>";
                                echo "<td class='actions'>
                                            <a href='index.php?page=bang_cap/form&id=" . $row["id"] . "' class='btn btn-warning'>
                                                <i class='fas fa-edit'></i> Sửa
                                            </a>
                                            <a href='index.php?page=bang_cap/list&delete_id=" . $row["id"] . "' class='btn btn-danger' onclick='return confirm(\"Bạn có chắc chắn muốn xóa?\")'>
                                                <i class='fas fa-trash'></i> Xóa
                                            </a>
                                          </td>";
                                echo "</tr>";
                                $stt++; // **SỬA ĐỔI: Tăng biến đếm**
                            }
                        } else {
                            echo "<tr><td colspan='4' class='empty-state'>
                                    <i class='fas fa-graduation-cap'></i>
                                    <h3>Chưa có bằng cấp nào</h3>
                                    <p>Hãy thêm bằng cấp đầu tiên để bắt đầu quản lý</p>
                                  </td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        // JavaScript remains the same as you provided
        // Search functionality
        document.getElementById('searchInput').addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const rows = document.querySelectorAll('#tableBody tr');
            let visibleRows = 0;

            rows.forEach(row => {
                // Ignore if it's the empty state row
                if (row.querySelector('.empty-state')) return;

                const text = row.textContent.toLowerCase();
                if (text.includes(searchTerm)) {
                    row.style.display = '';
                    visibleRows++;
                } else {
                    row.style.display = 'none';
                }
            });
        });

        // Add hover effects and animations
        document.querySelectorAll('.btn').forEach(btn => {
            btn.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-2px)';
            });

            btn.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
            });
        });

        // Animate table rows on load
        document.querySelectorAll('tbody tr').forEach((row, index) => {
            if (row.querySelector('.empty-state')) return;
            row.style.animation = `fadeIn 0.6s ease-out ${index * 0.1}s both`;
        });
    </script>
</body>

</html>