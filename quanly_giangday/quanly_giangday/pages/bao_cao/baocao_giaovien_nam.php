<?php
// File: baocao_giaovien_nam.php

// Nhúng tệp kết nối CSDL
// require_once '../database_connection.php';

// Thiết lập thông tin cho trang
$page_title = 'Báo cáo Tiền dạy theo Giáo viên';
$page_icon = 'fa-solid fa-user-tie';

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


// --- BƯỚC 1: LẤY DỮ LIỆU CHO FORM LỌC ---
$nam_hoc_list = $conn->query("SELECT DISTINCT nam_hoc FROM ki_hoc ORDER BY nam_hoc DESC");
$giao_vien_list = $conn->query("SELECT id, ho_ten, ma_gv FROM giao_vien ORDER BY ho_ten ASC");

// --- BƯỚC 2: XỬ LÝ KHI FORM ĐƯỢC SUBMIT ---
$ket_qua_chi_tiet = [];
$tong_tien_nam = 0;
$selected_gv_info = null;
$selected_nam_hoc = $_POST['nam_hoc'] ?? null;
$selected_gv_id = $_POST['id_giao_vien'] ?? null;

if ($_SERVER["REQUEST_METHOD"] == "POST" && $selected_nam_hoc && $selected_gv_id) {
    // --- CẬP NHẬT LOGIC LẤY CẤU HÌNH THEO NĂM HỌC ---
    $configs = [];
    $stmt_get_config = $conn->prepare("SELECT cau_hinh_json FROM cau_hinh_lich_su WHERE nam_hoc = ? ORDER BY thoi_gian_thay_doi DESC LIMIT 1");
    $stmt_get_config->bind_param("s", $selected_nam_hoc);
    $stmt_get_config->execute();
    $result_config = $stmt_get_config->get_result();
    if ($result_config->num_rows > 0) {
        $configs = json_decode($result_config->fetch_assoc()['cau_hinh_json'], true);
    } else {
        $configs_result = $conn->query("SELECT config_key, config_value FROM cau_hinh");
        while ($row = $configs_result->fetch_assoc()) {
            $configs[$row['config_key']] = $row['config_value'];
        }
    }
    $stmt_get_config->close();
    $tien_mot_tiet = (float)($configs['tien_mot_tiet'] ?? 100000);

    // Lấy thông tin giáo viên được chọn
    $stmt = $conn->prepare("SELECT * FROM giao_vien WHERE id = ?");
    $stmt->bind_param("i", $selected_gv_id);
    $stmt->execute();
    $selected_gv_info = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    // Câu truy vấn chính
    // Câu truy vấn chính
    $sql = "SELECT 
kh.ten_ki,
hp.so_tiet,
hp.he_so,
lhp.so_sinh_vien,
gv.bang_cap_id
FROM lop_hoc_phan AS lhp
JOIN giao_vien AS gv ON lhp.giao_vien_id = gv.id
JOIN hoc_phan AS hp ON lhp.hoc_phan_id = hp.id
JOIN ki_hoc AS kh ON lhp.ki_hoc_id = kh.id
WHERE gv.id = ? AND kh.nam_hoc = ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("is", $selected_gv_id, $selected_nam_hoc);
    $stmt->execute();
    $result = $stmt->get_result();

    $tien_theo_ky = [];
    while ($row = $result->fetch_assoc()) {
        // --- CẬP NHẬT LOGIC TÍNH TOÁN ---
        $he_so_gv = (float)($configs['he_so_bang_cap_' . $row['bang_cap_id']] ?? 1.0);
        $he_so_hp = (float)($row['he_so'] ?? 1.0);
        $he_so_lop = getHeSoLopFromConfig($row['so_sinh_vien'], $configs);

        $so_tiet_quy_doi = $row['so_tiet'] * ($he_so_hp + $he_so_lop);
        $tien_lop = $so_tiet_quy_doi * $he_so_gv * $tien_mot_tiet;
        // --- KẾT THÚC CẬP NHẬT TÍNH TOÁN ---

        @$tien_theo_ky[$row['ten_ki']] += $tien_lop;
    }
    $stmt->close();

    $ket_qua_chi_tiet = $tien_theo_ky;
    $tong_tien_nam = array_sum($ket_qua_chi_tiet);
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
        /* Toàn bộ CSS của bạn giữ nguyên */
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

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin: 20px auto 30px;
            max-width: 1200px;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 25px;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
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
            content: '\f007';
        }

        .stat-card:nth-child(2):before {
            content: '\f073';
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
            font-size: 0.9rem;
        }

        th:first-child {
            border-top-left-radius: 15px;
        }

        th:last-child {
            border-top-right-radius: 15px;
        }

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

        td[colspan="2"] {
            text-align: center;
            padding: 50px;
            color: #7f8c8d;
            font-size: 1.1rem;
        }
    </style>
</head>

<body>
    <div class="slide-up">
        <h1 class="content-title"><i class="<?php echo htmlspecialchars($page_icon); ?>"></i>
            <?php echo htmlspecialchars($page_title); ?></h1>
    </div>

    <div class="report-section slide-up">
        <h3><i class="fas fa-filter"></i> Tùy chọn báo cáo</h3>
        <form method="POST" action="" class="filter-form" id="reportForm">
            <div class="form-group">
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
                <label for="id_giao_vien">Chọn giáo viên</label>
                <select name="id_giao_vien" id="id_giao_vien" required>
                    <option value="">-- Chọn giáo viên --</option>
                    <?php mysqli_data_seek($giao_vien_list, 0);
                    while ($gv = $giao_vien_list->fetch_assoc()): ?>
                        <option value="<?= $gv['id'] ?>" <?= ($selected_gv_id == $gv['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($gv['ho_ten']) ?> (<?= htmlspecialchars($gv['ma_gv']) ?>)</option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group">
                <button type="submit" id="submitBtn">Xem báo cáo</button>
            </div>
        </form>
    </div>

    <?php if ($_SERVER["REQUEST_METHOD"] == "POST" && $selected_gv_info): ?>
        <div class="stats slide-up">
            <div class="stat-card">
                <div class="stat-number" style="font-size: 1.5rem;"><?= htmlspecialchars($selected_gv_info['ho_ten']) ?>
                </div>
                <div class="stat-label">Giáo viên</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= htmlspecialchars($selected_nam_hoc) ?></div>
                <div class="stat-label">Năm học</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" id="totalMoney"><?= number_format($tong_tien_nam, 0, ',', '.') ?></div>
                <div class="stat-label">Tổng tiền (VND)</div>
            </div>
        </div>

        <div class="report-section slide-up">
            <h3><i class="fas fa-table-list"></i> Bảng thống kê chi tiết theo kỳ</h3>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Tên Kỳ học</th>
                            <th style="text-align: right;">Thành tiền (VND)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($ket_qua_chi_tiet)): ?>
                            <tr>
                                <td colspan="2">Không có dữ liệu giảng dạy cho lựa chọn này.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($ket_qua_chi_tiet as $ten_ki => $tien): ?>
                                <tr>
                                    <td><?= htmlspecialchars($ten_ki) ?></td>
                                    <td style="text-align: right;" class="money-cell"><?= number_format($tien, 0, ',', '.') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th class="grand-total" style="text-align: left;">TỔNG CỘNG NĂM HỌC</th>
                            <td class="grand-total" style="text-align: right;" id="grandTotal">
                                <?= number_format($tong_tien_nam, 0, ',', '.') ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <script>
        // Toàn bộ JavaScript giữ nguyên
    </script>
</body>

</html>