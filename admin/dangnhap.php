<?php
require '../config.php';
$loi = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    kiem_tra_form();
    $q = $pdo->prepare("SELECT * FROM tai_khoan WHERE ten_dang_nhap = ?");
    $q->execute([trim($_POST['ten'] ?? '')]);
    $t = $q->fetch();
    if ($t && password_verify($_POST['mat_khau'] ?? '', $t['mat_khau'])) {
        session_regenerate_id(true);
        unset($t['mat_khau']);
        $_SESSION['tk'] = $t;
        $_SESSION['gio'] = [];
        header('Location: donhang.php');
        exit;
    }
    $loi = 'Sai tên đăng nhập hoặc mật khẩu.';
}
$goc = '../';
$tieu_de = 'Đăng nhập';
require '../dau.php';
?>
<form method="post" class="don-moi hep">
  <?= o_ma_form() ?>
  <h1>Đăng nhập</h1>
  <p class="mo">Dành cho nhân viên và quản lý.</p>
  <?php if ($loi): ?><p class="loi"><?= h($loi) ?></p><?php endif ?>
  <label>Tên đăng nhập <input type="text" name="ten" required></label>
  <label>Mật khẩu <input type="password" name="mat_khau" required></label>
  <button class="to">Đăng nhập</button>
</form>
<?php require '../cuoi.php' ?>
