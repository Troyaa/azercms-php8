<?php
if (!defined('ACMS')) {
    header("Location: ../../");
    exit;
}

// Session Exists?
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

#- Login Data
$login = "";

if (!empty($_COOKIE["login"])) {
    $login1 = clean($_COOKIE["login"]);

    if (!empty($login1)) {
        $safeLogin = $db->escape($login1);
        $ck1 = $db->query("SELECT username, sha_pass_hash FROM {$db_acc}.account WHERE sha_pass_hash = '{$safeLogin}'");
        $ck2 = $db->num($ck1);
        $ck3 = $db->get($ck1);

        if ($ck2 === 1 && !empty($ck3['username'])) {
            $login = $ck3['username'];
        } else {
            header("Location: ./?page=logout");
            exit;
        }
    } else {
        header("Location: ./?page=logout");
        exit;
    }
}

$admin = $_SESSION['acp'] ?? "";
