<?php
// Giả sử đã có kết nối $conn
// require_once 'database_connection.php';

// --- BƯỚC 1: XỬ LÝ VÀ CHUẨN BỊ DỮ LIỆU ---

// Xử lý bộ lọc
$filter_year = $_GET['nam_hoc'] ?? 'all';

$where_sql = "";
if ($filter_year != 'all') {
    // Lọc an toàn để tránh SQL Injection
    $stmt_filter = $conn->prepare("SELECT 1 FROM ki_hoc WHERE nam_hoc = ?");
    $stmt_filter->bind_param("s", $filter_year);
    $stmt_filter->execute();
    if ($stmt_filter->get_result()->num_rows > 0) {
        $where_sql = "WHERE kh.nam_hoc = '" . $conn->real_escape_string($filter_year) . "'";
    }
    $stmt_filter->close();
}

// Lấy dữ liệu thống kê từ CSDL
$sql = "SELECT 
            hp.ten_hp, 
            kh.nam_hoc, 
            COUNT(lhp.id) as so_luong_lop
        FROM lop_hoc_phan lhp
        JOIN hoc_phan hp ON lhp.hoc_phan_id = hp.id
        JOIN ki_hoc kh ON lhp.ki_hoc_id = kh.id
        $where_sql
        GROUP BY lhp.hoc_phan_id, kh.nam_hoc
        ORDER BY kh.nam_hoc, hp.ten_hp";
$result = $conn->query($sql);

// Khởi tạo các mảng để xử lý dữ liệu
$pivot_data = [];
$module_list = [];
$year_list = [];
$totals_by_module = [];
$totals_by_year = [];

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $ten_hp = $row['ten_hp'];
        $nam_hoc = $row['nam_hoc'];
        $so_luong = (int)$row['so_luong_lop'];

        $pivot_data[$ten_hp][$nam_hoc] = $so_luong;
        if (!in_array($ten_hp, $module_list)) $module_list[] = $ten_hp;
        if (!in_array($nam_hoc, $year_list)) $year_list[] = $nam_hoc;

        @$totals_by_module[$ten_hp] += $so_luong;
        @$totals_by_year[$nam_hoc] += $so_luong;
    }
}
sort($module_list);
sort($year_list);

// --- BƯỚC 2: CHUẨN BỊ DỮ LIỆU CHO BIỂU ĐỒ ---
$chart_labels = $year_list;
$chart_datasets = [];
$colors = [
    ['rgba(59, 130, 246, 0.8)', 'rgba(59, 130, 246, 1)'],
    ['rgba(239, 68, 68, 0.8)', 'rgba(239, 68, 68, 1)'],
    ['rgba(22, 163, 74, 0.8)', 'rgba(22, 163, 74, 1)'],
    ['rgba(245, 158, 11, 0.8)', 'rgba(245, 158, 11, 1)'],
    ['rgba(139, 92, 246, 0.8)', 'rgba(139, 92, 246, 1)'],
    ['rgba(236, 72, 153, 0.8)', 'rgba(236, 72, 153, 1)'],
    ['rgba(15, 118, 110, 0.8)', 'rgba(15, 118, 110, 1)']
];
$color_index = 0;

foreach ($module_list as $ten_hp) {
    $data = [];
    foreach ($year_list as $nam_hoc) {
        $data[] = $pivot_data[$ten_hp][$nam_hoc] ?? 0;
    }
    $chart_datasets[] = [
        'label'           => $ten_hp,
        'data'            => $data,
        'borderColor'     => $colors[$color_index % count($colors)][1],
        'backgroundColor' => $colors[$color_index % count($colors)][0],
        'fill'            => false,
        'tension'         => 0.4 // Làm cho đường cong mượt hơn
    ];
    $color_index++;
}

