<?php
if (!defined('ACMS')) {
    header("Location: ../../");
    exit;
}

function style(): ?string
{
    global $db, $db_data;

    $sql = $db->query("SELECT id, path, install, active FROM {$db_data}.acp_styles WHERE install='1' AND active='1' ORDER BY id DESC LIMIT 1");
    $get = $db->get($sql);

    return $get['path'] ?? null;
}

function page_system(): string
{
    global $db, $db_data;

    $sql = $db->query("SELECT id, path, install, active FROM {$db_data}.acp_styles WHERE install='1' AND active='1' ORDER BY id DESC LIMIT 1");
    $get = $db->get($sql);
    $acpPath = $get['path'] ?? 'v3-default';

    if (isset($_GET['page'])) {
        $page = page($_GET['page']);
        $location = "./styles/{$acpPath}/pages/{$page}.php";

        if ($page && file_exists($location) && $page !== "index") {
            return logged(file_get_contents($location));
        } else {
            $location = "./styles/{$acpPath}/pages/not_found.php";
            return file_exists($location) ? logged(file_get_contents($location)) : "Page not found.";
        }
    } else {
        $location = "./styles/{$acpPath}/pages/home.php";
        return file_exists($location) ? logged(file_get_contents($location)) : "";
    }
}

function acp_login()
{
    if (!isset($_SESSION['acp']) && isset($_POST['login'])) {
        $rawUser = clean($_POST['username'] ?? '');
        $username = $rawUser ? ucfirst($rawUser) : '';
        $password = clean($_POST['password'] ?? '');
        $sid = clean($_POST['sid'] ?? '');

        if (empty($username)) {
            return "Invalid Username.";
        }
        if (empty($password)) {
            return "Invalid Password.";
        }
        if (empty($sid)) {
            return "Invalid Staff Id.";
        }

        global $db, $db_acc, $db_data, $ip;

        $pass = encrypt($username, $password);

        date_default_timezone_set('US/Pacific');
        $date = date("l F d, Y @ g:i A");

        $sql1 = $db->query("SELECT username, rank FROM {$db_acc}.account WHERE username='{$username}'");
        $num1 = $db->num($sql1);
        $get1 = $db->get($sql1);

        if ($num1 !== 1) {
            $db->query("INSERT INTO {$db_data}.login_log (username, ip, date, status, lty) VALUES ('{$username}', '{$ip}', '{$date}', 'Failed: Invalid Account', 'ACP')");
            return "The account '{$username}', does not exists.";
        }

        $sql2 = $db->query("SELECT username, sha_pass_hash FROM {$db_acc}.account WHERE username='{$username}' AND sha_pass_hash='{$pass}'");
        if ($db->num($sql2) !== 1) {
            $db->query("INSERT INTO {$db_data}.login_log (username, ip, date, status, lty) VALUES ('{$username}', '{$ip}', '{$date}', 'Failed: Invalid Password', 'ACP')");
            return "The username & password entered, do not match.";
        }

        $sql3 = $db->query("SELECT username, staff_id FROM {$db_acc}.account WHERE username='{$username}' AND staff_id='{$sid}'");
        if ($db->num($sql3) !== 1) {
            $db->query("INSERT INTO {$db_data}.login_log (username, ip, date, status, lty) VALUES ('{$username}', '{$ip}', '{$date}', 'Failed: Invalid Staff ID', 'ACP')");
            return "The username & staff id entered, do not match.";
        }

        if ((int)($get1['rank'] ?? 0) !== 2) {
            $db->query("INSERT INTO {$db_data}.login_log (username, ip, date, status, lty) VALUES ('{$username}', '{$ip}', '{$date}', 'Failed: Access Denied', 'ACP')");
            return "The account '{$username}', was denied access.";
        }

        $db->query("INSERT INTO {$db_data}.login_log (username, ip, date, status, lty) VALUES ('{$username}', '{$ip}', '{$date}', 'Success', 'ACP')");
        $_SESSION['acp'] = $username;
        header("Location: ./");
        exit;
    }
    return null;
}

function logout(): void
{
    if (isset($_GET['page']) && $_GET['page'] === "logout") {
        session_destroy();
        header("Location: ./");
        exit;
    }
}

class login_logs
{
    public array $get = [];

    public function __construct()
    {
        global $db, $db_data;

        $sql = $db->query("SELECT id, username, ip, date, status, lty FROM {$db_data}.login_log ORDER BY id DESC LIMIT 2000");
        while ($get = $db->get($sql)) {
            $this->get[] = $get;
        }
    }
}

class vote_logs
{
    public array $get = [];

    public function __construct()
    {
        global $db, $db_data;

        $sql = $db->query("SELECT id, user, site_name, site_id, site_cost, date, timer FROM {$db_data}.vote_logs ORDER BY id DESC LIMIT 2000");
        while ($get = $db->get($sql)) {
            $this->get[] = $get;
        }
    }
}

class properties
{
    public array $get = [];
    public array $data = [];

