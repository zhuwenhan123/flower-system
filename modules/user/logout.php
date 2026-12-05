<?php
/**
 * 退出登录
 */
session_start();
session_destroy();
header('Location: /flower-system/index.php');
exit;
