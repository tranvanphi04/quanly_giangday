<?php
// Tắt hiển thị lỗi PHP để tránh hiển thị lỗi trực tiếp ra màn hình và chỉ ghi vào log
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
// Giả sử đã có kết nối $conn
// require_once 'includes/db.php';

// --- PHẦN 1: LOGIC XỬ LÝ PHP (ĐÃ ĐƯỢC NÂNG CẤP) ---
$id = '';
$ma_gv = '';
$ho_ten = '';
$ngay_sinh = '';
$dien_thoai = '';
$email = '';
$khoa_id = '';
$bang_cap_id = '';
$is_edit = false;
$error_message = '';
$success_redirect_script = '';

if (isset($_GET['id']) && !empty($_GET['id'])) {
    $is_edit = true;
    $id = intval($_GET['id']);
    $sql = "SELECT * FROM giao_vien WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        extract($result->fetch_assoc());
    } else {
        $error_message = "Không tìm thấy giáo viên.";
    }
    $stmt->close();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $ma_gv = isset($_POST['ma_gv']) ? trim($_POST['ma_gv']) : '';
    $ho_ten = isset($_POST['ho_ten']) ? trim($_POST['ho_ten']) : '';
    $ngay_sinh = isset($_POST['ngay_sinh']) ? trim($_POST['ngay_sinh']) : '';
    $dien_thoai = isset($_POST['dien_thoai']) ? trim($_POST['dien_thoai']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $khoa_id = isset($_POST['khoa_id']) ? intval($_POST['khoa_id']) : 0;
    $bang_cap_id = isset($_POST['bang_cap_id']) ? intval($_POST['bang_cap_id']) : 0;

    // 1. Kiểm tra các trường bắt buộc
    if (empty($ma_gv) || empty($ho_ten) || empty($ngay_sinh) || empty($email) || empty($khoa_id) || empty($bang_cap_id)) {
        $error_message = "Vui lòng điền đầy đủ các trường có dấu *.";
    } else {
        // 2. KIỂM TRA TRÙNG LẶP CHỦ ĐỘNG (MÃ GV, EMAIL, SĐT)
        $check_sql_parts = ["ma_gv = ?", "email = ?"];
        $check_params = [$ma_gv, $email];
        $check_types = "ss";

        if (!empty($dien_thoai)) {
            $check_sql_parts[] = "dien_thoai = ?";
            $check_params[] = $dien_thoai;
            $check_types .= "s";
        }

        $sql_check = "SELECT ma_gv, email, dien_thoai FROM giao_vien WHERE (" . implode(' OR ', $check_sql_parts) . ")";

        if ($id > 0) {
            $sql_check .= " AND id != ?";
            $check_params[] = $id;
            $check_types .= "i";
        }

        $stmt_check = $conn->prepare($sql_check);
        $stmt_check->bind_param($check_types, ...$check_params);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();
        $duplicate_errors = [];

        while ($row = $result_check->fetch_assoc()) {
            if ($row['ma_gv'] == $ma_gv) {
                $duplicate_errors[] = "Mã giáo viên đã tồn tại.";
            }
            if ($row['email'] == $email) {
                $duplicate_errors[] = "Email đã tồn tại.";
            }
            if (!empty($dien_thoai) && $row['dien_thoai'] == $dien_thoai) {
                $duplicate_errors[] = "Số điện thoại đã tồn tại.";
            }
        }
        $stmt_check->close();

        if (!empty($duplicate_errors)) {
            $error_message = implode(' ', array_unique($duplicate_errors));
        } else {
            // 3. Nếu không có lỗi, tiến hành LƯU DỮ LIỆU
            try {
                if ($id > 0) { // Cập nhật
                    $sql = "UPDATE giao_vien SET ma_gv=?, ho_ten=?, ngay_sinh=?, dien_thoai=?, email=?, khoa_id=?, bang_cap_id=? WHERE id=?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("sssssiii", $ma_gv, $ho_ten, $ngay_sinh, $dien_thoai, $email, $khoa_id, $bang_cap_id, $id);
                } else { // Thêm mới
                    $sql = "INSERT INTO giao_vien (ma_gv, ho_ten, ngay_sinh, dien_thoai, email, khoa_id, bang_cap_id) VALUES (?, ?, ?, ?, ?, ?, ?)";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("sssssii", $ma_gv, $ho_ten, $ngay_sinh, $dien_thoai, $email, $khoa_id, $bang_cap_id);
                }

                if ($stmt->execute()) {
                    $success_redirect_script = "
                        showLoading();
                        setTimeout(function() {
                            alert('Lưu thông tin thành công!');
                            window.location.href='index.php?page=giao_vien/list';
                        }, 1000);
                    ";
                }
            } catch (mysqli_sql_exception $e) {
                // Bắt các lỗi CSDL khác không phải lỗi trùng lặp
                $error_message = "Đã xảy ra lỗi không xác định khi lưu dữ liệu.";
                error_log("MySQL Error: " . $e->getMessage());
            }
        }
    }
}

