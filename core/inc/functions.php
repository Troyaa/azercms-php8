<?php
if (!defined('ACMS')) {
    header("Location: ../../");
    exit;
}

function style(): ?string
{
    global $db, $db_data;

    $sql = $db->query("SELECT id, path, install, active FROM {$db_data}.styles WHERE install='1' AND active='1' ORDER BY id DESC LIMIT 1");
    $get = $db->get($sql);

    return $get['path'] ?? null;
}

function page_system(): string
{
    global $db, $db_data;

    $sql = $db->query("SELECT id, path, install, active FROM {$db_data}.styles WHERE install='1' AND active='1' ORDER BY id DESC LIMIT 1");
    $get = $db->get($sql);
    $stylePath = $get['path'] ?? 'default';

    if (isset($_GET['page'])) {
        $page = page($_GET['page']);
        $location = "./styles/{$stylePath}/pages/{$page}.php";

        if ($page && file_exists($location) && $page !== "index") {
            if ($page === "store_shop") {
                return bbcode(logged(file_get_contents($location)));
            }
            return logged(file_get_contents($location));
        } else {
            $location = "./styles/{$stylePath}/pages/not_found.php";
            return file_exists($location) ? bbcode(logged(file_get_contents($location))) : "Page not found.";
        }
    } else {
        $location = "./styles/{$stylePath}/news.php";
        return file_exists($location) ? bbcode(logged(file_get_contents($location))) : "";
    }
}

function login_error(): string
{
    global $db, $db_data;

    $sql = $db->query("SELECT id, path, install, active FROM {$db_data}.styles WHERE install='1' AND active='1' ORDER BY id DESC LIMIT 1");
    $get = $db->get($sql);
    $stylePath = $get['path'] ?? 'default';

    $location = "./styles/{$stylePath}/pages/not_found.php";
    return file_exists($location) ? logged(file_get_contents($location)) : "Access Denied.";
}

class news
{
    public array $get_news = [];

    public function __construct()
    {
        global $db, $db_data;

        $sql = $db->query("SELECT id, title, author, body, date, avatar FROM {$db_data}.news ORDER BY id DESC LIMIT 5");
        while ($get = $db->get($sql)) {
            if (isset($get['body'])) {
                $get['body'] = str_replace(["\r\n", "\r", "\n"], "<br />", bbcode($get['body']));
            }
            $this->get_news[] = $get;
        }
    }
}

function register()
{
    global $db, $db_data, $db_acc, $email_validation, $server_email, $server_title, $domain, $expansion;

    if (isset($_POST['create'])) {
        $validRaw = $_POST['valid'] ?? '0 -+- 0';
        $valid = explode(" -+- ", $validRaw);
        $num1 = (int)($valid[0] ?? 0);
        $num2 = (int)($valid[1] ?? 0);
        $code = $num1 + $num2;

        $username = clean($_POST['username'] ?? '');
        $password = clean($_POST['password'] ?? '');

        if (empty($_POST['abot']) || (int)$_POST['abot'] !== $code) {
            $abot = empty($_POST['abot']) ? 0 : htmlspecialchars((string)$_POST['abot']);
            return "{$num1} + {$num2} does not equal {$abot}.";
        }

        if (empty($username)) {
            return "Invalid Username.";
        }

        $safeUserCheck = $db->escape($username);
        $sql = $db->query("SELECT username FROM {$db_acc}.account WHERE username='{$safeUserCheck}'");
        $acc = $db->num($sql);

        if ($acc >= 1 || strtolower($username) === "admin") {
            return "That Username is already in use.";
        }

        if (empty($password)) {
            return "Invalid Password.";
        }

        $rawEmail = $_POST['email'] ?? '';
        if (empty($rawEmail) || !valid_email($rawEmail)) {
            return "Invalid Email Address.";
        }

        $email = ucfirst(strip($rawEmail));
        $sql = $db->query("SELECT email FROM {$db_acc}.account WHERE email='{$email}'");
        $ema = $db->num($sql);

        if ($ema >= 1) {
            return "That Email Address is already in use.";
        }

        // All Fields Are Good, Time to Clean & Insert
        $username = ucfirst($username);
        $sha1 = encrypt($username, $password);
        $sid = random_int(10000, 90000);
        $str = rs(50);

        $db->query("INSERT INTO {$db_acc}.account (username, sha_pass_hash, email, expansion, staff_id, isactive, activation) VALUES ('{$username}', '{$sha1}', '{$email}', '{$expansion}', '{$sid}', '0', '{$str}')");
        smsg("Admin", $username, "Welcome to {$server_title}", "Thank you for creating an account, please enjoy your stay at {$server_title}.");

        if ((int)$email_validation === 0) {
            $db->query("UPDATE {$db_acc}.account SET isactive='1' WHERE username='{$username}'");
            return "The account '{$username}' has been created.";
        } else {
            $subject = "{$username} - Account Activation";
            $from = "From: {$server_email}";
            $msg = "
Thank you for registering at {$server_title}. Use the link below to activate your account:

http://{$domain}/?page=activate&activation={$str}
Username: {$username}
Password: {$password}
                      
Enjoy your stay at {$server_title}!";

            if (@mail($rawEmail, $subject, $msg, $from)) {
                return "The account '{$username}' has been created, however we require email verification. You can activate your account by following the instructions sent to the email address you used to register.";
            } else {
                return "Activation Email failed to send, please contact an administrator.";
            }
        }
    }
    return null;
}

function activate()
{
    global $db, $db_acc;

    if (isset($_GET['activation'])) {
        $actv = clean($_GET['activation']);
        if (empty($actv)) {
            return "Invalid Activation link.";
        }

        $sql = $db->query("SELECT username, activation, isactive as active FROM {$db_acc}.account WHERE activation='{$actv}' AND isactive='0'");
        $ok = $db->num($sql);
        $get = $db->get($sql);

        if ($ok === 1 && !empty($get['username'])) {
            $db->query("UPDATE {$db_acc}.account SET isactive='1' WHERE activation='{$actv}'");
            return "Thank you for activating the account '{$get['username']}'. You can now login.";
        } else {
            return "Invalid Activation link.";
        }
    }
    return null;
}

