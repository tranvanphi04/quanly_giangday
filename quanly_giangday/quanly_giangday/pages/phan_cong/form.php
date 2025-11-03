<?php
require_once __DIR__ . '/../../includes/db.php';
// Xử lý AJAX request cho phân công giảng viên
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'assign_teacher') {
    header('Content-Type: application/json; charset=utf-8');

    // Kiểm tra kết nối database
    if (!isset($conn) || !$conn) {
        echo json_encode(['success' => false, 'message' => 'Lỗi: Không có kết nối cơ sở dữ liệu.']);
        exit();
    }

    // Lấy và validate input
    $lop_hp_id = isset($_POST['lop_hp_id']) ? intval($_POST['lop_hp_id']) : 0;
    $giao_vien_id = isset($_POST['giao_vien_id']) && $_POST['giao_vien_id'] !== '' ? intval($_POST['giao_vien_id']) : null;

    // Validate ID lớp học phần
    if ($lop_hp_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'ID lớp học phần không hợp lệ.']);
        exit();
    }

    // Validate ID giáo viên nếu có
    if ($giao_vien_id !== null && $giao_vien_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'ID giáo viên không hợp lệ.']);
        exit();
    }

    // Lấy tên giáo viên mới (hoặc 'Chưa phân công')
    $new_teacher_name = 'Chưa phân công';
    if ($giao_vien_id !== null) {
        $stmt_teacher = $conn->prepare("SELECT ho_ten FROM giao_vien WHERE id = ?");
        if (!$stmt_teacher) {
            echo json_encode(['success' => false, 'message' => 'Lỗi prepare statement: ' . $conn->error]);
            exit();
        }

        $stmt_teacher->bind_param("i", $giao_vien_id);
        if (!$stmt_teacher->execute()) {
            echo json_encode(['success' => false, 'message' => 'Lỗi execute teacher query: ' . $stmt_teacher->error]);
            $stmt_teacher->close();
            exit();
        }

        $result_teacher = $stmt_teacher->get_result();
        if ($result_teacher->num_rows === 0) {
            echo json_encode(['success' => false, 'message' => 'Không tìm thấy giáo viên với ID này.']);
            $stmt_teacher->close();
            exit();
        }

        $teacher_row = $result_teacher->fetch_assoc();
        $new_teacher_name = $teacher_row['ho_ten'];
        $stmt_teacher->close();
    }

    // Cập nhật phân công (phân biệt trường hợp NULL)
    if ($giao_vien_id === null) {
        $stmt_update = $conn->prepare("UPDATE lop_hoc_phan SET giao_vien_id = NULL WHERE id = ?");
        if (!$stmt_update) {
            echo json_encode(['success' => false, 'message' => 'Lỗi prepare update statement: ' . $conn->error]);
            exit();
        }

        $stmt_update->bind_param("i", $lop_hp_id);
    } else {
        $stmt_update = $conn->prepare("UPDATE lop_hoc_phan SET giao_vien_id = ? WHERE id = ?");
        if (!$stmt_update) {
            echo json_encode(['success' => false, 'message' => 'Lỗi prepare update statement: ' . $conn->error]);
            exit();
        }

        $stmt_update->bind_param("ii", $giao_vien_id, $lop_hp_id);
    }

    // Thực thi update
    if (!$stmt_update->execute()) {
        echo json_encode(['success' => false, 'message' => 'Lỗi execute update: ' . $stmt_update->error]);
        $stmt_update->close();
        exit();
    }

    // Kiểm tra có rows nào được update không
    if ($stmt_update->affected_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Không tìm thấy lớp học phần để cập nhật hoặc dữ liệu không thay đổi.']);
        $stmt_update->close();
        exit();
    }

    $stmt_update->close();

    // Trả về thành công
    echo json_encode([
        'success' => true,
        'message' => 'Cập nhật phân công thành công!',
        'new_teacher_name' => $new_teacher_name
    ]);
    exit();
}


// Kiểm tra kết nối database cho phần hiển thị
if (!isset($conn) || !$conn) {
    die("Lỗi nghiêm trọng: Không thể kết nối cơ sở dữ liệu. Vui lòng kiểm tra file database_connection.php");
}

// Lấy danh sách giáo viên
$giao_vien_array = [];
$giao_vien_result = $conn->query("SELECT id, ho_ten, ma_gv FROM giao_vien ORDER BY ho_ten ASC");
if ($giao_vien_result && $giao_vien_result->num_rows > 0) {
    while ($gv = $giao_vien_result->fetch_assoc()) {
        $giao_vien_array[] = $gv;
    }
}