    public function __construct()
    {
        global $db, $db_data, $db_acc;

        $sql = $db->query("SELECT global_title, email_activation, login, copyright, realmlist, server_email, domain, server_title, expansion FROM {$db_data}.global");
        while ($get = $db->get($sql)) {
            if ((int)$get['email_activation'] === 0) {
                $this->data['email_activation']  = "Disabled";
                $this->data['email_activation1'] = "Enabled";
                $this->data['ea']  = "0";
                $this->data['ea1'] = "1";
            } else {
                $this->data['email_activation']  = "Enabled";
                $this->data['email_activation1'] = "Disabled";
                $this->data['ea']  = "1";
                $this->data['ea1'] = "0";
            }

            if ((int)$get['login'] === 1) {
                $this->data['login']  = "Enabled";
                $this->data['login1'] = "Disabled";
                $this->data['log']  = "1";
                $this->data['log1'] = "0";
            } else {
                $this->data['login']  = "Disabled";
                $this->data['login1'] = "Enabled";
                $this->data['log']  = "0";
                $this->data['log1'] = "1";
            }

            if ((int)$get['expansion'] === 2) {
                $this->data['exp']  = "Wrath Of The Lich King";
                $this->data['exp1'] = "Cataclysm";
                $this->data['ex']  = "2";
                $this->data['ex1'] = "3";
                $db->query("UPDATE {$db_acc}.account SET expansion='2'");
            } else {
                $this->data['exp']  = "Cataclysm";
                $this->data['exp1'] = "Wrath Of The Lich King";
                $this->data['ex']  = "3";
                $this->data['ex1'] = "2";
                $db->query("UPDATE {$db_acc}.account SET expansion='3'");
            }

            $this->get[] = $get;
        }
    }
}

function global_update(): void
{
    global $db, $db_data;

    if (isset($_GET['page']) && $_GET['page'] === "properties" && isset($_POST['update'])) {
        $title     = strip($_POST['global_title'] ?? '');
        $email_act = (int)clean($_POST['email_act'] ?? '0');
        $login     = (int)clean($_POST['login'] ?? '1');
        $cright    = strip($_POST['cright'] ?? '');
        $realm     = strip($_POST['realm'] ?? '');
        $semail    = strip($_POST['semail'] ?? '');
        $domain    = strip($_POST['domain'] ?? '');
        $stitle    = strip($_POST['stitle'] ?? '');
        $expansion = (int)clean($_POST['expansion'] ?? '2');

        $db->query("UPDATE {$db_data}.global SET global_title='{$title}', email_activation='{$email_act}', login='{$login}', copyright='{$cright}', realmlist='{$realm}', server_email='{$semail}', domain='{$domain}', server_title='{$stitle}', expansion='{$expansion}'");
        header("Location: ?page=properties");
        exit;
    }
}

class vote_sites
{
    public array $get = [];
    public int $nid = 1;

    public function __construct()
    {
        global $db, $db_data;

        $sql = $db->query("SELECT id, site_name, site_url, site_img, site_cost FROM {$db_data}.vote_sites ORDER BY id");
        while ($get = $db->get($sql)) {
            $this->get[] = $get;
        }

        $sqli = $db->query("SELECT id FROM {$db_data}.vote_sites ORDER BY id DESC LIMIT 1");
        $geti = $db->get($sqli);
        $this->nid = ((int)($geti['id'] ?? 0)) + 1;
    }
}

function vote_action(): void
{
    global $db, $db_data;

    if (isset($_GET['page']) && isset($_GET['action']) && $_GET['page'] === "manage_sites") {
        $action = clean($_GET['action']);
        $id = (int)clean($_GET['id'] ?? '0');

        if ($id > 0 && $action === "delete") {
            $db->query("DELETE FROM {$db_data}.vote_sites WHERE id='{$id}'");
        }
        header("Location: ?page=manage_sites");
        exit;
    }

    if (isset($_GET['page']) && isset($_POST['save']) && $_GET['page'] === "manage_sites") {
        $sname = strip($_POST['sname'] ?? '');
        $simg  = strip($_POST['simg'] ?? '');
        $surl  = strip($_POST['surl'] ?? '');
        $scost = strip($_POST['scost'] ?? '0');

        $db->query("INSERT INTO {$db_data}.vote_sites (site_name, site_url, site_img, site_cost) VALUES ('{$sname}', '{$surl}', '{$simg}', '{$scost}')");
        header("Location: ?page=manage_sites");
        exit;
    }
}

class vs_edit
{
    public array $get = [];

    public function __construct()
    {
        global $db, $db_data;

        if (isset($_GET['page']) && $_GET['page'] === "manage_sites_edit" && isset($_GET['id'])) {
            $id = (int)clean($_GET['id']);
            $sql = $db->query("SELECT id, site_name, site_url, site_img, site_cost FROM {$db_data}.vote_sites WHERE id='{$id}'");
            while ($get = $db->get($sql)) {
                $this->get[] = $get;
            }
        }
    }
}
function vote_update(): void
{
    global $db, $db_data;

    if (isset($_GET['page']) && $_GET['page'] === "manage_sites_edit" && isset($_POST['update'])) {
        $name = strip($_POST['sname'] ?? '');
        $img  = strip($_POST['simg'] ?? '');
        $url  = strip($_POST['surl'] ?? '');
        $cost = strip($_POST['scost'] ?? '0');
        $id   = (int)clean($_POST['site_id'] ?? '0');

        if ($id > 0) {
            $db->query("UPDATE {$db_data}.vote_sites SET site_name='{$name}', site_url='{$url}', site_img='{$img}', site_cost='{$cost}' WHERE id='{$id}'");
        }
        header("Location: ?page=manage_sites");
        exit;
    }
}

class news_list
{
    public array $get = [];

