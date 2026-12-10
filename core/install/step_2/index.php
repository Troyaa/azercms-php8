<?php
if (!defined('ACMS')) {
    header("Location: ../../../");
    exit;
}

class step_2
{
    public string $host1 = '';
    public string $host2 = '';
    public string $msuser = '';
    public string $mspass = '';
    public string $db1 = '';
    public string $db2 = '';

    public function __construct()
    {
        if (isset($_POST['save2'])) {
            $this->host1  = $_POST['pthost'] ?? '';
            $this->host2  = $_POST['mshost'] ?? '';
            $this->msuser = $_POST['msuser'] ?? '';
            $this->mspass = $_POST['mspass'] ?? '';
            $this->db1    = $_POST['cmsdb'] ?? '';
            $this->db2    = $_POST['accdb'] ?? '';

            mysqli_report(MYSQLI_REPORT_OFF);
            $connect = @new mysqli($this->host2, $this->msuser, $this->mspass);

            if (!$connect->connect_errno && !empty($this->db1)) {
                $cmsdb        = $connect->real_escape_string($this->db1);
                $global_title = $connect->real_escape_string($_POST['global_title'] ?? '');
                $email_act    = (int)($_POST['email_act'] ?? 0);
                $login        = (int)($_POST['login'] ?? 1);
                $cright       = $connect->real_escape_string($_POST['cright'] ?? '');
                $realm        = $connect->real_escape_string($_POST['realm'] ?? '');
                $semail       = $connect->real_escape_string($_POST['semail'] ?? '');
                $domain       = $connect->real_escape_string($_POST['domain'] ?? '');
                $stitle       = $connect->real_escape_string($_POST['stitle'] ?? '');
                $expansion    = (int)($_POST['expansion'] ?? 2);

                $connect->query("INSERT INTO `{$cmsdb}`.global (global_title, email_activation, login, copyright, realmlist, server_email, domain, server_title, expansion) VALUES ('{$global_title}', '{$email_act}', '{$login}', '{$cright}', '{$realm}', '{$semail}', '{$domain}', '{$stitle}', '{$expansion}')");
            }
        }
    }
}

$step_2_obj = new step_2();

$step_2 = [
    "host1"  => $step_2_obj->host1,
    "host2"  => $step_2_obj->host2,
    "msuser" => $step_2_obj->msuser,
    "mspass" => $step_2_obj->mspass,
    "db1"    => $step_2_obj->db1,
    "db2"    => $step_2_obj->db2,
];

return $step_2;