function login()
{
    global $db, $db_acc, $db_data, $slsys, $ip;

    date_default_timezone_set('US/Pacific');
    $date = date("l F d, Y @ g:i A");

    if (isset($_POST['login'])) {
        $rawUser = clean($_POST['username'] ?? '');
        $username = $rawUser ? ucfirst($rawUser) : '';

        if (empty($username)) {
            $db->query("INSERT INTO {$db_data}.login_log (username, ip, date, status, lty) VALUES ('Invalid/Empty', '{$ip}', '{$date}', 'Failed: Invalid Username', 'Site')");
            return "Invalid Username.";
        }

        $sql = $db->query("SELECT username FROM {$db_acc}.account WHERE username='{$username}'");
        if ($db->num($sql) <= 0) {
            $db->query("INSERT INTO {$db_data}.login_log (username, ip, date, status, lty) VALUES ('Invalid/Empty', '{$ip}', '{$date}', 'Failed: Invalid Username', 'Site')");
            return "Invalid Username.";
        }

        $rawPass = clean($_POST['password'] ?? '');
        $password = encrypt($username, (string)$rawPass);

        $sql = $db->query("SELECT username, sha_pass_hash FROM {$db_acc}.account WHERE username='{$username}' AND sha_pass_hash='{$password}'");
        if ($db->num($sql) !== 1) {
            $db->query("INSERT INTO {$db_data}.login_log (username, ip, date, status, lty) VALUES ('{$username}', '{$ip}', '{$date}', 'Failed: Invalid Password', 'Site')");
            return "Invalid Password. <a href=\"?page=forgot_password\">Forgot Password</a>";
        }

        $sql = $db->query("SELECT username, sha_pass_hash, isactive as active FROM {$db_acc}.account WHERE username='{$username}' AND sha_pass_hash='{$password}' AND isactive='1'");
        if ($db->num($sql) !== 1) {
            $db->query("INSERT INTO {$db_data}.login_log (username, ip, date, status, lty) VALUES ('{$username}', '{$ip}', '{$date}', 'Failed: Inactive Account', 'Site')");
            return "This account has not been activated yet.";
        }

        if ((int)$slsys === 0) {
            $db->query("INSERT INTO {$db_data}.login_log (username, ip, date, status, lty) VALUES ('{$username}', '{$ip}', '{$date}', 'Failed: Login Disabled', 'Site')");
            return "Login Disabled.";
        }

        //- Login Ok
        $usid = $db->query("SELECT username, sha_pass_hash FROM {$db_acc}.account WHERE username='{$username}'");
        $usgi = $db->get($usid);
        $user_id = $usgi['sha_pass_hash'] ?? '';

        setcookie("login", $user_id, time() + 86400, "/");
        $db->query("INSERT INTO {$db_data}.login_log (username, ip, date, status, lty) VALUES ('{$username}', '{$ip}', '{$date}', 'Success', 'Site')");
        header("Location: ?page=account");
        exit;
    }
    return null;
}

function logout(): void
{
    if (isset($_GET['page']) && $_GET['page'] === "logout") {
        setcookie("login", "", time() - 3600, "/");
        unset($_COOKIE["login"]);
        header("Location: ./");
        exit;
    }
}

class login_data
{
    public array $get = [];

    public function __construct()
    {
        global $db, $db_data, $login;

        if (!empty($login)) {
            $safeLogin = $db->escape($login);
            $sql = $db->query("SELECT id, username, ip, date, status, lty FROM {$db_data}.login_log WHERE username='{$safeLogin}' AND lty='Site' ORDER BY id DESC LIMIT 5");
            while ($row = $db->get($sql)) {
                $this->get[] = $row;
            }
        }
    }
}
class user_data
{
    public array $get = [];
    public string $admin = "Player";
    public string $banned = "No";

    public function __construct()
    {
        global $db, $db_acc, $db_data, $login;

        if (empty($login)) {
            return;
        }

        $safeLogin = $db->escape($login);
        $sql = $db->query("SELECT id, email, joindate, last_ip, locked, expansion, staff_id, vp, dp, rank FROM {$db_acc}.account WHERE username='{$safeLogin}'");

        while ($get = $db->get($sql)) {
            $uid = $get['id'];
            $this->get[$uid] = $get;
            $this->get[$uid]['vp'] = npm($get['vp'] ?? 0);
            $this->get[$uid]['dp'] = npm($get['dp'] ?? 0);

            $sql2 = $db->query("SELECT id, username, ip, date, status FROM {$db_data}.login_log WHERE username='{$safeLogin}' AND status='Success' ORDER BY id DESC LIMIT 1");
            $get2 = $db->get($sql2);
            $pid = $get2['id'] ?? 0;

            $sql1 = $db->query("SELECT id, username, ip, date, status FROM {$db_data}.login_log WHERE id<>'{$pid}' AND username='{$safeLogin}' AND status='Success' ORDER BY id DESC LIMIT 1");
            $num1 = $db->num($sql1);
            $get1 = $db->get($sql1);

            if ($num1 === 0) {
                $this->get[$uid]['last_date'] = $get2['date'] ?? 'N/A';
                $this->get[$uid]['last_ip1'] = $get2['ip'] ?? 'N/A';
            } else {
                $this->get[$uid]['last_date'] = $get1['date'] ?? 'N/A';
                $this->get[$uid]['last_ip1'] = $get1['ip'] ?? 'N/A';
            }

            $this->get[$uid]['ip'] = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
            $this->banned = ((int)($get['locked'] ?? 0) !== 0) ? "Yes" : "No";

            $rankVal = (int)($get['rank'] ?? 0);
            if ($rankVal === 1) {
                $this->admin = "Game Master";
            } elseif ($rankVal === 2) {
                $this->admin = "Admin";
            } else {
                $this->admin = "Player";
            }
        }
    }
}