    public function __construct()
    {
        global $db, $db_data;

        $sql = $db->query("SELECT id, title, author, date FROM {$db_data}.news ORDER BY id DESC");
        while ($get = $db->get($sql)) {
            $this->get[] = $get;
        }
    }
}

class news_edit
{
    public array $data = [];

    public function __construct()
    {
        if (isset($_GET['page']) && $_GET['page'] === "manage_news") {
            global $db, $db_data;

            if (isset($_POST['edit'])) {
                $id = (int)clean($_POST['id'] ?? '0');
                $sql = $db->query("SELECT id, title, author, body, date, avatar FROM {$db_data}.news WHERE id='{$id}'");
                while ($get = $db->get($sql)) {
                    $this->data[] = $get;
                }
            } else {
                $this->data[] = [
                    "id"     => "0",
                    "title"  => "",
                    "author" => "",
                    "body"   => "",
                    "date"   => "",
                    "avatar" => "",
                ];
            }
        }
    }

    public function news_edit(): void
    {
        if (isset($_GET['page']) && $_GET['page'] === "manage_news") {
            global $db, $db_data, $admin;
            $safeAdmin = $db->escape((string)$admin);

            if (isset($_POST['delete'])) {
                $id = (int)clean($_POST['nid'] ?? '0');
                $db->query("DELETE FROM {$db_data}.news WHERE id='{$id}'");
                header("Location: ?page=manage_news");
                exit;
            }

            if (isset($_POST['save'])) {
                $title  = strip($_POST['title'] ?? '');
                $body   = strip($_POST['sbody'] ?? '');
                $avatar = strip($_POST['avatar'] ?? '');
                $date   = date("F d, Y");
                $nid    = (int)clean($_POST['nid'] ?? '0');

                if (!empty($title) && !empty($body) && !empty($avatar) && $nid === 0) {
                    $db->query("INSERT INTO {$db_data}.news (title, author, body, date, avatar) VALUES ('{$title}', '{$safeAdmin}', '{$body}', '{$date}', '{$avatar}')");
                    header("Location: ?page=manage_news");
                    exit;
                } elseif (!empty($title) && !empty($body) && !empty($avatar) && $nid !== 0) {
                    $db->query("UPDATE {$db_data}.news SET title='{$title}', author='{$safeAdmin}', body='{$body}', avatar='{$avatar}' WHERE id='{$nid}'");
                    header("Location: ?page=manage_news");
                    exit;
                }
            }
        }
    }
}

function account_search(): void
{
    global $db, $db_acc, $db_data;

    if (isset($_GET['page']) && $_GET['page'] === "manage_accounts" && isset($_POST['find_account'])) {
        $data = strip($_POST['account'] ?? '');

        if ($data === "all") {
            $sql = $db->query("SELECT id, username, email FROM {$db_acc}.account ORDER BY id");
        } else {
            $sql = $db->query("SELECT id, username, email FROM {$db_acc}.account WHERE id='{$data}' OR username='{$data}' OR email='{$data}'");
        }

        $check = $db->num($sql);
        if ($check > 0) {
            $ids = [];
            while ($get = $db->get($sql)) {
                $ids[] = $get['id'];
            }
            $idParam = ($check === 1) ? $ids[0] : implode("-", $ids) . "-";
            header("Location: ?page=manage_accounts_edit&id={$idParam}");
            exit;
        }
    }

    if (isset($_GET['page']) && $_GET['page'] === "manage_characters" && isset($_POST['find_characters'])) {
        $data = strip($_POST['character'] ?? '');
        $rlm  = (int)clean($_POST['realm'] ?? '0');

        $sql1 = $db->query("SELECT id, rname, char_db FROM {$db_data}.realms WHERE id='{$rlm}'");
        $get1 = $db->get($sql1);
        $cdb  = $get1['char_db'] ?? '';

        if (!empty($cdb)) {
            if ($data === "all") {
                $sql = $db->query("SELECT guid, name FROM `{$cdb}`.characters ORDER BY guid");
            } else {
                $sql = $db->query("SELECT guid, name FROM `{$cdb}`.characters WHERE name='{$data}' ORDER BY guid");
            }

            $check = $db->num($sql);
            if ($check > 0) {
                $guids = [];
                while ($get = $db->get($sql)) {
                    $guids[] = $get['guid'];
                }
                $idParam = ($check === 1) ? $guids[0] : implode("-", $guids) . "-";
                header("Location: ?page=manage_characters_edit&id={$idParam}&realm={$rlm}");
                exit;
            }
        }
    }
}
class view_accounts
{
    public array $get = [];

