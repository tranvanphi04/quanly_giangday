<?php
// Giả sử đã có kết nối $conn
// require_once 'database_connection.php';

// --- PHẦN 1: XỬ LÝ FORM SUBMIT ---
$script_to_run = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_config'])) {
    $conn->begin_transaction();
    try {
        $nam_hoc_selected = $_POST['nam_hoc_hidden'] ?? '';
        $configs_posted = $_POST['configs'] ?? [];

        // 1. Validation Server-side
        $errors = [];
        if (empty($nam_hoc_selected)) {
            $errors[] = "Bạn phải chọn một năm học để áp dụng cấu hình.";
        }

        // Lấy nhãn để báo lỗi thân thiện
        $labels = [];
        $bcs_query_for_labels = $conn->query("SELECT id, ten_day_du FROM bang_cap");
        while ($bc = $bcs_query_for_labels->fetch_assoc()) {
            $labels['he_so_bang_cap_' . $bc['id']] = 'Hệ số ' . $bc['ten_day_du'];
        }
        $labels['he_so_hoc_phan'] = 'Hệ số học phần';
        $he_so_lop_labels = [
            'he_so_lop_lt_20' => 'HS Lớp (< 20 SV)',
            'he_so_lop_20_29' => 'HS Lớp (20-29 SV)',
            'he_so_lop_30_39' => 'HS Lớp (30-39 SV)',
            'he_so_lop_40_49' => 'HS Lớp (40-49 SV)',
            'he_so_lop_50_59' => 'HS Lớp (50-59 SV)',
            'he_so_lop_60_69' => 'HS Lớp (60-69 SV)',
            'he_so_lop_70_79' => 'HS Lớp (70-79 SV)',
            'he_so_lop_gte_80' => 'HS Lớp (>= 80 SV)'
        ];
        $labels['tien_mot_tiet'] = 'Định mức tiền/tiết';
        $labels = array_merge($labels, $he_so_lop_labels);

        foreach ($configs_posted as $key => $value) {
            $labelName = $labels[$key] ?? "Mục '{$key}'";
            if ($value === '' || !is_numeric($value)) {
                $errors[] = "- {$labelName} không được để trống và phải là số.";
                continue;
            }
            $numValue = floatval($value);
            if ($key === 'tien_mot_tiet') {
                if ($numValue <= 0) $errors[] = "- {$labelName} phải lớn hơn 0.";
            } elseif (strpos($key, 'he_so_lop_') !== 0) {
                if ($numValue < 1 || $numValue > 3) $errors[] = "- {$labelName} phải có giá trị từ 1.0 đến 3.0.";
            }
        }

        if (empty($errors)) {
            $json_configs = json_encode($configs_posted);
            $stmt_history = $conn->prepare("INSERT INTO cau_hinh_lich_su (nam_hoc, cau_hinh_json) VALUES (?, ?)");
            $stmt_history->bind_param("ss", $nam_hoc_selected, $json_configs);
            $stmt_history->execute();
            $stmt_history->close();

            foreach ($configs_posted as $key => $value) {
                $sanitized_value = trim($value);
                $sql = "INSERT INTO cau_hinh (config_key, config_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE config_value = VALUES(config_value)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ss", $key, $sanitized_value);
                $stmt->execute();
                $stmt->close();
            }
            $conn->commit();
            $success_message = "Lưu cấu hình cho năm học {$nam_hoc_selected} thành công!";
            $current_url = "index.php?" . http_build_query(['page' => $_GET['page'] ?? 'cau_hinh/setting', 'nam_hoc' => $nam_hoc_selected]);
            $script_to_run = "showLoading(); setTimeout(function() { alert('" . addslashes($success_message) . "'); window.location.href = '" . addslashes($current_url) . "'; }, 500);";
        } else {
            $conn->rollback();
            $error_string = addslashes(implode('\\n', $errors));
            $script_to_run = "showAlert('Lỗi! Vui lòng kiểm tra lại:\\n$error_string', 'error');";
        }
    } catch (mysqli_sql_exception $exception) {
        $conn->rollback();
        $error_msg = addslashes($exception->getMessage());
        $script_to_run = "showAlert('Lỗi hệ thống: $error_msg', 'error');";
    }
}

