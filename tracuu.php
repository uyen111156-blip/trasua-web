<?php
require 'config.php';
$don = null; $loi = '';
$moi = isset($_GET['moi']) && isset($_SESSION['don_moi']);
if ($moi) [$ma, $dt] = $_SESSION['don_moi'];
elseif ($_SERVER['REQUEST_METHOD'] === 'POST') { kiem_tra_form(); $ma = (int)($_POST['ma_dh'] ?? 0); $dt = trim($_POST['dien_thoai'] ?? ''); }
if (isset($ma)) {
    // Phải đúng cả mã đơn và số điện thoại; đơn tại quầy không có số điện thoại nên không tra cứu được
    $q = $pdo->prepare("SELECT * FROM don_hang WHERE ma_dh = ? AND dien_thoai = ? AND dien_thoai <> ''");
    $q->execute([$ma, $dt]);
    $don = $q->fetch();
    if (!$don) $loi = 'Không tìm thấy đơn hàng.';
}
$tieu_de = 'Tra cứu đơn';
require 'dau.php';
?>
<div class="vua">
<h1>Tra cứu đơn</h1>
<p class="mo">Nhập mã đơn và số điện thoại đã đặt.</p>
<?php if ($moi && $don): ?><p class="ok">Đặt hàng thành công. Mã đơn của bạn là <b><?= $don['ma_dh'] ?></b>.</p><?php endif ?>
<?php if ($loi): ?><p class="loi"><?= h($loi) ?></p><?php endif ?>
<form method="post" action="tracuu.php" class="hang">
  <?= o_ma_form() ?>
  <input type="number" name="ma_dh" placeholder="Mã đơn" required value="<?= h($ma ?? '') ?>">
  <input type="tel" name="dien_thoai" placeholder="Số điện thoại" required value="<?= h($dt ?? '') ?>">
  <button class="to">Xem đơn</button>
</form>
<?php if ($don): ?>
<article class="phieu <?= $don['trang_thai'] ?>">
  <div class="dong-dau"><div><b>#<?= $don['ma_dh'] ?> · <?= h($don['ten_khach']) ?></b><small><?= date('H:i · d/m/Y', strtotime($don['ngay_dat'])) ?></small></div><span class="nhan"><?= $TRANG_THAI[$don['trang_thai']] ?></span></div>
  <?php foreach (lay_chi_tiet($pdo, $don['ma_dh']) as $m): ?>
  <div class="mon"><img src="images/<?= h($m['hinh_anh']) ?>" alt=""><div><?= $m['so_luong'] ?> × <?= h($m['ten_sp']) ?> (<?= $m['kich_co'] ?>)<small>Đá <?= $m['muc_da'] ?>%, đường <?= $m['muc_duong'] ?>%<?= $m['topping'] ? ', ' . h($m['topping']) : '' ?></small></div><span><?= tien($m['don_gia'] * $m['so_luong']) ?></span></div>
  <?php endforeach ?>
  <p class="ghi">Giao đến: <?= h($don['dia_chi']) ?></p>
  <div class="tong"><span>Tổng cộng</span><strong><?= tien($don['tong_tien']) ?></strong></div>
</article>
<?php endif ?>
</div>
<?php require 'cuoi.php' ?>
