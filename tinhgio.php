<?php
// Đọc giỏ hàng trong phiên và tính tiền theo giá hiện tại trong CSDL
function tinh_gio($pdo) {
    $kq = ['mon' => [], 'tong' => 0];
    $qs = $pdo->prepare("SELECT * FROM san_pham WHERE ma_sp = ? AND con_ban = 1");
    $qt = $pdo->prepare("SELECT * FROM topping WHERE ma_tp = ? AND con_ban = 1");
    foreach ($_SESSION['gio'] ?? [] as $i => $g) {
        $qs->execute([$g['ma_sp']]);
        $sp = $qs->fetch();
        if (!$sp) { unset($_SESSION['gio'][$i]); continue; }   // món vừa ngừng bán
        $gia = $g['kich_co'] === 'L' ? $sp['gia_l'] : $sp['gia_m'];
        $tp = [];
        foreach ($g['topping'] as $ma) {
            $qt->execute([$ma]);
            if ($t = $qt->fetch()) { $tp[] = $t; $gia += $t['gia']; }
        }
        $kq['mon'][$i] = $g + ['ten_sp' => $sp['ten_sp'], 'hinh_anh' => $sp['hinh_anh'], 'ds_topping' => $tp, 'don_gia' => $gia];
        $kq['tong'] += $gia * $g['so_luong'];
    }
    return $kq;
}
