<?php
$chi_quan_ly = true;
require 'kiemtra.php';
// Mọi số liệu chỉ tính các đơn đã hoàn thành
$t = $pdo->query("SELECT COUNT(*) AS don, COALESCE(SUM(tong_tien), 0) AS tien, COALESCE(SUM(IF(ngay_dat >= CURDATE(), tong_tien, 0)), 0) AS tien_nay,
    COALESCE(SUM(ngay_dat >= CURDATE()), 0) AS don_nay FROM don_hang WHERE trang_thai = 'xong'")->fetch();
$so_ly = $pdo->query("SELECT COALESCE(SUM(ct.so_luong), 0) FROM chi_tiet_don ct JOIN don_hang dh ON dh.ma_dh = ct.ma_dh WHERE dh.trang_thai = 'xong'")->fetchColumn();
$theo_ngay = $pdo->query("SELECT DATE(ngay_dat), SUM(tong_tien) FROM don_hang WHERE trang_thai = 'xong' AND ngay_dat >= CURDATE() - INTERVAL 6 DAY
    GROUP BY DATE(ngay_dat)")->fetchAll(PDO::FETCH_KEY_PAIR);
$tu = "FROM chi_tiet_don ct JOIN don_hang dh ON dh.ma_dh = ct.ma_dh JOIN san_pham sp ON sp.ma_sp = ct.ma_sp JOIN danh_muc dm ON dm.ma_dm = sp.ma_dm WHERE dh.trang_thai = 'xong'";
$ban_chay = $pdo->query("SELECT sp.ten_sp, sp.hinh_anh, SUM(ct.so_luong) AS ly, SUM(ct.so_luong * ct.don_gia) AS tien $tu
    GROUP BY sp.ma_sp, sp.ten_sp, sp.hinh_anh ORDER BY ly DESC, tien DESC LIMIT 5")->fetchAll();
$theo_dm = $pdo->query("SELECT dm.ten_dm, SUM(ct.so_luong * ct.don_gia) AS tien $tu GROUP BY dm.ma_dm, dm.ten_dm ORDER BY tien DESC")->fetchAll();
$ngay = [];
for ($i = 6; $i >= 0; $i--) $ngay[date('Y-m-d', strtotime("-$i day"))] = 0;
foreach ($theo_ngay as $k => $v) if (isset($ngay[$k])) $ngay[$k] = (int)$v;
$max = max(1, max($ngay));
$THU = ['CN', 'Thứ 2', 'Thứ 3', 'Thứ 4', 'Thứ 5', 'Thứ 6', 'Thứ 7'];
$tieu_de = 'Thống kê';
require '../dau.php';
?>
<h1>Thống kê</h1>
<p class="mo">Chỉ tính các đơn đã hoàn thành.</p>
<div class="o-so">
  <div>Doanh thu hôm nay<strong><?= tien($t['tien_nay']) ?></strong><small><?= $t['don_nay'] ?> đơn</small></div>
  <div>Tổng doanh thu<strong><?= tien($t['tien']) ?></strong><small><?= $t['don'] ?> đơn</small></div>
  <div>Trung bình mỗi đơn<strong><?= tien($t['don'] ? round($t['tien'] / $t['don']) : 0) ?></strong><small>trên mọi đơn</small></div>
  <div>Số ly đã bán<strong><?= $so_ly ?></strong><small>gồm mọi kích cỡ</small></div>
</div>
<div class="hai-cot deu">
  <section class="o"><h3>Doanh thu 7 ngày gần nhất</h3><div class="cot-dung">
    <?php foreach ($ngay as $k => $v): ?><div><small><?= $v ? tien($v) : '' ?></small><i style="height:<?= max(3, round($v / $max * 150)) ?>px"></i><span><?= $k === date('Y-m-d') ? 'Nay' : $THU[date('w', strtotime($k))] ?></span></div><?php endforeach ?>
  </div></section>
  <section class="o"><h3>Món bán chạy</h3>
    <?php foreach ($ban_chay as $b): ?><div class="mon"><img src="../images/<?= h($b['hinh_anh']) ?>" alt=""><div class="rong"><p><b><?= h($b['ten_sp']) ?></b><small><?= $b['ly'] ?> ly · <?= tien($b['tien']) ?></small></p><i class="thanh"><i style="width:<?= round($b['ly'] / $ban_chay[0]['ly'] * 100) ?>%"></i></i></div></div><?php endforeach ?>
    <?php if (!$ban_chay): ?><p class="mo">Chưa có đơn hoàn thành.</p><?php endif ?></section>
  <section class="o"><h3>Doanh thu theo danh mục</h3>
    <?php foreach ($theo_dm as $b): ?><div class="rong dm"><p><b><?= h($b['ten_dm']) ?></b><small><?= tien($b['tien']) ?> · <?= round($b['tien'] / $t['tien'] * 100) ?>%</small></p><i class="thanh"><i style="width:<?= round($b['tien'] / $theo_dm[0]['tien'] * 100) ?>%"></i></i></div><?php endforeach ?>
    <?php if (!$theo_dm): ?><p class="mo">Chưa có đơn hoàn thành.</p><?php endif ?></section>
</div>
<?php require '../cuoi.php' ?>
