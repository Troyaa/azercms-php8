<?php
if (!defined('ACMS')) {
    header("Location: ../../../");
    exit;
}

class step_1
{
    public string $connect = '';
    public string $con1 = '';
    public string $con2 = '';

    public string $host1 = '';
    public string $host2 = '';
    public string $msuser = '';
    public string $mspass = '';
    public string $db1 = '';
    public string $db2 = '';

    public function __construct()
    {
        if (isset($_POST['save1'])) {
            $pthost = $_POST['pthost'] ?? '';
            $mshost = $_POST['mshost'] ?? '';
            $msuser = $_POST['msuser'] ?? '';
            $mspass = $_POST['mspass'] ?? '';
            $cmsdb  = $_POST['cmsdb'] ?? '';
            $accdb  = $_POST['accdb'] ?? '';

            mysqli_report(MYSQLI_REPORT_OFF);
            $connect = @new mysqli($mshost, $msuser, $mspass);

            if ($connect->connect_errno) {
                $this->connect = '
                <div class="mc">
                  <div style="padding:8px;">
                    <b>Warning:</b> Mysql Connection Failed (' . htmlspecialchars($connect->connect_error) . '). Please go back to <b><a href="./?page=install">Step 1</a></b>.
                  </div>
                </div>
                ';
            } elseif (!$connect->select_db($cmsdb)) {
                $this->con1 = '
                <div class="mc">
                  <div style="padding:8px;">
                    <b>Warning:</b> Invalid CMS Database. Please go back to <b><a href="./?page=install">Step 1</a></b>.
                  </div>
                </div>
                ';
            } elseif (!$connect->select_db($accdb)) {
                $this->con2 = '
                <div class="mc">
                  <div style="padding:8px;">
                    <b>Warning:</b> Invalid Account Database. Please go back to <b><a href="./?page=install">Step 1</a></b>.
                  </div>
                </div>
                ';
            } else {
                $this->host1  = $pthost;
                $this->host2  = $mshost;
                $this->msuser = $msuser;
                $this->mspass = $mspass;
                $this->db1    = $cmsdb;
                $this->db2    = $accdb;
            }
        }
    }
    public function tables(): string
    {
        if (empty($this->host2) || empty($this->msuser) || empty($this->db1) || empty($this->db2)) {
            return "";
        }

        mysqli_report(MYSQLI_REPORT_OFF);
        $connect = @new mysqli($this->host2, $this->msuser, $this->mspass);
        if ($connect->connect_errno) {
            return "";
        }

        $accdb = $connect->real_escape_string($this->db2);

        $connect->query("ALTER TABLE `{$accdb}`.account ADD COLUMN rank INT(32) DEFAULT 0");
        $connect->query("ALTER TABLE `{$accdb}`.account ADD COLUMN staff_id INT(32) DEFAULT 0");
        $connect->query("ALTER TABLE `{$accdb}`.account ADD COLUMN vp VARCHAR(32) DEFAULT '0'");
        $connect->query("ALTER TABLE `{$accdb}`.account ADD COLUMN dp VARCHAR(32) DEFAULT '0'");
        $connect->query("ALTER TABLE `{$accdb}`.account ADD COLUMN isactive INT(32) DEFAULT 0");
        $connect->query("ALTER TABLE `{$accdb}`.account ADD COLUMN activation VARCHAR(255) DEFAULT NULL");

        $connect->select_db($this->db1);

        $connect->query("CREATE TABLE IF NOT EXISTS `acp_styles` (`id` int(32) NOT NULL AUTO_INCREMENT, `path` varchar(64) DEFAULT NULL, `install` int(32) DEFAULT NULL, `active` int(32) DEFAULT NULL, PRIMARY KEY (`id`)) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8");
        $connect->query("INSERT IGNORE INTO `acp_styles` VALUES (1, 'v3-default', 1, 1)");

        $connect->query("CREATE TABLE IF NOT EXISTS `cart` (`id` int(32) NOT NULL AUTO_INCREMENT, `realm` int(32) DEFAULT NULL, `account` varchar(84) DEFAULT NULL, `character` varchar(84) DEFAULT NULL, `item` int(32) DEFAULT NULL, `parent` int(32) DEFAULT NULL, PRIMARY KEY (`id`)) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8");

        $connect->query("CREATE TABLE IF NOT EXISTS `clog` (`id` int(32) NOT NULL AUTO_INCREMENT, `title` varchar(64) DEFAULT NULL, `author` varchar(64) DEFAULT NULL, `body` longtext, `date` varchar(32) DEFAULT NULL, PRIMARY KEY (`id`)) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8");
        $connect->query("INSERT IGNORE INTO `clog` VALUES (1, 'Test', 'Azer', 'Test Post', 'November 30, 2012')");

        $connect->query("CREATE TABLE IF NOT EXISTS `global` (`global_title` varchar(64) NOT NULL DEFAULT '', `email_activation` int(32) DEFAULT '0', `login` int(32) DEFAULT NULL, `copyright` varchar(64) DEFAULT NULL, `realmlist` varchar(64) DEFAULT NULL, `server_email` varchar(64) DEFAULT NULL, `domain` varchar(64) DEFAULT NULL, `server_title` varchar(64) DEFAULT NULL, `expansion` int(32) DEFAULT NULL, PRIMARY KEY (`global_title`)) ENGINE=InnoDB DEFAULT CHARSET=utf8");

        $connect->query("CREATE TABLE IF NOT EXISTS `login_log` (`id` int(32) NOT NULL AUTO_INCREMENT, `username` varchar(64) DEFAULT NULL, `ip` varchar(64) DEFAULT NULL, `date` varchar(64) DEFAULT NULL, `status` varchar(32) DEFAULT NULL, `lty` varchar(32) DEFAULT NULL, PRIMARY KEY (`id`)) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8");

        $connect->query("CREATE TABLE IF NOT EXISTS `messages` (`id` int(32) NOT NULL AUTO_INCREMENT, `title` varchar(84) DEFAULT NULL, `body` longtext, `sender` varchar(64) DEFAULT NULL, `user` varchar(64) DEFAULT NULL, `date` varchar(64) DEFAULT NULL, `unread` int(32) DEFAULT '1', `inbox_copy` int(32) DEFAULT '1', `outbox_copy` int(32) DEFAULT '1', PRIMARY KEY (`id`)) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8");

        $connect->query("CREATE TABLE IF NOT EXISTS `news` (`id` int(32) NOT NULL AUTO_INCREMENT, `title` varchar(64) DEFAULT NULL, `author` varchar(64) DEFAULT NULL, `body` longtext, `date` varchar(32) DEFAULT NULL, `avatar` varchar(150) DEFAULT NULL, PRIMARY KEY (`id`)) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8");
        $connect->query("INSERT IGNORE INTO `news` VALUES (1, 'Welcome to Azer CMS V3.0', 'Azer', 'First Post.', 'November 30, 2012', 'a3')");

        $connect->query("CREATE TABLE IF NOT EXISTS `realms` (`id` int(32) NOT NULL AUTO_INCREMENT, `rname` varchar(84) DEFAULT NULL, `type` varchar(84) DEFAULT NULL, `oid` int(32) DEFAULT NULL, `char_db` varchar(84) DEFAULT NULL, `port` int(32) DEFAULT NULL, `ra_port` int(32) DEFAULT NULL, PRIMARY KEY (`id`)) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8");

        $connect->query("CREATE TABLE IF NOT EXISTS `shouts` (`id` int(32) NOT NULL AUTO_INCREMENT, `author` varchar(64) DEFAULT NULL, `body` longtext, `date` varchar(64) DEFAULT NULL, PRIMARY KEY (`id`)) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8");

        $connect->query("CREATE TABLE IF NOT EXISTS `store_categories` (`id` int(32) NOT NULL AUTO_INCREMENT, `cname` varchar(64) DEFAULT NULL, `oid` int(32) DEFAULT NULL, `realm` int(32) DEFAULT NULL, PRIMARY KEY (`id`)) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8");
        $connect->query("INSERT IGNORE INTO `store_categories` VALUES (1, 'Vote Items', 1, 1)");
        $connect->query("INSERT IGNORE INTO `store_categories` VALUES (2, 'V.I.P Items', 2, 1)");

        $connect->query("CREATE TABLE IF NOT EXISTS `store_items` (`sid` int(32) NOT NULL AUTO_INCREMENT, `name` varchar(64) DEFAULT NULL, `display` varchar(64) DEFAULT NULL, `item` varchar(128) DEFAULT NULL, `ctype` int(32) DEFAULT NULL, `cost` varchar(32) DEFAULT NULL, `amount` int(32) DEFAULT NULL, `parent_category` int(32) DEFAULT NULL, PRIMARY KEY (`sid`)) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8");
        $connect->query("INSERT IGNORE INTO `store_items` VALUES (1, 'Hearthstone', '6948', '6948', 1, '0', 1, 1)");
        $connect->query("INSERT IGNORE INTO `store_items` VALUES (2, 'Hearthstone', '6948', '6948', 2, '0', 1, 2)");

        $connect->query("CREATE TABLE IF NOT EXISTS `store_log` (`id` int(32) NOT NULL AUTO_INCREMENT, `body` longtext, `eid` varchar(64) DEFAULT NULL, `acc_id` int(32) DEFAULT NULL, `char_id` int(32) DEFAULT NULL, `date` varchar(84) DEFAULT NULL, `trs_id` varchar(255) DEFAULT NULL, `prc_items` varchar(255) DEFAULT NULL, PRIMARY KEY (`id`)) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8");

        $connect->query("CREATE TABLE IF NOT EXISTS `styles` (`id` int(32) NOT NULL AUTO_INCREMENT, `path` varchar(64) DEFAULT NULL, `install` int(32) DEFAULT NULL, `active` int(32) DEFAULT NULL, PRIMARY KEY (`id`)) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8");
        $connect->query("INSERT IGNORE INTO `styles` VALUES (1, 'v3-default', 1, 1)");

        $connect->query("CREATE TABLE IF NOT EXISTS `vip_log` (`id` int(32) NOT NULL AUTO_INCREMENT, `body` longtext, PRIMARY KEY (`id`)) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8");

        $connect->query("CREATE TABLE IF NOT EXISTS `vote_logs` (`id` int(32) NOT NULL AUTO_INCREMENT, `user` varchar(84) DEFAULT NULL, `site_name` varchar(64) DEFAULT NULL, `site_id` int(32) DEFAULT NULL, `site_cost` varchar(32) DEFAULT NULL, `date` varchar(84) DEFAULT NULL, `timer` varchar(64) DEFAULT NULL, PRIMARY KEY (`id`)) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8");

        $connect->query("CREATE TABLE IF NOT EXISTS `vote_sites` (`id` int(32) NOT NULL AUTO_INCREMENT, `site_name` varchar(64) DEFAULT NULL, `site_url` varchar(84) DEFAULT NULL, `site_img` varchar(255) DEFAULT NULL, `site_cost` varchar(32) DEFAULT NULL, PRIMARY KEY (`id`)) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8");

        return "";
    }
}

$step_1_obj = new step_1();

$step_1 = [
    "connect" => $step_1_obj->connect,
    "con1"    => $step_1_obj->con1,
    "con2"    => $step_1_obj->con2,
    "host1"   => $step_1_obj->host1,
    "host2"   => $step_1_obj->host2,
    "msuser"  => $step_1_obj->msuser,
    "mspass"  => $step_1_obj->mspass,
    "db1"     => $step_1_obj->db1,
    "db2"     => $step_1_obj->db2,
    "tables"  => $step_1_obj->tables(),
];

return $step_1;