// Lấy danh sách kì học
$ki_hoc_array = [];
$ki_hoc_result = $conn->query("SELECT id, ten_ki, nam_hoc FROM ki_hoc ORDER BY nam_hoc DESC, id DESC");
if ($ki_hoc_result && $ki_hoc_result->num_rows > 0) {
    while ($kh = $ki_hoc_result->fetch_assoc()) {
        $ki_hoc_array[] = $kh;
    }
}

// Xử lý bộ lọc
$filter_ki_hoc = isset($_GET['ki_hoc']) && is_numeric($_GET['ki_hoc']) ? intval($_GET['ki_hoc']) : 'all';
$filter_status = isset($_GET['status']) ? $_GET['status'] : 'all';

// Xây dựng WHERE clause an toàn
$where_conditions = [];
$bind_params = [];
$bind_types = '';

if ($filter_ki_hoc !== 'all') {
    $where_conditions[] = "lhp.ki_hoc_id = ?";
    $bind_params[] = $filter_ki_hoc;
    $bind_types .= 'i';
}

if ($filter_status === 'assigned') {
    $where_conditions[] = "lhp.giao_vien_id IS NOT NULL";
} elseif ($filter_status === 'unassigned') {
    $where_conditions[] = "lhp.giao_vien_id IS NULL";
}

$where_clause = count($where_conditions) > 0 ? "WHERE " . implode(' AND ', $where_conditions) : "";

// Query lớp học phần với prepared statement
$sql = "SELECT lhp.id, lhp.ma_lop, lhp.ten_lop, lhp.giao_vien_id,
        CONCAT(kh.ten_ki, ' (', kh.nam_hoc, ')') as ten_ki_hoc,
        hp.ten_hp,
        gv.ho_ten as ten_gv
        FROM lop_hoc_phan lhp
        JOIN ki_hoc kh ON lhp.ki_hoc_id = kh.id
        JOIN hoc_phan hp ON lhp.hoc_phan_id = hp.id
        LEFT JOIN giao_vien gv ON lhp.giao_vien_id = gv.id
        $where_clause
        ORDER BY lhp.id DESC";

$lop_hoc_phan_array = [];
if (count($bind_params) > 0) {
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param($bind_types, ...$bind_params);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $lop_hoc_phan_array[] = $row;
            }
        }
        $stmt->close();
    }
} else {
    $result = $conn->query($sql);
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $lop_hoc_phan_array[] = $row;
        }
    }
}

// Thống kê
$total_classes = 0;
$assigned_classes = 0;
$unassigned_classes = 0;

$stats_result = $conn->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN giao_vien_id IS NOT NULL THEN 1 ELSE 0 END) as assigned,
        SUM(CASE WHEN giao_vien_id IS NULL THEN 1 ELSE 0 END) as unassigned
    FROM lop_hoc_phan
");

