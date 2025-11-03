<?php
// Giả sử đã có kết nối $conn
// require_once 'database_connection.php';

// --- BẮT ĐẦU: HÀM TÍNH TOÁN THEO QUY TẮC ---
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
// --- KẾT THÚC: HÀM TÍNH TOÁN ---

// Lấy danh sách giáo viên và kì học để điền vào form
$giao_viens_res = $conn->query("SELECT id, ho_ten, ma_gv FROM giao_vien ORDER BY ho_ten");
$ki_hocs_res = $conn->query("SELECT id, ten_ki, nam_hoc FROM ki_hoc ORDER BY nam_hoc DESC, id DESC");

// Khai báo các biến
$results = null;
$show_results = false;
$giao_vien_id_selected = $_POST['giao_vien_id'] ?? null;
$ki_hoc_id_selected = $_POST['ki_hoc_id'] ?? null;

// Xử lý khi form được gửi đi
if ($_SERVER["REQUEST_METHOD"] == "POST" && !empty($giao_vien_id_selected) && !empty($ki_hoc_id_selected)) {
    $show_results = true;

    // 1. Lấy cấu hình cho năm học đã chọn
    $stmt_kh_nam_hoc = $conn->prepare("SELECT nam_hoc FROM ki_hoc WHERE id = ?");
    $stmt_kh_nam_hoc->bind_param("i", $ki_hoc_id_selected);
    $stmt_kh_nam_hoc->execute();
    $nam_hoc_selected = $stmt_kh_nam_hoc->get_result()->fetch_assoc()['nam_hoc'];
    $stmt_kh_nam_hoc->close();

    $configs = [];
    $stmt_get_config = $conn->prepare("SELECT cau_hinh_json FROM cau_hinh_lich_su WHERE nam_hoc = ? ORDER BY thoi_gian_thay_doi DESC LIMIT 1");
    $stmt_get_config->bind_param("s", $nam_hoc_selected);
    $stmt_get_config->execute();
    $result_config = $stmt_get_config->get_result();
    if ($result_config->num_rows > 0) {
        $configs = json_decode($result_config->fetch_assoc()['cau_hinh_json'], true);
    } else {
        $config_res = $conn->query("SELECT config_key, config_value FROM cau_hinh");
        while ($row = $config_res->fetch_assoc()) {
            $configs[$row['config_key']] = $row['config_value'];
        }
    }
    $stmt_get_config->close();

    $tien_mot_tiet = floatval($configs['tien_mot_tiet'] ?? 100000);

    // 2. Lấy thông tin giáo viên và kì học
    $stmt_gv = $conn->prepare("SELECT gv.ho_ten, gv.bang_cap_id, bc.ten_day_du as ten_bang_cap FROM giao_vien gv JOIN bang_cap bc ON gv.bang_cap_id = bc.id WHERE gv.id = ?");
    $stmt_gv->bind_param("i", $giao_vien_id_selected);
    $stmt_gv->execute();
    $gv_info = $stmt_gv->get_result()->fetch_assoc();
    $stmt_gv->close();

    $stmt_kh = $conn->prepare("SELECT CONCAT(ten_ki, ' - ', nam_hoc) as ten_ki_hoc FROM ki_hoc WHERE id = ?");
    $stmt_kh->bind_param("i", $ki_hoc_id_selected);
    $stmt_kh->execute();
    $kh_info = $stmt_kh->get_result()->fetch_assoc();
    $stmt_kh->close();

    $he_so_gv = floatval($configs['he_so_bang_cap_' . $gv_info['bang_cap_id']] ?? 1.0);

    // --- PHẦN SỬA LỖI ---
    // 3. Sửa lại câu lệnh SQL để truy vấn trực tiếp, không cần bảng `phan_cong`
    $sql_lhp = "SELECT lhp.ten_lop, lhp.so_sinh_vien, hp.ten_hp, hp.so_tiet, hp.he_so
    FROM lop_hoc_phan lhp
    JOIN hoc_phan hp ON lhp.hoc_phan_id = hp.id
    WHERE lhp.giao_vien_id = ? AND lhp.ki_hoc_id = ?";
    // --- KẾT THÚC PHẦN SỬA LỖI ---

    $stmt_lhp = $conn->prepare($sql_lhp);
    $stmt_lhp->bind_param("ii", $giao_vien_id_selected, $ki_hoc_id_selected);
    $stmt_lhp->execute();
    $lop_day_res = $stmt_lhp->get_result();
    $stmt_lhp->close();

    // 4. TÍNH TOÁN CHI TIẾT (Giữ nguyên)
    $total_payment = 0;
    $calculated_classes = [];

    while ($lop = $lop_day_res->fetch_assoc()) {
        $so_tiet_thuc_te = floatval($lop['so_tiet']);
        $he_so_hp = floatval($lop['he_so'] ?? 1.0);
        $he_so_lop = getHeSoLopFromConfig($lop['so_sinh_vien'], $configs);
        $so_tiet_quy_doi = $so_tiet_thuc_te * ($he_so_hp + $he_so_lop);
        $thanh_tien = $so_tiet_quy_doi * $he_so_gv * $tien_mot_tiet;

        $calculated_classes[] = [
            'ten_lop' => $lop['ten_lop'],
            'ten_hp' => $lop['ten_hp'],
            'so_tiet_thuc_te' => $so_tiet_thuc_te,
            'so_sinh_vien' => $lop['so_sinh_vien'],
            'he_so_hp' => $he_so_hp,
            'he_so_lop' => $he_so_lop,
            'so_tiet_quy_doi' => $so_tiet_quy_doi,
            'thanh_tien' => $thanh_tien
        ];
        $total_payment += $thanh_tien;
    }

    // 5. Gói tất cả kết quả vào một mảng
    $results = [
        'gv_info' => $gv_info,
        'kh_info' => $kh_info,
        'tien_mot_tiet' => $tien_mot_tiet,
        'he_so_gv' => $he_so_gv,
        'calculated_classes' => $calculated_classes,
        'total_payment' => $total_payment
    ];
}
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tính tiền dạy cho Giáo viên</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/choices.js/public/assets/styles/choices.min.css" />
    <script src="https://cdn.jsdelivr.net/npm/choices.js/public/assets/scripts/choices.min.js"></script>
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
            max-width: 1200px;
            margin: auto;
        }

        .card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.07);
            margin-bottom: 40px;
        }

        .card h3 {
            font-size: 1.5rem;
            color: #374151;
            margin-bottom: 20px;
        }

        .form-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            align-items: flex-end;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            font-size: 14px;
            font-weight: 600;
            color: #475569;
            margin-bottom: 8px;
        }

        .choices__inner {
            background-color: white;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            padding: 6px 10px;
            font-size: 1rem;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.3s ease;
            font-size: 16px;
            cursor: pointer;
        }

        .btn-primary {
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            color: white;
            width: 100%;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(79, 70, 229, 0.4);
        }

        .results-grid {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 30px;
        }

        .summary-card {
            padding: 25px;
            background-color: #f9fafb;
            border-radius: 12px;
            border: 1px solid #e5e7eb;
        }

        .summary-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px dashed #e5e7eb;
        }

        .summary-item:last-child {
            border-bottom: none;
        }

        .summary-item .label {
            font-weight: 600;
            color: #475569;
        }

        .total-payment {
            margin-top: 20px;
            text-align: center;
        }

        .total-payment .amount {
            font-size: 2.5rem;
            font-weight: 700;
            color: #16a34a;
        }

        .total-payment .label {
            text-transform: uppercase;
            font-size: 14px;
            color: #6b7280;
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
            border-bottom: 1px solid #e5e7eb;
        }

        thead th {
            background-color: #f9fafb;
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
        }

        tbody tr:hover {
            background-color: #f8fafc;
        }

        .initial-state {
            text-align: center;
            padding: 60px 20px;
            color: #6b7280;
            background-color: #f9fafb;
            border-radius: 12px;
        }

        .initial-state i {
            font-size: 4rem;
            color: #d1d5db;
            margin-bottom: 20px;
            display: block;
        }

        @media (max-width: 992px) {
            .results-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>
    <div>
        <div class="header">
            <h1><i class="fas fa-calculator"></i> Tính tiền dạy cho Giáo viên</h1>
        </div>
        <div class="content">
            <div class="card">
                <h3><i class="fas fa-filter"></i> Chọn thông tin</h3>
                <form action="" method="post" class="form-container">
                    <div class="form-group">
                        <label for="giao_vien_id">Chọn giáo viên:</label>
                        <select name="giao_vien_id" id="giao_vien_id"
                            data-choices='{"searchEnabled": true, "itemSelectText": "Nhấn để chọn"}'>
                            <option value="">-- Gõ để tìm kiếm --</option>
                            <?php if ($giao_viens_res && $giao_viens_res->num_rows > 0) : mysqli_data_seek($giao_viens_res, 0); ?>
                                <?php while ($gv = $giao_viens_res->fetch_assoc()): ?>
                                    <option value="<?php echo $gv['id']; ?>"
                                        <?php echo ($giao_vien_id_selected == $gv['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($gv['ho_ten'] . ' (' . $gv['ma_gv'] . ')'); ?>
                                    </option>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="ki_hoc_id">Chọn kì học:</label>
                        <select name="ki_hoc_id" id="ki_hoc_id"
                            data-choices='{"searchEnabled": true, "itemSelectText": "Nhấn để chọn"}'>
                            <option value="">-- Gõ để tìm kiếm --</option>
                            <?php if ($ki_hocs_res && $ki_hocs_res->num_rows > 0) : mysqli_data_seek($ki_hocs_res, 0); ?>
                                <?php while ($kh = $ki_hocs_res->fetch_assoc()): ?>
                                    <option value="<?php echo $kh['id']; ?>"
                                        <?php echo ($ki_hoc_id_selected == $kh['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars("{$kh['ten_ki']} - {$kh['nam_hoc']}"); ?>
                                    </option>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-cogs"></i> Tính toán</button>
                    </div>
                </form>
            </div>

            <?php if ($show_results && $results): ?>
                <div class="card animate-fade-in">
                    <h3><i class="fas fa-poll"></i> Kết quả tính toán</h3>
                    <div class="results-grid">
                        <div class="summary-card">
                            <div class="summary-item"><span class="label">Giáo viên:</span> <span
                                    class="value"><?php echo htmlspecialchars($results['gv_info']['ho_ten']); ?></span>
                            </div>
                            <div class="summary-item"><span class="label">Kì học:</span> <span
                                    class="value"><?php echo htmlspecialchars($results['kh_info']['ten_ki_hoc']); ?></span>
                            </div>
                            <div class="summary-item"><span class="label">Bằng cấp:</span> <span
                                    class="value"><?php echo htmlspecialchars($results['gv_info']['ten_bang_cap']); ?></span>
                            </div>
                            <div class="summary-item"><span class="label">Đơn giá / tiết:</span> <span
                                    class="value"><?php echo number_format($results['tien_mot_tiet']); ?> VNĐ</span></div>
                            <div class="summary-item"><span class="label">Hệ số bằng cấp (GV):</span> <span class="value">x
                                    <?php echo number_format($results['he_so_gv'], 2); ?></span></div>
                            <div class="total-payment">
                                <div class="label">Tổng thanh toán</div>
                                <div class="amount">
                                    <?php echo number_format($results['total_payment']); ?>
                                    <span style="font-size:1.5rem; color: #475569;">VNĐ</span>
                                </div>
                            </div>
                        </div>
                        <div class="details-card">
                            <div class="table-container">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Lớp học phần</th>
                                            <th>Số SV</th>
                                            <th>Số tiết TT</th>
                                            <th>HS Lớp</th>
                                            <th>HS HP</th>
                                            <th>Tiết QĐ</th>
                                            <th>Thành tiền (VNĐ)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (count($results['calculated_classes']) > 0): ?>
                                            <?php foreach ($results['calculated_classes'] as $lop): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($lop['ten_lop']); ?><br><small
                                                            style="color:#6b7280;"><?php echo htmlspecialchars($lop['ten_hp']); ?></small>
                                                    </td>
                                                    <td><?php echo $lop['so_sinh_vien']; ?></td>
                                                    <td><?php echo $lop['so_tiet_thuc_te']; ?></td>
                                                    <td><?php echo number_format($lop['he_so_lop'], 2); ?></td>
                                                    <td><?php echo number_format($lop['he_so_hp'], 2); ?></td>
                                                    <td><?php echo number_format($lop['so_tiet_quy_doi'], 2); ?></td>
                                                    <td><strong><?php echo number_format($lop['thanh_tien']); ?></strong></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="7" style="text-align:center; padding: 20px;">Giáo viên này không
                                                    dạy lớp nào trong kì học đã chọn.</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            <?php elseif ($_SERVER["REQUEST_METHOD"] == "POST"): ?>
                <div class="card animate-fade-in">
                    <div class="initial-state">
                        <i class="fas fa-exclamation-circle"></i>
                        <h3>Vui lòng chọn đầy đủ thông tin</h3>
                        <p>Bạn cần chọn cả giáo viên và kì học để thực hiện tính toán.</p>
                    </div>
                </div>
            <?php else: ?>
                <div class="card">
                    <div class="initial-state">
                        <i class="fas fa-hand-pointer"></i>
                        <h3>Bắt đầu tính toán</h3>
                        <p>Vui lòng chọn một giáo viên và một kì học từ các ô ở trên, sau đó nhấn nút "Tính toán".</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const gvSelect = document.getElementById('giao_vien_id');
            if (gvSelect) {
                new Choices(gvSelect, {
                    searchPlaceholderValue: "Tìm kiếm giáo viên..."
                });
            }
            const khSelect = document.getElementById('ki_hoc_id');
            if (khSelect) {
                new Choices(khSelect, {
                    searchPlaceholderValue: "Tìm kiếm kì học..."
                });
            }
        });
    </script>
</body>

</html>