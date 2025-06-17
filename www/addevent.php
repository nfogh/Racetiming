<?php
require '_init.php';
require '_adminpage.php';

$title = 'Add event';
$masthead_image = 'assets/images/masthead.jpg';
$masthead_text = "Race admin";

require '_header.php';

if (!isset($_POST['numberid']))
    exit("Missing numberid parameter");
$numberid = $_POST["numberid"];

if (!isset($_POST['timestamp']))
    exit("Missing timestamp parameter");
$timestamp = $_POST["timestamp"];

if (!isset($_POST['msecs']))
    exit("Missing msecs parameter");
$msecs = $_POST["msecs"];

if (!isset($_POST['event']))
    exit("Missing event parameter");
$event = $_POST["event"];

$stmt = $sqlite->prepare("
INSERT INTO
    events
    (numberid, timestamp, msecs, event)
VALUES
    (:numberid, :timestamp, :msecs, :event)");
    $stmt->bindValue("numberid", $numberid);
    $stmt->bindValue("timestamp", $timestamp);
    $stmt->bindValue("msecs", $msecs);
    $stmt->bindValue("event", $event);
     if ($stmt->execute($sql)) {
         printf("<div class='callout large success'>Inserted event</div>");
     } else {
         printf("<div class='callout large alert'>Error {$sqlite->errorInfo()}. SQL: {$sql}</div>");
    }
?>

<?php require "listevents.php" ?>

<?php require "insertevent.php" ?>

<?php require '_footer.php' ?>