function change_password()
{
    global $db, $db_acc, $login;

    if (isset($_POST['chp']) && !empty($login)) {
        if (empty($_POST['opassword'])) {
            return "The password you entered does not match your current password.";
        }

        $op = encrypt($login, (string)clean($_POST['opassword']));
        $safeLogin = $db->escape($login);

        $sql = $db->query("SELECT username, sha_pass_hash FROM {$db_acc}.account WHERE username='{$safeLogin}' AND sha_pass_hash='{$op}'");
        if ($db->num($sql) !== 1) {
            return "The password you entered does not match your current password.";
        }

        if (empty($_POST['password'])) {
            return "Your new password must contain at least one character.";
        }

        if (empty($_POST['cpassword']) || $_POST['cpassword'] !== $_POST['password']) {
            return "New and confirmed passwords do not match.";
        }

        $np = clean($_POST['password']);
        if (empty($np)) {
            return "Your new password contains invalid characters.";
        }

        $password = encrypt($login, $np);
        $db->query("UPDATE {$db_acc}.account SET sha_pass_hash='{$password}', sessionkey='', v='', s='' WHERE username='{$safeLogin}' AND sha_pass_hash='{$op}'");
        return "Your password has been changed.";
    }
    return null;
}

function update_email()
{
    global $db, $db_acc, $login;

    if (isset($_POST['che']) && !empty($login)) {
        if (empty($_POST['password'])) {
            return "The password you entered does not match your current password.";
        }

        $password = encrypt($login, (string)clean($_POST['password']));
        $safeLogin = $db->escape($login);

        $sql = $db->query("SELECT username, sha_pass_hash FROM {$db_acc}.account WHERE username='{$safeLogin}' AND sha_pass_hash='{$password}'");
        if ($db->num($sql) !== 1) {
            return "The password you entered does not match your current password.";
        }

        $rawEmail = $_POST['email'] ?? '';
        if (empty($rawEmail) || !valid_email($rawEmail)) {
            return "Invalid Email Address.";
        }

        if (empty($_POST['cemail']) || $_POST['cemail'] !== $rawEmail) {
            return "New and confirmed emails do not match.";
        }

        $ne = ucfirst(strip($rawEmail));
        $sql = $db->query("SELECT email FROM {$db_acc}.account WHERE email='{$ne}'");
        if ($db->num($sql) >= 1) {
            return "That email address is already in use.";
        }

        $db->query("UPDATE {$db_acc}.account SET email='{$ne}' WHERE username='{$safeLogin}'");
        return "Your Email Address has been updated.";
    }
    return null;
}
class message_center
{
    public int $unread = 0;
    public int $sent = 0;
    public int $total = 0;
    public ?string $msg_page = null;

    public array $get_inbox = [];
    public array $get_outbox = [];
    public array $read_message = [];

    public function __construct()
    {
        global $db, $db_data, $login;

        if (empty($login)) {
            return;
        }

        $safeLogin = $db->escape($login);

        $new = $db->query("SELECT user, unread, inbox_copy FROM {$db_data}.messages WHERE user='{$safeLogin}' AND unread='1' AND inbox_copy='1'");
        $this->unread = $db->num($new);

        $total = $db->query("SELECT user, inbox_copy FROM {$db_data}.messages WHERE user='{$safeLogin}' AND inbox_copy='1'");
        $this->total = $db->num($total);

        $sent = $db->query("SELECT sender, outbox_copy FROM {$db_data}.messages WHERE sender='{$safeLogin}' AND outbox_copy='1'");
        $this->sent = $db->num($sent);

        $inbox = $db->query("SELECT id, title, body, sender, user, unread, inbox_copy FROM {$db_data}.messages WHERE user='{$safeLogin}' AND inbox_copy='1' ORDER BY id DESC");
        while ($inget = $db->get($inbox)) {
            $this->get_inbox[] = $inget;
        }

        $outbox = $db->query("SELECT id, title, body, sender, user, unread, outbox_copy FROM {$db_data}.messages WHERE sender='{$safeLogin}' AND outbox_copy='1' ORDER BY id DESC");
        while ($outget = $db->get($outbox)) {
            $this->get_outbox[] = $outget;
        }

        if (isset($_GET['page']) && isset($_GET['id'])) {
            if (isset($_GET['box'])) {
                $this->msg_page = page($_GET['box']) ?: null;
            }

            $page = page($_GET['page']);
            $id = (int)page($_GET['id']);

            if (($page === "inbox" || $page === "outbox") && $id !== 0) {
                if (isset($_GET['option']) && page($_GET['option']) === "delete") {
                    if ($page === "inbox") {
                        $db->query("UPDATE {$db_data}.messages SET inbox_copy='0' WHERE id='{$id}' AND user='{$safeLogin}'");
                        header("Location: ?page=inbox#top");
                        exit;
                    } else {
                        $db->query("UPDATE {$db_data}.messages SET outbox_copy='0' WHERE id='{$id}' AND sender='{$safeLogin}'");
                        header("Location: ?page=outbox#top");
                        exit;
                    }
                }
            }

            if ($page === "message" && isset($_GET['box'])) {
                $box = page($_GET['box']);

                if ($box === "inbox") {
                    $message = $db->query("SELECT id, title, body, sender, user, date, unread, inbox_copy FROM {$db_data}.messages WHERE id='{$id}' AND user='{$safeLogin}' AND inbox_copy='1' ORDER BY id LIMIT 1");
                    if ($db->num($message) !== 1) {
                        header("Location: ?page=account#msg");
                        exit;
                    }

                    while ($msg = $db->get($message)) {
                        if (isset($msg['body'])) {
                            $msg['body'] = str_replace(["\r\n", "\r", "\n"], "<br />", bbcode($msg['body']));
                        }
                        $this->read_message[] = $msg;
                        $db->query("UPDATE {$db_data}.messages SET unread='0' WHERE id='{$id}'");
                    }
                } else {
                    $message = $db->query("SELECT id, title, body, sender, user, date, unread, outbox_copy FROM {$db_data}.messages WHERE id='{$id}' AND sender='{$safeLogin}' AND outbox_copy='1' ORDER BY id LIMIT 1");
                    if ($db->num($message) !== 1) {
                        header("Location: ?page=account#msg");
                        exit;
                    }

                    while ($msg = $db->get($message)) {
                        if (isset($msg['body'])) {
                            $msg['body'] = str_replace(["\r\n", "\r", "\n"], "<br />", bbcode($msg['body']));
                        }
                        $this->read_message[] = $msg;
                    }
                }
            }
        }
    }
}

