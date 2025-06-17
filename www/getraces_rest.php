<?php
    require '_init.php';

if (!isset($_GET['apikey']))
    exit("Missing apikey parameter");

$apikey = $_GET["apikey"];

$stmt = $sqlite->prepare("
    SELECT 
      races.name as name,
      races.id as id
    FROM
      races
    JOIN
      permissions ON (permissions.raceid = races.id)
    JOIN
      rest_api_keys ON (rest_api_keys.adminid = permissions.adminid)
      WHERE
        rest_api_keys.api_key = :apikey");

$stmt->bindValue("apikey", $apikey);
$data = array();
if ($res = $stmt->execute()) {
    while ($row = $res->fetchArray(SQLITE3_ASSOC))
        $data[] = $row;
    echo "{ \"races\": " . json_encode($data) . " }";
} else {
    printf("Error " . $sqlite->errorInfo() . ". SQL: " . $sql);
}

?>