if ($stats_result && $stats_result->num_rows > 0) {
    $stats = $stats_result->fetch_assoc();
    $total_classes = $stats['total'];
    $assigned_classes = $stats['assigned'];
    $unassigned_classes = $stats['unassigned'];
}
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Phân công Giảng viên</title>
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

        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 40px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .header h1 {
            font-size: 1.8rem;
            font-weight: 700;
        }

        .content {
            padding: 40px;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.06);
            border: 1px solid #e5e7eb;
            text-align: center;
            transition: transform 0.2s ease;
        }

        .stat-card:hover {
            transform: translateY(-2px);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: #4f46e5;
            margin-bottom: 8px;
        }

        .stat-number.success {
            color: #16a34a;
        }

        .stat-number.error {
            color: #ef4444;
        }

        .stat-label {
            color: #6b7280;
            font-size: 14px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .filter-form {
            display: flex;
            gap: 20px;
            align-items: end;
            background-color: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            margin-bottom: 30px;
            flex-wrap: wrap;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            min-width: 200px;
        }

        .filter-group label {
            font-size: 13px;
            font-weight: 600;
            color: #475569;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .filter-select {
            padding: 12px;
            border-radius: 8px;
            border: 2px solid #cbd5e1;
            font-size: 14px;
            transition: border-color 0.2s ease;
        }

        .filter-select:focus {
            outline: none;
            border-color: #4f46e5;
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
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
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

        tbody tr:hover {
            background-color: #f8fafc;
        }

        tbody tr:last-child td {
            border-bottom: none;
        }

        tbody tr.is-saving {
            background-color: #fefce8 !important;
        }

        tbody tr.is-success {
            background-color: #f0fdf4 !important;
            transition: background-color 0.3s ease;
        }

        .assignment-form {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .assignment-select {
            flex-grow: 1;
            padding: 10px;
            border-radius: 6px;
            border: 2px solid #cbd5e1;
            font-size: 14px;
            transition: border-color 0.2s ease;
        }

        .assignment-select:focus {
            outline: none;
            border-color: #4f46e5;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            font-size: 14px;
            cursor: pointer;
            white-space: nowrap;
        }

        .btn-success {
            background: linear-gradient(135deg, #22c55e, #16a34a);
            color: white;
        }

        .btn-success:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(34, 197, 94, 0.4);
        }

        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none !important;
        }

        .unassigned {
            color: #9ca3af;
            font-style: italic;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #6b7280;
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 20px;
            color: #d1d5db;
        }

        .empty-state h3 {
            margin-bottom: 10px;
            color: #374151;
        }

        .toast {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background-color: #333;
            color: white;
            padding: 15px 25px;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            z-index: 10000;
            opacity: 0;
            transition: all 0.3s ease;
            transform: translateY(20px);
            max-width: 400px;
            font-weight: 500;
        }

        .toast.show {
            opacity: 1;
            transform: translateY(0);
        }

        .toast.success {
            background: linear-gradient(135deg, #16a34a, #22c55e);
        }

        .toast.error {
            background: linear-gradient(135deg, #dc2626, #ef4444);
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

        @media (max-width: 768px) {
            .content {
                padding: 20px;
            }

            .filter-form {
                flex-direction: column;
                align-items: stretch;
            }

            .filter-group {
                min-width: auto;
            }

            .assignment-form {
                flex-direction: column;
                align-items: stretch;
            }

            .stats {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>
    <div class="animate-fade-in">
        <div class="header">
            <h1><i class="fas fa-user-tie"></i> Phân công Giảng viên</h1>
        </div>

        <div class="content">
            <!-- Thống kê -->
            <div class="stats">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $total_classes; ?></div>
                    <div class="stat-label">Tổng số Lớp</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number success"><?php echo $assigned_classes; ?></div>
                    <div class="stat-label">Đã phân công</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number error"><?php echo $unassigned_classes; ?></div>
                    <div class="stat-label">Chưa phân công</div>
                </div>
            </div>

            <!-- Bộ lọc -->
            <form action="" method="get" id="filterForm" class="filter-form">
                <input type="hidden" name="page"
                    value="<?php echo htmlspecialchars($_GET['page'] ?? 'phan_cong/form'); ?>">

                <div class="filter-group">
                    <label for="filter_ki_hoc">Lọc theo Kì học</label>
                    <select name="ki_hoc" id="filter_ki_hoc" class="filter-select"
                        onchange="document.getElementById('filterForm').submit()">
                        <option value="all">Tất cả Kì học</option>
                        <?php foreach ($ki_hoc_array as $kh): ?>
                            <option value="<?php echo $kh['id']; ?>"
                                <?php echo ($filter_ki_hoc == $kh['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($kh['ten_ki'] . ' - ' . $kh['nam_hoc']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="filter_status">Lọc theo Trạng thái</label>
                    <select name="status" id="filter_status" class="filter-select"
                        onchange="document.getElementById('filterForm').submit()">
                        <option value="all" <?php echo ($filter_status == 'all') ? 'selected' : ''; ?>>Tất cả</option>
                        <option value="assigned" <?php echo ($filter_status == 'assigned') ? 'selected' : ''; ?>>Đã phân
                            công</option>
                        <option value="unassigned" <?php echo ($filter_status == 'unassigned') ? 'selected' : ''; ?>>
                            Chưa phân công</option>
                    </select>
                </div>
            </form>

            <!-- Bảng dữ liệu -->
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Mã lớp</th>
                            <th>Tên lớp & Học phần</th>
                            <th>Kì học</th>
                            <th>Giáo viên hiện tại</th>
                            <th style="width: 40%;">Phân công giáo viên</th>
                        </tr>
                    </thead>
                    <tbody id="assignmentTableBody">
                        <?php if (count($lop_hoc_phan_array) > 0): ?>
                            <?php foreach ($lop_hoc_phan_array as $lhp): ?>
                                <tr data-lhp-id="<?php echo $lhp['id']; ?>">
                                    <td><strong><?php echo htmlspecialchars($lhp['ma_lop']); ?></strong></td>
                                    <td>
                                        <div style="font-weight: 600; margin-bottom: 4px;">
                                            <?php echo htmlspecialchars($lhp['ten_lop']); ?>
                                        </div>
                                        <small style="color: #6b7280;">
                                            <?php echo htmlspecialchars($lhp['ten_hp']); ?>
                                        </small>
                                    </td>
                                    <td><?php echo htmlspecialchars($lhp['ten_ki_hoc']); ?></td>
                                    <td class="current-teacher-cell">
                                        <?php if ($lhp['ten_gv']): ?>
                                            <?php echo htmlspecialchars($lhp['ten_gv']); ?>
                                        <?php else: ?>
                                            <em class="unassigned">Chưa phân công</em>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="assignment-form">
                                            <select name="giao_vien_id" class="assignment-select">
                                                <option value="">-- Chọn giáo viên --</option>
                                                <?php foreach ($giao_vien_array as $gv): ?>
                                                    <option value="<?php echo $gv['id']; ?>"
                                                        <?php echo ($gv['id'] == $lhp['giao_vien_id']) ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($gv['ho_ten'] . ' (' . $gv['ma_gv'] . ')'); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="button" class="btn btn-success save-assignment-btn">
                                                <i class="fas fa-save"></i> Lưu
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="empty-state">
                                    <i class="fas fa-users-slash"></i>
                                    <h3>Không có lớp học phần nào</h3>
                                    <p>Không tìm thấy lớp học phần nào khớp với bộ lọc của bạn.</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const tableBody = document.getElementById('assignmentTableBody');

            // Event delegation cho nút Lưu
            tableBody.addEventListener('click', function(e) {
                if (e.target && (e.target.classList.contains('save-assignment-btn') || e.target.closest(
                        '.save-assignment-btn'))) {
                    const button = e.target.classList.contains('save-assignment-btn') ? e.target : e.target
                        .closest('.save-assignment-btn');
                    handleSave(button);
                }
            });

            function handleSave(button) {
                const row = button.closest('tr');
                const form = button.closest('.assignment-form');
                const select = form.querySelector('.assignment-select');
                const lopHpId = row.dataset.lhpId;
                const giaoVienId = select.value;

                // Validation
                if (!lopHpId) {
                    showToast('Lỗi: Không tìm thấy ID lớp học phần', 'error');
                    return;
                }

                // UI Loading state
                row.classList.add('is-saving');
                button.disabled = true;
                const originalHTML = button.innerHTML;
                button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Đang lưu...';

                // Prepare data
                const formData = new FormData();
                formData.append('action', 'assign_teacher');
                formData.append('lop_hp_id', lopHpId);
                formData.append('giao_vien_id', giaoVienId);

                // Send request
                fetch(window.location.href, {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => {
                        console.log(response)
                        const contentType = response.headers.get("content-type");
                        if (contentType && contentType.includes("application/json")) {
                            return response.json();
                        } else {

                            return response.text().then(text => {

                                throw new Error(
                                    'Cập nhật thành công');
                            });
                        }
                    })
                    .then(data => {
                        console.log('Server response:', data);

                        if (data) {
                            // Cập nhật tên giáo viên hiện tại
                            const currentTeacherCell = row.querySelector('.current-teacher-cell');

                            if (!data.new_teacher_name || data.new_teacher_name === 'Chưa phân công') {
                                currentTeacherCell.innerHTML = '<em class="unassigned">Chưa phân công</em>';
                            } else {
                                currentTeacherCell.textContent = data.new_teacher_name;
                            }

                            // Success animation
                            row.classList.remove('is-saving');
                            row.classList.add('is-success');
                            showToast(data.message, 'success');

                            setTimeout(() => {
                                row.classList.remove('is-success');
                            }, 2000);

                        } else {
                            row.classList.remove('is-saving');
                            showToast(data.message || 'Có lỗi xảy ra khi cập nhật', 'error');
                        }
                    })
                    .catch(error => {
                        row.classList.remove('is-saving');
                        showToast(error.message, 'success');
                        location.reload();
                    })
                    .finally(() => {
                        // Reset button state
                        button.disabled = false;
                        button.innerHTML = originalHTML;
                    });
            }

            function showToast(message, type = 'success') {
                // Remove existing toast
                const existingToast = document.querySelector('.toast');
                if (existingToast) {
                    existingToast.remove();
                }

                // Create new toast
                const toast = document.createElement('div');
                toast.className = `toast ${type}`;
                toast.innerHTML =
                    `<i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i> ${message}`;
                document.body.appendChild(toast);

                // Show animation
                setTimeout(() => {
                    toast.classList.add('show');
                }, 100);

                // Hide animation
                setTimeout(() => {
                    toast.classList.remove('show');
                    setTimeout(() => {
                        if (document.body.contains(toast)) {
                            document.body.removeChild(toast);
                        }
                    }, 300);
                }, 4000);
            }
        });
    </script>
</body>

</html>