function new_message()
{
    global $db, $db_data, $db_acc, $login;

    if (!empty($login) && isset($_POST['send_message'])) {
        $rawTo = clean($_POST['to'] ?? '');
        $to = $rawTo ? ucfirst($rawTo) : '';
        $title = strip($_POST['title'] ?? '');
        $body = strip($_POST['body'] ?? '');

        if (empty($to) || strtolower($to) === "admin") {
            return "Invalid User.";
        }

        if (strtolower($to) === strtolower($login)) {
            return "You can't send a private message to yourself.";
        }

        $user = $db->query("SELECT username FROM {$db_acc}.account WHERE username='{$to}'");
        if ($db->num($user) === 0) {
            return "Invalid User.";
        }

        if (empty($_POST['title'])) {
            return "Your message needs a title.";
        }

        if (empty($_POST['body'])) {
            return "Your message must contain at least one character.";
        }

        smsg($login, $to, $title, $body);
        header("Location: ?page=outbox#top");
        exit;
    }
    return null;
}

class msg_details
{
    public string $msg_user = '';
    public string $msg_title = '';
    public string $msg_body = '';

    public function __construct()
    {
        global $db, $db_data, $login;

        if (!empty($login) && isset($_GET['action'])) {
            $safeLogin = $db->escape($login);

            if ($_GET['action'] === "reply" && isset($_GET['id'])) {
                $id = (int)page($_GET['id']);
                $sql = $db->query("SELECT id, title, body, sender, user FROM {$db_data}.messages WHERE id='{$id}' AND user='{$safeLogin}'");
                $check = $db->num($sql);
                $get = $db->get($sql);

                if ($check === 1 && $get) {
                    $this->msg_title = $get['title'] ?? '';
                    $this->msg_user = $get['sender'] ?? '';
                    $this->msg_body = "\n\n\n\"" . ($get['body'] ?? '') . "\"";
                }
            } elseif ($_GET['action'] === "member" && isset($_GET['user'])) {
                $this->msg_user = (string)(page($_GET['user']) ?: '');
            }
        }
    }
}
function forgot_password()
{
    global $db, $db_acc, $server_title, $ip, $server_email;

    if (isset($_POST['forgot'])) {
        $rawEmail = $_POST['email'] ?? '';
        $email = ucfirst(strip($rawEmail));

        $sql = $db->query("SELECT username, email FROM {$db_acc}.account WHERE email='{$email}'");
        $verify = $db->num($sql);
        $get = $db->get($sql);

        if ($verify !== 1 || empty($get['username'])) {
            return "The email address entered, does not exist.";
        }

        $username = $get['username'];
        $str = rs(8);
        $password = encrypt($username, $str);

        $subject = "{$username} - {$server_title}(Password Recovery)";
        $from = "From: {$server_email}";
        $msg = "{$server_title} Staff:

Someone with the IP: {$ip}, has requested a new password. If this request was not made by you, please login, change your password, and proceed to notify an administrator.

Username: {$username}
New Password: {$str}";

        if (@mail($rawEmail, $subject, $msg, $from)) {
            $db->query("UPDATE {$db_acc}.account SET sha_pass_hash='{$password}' WHERE email='{$email}'");
            return "A new password for the account '{$username}' has been sent to your email address.";
        } else {
            return "Password Recovery Email failed to send, please contact an administrator.";
        }
    }
    return null;
}

class vote_sites
{
    public array $get = [];

    public function __construct()
    {
        global $db, $db_data, $login;

        if (!empty($login)) {
            $sql = $db->query("SELECT id, site_name, site_url, site_img, site_cost FROM {$db_data}.vote_sites");
            while ($get = $db->get($sql)) {
                $this->get[] = $get;
            }
        }
    }
}

function vote()
{
    global $db, $db_data, $db_acc, $login;

    if (!empty($login)) {
        if (isset($_POST['site'])) {
            $site_id = (int)clean($_POST['site']);
            $safeLogin = $db->escape($login);

            $time = time();
            $timer = time() + (60 * 60 * 12);

            $check = $db->query("SELECT id, user, site_id, timer FROM {$db_data}.vote_logs WHERE user='{$safeLogin}' AND site_id='{$site_id}' AND timer >='{$time}' ORDER BY id DESC LIMIT 1");
            if ($db->num($check) !== 1) {
                $sql = $db->query("SELECT id, site_name, site_url, site_img, site_cost FROM {$db_data}.vote_sites WHERE id='{$site_id}'");
                $get = $db->get($sql);

                if ($get) {
                    $site_name = $db->escape($get['site_name']);
                    $site_cost = (int)$get['site_cost'];

                    date_default_timezone_set('US/Pacific');
                    $date = date("l F d, Y @ g:i A");

                    $uvp = $db->query("SELECT username, vp FROM {$db_acc}.account WHERE username='{$safeLogin}'");
                    $gvp = $db->get($uvp);
                    $vp = $site_cost + (int)($gvp['vp'] ?? 0);

                    $db->query("INSERT INTO {$db_data}.vote_logs (user, site_name, site_id, site_cost, date, timer) VALUES ('{$safeLogin}', '{$site_name}', '{$site_id}', '{$site_cost}', '{$date}', '{$timer}')");
                    $db->query("UPDATE {$db_acc}.account SET vp='{$vp}' WHERE username='{$safeLogin}'");
                }

                header("Location: ?page=vote");
                exit;
            } else {
                return "You can only vote for each site once every 12 hours.";
            }
        } else {
            $num = random_int(1, 5);
            return match ($num) {
                1 => "<b>Note:</b> You can vote for each site once every 12 hours.",
                2, 4 => "<b>Note:</b> Voting helps increase the server population.",
                3 => "<b>Note:</b> You get vote points for voting, which you can spend in the item store.",
                default => "<b>Note:</b> Don't want to vote? Donate today! (Donations are appreciated and in return you receive V.I.P points, which you can spend in the item store).",
            };
        }
    }
    return null;
}

function status($port_id, int $type): string
{
    global $ra_host, $port_host;

    $host = ($type === 1) ? $port_host : $ra_host;
    $errno = 0;
    $errstr = '';

    $on_up = @fsockopen((string)$host, (int)$port_id, $errno, $errstr, 1.0);
    if (!$on_up) {
        return "Offline";
    } else {
        fclose($on_up);
        return "Online";
    }
}

class realms
{
    public array $get = [];
    public array $db_error = [];
    public array $aly = [];
    public array $horde = [];
    public array $total = [];
    public array $online = [];

