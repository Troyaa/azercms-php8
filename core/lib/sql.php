<?php
if (!defined('ACMS')) {
    header("Location: ../../");
    exit;
}

class DB
{
    public function query(string $string)
    {
        global $debug, $connect;

        if (!$connect instanceof mysqli) {
            die("Database connection is not established.");
        }

        $sql = $connect->query($string);
        if ($sql !== false) {
            return $sql;
        } else {
            if (empty($debug) || $debug == 0) {
                die("Mysql Query Error: Oops, something went wrong. (Enable debug mode for an error list).");
            } else {
                die("Mysql Query Error: " . htmlspecialchars($connect->error));
            }
        }
    }

    public function get($result): ?array
    {
        if (!$result instanceof mysqli_result) {
            return null;
        }

        $row = $result->fetch_assoc();
        return $row ?: null;
    }

    public function num($result): int
    {
        if (!$result instanceof mysqli_result) {
            return 0;
        }

        return (int) $result->num_rows;
    }

    public function escape(string $string): string
    {
        global $connect;

        if ($connect instanceof mysqli) {
            return $connect->real_escape_string($string);
        }

        return addslashes($string);
    }
}

$db = new DB();
