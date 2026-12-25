<?php
$chi_quan_ly = true;
require 'kiemtra.php';
$anh = array_values(array_filter(array_map('basename', glob('../images/*')), fn($f) => preg_match('/\.(svg|jpe?g|png|webp)$/i', $f)));
$loi = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    kiem_tra_form();
    if (isset($_POST['doi_ban'])) {
        $pdo->prepare("UPDATE san_pham SET con_ban = 1 - con_ban WHERE ma_sp = ?")->execute([(int)$_POST['doi_ban']]);
    } elseif (isset($_POST['ten_dm'])) {
        $ten = trim($_POST['ten_dm']);
        if ($ten === '' || mb_strlen($ten) > 50) $loi = 'Tên danh mục không hợp lệ.';
        else $pdo->prepare("INSERT INTO danh_muc (ten_dm) VALUES (?)")->execute([$ten]);
    } elseif (isset($_POST['xoa_dm'])) {
        $q = $pdo->prepare("SELECT COUNT(*) FROM san_pham WHERE ma_dm = ?");
        $q->execute([(int)$_POST['xoa_dm']]);
        if ($q->fetchColumn()) $loi = 'Danh mục đang có món nên không xóa được.';
        else $pdo->prepare("DELETE FROM danh_muc WHERE ma_dm = ?")->execute([(int)$_POST['xoa_dm']]);
    } else {
        $ten = trim($_POST['ten_sp'] ?? '');
        $m = (int)($_POST['gia_m'] ?? 0); $l = (int)($_POST['gia_l'] ?? 0);
        if ($ten === '' || mb_strlen($ten) > 100) $loi = 'Tên món không hợp lệ.';
        elseif ($m <= 0 || $l < $m) $loi = 'Giá phải lớn hơn 0 và giá cỡ L không nhỏ hơn cỡ M.';
        elseif (!in_array($_POST['hinh_anh'] ?? '', $anh, true)) $loi = 'Hình ảnh không hợp lệ.';
        else {
            $ts = [(int)$_POST['ma_dm'], $ten, mb_substr(trim($_POST['mo_ta'] ?? ''), 0, 255), $m, $l, $_POST['hinh_anh']];
            if ($id = (int)$_POST['ma_sp']) {
                $ts[] = $id;
                $pdo->prepare("UPDATE san_pham SET ma_dm=?, ten_sp=?, mo_ta=?, gia_m=?, gia_l=?, hinh_anh=? WHERE ma_sp=?")->execute($ts);
            } else {
                $pdo->prepare("INSERT INTO san_pham (ma_dm, ten_sp, mo_ta, gia_m, gia_l, hinh_anh) VALUES (?,?,?,?,?,?)")->execute($ts);
            }
        }
    }
    if (!$loi) { header('Location: thucdon.php'); exit; }
}
$dm = $pdo->query("SELECT * FROM danh_muc ORDER BY ma_dm")->fetchAll();
$ds = $pdo->query("SELECT sp.*, dm.ten_dm FROM san_pham sp JOIN danh_muc dm ON dm.ma_dm = sp.ma_dm ORDER BY sp.ma_dm, sp.ma_sp")->fetchAll();
// Hộp thêm hoặc sửa món
$sua = null;
if (isset($_GET['them'])) $sua = ['ma_sp' => 0, 'ma_dm' => 1, 'ten_sp' => '', 'mo_ta' => '', 'gia_m' => '', 'gia_l' => '', 'hinh_anh' => ''];
if (isset($_GET['sua'])) foreach ($ds as $s) if ($s['ma_sp'] == $_GET['sua']) $sua = $s;
if ($loi && $sua) $sua = array_merge($sua, array_intersect_key($_POST, $sua));
$tieu_de = 'Thực đơn';
require '../dau.php';
?>
<div class="dong-dau"><div><h1>Thực đơn</h1><p class="mo">Thêm, sửa, ẩn món đang bán.</p></div><a class="to" href="?them=1">+ Thêm món</a></div>
<?php if ($loi && !$sua): ?><p class="loi"><?= h($loi) ?></p><?php endif ?>
<form method="post" class="loc"><?= o_ma_form() ?>
  <?php foreach ($dm as $d): ?><span class="chip"><?= h($d['ten_dm']) ?> <button name="xoa_dm" value="<?= $d['ma_dm'] ?>" aria-label="Xóa danh mục <?= h($d['ten_dm']) ?>">×</button></span> <?php endforeach ?>
</form>
<form method="post" class="hang"><?= o_ma_form() ?><input type="text" name="ten_dm" maxlength="50" required placeholder="Tên danh mục mới"><button class="to phu">+ Danh mục</button></form>
<div class="bang"><table>
  <tr><th></th><th>Món</th><th>Danh mục</th><th>Giá M</th><th>Giá L</th><th>Đang bán</th><th></th></tr>
  <?php foreach ($ds as $s): ?>
  <tr><td><img src="../images/<?= h($s['hinh_anh']) ?>" alt=""></td><td><b><?= h($s['ten_sp']) ?></b><small><?= h($s['mo_ta']) ?></small></td><td><?= h($s['ten_dm']) ?></td>
    <td><?= tien($s['gia_m']) ?></td><td><?= tien($s['gia_l']) ?></td>
    <td><form method="post"><?= o_ma_form() ?><button name="doi_ban" value="<?= $s['ma_sp'] ?>" class="gat <?= $s['con_ban'] ? 'bat' : '' ?>" aria-label="<?= $s['con_ban'] ? 'Đang bán, bấm để ẩn' : 'Đang ẩn, bấm để bán lại' ?>"></button></form></td>
    <td><a class="chu" href="?sua=<?= $s['ma_sp'] ?>">Sửa</a></td></tr>
  <?php endforeach ?>
</table></div>
<?php if ($sua): ?>
<div class="nen-mo"><form method="post" class="hop">
  <?= o_ma_form() ?><input type="hidden" name="ma_sp" value="<?= h($sua['ma_sp']) ?>">
  <div class="dong-dau"><h2><?= $sua['ma_sp'] ? 'Sửa món' : 'Thêm món' ?></h2><a class="chu" href="thucdon.php">Đóng</a></div>
  <?php if ($loi): ?><p class="loi"><?= h($loi) ?></p><?php endif ?>
  <label>Tên món <input type="text" name="ten_sp" maxlength="100" required value="<?= h($sua['ten_sp']) ?>"></label>
  <label>Mô tả <input type="text" name="mo_ta" maxlength="255" value="<?= h($sua['mo_ta']) ?>"></label>
  <div class="hai-o deu"><label>Giá cỡ M <input type="number" name="gia_m" min="1000" step="1000" required value="<?= h($sua['gia_m']) ?>"></label>
  <label>Giá cỡ L <input type="number" name="gia_l" min="1000" step="1000" required value="<?= h($sua['gia_l']) ?>"></label></div>
  <div class="hai-o deu"><label>Danh mục <select name="ma_dm"><?php foreach ($dm as $d): ?><option value="<?= $d['ma_dm'] ?>" <?= $d['ma_dm'] == $sua['ma_dm'] ? 'selected' : '' ?>><?= h($d['ten_dm']) ?></option><?php endforeach ?></select></label>
  <label>Hình ảnh <select name="hinh_anh"><?php foreach ($anh as $a): ?><option <?= $a === $sua['hinh_anh'] ? 'selected' : '' ?>><?= h($a) ?></option><?php endforeach ?></select></label></div>
  <button class="to">Lưu món</button>
</form></div>
<?php endif ?>
<?php require '../cuoi.php' ?>
