<?php
// --- BẮT ĐẦU KHỐI MÃ PHP ĐÃ SỬA LỖI VÀ THAY ĐỔI LOGIC THÔNG BÁO ---

$error_message = '';
$success_redirect_script = ''; // Biến để chứa script alert và chuyển hướng

// 1. Xác định ID và trạng thái (edit/add) một cách rõ ràng
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$is_edit = ($id > 0);

// Khởi tạo các biến cho form
$ten_day_du = '';
$ten_viet_tat = '';

// 2. Xử lý khi người dùng gửi form (POST request)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id_from_post = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $is_edit = ($id_from_post > 0);
    $ten_day_du = trim($_POST['ten_day_du']);
    $ten_viet_tat = trim($_POST['ten_viet_tat']);

    // --- Bắt đầu quá trình xác thực (validation) ---
    $fullNameRegex = '/^[a-zA-Z0-9\sàáạảãâầấậẩẫăằắặẳẵèéẹẻẽêềếệểễìíịỉĩòóọỏõôồốộổỗơờớợởỡùúụủũưừứựửữỳýỵỷỹđÀÁẠẢÃÂẦẤẬẨẪĂẰẮẶẲẴÈÉẸẺẼÊỀẾỆỂỄÌÍỊỈĨÒÓỌỎÕÔỒỐỘỔỖƠỜỚỢỞỠÙÚỤỦŨƯỪỨỰỬỮỲÝỴỶỸĐ]+$/u';
    if (!preg_match($fullNameRegex, $ten_day_du)) {
        $error_message = 'Tên đầy đủ chỉ được chứa chữ cái, số và khoảng trắng.';
    } elseif (!preg_match('/^[a-zA-Z0-9àáạảãâầấậẩẫăằắặẳẵèéẹẻẽêềếệểễìíịỉĩòóọỏõôồốộổỗơờớợởỡùúụủũưừứựửữỳýỵỷỹđÀÁẠẢÃÂẦẤẬẨẪĂẰẮẶẲẴÈÉẸẺẼÊỀẾỆỂỄÌÍỊỈĨÒÓỌỎÕÔỒỐỘỔỖƠỜỚỢỞỠÙÚỤỦŨƯỪỨỰỬỮỲÝỴỶỸĐ]+$/u', $ten_viet_tat)) {
        $error_message = 'Tên viết tắt chỉ được chứa chữ cái và số.';
    }

    if (empty($error_message)) {
        if ($is_edit) {
            $check_stmt = $conn->prepare("SELECT id FROM bang_cap WHERE (ten_day_du = ? OR ten_viet_tat = ?) AND id != ?");
            $check_stmt->bind_param("ssi", $ten_day_du, $ten_viet_tat, $id_from_post);
        } else {
            $check_stmt = $conn->prepare("SELECT id FROM bang_cap WHERE ten_day_du = ? OR ten_viet_tat = ?");
            $check_stmt->bind_param("ss", $ten_day_du, $ten_viet_tat);
        }
        $check_stmt->execute();
        $result = $check_stmt->get_result();
        if ($result->num_rows > 0) {
            $error_message = 'Tên đầy đủ hoặc Tên viết tắt này đã tồn tại.';
        }
        $check_stmt->close();
    }
    // --- Kết thúc quá trình xác thực ---

    // 3. Nếu không có lỗi, tiến hành lưu dữ liệu
    if (empty($error_message)) {
        if ($is_edit) {
            $sql = "UPDATE bang_cap SET ten_day_du = ?, ten_viet_tat = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssi", $ten_day_du, $ten_viet_tat, $id_from_post);
        } else {
            $sql = "INSERT INTO bang_cap (ten_day_du, ten_viet_tat) VALUES (?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ss", $ten_day_du, $ten_viet_tat);
        }

        if ($stmt && $stmt->execute()) {
            $message = $is_edit ? 'Cập nhật thành công!' : 'Thêm mới thành công!';
            $success_redirect_script = "
                showLoading();
                setTimeout(function() {
                    alert('{$message}');
                    window.location.href='index.php?page=bang_cap/list';
                }, 500);
            ";
        } else {
            $error_message = 'Lỗi khi lưu vào CSDL: ' . ($stmt ? $stmt->error : $conn->error);
        }
        if ($stmt) $stmt->close();
    }
}
// 4. Nếu không phải POST request và là trang edit, lấy dữ liệu để hiển thị
else if ($is_edit) {
    $sql = "SELECT * FROM bang_cap WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $ten_day_du = $row['ten_day_du'];
        $ten_viet_tat = $row['ten_viet_tat'];
    } else {
        $error_message = "Không tìm thấy bằng cấp với ID=" . $id;
        $is_edit = false;
        $id = 0;
    }
    $stmt->close();
}

