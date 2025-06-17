<?php
$title = 'Admin interface';
$masthead_image = 'assets/images/masthead.jpg';
$masthead_text = "BK Health";
require '_init.php';
require '_adminpage.php';
require '_header.php';

if($_SERVER["REQUEST_METHOD"] == "POST") {
    if (empty($_POST['id']))
        $errorstring  = 'The id of the race was not set';
    $id = $_POST["id"];
    
    if (empty($_POST['runnerid']))
        $errorstring  = 'The name ID the runner was not set';
    $runnerid = $_POST['runnerid'];
    
    if (empty($_POST['raceid']))
        $errorstring  = 'The name ID the race was not set';
    $raceid = $_POST['raceid'];
    
    if (empty($_POST['number']))
        $errorstring  = 'The number was not set';
    $number = $_POST['number'];
    
    if (empty($_POST['laps']))
        $errorstring  = 'The number of laps was not set';
    $laps = $_POST['laps'];
    
    if (empty($_POST['time']))
        $errorstring  = 'The expected time was not set';
    $time = $_POST['time'];

    if (!isset($errorstring)) {
        $stmt = $sqlite->prepare("
        UPDATE
            numbers
        SET
            raceid=:raceid,
            runnerid=:runnerid,
            number=:number,
            expected_laps=:laps,
            expected_time=:time
        WHERE
            id=:id");
        $stmt->bindValue('raceid', $raceid, SQLITE3_INTEGER);
        $stmt->bindValue('runnerid', $runnerid, SQLITE3_INTEGER);
        $stmt->bindValue('number', $number, SQLITE3_INTEGER);
        $stmt->bindValue('laps', $laps, SQLITE3_INTEGER);
        $stmt->bindValue('time', $time, SQLITE3_INTEGER);
        $stmt->bindValue('id', $id, SQLITE3_INTEGER);

        if (!$stmt->execute())
            $errorstring = '<div class="callout large alert"><h5>Unable to update number. ' . $sqlite->errorInfo() . "</h5></div>";
        else
            $successstring = '<div class="callout large success"><h5>Updated number ' . $id . '</h5></div>';
    } else {
        $errorstring = '<div class="callout large alert"><h5>Error: ' . $errorstring . '</h5></div>';
    }
} else {
    if (empty($_GET['id'])) {
        $errorstring  = 'The ID of the number was not specified';
    } else {
        $id = $_GET['id'];
    }
}

if (!isset($errorstring) || !$errorstring) {
    $stmt = $sqlite->prepare("
    SELECT
        numbers.raceid as raceid,
        numbers.runnerid as runnerid,
        numbers.number as number,
        numbers.expected_laps as laps,
        numbers.expected_time as time,
        races.name as racename,
        runners.name as runnername,
        runners.surname as runnersurname
    FROM
        numbers
    JOIN
        races
    ON
        races.id = numbers.raceid 
    JOIN
        runners
    ON
        runners.id = numbers.runnerid
    WHERE
        numbers.id = :id");

    $stmt->bindValue(':id', $id, SQLITE3_INTEGER);
    if ($res = $stmt->execute()) {
        if ($row = $res->fetchArray(SQLITE3_ASSOC))
        {
            $raceid = $row['raceid'];
            $runnerid = $row['runnerid'];
            $number = $row['number'];
            $laps = $row['laps'];
            $time = $row['time'];
            $racename = $row['racename'];
            $runnername = $row['runnername'];
            $runnersurname = $row['runnersurname'];
        } else {
            $errorstring = "Unable to get race information";
        }
    } else {
        $errorstring = "Unable to get race information. " . $sqlite->errorInfo();
    }
}

if (isset($errorstring)) {
    printf("<div class=\"callout large alert\">{$errorstring}</div>");
    require '_footer.php';
    exit();
}

if (isset($successstring))
    printf("<div class=\"callout large success\">{$successstring}</div>");
?>


<h1>Edit runner id <?= $id ?></h1>
<form action="editnumber.php" method=post>
    <div class="grid-container">
        <div class="grid-x grid-padding-x">
          <div class="medium-12 cell">
            <table>
                <tr><th>Race</th><th>Runner</th><th>Number</th><th>Number of laps</th><th>Expected time [min]</th></tr>
                <tr>
                    <td>
                        <select name="raceid">
                            <?php
                                if ($res = $sqlite->query("SELECT id, name, start FROM races ORDER BY start DESC")) {
                                    while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
                                        if ($row['id'] == $raceid) {
                                            printf("<option value='{$row['id']}' selected='selected'>{$row['name']}</option>");
                                        } else {
                                            printf("<option value='{$row['id']}'>{$row['name']}</option>");
                                        }
                                    }
                                }
                            ?>
                        </select>
                    </td>
                    <td>
                        <select name="runnerid">
                            <?php
                                if ($res = $sqlite->query("SELECT id, name, surname FROM runners ORDER BY name")) {
                                    while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
                                        if ($row['id'] == $runnerid) {
                                            printf("<option value={$row['id']} selected='selected'>{$row['name']} {$row['surname']}</option>");
                                        } else {
                                            printf("<option value={$row['id']}>{$row['name']} {$row['surname']}</option>");
                                        }
                                    }
                                }
                            ?>
                        </select>
                    </td>
                    <td><input type=number name=number value=<?= $number ?>></td>
                    <td><input type=number name=laps value=<?= $laps ?>></td>
                    <td><input type=number name=time value=<?= $time ?>></td>
            </tr>
        </table>
        <input type=hidden name=id value=<?= $id ?>>
        <input type=submit class="button" name=update value=Update>
        </div>
    </div>
</form>

<?php require '_footer.php' ?>
