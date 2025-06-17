<?php
require "_init.php";

if (!isset($_POST['apikey']))
    exit("{ \"addevent\": \"error: Missing apikey parameter\" }");

$apikey = $_POST["apikey"];

if (!isset($_POST['numberid']))
    exit("{ \"addevent\": \"error: Missing numberid parameter\" }");
         
$numberid = $_POST["numberid"];

$stmt = $sqlite->prepare("
    SELECT 
        numbers.id
    FROM numbers
    JOIN permissions ON (numbers.raceid = permissions.raceid)
    JOIN rest_api_keys ON (rest_api_keys.adminid = permissions.adminid) 
    WHERE rest_api_keys.api_key = :apikey AND numbers.id=:numberid");
$stmt->bindValue("apikey", $apikey);
$stmt->bindValue("numberid", $numberid);

if ($res = $stmt->execute()) {
    if (!$res->fetchArray()) {
        printf('PERMISSION DENIED');
        exit();
    }
} else {
    exit("{ \"addevent\": \"error {$sqlite->errorInfo()}\" }");
}

if (!isset($_POST['timestamp']))
    exit("{ \"addevent\": \"error: Missing timestamp parameter\" }");
$timestamp = $_POST["timestamp"];

if (!isset($_POST['msecs']))
    exit("{ \"addevent\": \"error: Missing msecs parameter\" }");
$msecs = $_POST["msecs"];

if (!isset($_POST['event']))
    exit("{ \"addevent\": \"error: Missing event parameter\" }");
$event = $_POST["event"];

$stmt = $sqlite->prepare("INSERT INTO events (numberid, timestamp, msecs, event) VALUES (:numberid, :timestamp, :msecs, :event)");
$stmt->bindValue("numberid", $numberid);
$stmt->bindValue("timestamp", $timestamp);
$stmt->bindValue("msecs", $msecs);
$stmt->bindValue("event", $event);

if ($stmt->execute()) {
    exit("{ \"addevent\": \"success\" }");
} else {
    exit("{ \"addevent\": \"error: {$sqlite->errorInfo()}\" }");
}
?>
