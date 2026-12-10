<?php
define("ACMS", true);

include __DIR__ . "/../../config/config.php";

mysqli_report(MYSQLI_REPORT_OFF);
$connect = new mysqli($db_host, $db_user, $db_pass);
if ($connect->connect_errno) {
    die("DB Error");
}

include __DIR__ . "/../../lib/sql.php";
include __DIR__ . "/../../lib/global.php";
include __DIR__ . "/../../parser/template.php";
include __DIR__ . "/shout_parse.php";

if (empty($data['data'])) {
    echo '<div class="shout-back">No shouts found.</div>';
} else {
    foreach ($data['data'] as $row) {
        $d = htmlspecialchars($row['date'] ?? '');
        $a = htmlspecialchars($row['author'] ?? '');
        $b = $row['body'] ?? '';
        echo "<div class=\"shout-back\">{$d} By <a href=\"?page=new_message&action=member&user={$a}\">{$a}</a>:<br/>{$b}<br/></div>";
    }
}

$p = (int)($data['prev'] ?? 1);
$n = (int)($data['next'] ?? 2);
echo "<div class=\"shout-back\"><center><a href=\"?p={$p}\">Previous</a> - <a href=\"?p={$n}\">Next</a></center></div>";
?>