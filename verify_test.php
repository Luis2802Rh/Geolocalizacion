<?php
require_once __DIR__ . '/api/config/database.php';
$db = (new Database())->connect();

echo '--- TEST 1: list_public (todas las combis) ---' . PHP_EOL;
$stmt = $db->query('SELECT id, numero_unidad, descripcion FROM combis ORDER BY numero_unidad ASC');
$combis = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo 'Total de combis: ' . count($combis) . PHP_EOL;
foreach ($combis as $c) {
    echo '  id=' . $c['id'] . ' => ' . $c['numero_unidad'] . PHP_EOL;
}

echo PHP_EOL . '--- TEST 2: rutas asociadas por combi_id ---' . PHP_EOL;
$stmt = $db->query("
    SELECT r.id AS ruta_id, r.combi_id, c.numero_unidad,
           CASE WHEN r.polyline_ida IS NOT NULL AND r.polyline_ida != '' THEN 'SI' ELSE 'NO' END AS tiene_ida,
           CASE WHEN r.polyline_regreso IS NOT NULL AND r.polyline_regreso != '' THEN 'SI' ELSE 'NO' END AS tiene_regreso,
           r.distancia_ida, r.distancia_regreso
    FROM rutas r
    JOIN combis c ON c.id = r.combi_id
    ORDER BY r.combi_id
");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $row) {
    echo '  ruta_id=' . $row['ruta_id'] . ' -> combi_id=' . $row['combi_id']
        . ' (' . $row['numero_unidad'] . ')'
        . ' | ida=' . $row['tiene_ida'] . ' (' . $row['distancia_ida'] . 'm)'
        . ' | regreso=' . $row['tiene_regreso'] . ' (' . $row['distancia_regreso'] . 'm)' . PHP_EOL;
}

echo PHP_EOL . '--- TEST 3: combis SIN ruta ---' . PHP_EOL;
$stmt = $db->query("
    SELECT c.id, c.numero_unidad
    FROM combis c
    LEFT JOIN rutas r ON r.combi_id = c.id
    WHERE r.id IS NULL
");
$sinRuta = $stmt->fetchAll(PDO::FETCH_ASSOC);
if ($sinRuta) {
    foreach ($sinRuta as $c) {
        echo '  id=' . $c['id'] . ' => ' . $c['numero_unidad'] . ' (sin ruta - normal si no se trazó aún)' . PHP_EOL;
    }
} else {
    echo '  Todas las combis tienen ruta.' . PHP_EOL;
}
?>
