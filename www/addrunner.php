<?php
$title = 'Add runner';
$masthead_image = 'assets/images/masthead.jpg';
$masthead_text = "Race admin";

require '_init.php';
require '_adminpage.php';

if (empty($_POST['name']))
    $errorstring  = 'The name of the runner was not set';
$name = $_POST["name"];

if (empty($_POST['surname']))
    $errorstring  = 'The surname of the runner was not set';
$surname = $_POST["surname"];

if (!isset($errorstring)) {
    $stmt = $sqlite->prepare('INSERT INTO runners (name, surname) VALUES (:name, :surname)');

    $stmt->bindValue("name", $name);
    $stmt->bindValue("surname", $surname);

    if (!$stmt->execute()) {
        $errorstring = "Unable to insert new runner. " . $sqlite->errorInfo();
    }
    else {
        $successstring = 'Inserted runner ' . $name . " " . $surname;
    }
}

require '_header.php';

if (isset($errorstring))
    printf('<div class="callout large alert">' . $errorstring . '</div>');
if (isset($successstring))
    printf('<div class="callout large success">' . $successstring . '</div>');
?>

<?php require "listrunners.php" ?>
<?php require "insertrunner.php" ?>

<?php require '_footer.php' ?>
