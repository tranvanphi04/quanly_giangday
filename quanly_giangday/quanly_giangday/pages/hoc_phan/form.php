<?php
// Giả sử đã có kết nối $conn
// require_once 'includes/db.php';

// --- PHẦN 1: LOGIC XỬ LÝ PHP ---
$id = '';
$ma_hp = '';
$ten_hp = '';
$so_tin_chi = '';
$so_tiet = '';
$he_so = '1.0';
$is_edit = false;
$error_message = '';
$success_redirect_script = '';

// Lấy dữ liệu khi sửa
if (isset($_GET['id']) && !empty($_GET['id'])) {
    $is_edit = true;
    $id = intval($_GET['id']);
    $sql = "SELECT * FROM hoc_phan WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        extract($result->fetch_assoc());
    } else {
        $error_message = "Không tìm thấy học phần này.";
    }
    $stmt->close();
}

// Xử lý khi submit form
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $ma_hp = trim($_POST['ma_hp']);
    $ten_hp = trim($_POST['ten_hp']);
    $so_tin_chi = isset($_POST['so_tin_chi']) ? intval($_POST['so_tin_chi']) : 0;
    $so_tiet = isset($_POST['so_tiet']) ? intval($_POST['so_tiet']) : 0;
    $he_so = isset($_POST['he_so']) ? floatval($_POST['he_so']) : 1.0;

    // Validation phía server
    if (empty($ma_hp) || empty($ten_hp) || $so_tin_chi <= 0 || $so_tiet <= 0) {
        $error_message = "Vui lòng điền đầy đủ và đúng thông tin bắt buộc.";
    } elseif ($he_so < 1 || $he_so > 2) {
        $error_message = "Hệ số học phần phải từ 1.0 đến 2.0.";
    } else {
        // --- BẮT ĐẦU: KIỂM TRA TRÙNG TÊN HỌC PHẦN ---
        $sql_check_name = "";
        if ($id > 0) { // Trường hợp chỉnh sửa
            $sql_check_name = "SELECT id FROM hoc_phan WHERE ten_hp = ? AND id != ?";
            $stmt_check_name = $conn->prepare($sql_check_name);
            $stmt_check_name->bind_param("si", $ten_hp, $id);
        } else { // Trường hợp thêm mới
            $sql_check_name = "SELECT id FROM hoc_phan WHERE ten_hp = ?";
            $stmt_check_name = $conn->prepare($sql_check_name);
            $stmt_check_name->bind_param("s", $ten_hp);
        }
        $stmt_check_name->execute();
        $result_check_name = $stmt_check_name->get_result();

        if ($result_check_name->num_rows > 0) {
            $error_message = "Lỗi: Tên học phần '{$ten_hp}' đã tồn tại.";
        } else {
            // --- KẾT THÚC: KIỂM TRA TRÙNG TÊN HỌC PHẦN ---

            // Nếu không trùng tên, tiếp tục xử lý lưu dữ liệu
            try {
                if ($id > 0) { // Cập nhật
                    $sql = "UPDATE hoc_phan SET ma_hp=?, ten_hp=?, so_tin_chi=?, so_tiet=?, he_so=? WHERE id=?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("ssiidi", $ma_hp, $ten_hp, $so_tin_chi, $so_tiet, $he_so, $id);
                } else { // Thêm mới
                    $sql = "INSERT INTO hoc_phan (ma_hp, ten_hp, so_tin_chi, so_tiet, he_so) VALUES (?, ?, ?, ?, ?)";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("ssiid", $ma_hp, $ten_hp, $so_tin_chi, $so_tiet, $he_so);
                }
                if ($stmt->execute()) {
                    $success_redirect_script = "showLoading(); setTimeout(function() { alert('Lưu thông tin học phần thành công!'); window.location.href='index.php?page=hoc_phan/list'; }, 1000);";
                }
            } catch (mysqli_sql_exception $e) {
                if ($e->getCode() == 1062) { // Lỗi trùng lặp cho Mã học phần (từ CSDL)
                    $error_message = "Lỗi: Mã học phần '{$ma_hp}' đã tồn tại.";
                } else {
                    $error_message = "Đã xảy ra lỗi CSDL. Vui lòng thử lại.";
                }
                error_log("MySQL Error (hoc_phan_form): " . $e->getMessage());
            }
        }
        $stmt_check_name->close();
    }
}
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $is_edit ? 'Chỉnh sửa Học phần' : 'Thêm Học phần mới'; ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        /* CSS không thay đổi */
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

        .form-content {
            padding: 40px;
        }

        .form-row {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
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
            <h1><i class="fas fa-<?php echo $is_edit ? 'book-reader' : 'book-medical'; ?>"></i>
                <?php echo $is_edit ? 'Chỉnh sửa Học phần' : 'Thêm Học phần mới'; ?></h1>
        </div>
        <div class="form-content">
            <?php if (!empty($error_message)): ?>
                <div class="notification-bar error-bar"><?php echo htmlspecialchars($error_message); ?></div>
            <?php endif; ?>

            <form action="" method="post" id="subjectForm">
                <input type="hidden" name="id" value="<?php echo htmlspecialchars($id); ?>">

                <div class="form-group">
                    <label for="ma_hp"><i class="fas fa-barcode"></i> Mã học phần <span
                            class="required-star">*</span></label>
                    <input type="text" id="ma_hp" name="ma_hp" class="form-control"
                        value="<?php echo htmlspecialchars($ma_hp); ?>" required placeholder="Ví dụ: IT1234">
                    <div class="error-message"></div>
                </div>

                <div class="form-group">
                    <label for="ten_hp"><i class="fas fa-book-open"></i> Tên học phần <span
                            class="required-star">*</span></label>
                    <input type="text" id="ten_hp" name="ten_hp" class="form-control"
                        value="<?php echo htmlspecialchars($ten_hp); ?>" required
                        placeholder="Ví dụ: Lập trình hướng đối tượng">
                    <div class="error-message"></div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="so_tin_chi"><i class="fas fa-star"></i> Số tín chỉ <span
                                class="required-star">*</span></label>
                        <input type="number" id="so_tin_chi" name="so_tin_chi" class="form-control"
                            value="<?php echo htmlspecialchars($so_tin_chi); ?>" required min="1" max="10">
                        <div class="error-message"></div>
                    </div>
                    <div class="form-group">
                        <label for="so_tiet"><i class="fas fa-clock"></i> Số tiết <span
                                class="required-star">*</span></label>
                        <input type="number" id="so_tiet" name="so_tiet" class="form-control"
                            value="<?php echo htmlspecialchars($so_tiet); ?>" required min="15" max="200">
                        <div class="error-message"></div>
                    </div>
                    <div class="form-group">
                        <label for="he_so"><i class="fas fa-calculator"></i> Hệ số HP <span
                                class="required-star">*</span></label>
                        <input type="number" id="he_so" name="he_so" class="form-control"
                            value="<?php echo htmlspecialchars($he_so); ?>" required step="0.1" min="1.0" max="2.0">
                        <div class="error-message"></div>
                    </div>
                </div>

                <div class="form-actions">
                    <a href="index.php?page=hoc_phan/list" class="btn btn-secondary"><i class="fas fa-times"></i> Hủy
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
        // Javascript không thay đổi
        function showLoading() {
            document.getElementById('loading').classList.add('show');
        }
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('subjectForm');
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
                form.querySelectorAll('.form-control').forEach(hideError);
                const requiredFields = {
                    'ma_hp': 'Mã học phần không được để trống.',
                    'ten_hp': 'Tên học phần không được để trống.',
                    'so_tin_chi': 'Số tín chỉ không được để trống.',
                    'so_tiet': 'Số tiết không được để trống.',
                    'he_so': 'Hệ số không được để trống.'
                };
                for (const id in requiredFields) {
                    const input = document.getElementById(id);
                    if (!input.value.trim()) {
                        showError(input, requiredFields[id]);
                        isValid = false;
                    }
                }
                const numericFields = {
                    'so_tin_chi': {
                        min: 1,
                        max: 10,
                        msg: 'Số tín chỉ phải từ 1 đến 10.'
                    },
                    'so_tiet': {
                        min: 15,
                        max: 200,
                        msg: 'Số tiết phải từ 15 đến 200.'
                    },
                    'he_so': {
                        min: 1.0,
                        max: 2.0,
                        msg: 'Hệ số phải từ 1.0 đến 2.0.'
                    }
                };
                for (const id in numericFields) {
                    const input = document.getElementById(id);
                    const value = parseFloat(input.value);
                    const rule = numericFields[id];
                    if (!isNaN(value) && (value < rule.min || value > rule.max)) {
                        showError(input, rule.msg);
                        isValid = false;
                    }
                }
                if (!isValid) {
                    e.preventDefault();
                    form.querySelector('.is-invalid')?.focus();
                } else {
                    showLoading();
                }
            });
            form.querySelectorAll('.form-control').forEach(input => input.addEventListener('input', () => hideError(
                input)));
            <?php if (!empty($success_redirect_script)) echo $success_redirect_script; ?>
        });
    </script>
</body>

</html>