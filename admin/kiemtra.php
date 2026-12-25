<?php
// Các trang quản trị gọi tệp này để bắt buộc đăng nhập
require '../config.php';
$goc = '../';
if (empty($_SESSION['tk'])) { header('Location: dangnhap.php'); exit; }
$tk = $_SESSION['tk'];
if (!empty($chi_quan_ly) && $tk['vai_tro'] !== 'quanly') { http_response_code(403); exit('Bạn không có quyền xem trang này.'); }
