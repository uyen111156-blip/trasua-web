<?php
// Cấu hình chung. Khi chạy trên đám mây, thông tin CSDL lấy từ biến môi trường của máy chủ web.
// Khi chạy trên máy cá nhân (XAMPP) thì dùng giá trị mặc định bên phải.
date_default_timezone_set('Asia/Ho_Chi_Minh');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

$db_host = getenv('DB_HOST') ?: 'localhost';
$db_port = getenv('DB_PORT') ?: '3306';
$db_name = getenv('DB_NAME') ?: 'trasua';
$db_user = getenv('DB_USER') ?: 'root';
$db_pass = getenv('DB_PASS') ?: '';

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];
// Đặt DB_SSL = 1 khi CSDL bắt buộc kết nối mã hóa TLS (ví dụ Azure Database for MySQL)
if (getenv('DB_SSL') === '1') {
    $options[PDO::MYSQL_ATTR_SSL_CA] = getenv('DB_SSL_CA') ?: '/etc/ssl/certs/ca-certificates.crt';
}

try {
    $pdo = new PDO("mysql:host=$db_host;port=$db_port;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass, $options);
    $pdo->exec("SET time_zone = '+07:00'");   // máy chủ đám mây thường dùng giờ UTC
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Không kết nối được cơ sở dữ liệu.');
}

$TRANG_THAI = [
    'cho'  => 'Chờ pha',
    'pha'  => 'Đang pha',
    'giao' => 'Đang giao',
    'xong' => 'Hoàn thành',
    'huy'  => 'Đã hủy',
];
// Các bước tiếp theo được phép. Đơn tại quầy không có bước giao hàng.
function buoc_tiep($don) {
    switch ($don['trang_thai']) {
        case 'cho':  return ['pha', 'huy'];
        case 'pha':  return $don['loai'] === 'quay' ? ['xong', 'huy'] : ['giao', 'huy'];
        case 'giao': return ['xong'];
        default:     return [];
    }
}
$MUC = [0, 30, 50, 70, 100];   // các mức đá và đường (%)

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function tien($so) { return number_format($so, 0, ',', '.') . 'đ'; }

// Chống giả mạo yêu cầu (CSRF): mỗi form gửi kèm một mã bí mật của phiên
if (empty($_SESSION['ma_form'])) $_SESSION['ma_form'] = bin2hex(random_bytes(16));
function o_ma_form() { return '<input type="hidden" name="ma_form" value="' . $_SESSION['ma_form'] . '">'; }
function kiem_tra_form() {
    if (!hash_equals($_SESSION['ma_form'], (string)($_POST['ma_form'] ?? ''))) {
        http_response_code(400);
        exit('Phiên làm việc đã hết hạn, vui lòng tải lại trang.');
    }
}

// Lấy các món trong đơn kèm topping
function lay_chi_tiet($pdo, $ma_dh) {
    $q = $pdo->prepare("SELECT ct.*, sp.ten_sp, sp.hinh_anh FROM chi_tiet_don ct JOIN san_pham sp ON sp.ma_sp = ct.ma_sp
                        WHERE ct.ma_dh = ? ORDER BY ct.ma_ct");
    $q->execute([$ma_dh]);
    $ds = $q->fetchAll();
    $t = $pdo->prepare("SELECT tp.ten_tp FROM chi_tiet_topping ctt JOIN topping tp ON tp.ma_tp = ctt.ma_tp WHERE ctt.ma_ct = ?");
    foreach ($ds as &$d) {
        $t->execute([$d['ma_ct']]);
        $d['topping'] = implode(', ', $t->fetchAll(PDO::FETCH_COLUMN));
    }
    return $ds;
}
