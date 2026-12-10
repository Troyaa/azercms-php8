<?php if(!defined('ACMS')){ header("Location: ../../../"); }

class changelog
{
  public $get = array();
  
  public function __construct()
  {
    global $db, $db_data;
    include("./core/modules/changelog/config.php");
    
    $sql = $db->query("SELECT id, title, author, body, date FROM $db_data.clog ORDER BY id DESC LIMIT $config_limit");
    while($get = $db->get($sql))
    {
      $get['body'] = nl2br(bbcode($get['body']));
      $this->get[] = $get;
    }
  }
}

$change = new changelog;
$change = array(
  "list" => $change->get,
);
return $change;
?>
