<?php
// Phần đầu trang dùng chung. $goc là đường dẫn về thư mục gốc ('' hoặc '../')
$goc = $goc ?? '';
$tk = $_SESSION['tk'] ?? null;
$trang = basename($_SERVER['SCRIPT_NAME']);
function muc($href, $ten, $icon, $chon, $so = 0) {
    $hinh = [
        'ban'  => '<path d="M6 8h12l1 12H5zM9 8a3 3 0 0 1 6 0"/>',
        'don'  => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2zM9 8h6M9 12h6"/>',
        'menu' => '<path d="M5 5h14v16H5zM9 3h6v4H9zM9 12h6M9 16h6"/>',
        'tke'  => '<path d="M4 4v16h16M9 16v-5M13 16V7M17 16v-3"/>',
        'tim'  => '<circle cx="11" cy="11" r="6"/><path d="M16 16l4 4"/>',
    ];
    echo '<a href="' . $href . '" class="' . ($chon ? 'chon' : '') . '"><svg viewBox="0 0 24 24">' . $hinh[$icon] . '</svg><span>' . $ten . '</span>'
       . ($so ? '<i>' . $so . '</i>' : '') . '</a>';
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php if (!empty($tu_tai_lai)): ?><meta http-equiv="refresh" content="30"><?php endif ?>
<title><?= h($tieu_de) ?> - LePhare</title>
<link rel="stylesheet" href="<?= $goc ?>css/style.css">
</head>
<body>
<header>
  <div class="khung">
    <a class="quan" href="<?= $goc ?>index.php">
      <svg viewBox="0 0 40 40"><rect width="40" height="40" rx="10" fill="#a4662f"/><path d="M17 15h6l2 16H15zM16 11h8v4h-8zM17 11l3-4 3 4M13 31h14M16 21h8M15.500 26h9" fill="none" stroke="#fff" stroke-width="1.800" stroke-linejoin="round" stroke-linecap="round"/><path d="M12 13l-5-2M12 13l-5 2M28 13l5-2M28 13l5 2" stroke="#ffe2b8" stroke-width="1.600" stroke-linecap="round"/></svg>
      <span><b>LePhare</b><small>Quán trà sữa trên nền tảng đám mây</small></span>
    </a>
    <div class="phu-tro">
      <?php if ($tk): ?><a href="<?= $goc ?>admin/matkhau.php">Đổi mật khẩu</a> <a href="<?= $goc ?>admin/dangxuat.php">Đăng xuất (<?= h($tk['ten_dang_nhap']) ?>)</a>
      <?php else: ?><a href="<?= $goc ?>admin/dangnhap.php">Nhân viên</a><?php endif ?>
    </div>
    <nav>
      <?php
      if ($tk) {
          $cho = $pdo->query("SELECT COUNT(*) FROM don_hang WHERE trang_thai IN ('cho', 'pha')")->fetchColumn();
          muc($goc . 'index.php', 'Bán hàng', 'ban', $trang === 'index.php');
          muc($goc . 'admin/donhang.php', 'Đơn hàng', 'don', $trang === 'donhang.php', $cho);
          if ($tk['vai_tro'] === 'quanly') {
              muc($goc . 'admin/thucdon.php', 'Thực đơn', 'menu', $trang === 'thucdon.php');
              muc($goc . 'admin/thongke.php', 'Thống kê', 'tke', $trang === 'thongke.php');
          }
      } else {
          muc($goc . 'index.php', 'Đặt hàng', 'ban', $trang === 'index.php');
          muc($goc . 'tracuu.php', 'Tra cứu đơn', 'tim', $trang === 'tracuu.php');
      }
      ?>
    </nav>
  </div>
</header>
<main>