    public function __construct()
    {
        global $db, $db_acc;

        if (isset($_GET['id'])) {
            $oid = (string)$_GET['id'];
            $ids = explode("-", $oid);

            foreach ($ids as $rawUid) {
                $uid = (int)clean($rawUid);
                if ($uid <= 0) {
                    continue;
                }

                $sql = $db->query("SELECT id, username, email, mutetime, staff_id, activation, isactive as active, vp, dp, rank FROM {$db_acc}.account WHERE id='{$uid}'");
                while ($get = $db->get($sql)) {
                    $aid = $get['id'];
                    $this->get[$aid] = $get;

                    if ((int)$get['mutetime'] === 0) {
                        $this->get[$aid]['mute1'] = "No";
                        $this->get[$aid]['mute2'] = "Yes";
                        $this->get[$aid]['mutetime1'] = 0;
                        $this->get[$aid]['mutetime2'] = 1;
                    } else {
                        $this->get[$aid]['mute1'] = "Yes";
                        $this->get[$aid]['mute2'] = "No";
                        $this->get[$aid]['mutetime1'] = 1;
                        $this->get[$aid]['mutetime2'] = 0;
                    }

                    if ((int)$get['active'] === 1) {
                        $this->get[$aid]['actt1'] = "Yes";
                        $this->get[$aid]['actt2'] = "No";
                        $this->get[$aid]['act1'] = "1";
                        $this->get[$aid]['act2'] = "0";
                    } else {
                        $this->get[$aid]['actt1'] = "No";
                        $this->get[$aid]['actt2'] = "Yes";
                        $this->get[$aid]['act1'] = "0";
                        $this->get[$aid]['act2'] = "1";
                    }

                    if ((int)$get['rank'] === 2) {
                        $this->get[$aid]['admin1'] = "Admin";
                        $this->get[$aid]['admin2'] = "User";
                        $this->get[$aid]['adm1'] = "2";
                        $this->get[$aid]['adm2'] = "0";
                    } else {
                        $this->get[$aid]['admin1'] = "User";
                        $this->get[$aid]['admin2'] = "Admin";
                        $this->get[$aid]['adm1'] = "0";
                        $this->get[$aid]['adm2'] = "2";
                    }
                }
            }
        }
    }
}

class view_characters
{
    public array $get = [];
    public array $race = [];
    public array $ccl = [];

    public function __construct()
    {
        global $db, $db_data;

        if (isset($_GET['id']) && isset($_GET['page']) && $_GET['page'] === "manage_characters_edit") {
            $oid = (string)$_GET['id'];
            $ids = explode("-", $oid);
            $rlm = (int)clean($_GET['realm'] ?? '0');

            $sql1 = $db->query("SELECT id, rname, char_db FROM {$db_data}.realms WHERE id='{$rlm}'");
            $get1 = $db->get($sql1);
            $cdb  = $get1['char_db'] ?? '';

            if (empty($cdb)) {
                return;
            }

            $allRaces = [
                1 => "Human", 2 => "Orc", 3 => "Dwarf", 4 => "Night Elf",
                5 => "Undead", 6 => "Tauren", 7 => "Gnome", 8 => "Troll",
                9 => "Goblin", 10 => "Blood Elf", 11 => "Draenei", 22 => "Worgen",
            ];

            $allClasses = [
                1 => "Warrior", 2 => "Paladin", 3 => "Hunter", 4 => "Rogue",
                5 => "Priest", 6 => "Death Knight", 7 => "Shaman", 8 => "Mage",
                9 => "Warlock", 11 => "Druid",
            ];

            foreach ($ids as $rawUid) {
                $uid = (int)clean($rawUid);
                if ($uid <= 0) {
                    continue;
                }

                $sql = $db->query("SELECT guid, account, name, race, class, gender, level FROM `{$cdb}`.characters WHERE guid='{$uid}'");
                while ($get = $db->get($sql)) {
                    $aid = $get['guid'];
                    $this->get[$aid] = $get;

                    $curRace = (int)$get['race'];
                    $raceList = [];
                    if (isset($allRaces[$curRace])) {
                        $raceList[] = ["val" => $allRaces[$curRace], "val1" => $curRace];
                    }
                    foreach ($allRaces as $rId => $rName) {
                        if ($rId !== $curRace) {
                            $raceList[] = ["val" => $rName, "val1" => $rId];
                        }
                    }
                    $this->race = $raceList;

                    $curClass = (int)$get['class'];
                    $classList = [];
                    if (isset($allClasses[$curClass])) {
                        $classList[] = ["val" => $allClasses[$curClass], "val1" => $curClass];
                    }
                    foreach ($allClasses as $cId => $cName) {
                        if ($cId !== $curClass) {
                            $classList[] = ["val" => $cName, "val1" => $cId];
                        }
                    }
                    $this->ccl = $classList;

                    if ((int)$get['gender'] === 0) {
                        $this->get[$aid]['gender1'] = "Male";
                        $this->get[$aid]['gender2'] = "Female";
                        $this->get[$aid]['g1'] = 0;
                        $this->get[$aid]['g2'] = 1;
                    } else {
                        $this->get[$aid]['gender1'] = "Female";
                        $this->get[$aid]['gender2'] = "Male";
                        $this->get[$aid]['g1'] = 1;
                        $this->get[$aid]['g2'] = 0;
                    }
                }
            }
        }
    }
}
function update_account(): void
{
    global $db, $db_acc, $db_data, $admin;

    if (isset($_GET['page']) && isset($_POST['delete']) && $_GET['page'] === "manage_accounts_edit") {
        $id = (int)clean($_POST['uid'] ?? '0');
        if ($id > 0) {
            $db->query("DELETE FROM {$db_acc}.account WHERE id='{$id}'");
            $db->query("DELETE FROM {$db_data}.cart WHERE account='{$id}'");
        }
        header("Location: ?page=manage_accounts");
        exit;
    }

    if (isset($_GET['page']) && isset($_POST['save']) && $_GET['page'] === "manage_accounts_edit") {
        $username   = clean($_POST['username'] ?? '');
        $id         = (int)clean($_POST['uid'] ?? '0');
        $email      = ucfirst(strip($_POST['email'] ?? ''));
        $mute       = npm(clean($_POST['mute'] ?? '0'));
        $activation = strip($_POST['activation'] ?? '');
        $active     = npm(clean($_POST['active'] ?? '0'));
        $vp         = npm(clean($_POST['vp'] ?? '0'));
        $dp         = npm(clean($_POST['dp'] ?? '0'));
        $rank       = npm(clean($_POST['access'] ?? '0'));

        if ((int)$active === 1) {
            $log = "Your account was manually activated/updated by [Administrator] {$admin}";
        } else {
            $log = "Your account was manually de-activated/updated by [Administrator] {$admin}";
        }

        if (!empty($email) && $id > 0) {
            $db->query("UPDATE {$db_acc}.account SET email='{$email}', mutetime='{$mute}', activation='{$activation}', isactive='{$active}', vp='{$vp}', dp='{$dp}', rank='{$rank}' WHERE id='{$id}'");
            if (!empty($username)) {
                smsg("Admin", $username, "Activation Alert", $log);
            }
        }
        header("Location: ?page=manage_accounts_edit&id={$id}");
        exit;
    }
}

