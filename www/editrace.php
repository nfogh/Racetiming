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

    if (empty($_POST['name']))
        $errorstring  = 'The name of the race was not set';
    $name = $_POST["name"];

    if (empty($_POST['description']))
        $errorstring = 'The description of the race was not set';
    $description = $_POST["description"];

    if (empty($_POST['start']))
        $errorstring = 'The start of the race was not set';
    $start = $_POST["start"];

    if (empty($_POST['finish']))
        $errorstring = 'The finish of the race was not set';
    $finish = $_POST["finish"];

    if (empty($_POST['address']))
        $errorstring = 'The address of the race was not set';
    $address = $_POST["address"];

    if (empty($_POST['latitude']))
        $errorstring = 'The latitude of the race was not set';
    $latitude = $_POST["latitude"];

    if (empty($_POST['longitude']))
        $errorstring  = 'The longitude of the race was not set';
    $longitude = $_POST['longitude'];

    if (empty($_POST['lap_length']))
        $errorstring  = 'The lap length of the race was not set';
    $lap_length = $_POST['lap_length'];

    if (!isset($errorstring)) {
        $stmt = $sqlite->prepare("UPDATE races SET name=:name, description=:description, start=:start, finish=:finish, address=:address, latitude=:latitude, longitude=:longitude, lap_length=:lap_length WHERE id=:id");
        $stmt->bindValue('name', $name, SQLITE3_TEXT);
        $stmt->bindValue('description', $description, SQLITE3_TEXT);
        $stmt->bindValue('start', $start, SQLITE3_TEXT);
        $stmt->bindValue('finish', $finish, SQLITE3_TEXT);
        $stmt->bindValue('address', $address, SQLITE3_TEXT);
        $stmt->bindValue('latitude', $latitude, SQLITE3_FLOAT);
        $stmt->bindValue('longitude', $longitude, SQLITE3_FLOAT);
        $stmt->bindValue('lap_length', $lap_length, SQLITE3_FLOAT);
        $stmt->bindValue('id', $id, SQLITE3_INTEGER);

        if (!$stmt->execute())
            $errorstring = '<div class="callout large alert"><h5>Unable to update race. ' . $sqlite->errorInfo() . "</h5></div>";
        else
            $successstring = '<div class="callout large success"><h5>Updated race ' . $name . '</h5></div>';
    } else {
        $errorstring = '<div class="callout large alert"><h5>Error: ' . $errorstring . '</h5></div>';
    }
} else {
    if (empty($_GET['id']))
        $errorstring  = 'The ID of the race was not specified';
    $id = $_GET['id'];
}

if (!isset($errorstring) || !$errorstring) {
    $stmt = $sqlite->prepare("SELECT name, description, start, finish, address, latitude, longitude, lap_length FROM races WHERE id=:id");
    $stmt->bindValue(':id', $id, SQLITE3_INTEGER);
    if ($res = $stmt->execute()) {
        if ($row = $res->fetchArray(SQLITE3_ASSOC))
        {
            $name = $row['name'];
            $description = $row['description'];
            $start = $row['start'];
            $finish = $row['finish'];
            $address = $row['address'];
            $latitude = $row['latitude'];
            $longitude = $row['longitude'];
            $lap_length = $row['lap_length'];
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


<h1>Edit race</h1>
<form action="editrace.php" method=post>
    <input type="hidden" name="id" value="<?=$id?>">
<div class="grid-container">
    <div class="grid-x grid-padding-x">
      <div class="medium-12 cell">
        <label>Name
          <input type="text" name="name" value="<?=$name ?>">
        </label>
      </div>
      <div class="medium-12 cell">
        <label>Desciption
          <textarea name="description" rows=20><?=$description ?></textarea>
        </label>
      </div>
      <div class="medium-6 cell">
        <label>Start date/time
          <input type="datetime" name="start" id="start" value="<?=$start ?>">
          <script>
            $(function(){
                $('#start').fdatepicker({
		            format: 'yyyy-mm-dd hh:ii:ss',
		            disableDblClickSelection: true,
		            pickTime: true}); });
          </script>
        </label>
      </div>
      <div class="medium-6 cell">
        <label>Finish date/time
        <input type="datetime" name="finish" id="finish" value="<?=$finish ?>">
          <script>
            $(function(){
                $('#finish').fdatepicker({
		            format: 'yyyy-mm-dd hh:ii:ss',
		            disableDblClickSelection: true,
		            pickTime: true}); });
          </script>
        </label>
      </div>
      <div class="medium-12 cell">
        <label>Address
          <textarea name="address"><?=$address ?></textarea>
        </label>
      </div>
      <div class="medium-6 cell">
        <label>Latitude
        <input type="text" name="latitude" value="<?=$latitude ?>">
        </label>
      </div>
      <div class="medium-6 cell">
        <label>Longitude
        <input type="text" name="longitude" value="<?=$longitude ?>">
        </label>
      </div>
      <div class="medium-6 cell">
        <label>Length
         <input type="text" name="lap_length" value="<?=$lap_length ?>">
        </label>
      </div>
     <div class="medium-12 cell">
        <div class="text-right">
          <input type="submit" class="button" name="edit" value="Modify">
        </div>
      </div>
    </div>
  </div>
</form>

<?php require '_footer.php' ?>
