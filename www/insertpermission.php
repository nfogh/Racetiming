<h1>Add permission</h1>
<form action="addpermission.php" method=post>
    <div class="grid-container">
        <div class="grid-x grid-padding-x">
          <div class="medium-12 cell">
            <table>
                <tr><td>Race</td><td>Admin</td></tr>
                <tr>
                    <td>
                        <select name="raceid">
                            <?php
                                $stmt = $sqlite->prepare("
                                SELECT 
                                    id,
                                    name
                                FROM
                                    races");
                                if ($res = $stmt->execute()) {
                                    while ($row = $res->fetchArray(SQLITE3_ASSOC))
                                        printf("<option value='{$row['id']}'>{$row['name']}</option>");
                                }
                            ?>
                        </select>
                    </td>
                    <td>
                    <select name="adminid">
                            <?php
                                $stmt = $sqlite->prepare("
                                SELECT 
                                    id,
                                    name
                                FROM
                                    admins");
                                if ($res = $stmt->execute()) {
                                    while ($row = $res->fetchArray(SQLITE3_ASSOC))
                                        printf("<option value='{$row['id']}'>{$row['name']}</option>");
                                }
                            ?>
                        </select>
                    </td>
            </tr>
        </table>
        <input type=submit class="button" name=create value=Create>
        </div>
        </div>
    </div>
</form>
