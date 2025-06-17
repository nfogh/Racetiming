<form action="deletepermissions.php" method="post">
    <h1>Existing permissions</h1>
    <div class="grid-container">
    <div class="grid-x grid-padding-x">
        <div class="cell">
<table>
<tr><td>Race name</td><td>Admin name</td><td>Select</td></tr>
<?php
    $stmt = $sqlite->prepare("
SELECT 
  permissions.id AS id,
  permissions.adminid AS adminid,
  permissions.raceid AS raceid,
  races.name AS racename,
  admins.name AS adminname
FROM
  permissions
JOIN
  races
ON
  permissions.raceid = races.id
JOIN
  admins
ON
  permissions.adminid = admins.id");
    if ($res = $stmt->execute()) {
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
            printf("<tr>");
            printf("<td>{$row['racename']} [{$row['raceid']}]</td>");
            printf("<td>{$row['adminname']}</td>");
            printf("<td><input type=checkbox name=check[${row['id']}]></td>");
            printf("</tr>");
        }
    }
?> 
</table>
<div class="text-right"><input class="button" type=submit name=delete value="Delete selected"></div>
</form>
</div>
</div>
</div>