// --- PHẦN 2: LẤY DỮ LIỆU ĐỂ HIỂN THỊ ---
$nam_hoc_list = [];
$nam_hoc_res = $conn->query("SELECT DISTINCT nam_hoc FROM ki_hoc ORDER BY nam_hoc DESC");
while ($row = $nam_hoc_res->fetch_assoc()) {
    $nam_hoc_list[] = $row['nam_hoc'];
}
$nam_hoc_view = $_GET['nam_hoc'] ?? '';
$configs = [];
if (!empty($nam_hoc_view)) {
    $stmt_get_config = $conn->prepare("SELECT cau_hinh_json FROM cau_hinh_lich_su WHERE nam_hoc = ? ORDER BY thoi_gian_thay_doi DESC LIMIT 1");
    $stmt_get_config->bind_param("s", $nam_hoc_view);
    $stmt_get_config->execute();
    $result_config = $stmt_get_config->get_result();
    if ($result_config->num_rows > 0) {
        $configs = json_decode($result_config->fetch_assoc()['cau_hinh_json'], true);
    } else {
        $config_result = $conn->query("SELECT * FROM cau_hinh");
        while ($row = $config_result->fetch_assoc()) {
            $configs[$row['config_key']] = $row['config_value'];
        }
    }
    $stmt_get_config->close();
}
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thiết lập định mức và hệ số</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8fafc;
            font-family: sans-serif;
        }

        .content {
            padding: 40px;
            max-width: 900px;
            margin: auto;
        }

        .card {
            background: white;
            border-radius: 15px;
            padding: 30px 40px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.07);
            margin-top: 20px;
        }

        .card h3 {
            font-size: 1.25rem;
            color: #4f46e5;
            margin-top: 30px;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid #e5e7eb;
        }

        .card h3:first-child {
            margin-top: 0;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            font-size: 14px;
            font-weight: 600;
            color: #475569;
            margin-bottom: 8px;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 1rem;
        }

        .form-control.is-invalid {
            border-color: #ef4444;
        }

        .error-message {
            margin-top: 0.5rem;
            font-size: 0.875em;
            color: #ef4444;
            display: none;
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

        .btn-success {
            background: linear-gradient(135deg, #22c55e, #16a34a);
            color: white;
            width: 100%;
            margin-top: 20px;
        }

        .btn-info {
            background: linear-gradient(135deg, #3b82f6, #1d4ed8);
            color: white;
        }

        .text-muted {
            color: #6b7280;
            font-size: 0.875em;
        }

        .toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px;
            background-color: #fff;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        }

        .year-selector {
            padding: 8px 12px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            font-size: 1rem;
        }

        .coefficient-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }

        .loading {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.6);
            z-index: 10000;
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
    <script>
        function showAlert(message, type, callback) {
            const overlay = document.createElement('div');
            overlay.style.cssText =
                `position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0, 0, 0, 0.6); z-index: 9999; display: flex; justify-content: center; align-items: center; backdrop-filter: blur(5px);`;
            const modal = document.createElement('div');
            modal.style.cssText =
                `background: white; padding: 30px; border-radius: 12px; max-width: 400px; width: 90%; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2); text-align: center; transform: scale(0.9); opacity: 0; transition: all 0.3s ease;`;
            const icon = document.createElement('div');
            icon.style.cssText = `font-size: 40px; margin-bottom: 20px;`;
            icon.innerHTML = (type === 'success') ? '✅' : '❌';
            const messageDiv = document.createElement('div');
            messageDiv.style.cssText =
                `margin-bottom: 30px; white-space: pre-line; color: #333; font-size: 18px; line-height: 1.6;`;
            messageDiv.textContent = message;
            const okButton = document.createElement('button');
            okButton.textContent = 'OK';
            okButton.style.cssText =
                `background-color: #007bff; color: white; border: none; padding: 12px 30px; border-radius: 8px; cursor: pointer; font-size: 16px; font-weight: 600;`;
            const closeModal = () => {
                modal.style.transform = 'scale(0.9)';
                modal.style.opacity = '0';
                setTimeout(() => {
                    if (document.body.contains(overlay)) document.body.removeChild(overlay);
                    if (typeof callback === 'function') callback();
                }, 300);
            };
            okButton.addEventListener('click', closeModal);
            modal.append(icon, messageDiv, okButton);
            overlay.appendChild(modal);
            document.body.appendChild(overlay);
            setTimeout(() => {
                modal.style.transform = 'scale(1)';
                modal.style.opacity = '1';
            }, 50);
            okButton.focus();
        }
    </script>
</head>

<body>
    <div class="loading" id="loading">
        <div class="spinner"></div>
    </div>

    <div>
        <div class="header">
            <h1><i class="fas fa-sliders-h"></i> Thiết lập định mức và hệ số</h1>
        </div>
        <div class="content">
            <?php if (!empty($script_to_run)): ?>
                <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        <?php echo $script_to_run; ?>
                    });
                </script>
            <?php endif; ?>

            <div class="toolbar">
                <div class="year-selector-group">
                    <label for="nam_hoc_selector"><i class="fas fa-calendar-alt"></i> Chọn Năm Học:</label>
                    <select id="nam_hoc_selector" class="year-selector">
                        <option value="">-- Vui lòng chọn --</option>
                        <?php foreach ($nam_hoc_list as $nam): ?>
                            <option value="<?php echo $nam; ?>" <?php echo ($nam_hoc_view == $nam) ? 'selected' : ''; ?>>
                                <?php echo $nam; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <a href="index.php?page=cau_hinh/history" class="btn btn-info"><i class="fas fa-history"></i> Xem Lịch
                    sử</a>
            </div>

            <?php if (empty($nam_hoc_view)): ?>
                <div class="card" style="text-align:center; padding: 60px;">
                    <i class="fas fa-hand-pointer fa-3x" style="color: #cbd5e1; margin-bottom: 20px;"></i>
                    <h4>Vui lòng chọn một năm học để bắt đầu thiết lập.</h4>
                </div>
            <?php else: ?>
                <div class="card">
                    <form action="" method="post" id="configForm">
                        <input type="hidden" name="nam_hoc_hidden" value="<?php echo htmlspecialchars($nam_hoc_view); ?>">

                        <h3><i class="fas fa-dollar-sign"></i> Định mức chung</h3>
                        <div class="form-group">
                            <label for="tien_mot_tiet">Định mức tiền/tiết chuẩn (VNĐ):</label>
                            <input type="number" id="tien_mot_tiet" name="configs[tien_mot_tiet]"
                                value="<?php echo htmlspecialchars($configs['tien_mot_tiet'] ?? 100000); ?>"
                                class="form-control" min="1">
                            <div class="error-message"></div>
                        </div>

                        <h3><i class="fas fa-book-open"></i> Hệ số Bằng cấp</h3>
                        <div class="coefficient-grid">

                            <?php
                            $bcs_result = $conn->query("SELECT * FROM bang_cap ORDER BY id");
                            while ($bc = $bcs_result->fetch_assoc()):
                                $key = 'he_so_bang_cap_' . $bc['id'];
                            ?>
                                <div class="form-group">
                                    <label for="<?php echo $key; ?>">HS.
                                        <?php echo htmlspecialchars($bc['ten_day_du']); ?>:</label>
                                    <input type="number" step="0.01" id="<?php echo $key; ?>"
                                        name="configs[<?php echo $key; ?>]"
                                        value="<?php echo htmlspecialchars($configs[$key] ?? 1.0); ?>"
                                        class="form-control coefficient-input" min="1" max="3">
                                    <small class="text-muted">Giá trị từ 1.0 đến 3.0</small>
                                    <div class="error-message"></div>
                                </div>
                            <?php endwhile; ?>
                        </div>

                        <h3><i class="fas fa-users"></i> Hệ số theo Sĩ số Lớp</h3>
                        <div class="coefficient-grid">
                            <?php
                            $he_so_lop_config = [
                                'lt_20' => ['label' => 'Dưới 20 SV', 'default' => -0.3],
                                '20_29' => ['label' => 'Từ 20-29 SV', 'default' => -0.2],
                                '30_39' => ['label' => 'Từ 30-39 SV', 'default' => -0.1],
                                '40_49' => ['label' => 'Từ 40-49 SV', 'default' => 0.0],
                                '50_59' => ['label' => 'Từ 50-59 SV', 'default' => 0.1],
                                '60_69' => ['label' => 'Từ 60-69 SV', 'default' => 0.2],
                                '70_79' => ['label' => 'Từ 70-79 SV', 'default' => 0.3],
                                'gte_80' => ['label' => 'Từ 80 SV trở lên', 'default' => 0.4]
                            ];
                            foreach ($he_so_lop_config as $suffix => $details):
                                $key = 'he_so_lop_' . $suffix;
                            ?>
                                <div class="form-group">
                                    <label for="<?php echo $key; ?>"><?php echo $details['label']; ?>:</label>
                                    <input type="number" step="0.000000000000000001" id="<?php echo $key; ?>"
                                        name="configs[<?php echo $key; ?>]"
                                        value="<?php echo htmlspecialchars($configs[$key] ?? $details['default']); ?>"
                                        class="form-control" min="-1" max="1">
                                    <small class="text-muted">Giá trị từ -1.0 đến 1.0</small>
                                    <div class="error-message"></div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <button type="submit" name="save_config" class="btn btn-success"><i class="fas fa-save"></i> Lưu cấu
                            hình cho năm học <?php echo $nam_hoc_view; ?></button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function showLoading() {
            const loadingDiv = document.getElementById('loading');
            if (loadingDiv) loadingDiv.style.display = 'flex';
        }

        document.addEventListener('DOMContentLoaded', function() {
            const yearSelector = document.getElementById('nam_hoc_selector');
            if (yearSelector) {
                yearSelector.addEventListener('change', function() {
                    const selectedYear = this.value;
                    const baseUrl = window.location.href.split('?')[0];
                    if (selectedYear) {
                        window.location.href = baseUrl + '?page=cau_hinh/setting&nam_hoc=' + selectedYear;
                    } else {
                        window.location.href = baseUrl + '?page=cau_hinh/setting';
                    }
                });
            }

            const form = document.getElementById('configForm');
            if (!form) return;

            const showError = (input, message) => {
                const errorDiv = input.parentElement.querySelector('.error-message');
                if (errorDiv) {
                    errorDiv.textContent = message;
                    errorDiv.style.display = 'block';
                    input.classList.add('is-invalid');
                }
            };

            const hideError = (input) => {
                const errorDiv = input.parentElement.querySelector('.error-message');
                if (errorDiv) {
                    errorDiv.style.display = 'none';
                    input.classList.remove('is-invalid');
                }
            };

            form.querySelectorAll('.form-control').forEach(input => {
                input.addEventListener('input', () => hideError(input));
            });

            form.addEventListener('submit', function(e) {
                let isValid = true;
                form.querySelectorAll('.form-control').forEach(hideError);

                form.querySelectorAll('input[type="number"]').forEach(input => {
                    const label = form.querySelector(`label[for="${input.id}"]`)?.textContent
                        .replace(':', '') || 'Một trường dữ liệu';
                    if (input.value.trim() === '') {
                        showError(input, `${label} không được để trống.`);
                        isValid = false;
                    } else if (!isFinite(input.value)) {
                        showError(input, `${label} phải là một số hợp lệ.`);
                        isValid = false;
                    }
                });

                const tienMotTiet = form.querySelector('#tien_mot_tiet');
                if (tienMotTiet && parseFloat(tienMotTiet.value) <= 0) {
                    showError(tienMotTiet, 'Định mức tiền/tiết phải lớn hơn 0.');
                    isValid = false;
                }

                form.querySelectorAll('.coefficient-input').forEach(input => {
                    const value = parseFloat(input.value);
                    if (!isNaN(value) && (value < 1 || value > 3)) {
                        showError(input, 'Hệ số phải từ 1.0 đến 3.0');
                        isValid = false;
                    }
                });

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
                    showAlert('Vui lòng sửa các lỗi được đánh dấu trên form.', 'error');
                } else {
                    showLoading();
                }
            });
        });
    </script>
</body>

</html>