<?php
    require '_init.php';

    $raceid = $_GET['raceid'];

    $stmt = $sqlite->prepare("
        SELECT
            lap_length,
            start
        FROM
            races
        WHERE
            races.id=:id");
    $stmt->bindValue("id", $raceid);
    if ($res = $stmt->execute()) {
        if ($row = $res->fetchArray(SQLITE3_ASSOC)) {
            $lap_length = $row['lap_length'];
            $start = DateTime::createFromFormat("Y-m-d H:i:s", $row['start']);
        }
    }
    $stmt->close();

    $stmt = $sqlite->prepare("
        SELECT
            numbers.number,
            (runners.name || ' ' || runners.surname) AS name,
            eventsx.events,
            numbers.expected_time AS expected_time,
            numbers.expected_laps AS expected_laps,
            teams.name as teamname
        FROM
            runners
        JOIN
            numbers ON (numbers.runnerid = runners.id)
        LEFT JOIN
            (
                SELECT
                    numbers.id as numberid,
                    GROUP_CONCAT(events.timestamp || '|' || events.event, ',') AS events
                FROM
                    events
                JOIN
                    numbers ON (numbers.id = events.numberid)
                WHERE
                    numbers.raceid = :id
                GROUP BY
                    numberid
            ) eventsx
        ON
            eventsx.numberid = numbers.id
        LEFT JOIN
            teams ON teams.id=numbers.teamid
        WHERE
            numbers.raceid = :id
        ORDER BY
            teams.id ASC,numbers.number ASC");

    if (!$stmt)
        die("Unable to execute statement " . $sqlite->errorInfo());

    $maxLaps = 0;
    $stmt->bindValue("id", $raceid);
    $stmt->bindValue("id", $raceid);
    if ($res = $stmt->execute()) {
        $runners = Array();
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
            $number = $row["number"];
            $events = Array();

            if (!empty($row['events'])) {
            $eventsList = explode(",", $row['events']);
            
            foreach ($eventsList as $event) {
                list($timestamp, $type) = explode("|", $event);
                $events[] = Array(
                    "timestamp" => DateTime::createFromFormat("Y-m-d H:i:s", $timestamp),
                    "type" => $type);
            }
            if (count($events) - 1 > $maxLaps)
                $maxLaps = count($events) - 1;
            }

            $runners[$number] = Array(
                "name" => $row["name"],
                "teamname" => $row["teamname"],
                "events" => $events,
                "expected_time" => $row["expected_time"],
                "expected_laps" => $row["expected_laps"]);
         }
    } else {
        die("Unable to execute query");
    }
    $stmt->close();
$now = new DateTime("now", new DateTimeZone("Europe/Copenhagen"));
?>

<?php
    printf("{\n");
    if ($now > $start) {
        foreach ($runners as $number => $runner) {
            printf("  {\n");
            printf("    number: $number\n");
            printf("    name: {$runner['name']}\n");
            printf("    team: {$runner['teamname']}\n");
            printf("    laps: ");
            $events = $runner['events'];
            print("[");
            if (count($events) > 0) {
                $splits = Array();
                for ($idx = 0; $idx < count($events) - 1; $idx++)
                    array_push($splits, $events[$idx + 1]["timestamp"]->getTimestamp() - $events[$idx]["timestamp"]->getTimestamp());
                
                $total = end($events)["timestamp"]->getTimestamp() - $events[0]["timestamp"]->getTimestamp();
                
                if (!is_null($lap_length)) {
                    if (count($splits) > 0) {
                        $kmh = number_format(count($splits)*$lap_length/$total*3600, 1);
                        $minkm = number_format(($total / 60) / (count($splits)*$lap_length), 1);
                    } else {
                        $kmh = 0;
                        $minkm = 0;
                    }
                    
                    print(join(",", $splits));
                }
            }
            printf("]\n  },\n");
        }
    }
    printf("}\n");
?>