$khoa_list_res = $conn->query("SELECT id, ten_day_du FROM khoa ORDER BY ten_day_du");
$bang_cap_list_res = $conn->query("SELECT id, ten_day_du FROM bang_cap ORDER BY ten_day_du");

?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $is_edit ? 'Chỉnh sửa Giáo viên' : 'Thêm Giáo viên mới'; ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        /* --- PHẦN CSS GIỮ NGUYÊN, KHÔNG THAY ĐỔI --- */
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
            -webkit-appearance: none;
            -moz-appearance: none;
            appearance: none;
        }

        select.form-control {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%23333' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M2 5l6 6 6-6'/%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 0.75rem center;
            background-size: 16px 12px;
            padding-right: 2.5rem;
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
            <h1>
                <i
                    class="fas fa-<?php echo $is_edit ? 'user-edit' : 'user-plus'; ?>"></i><?php echo $is_edit ? 'Chỉnh sửa thông tin Giáo viên' : 'Thêm Giáo viên mới'; ?>
            </h1>
        </div>
        <div class="form-content">
            <?php if (!empty($error_message)) : ?>
                <div class="notification-bar error-bar">
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <form action="" method="post" id="teacherForm">
                <input type="hidden" name="id" value="<?php echo htmlspecialchars($id); ?>">

                <div class="form-group">
                    <label for="ma_gv"><i class="fas fa-id-badge"></i> MÃ GIÁO VIÊN <span
                            class="required-star">*</span></label>
                    <input type="text" class="form-control" id="ma_gv" name="ma_gv"
                        value="<?php echo htmlspecialchars($ma_gv); ?>" placeholder="Ví dụ: GV001" required>
                    <div class="error-message"></div>
                </div>

                <div class="form-group">
                    <label for="ho_ten"><i class="fas fa-user"></i> HỌ TÊN <span class="required-star">*</span></label>
                    <input type="text" class="form-control" id="ho_ten" name="ho_ten"
                        value="<?php echo htmlspecialchars($ho_ten); ?>" placeholder="Ví dụ: Nguyễn Văn A" required>
                    <div class="error-message"></div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="ngay_sinh"><i class="fas fa-calendar-alt"></i> NGÀY SINH <span
                                class="required-star">*</span></label>
                        <input type="date" class="form-control" id="ngay_sinh" name="ngay_sinh"
                            value="<?php echo htmlspecialchars($ngay_sinh); ?>" required>
                        <div class="error-message"></div>
                    </div>
                    <div class="form-group">
                        <label for="dien_thoai"><i class="fas fa-phone"></i> ĐIỆN THOẠI</label>
                        <input type="tel" class="form-control" id="dien_thoai" name="dien_thoai"
                            value="<?php echo htmlspecialchars($dien_thoai); ?>"
                            placeholder="Số điện thoại (không bắt buộc)">
                        <div class="error-message"></div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="email"><i class="fas fa-envelope"></i> EMAIL <span
                            class="required-star">*</span></label>
                    <input type="email" class="form-control" id="email" name="email"
                        value="<?php echo htmlspecialchars($email); ?>" placeholder="vidu@email.com" required>
                    <div class="error-message"></div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="khoa_id"><i class="fas fa-university"></i> THUỘC KHOA <span
                                class="required-star">*</span></label>
                        <select id="khoa_id" name="khoa_id" class="form-control" required>
                            <option value="">-- Chọn khoa --</option>
                            <?php if ($khoa_list_res) : mysqli_data_seek($khoa_list_res, 0); ?>
                                <?php while ($khoa = $khoa_list_res->fetch_assoc()) : ?>
                                    <option value="<?php echo $khoa['id']; ?>"
                                        <?php if ($khoa_id == $khoa['id']) echo 'selected'; ?>>
                                        <?php echo htmlspecialchars($khoa['ten_day_du']); ?>
                                    </option>
                            <?php endwhile;
                            endif; ?>
                        </select>
                        <div class="error-message"></div>
                    </div>
                    <div class="form-group">
                        <label for="bang_cap_id"><i class="fas fa-graduation-cap"></i> BẰNG CẤP <span
                                class="required-star">*</span></label>
                        <select id="bang_cap_id" name="bang_cap_id" class="form-control" required>
                            <option value="">-- Chọn bằng cấp --</option>
                            <?php if ($bang_cap_list_res) : mysqli_data_seek($bang_cap_list_res, 0); ?>
                                <?php while ($bc = $bang_cap_list_res->fetch_assoc()) : ?>
                                    <option value="<?php echo $bc['id']; ?>"
                                        <?php if ($bang_cap_id == $bc['id']) echo 'selected'; ?>>
                                        <?php echo htmlspecialchars($bc['ten_day_du']); ?>
                                    </option>
                            <?php endwhile;
                            endif; ?>
                        </select>
                        <div class="error-message"></div>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-save"></i> <?php echo $is_edit ? 'Cập nhật' : 'Lưu lại'; ?>
                    </button>
                    <a href="index.php?page=giao_vien/list" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Hủy bỏ
                    </a>
                </div>
            </form>
        </div>
    </div>

    <div class="loading" id="loading">
        <div class="spinner"></div>
    </div>

    <script>
        // --- PHẦN JAVASCRIPT GIỮ NGUYÊN, KHÔNG THAY ĐỔI ---
        function showLoading() {
            document.getElementById('loading').classList.add('show');
        }

        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('teacherForm');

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

                const requiredFields = ['ma_gv', 'ho_ten', 'ngay_sinh', 'email', 'khoa_id', 'bang_cap_id'];
                requiredFields.forEach(id => {
                    const input = document.getElementById(id);
                    if (!input.value.trim()) {
                        showError(input, 'Trường này không được để trống.');
                        isValid = false;
                    }
                });

                const emailInput = document.getElementById('email');
                if (emailInput.value.trim()) {
                    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailInput.value)) {
                        showError(emailInput, 'Vui lòng nhập định dạng email hợp lệ.');
                        isValid = false;
                    }
                }

                if (!isValid) {
                    e.preventDefault();
                    const firstError = form.querySelector('.is-invalid');
                    if (firstError) {
                        firstError.focus();
                        firstError.scrollIntoView({
                            behavior: 'smooth',
                            block: 'center'
                        });
                    }
                } else {
                    showLoading();
                }
            });

            form.querySelectorAll('.form-control').forEach(input => {
                input.addEventListener('input', () => hideError(input));
            });

            // Nếu có script chuyển hướng từ PHP, thực thi nó
            <?php if (!empty($success_redirect_script)) echo $success_redirect_script; ?>
        });
    </script>
</body>

</html>