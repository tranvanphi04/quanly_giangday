<?php
// Giả sử đã có kết nối $conn
// require_once 'includes/db.php';

// --- PHẦN 1: LOGIC XỬ LÝ PHP ---
$id = '';
$ten_ki = '';
$nam_hoc = '';
$ngay_bat_dau = '';
$ngay_ket_thuc = '';
$is_edit = false;
$error_message = '';
$success_redirect_script = '';

// Lấy dữ liệu khi sửa
if (isset($_GET['id']) && !empty($_GET['id'])) {
    $is_edit = true;
    $id = intval($_GET['id']);
    $sql = "SELECT * FROM ki_hoc WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        extract($result->fetch_assoc());
    } else {
        $error_message = "Không tìm thấy kì học này.";
    }
    $stmt->close();
}

// Xử lý khi submit form
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $ten_ki = trim($_POST['ten_ki']);
    $nam_hoc = trim($_POST['nam_hoc']);
    $ngay_bat_dau = trim($_POST['ngay_bat_dau']);
    $ngay_ket_thuc = trim($_POST['ngay_ket_thuc']);

    // Validation phía server
    if (empty($ten_ki) || empty($nam_hoc) || empty($ngay_bat_dau) || empty($ngay_ket_thuc)) {
        $error_message = "Vui lòng điền đầy đủ tất cả các trường.";
    } elseif (strtotime($ngay_ket_thuc) <= strtotime($ngay_bat_dau)) {
        $error_message = "Lỗi: Ngày kết thúc phải sau ngày bắt đầu.";
    } elseif (!preg_match('/^\d{4}-\d{4}$/', $nam_hoc)) {
        $error_message = "Lỗi: Định dạng năm học không hợp lệ. Ví dụ đúng: 2024-2025.";
    } else {
        // Kiểm tra trùng lặp tên kì học và năm học
        $check_duplicate_sql = "SELECT id FROM ki_hoc WHERE ten_ki = ? AND nam_hoc = ?";
        if ($id > 0) {
            // Nếu đang sửa, loại trừ bản ghi hiện tại
            $check_duplicate_sql .= " AND id != ?";
        }

        $stmt_check = $conn->prepare($check_duplicate_sql);
        if ($id > 0) {
            $stmt_check->bind_param("ssi", $ten_ki, $nam_hoc, $id);
        } else {
            $stmt_check->bind_param("ss", $ten_ki, $nam_hoc);
        }

        $stmt_check->execute();
        $duplicate_result = $stmt_check->get_result();

        if ($duplicate_result->num_rows > 0) {
            $error_message = "Lỗi: Kì học '$ten_ki' trong năm học '$nam_hoc' đã tồn tại.";
        } else {
            // Nếu không trùng lặp, tiến hành lưu dữ liệu
            try {
                if ($id > 0) { // Cập nhật
                    $sql = "UPDATE ki_hoc SET ten_ki=?, nam_hoc=?, ngay_bat_dau=?, ngay_ket_thuc=? WHERE id=?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("ssssi", $ten_ki, $nam_hoc, $ngay_bat_dau, $ngay_ket_thuc, $id);
                } else { // Thêm mới
                    $sql = "INSERT INTO ki_hoc (ten_ki, nam_hoc, ngay_bat_dau, ngay_ket_thuc) VALUES (?, ?, ?, ?)";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("ssss", $ten_ki, $nam_hoc, $ngay_bat_dau, $ngay_ket_thuc);
                }

                if ($stmt->execute()) {
                    $success_redirect_script = "showLoading(); setTimeout(function() { alert('Lưu thông tin Kì học thành công!'); window.location.href='index.php?page=ki_hoc/list'; }, 1000);";
                } else {
                    $error_message = "Đã xảy ra lỗi khi lưu dữ liệu. Vui lòng thử lại.";
                }
                $stmt->close();
            } catch (mysqli_sql_exception $e) {
                $error_message = "Đã xảy ra lỗi CSDL. Vui lòng thử lại.";
                error_log("MySQL Error (ki_hoc_form): " . $e->getMessage());
            }
        }
        $stmt_check->close();
    }
}
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $is_edit ? 'Chỉnh sửa Kì học' : 'Thêm Kì học mới'; ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .form-container {
            width: 100%;
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            overflow: hidden;
            animation: slideUp 0.6s ease-out;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .form-header {
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }

        .form-header .icon {
            font-size: 3rem;
            margin-bottom: 15px;
        }

        .form-header h2 {
            font-size: 2rem;
            font-weight: 700;
            margin: 0;
        }

        .header {
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }

        .header h1 {
            font-size: 2rem;
            font-weight: 700;
            margin: 0;
        }

        .header .icon {
            font-size: 3rem;
            margin-bottom: 15px;
        }

        .form-content {
            padding: 40px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 8px;
            font-weight: 600;
            color: #374151;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-group .required-star {
            color: #ef4444;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.2s ease;
            background-color: #f9fafb;
        }

        .form-control:focus {
            outline: none;
            border-color: #4f46e5;
            background-color: white;
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.15);
        }

        .form-control.is-invalid {
            border-color: #ef4444 !important;
        }

        .error-message {
            color: #ef4444;
            font-size: 13px;
            margin-top: 6px;
            display: none;
        }

        .form-actions {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 35px;
        }

        .btn {
            padding: 14px 28px;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            font-size: 15px;
            cursor: pointer;
            min-width: 140px;
            justify-content: center;
        }

        .btn-success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
        }

        .btn-success:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(16, 185, 129, 0.4);
        }

        .btn-secondary {
            background: linear-gradient(135deg, #6b7280 0%, #4b5563 100%);
            color: white;
        }

        .btn-secondary:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(107, 114, 128, 0.4);
        }

        .notification-bar {
            padding: 15px;
            margin-bottom: 25px;
            border-radius: 8px;
            text-align: center;
            font-weight: 500;
        }

        .error-bar {
            background-color: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        .loading {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.6);
            z-index: 9999;
            justify-content: center;
            align-items: center;
        }

        .loading.show {
            display: flex;
        }

        .spinner {
            width: 50px;
            height: 50px;
            border: 5px solid #f3f3f3;
            border-top: 5px solid #4f46e5;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% {
                transform: rotate(0deg);
            }

            100% {
                transform: rotate(360deg);
            }
        }

        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }

            .form-content {
                padding: 25px 20px;
            }
        }
    </style>