class vip_log
{
    public array $get = [];

    public function __construct()
    {
        global $db, $db_data;

        $sql = $db->query("SELECT id, body FROM {$db_data}.vip_log ORDER BY id DESC");
        while ($get = $db->get($sql)) {
            if (isset($get['body'])) {
                $get['body'] = str_replace(["\r\n", "\r", "\n"], "<br />", $get['body']);
            }
            $this->get[] = $get;
        }
    }
}

function purge(): void
{
    global $db, $db_data;

    if (isset($_GET['page']) && isset($_GET['action']) && $_GET['page'] === "purge" && $_GET['action'] === "1") {
        $db->query("DELETE FROM {$db_data}.messages WHERE inbox_copy='0' AND outbox_copy='0'");
        $db->query("DELETE FROM {$db_data}.messages WHERE sender='Admin' AND inbox_copy='0' AND outbox_copy='1'");
        $db->query("DELETE FROM {$db_data}.messages WHERE user=''");

        header("Location: ./");
        exit;
    }
}

class style_install
{
    public array $get = [];

    public function __construct()
    {
        global $db, $db_data;

        $location = "../styles";
        if (!is_dir($location)) {
            return;
        }

        $module = scandir($location);
        if (is_array($module)) {
            foreach ($module as $value) {
                if ($value !== "." && $value !== ".." && $value !== "index.php" && $value !== "global" && is_dir("{$location}/{$value}")) {
                    $this->get[$value]['style_name'] = $value;
                    $this->get[$value]["s1"]  = "Install";
                    $this->get[$value]["s1v"] = 1;
                    $this->get[$value]["s2"]  = "UnInstall";
                    $this->get[$value]["s2v"] = 0;
                    $this->get[$value]['style_id'] = 0;

                    $sql = $db->query("SELECT id, path FROM {$db_data}.styles WHERE install='1'");
                    while ($get = $db->get($sql)) {
                        $path = $get['path'];
                        $this->get[$path]["s1"]  = "UnInstall";
                        $this->get[$path]["s1v"] = 0;
                        $this->get[$path]["s2"]  = "Install";
                        $this->get[$path]["s2v"] = 1;
                        $this->get[$path]['style_id'] = $get['id'];
                    }
                }
            }
        }
    }
}

function style_action(): void
{
    global $db, $db_data;

    if (isset($_GET['page']) && isset($_POST['save']) && $_GET['page'] === "manage_styles") {
        $action = (int)($_POST['install'] ?? 0);
        $sid    = (int)clean($_POST['id'] ?? '0');
        $path   = strip($_POST['path'] ?? '');

        if ($action === 1) {
            $db->query("INSERT INTO {$db_data}.styles (path, install, active) VALUES ('{$path}', '1', '1')");
        } else {
            $db->query("DELETE FROM {$db_data}.styles WHERE id='{$sid}'");
        }
        header("Location: ?page=manage_styles");
        exit;
    }
}

class acp_install
{
    public array $get = [];

    public function __construct()
    {
        global $db, $db_data;

        $location = "./styles";
        if (!is_dir($location)) {
            return;
        }

        $module = scandir($location);
        if (is_array($module)) {
            foreach ($module as $value) {
                if ($value !== "." && $value !== ".." && $value !== "index.php" && $value !== "global" && $value !== "login" && is_dir("{$location}/{$value}")) {
                    $this->get[$value]['style_name'] = $value;
                    $this->get[$value]["s1"]  = "Install";
                    $this->get[$value]["s1v"] = 1;
                    $this->get[$value]["s2"]  = "UnInstall";
                    $this->get[$value]["s2v"] = 0;
                    $this->get[$value]['style_id'] = 0;

                    $sql = $db->query("SELECT id, path FROM {$db_data}.acp_styles WHERE install='1'");
                    while ($get = $db->get($sql)) {
                        $path = $get['path'];
                        $this->get[$path]["s1"]  = "UnInstall";
                        $this->get[$path]["s1v"] = 0;
                        $this->get[$path]["s2"]  = "Install";
                        $this->get[$path]["s2v"] = 1;
                        $this->get[$path]['style_id'] = $get['id'];
                    }
                }
            }
        }
    }
}

