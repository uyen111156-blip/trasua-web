<?php
require 'kiemtra.php';
$tt = $_GET['tt'] ?? '';
if (!isset($TRANG_THAI[$tt])) $tt = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    kiem_tra_form();
    $q = $pdo->prepare("SELECT * FROM don_hang WHERE ma_dh = ?");
    $q->execute([(int)$_POST['ma_dh']]);
    $don = $q->fetch();
    $moi = $_POST['moi'] ?? '';
    if ($don && in_array($moi, buoc_tiep($don), true)) {
        // điều kiện trang_thai = cũ tránh hai nhân viên cập nhật cùng lúc
        $pdo->prepare("UPDATE don_hang SET trang_thai = ?, ma_tk = ? WHERE ma_dh = ? AND trang_thai = ?")
            ->execute([$moi, $tk['ma_tk'], $don['ma_dh'], $don['trang_thai']]);
    }
    header('Location: donhang.php' . ($tt ? "?tt=$tt" : ''));
    exit;
}
$dem = $pdo->query("SELECT trang_thai, COUNT(*) FROM don_hang GROUP BY trang_thai")->fetchAll(PDO::FETCH_KEY_PAIR);
$q = $pdo->prepare("SELECT * FROM don_hang" . ($tt ? " WHERE trang_thai = ?" : "") . " ORDER BY ma_dh DESC LIMIT 60");
$q->execute($tt ? [$tt] : []);
$ds = $q->fetchAll();
$NUT = ['pha' => 'Bắt đầu pha', 'giao' => 'Giao hàng', 'xong' => 'Hoàn thành', 'huy' => 'Hủy'];
$tieu_de = 'Đơn hàng';
$tu_tai_lai = true;
require '../dau.php';
?>
<h1>Đơn hàng</h1>
<p class="mo">Trang tự tải lại sau mỗi 30 giây để hiện đơn mới.</p>
<?php if (isset($_GET['moi'])): ?><p class="ok">Đã tạo đơn #<?= (int)$_GET['moi'] ?>.</p><?php endif ?>
<p class="loc"><a href="donhang.php" class="<?= $tt ? '' : 'chon' ?>">Tất cả <small><?= array_sum($dem) ?></small></a>
<?php foreach ($TRANG_THAI as $k => $v): ?><a href="?tt=<?= $k ?>" class="<?= $tt === $k ? 'chon' : '' ?>"><?= $v ?> <small><?= $dem[$k] ?? 0 ?></small></a>
<?php endforeach ?></p>
<?php if (!$ds): ?><p class="mo">Chưa có đơn hàng.</p><?php endif ?>
<div class="luoi ba">
<?php foreach ($ds as $d):
    $dau = array_filter(['#' . $d['ma_dh'], $d['ban'] !== '' ? 'Bàn ' . $d['ban'] : '', $d['ten_khach']]); ?>
<article class="phieu <?= $d['trang_thai'] ?>">
  <div class="dong-dau"><div><b><?= h(implode(' · ', $dau)) ?></b><small><?= date('H:i · d/m/Y', strtotime($d['ngay_dat'])) ?> · <?= $d['loai'] === 'quay' ? 'Tại quầy' : 'Giao hàng' ?></small></div><span class="nhan"><?= $TRANG_THAI[$d['trang_thai']] ?></span></div>
  <?php foreach (lay_chi_tiet($pdo, $d['ma_dh']) as $m): ?>
  <div class="mon"><img src="../images/<?= h($m['hinh_anh']) ?>" alt=""><div><?= $m['so_luong'] ?> × <?= h($m['ten_sp']) ?> (<?= $m['kich_co'] ?>)<small>Đá <?= $m['muc_da'] ?>%, đường <?= $m['muc_duong'] ?>%<?= $m['topping'] ? ', ' . h($m['topping']) : '' ?></small></div><span><?= tien($m['don_gia'] * $m['so_luong']) ?></span></div>
  <?php endforeach ?>
  <?php if ($d['loai'] === 'giao'): ?><p class="ghi"><?= h($d['dien_thoai']) ?><br><?= h($d['dia_chi']) ?></p><?php endif ?>
  <?php if ($d['ghi_chu'] !== ''): ?><p class="ghi"><b>Ghi chú:</b> <?= h($d['ghi_chu']) ?></p><?php endif ?>
  <form method="post" class="tong"><?= o_ma_form() ?><input type="hidden" name="ma_dh" value="<?= $d['ma_dh'] ?>"><strong><?= tien($d['tong_tien']) ?></strong>
    <span><?php foreach (buoc_tiep($d) as $b): ?><button name="moi" value="<?= $b ?>" class="nho-<?= $b ?>"><?= $NUT[$b] ?></button> <?php endforeach ?></span></form>
</article>
<?php endforeach ?>
</div>
<?php require '../cuoi.php' ?>
