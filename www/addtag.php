<?php
require '_init.php';
require '_adminpage.php';

$title = 'Add RFID Tag';
$masthead_image = 'assets/images/masthead.jpg';
$masthead_text = "Race admin";

require '_header.php';
?>

<?php
$tid = $_POST["tid"];

$numberid = $_POST["numberid"];

$stmt = $sqlite->prepare("INSERT INTO tags (tid, numberid) VALUES (:tid, :numberid)");
$stmt->bindValue('tid', $tid, SQLITE3_TEXT);
$stmt->bindValue('numberid', $numberid, SQLITE3_INTEGER);

if (!$stmt->execute()) {
    printf("<h2>Unable to insert new tag. " . $sqlite->errorInfo() . "</h2>.");
}
else {
    printf("<h1>Inserted tag %s</h1>", $tid);
}
?>

<?php require "listtags.php" ?>

<?php require "inserttag.php" ?>

<?php require "_footer.php" ?>