    public function __construct()
    {
        global $db_data, $db, $connect;

        $realm_get = $db->query("SELECT id, rname, type, oid, char_db, port FROM {$db_data}.realms ORDER BY oid");
        while ($realm = $db->get($realm_get)) {
            $this->get[] = $realm;
        }

        foreach ($this->get as $value) {
            $cdb = $value['char_db'];
            $this->online[$cdb] = status($value['port'], 1);

            $aly = "0";
            $horde = "0";
            $total = "0";

            if (!$connect->select_db($cdb)) {
                $db_error = "<br/>Invalid Character DB.";
            } else {
                $db_error = "";

                $sql_aly = $db->query("SELECT race, online FROM `{$cdb}`.characters WHERE online='1' AND (race='1' OR race='3' OR race='4' OR race='7' OR race='11' OR race='22')");
                $aly = (string)$db->num($sql_aly);

                $sql_horde = $db->query("SELECT race, online FROM `{$cdb}`.characters WHERE online='1' AND (race='2' OR race='5' OR race='6' OR race='8' OR race='10' OR race='9')");
                $horde = (string)$db->num($sql_horde);

                $total = (string)((int)$aly + (int)$horde);
            }

            $this->db_error[$cdb] = $db_error;
            $this->aly[$cdb] = $aly;
            $this->horde[$cdb] = $horde;
            $this->total[$cdb] = $total;
        }
    }
}
class unstuck
{
    public array $get = [];
    public array $char = [];
    public array $uchars = [];

    public function __construct()
    {
        global $db, $db_data, $db_acc, $login, $connect;

        if (empty($login)) {
            return;
        }

        $realm_get = $db->query("SELECT id, rname, type, oid, char_db, port FROM {$db_data}.realms ORDER BY oid");
        while ($realm = $db->get($realm_get)) {
            $cdb = $realm['char_db'];
            if ($connect->select_db($cdb)) {
                $this->get[] = $realm;
            }
        }

        $safeLogin = $db->escape($login);
        $acc_data = $db->query("SELECT id, username FROM {$db_acc}.account WHERE username='{$safeLogin}'");
        $acc = $db->get($acc_data);
        $id = (int)($acc['id'] ?? 0);

        foreach ($this->get as $value) {
            $cdb = $value['char_db'];

            if ($connect->select_db($cdb)) {
                $sql = $db->query("SELECT guid, account, name, level FROM `{$cdb}`.characters WHERE account='{$id}'");
                $check = $db->num($sql);

                if ($check !== 0) {
                    while ($get = $db->get($sql)) {
                        $guid = $get['guid'];
                        $this->uchars[] = $get;
                        $this->char[$cdb][$guid] = $get;
                    }
                } else {
                    $this->char[$cdb][1] = ['guid' => '0', 'name' => 'No Characters', 'level' => 'Unknown'];
                }
            }
        }
    }
}

function tool_unstuck()
{
    global $login, $db, $db_data, $db_acc;

    if (!empty($login) && isset($_POST['submit-unstuck']) && isset($_POST['unstuck'])) {
        $data = explode("-", (string)$_POST['unstuck']);
        $realm = (int)clean($data[0] ?? '0');
        $guid = (int)clean($data[1] ?? '0');

        $get_realm = $db->query("SELECT id, char_db FROM {$db_data}.realms WHERE id='{$realm}'");
        $grlm = $db->get($get_realm);
        if (!$grlm) {
            return "Invalid Character Selection.";
        }

        $cdb = $grlm['char_db'];
        $safeLogin = $db->escape($login);

        $sql = $db->query("SELECT `account`.`id`, `account`.`username`, `characters`.`guid`, `characters`.`account` FROM `{$db_acc}`.`account`, `{$cdb}`.`characters` WHERE `account`.`id` = `characters`.`account` AND `account`.`username`='{$safeLogin}' AND `characters`.`guid`='{$guid}'");
        if ($db->num($sql) !== 1) {
            return "Invalid Character Selection.";
        }

        $px = '-14406.599609';
        $py = '419.352997';
        $pz = '22.390306';
        $m = '0';
        $z = '33';

        $db->query("UPDATE `{$cdb}`.characters SET position_x = '{$px}', position_y = '{$py}', position_z = '{$pz}', zone = '{$z}', map = '{$m}' WHERE guid='{$guid}'");
        return "<span style=\"font-size:11px;\">: Selected character, has been unstucked.</span>";
    }
    return null;
}

function tool_revive()
{
    global $login, $db, $db_data, $db_acc;

    if (!empty($login) && isset($_POST['submit-revive']) && isset($_POST['revive'])) {
        $data = explode("-", (string)$_POST['revive']);
        $realm = (int)clean($data[0] ?? '0');
        $guid = (int)clean($data[1] ?? '0');

        $get_realm = $db->query("SELECT id, char_db FROM {$db_data}.realms WHERE id='{$realm}'");
        $grlm = $db->get($get_realm);
        if (!$grlm) {
            return "Invalid Character Selection.";
        }

        $cdb = $grlm['char_db'];
        $safeLogin = $db->escape($login);

        $sql = $db->query("SELECT `account`.`id`, `account`.`username`, `characters`.`guid`, `characters`.`account` FROM `{$db_acc}`.`account`, `{$cdb}`.`characters` WHERE `account`.`id` = `characters`.`account` AND `account`.`username`='{$safeLogin}' AND `characters`.`guid`='{$guid}'");
        if ($db->num($sql) !== 1) {
            return "Invalid Character Selection.";
        }

        $db->query("UPDATE `{$cdb}`.characters SET `drunk`='0', `playerFlags` = playerFlags & ~ 16 WHERE guid='{$guid}'");
        $db->query("DELETE FROM `{$cdb}`.corpse WHERE guid='{$guid}'");
        $db->query("DELETE FROM `{$cdb}`.character_aura WHERE guid='{$guid}'");
        return "<span style=\"font-size:11px;\">: Selected character, has been revived.</span>";
    }
    return null;
}

class online_players
{
    public array $get = [];
    public string $realm_name = '';
    public array $top_10 = [];

