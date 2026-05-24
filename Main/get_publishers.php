<?php
include "../connection.php";
header('Content-Type: application/json');

$rs = Database::search("SELECT publisher_id, publisher_name FROM publisher WHERE deleted_at IS NULL ORDER BY publisher_id DESC");

$publishers = [];
while ($row = $rs->fetch_assoc()) {
    $publishers[] = $row;
}

echo json_encode($publishers);
