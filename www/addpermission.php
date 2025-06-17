<?php
require '_init.php';
require '_adminpage.php';

$title = 'Add Permissions';
$masthead_image = 'assets/images/masthead.jpg';
$masthead_text = "Race admin";

require '_header.php';

if (!isset($_POST['raceid']))
    exit("Missing raceid parameter");
$raceid = $_POST["raceid"];

if (!isset($_POST['adminid']))
    exit("Missing adminin parameter");
$adminid = $_POST["adminid"];


$stmt = $sqlite->prepare("
INSERT INTO
    permissions
    (adminid, raceid)
VALUES
    (:adminid, :raceid)");
    $stmt->bindValue("adminid", $adminid);
    $stmt->bindValue("raceid", $raceid);
     if ($stmt->execute()) {
         printf("<div class='callout large success'>Inserted permission</div>");
     } else {
         printf("<div class='callout large alert'>Error {$sqlite->errorInfo()}.</div>");
    }
?>

<?php require "listpermissions.php" ?>

<?php require "insertpermission.php" ?>

<?php require '_footer.php' ?>