?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $is_edit ? 'Chỉnh sửa Bằng cấp' : 'Thêm Bằng cấp mới'; ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        /* CSS không thay đổi nhiều, chỉ thêm phần cho notification-bar */
        .form-header {
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            color: white;
            padding: 30px;
            text-align: center;
            position: relative;
        }

        .form-header h2 {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 10px;
            position: relative;
            z-index: 1;
        }

        .form-content {
            padding: 40px;
        }

        .form-group {
            margin-bottom: 25px;
            position: relative;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #374151;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .input-wrapper {
            position: relative;
        }

        .input-wrapper input {
            padding-left: 45px !important;
        }

        .form-group input {
            width: 100%;
            padding: 15px 20px 15px 50px;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            font-size: 16px;
            transition: all 0.3s ease;
            background: #f9fafb;
        }

        .form-group input:focus {
            outline: none;
            border-color: #3b82f6;
            background: white;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .input-icon {
            position: absolute;
            left: 18px;
            top: 50%;
            transform: translateY(-50%);
            color: #6b7280;
            font-size: 16px;
            transition: all 0.3s ease;
        }

        .form-group input:focus+.input-icon {
            color: #3b82f6;
        }

        .form-actions {
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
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

        .btn-secondary {
            background: linear-gradient(135deg, #6b7280 0%, #4b5563 100%);
            color: white;
        }

        .loading {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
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
            border-top: 5px solid #3b82f6;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        .form-group.has-error input {
            border-color: #ef4444;
            background: #fef2f2;
        }

        .error-message {
            color: #dc2626;
            font-size: 12px;
            margin-top: 5px;
            display: none;
            align-items: center;
            gap: 5px;
        }

        #toast-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 10000;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .toast {
            display: flex;
            align-items: center;
            padding: 15px 20px;
            border-radius: 8px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
            color: white;
            min-width: 320px;
            max-width: 400px;
            opacity: 0;
            transform: translateX(100%);
            animation: slideInRight 0.5s forwards;
        }

        .toast.hide {
            animation: slideOutRight 0.5s forwards;
        }

        .toast i {
            font-size: 20px;
            margin-right: 12px;
        }

        .toast-success {
            background: linear-gradient(135deg, #28a745, #218838);
            border-left: 5px solid #1e7e34;
        }

        .toast-error {
            background: linear-gradient(135deg, #dc3545, #c82333);
            border-left: 5px solid #b21f2d;
        }

        @keyframes slideInRight {
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @keyframes slideOutRight {
            from {
                opacity: 1;
                transform: translateX(0);
            }

            to {
                opacity: 0;
                transform: translateX(120%);
            }
        }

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

        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.2s ease;
            background-color: #f9fafb;
        }

        .form-group input {
            width: 100%;
            padding: 15px 20px 15px 50px;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            font-size: 16px;
            transition: all 0.3s ease;
            background: #f9fafb;
        }

        .form-group input:focus {
            outline: none;
            border-color: #3b82f6;
            background: white;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .input-icon {
            position: absolute;
            left: 18px;
            top: 50%;
            transform: translateY(-50%);
            color: #6b7280;
            font-size: 16px;
            transition: all 0.3s ease;
        }

        .form-group input:focus+.input-icon {
            color: #3b82f6;
        }

        .form-group input:focus {
            outline: none;
            border-color: #4f46e5;
            background-color: white;
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.15);
        }

        .form-group.has-error input {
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

        .btn-secondary {
            background: linear-gradient(135deg, #6b7280 0%, #4b5563 100%);
            color: white;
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
            to {
                transform: rotate(360deg);
            }
        }

        /* --- CSS CHO THANH THÔNG BÁO LỖI --- */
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
    </style>
</head>

<body>
    <div class="form-container">
        <div class="header">
            <h1>
                <i class="fas fa-<?php echo $is_edit ? 'edit' : 'plus-circle'; ?>"></i>
                <?php echo $is_edit ? 'Chỉnh sửa Bằng cấp' : 'Thêm Bằng cấp mới'; ?>
            </h1>
        </div>
        <div class="form-content">
            <?php if (!empty($error_message)): ?>
                <div class="notification-bar error-bar">
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <form action="" method="post" id="degreeForm">
                <input type="hidden" name="id" value="<?php echo $id; ?>">

                <div class="form-group">
                    <label for="ten_day_du"><i class="fas fa-file-alt"></i> Tên đầy đủ</label>
                    <div class="input-wrapper">
                        <input type="text" id="ten_day_du" name="ten_day_du"
                            value="<?php echo htmlspecialchars($ten_day_du); ?>"
                            placeholder="Ví dụ: Cử nhân Công nghệ thông tin" required>
                        <i class="fas fa-graduation-cap input-icon"></i>
                    </div>
                    <div class="error-message" id="ten_day_du_error"><span>Vui lòng nhập tên đầy đủ.</span></div>
                </div>
                <div class="form-group">
                    <label for="ten_viet_tat"><i class="fas fa-tag"></i> Tên viết tắt</label>
                    <div class="input-wrapper">
                        <input type="text" id="ten_viet_tat" name="ten_viet_tat"
                            value="<?php echo htmlspecialchars($ten_viet_tat); ?>" placeholder="Ví dụ: CNCNT" required>
                        <i class="fas fa-tags input-icon"></i>
                    </div>
                    <div class="error-message" id="ten_viet_tat_error"><span>Vui lòng nhập tên viết tắt.</span></div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-success"><i class="fas fa-save"></i>
                        <?php echo $is_edit ? 'Cập nhật' : 'Lưu lại'; ?></button>
                    <a href="index.php?page=bang_cap/list" class="btn btn-secondary"><i class="fas fa-times"></i> Hủy
                        bỏ</a>
                </div>
            </form>
        </div>
    </div>

    <div class="loading" id="loading">
        <div class="spinner"></div>
    </div>

    <script>
        // --- JAVASCRIPT ĐÃ CẬP NHẬT ĐỂ DÙNG ALERT ---
        function showLoading() {
            document.getElementById('loading').classList.add('show');
        }

        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('degreeForm');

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

                if (!form.querySelector('#ten_day_du').value.trim()) {
                    showError(form.querySelector('#ten_day_du'), 'Trường này không được để trống.');
                    isValid = false;
                }
                if (!form.querySelector('#ten_viet_tat').value.trim()) {
                    showError(form.querySelector('#ten_viet_tat'), 'Trường này không được để trống.');
                    isValid = false;
                }

                if (!isValid) {
                    e.preventDefault();
                } else {
                    showLoading();
                }
            });

            form.querySelectorAll('.form-control').forEach(input => {
                input.addEventListener('input', () => hideError(input));
            });

            // THỰC THI SCRIPT THÀNH CÔNG TỪ PHP
            <?php if (!empty($success_redirect_script)) echo $success_redirect_script; ?>
        });
    </script>
</body>

</html>