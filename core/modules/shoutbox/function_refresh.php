<?php
if (!defined('ACMS')) {
    header("Location: ../../../");
    exit;
}

class shoutbox
{
    public array $get = [];
    public int $prev = 1;
    public int $next = 2;

    public function __construct()
    {
        global $db, $db_data;

        $config_limit = 5;
        $localConfig = __DIR__ . "/config.php";
        $parentConfig = dirname(__DIR__) . "/config.php";

        if (file_exists($localConfig)) {
            include $localConfig;
        } elseif (file_exists($parentConfig)) {
            include $parentConfig;
        }

        $limit = max(1, (int)($config_limit ?? 5));

        $p = isset($_GET['p']) ? (int)$_GET['p'] : 1;
        if ($p <= 0) {
            $p = 1;
        }

        $page = ($p >= 2) ? $p : 0;
        $start = $page ? (($page - 1) * $limit) : 0;

        $prev = $p - 1;
        $next = $p + 1;

        $this->prev = ($prev <= 0) ? 1 : $prev;
        $this->next = ($next <= 0) ? 2 : $next;

        $sql = $db->query("SELECT id, author, body, date FROM {$db_data}.shouts ORDER BY id DESC LIMIT {$start}, {$limit}");
        while ($row = $db->get($sql)) {
            if (isset($row['body'])) {
                $row['body'] = str_replace(["\r\n", "\r", "\n"], "<br />", bbcode($row['body']));
            }
            $this->get[] = $row;
        }
    }
}
