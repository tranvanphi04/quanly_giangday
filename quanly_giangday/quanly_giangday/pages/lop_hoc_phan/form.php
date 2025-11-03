<?php
// Tắt hiển thị lỗi PHP để tránh hiển thị lỗi trực tiếp ra màn hình và chỉ ghi vào log
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
// Giả sử đã có kết nối $conn
// require_once 'includes/db.php';

// --- PHẦN 1: LOGIC XỬ LÝ PHP ---
$id = '';
$ma_lop = '';
$ten_lop = '';
$so_sinh_vien = '';
$ki_hoc_id = '';
$hoc_phan_id = '';
$is_edit = false;
$error_message = '';
$success_redirect_script = '';

// Nếu là chế độ chỉnh sửa, lấy thông tin cũ từ database
if (isset($_GET['id']) && !empty($_GET['id'])) {
    $is_edit = true;
    $id = intval($_GET['id']);
    try {
        $sql = "SELECT * FROM lop_hoc_phan WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            extract($result->fetch_assoc());
        } else {
            $error_message = "Không tìm thấy lớp học phần này.";
        }
        $stmt->close();
    } catch (Exception $e) {
        $error_message = "Lỗi khi tải dữ liệu: " . $e->getMessage();
        error_log("Error loading class data: " . $e->getMessage());
    }
}

// Xử lý khi người dùng nhấn nút "Lưu lại" (Submit form)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $ma_lop = trim($_POST['ma_lop']);
    $ten_lop = trim($_POST['ten_lop']);
    $so_sinh_vien = intval($_POST['so_sinh_vien']);
    $ki_hoc_id = intval($_POST['ki_hoc_id']);
    $hoc_phan_id = intval($_POST['hoc_phan_id']);

    if (empty($ma_lop) || empty($ten_lop) || empty($so_sinh_vien) || empty($ki_hoc_id) || empty($hoc_phan_id)) {
        $error_message = "Vui lòng điền đầy đủ các trường có dấu *.";
    } else {
        // --- BẮT ĐẦU: KIỂM TRA TRÙNG TÊN LỚP ---
        $sql_check_name = "";
        if ($id > 0) { // Trường hợp chỉnh sửa
            $sql_check_name = "SELECT id FROM lop_hoc_phan WHERE ten_lop = ? AND id != ?";
            $stmt_check_name = $conn->prepare($sql_check_name);
            $stmt_check_name->bind_param("si", $ten_lop, $id);
        } else { // Trường hợp thêm mới
            $sql_check_name = "SELECT id FROM lop_hoc_phan WHERE ten_lop = ?";
            $stmt_check_name = $conn->prepare($sql_check_name);
            $stmt_check_name->bind_param("s", $ten_lop);
        }
        $stmt_check_name->execute();
        $result_check_name = $stmt_check_name->get_result();

        if ($result_check_name->num_rows > 0) {
            $error_message = "Lỗi: Tên lớp học phần '{$ten_lop}' đã tồn tại.";
        } else {
            // --- KẾT THÚC: KIỂM TRA TRÙNG TÊN LỚP ---

            // Nếu không trùng tên, tiếp tục xử lý lưu dữ liệu
            try {
                if ($id > 0) { // Cập nhật
                    $sql = "UPDATE lop_hoc_phan SET ma_lop=?, ten_lop=?, so_sinh_vien=?, ki_hoc_id=?, hoc_phan_id=? WHERE id=?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("ssiiii", $ma_lop, $ten_lop, $so_sinh_vien, $ki_hoc_id, $hoc_phan_id, $id);
                } else { // Thêm mới
                    $sql = "INSERT INTO lop_hoc_phan (ma_lop, ten_lop, so_sinh_vien, ki_hoc_id, hoc_phan_id) VALUES (?, ?, ?, ?, ?)";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("ssiii", $ma_lop, $ten_lop, $so_sinh_vien, $ki_hoc_id, $hoc_phan_id);
                }
                if ($stmt->execute()) {
                    $success_redirect_script = "
                        showLoading();
                        setTimeout(function() {
                            alert('Lưu thông tin thành công!');
                            window.location.href='index.php?page=lop_hoc_phan/list';
                        }, 1000);
                    ";
                }
            } catch (mysqli_sql_exception $e) {
                $error_code = $e->getCode();
                if ($error_code == 1062) {
                    $error_message = "Lỗi: Mã lớp '{$ma_lop}' đã tồn tại.";
                } elseif ($error_code == 1452) {
                    $error_message = "Lỗi: Kì học hoặc Học phần đã chọn không hợp lệ.";
                } else {
                    $error_message = "Đã xảy ra lỗi CSDL. Vui lòng thử lại.";
                }
                error_log("MySQL Error in lop_hoc_phan_form: " . $e->getMessage());
            }
        }
        $stmt_check_name->close();
    }
}