    public function __construct()
    {
        global $db, $db_data, $connect;

        if (isset($_GET['page']) && $_GET['page'] === "realm" && isset($_GET['id'])) {
            $id = (int)clean($_GET['id']);

            $get_db = $db->query("SELECT id, rname, char_db FROM {$db_data}.realms WHERE id='{$id}'");
            if ($db->num($get_db) !== 1) {
                $this->realm_name = "Invalid Realm ID";
            } else {
                $gdb = $db->get($get_db);
                $cdb = $gdb['char_db'];
                $this->realm_name = $gdb['rname'];

                if ($connect->select_db($cdb)) {
                    $sql = $db->query("SELECT name, level, race, class, gender FROM `{$cdb}`.characters WHERE online='1'");
                    while ($get = $db->get($sql)) {
                        $this->get[] = $get;
                    }

                    $pvp_get = $db->query("SELECT name, race, class, gender, level, totalKills, todayKills FROM `{$cdb}`.characters ORDER BY totalKills DESC LIMIT 0, 10");
                    while ($pvp = $db->get($pvp_get)) {
                        $this->top_10[] = $pvp;
                    }
                }
            }
        }
    }
}
class store_cat
{
    public array $get = [];
    public array $get1 = [];
    public array $items = [];
    public string $store_cat_rn = '';
    public string $store_cat_cn = '';

    public function __construct()
    {
        global $db, $db_data, $db_acc, $login;

        if (isset($_GET['page']) && isset($_GET['data']) && $_GET['page'] === "store_shop") {
            $data = (string)$_GET['data'];
            if (str_contains($data, "-")) {
                $ndt = explode("-", $data);
                $d1 = (int)(clean($ndt[0] ?? '0') ?: 0);
                $d2 = (int)(clean($ndt[1] ?? '0') ?: 0);
            } else {
                $d1 = 0;
                $d2 = 0;
            }

            $sqli = $db->query("SELECT id, rname, char_db FROM {$db_data}.realms WHERE id='{$d1}'");
            $numi = $db->num($sqli);
            $geti = $db->get($sqli);
            $cdb = $geti['char_db'] ?? '';

            $safeLogin = $db->escape((string)$login);
            $sqla = $db->query("SELECT id, username FROM {$db_acc}.account WHERE username='{$safeLogin}'");
            $geta = $db->get($sqla);
            $acid = (int)($geta['id'] ?? 0);

            if ($numi === 1 && !empty($cdb)) {
                $sqlc = $db->query("SELECT guid, account, name FROM `{$cdb}`.characters WHERE account='{$acid}' AND guid='{$d2}'");
                $numc = $db->num($sqlc);
                $getc = $db->get($sqlc);

                if ($numc === 1 && $getc) {
                    $this->store_cat_cn = $getc['name'];
                } else {
                    $this->store_cat_cn = "Invalid Character";
                    $d2 = 0;
                }
            } else {
                $this->store_cat_cn = "Invalid Character";
                $d2 = 0;
            }

            if ($numi === 0) {
                $d1 = 0;
            }

            if ($d1 !== 0 && $geti) {
                $this->store_cat_rn = $geti['rname'];

                $sql = $db->query("SELECT id, cname, oid, realm FROM {$db_data}.store_categories WHERE realm='{$d1}' ORDER BY oid");
                while ($get = $db->get($sql)) {
                    $this->get1[] = $get;
                    $id = $get['id'];

                    $sqln = $db->query("SELECT sid, name, display, item, ctype, cost, amount, parent_category FROM {$db_data}.store_items WHERE parent_category='{$id}'");
                    while ($getn = $db->get($sqln)) {
                        $ct = (int)$getn['ctype'];
                        $this->items[$id][$getn['sid']] = $getn;
                        $this->items[$id][$getn['sid']]['ctype'] = ($ct === 1) ? "Vote" : "V.I.P";
                    }

                    $sqlnCheck = $db->query("SELECT sid, parent_category FROM {$db_data}.store_items WHERE parent_category='{$id}' LIMIT 1");
                    if ($getnCheck = $db->get($sqlnCheck)) {
                        $cid = $getnCheck['parent_category'];
                        $sql1 = $db->query("SELECT id, cname, oid, realm FROM {$db_data}.store_categories WHERE id='{$cid}' AND realm='{$d1}' ORDER BY oid");
                        while ($get1 = $db->get($sql1)) {
                            $this->get[] = $get1;
                        }
                    }
                }
            } else {
                $this->store_cat_rn = "Invalid Realm ID";
            }
        }
    }
}

function add_to_cart(): void
{
    global $db, $db_data, $db_acc, $login;

    if ((isset($_POST['atc']) || isset($_POST['rfc'])) && isset($_GET['page']) && isset($_GET['data']) && $_GET['page'] === "store_shop") {
        $data = (string)$_GET['data'];
        if (str_contains($data, "-")) {
            $ndt = explode("-", $data);
            $d1 = (int)(clean($ndt[0] ?? '0') ?: 0);
            $d2 = (int)(clean($ndt[1] ?? '0') ?: 0);
        } else {
            $d1 = 0;
            $d2 = 0;
        }

        $sqli = $db->query("SELECT id, rname, char_db FROM {$db_data}.realms WHERE id='{$d1}'");
        $numi = $db->num($sqli);
        $geti = $db->get($sqli);
        $cdb = $geti['char_db'] ?? '';

        $safeLogin = $db->escape((string)$login);
        $sqla = $db->query("SELECT id, username FROM {$db_acc}.account WHERE username='{$safeLogin}'");
        $geta = $db->get($sqla);
        $acid = (int)($geta['id'] ?? 0);

        if ($numi === 1 && !empty($cdb)) {
            $sqlc = $db->query("SELECT guid, account, name FROM `{$cdb}`.characters WHERE account='{$acid}' AND guid='{$d2}'");
            if ($db->num($sqlc) === 1) {
                $item = (int)clean($_POST['item_id'] ?? '0');
                $parent = (int)clean($_POST['parent'] ?? '0');

                if (isset($_POST['atc'])) {
                    $db->query("INSERT INTO {$db_data}.cart (`realm`, `account`, `character`, `item`, `parent`) VALUES ('{$d1}', '{$acid}', '{$d2}', '{$item}', '{$parent}')");
                } elseif (isset($_POST['rfc'])) {
                    $db->query("DELETE FROM {$db_data}.cart WHERE id='{$item}' AND account='{$acid}'");
                }
            }
        }

        header("Location: ?page=store_shop&data=" . urlencode($data));
        exit;
    }
}

