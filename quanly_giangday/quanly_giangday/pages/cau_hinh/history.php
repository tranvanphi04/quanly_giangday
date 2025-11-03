<?php
// Giả sử đã có kết nối $conn
// require_once '../../includes/db.php'; 

// --- PHẦN 1: LẤY DỮ LIỆU ---
$history_logs = [];
try {
    $result = $conn->query("SELECT * FROM cau_hinh_lich_su ORDER BY thoi_gian_thay_doi DESC");
    if ($result) {
        $history_logs = $result->fetch_all(MYSQLI_ASSOC);
    }
} catch (Exception $e) {
    echo "Lỗi truy vấn CSDL: " . $e->getMessage();
}

// --- PHẦN 2: TẠO BẢN ĐỒ TÊN THÂN THIỆN ---
$friendly_names_map = [];
// Lấy tên từ Bằng cấp
$bcs_res = $conn->query("SELECT id, ten_day_du FROM bang_cap");
if ($bcs_res) {
    while ($bc = $bcs_res->fetch_assoc()) {
        $friendly_names_map['he_so_bang_cap_' . $bc['id']] = 'HS. ' . $bc['ten_day_du'];
    }
}

// Thêm các tên tĩnh khác
$static_labels = [
    'tien_mot_tiet' => 'Định mức tiền/tiết',
    'he_so_hoc_phan' => 'HS Học phần',
    'he_so_lop_lt_20' => 'HS Lớp (< 20 SV)',
    'he_so_lop_20_29' => 'HS Lớp (20-29 SV)',
    'he_so_lop_30_39' => 'HS Lớp (30-39 SV)',
    'he_so_lop_40_49' => 'HS Lớp (40-49 SV)',
    'he_so_lop_50_59' => 'HS Lớp (50-59 SV)',
    'he_so_lop_60_69' => 'HS Lớp (60-69 SV)',
    'he_so_lop_70_79' => 'HS Lớp (70-79 SV)',
    'he_so_lop_gte_80' => 'HS Lớp (>= 80 SV)'
];
$friendly_names_map = array_merge($friendly_names_map, $static_labels);

?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lịch sử thay đổi cấu hình</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        /* CSS không thay đổi so với phiên bản trước */
        body {
            background-color: #f8fafc;
            font-family: sans-serif;
            color: #334155;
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
        }

        .toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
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

        .btn-secondary {
            background: linear-gradient(135deg, #6b7280 0%, #4b5563 100%);
            color: white;
        }

        .btn-info {
            background: linear-gradient(135deg, #0ea5e9, #0284c7);
            color: white;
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

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(5px);
        }

        .modal-content {
            background-color: #fefefe;
            margin: 10% auto;
            padding: 30px;
            border: 1px solid #888;
            width: 80%;
            max-width: 600px;
            border-radius: 15px;
            animation: fadeIn 0.5s;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #e5e7eb;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }

        .modal-header h2 {
            margin: 0;
            font-size: 1.5rem;
            color: #4f46e5;
        }

        .close-btn {
            color: #aaa;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }

        .config-details-list {
            list-style: none;
            padding: 0;
        }

        .config-details-list li {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px dashed #ddd;
            font-size: 1rem;
        }

        .config-details-list li .key {
            font-weight: 600;
            color: #475569;
        }

        .config-details-list li .value {
            font-family: monospace;
            color: #1e293b;
            background-color: #f3f4f6;
            padding: 2px 6px;
            border-radius: 4px;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>

<body>
    <div>
        <div class="header">
            <h1><i class="fas fa-history"></i> Lịch sử thay đổi cấu hình</h1>
        </div>
        <div class="content">
            <div class="toolbar">
                <a href="index.php?page=cau_hinh/setting" class="btn btn-secondary"><i class="fas fa-arrow-left"></i>
                    Quay lại trang thiết lập</a>
            </div>
            <div class="card">
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>STT</th>
                                <th>Thời gian thay đổi</th>
                                <th>Năm học áp dụng</th>
                                <th>Hành động</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($history_logs)): ?>
                                <tr>
                                    <td colspan="4" style="text-align: center; padding: 40px;">Chưa có lịch sử thay đổi nào.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($history_logs as $index => $log): ?>
                                    <tr>
                                        <td><?php echo $index + 1; ?></td>
                                        <td><?php echo date("d/m/Y H:i:s", strtotime($log['thoi_gian_thay_doi'])); ?></td>
                                        <td><strong><?php echo htmlspecialchars($log['nam_hoc']); ?></strong></td>
                                        <td>
                                            <button class="btn btn-info view-details-btn"
                                                data-details='<?php echo htmlspecialchars($log['cau_hinh_json'], ENT_QUOTES, 'UTF-8'); ?>'
                                                data-timestamp="<?php echo date("d/m/Y H:i:s", strtotime($log['thoi_gian_thay_doi'])); ?>"
                                                data-year="<?php echo htmlspecialchars($log['nam_hoc']); ?>">
                                                <i class="fas fa-eye"></i> Xem chi tiết
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div id="detailsModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">Chi tiết Cấu hình</h2>
                <span class="close-btn">&times;</span>
            </div>
            <div id="modalBody">
                <ul id="configDetailsList" class="config-details-list"></ul>
            </div>
        </div>
    </div>

    <script>
        // Truyền bản đồ tên từ PHP sang JavaScript
        const friendlyNames = <?php echo json_encode($friendly_names_map); ?>;

        document.addEventListener('DOMContentLoaded', function() {
            const modal = document.getElementById('detailsModal');
            const modalTitle = document.getElementById('modalTitle');
            const configDetailsList = document.getElementById('configDetailsList');
            const closeBtn = modal.querySelector('.close-btn');

            document.querySelectorAll('.view-details-btn').forEach(button => {
                button.addEventListener('click', function() {
                    const detailsJson = this.getAttribute('data-details');
                    const timestamp = this.getAttribute('data-timestamp');
                    const year = this.getAttribute('data-year');

                    try {
                        const details = JSON.parse(detailsJson);

                        modalTitle.innerHTML =
                            `Chi tiết cho Năm học ${year} <br><small style="font-size: 0.9rem; color: #6b7280;">Lưu lúc: ${timestamp}</small>`;

                        configDetailsList.innerHTML = '';
                        for (const key in details) {
                            const listItem = document.createElement('li');

                            // Dùng bản đồ đã tạo để tra cứu tên thân thiện
                            const friendlyKey = friendlyNames[key] || key.replace(/_/g,
                                ' '); // Nếu không có thì dùng tên gốc

                            let value = details[key];
                            // Format giá trị tiền tệ
                            if (key === 'tien_mot_tiet') {
                                value = new Intl.NumberFormat('vi-VN').format(value) + ' VNĐ';
                            }

                            listItem.innerHTML =
                                `<span class="key">${friendlyKey}:</span> <span class="value">${value}</span>`;
                            configDetailsList.appendChild(listItem);
                        }

                        modal.style.display = 'block';

                    } catch (e) {
                        console.error("Lỗi phân tích JSON:", e);
                        alert("Không thể đọc dữ liệu chi tiết.");
                    }
                });
            });

            closeBtn.onclick = function() {
                modal.style.display = 'none';
            }

            window.onclick = function(event) {
                if (event.target == modal) {
                    modal.style.display = 'none';
                }
            }
        });
    </script>
</body>

</html>