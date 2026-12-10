<?php
if (!defined('ACMS')) {
    header("Location: ../../");
    exit;
}

// Define Parser
$replace = new style();

#- Module Include
$location = "./core/install";
$mod_file = [];

if (is_dir($location)) {
    $modules = scandir($location);
    if (is_array($modules)) {
        foreach ($modules as $value) {
            if ($value !== "." && $value !== ".." && $value !== "index.php") {
                $modIndex = "{$location}/{$value}/index.php";
                if (is_dir("{$location}/{$value}") && file_exists($modIndex)) {
                    $mod_key = str_replace(".php", "", $value);
                    ob_start();
                    $ret = include $modIndex;
                    $output = ob_get_clean();
                    $mod_file[$mod_key] = ($output !== '' && $output !== false) ? $output : ($ret !== 1 ? $ret : '');
                }
            }
        }
    }
}

// Page System
function install_page(): string
{
    $page = "home";
    if (isset($_GET['page'])) {
        $cleaned = clean($_GET['page']);
        if (!empty($cleaned)) {
            $page = $cleaned;
        }
    }

    $file = "./install/pages/{$page}.php";

    if (file_exists($file)) {
        return (string)file_get_contents($file);
    } else {
        return "Missing Install Page -> ./install/pages/" . htmlspecialchars($page) . ".php";
    }
}

$data = [
    "title"  => "Azer CMS V3.0 &bull; Installer",
    "page"   => install_page(),
    "module" => $mod_file,
];