class view_cart
{
    public array $get = [];
    public array $item = [];
    public int $vote_sum = 0;
    public int $vip_sum = 0;

    public function __construct()
    {
        global $db, $db_data, $db_acc, $login;

        if (isset($_GET['page']) && isset($_GET['data']) && $_GET['page'] === "store_shop" && !empty($login)) {
            $safeLogin = $db->escape($login);
            $sqla = $db->query("SELECT id, username FROM {$db_acc}.account WHERE username='{$safeLogin}'");
            $geta = $db->get($sqla);
            $acid = (int)($geta['id'] ?? 0);

            $data = (string)$_GET['data'];
            if (str_contains($data, "-")) {
                $ndt = explode("-", $data);
                $d1 = (int)(clean($ndt[0] ?? '0') ?: 0);
                $d2 = (int)(clean($ndt[1] ?? '0') ?: 0);
            } else {
                $d1 = 0;
                $d2 = 0;
            }

            $sqlc = $db->query("SELECT `id`, `realm`, `account`, `character`, `item`, `parent` FROM {$db_data}.cart WHERE account='{$acid}' AND realm='{$d1}' AND `character`='{$d2}'");
            while ($getc = $db->get($sqlc)) {
                $sqli = $db->query("SELECT sid, name, display, item, ctype, cost, amount, parent_category FROM {$db_data}.store_items WHERE sid='{$getc['item']}' AND parent_category='{$getc['parent']}'");
                $this->item = $getc;

                while ($geti = $db->get($sqli)) {
                    $ct = (int)$geti['ctype'];
                    $this->get[$getc['id']] = $geti;
                    $this->get[$getc['id']]['cid'] = $getc['id'];
                    $this->get[$getc['id']]['ctype'] = ($ct === 1) ? "Vote" : "V.I.P";

                    if ($ct === 1) {
                        $this->vote_sum += (int)$geti['cost'];
                    } elseif ($ct === 2) {
                        $this->vip_sum += (int)$geti['cost'];
                    }
                }
            }
        }
    }
}
function shop_data(): ?string
{
    if (isset($_GET['page']) && $_GET['page'] === "store_shop") {
        return $_GET['data'] ?? null;
    }
    return null;
}

function exe_send(string $command, $rpt)
{
    global $ra_host, $ra_user, $ra_pass;

    if (!class_exists('SoapClient')) {
        return "PHP SOAP extension is not enabled.";
    }

    try {
        $conn = new SoapClient(null, [
            'location' => "http://{$ra_host}:{$rpt}/",
            'uri'      => 'urn:TC',
            'style'    => SOAP_RPC,
            'login'    => $ra_user,
            'password' => $ra_pass,
        ]);

        $conn->executeCommand(new SoapParam($command, "command"));
    } catch (Exception $e) {
        return $e->getMessage();
    }

    return true;
}

