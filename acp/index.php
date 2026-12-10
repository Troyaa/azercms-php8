<?php
define("ACMS", true);
#- Include Code & Page Generated Time Script By Danniehansen @ Quad-Line.com

if (file_exists("../install")) {
    die("Please install Azer CMS V3.0 to access the Admin Control Panel.");
}

$starttime = microtime(true);

#- Includes Needed
$includes = [
    "../core/config/config.php",
    "../core/lib/sql.php",
    "../core/lib/global.php",
    "../core/inc/login.php",
    "../core/acp_inc/functions.php",
    "../core/parser/template.php",
    "../core/parser/acp.php",
];

$error_inc = [];
foreach ($includes as $include) {
    $inc = (!empty($include) ? include($include) : false);

    if ($include === "../core/config/config.php" && $inc) {
        if (empty($debug) || $debug == 0) {
            error_reporting(0);
            ini_set('display_errors', '0');
        } else {
            error_reporting(E_ALL);
            ini_set('display_errors', '1');
        }

        mysqli_report(MYSQLI_REPORT_OFF);
        $connect = new mysqli($db_host, $db_user, $db_pass);

        if ($connect->connect_errno) {
            if (empty($debug) || $debug == 0) {
                die("Mysql Connect Error: Oops, something went wrong. (Enable debug mode for an error list).");
            } else {
                die($connect->connect_error);
            }
        }
    }

    if (!$inc) {
        $error_inc[] = $include;
    }
}

if (!empty($error_inc)) {
    $content = "One or more Core files are missing:<br /><table><tr><td><b>Path:</b></td></tr>";
    foreach ($error_inc as $error) {
        $content .= '<tr><td>' . htmlspecialchars($error) . '</td></tr>';
    }
    $content .= '</table>';
    die($content);
}

$sql = $db->query("SELECT id, path, install, active FROM {$db_data}.acp_styles WHERE install='1' AND active='1' ORDER BY id DESC LIMIT 1");
$get = $db->get($sql);

if (empty($admin)) {
    $style = "./styles/login/index.php";
    if (file_exists($style)) {
        $file = bbcode(logged(file_get_contents($style)));
        echo $replace->parse($file, $data);
    } else {
        die("The Login System is missing.");
    }
} else {
    $acpPath = $get['path'] ?? '';
    $style = "./styles/" . $acpPath . "/index.php";

    if (!empty($acpPath) && file_exists($style)) {
        if ($acpPath !== "global" && $acpPath !== "login") {
            $file = bbcode(logged(file_get_contents($style)));
            echo $replace->parse($file, $data);
        } else {
            die("The global & login folder(s) are CMS file, please install a valid style.");
        }
    } else {
        die("The style @ " . htmlspecialchars($style) . " doesn't exist or is missing the index file.");
    }
}

$totaltime = round(microtime(true) - $starttime, 5);
echo "<!-- Page Generated In {$totaltime} Seconds (ACMS V3.0) -->";
