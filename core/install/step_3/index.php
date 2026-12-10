<?php
if (!defined('ACMS')) {
    header("Location: ../../../");
    exit;
}

class step_3
{
    public $sid = '';

    public function __construct()
    {
        if (isset($_POST['save3'])) {
            $pthost = $_POST['pthost'] ?? '';
            $mshost = $_POST['mshost'] ?? '';
            $msuser = $_POST['msuser'] ?? '';
            $mspass = $_POST['mspass'] ?? '';

            $cmsdb = $_POST['cmsdb'] ?? '';
            $accdb = $_POST['accdb'] ?? '';

            $rahost = $_POST['rahost'] ?? '';
            $rauser = $_POST['rauser'] ?? '';
            $rapass = $_POST['rapass'] ?? '';

            $pemail = $_POST['pemail'] ?? '';
            $pcur   = (int)($_POST['pcur'] ?? 1);

            $rname  = $_POST['rname'] ?? '';
            $rtype  = $_POST['rtype'] ?? '';
            $rcdb   = $_POST['rcdb'] ?? '';
            $rport  = (int)($_POST['rport'] ?? 8085);
            $raport = (int)($_POST['raport'] ?? 7878);

            mysqli_report(MYSQLI_REPORT_OFF);
            $connect = @new mysqli($mshost, $msuser, $mspass);

            // Sigurno escapiranje znakova za upis u config.php
            $e_pthost = addcslashes($pthost, '"\\$');
            $e_mshost = addcslashes($mshost, '"\\$');
            $e_msuser = addcslashes($msuser, '"\\$');
            $e_mspass = addcslashes($mspass, '"\\$');
            $e_cmsdb  = addcslashes($cmsdb, '"\\$');
            $e_accdb  = addcslashes($accdb, '"\\$');
            $e_pemail = addcslashes($pemail, '"\\$');
            $e_rahost = addcslashes($rahost, '"\\$');
            $e_rauser = addcslashes($rauser, '"\\$');
            $e_rapass = addcslashes($rapass, '"\\$');

            $config_file = "./core/config/config.php";
            $copen = fopen($config_file, 'w');

            if ($copen) {
                $config = '<?php
if(!defined(\'ACMS\')){ header("Location: ../../"); exit; }

//- Site Settings
  $debug = 0; #- Debug Mode Enabled? (0 = No | 1 = Yes)

//- Database Connection Info
  $port_host = "' . $e_pthost . '"; #- Domain without http:// or IP Address
  $db_host = "' . $e_mshost . '"; #- Database Host
  $db_user = "' . $e_msuser . '"; #- Database User
  $db_pass = "' . $e_mspass . '"; #- Database Pass
  $db_data = "' . $e_cmsdb . '"; #- Database DB
  $db_acc = "' . $e_accdb . '"; #- Account Database
  
//- Paypal Settings |:| Do Not Edit
  $palurl = array(
  "1" => "www.paypal.com",
  "2" => "www.sandbox.paypal.com",
  );
  
  $palcur = array(
  "1" => "USD",
  "2" => "EURO",
  "3" => "Other Currency Here",
  );
  
//- Paypal Manual Edit For Security
  $palmail = "' . $e_pemail . '";
  $palurl = $palurl[1]; // 1 = Paypal, 2 = SandBox
  $palcur = $palcur[' . $pcur . '] ?? "USD"; // 1 = USD, 2 = EURO, 3 = Other
  
//- RA/Telnet Settings - Manual Edit
  $ra_host = "' . $e_rahost . '"; #- World Server Host
  $ra_user = "' . $e_rauser . '"; #- Account Username (Access = 4)
  $ra_pass = "' . $e_rapass . '"; #- Account Password (Access = 4)
?>';

                fwrite($copen, $config);
                fclose($copen);
            }

            if (!$connect->connect_errno) {
                $s_accdb  = $connect->real_escape_string($accdb);
                $s_cmsdb  = $connect->real_escape_string($cmsdb);
                $s_rauser = $connect->real_escape_string($rauser);

                $connect->query("UPDATE `{$s_accdb}`.account SET rank='0', isactive='1'");

                $sqli = $connect->query("SELECT id, username, staff_id FROM `{$s_accdb}`.account WHERE username='{$s_rauser}'");
                $numi = ($sqli instanceof mysqli_result) ? $sqli->num_rows : 0;
                $get  = ($sqli instanceof mysqli_result) ? $sqli->fetch_assoc() : null;

                $sid = random_int(10000, 90000);
                $this->sid = $sid;

                if ($numi === 1 && $get) {
                    $id = (int)$get['id'];
                    $connect->query("INSERT INTO `{$s_accdb}`.account_access (id, gmlevel, RealmID) VALUES ('{$id}', '4', '-1')");
                    $connect->query("UPDATE `{$s_accdb}`.account SET rank='2', staff_id='{$sid}' WHERE id='{$id}'");
                } else {
                    $sha1 = function_exists('encrypt')
                        ? encrypt($rauser, $rapass)
                        : strtoupper(sha1(strtoupper($rauser) . ":" . strtoupper($rapass)));

                    $connect->query("INSERT INTO `{$s_accdb}`.account (username, sha_pass_hash, rank, staff_id, isactive) VALUES ('{$s_rauser}', '{$sha1}', '2', '{$sid}', '1')");
                    $sqll = $connect->query("SELECT id, username FROM `{$s_accdb}`.account WHERE username='{$s_rauser}'");
                    $getl = ($sqll instanceof mysqli_result) ? $sqll->fetch_assoc() : null;

                    if ($getl) {
                        $id1 = (int)$getl['id'];
                        $connect->query("INSERT INTO `{$s_accdb}`.account_access (id, gmlevel, RealmID) VALUES ('{$id1}', '4', '-1')");
                    }
                }

                $s_rname = $connect->real_escape_string($rname);
                $s_rtype = $connect->real_escape_string($rtype);
                $s_rcdb  = $connect->real_escape_string($rcdb);

                $connect->query("INSERT INTO `{$s_cmsdb}`.realms (rname, type, oid, char_db, port, ra_port) VALUES ('{$s_rname}', '{$s_rtype}', '1', '{$s_rcdb}', '{$rport}', '{$raport}')");
            }
        }
    }
}

$step_3_obj = new step_3();

$step_3 = [
    "staff_id" => $step_3_obj->sid,
];

return $step_3;
