<?php
require 'kiemtra.php';
$tb = ''; $loi = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    kiem_tra_form();
    $q = $pdo->prepare("SELECT mat_khau FROM tai_khoan WHERE ma_tk = ?");
    $q->execute([$tk['ma_tk']]);
    if (!password_verify($_POST['cu'] ?? '', $q->fetchColumn())) $loi = 'Mật khẩu hiện tại không đúng.';
    elseif (strlen($_POST['moi'] ?? '') < 8) $loi = 'Mật khẩu mới phải có ít nhất 8 ký tự.';
    elseif ($_POST['moi'] !== ($_POST['lai'] ?? '')) $loi = 'Hai lần nhập mật khẩu mới không khớp.';
    else {
        $pdo->prepare("UPDATE tai_khoan SET mat_khau = ? WHERE ma_tk = ?")
            ->execute([password_hash($_POST['moi'], PASSWORD_DEFAULT), $tk['ma_tk']]);
        $tb = 'Đã đổi mật khẩu.';
    }
}
$tieu_de = 'Đổi mật khẩu';
require '../dau.php';
?>
<form method="post" class="don-moi hep">
  <?= o_ma_form() ?>
  <h1>Đổi mật khẩu</h1>
  <?php if ($loi): ?><p class="loi"><?= h($loi) ?></p><?php endif ?>
  <?php if ($tb): ?><p class="ok"><?= h($tb) ?></p><?php endif ?>
  <label>Mật khẩu hiện tại <input type="password" name="cu" required></label>
  <label>Mật khẩu mới <input type="password" name="moi" minlength="8" required></label>
  <label>Nhập lại mật khẩu mới <input type="password" name="lai" minlength="8" required></label>
  <button class="to">Lưu</button>
</form>
<?php require '../cuoi.php' ?>