</head>

<body>
    <div class="form-container">
        <div class="header">
            <h1><i class="fas fa-<?php echo $is_edit ? 'calendar-edit' : 'calendar-plus'; ?>"></i>
                <?php echo $is_edit ? 'Chỉnh sửa Kì học' : 'Thêm Kì học mới'; ?>
            </h1>
        </div>
        <div class="form-content">
            <?php if (!empty($error_message)): ?>
                <div class="notification-bar error-bar"><?php echo htmlspecialchars($error_message); ?></div>
            <?php endif; ?>

            <form action="" method="post" id="semesterForm">
                <input type="hidden" name="id" value="<?php echo htmlspecialchars($id); ?>">
                <div class="form-row">
                    <div class="form-group">
                        <label for="ten_ki"><i class="fas fa-flag"></i> Tên kì học <span
                                class="required-star">*</span></label>
                        <input type="text" id="ten_ki" name="ten_ki" class="form-control"
                            value="<?php echo htmlspecialchars($ten_ki); ?>" required placeholder="Ví dụ: Học kì 1">
                        <div class="error-message"></div>
                    </div>
                    <div class="form-group">
                        <label for="nam_hoc"><i class="fas fa-calendar-check"></i> Năm học <span
                                class="required-star">*</span></label>
                        <input type="text" id="nam_hoc" name="nam_hoc" class="form-control"
                            value="<?php echo htmlspecialchars($nam_hoc); ?>" required
                            placeholder="Định dạng: 2024-2025">
                        <div class="error-message"></div>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="ngay_bat_dau"><i class="fas fa-play"></i> Ngày bắt đầu <span
                                class="required-star">*</span></label>
                        <input type="date" id="ngay_bat_dau" name="ngay_bat_dau" class="form-control"
                            value="<?php echo htmlspecialchars($ngay_bat_dau); ?>" required>
                        <div class="error-message"></div>
                    </div>
                    <div class="form-group">
                        <label for="ngay_ket_thuc"><i class="fas fa-stop"></i> Ngày kết thúc <span
                                class="required-star">*</span></label>
                        <input type="date" id="ngay_ket_thuc" name="ngay_ket_thuc" class="form-control"
                            value="<?php echo htmlspecialchars($ngay_ket_thuc); ?>" required>
                        <div class="error-message"></div>
                    </div>
                </div>
                <div class="form-actions">
                    <a href="index.php?page=ki_hoc/list" class="btn btn-secondary"><i class="fas fa-times"></i> Hủy
                        bỏ</a>
                    <button type="submit" class="btn btn-success"><i class="fas fa-save"></i>
                        <?php echo $is_edit ? 'Cập nhật' : 'Lưu lại'; ?></button>
                </div>
            </form>
        </div>
    </div>
    <div class="loading" id="loading">
        <div class="spinner"></div>
    </div>
    <script>
        function showLoading() {
            document.getElementById('loading').classList.add('show');
        }

        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('semesterForm');

            const showError = (input, message) => {
                input.classList.add('is-invalid');
                const errorDiv = input.parentElement.querySelector('.error-message');
                errorDiv.textContent = message;
                errorDiv.style.display = 'block';
            };

            const hideError = (input) => {
                input.classList.remove('is-invalid');
                const errorDiv = input.parentElement.querySelector('.error-message');
                if (errorDiv) {
                    errorDiv.style.display = 'none';
                }
            };

            form.addEventListener('submit', function(e) {
                let isValid = true;

                // Reset tất cả errors
                form.querySelectorAll('.form-control').forEach(hideError);

                // Kiểm tra các trường bắt buộc
                ['ten_ki', 'nam_hoc', 'ngay_bat_dau', 'ngay_ket_thuc'].forEach(id => {
                    const input = document.getElementById(id);
                    if (!input.value.trim()) {
                        showError(input, 'Trường này không được để trống.');
                        isValid = false;
                    }
                });

                // Kiểm tra định dạng năm học
                const namHocInput = document.getElementById('nam_hoc');
                if (namHocInput.value.trim() && !/^\d{4}-\d{4}$/.test(namHocInput.value)) {
                    showError(namHocInput, 'Định dạng năm học phải là YYYY-YYYY.');
                    isValid = false;
                }

                // Kiểm tra ngày kết thúc phải sau ngày bắt đầu
                const startDateInput = document.getElementById('ngay_bat_dau');
                const endDateInput = document.getElementById('ngay_ket_thuc');
                if (startDateInput.value && endDateInput.value && new Date(endDateInput.value) <= new Date(
                        startDateInput.value)) {
                    showError(endDateInput, 'Ngày kết thúc phải sau ngày bắt đầu.');
                    isValid = false;
                }

                if (!isValid) {
                    e.preventDefault();
                    // Focus vào trường đầu tiên có lỗi
                    form.querySelector('.is-invalid')?.focus();
                } else {
                    showLoading();
                }
            });

            // Xóa lỗi khi người dùng nhập
            form.querySelectorAll('.form-control').forEach(input => {
                input.addEventListener('input', () => hideError(input));
            });

            // Thực hiện redirect sau khi lưu thành công
            <?php if (!empty($success_redirect_script)) echo $success_redirect_script; ?>
        });
    </script>
</body>

</html>