function purchase(): void
{
    if (isset($_GET['page']) && isset($_POST['purchase']) && !empty($_POST['shop_data']) && $_GET['page'] === "store_shop") {
        global $db, $db_data, $db_acc, $login;

        date_default_timezone_set('US/Pacific');
        $date = date("l F d, Y @ g:i A");
        $safeLogin = $db->escape((string)$login);

        $data = (string)$_POST['shop_data'];
        $d1 = 0;
        $d2 = 0;

        if (str_contains($data, "-")) {
            $ndt = explode("-", $data);
            $d1 = (int)(clean($ndt[0] ?? '0') ?: 0); // Realm
            $d2 = (int)(clean($ndt[1] ?? '0') ?: 0); // Character
        }

        $sqlr = $db->query("SELECT id, char_db, port, ra_port FROM {$db_data}.realms WHERE id='{$d1}'");
        if ($db->num($sqlr) !== 1) {
            $body = "Your recent purchase via the Item Store could not be processed, because the selected realm is Invalid.
Your purchase will be flagged and reviewed by an administrator.

[b]Error ID: FIR{$d1}-{$d2}[/b]";
            smsg("Admin", (string)$login, "Item Store - Failed Purchase", $body);
            $safeBody = $db->escape($body);
            $db->query("INSERT INTO {$db_data}.store_log (body, eid, acc_id, char_id, date) VALUES ('{$safeBody}', 'FIR', '{$d1}', '{$d2}', '{$date}')");
            header("Location: ?page=inbox#top");
            exit;
        }

        $getr = $db->get($sqlr);
        $rpt = $getr['ra_port'];
        $cdb = $getr['char_db'];

        if (status($rpt, 2) !== "Online") {
            $body = "Your recent purchase via the Item Store could not be processed, because the selected realm is offline.
Your purchase will be flagged and reviewed by an administrator.

[b]Error ID: FRO{$d1}-{$d2}[/b]";
            smsg("Admin", (string)$login, "Item Store - Failed Purchase", $body);
            $safeBody = $db->escape($body);
            $db->query("INSERT INTO {$db_data}.store_log (body, eid, acc_id, char_id, date) VALUES ('{$safeBody}', 'FRO', '{$d1}', '{$d2}', '{$date}')");
            header("Location: ?page=inbox#top");
            exit;
        }

        $sqlc = $db->query("SELECT `account`.`id`, `account`.`username`, `characters`.`guid`, `characters`.`account` FROM `{$db_acc}`.`account`, `{$cdb}`.`characters` WHERE `account`.`id` = `characters`.`account` AND `characters`.`guid` = '{$d2}' AND `account`.`username` = '{$safeLogin}'");
        if ($db->num($sqlc) !== 1) {
            $body = "Your recent purchase via the Item Store could not be processed, because the selected character is invalid.
Your purchase will be flagged and reviewed by an administrator.

[b]Error ID: FIC{$d1}-{$d2}[/b]";
            smsg("Admin", (string)$login, "Item Store - Failed Purchase", $body);
            $safeBody = $db->escape($body);
            $db->query("INSERT INTO {$db_data}.store_log (body, eid, acc_id, char_id, date) VALUES ('{$safeBody}', 'FIC', '{$d1}', '{$d2}', '{$date}')");
            header("Location: ?page=inbox#top");
            exit;
        }

        $sqla = $db->query("SELECT id, username, vp, dp FROM {$db_acc}.account WHERE username='{$safeLogin}'");
        $geta = $db->get($sqla);
        $ovp = (int)($geta['vp'] ?? 0);
        $odp = (int)($geta['dp'] ?? 0);
        $id = (int)($geta['id'] ?? 0);

        $sqli = $db->query("SELECT `realm`, `account`, `character`, `item` FROM {$db_data}.cart WHERE `realm`='{$d1}' AND `account`='{$id}' AND `character`='{$d2}'");
        if ($db->num($sqli) <= 0) {
            $body = "Your recent purchase via the Item Store could not be processed, because your cart is empty.
Your purchase will be flagged and reviewed by an administrator.

[b]Error ID: FEC{$d1}-{$d2}[/b]";
            smsg("Admin", (string)$login, "Item Store - Failed Purchase", $body);
            $safeBody = $db->escape($body);
            $db->query("INSERT INTO {$db_data}.store_log (body, eid, acc_id, char_id, date) VALUES ('{$safeBody}', 'FEC', '{$d1}', '{$d2}', '{$date}')");
            header("Location: ?page=inbox#top");
            exit;
        }

        $vcart = new view_cart();
        $tvc = $vcart->vote_sum;
        $tdc = $vcart->vip_sum;

        if ($tvc > $ovp || $tdc > $odp) {
            $body = "Your recent purchase via the Item Store could not be processed, because the total cost exceeds the amount of Vote / V.I.P points on your account. Your purchase will be flagged and reviewed by an administrator.

[b]Error ID: FIF{$d1}-{$d2}[/b]";
            smsg("Admin", (string)$login, "Item Store - Failed Purchase", $body);
            $safeBody = $db->escape($body);
            $db->query("INSERT INTO {$db_data}.store_log (body, eid, acc_id, char_id, date) VALUES ('{$safeBody}', 'FIF', '{$d1}', '{$d2}', '{$date}')");
            header("Location: ?page=inbox#top");
            exit;
        }

        $sit = [];
        $trid = rs(12);
        while ($geti = $db->get($sqli)) {
            $itemSid = (int)$geti['item'];
            $sqlip = $db->query("SELECT sid, name, display, item, amount FROM {$db_data}.store_items WHERE sid = '{$itemSid}'");
            while ($getip = $db->get($sqlip)) {
                $items = explode(',', (string)$getip['item']);
                foreach ($items as $itd) {
                    $itdClean = trim($itd);
                    if ($itdClean !== '') {
                        $sit[] = "{$itdClean}[:{$getip['amount']}],";
                    }
                }
            }
        }

        $status = 2;
        $subject = "Item Store Purchase";
        $text = "Thank You, for your purchase.";

        $sql_char = $db->query("SELECT guid, name FROM `{$cdb}`.characters WHERE guid='{$d2}'");
        $chars = $db->get($sql_char);
        $char = $chars['name'] ?? '';

        foreach ($sit as $cart) {
            $send = "send items {$char} \"{$subject}\" \"{$text}\" {$cart}";
            $result = exe_send($send, $rpt);
            if ($result === true) {
                $status = 1;
            }
        }

        if ($status === 1) {
            $vp = $ovp - $tvc;
            $dp = $odp - $tdc;

            $db->query("UPDATE {$db_acc}.account SET vp='{$vp}', dp='{$dp}' WHERE username='{$safeLogin}'");
            $db->query("INSERT INTO {$db_data}.store_log (trs_id) VALUES ('{$trid}')");

            $sql_cs = $db->query("SELECT `store_items`.`sid`, `store_items`.`name`, `store_items`.`item`, `cart`.`realm`, `cart`.`character`, `cart`.`item` FROM `{$db_data}`.`store_items`, `{$db_data}`.`cart` WHERE `cart`.`realm`='{$d1}' AND `cart`.`character`='{$d2}' AND `store_items`.`sid`=`cart`.`item`");
            while ($gcs = $db->get($sql_cs)) {
                $itemId = $gcs['item'];
                $itn = $db->escape($gcs['name']);

                $sql_pi1 = $db->query("SELECT trs_id, prc_items FROM {$db_data}.store_log WHERE trs_id='{$trid}'");
                $pi_get = $db->get($sql_pi1);

                $curr_items = empty($pi_get['prc_items']) ? "" : "{$pi_get['prc_items']},";
                $db->query("UPDATE {$db_data}.store_log SET prc_items='{$curr_items}{$itemId}-{$itn}' WHERE trs_id='{$trid}'");
            }

            $db->query("DELETE FROM {$db_data}.cart WHERE `realm`='{$d1}' AND `character`='{$d2}' AND `account`='{$id}'");

            $sql_iul = $db->query("SELECT trs_id, prc_items FROM {$db_data}.store_log WHERE trs_id='{$trid}'");
            $iul_get = $db->get($sql_iul);
            $all_pits = $iul_get['prc_items'] ?? '';

            $body = "Your recent purchase via the Item Store has been processed, and all items have been sent via In-Game Mail.
[b]Transaction ID:[/b] [i]{$trid}[/i]

[b]Purchased Items:[/b] {$all_pits}.
[i]The numbers related to the items above are unique id(s), not quantity purchased.[/i]

Total Cost: Vote Points: {$tvc}, V.I.P Points: {$tdc}.";
            smsg("Admin", (string)$login, "Item Store - Purchase Receipt", $body);

            $safeBody = $db->escape($body);
            $db->query("UPDATE {$db_data}.store_log SET body='{$safeBody}', eid='Success', acc_id='{$d1}', char_id='{$d2}', date='{$date}' WHERE trs_id='{$trid}'");
            header("Location: ?page=inbox#top");
            exit;
        } else {
            $body = "Your recent purchase via the Item Store could not be processed.
Your purchase will be flagged and reviewed by an administrator.

[b]Error ID: FTNE{$d1}-{$d2}[/b]";
            smsg("Admin", (string)$login, "Item Store - Failed Purchase", $body);
            $safeBody = $db->escape($body);
            $db->query("INSERT INTO {$db_data}.store_log (body, eid, acc_id, char_id, date) VALUES ('{$safeBody}', 'FTNE', '{$d1}', '{$d2}', '{$date}')");
            header("Location: ?page=inbox#top");
            exit;
        }
    }
}