$ki_hoc_list_res = $conn->query("SELECT id, ten_ki, nam_hoc FROM ki_hoc ORDER BY nam_hoc DESC, id DESC");
$hoc_phan_list_res = $conn->query("SELECT id, ten_hp, ma_hp FROM hoc_phan ORDER BY ten_hp");
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $is_edit ? 'Chỉnh sửa Lớp học phần' : 'Thêm Lớp học phần mới'; ?></title>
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
            grid-template-columns: 1fr 1fr;
            gap: 25px;
        }

        .form-group {
            margin-bottom: 25px;
            position: relative;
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
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            font-size: 16px;
            transition: all 0.3s ease;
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
            background: white;
            box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.1);
        }

        .form-group.has-error .form-control {
            border-color: #ef4444;
            background: #fef2f2;
        }

        .error-message {
            color: #dc2626;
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
            border-radius: 12px;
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
            <h1><i
                    class="fas fa-<?php echo $is_edit ? 'layer-group' : 'plus-square'; ?>"></i><?php echo $is_edit ? 'Chỉnh sửa Lớp học phần' : 'Thêm Lớp học phần mới'; ?>
            </h1>
        </div>
        <div class="form-content">
            <?php if (!empty($error_message)): ?>
                <div class="notification-bar error-bar"><?php echo htmlspecialchars($error_message); ?></div>
            <?php endif; ?>

            <form action="" method="post" id="classForm">
                <input type="hidden" name="id" value="<?php echo htmlspecialchars($id); ?>">

                <div class="form-row">
                    <div class="form-group">
                        <label for="ki_hoc_id"><i class="fas fa-calendar-alt"></i> Kì học <span
                                class="required-star">*</span></label>
                        <select id="ki_hoc_id" name="ki_hoc_id" class="form-control" required>
                            <option value="">-- Chọn kì học --</option>
                            <?php if ($ki_hoc_list_res): mysqli_data_seek($ki_hoc_list_res, 0); ?>
                                <?php while ($kh = $ki_hoc_list_res->fetch_assoc()): ?>
                                    <option value="<?php echo $kh['id']; ?>"
                                        <?php if ($ki_hoc_id == $kh['id']) echo 'selected'; ?>>
                                        <?php echo htmlspecialchars("{$kh['ten_ki']} - {$kh['nam_hoc']}"); ?>
                                    </option>
                            <?php endwhile;
                            endif; ?>
                        </select>
                        <div class="error-message"></div>
                    </div>
                    <div class="form-group">
                        <label for="hoc_phan_id"><i class="fas fa-book-open"></i> Học phần <span
                                class="required-star">*</span></label>
                        <select id="hoc_phan_id" name="hoc_phan_id" class="form-control" required>
                            <option value="">-- Chọn học phần --</option>
                            <?php if ($hoc_phan_list_res): mysqli_data_seek($hoc_phan_list_res, 0); ?>
                                <?php while ($hp = $hoc_phan_list_res->fetch_assoc()): ?>
                                    <option value="<?php echo $hp['id']; ?>"
                                        <?php if ($hoc_phan_id == $hp['id']) echo 'selected'; ?>>
                                        <?php echo htmlspecialchars($hp['ten_hp'] . ' (' . $hp['ma_hp'] . ')'); ?>
                                    </option>
                            <?php endwhile;
                            endif; ?>
                        </select>
                        <div class="error-message"></div>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="ma_lop"><i class="fas fa-barcode"></i> Mã lớp học phần <span
                                class="required-star">*</span></label>
                        <input type="text" id="ma_lop" name="ma_lop" class="form-control"
                            value="<?php echo htmlspecialchars($ma_lop); ?>" required placeholder="Ví dụ: IT4441.1">
                        <div class="error-message"></div>
                    </div>
                    <div class="form-group">
                        <label for="so_sinh_vien"><i class="fas fa-users"></i> Số sinh viên <span
                                class="required-star">*</span></label>
                        <input type="number" id="so_sinh_vien" name="so_sinh_vien" class="form-control"
                            value="<?php echo htmlspecialchars($so_sinh_vien); ?>" min="1" required>
                        <div class="error-message"></div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="ten_lop"><i class="fas fa-tag"></i> Tên lớp <span class="required-star">*</span></label>
                    <input type="text" id="ten_lop" name="ten_lop" class="form-control"
                        value="<?php echo htmlspecialchars($ten_lop); ?>" required
                        placeholder="Ví dụ: Lớp thực hành LT Hướng đối tượng - Nhóm 1">
                    <div class="error-message"></div>
                </div>

                <div class="form-actions">
                    <a href="index.php?page=lop_hoc_phan/list" class="btn btn-secondary"><i class="fas fa-times"></i>
                        Hủy bỏ</a>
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
            const form = document.getElementById('classForm');
            const showError = (input, message) => {
                input.parentElement.classList.add('has-error');
                const errorDiv = input.parentElement.querySelector('.error-message');
                errorDiv.textContent = message;
                errorDiv.style.display = 'block';
            };
            const hideError = (input) => {
                input.parentElement.classList.remove('has-error');
                const errorDiv = input.parentElement.querySelector('.error-message');
                if (errorDiv) {
                    errorDiv.style.display = 'none';
                }
            };
            form.addEventListener('submit', function(e) {
                let isValid = true;
                form.querySelectorAll('.form-group').forEach(group => group.classList.remove('has-error'));
                form.querySelectorAll('.error-message').forEach(div => div.style.display = 'none');

                const requiredFields = ['ma_lop', 'ten_lop', 'so_sinh_vien', 'ki_hoc_id', 'hoc_phan_id'];
                requiredFields.forEach(id => {
                    const input = document.getElementById(id);
                    if (!input.value.trim()) {
                        showError(input, 'Trường này không được để trống.');
                        isValid = false;
                    }
                });

                const soSvInput = document.getElementById('so_sinh_vien');
                if (soSvInput.value && parseInt(soSvInput.value) <= 0) {
                    showError(soSvInput, 'Số sinh viên phải là một số dương.');
                    isValid = false;
                }

                if (!isValid) {
                    e.preventDefault();
                    form.querySelector('.has-error')?.scrollIntoView({
                        behavior: 'smooth',
                        block: 'center'
                    });
                } else {
                    showLoading();
                }
            });
            form.querySelectorAll('input, select').forEach(input => {
                input.addEventListener('input', () => hideError(input));
            });
            <?php if (!empty($success_redirect_script)) echo $success_redirect_script; ?>
        });
    </script>
</body>

</html>