function acp_action(): void
{
    global $db, $db_data;

    if (isset($_GET['page']) && isset($_POST['save']) && $_GET['page'] === "manage_styles_acp") {
        $action = (int)($_POST['install'] ?? 0);
        $sid    = (int)clean($_POST['id'] ?? '0');
        $path   = strip($_POST['path'] ?? '');

        if ($action === 1) {
            $db->query("INSERT INTO {$db_data}.acp_styles (path, install, active) VALUES ('{$path}', '1', '1')");
        } else {
            $db->query("DELETE FROM {$db_data}.acp_styles WHERE id='{$sid}'");
        }
        header("Location: ?page=manage_styles_acp");
        exit;
    }
}

class store_log
{
    public array $get = [];

    public function __construct()
    {
        global $db, $db_data;

        $sql = $db->query("SELECT id, body, eid, acc_id, char_id, date, trs_id, prc_items FROM {$db_data}.store_log ORDER BY id DESC");
        while ($get = $db->get($sql)) {
            $this->get[] = $get;
        }
    }
}

class store_categories
{
    public array $get = [];
    public int $nid = 1;

    public function __construct()
    {
        global $db, $db_data;

        $sql = $db->query("SELECT id, cname, oid, realm FROM {$db_data}.store_categories ORDER BY realm, id, oid");
        while ($get = $db->get($sql)) {
            $this->get[] = $get;
        }

        $sqli = $db->query("SELECT id FROM {$db_data}.store_categories ORDER BY id DESC LIMIT 1");
        $geti = $db->get($sqli);
        $this->nid = ((int)($geti['id'] ?? 0)) + 1;
    }
}
class store_realms
{
    public array $get = [];

    public function __construct()
    {
        global $db, $db_data;

        if (isset($_GET['page']) && isset($_GET['id']) && $_GET['page'] === "manage_categories_edit") {
            $cid  = (int)clean($_GET['id']);
            $sql1 = $db->query("SELECT id, realm FROM {$db_data}.store_categories WHERE id='{$cid}'");
            $get1 = $db->get($sql1);
            $rid  = (int)($get1['realm'] ?? 0);

            $sql = $db->query("SELECT id, rname FROM {$db_data}.realms ORDER BY id='{$rid}' DESC");
            while ($get = $db->get($sql)) {
                $this->get[] = $get;
            }
        } else {
            $sql = $db->query("SELECT id, rname, type, oid, char_db, port, ra_port FROM {$db_data}.realms ORDER BY id");
            while ($get = $db->get($sql)) {
                $this->get[] = $get;
            }
        }
    }
}

function store_cat_action(): void
{
    global $db, $db_data;

    if (isset($_GET['page']) && isset($_GET['action']) && $_GET['page'] === "manage_categories") {
        $action = clean($_GET['action']);
        $id     = (int)clean($_GET['id'] ?? '0');

        if ($id > 0 && $action === "delete") {
            $db->query("DELETE FROM {$db_data}.store_categories WHERE id='{$id}'");
            $db->query("DELETE FROM {$db_data}.store_items WHERE parent_category='{$id}'");
        }
        header("Location: ?page=manage_categories");
        exit;
    }

    if (isset($_GET['page']) && isset($_POST['save']) && $_GET['page'] === "manage_categories") {
        $rname = strip($_POST['rname'] ?? '');
        $oid   = (int)clean($_POST['oid'] ?? '0');
        $realm = (int)clean($_POST['realm'] ?? '0');

        $db->query("INSERT INTO {$db_data}.store_categories (cname, oid, realm) VALUES ('{$rname}', '{$oid}', '{$realm}')");
        header("Location: ?page=manage_categories");
        exit;
    }
}

class sc_edit
{
    public array $get = [];

    public function __construct()
    {
        global $db, $db_data;

        if (isset($_GET['page']) && $_GET['page'] === "manage_categories_edit" && isset($_GET['id'])) {
            $id  = (int)clean($_GET['id']);
            $sql = $db->query("SELECT id, cname, oid, realm FROM {$db_data}.store_categories WHERE id='{$id}'");
            while ($get = $db->get($sql)) {
                $this->get[] = $get;
            }
        }
    }
}

function category_update(): void
{
    global $db, $db_data;

    if (isset($_GET['page']) && $_GET['page'] === "manage_categories_edit" && isset($_POST['update'])) {
        $cname = strip($_POST['cname'] ?? '');
        $oid   = (int)clean($_POST['oid'] ?? '0');
        $realm = (int)clean($_POST['realm'] ?? '0');
        $id    = (int)clean($_POST['id'] ?? '0');

        if ($id > 0) {
            $db->query("UPDATE {$db_data}.store_categories SET cname='{$cname}', oid='{$oid}', realm='{$realm}' WHERE id='{$id}'");
        }
        header("Location: ?page=manage_categories");
        exit;
    }
}

class store_items
{
    public array $get = [];
    public int $nid = 1;

    public function __construct()
    {
        global $db, $db_data;

        $sql = $db->query("SELECT sid, name, display, item, ctype, cost, amount, parent_category FROM {$db_data}.store_items ORDER BY parent_category, sid");
        while ($get = $db->get($sql)) {
            $ctype = (int)$get['ctype'];
            $sid   = $get['sid'];

            $this->get[$sid] = $get;
            $this->get[$sid]['ctype'] = ($ctype === 1) ? "Vote" : "V.I.P";
        }

        $sqli = $db->query("SELECT sid FROM {$db_data}.store_items ORDER BY sid DESC LIMIT 1");
        $geti = $db->get($sqli);
        $this->nid = ((int)($geti['sid'] ?? 0)) + 1;
    }
}
class store_ict
{
    public array $get = [];

