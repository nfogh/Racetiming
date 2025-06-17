<?php
    require '_init.php';

    if (!isset($_GET['raceid'])) {
        $title = 'Select race';
        $masthead_image = 'assets/races/smormosen.jpg';
        $masthead_text = 'Select race';

        require '_header.php';

?>
<div class="grid-container">
    <div class="grid-x grid-padding-x">
        <div class="cell">
        <h1>Races</h1>
        </div>
        <div class='cell'>
            <?php
                if ($res = $sqlite->query("SELECT id, name, description, start, finish FROM races ORDER BY finish DESC")) {
                    $numCols = 0;
                    while ($row = $res->fetchArray(SQLITE3_ASSOC))
                    {
                        $numCols++;
                        $id = $row['id'];
                        $start_time = $row['start'];
                        $name = $row['name'];
                        $description = $row['description'];
                        printf("<div class='callout primary large'>");
                        printf("<p>{$start_time}</p>");
                        print "<h2><a href='/listtimes.php?raceid={$id}'>" . htmlspecialchars($name) . "</a></h2>";
                        $lines = explode("\n", htmlspecialchars($description));
                        for ($i = 0; $i < count($lines); $i++) {
                            if (str_contains($lines[$i], '_')) {
                                $output = "<h3>" . str_replace('_', '', $lines[$i]) . "</h3>";
                            } else {
                                $output = "<p>" . $lines[$i] . "</p>";
                            }
                            echo($output);
                        }
                        printf("</div>");
                    }
                    if ($numCols == 0) {
                        printf("<div class='callout warning'>No races defined. You can add one in the <a href='admin.php'>admin interface</a></div>");
                    }
                }
            ?>
        </div>
    </div>
</div>
<?php
        require '_footer.php';
        exit();
    }

    $raceid = $_GET['raceid'];

    $stmt = $sqlite->prepare("
        SELECT
            name,
            description,
            address,
            start,
            finish,
            latitude,
            longitude,
            lap_length
        FROM
            races
        WHERE id=:id");
    $stmt->bindValue("id", $raceid);
    if ($res = $stmt->execute()) {
        if ($row = $res->fetchArray(SQLITE3_ASSOC)) {
            $name = $row["name"];
            $description = $row["description"];
            $address = $row["address"];
            $start_time = new DateTime($row["start"]);
            $finish_time = new DateTime($row["finish"]);
            $latitude = $row["latitude"];
            $longitude = $row["longitude"];
            $lap_length = $row["lap_length"];
        } else {
            die("Unable to find race with the id {$raceid}");
        }
    } else {
        die("Unable to excecute query");
    }

    $title = 'Runner times for ' . htmlspecialchars($name);
    $masthead_image = 'assets/races/smormosen.jpg';
    $masthead_text = htmlspecialchars($name);

    require '_header.php';
    $now = new DateTime("now", new DateTimeZone('Europe/Copenhagen'));

?>

<div class="grid-x grid-padding-x grid-padding-y">
    <div class="cell small-8">
        <?php
            if ($now > $start_time && $now < $finish_time)
                printf('<div class="callout success"><h5>This race is ongoing</h5></div>');
            else if ($now < $start_time)
                printf('<div class="callout warning"><h5>This race will start ' . $start_time->format("Y-m-d H:i:s") . ' </h5></div>');
            else
                printf('<div class="callout primary"><h5>This race finished ' . $finish_time->format("Y-m-d H:i:s") . ' </h5></div>');
                
        ?>

<div id="times">
</div>

<?php
    if (is_dir("./assets/races/{$raceid}")) {
        $images = array_filter(scandir("./assets/races/{$raceid}"), function($item)use ($raceid) {
            return !is_dir("./assets/races/{$raceid}/" . $item) && pathinfo($item, PATHINFO_EXTENSION) == "JPG";
        });
    }
    if (isset($images)) {
?>
<div class="grid-x">
    <div class="cell small-1 large-3"></div>
    <div class="cell small-10 large-6">
    <h4>Images from event</h4>
<div class="orbit" role="region" aria-label="Pictures from BKL" data-orbit width=50%>
  <div class="orbit-wrapper">
    <div class="orbit-controls">
      <button class="orbit-previous"><span class="show-for-sr">Previous Slide</span>&#9664;&#xFE0E;</button>
      <button class="orbit-next"><span class="show-for-sr">Next Slide</span>&#9654;&#xFE0E;</button>
    </div>
    <ul class="orbit-container">
<?php
    $isactive = "is-active";
    foreach ($images as $image) {
        printf("<li class='{$isactive} orbit-slide'>");
        printf("<figure class='orbit-figure'>");
        printf("  <img class='orbit-image' src='/assets/races/{$raceid}/{$image}'>");
        printf("  <figcaption class='orbit-caption'>");
        if (file_exists("./assets/races/{$raceid}/{$image}.txt"))
            readfile("./assets/races/{$raceid}/{$image}.txt");
        printf("</figcaption>");
        printf("</figure>");
        printf("</li>");
        $isactive = "";
    }
?>
    </ul>
  </div>
</div>
    </div>
    <div class="cell small-1 large-3"></div>
    </div>
<?php } ?>
    </div>

    <div class="small-4">
        <div class="panel callout radius">
            <?php
               $lines = explode("\n", htmlspecialchars($description));
               for ($i = 0; $i < count($lines); $i++) {
                   if (str_contains($lines[$i], '_')) {
                       $output = "<h3>" . str_replace('_', '', $lines[$i]) . "</h3>";
                   } else {
                       $output = "<p>" . $lines[$i] . "</p>";
                   }
                   echo($output);
               }
            ?>
            <div class="grid-x">
                <div class="cell small-4"><h5>Start</h5></div>
                <div class="cell small-8"><?= $start_time->format("Y-m-d H:i:s") ?></div>
                <div class="cell small-4"><h5>Finish</h5></div>
                <div class="cell small-8"><?= $finish_time->format("Y-m-d H:i:s") ?></div>
                <div class="cell small-4"><h5>Address</h5></div>
                <div class="cell small-8"><?= htmlspecialchars($address) ?></div>
                <div class="cell small-4"><h5>GPS coordinates</h5></div>
                <div class="cell small-8"><?= $latitude ?>, <?= $longitude ?></div>
                <? if (!is_null($lap_length)) { ?>
                <div class="cell small-4"><h5>Lap length</h5></div>
                <div class="cell small-8"><?= $lap_length ?> Km</div>
                <? } ?>
                <div class="cell"><div id="osm-map" style="width:100%; height:400px"></div></div>
            </div>
        </div>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.6.0/dist/leaflet.js"></script>
<link href="https://unpkg.com/leaflet@1.6.0/dist/leaflet.css" rel="stylesheet"/>

<script type="text/javascript">
// Where you want to render the map.
var element = document.getElementById('osm-map');

// Height has to be set. You can do this in CSS too.
element.style = 'height:300px;';

// Create Leaflet map on map element.
var map = L.map(element);

// Add OSM tile layer to the Leaflet map.
L.tileLayer('http://{s}.tile.osm.org/{z}/{x}/{y}.png', {
    attribution: '&copy; <a href="http://osm.org/copyright">OpenStreetMap</a> contributors'
}).addTo(map);

// Target's GPS coordinates.
var target = L.latLng('<?= $latitude ?>', '<?= $longitude ?>');

// Set map's center to target with zoom 14.
map.setView(target, 14);

// Place a marker on the same location.
L.marker(target).addTo(map);
</script>

<script type="text/javascript">
  $.ajax({url: "/generatetimetable.php?raceid=<?= $raceid ?>", success: function(result) {
    $("#times").html(result);
  }});

<?php if (($now > $start_time) && ($now < $finish_time)) { ?>
  const interval = setInterval(function() {
      $.ajax({url: "/generatetimetable.php?raceid=<?= $raceid ?>", success: function(result){
          $("#times").html(result);
      }
       })}, 10000);
<?php } ?>
</script>

<?php require '_footer.php' ?>

