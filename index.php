<?php
// Trang bán hàng. Khách đặt giao hàng; nhân viên đã đăng nhập thì tạo đơn tại quầy.
require 'config.php';
require 'tinhgio.php';
$tk = $_SESSION['tk'] ?? null;
$dm = (int)($_GET['dm'] ?? 0);
$tim = trim($_GET['tim'] ?? '');
$loc = http_build_query(array_filter(['dm' => $dm, 'tim' => $tim]));   // giữ bộ lọc khi chuyển trang
$ve = 'index.php' . ($loc ? "?$loc" : '');
$topping = $pdo->query("SELECT * FROM topping WHERE con_ban = 1")->fetchAll();

// Món đang được chọn (mở hộp tùy chọn)
$mon = null;
if (isset($_GET['chon'])) {
    $q = $pdo->prepare("SELECT * FROM san_pham WHERE ma_sp = ? AND con_ban = 1");
    $q->execute([(int)$_GET['chon']]);
    $mon = $q->fetch();
}

$loi = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    kiem_tra_form();
    $lenh = explode(':', $_POST['lenh'] ?? '');
    $i = (int)($lenh[1] ?? -1);
    // Giữ lại thông tin khách đã gõ khi bấm + hoặc -
    foreach (['ten_khach', 'dien_thoai', 'dia_chi', 'ban', 'ghi_chu'] as $o)
        if (isset($_POST[$o])) $_SESSION['nhap'][$o] = trim($_POST[$o]);

    if ($lenh[0] === 'them' && $mon) {
        $co = ($_POST['kich_co'] ?? 'M') === 'L' ? 'L' : 'M';
        $da = in_array((int)$_POST['muc_da'], $MUC) ? (int)$_POST['muc_da'] : 100;
        $duong = in_array((int)$_POST['muc_duong'], $MUC) ? (int)$_POST['muc_duong'] : 100;
        // chỉ nhận mã topping có thật; giá luôn được tính lại từ CSDL
        $chon = array_values(array_intersect(array_column($topping, 'ma_tp'), array_map('intval', $_POST['topping'] ?? [])));
        $_SESSION['gio'][] = ['ma_sp' => $mon['ma_sp'], 'kich_co' => $co, 'muc_da' => $da, 'muc_duong' => $duong,
                              'topping' => $chon, 'so_luong' => max(1, min(20, (int)$_POST['so_luong']))];
    } elseif ($lenh[0] === 'tang' && isset($_SESSION['gio'][$i])) {
        $_SESSION['gio'][$i]['so_luong'] = min(20, $_SESSION['gio'][$i]['so_luong'] + 1);
    } elseif ($lenh[0] === 'giam' && isset($_SESSION['gio'][$i])) {
        if (--$_SESSION['gio'][$i]['so_luong'] < 1) unset($_SESSION['gio'][$i]);
    } elseif ($lenh[0] === 'xoahet') {
        $_SESSION['gio'] = [];
    } elseif ($lenh[0] === 'dat' && ($gio = tinh_gio($pdo))['mon']) {
        $n = ($_SESSION['nhap'] ?? []) + ['ten_khach' => '', 'dien_thoai' => '', 'dia_chi' => '', 'ban' => '', 'ghi_chu' => ''];
        if ($tk) { $n['dien_thoai'] = ''; $n['dia_chi'] = ''; } else $n['ban'] = '';
        if (!$tk && ($n['ten_khach'] === '' || $n['dia_chi'] === '')) $loi = 'Vui lòng nhập họ tên và địa chỉ.';
        elseif (!$tk && !preg_match('/^0\d{9}$/', $n['dien_thoai'])) $loi = 'Số điện thoại phải gồm 10 chữ số và bắt đầu bằng 0.';
        elseif (mb_strlen($n['ten_khach']) > 100 || mb_strlen($n['dia_chi']) > 255 || mb_strlen($n['ghi_chu']) > 255 || mb_strlen($n['ban']) > 10) $loi = 'Thông tin nhập quá dài.';
        else {
            // Giao dịch: lưu đủ cả đơn hoặc không lưu gì
            $pdo->beginTransaction();
            try {
                $pdo->prepare("INSERT INTO don_hang (loai, ten_khach, dien_thoai, dia_chi, ban, ghi_chu, tong_tien, ma_tk) VALUES (?,?,?,?,?,?,?,?)")
                    ->execute([$tk ? 'quay' : 'giao', $n['ten_khach'], $n['dien_thoai'], $n['dia_chi'], $n['ban'], $n['ghi_chu'], $gio['tong'], $tk['ma_tk'] ?? null]);
                $ma_dh = $pdo->lastInsertId();
                $qct = $pdo->prepare("INSERT INTO chi_tiet_don (ma_dh, ma_sp, kich_co, muc_da, muc_duong, so_luong, don_gia) VALUES (?,?,?,?,?,?,?)");
                $qtp = $pdo->prepare("INSERT INTO chi_tiet_topping (ma_ct, ma_tp, gia) VALUES (?,?,?)");
                foreach ($gio['mon'] as $m) {
                    $qct->execute([$ma_dh, $m['ma_sp'], $m['kich_co'], $m['muc_da'], $m['muc_duong'], $m['so_luong'], $m['don_gia']]);
                    $ma_ct = $pdo->lastInsertId();
                    foreach ($m['ds_topping'] as $t) $qtp->execute([$ma_ct, $t['ma_tp'], $t['gia']]);
                }
                $pdo->commit();
            } catch (PDOException $e) {
                $pdo->rollBack();
                throw $e;
            }
            $_SESSION['gio'] = [];
            $_SESSION['nhap'] = [];
            if ($tk) header('Location: admin/donhang.php?moi=' . $ma_dh);
            else {
                $_SESSION['don_moi'] = [$ma_dh, $n['dien_thoai']];
                header('Location: tracuu.php?moi=1');
            }
            exit;
        }
    }
    if (!$loi) { header('Location: ' . $ve); exit; }
}