    public function __construct()
    {
        global $db, $db_data;

        if (isset($_GET['page']) && $_GET['page'] === "manage_items_edit" && isset($_GET['id'])) {
            $cid = (int)clean($_GET['id']);
            $sql = $db->query("SELECT sid, parent_category FROM {$db_data}.store_items WHERE sid='{$cid}'");
            $get = $db->get($sql);
            $oid = (int)($get['parent_category'] ?? 0);

            $sql1 = $db->query("SELECT `store_categories`.`id` as cid, `store_categories`.`cname`, `store_categories`.`realm`, `realms`.`id`, `realms`.`rname` FROM `{$db_data}`.`store_categories`, `{$db_data}`.`realms` WHERE `store_categories`.`realm`=`realms`.`id` ORDER BY `store_categories`.`id`='{$oid}' DESC");
            while ($get1 = $db->get($sql1)) {
                $this->get[] = $get1;
            }
        } else {
            $sql = $db->query("SELECT `store_categories`.`id` as cid, `store_categories`.`cname`, `store_categories`.`realm`, `realms`.`id`, `realms`.`rname` FROM `{$db_data}`.`store_categories`, `{$db_data}`.`realms` WHERE `store_categories`.`realm`=`realms`.`id` ORDER BY `realms`.`id`, `store_categories`.`id`");
            while ($get = $db->get($sql)) {
                $this->get[] = $get;
            }
        }
    }
}

function store_item_action(): void
{
    global $db, $db_data;

    if (isset($_GET['page']) && isset($_GET['action']) && $_GET['page'] === "manage_items") {
        $action = clean($_GET['action']);
        $id     = (int)clean($_GET['id'] ?? '0');

        if ($id > 0 && $action === "delete") {
            $db->query("DELETE FROM {$db_data}.store_items WHERE sid='{$id}'");
            $db->query("DELETE FROM {$db_data}.cart WHERE item='{$id}'");
        }
        header("Location: ?page=manage_items");
        exit;
    }

    if (isset($_GET['page']) && isset($_POST['save']) && $_GET['page'] === "manage_items") {
        $name    = strip($_POST['name'] ?? '');
        $display = clean($_POST['display'] ?? '');
        $amount  = (int)clean($_POST['amount'] ?? '1');
        $item    = strip($_POST['item'] ?? '');
        $type    = (int)clean($_POST['type'] ?? '1');
        $cost    = clean($_POST['cost'] ?? '');
        $parent  = (int)clean($_POST['parent'] ?? '0');

        if ($cost === "" || $cost === false) {
            $cost = 0;
        }

        $db->query("INSERT INTO {$db_data}.store_items (name, display, amount, item, ctype, cost, parent_category) VALUES ('{$name}', '{$display}', '{$amount}', '{$item}', '{$type}', '{$cost}', '{$parent}')");
        header("Location: ?page=manage_items");
        exit;
    }
}

class si_edit
{
    public array $get = [];
    public array $ctype = [];

    public function __construct()
    {
        global $db, $db_data;

        if (isset($_GET['page']) && $_GET['page'] === "manage_items_edit" && isset($_GET['id'])) {
            $id  = (int)clean($_GET['id']);
            $sql = $db->query("SELECT sid, name, display, amount, item, ctype, cost, parent_category FROM {$db_data}.store_items WHERE sid='{$id}'");
            while ($get = $db->get($sql)) {
                if ((int)$get['ctype'] === 1) {
                    $this->ctype = [
                        ["cid" => "Vote", "ci1" => 1],
                        ["cid" => "V.I.P", "ci1" => 2],
                    ];
                } else {
                    $this->ctype = [
                        ["cid" => "V.I.P", "ci1" => 2],
                        ["cid" => "Vote", "ci1" => 1],
                    ];
                }
                $this->get[] = $get;
            }
        }
    }
}

function item_update(): void
{
    global $db, $db_data;

    if (isset($_GET['page']) && $_GET['page'] === "manage_items_edit" && isset($_POST['update'])) {
        $id      = (int)clean($_POST['id'] ?? '0');
        $name    = strip($_POST['name'] ?? '');
        $display = clean($_POST['display'] ?? '');
        $amount  = (int)clean($_POST['amount'] ?? '1');
        $item    = strip($_POST['item'] ?? '');
        $type    = (int)clean($_POST['type'] ?? '1');
        $cost    = clean($_POST['cost'] ?? '');
        $parent  = (int)clean($_POST['parent'] ?? '0');

        if ($cost === "" || $cost === false) {
            $cost = 0;
        }

        if ($id > 0) {
            $db->query("UPDATE {$db_data}.store_items SET name='{$name}', display='{$display}', amount='{$amount}', item='{$item}', ctype='{$type}', cost='{$cost}', parent_category='{$parent}' WHERE sid='{$id}'");
        }
        header("Location: ?page=manage_items");
        exit;
    }
}
class realm_access
{
    public array $get = [];

    public function __construct()
    {
        global $db, $db_acc;

        $sql = $db->query("SELECT id, gmlevel, RealmID FROM {$db_acc}.account_access ORDER BY id");
        while ($get = $db->get($sql)) {
            $id     = $get['id'];
            $glevel = (int)$get['gmlevel'];
            $this->get[$id] = $get;

            if ($glevel >= 3) {
                $this->get[$id]['gmlevel'] = "Administrator";
            } elseif ($glevel === 2) {
                $this->get[$id]['gmlevel'] = "Game Master";
            } elseif ($glevel === 1) {
                $this->get[$id]['gmlevel'] = "Moderator";
            } else {
                $this->get[$id]['gmlevel'] = "Player";
            }
        }
    }
}