?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thống kê Lớp học phần</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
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

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.06);
            border: 1px solid #e5e7eb;
            text-align: center;
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: #4f46e5;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #6b7280;
            font-size: 14px;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .report-section {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.07);
            margin-bottom: 40px;
        }

        .report-section h3 {
            font-size: 1.5rem;
            color: #374151;
            margin-bottom: 20px;
        }

        .table-container {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 15px;
            text-align: left;
            border: 1px solid #e5e7eb;
        }

        thead th {
            background-color: #f9fafb;
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            text-align: center;
        }

        tbody th {
            font-weight: 600;
            background-color: #f9fafb;
        }

        td {
            text-align: center;
        }

        tbody tr:hover {
            background-color: #f3f4f6;
        }

        tfoot {
            font-weight: 700;
            background-color: #f1f5f9;
        }

        .total-cell {
            background-color: #eef2ff;
            font-weight: bold;
        }

        .grand-total {
            background-color: #e0e7ff;
            font-size: 1.1em;
            font-weight: bold;
        }

        .filter-form {
            display: flex;
            gap: 15px;
            align-items: center;
            background-color: white;
            padding: 15px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            margin-bottom: 30px;
        }

        .filter-group label {
            font-size: 13px;
            font-weight: 600;
            color: #475569;
            margin-right: 10px;
        }

        .filter-select {
            padding: 10px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            min-width: 200px;
        }

        .animate-fade-in {
            animation: fadeIn 0.8s ease-out;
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
            <h1><i class="fas fa-signal"></i> Thống kê Xu hướng Mở lớp</h1>
        </div>
        <div class="content">

            <div class="stats">
                <div class="stat-card">
                    <div class="stat-number">
                        <?php echo $conn->query("SELECT COUNT(*) FROM lop_hoc_phan")->fetch_row()[0]; ?></div>
                    <div class="stat-label">Tổng số lớp đã mở</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">
                        <?php echo $conn->query("SELECT COUNT(DISTINCT id) FROM hoc_phan")->fetch_row()[0]; ?></div>
                    <div class="stat-label">Học phần riêng biệt</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" style="font-size: 1.8rem; color: #16a34a;">
                        <?php
                        arsort($totals_by_year);
                        echo key($totals_by_year) ?? 'N/A';
                        ?>
                    </div>
                    <div class="stat-label">Năm học sôi động nhất</div>
                </div>
            </div>

            <!-- FORM ĐÃ ĐƯỢC SỬA ĐỂ GIỮ NGUYÊN URL -->
            <form method="get" id="filterForm" class="filter-form">
                <!-- Giữ lại tất cả các tham số GET hiện tại trừ nam_hoc -->
                <?php
                foreach ($_GET as $key => $value) {
                    if ($key !== 'nam_hoc') {
                        echo '<input type="hidden" name="' . htmlspecialchars($key) . '" value="' . htmlspecialchars($value) . '">';
                    }
                }
                ?>

                <div class="filter-group">
                    <label for="filter_year"><i class="fas fa-filter"></i> Lọc theo năm học:</label>
                    <select name="nam_hoc" id="filter_year" class="filter-select" onchange="this.form.submit()">
                        <option value="all">Tất cả các năm</option>
                        <?php
                        $all_years_result = $conn->query("SELECT DISTINCT nam_hoc FROM ki_hoc ORDER BY nam_hoc DESC");
                        while ($year_row = $all_years_result->fetch_assoc()): ?>
                            <option value="<?php echo $year_row['nam_hoc']; ?>"
                                <?php echo ($filter_year == $year_row['nam_hoc']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($year_row['nam_hoc']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </form>

            <?php if (!empty($pivot_data)): ?>

                <div class="report-section">
                    <h3><i class="fas fa-table-list"></i> Bảng Dữ liệu Chi tiết</h3>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Học phần</th>
                                    <?php foreach ($year_list as $nam_hoc): ?>
                                        <th><?php echo htmlspecialchars($nam_hoc); ?></th>
                                    <?php endforeach; ?>
                                    <th class="total-cell">Tổng cộng</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($module_list as $ten_hp): ?>
                                    <tr>
                                        <th><?php echo htmlspecialchars($ten_hp); ?></th>
                                        <?php foreach ($year_list as $nam_hoc): ?>
                                            <td><?php echo $pivot_data[$ten_hp][$nam_hoc] ?? 0; ?></td>
                                        <?php endforeach; ?>
                                        <td class="total-cell"><?php echo $totals_by_module[$ten_hp] ?? 0; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th>Tổng cộng</th>
                                    <?php foreach ($year_list as $nam_hoc): ?>
                                        <td><?php echo $totals_by_year[$nam_hoc] ?? 0; ?></td>
                                    <?php endforeach; ?>
                                    <td class="grand-total"><?php echo array_sum($totals_by_year); ?></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            <?php else: ?>
                <div class="report-section" style="text-align: center;">
                    <h3>Không có dữ liệu</h3>
                    <p>Không tìm thấy dữ liệu thống kê nào khớp với bộ lọc của bạn.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        <?php if (!empty($pivot_data)): ?>
            document.addEventListener('DOMContentLoaded', function() {
                const ctx = document.getElementById('trendsChart').getContext('2d');

                const chartLabels = <?php echo json_encode($chart_labels); ?>;
                const chartDatasets = <?php echo json_encode($chart_datasets); ?>;

                new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: chartLabels,
                        datasets: chartDatasets
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            title: {
                                display: true,
                                text: 'Số lượng lớp mở cho mỗi học phần qua các năm',
                                font: {
                                    size: 16
                                }
                            },
                            legend: {
                                position: 'top',
                            },
                            tooltip: {
                                mode: 'index',
                                intersect: false
                            }
                        },
                        scales: {
                            x: {
                                title: {
                                    display: true,
                                    text: 'Năm học'
                                }
                            },
                            y: {
                                beginAtZero: true,
                                title: {
                                    display: true,
                                    text: 'Số lớp đã mở'
                                }
                            }
                        },
                        interaction: {
                            intersect: false,
                            mode: 'index',
                        }
                    }
                });
            });
        <?php endif; ?>
    </script>
</body>

</html>