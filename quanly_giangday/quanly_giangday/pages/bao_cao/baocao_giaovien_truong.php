<?php
// File: baocao_giaovien_truong.php (Nội dung cho vùng content)

// require_once '../database_connection.php';

$page_title = 'Báo cáo Tiền dạy Toàn trường';
$page_icon = 'fa-solid fa-school';

// --- HÀM TÍNH TOÁN MỚI (Đồng bộ với các trang khác) ---
function getHeSoLopFromConfig($so_sinh_vien, $configs)
{
    if ($so_sinh_vien < 20) return floatval($configs['he_so_lop_lt_20'] ?? -0.3);
    if ($so_sinh_vien <= 29) return floatval($configs['he_so_lop_20_29'] ?? -0.2);
    if ($so_sinh_vien <= 39) return floatval($configs['he_so_lop_30_39'] ?? -0.1);
    if ($so_sinh_vien <= 49) return floatval($configs['he_so_lop_40_49'] ?? 0.0);
    if ($so_sinh_vien <= 59) return floatval($configs['he_so_lop_50_59'] ?? 0.1);
    if ($so_sinh_vien <= 69) return floatval($configs['he_so_lop_60_69'] ?? 0.2);
    if ($so_sinh_vien <= 79) return floatval($configs['he_so_lop_70_79'] ?? 0.3);
    return floatval($configs['he_so_lop_gte_80'] ?? 0.4);
}
// --- KẾT THÚC HÀM ---


// Lấy dữ liệu cho form
$nam_hoc_list = $conn->query("SELECT DISTINCT nam_hoc FROM ki_hoc ORDER BY nam_hoc DESC");

// Xử lý form
$ket_qua_truong = [];
$tong_tien_truong = 0;
$selected_nam_hoc = $_POST['nam_hoc'] ?? null;

