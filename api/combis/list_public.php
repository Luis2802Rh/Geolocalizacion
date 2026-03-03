<?php
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../core/response.php";

header("Content-Type: application/json");

// Este endpoint es público (no requiere token) para que la app móvil pueda consultar el catálogo
try {
    $database = new Database();
    $conexion = $database->connect();

    // Consultar todas las micros que tengan ruta completa (ida y regreso)
    $sql = "
        SELECT 
            c.id,
            c.numero_unidad as nombre_linea,
            c.descripcion,
            (SELECT r.id FROM rutas r WHERE r.combi_id = c.id LIMIT 1) as ruta_id,
            (SELECT COUNT(*) FROM ruta_puntos rp JOIN rutas r2 ON rp.ruta_id = r2.id WHERE r2.combi_id = c.id AND rp.tipo = 'ida') as puntos_ida,
            (SELECT COUNT(*) FROM ruta_puntos rp JOIN rutas r2 ON rp.ruta_id = r2.id WHERE r2.combi_id = c.id AND rp.tipo = 'regreso') as puntos_regreso
        FROM combis c
        HAVING puntos_ida > 0 AND puntos_regreso > 0
        ORDER BY c.numero_unidad ASC
    ";

    $stmt = $conexion->prepare($sql);
    $stmt->execute();
    $combis = $stmt->fetchAll();

    // Para cada micro, adjuntar su tabla de precios
    foreach ($combis as &$combi) {
        $stmtPrecios = $conexion->prepare("SELECT origen, destino, precio FROM combi_precios WHERE combi_id = ?");
        $stmtPrecios->execute([$combi["id"]]);
        $combi["precios"] = $stmtPrecios->fetchAll();
    }

    Response::success($combis, "Catálogo de rutas obtenido con éxito");

} catch (PDOException $e) {
    Response::error("Error al obtener el catálogo: " . $e->getMessage());
}
