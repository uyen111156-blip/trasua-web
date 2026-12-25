<?php
require '../config.php';
unset($_SESSION['tk'], $_SESSION['gio'], $_SESSION['nhap']);
header('Location: dangnhap.php');