if ($_SERVER["REQUEST_METHOD"] == "POST" && $selected_nam_hoc) {
    // --- CẬP NHẬT LOGIC LẤY CẤU HÌNH THEO NĂM HỌC ---
    $configs = [];
    $stmt_get_config = $conn->prepare("SELECT cau_hinh_json FROM cau_hinh_lich_su WHERE nam_hoc = ? ORDER BY thoi_gian_thay_doi DESC LIMIT 1");
    $stmt_get_config->bind_param("s", $selected_nam_hoc);
    $stmt_get_config->execute();
    $result_config = $stmt_get_config->get_result();
    if ($result_config->num_rows > 0) {
        $configs = json_decode($result_config->fetch_assoc()['cau_hinh_json'], true);
    } else {
        // Fallback: nếu năm học đó chưa có config, lấy config chung
        $configs_result = $conn->query("SELECT config_key, config_value FROM cau_hinh");
        while ($row = $configs_result->fetch_assoc()) {
            $configs[$row['config_key']] = $row['config_value'];
        }
    }
    $stmt_get_config->close();

    $tien_mot_tiet = (float)($configs['tien_mot_tiet'] ?? 100000);

    // Truy vấn chính: Lấy toàn bộ dữ liệu dạy của toàn trường trong năm
    $sql = "SELECT 
                k.id as khoa_id, k.ten_day_du,
                hp.so_tiet,
                hp.he_so,
                lhp.so_sinh_vien,
                gv.bang_cap_id,
                gv.id as giao_vien_id
            FROM lop_hoc_phan AS lhp
            JOIN giao_vien AS gv ON lhp.giao_vien_id = gv.id
            JOIN hoc_phan AS hp ON lhp.hoc_phan_id = hp.id
            JOIN ki_hoc AS kh ON lhp.ki_hoc_id = kh.id
            JOIN khoa AS k ON gv.khoa_id = k.id
            WHERE kh.nam_hoc = ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $selected_nam_hoc);

    // ...
    $stmt->execute();
    $result = $stmt->get_result();

    $tien_theo_khoa = [];
    $gv_theo_khoa = [];
    while ($row = $result->fetch_assoc()) {
        // --- CẬP NHẬT LOGIC TÍNH TOÁN ---
        $he_so_gv = (float)($configs['he_so_bang_cap_' . $row['bang_cap_id']] ?? 1.0);
        $he_so_hp = (float)($row['he_so'] ?? 1.0);
        $he_so_lop = getHeSoLopFromConfig($row['so_sinh_vien'], $configs);

        $so_tiet_quy_doi = $row['so_tiet'] * ($he_so_hp + $he_so_lop);
        $tien_lop = $so_tiet_quy_doi * $he_so_gv * $tien_mot_tiet;
        // --- KẾT THÚC CẬP NHẬT TÍNH TOÁN ---

        // --- LOGIC GOM NHÓM MỚI THEO TÊN KHOA ---
        $ten_khoa = $row['ten_day_du']; // Dùng tên khoa làm key
        $giao_vien_id = $row['giao_vien_id'];

        // Nếu khoa này chưa có trong mảng, khởi tạo nó
        if (!isset($tien_theo_khoa[$ten_khoa])) {
            $tien_theo_khoa[$ten_khoa] = [
                'tong_tien' => 0,
                'ten_khoa'  => $ten_khoa // Lưu lại tên khoa để hiển thị
            ];
            $gv_theo_khoa[$ten_khoa] = [];
        }

        // Cộng dồn tiền và ghi nhận giáo viên
        $tien_theo_khoa[$ten_khoa]['tong_tien'] += $tien_lop;
        $gv_theo_khoa[$ten_khoa][$giao_vien_id] = 1;
    }
    $stmt->close();

    // Gán số lượng GV duy nhất vào kết quả (key bây giờ là tên khoa)
    foreach ($tien_theo_khoa as $ten_khoa_key => &$data) {
        $data['so_luong_gv'] = isset($gv_theo_khoa[$ten_khoa_key]) ? count($gv_theo_khoa[$ten_khoa_key]) : 0;
    }
    unset($data); // Hủy tham chiếu sau vòng lặp

    $ket_qua_truong = $tien_theo_khoa;
    // echo $ket_qua_truong; // Dòng này đã được xóa ở lần sửa trước
    $tong_tien_truong = array_sum(array_column($ket_qua_truong, 'tong_tien'));
    // ...
}
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }

        /* Hiệu ứng trượt lên */
        .slide-up {
            opacity: 0;
            transform: translateY(50px);
            animation: slideUp 0.8s ease-out forwards;
        }

        .slide-up:nth-child(1) {
            animation-delay: 0.1s;
        }

        .slide-up:nth-child(2) {
            animation-delay: 0.3s;
        }

        .slide-up:nth-child(3) {
            animation-delay: 0.5s;
        }

        .slide-up:nth-child(4) {
            animation-delay: 0.7s;
        }

        @keyframes slideUp {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Header */
        .content-title {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 30px;
            margin: 20px auto 30px;
            max-width: 1200px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            text-align: center;
            color: #2c3e50;
            font-size: 2.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
        }

        .content-title i {
            color: #667eea;
            font-size: 2.8rem;
        }

        /* Report Section */
        .report-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 30px;
            margin: 20px auto 30px;
            max-width: 1200px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .report-section h3 {
            color: #2c3e50;
            font-size: 1.5rem;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .filter-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            align-items: end;
        }

        .row {
            display: contents;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            color: #34495e;
            font-weight: 600;
            margin-bottom: 8px;
            font-size: 0.95rem;
        }

        .form-group select {
            padding: 15px;
            border: 2px solid #e9ecef;
            border-radius: 15px;
            font-size: 1rem;
            background: white;
            transition: all 0.3s ease;
            outline: none;
        }

        .form-group select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-group button {
            padding: 15px 30px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 15px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .form-group button:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
        }

        .form-group button:before {
            content: '\f201';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
        }

        /* Stats Cards */
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin: 20px auto 30px;
            max-width: 1200px;
            padding: 0 20px;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 25px;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.15);
        }

        .stat-card:before {
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            font-size: 2.5rem;
            display: block;
            margin-bottom: 15px;
            color: #667eea;
        }

        .stat-card:nth-child(1):before {
            content: '\f073';
        }

        .stat-card:nth-child(2):before {
            content: '\f0c0';
        }

        .stat-card:nth-child(3):before {
            content: '\f53a';
        }

        .stat-number {
            font-size: 1.8rem;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #7f8c8d;
            font-size: 0.95rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        /* Table */
        .table-container {
            overflow-x: auto;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            margin-top: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        th,
        td {
            padding: 18px;
            text-align: left;
            border-bottom: 2px solid #f8f9fa;
        }

        th {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-size: 0.9rem;
        }

        th:first-child {
            border-top-left-radius: 15px;
        }

        th:last-child {
            border-top-right-radius: 15px;
        }

        tbody tr {
            transition: all 0.3s ease;
        }

        tbody tr:hover {
            background-color: #f8f9fa;
        }

        /* Department styling */
        tbody tr th {
            position: relative;
            font-weight: 600;
            color: #2c3e50;
            background: #f8f9fa !important;
        }

        tbody tr th:before {
            content: '\f19c';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            color: #667eea;
            margin-right: 8px;
        }

        /* Money formatting */
        td[style*="text-align: right"] {
            color: #27ae60;
            font-weight: 600;
        }

        .grand-total {
            background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%) !important;
            color: white !important;
            font-weight: bold !important;
            font-size: 1.1rem !important;
        }

        .grand-total:before {
            content: '\f1ec ';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
        }

        /* No data message */
        td[colspan="3"] {
            text-align: center;
            padding: 50px;
            color: #7f8c8d;
            font-size: 1.1rem;
            position: relative;
        }

        td[colspan="3"]:before {
            content: '\f056';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            font-size: 3rem;
            display: block;
            margin-bottom: 20px;
            color: #bdc3c7;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .content-title {
                font-size: 2rem;
                flex-direction: column;
                gap: 10px;
                margin: 10px;
                padding: 20px;
            }

            .report-section {
                margin: 10px;
                padding: 20px;
            }

            .filter-form {
                grid-template-columns: 1fr;
            }

            .stats {
                grid-template-columns: 1fr;
                margin: 10px;
            }

            th,
            td {
                padding: 12px 8px;
                font-size: 0.9rem;
            }
        }

        /* Loading animation for form */
        .form-group button.loading {
            pointer-events: none;
            opacity: 0.7;
        }

        .form-group button.loading:after {
            content: '';
            width: 16px;
            height: 16px;
            border: 2px solid transparent;
            border-top: 2px solid white;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin-left: 10px;
        }

        @keyframes spin {
            0% {
                transform: rotate(0deg);
            }

            100% {
                transform: rotate(360deg);
            }
        }
    </style>
