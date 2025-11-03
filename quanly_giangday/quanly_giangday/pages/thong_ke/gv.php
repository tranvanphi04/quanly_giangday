<?php
// Giả sử đã có kết nối $conn
// require_once 'database_connection.php';

// --- BƯỚC 1: XỬ LÝ VÀ CHUẨN BỊ DỮ LIỆU CHO BẢNG THỐNG KÊ ---

// Lấy toàn bộ dữ liệu thống kê từ CSDL
$sql = "SELECT 
            k.ten_day_du AS ten_khoa, 
            bc.ten_day_du AS ten_bang_cap, 
            COUNT(gv.id) AS so_luong
        FROM giao_vien gv
        JOIN khoa k ON gv.khoa_id = k.id
        JOIN bang_cap bc ON gv.bang_cap_id = bc.id
        GROUP BY gv.khoa_id, gv.bang_cap_id
        ORDER BY ten_khoa, ten_bang_cap";
$result = $conn->query($sql);

// Khởi tạo các mảng để xử lý dữ liệu cho bảng chéo
$pivot_data = [];
$khoa_list = [];
$bang_cap_list = [];
$totals_by_khoa = [];
$totals_by_bang_cap = [];

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $ten_khoa = $row['ten_khoa'];
        $ten_bang_cap = $row['ten_bang_cap'];
        $so_luong = (int)$row['so_luong'];

        // Dữ liệu cho bảng chéo
        $pivot_data[$ten_khoa][$ten_bang_cap] = $so_luong;

        // Lấy danh sách không trùng lặp
        if (!in_array($ten_khoa, $khoa_list)) {
            $khoa_list[] = $ten_khoa;
        }
        if (!in_array($ten_bang_cap, $bang_cap_list)) {
            $bang_cap_list[] = $ten_bang_cap;
        }

        // Tính tổng
        @$totals_by_khoa[$ten_khoa] += $so_luong;
        @$totals_by_bang_cap[$ten_bang_cap] += $so_luong;
    }
}
sort($khoa_list);
sort($bang_cap_list);

?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Báo cáo Thống kê Giảng viên</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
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
            <h1><i class="fas fa-table"></i> Báo cáo Thống kê Giảng viên</h1>
        </div>
        <div class="content">


            <div class="stats">
                <div class="stat-card">
                    <div class="stat-number">
                        <?php echo $conn->query("SELECT COUNT(*) FROM giao_vien")->fetch_row()[0]; ?></div>
                    <div class="stat-label">Tổng số Giảng viên</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo count($khoa_list); ?></div>
                    <div class="stat-label">Tổng số Khoa</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo count($bang_cap_list); ?></div>
                    <div class="stat-label">Tổng số Bằng cấp</div>
                </div>
            </div>

            <div class="report-section">
                <h3><i class="fas fa-table-list"></i> Bảng Thống kê Chi tiết theo Khoa và Bằng cấp</h3>
                <div class="table-container">
                    <?php if (!empty($pivot_data)): ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Khoa</th>
                                    <?php foreach ($bang_cap_list as $ten_bang_cap): ?>
                                        <th><?php echo htmlspecialchars($ten_bang_cap); ?></th>
                                    <?php endforeach; ?>
                                    <th class="total-cell">Tổng cộng</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($khoa_list as $ten_khoa): ?>
                                    <tr>
                                        <th><?php echo htmlspecialchars($ten_khoa); ?></th>
                                        <?php foreach ($bang_cap_list as $ten_bang_cap): ?>
                                            <td><?php echo $pivot_data[$ten_khoa][$ten_bang_cap] ?? 0; ?></td>
                                        <?php endforeach; ?>
                                        <td class="total-cell"><?php echo $totals_by_khoa[$ten_khoa] ?? 0; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th>Tổng cộng</th>
                                    <?php foreach ($bang_cap_list as $ten_bang_cap): ?>
                                        <td><?php echo $totals_by_bang_cap[$ten_bang_cap] ?? 0; ?></td>
                                    <?php endforeach; ?>
                                    <td class="grand-total"><?php echo array_sum($totals_by_bang_cap); ?></td>
                                </tr>
                            </tfoot>
                        </table>
                    <?php else: ?>
                        <p style="text-align: center; padding: 20px;">Không có dữ liệu thống kê để hiển thị.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>

</html>