<?php
require 'db.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id > 0) {
    t11_delete_item($id);
}

header("Location: list.php?msg=deleted");
exit;
?>