</head>

<body>
    <div class="slide-up">
        <h1 class="content-title">
            <i class="<?php echo htmlspecialchars($page_icon); ?>"></i>
            <?php echo htmlspecialchars($page_title); ?>
        </h1>
    </div>

    <div class="report-section slide-up">
        <h3><i class="fas fa-filter"></i> Tùy chọn báo cáo</h3>
        <form method="POST" action="" class="filter-form" id="reportForm">
            <div class="form-group" style="flex-grow: 2;">
                <label for="nam_hoc">Chọn năm học</label>
                <select name="nam_hoc" id="nam_hoc" required>
                    <option value="">-- Chọn năm học --</option>
                    <?php mysqli_data_seek($nam_hoc_list, 0);
                    while ($nh = $nam_hoc_list->fetch_assoc()): ?>
                        <option value="<?= htmlspecialchars($nh['nam_hoc']) ?>"
                            <?= ($selected_nam_hoc == $nh['nam_hoc']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($nh['nam_hoc']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group">
                <button type="submit" id="submitBtn">Xem báo cáo</button>
            </div>
        </form>
    </div>

    <?php if ($_SERVER["REQUEST_METHOD"] == "POST" && $selected_nam_hoc): ?>
        <div class="stats slide-up">
            <div class="stat-card">
                <div class="stat-number"><?= htmlspecialchars($selected_nam_hoc) ?></div>
                <div class="stat-label">Năm học</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" id="departmentCount"><?= count($ket_qua_truong) ?></div>
                <div class="stat-label">Số Khoa có Giảng dạy</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" id="totalMoney"><?= number_format($tong_tien_truong, 0, ',', '.') ?></div>
                <div class="stat-label">Tổng tiền toàn trường (VND)</div>
            </div>
        </div>

        <div class="report-section slide-up">
            <h3><i class="fas fa-table-list"></i> Bảng thống kê chi tiết theo Khoa</h3>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Tên Khoa</th>
                            <th>Số lượng Giáo viên</th>
                            <th style="text-align: right;">Tổng tiền dạy trong năm (VND)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($ket_qua_truong)): ?>
                            <tr>
                                <td colspan="3" style="text-align: center; padding: 20px;">Không có dữ liệu giảng dạy cho năm
                                    học đã chọn.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($ket_qua_truong as $data): ?>
                                <tr>
                                    <th style="text-align: left;"><?= htmlspecialchars($data['ten_khoa']) ?></th>
                                    <td><?= $data['so_luong_gv'] ?></td>
                                    <td style="text-align: right;" class="money-cell">
                                        <?= number_format($data['tong_tien'], 0, ',', '.') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="2" class="grand-total" style="text-align: left;">TỔNG CỘNG TOÀN TRƯỜNG</th>
                            <td class="grand-total" style="text-align: right;" id="grandTotal">
                                <?= number_format($tong_tien_truong, 0, ',', '.') ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Add Font Awesome if not already loaded
            if (!document.querySelector('link[href*="font-awesome"]')) {
                const link = document.createElement('link');
                link.rel = 'stylesheet';
                link.href = 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css';
                document.head.appendChild(link);
            }

            // Form submission with loading effect
            const form = document.getElementById('reportForm');
            const submitBtn = document.getElementById('submitBtn');

            form.addEventListener('submit', function(e) {
                submitBtn.classList.add('loading');
                submitBtn.textContent = 'Đang xử lý...';

                // Allow form to submit normally
                setTimeout(() => {
                    if (submitBtn) {
                        submitBtn.classList.remove('loading');
                        submitBtn.textContent = 'Xem báo cáo';
                    }
                }, 2000);
            });

            // Animate numbers when page loads
            function animateNumber(element, start, end, duration) {
                const startTime = performance.now();
                const startValue = parseInt(start.toString().replace(/[,.]/g, '')) || 0;
                const endValue = parseInt(end.toString().replace(/[,.]/g, '')) || 0;

                function update(currentTime) {
                    const elapsed = currentTime - startTime;
                    const progress = Math.min(elapsed / duration, 1);

                    const current = startValue + (endValue - startValue) * progress;
                    element.textContent = Math.floor(current).toLocaleString('vi-VN');

                    if (progress < 1) {
                        requestAnimationFrame(update);
                    }
                }

                requestAnimationFrame(update);
            }

            // Animate money values
            setTimeout(() => {
                const totalMoney = document.getElementById('totalMoney');
                if (totalMoney) {
                    const finalValue = totalMoney.textContent;
                    totalMoney.textContent = '0';
                    animateNumber(totalMoney, '0', finalValue.replace(/[,.]/g, ''), 1500);
                }

                const grandTotal = document.getElementById('grandTotal');
                if (grandTotal) {
                    const finalValue = grandTotal.textContent;
                    grandTotal.textContent = '0';
                    animateNumber(grandTotal, '0', finalValue.replace(/[,.]/g, ''), 1500);
                }

                const departmentCount = document.getElementById('departmentCount');
                if (departmentCount) {
                    const finalValue = departmentCount.textContent;
                    departmentCount.textContent = '0';
                    animateNumber(departmentCount, '0', finalValue, 1000);
                }

                // Animate individual money cells
                const moneyCells = document.querySelectorAll('.money-cell');
                moneyCells.forEach((cell, index) => {
                    setTimeout(() => {
                        const finalValue = cell.textContent;
                        cell.textContent = '0';
                        animateNumber(cell, '0', finalValue.replace(/[,.]/g, ''), 1000);
                    }, index * 100);
                });
            }, 1000);
        });
    </script>
</body>

</html>