$sql = "SELECT * FROM san_pham WHERE con_ban = 1";
$ts = [];
if ($dm) { $sql .= " AND ma_dm = ?"; $ts[] = $dm; }
if ($tim !== '') { $sql .= " AND ten_sp LIKE ?"; $ts[] = "%$tim%"; }
$q = $pdo->prepare($sql . " ORDER BY ma_dm, ma_sp");
$q->execute($ts);
$ds = $q->fetchAll();
$ds_dm = $pdo->query("SELECT dm.*, COUNT(sp.ma_sp) AS so FROM danh_muc dm LEFT JOIN san_pham sp ON sp.ma_dm = dm.ma_dm AND sp.con_ban = 1
                      GROUP BY dm.ma_dm, dm.ten_dm ORDER BY dm.ma_dm")->fetchAll();
$gio = tinh_gio($pdo);
$so_ly = array_sum(array_column($gio['mon'], 'so_luong'));
$n = $_SESSION['nhap'] ?? [];
$tieu_de = $tk ? 'Bán hàng' : 'Đặt hàng';
require 'dau.php';
?>
<div class="hai-cot">
<section>
  <h1>Hôm nay uống gì?</h1>
  <p class="mo">Chọn món để thêm vào đơn.</p>
  <form class="o-tim">
    <?php if ($dm): ?><input type="hidden" name="dm" value="<?= $dm ?>"><?php endif ?>
    <input type="search" name="tim" value="<?= h($tim) ?>" placeholder="Tìm món, bấm Enter">
  </form>
  <p class="loc">
    <a href="index.php" class="<?= $dm ? '' : 'chon' ?>">Tất cả <small><?= array_sum(array_column($ds_dm, 'so')) ?></small></a>
    <?php foreach ($ds_dm as $d): ?><a href="index.php?dm=<?= $d['ma_dm'] ?>" class="<?= $dm == $d['ma_dm'] ? 'chon' : '' ?>"><?= h($d['ten_dm']) ?> <small><?= $d['so'] ?></small></a>
    <?php endforeach ?>
  </p>
  <?php if (!$ds): ?><p class="mo">Không tìm thấy món phù hợp.</p><?php endif ?>
  <div class="luoi">
    <?php foreach ($ds as $sp): ?>
    <a class="the" href="?<?= $loc ? h($loc) . '&amp;' : '' ?>chon=<?= $sp['ma_sp'] ?>">
      <img src="images/<?= h($sp['hinh_anh']) ?>" alt="<?= h($sp['ten_sp']) ?>">
      <span class="tt-mon"><b><?= h($sp['ten_sp']) ?></b><small><?= h($sp['mo_ta']) ?></small>
      <span class="gia"><strong><?= tien($sp['gia_m']) ?></strong><em>+</em></span></span>
    </a>
    <?php endforeach ?>
  </div>
</section>

<form method="post" class="don-moi" id="don">
  <?= o_ma_form() ?>
  <div class="dong-dau"><h2>Đơn mới · <?= $so_ly ?> ly</h2><?php if ($so_ly): ?><button name="lenh" value="xoahet" class="chu" formnovalidate>Xóa hết</button><?php endif ?></div>
  <?php if ($loi): ?><p class="loi"><?= h($loi) ?></p><?php endif ?>
  <?php if (!$so_ly): ?><p class="trong">Chưa có món nào.<br>Bấm vào một món để thêm.</p><?php endif ?>
  <?php foreach ($gio['mon'] as $i => $m): ?>
  <div class="mon">
    <img src="images/<?= h($m['hinh_anh']) ?>" alt="">
    <div><b><?= h($m['ten_sp']) ?> (<?= $m['kich_co'] ?>)</b>
      <small>Đá <?= $m['muc_da'] ?>%, đường <?= $m['muc_duong'] ?>%<?= $m['ds_topping'] ? ', ' . h(implode(', ', array_column($m['ds_topping'], 'ten_tp'))) : '' ?></small>
      <span><?= tien($m['don_gia'] * $m['so_luong']) ?></span></div>
    <div class="sl"><button name="lenh" value="giam:<?= $i ?>" formnovalidate aria-label="Bớt một ly">−</button><b><?= $m['so_luong'] ?></b><button name="lenh" value="tang:<?= $i ?>" formnovalidate aria-label="Thêm một ly">+</button></div>
  </div>
  <?php endforeach ?>
  <?php if ($tk): ?>
  <div class="hai-o"><label>Tên khách <input type="text" name="ten_khach" maxlength="100" placeholder="Không bắt buộc" value="<?= h($n['ten_khach'] ?? '') ?>"></label>
  <label>Bàn <input type="text" name="ban" maxlength="10" placeholder="VD: 3" value="<?= h($n['ban'] ?? '') ?>"></label></div>
  <?php else: ?>
  <label>Họ tên <input type="text" name="ten_khach" maxlength="100" required value="<?= h($n['ten_khach'] ?? '') ?>"></label>
  <label>Số điện thoại <input type="tel" name="dien_thoai" maxlength="10" required value="<?= h($n['dien_thoai'] ?? '') ?>"></label>
  <label>Địa chỉ giao hàng <input type="text" name="dia_chi" maxlength="255" required value="<?= h($n['dia_chi'] ?? '') ?>"></label>
  <?php endif ?>
  <label>Ghi chú <input type="text" name="ghi_chu" maxlength="255" placeholder="VD: gọi trước khi giao" value="<?= h($n['ghi_chu'] ?? '') ?>"></label>
  <div class="tong"><span>Tổng cộng</span><strong><?= tien($gio['tong']) ?></strong></div>
  <button name="lenh" value="dat" class="to" <?= $so_ly ? '' : 'disabled' ?>><?= $tk ? 'Tạo đơn' : 'Đặt hàng' ?></button>
  <?php if (!$tk): ?><p class="mo giua">Thanh toán khi nhận hàng</p><?php endif ?>
</form>
</div>
<?php if ($so_ly): ?><a class="nut-don" href="#don">Xem đơn · <?= $so_ly ?> ly · <?= tien($gio['tong']) ?></a><?php endif ?>

<?php if ($mon): ?>
<div class="nen-mo">
<form method="post" class="hop">
  <?= o_ma_form() ?>
  <div class="dong-dau"><h2><?= h($mon['ten_sp']) ?></h2><a class="chu" href="<?= h($ve) ?>">Đóng</a></div>
  <p class="mo"><?= h($mon['mo_ta']) ?></p>
  <fieldset><legend>Kích cỡ</legend>
    <label class="vien"><input type="radio" name="kich_co" value="M" checked><span>M · <?= tien($mon['gia_m']) ?></span></label>
    <label class="vien"><input type="radio" name="kich_co" value="L"><span>L · <?= tien($mon['gia_l']) ?></span></label></fieldset>
  <?php foreach (['muc_da' => 'Đá', 'muc_duong' => 'Đường'] as $o => $nhan): ?>
  <fieldset><legend><?= $nhan ?></legend>
    <?php foreach ($MUC as $m): ?><label class="vien"><input type="radio" name="<?= $o ?>" value="<?= $m ?>" <?= $m === 100 ? 'checked' : '' ?>><span><?= $m ?>%</span></label>
    <?php endforeach ?></fieldset>
  <?php endforeach ?>
  <fieldset><legend>Topping</legend>
    <?php foreach ($topping as $t): ?><label class="vien"><input type="checkbox" name="topping[]" value="<?= $t['ma_tp'] ?>"><span><?= h($t['ten_tp']) ?> +<?= tien($t['gia']) ?></span></label>
    <?php endforeach ?></fieldset>
  <div class="tong"><label>Số lượng <input type="number" name="so_luong" value="1" min="1" max="20"></label>
  <button name="lenh" value="them" class="to">Thêm vào đơn</button></div>
</form>
</div>
<?php endif ?>
<?php require 'cuoi.php' ?>