class access_list
{
    public array $alist = [];

    public function __construct()
    {
        $this->alist = [
            ["alist" => "Moderator",     "al1" => 1],
            ["alist" => "Game Master",   "al1" => 2],
            ["alist" => "Administrator", "al1" => 3],
        ];
    }
}

function access_action(): string
{
    global $db, $db_acc;

    if (isset($_GET['page']) && $_GET['page'] === "manage_access") {
        if (isset($_POST['delete'])) {
            $acid = (int)clean($_POST['acid'] ?? '0');
            if ($acid > 0) {
                $db->query("DELETE FROM {$db_acc}.account_access WHERE id='{$acid}'");
            }
            header("Location: ./?page=manage_access");
            exit;
        } elseif (isset($_POST['save'])) {
            $acid   = (int)clean($_POST['acid'] ?? '0');
            $glevel = (int)clean($_POST['glevel'] ?? '1');
            if ($acid > 0) {
                $db->query("INSERT INTO {$db_acc}.account_access (id, gmlevel, RealmID) VALUES ('{$acid}', '{$glevel}', '-1')");
            }
            header("Location: ./?page=manage_access");
            exit;
        }
    }
    return "";
}

function realm_update(): void
{
    global $db, $db_data;

    if (isset($_GET['page']) && isset($_POST['save']) && $_GET['page'] === "manage_realms") {
        $rname = strip($_POST['rname'] ?? '');
        $type  = strip($_POST['type'] ?? '');
        $oid   = (int)clean($_POST['oid'] ?? '0');
        $cdb   = strip($_POST['cdb'] ?? '');
        $port  = (int)clean($_POST['port'] ?? '8085');
        $ra    = (int)clean($_POST['ra'] ?? '7878');

        $db->query("INSERT INTO {$db_data}.realms (rname, type, oid, char_db, port, ra_port) VALUES ('{$rname}', '{$type}', '{$oid}', '{$cdb}', '{$port}', '{$ra}')");
        header("Location: ./?page=manage_realms");
        exit;
    }

    if (isset($_GET['page']) && isset($_POST['save']) && $_GET['page'] === "manage_realms_edit") {
        $rname = strip($_POST['rname'] ?? '');
        $type  = strip($_POST['type'] ?? '');
        $oid   = (int)clean($_POST['oid'] ?? '0');
        $cdb   = strip($_POST['cdb'] ?? '');
        $port  = (int)clean($_POST['port'] ?? '8085');
        $ra    = (int)clean($_POST['ra'] ?? '7878');
        $id    = (int)clean($_POST['id'] ?? '0');

        if ($id > 0) {
            $db->query("UPDATE {$db_data}.realms SET rname='{$rname}', type='{$type}', oid='{$oid}', char_db='{$cdb}', port='{$port}', ra_port='{$ra}' WHERE id='{$id}'");
        }
        header("Location: ./?page=manage_realms");
        exit;
    }

    if (isset($_GET['page']) && isset($_GET['action']) && $_GET['page'] === "manage_realms" && $_GET['action'] === "delete") {
        $id = (int)clean($_GET['id'] ?? '0');
        if ($id > 0) {
            $db->query("DELETE FROM {$db_data}.realms WHERE id='{$id}'");
        }
        header("Location: ./?page=manage_realms");
        exit;
    }
}

class realms_edit
{
    public array $get = [];

    public function __construct()
    {
        global $db, $db_data;

        if (isset($_GET['page']) && $_GET['page'] === "manage_realms_edit" && isset($_GET['id'])) {
            $id  = (int)clean($_GET['id']);
            $sql = $db->query("SELECT id, rname, type, oid, char_db, port, ra_port FROM {$db_data}.realms WHERE id='{$id}'");
            while ($get = $db->get($sql)) {
                $this->get[] = $get;
            }
        }
    }
}

function character_update(): void
{
    global $db_data, $db;

    if (isset($_GET['page']) && $_GET['page'] === "manage_characters_edit" && isset($_POST['save'])) {
        $id  = (int)clean($_GET['id'] ?? '0');
        $rlm = (int)clean($_GET['realm'] ?? '0');

        $sql1 = $db->query("SELECT id, rname, char_db FROM {$db_data}.realms WHERE id='{$rlm}'");
        $get1 = $db->get($sql1);
        $cdb  = $get1['char_db'] ?? '';

        if (!empty($cdb) && $id > 0) {
            $account = (int)clean($_POST['account'] ?? '0');
            $name    = clean($_POST['name'] ?? '');
            $race    = (int)clean($_POST['race'] ?? '1');
            $class   = (int)clean($_POST['class'] ?? '1');
            $gender  = (int)npm(clean($_POST['gender'] ?? '0'));
            $level   = (int)clean($_POST['level'] ?? '1');

            $db->query("UPDATE `{$cdb}`.characters SET account='{$account}', name='{$name}', race='{$race}', class='{$class}', gender='{$gender}', level='{$level}' WHERE guid='{$id}'");
        }
        header("Location: ./?page=manage_characters_edit&id={$id}&realm={$rlm}");
        exit;
    }
}
