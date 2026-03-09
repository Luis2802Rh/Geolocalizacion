<?php
require_once __DIR__ . "/api/config/database.php";

$database = new Database();
$db = $database->connect();

function dumpTable($db, $table) {
    echo "<h3>Table: $table</h3>";
    try {
        $stmt = $db->query("DESCRIBE $table");
        echo "<table border='1'><tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            echo "<tr><td>" . implode("</td><td>", $row) . "</td></tr>";
        }
        echo "</table>";

        $stmt = $db->query("SELECT * FROM $table LIMIT 10");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if ($rows) {
            echo "<table border='1'><tr>";
            foreach (array_keys($rows[0]) as $col) echo "<th>$col</th>";
            echo "</tr>";
            foreach ($rows as $row) {
                echo "<tr>";
                foreach ($row as $val) {
                    $display = (strlen($val) > 50) ? substr($val, 0, 50) . "..." : $val;
                    echo "<td>" . ($display === null ? 'NULL' : htmlspecialchars((string)$display)) . "</td>";
                }
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "<p>No data</p>";
        }
    } catch (Exception $e) {
        echo "<p style='color:red;'>Error: " . $e->getMessage() . "</p>";
    }
}

dumpTable($db, 'combis');
dumpTable($db, 'rutas');
?>
