<?php
// Giả sử đã có kết nối $conn
// require_once 'includes/db.php';

// --- PHẦN 1: LOGIC XỬ LÝ PHP ---

// Khởi tạo biến
$id = '';
$ten_day_du = '';
$ten_viet_tat = '';
$mo_ta_nhiem_vu = '';
$is_edit = false;
$error_message = '';
$success_redirect_script = '';

// Kiểm tra nếu là form sửa
if (isset($_GET['id']) && !empty($_GET['id'])) {
    $is_edit = true;
    $id = intval($_GET['id']);
    $sql = "SELECT * FROM khoa WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $ten_day_du = $row['ten_day_du'];
        $ten_viet_tat = $row['ten_viet_tat'];
        $mo_ta_nhiem_vu = $row['mo_ta_nhiem_vu'];
    } else {
        $error_message = "Không tìm thấy khoa này.";
    }
    $stmt->close();
}

// Xử lý khi submit form
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $ten_day_du = trim($_POST['ten_day_du']);
    $ten_viet_tat = trim($_POST['ten_viet_tat']);
    $mo_ta_nhiem_vu = trim($_POST['mo_ta_nhiem_vu']);

    if (empty($ten_day_du) || empty($ten_viet_tat)) {
        $error_message = "Vui lòng điền đầy đủ Tên đầy đủ và Tên viết tắt.";
    } else {
        // --- BẮT ĐẦU: KIỂM TRA TRÙNG LẶP CHỦ ĐỘNG ---
        $sql_check = "";
        if ($id > 0) { // Chế độ sửa: kiểm tra nhưng loại trừ bản ghi hiện tại
            $sql_check = "SELECT id FROM khoa WHERE (ten_day_du = ? OR ten_viet_tat = ?) AND id != ?";
            $stmt_check = $conn->prepare($sql_check);
            $stmt_check->bind_param("ssi", $ten_day_du, $ten_viet_tat, $id);
        } else { // Chế độ thêm mới: kiểm tra toàn bộ bảng
            $sql_check = "SELECT id FROM khoa WHERE ten_day_du = ? OR ten_viet_tat = ?";
            $stmt_check = $conn->prepare($sql_check);
            $stmt_check->bind_param("ss", $ten_day_du, $ten_viet_tat);
        }
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();

        if ($result_check->num_rows > 0) {
            $error_message = "Lỗi: Tên đầy đủ hoặc Tên viết tắt đã tồn tại.";
        } else {
            // --- KẾT THÚC: NẾU KHÔNG TRÙNG, TIẾP TỤC LƯU ---
            try {
                if ($id > 0) { // Cập nhật
                    $sql = "UPDATE khoa SET ten_day_du = ?, ten_viet_tat = ?, mo_ta_nhiem_vu = ? WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("sssi", $ten_day_du, $ten_viet_tat, $mo_ta_nhiem_vu, $id);
                } else { // Thêm mới
                    $sql = "INSERT INTO khoa (ten_day_du, ten_viet_tat, mo_ta_nhiem_vu) VALUES (?, ?, ?)";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("sss", $ten_day_du, $ten_viet_tat, $mo_ta_nhiem_vu);
                }

                if ($stmt->execute()) {
                    $success_redirect_script = "
                        showLoading();
                        setTimeout(function() {
                            alert('Lưu thông tin Khoa thành công!');
                            window.location.href='index.php?page=khoa/list';
                        }, 500);
                    ";
                }
            } catch (mysqli_sql_exception $e) {
                // Fallback nếu có lỗi CSDL khác (ví dụ: mất kết nối)
                $error_message = "Đã xảy ra lỗi CSDL khi lưu. Vui lòng thử lại.";
                error_log("MySQL Error: " . $e->getMessage());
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
    <title><?php echo $is_edit ? 'Chỉnh sửa Khoa' : 'Thêm Khoa mới'; ?></title>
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

        textarea.form-control {
            min-height: 120px;
            resize: vertical;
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
            font-size: 15px;
            cursor: pointer;
            min-width: 140px;
            justify-content: center;
        }

        .btn-success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
        }

        .btn-secondary {
            background: linear-gradient(135deg, #6b7280 0%, #4b5563 100%);
            color: white;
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

        .spinner {
            width: 50px;
            height: 50px;
            border: 5px solid #f3f3f3;
            border-top: 5px solid #4f46e5;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }
    </style>
</head>

<body>
    <div class="form-container">
        <div class="header">
            <h1><i class="fas fa-university"></i><?php echo $is_edit ? 'Chỉnh sửa Khoa' : 'Thêm Khoa mới'; ?></h1>
        </div>
        <div class="form-content">
            <?php if (!empty($error_message)): ?>
                <div class="notification-bar error-bar"><?php echo htmlspecialchars($error_message); ?></div>
            <?php endif; ?>
            <form action="" method="post" id="khoaForm">
                <input type="hidden" name="id" value="<?php echo htmlspecialchars($id); ?>">
                <div class="form-row">
                    <div class="form-group">
                        <label for="ten_day_du"><i class="fas fa-file-alt"></i> Tên đầy đủ <span
                                class="required-star">*</span></label>
                        <input type="text" id="ten_day_du" name="ten_day_du" class="form-control"
                            value="<?php echo htmlspecialchars($ten_day_du); ?>" required
                            placeholder="Ví dụ: Khoa Công nghệ Thông tin">
                        <div class="error-message"></div>
                    </div>
                    <div class="form-group">
                        <label for="ten_viet_tat"><i class="fas fa-tag"></i> Tên viết tắt <span
                                class="required-star">*</span></label>
                        <input type="text" id="ten_viet_tat" name="ten_viet_tat" class="form-control"
                            value="<?php echo htmlspecialchars($ten_viet_tat); ?>" required placeholder="Ví dụ: CNTT">
                        <div class="error-message"></div>
                    </div>
                </div>
                <div class="form-group">
                    <label for="mo_ta_nhiem_vu"><i class="fas fa-info-circle"></i> Mô tả nhiệm vụ</label>
                    <textarea id="mo_ta_nhiem_vu" name="mo_ta_nhiem_vu" class="form-control"
                        placeholder="Nhập mô tả chi tiết về nhiệm vụ của khoa..."><?php echo htmlspecialchars($mo_ta_nhiem_vu); ?></textarea>
                </div>
                <div class="form-actions">
                    <a href="index.php?page=khoa/list" class="btn btn-secondary"><i class="fas fa-times"></i> Hủy bỏ</a>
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
            const form = document.getElementById('khoaForm');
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
                const requiredFields = ['ten_day_du', 'ten_viet_tat'];
                requiredFields.forEach(id => {
                    const input = document.getElementById(id);
                    if (!input.value.trim()) {
                        showError(input, 'Trường này không được để trống.');
                        isValid = false;
                    }
                });
                if (!isValid) {
                    e.preventDefault();
                    form.querySelector('.is-invalid')?.focus();
                } else {
                    showLoading();
                }
            });
            form.querySelectorAll('.form-control').forEach(input => {
                input.addEventListener('input', () => hideError(input));
            });
            <?php if (!empty($success_redirect_script)) echo $success_redirect_script; ?>
        });
    </script>
</body>

</html>