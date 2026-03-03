<?php
require_once __DIR__ . "/api/config/database.php";

echo "<h2>Actualizando Base de Datos...</h2>";

try {
    $database = new Database();
    $db = $database->connect();

    // 1. Agregar usuario_id a 'combis'
    try {
        $db->exec("ALTER TABLE combis ADD COLUMN usuario_id INT AFTER descripcion");
        echo "✅ Columna 'usuario_id' agregada a 'combis'.<br>";
    } catch (Exception $e) {
        echo "ℹ️ 'usuario_id' ya existe en 'combis' o hubo otro aviso.<br>";
    }

    // 2. Asegurar que 'rutas' tenga las columnas necesarias
    try {
        $db->exec("ALTER TABLE rutas ADD COLUMN creada_por INT AFTER nombre");
        echo "✅ Columna 'creada_por' agregada a 'rutas'.<br>";
    } catch (Exception $e) {
        echo "ℹ️ 'creada_por' ya existe en 'rutas'.<br>";
    }

    // 3. Modificar 'combis' para eliminar 'placa' si existe (limpieza opcional)
    try {
        $db->exec("ALTER TABLE combis DROP COLUMN placa");
        echo "✅ Columna 'placa' eliminada de 'combis' (ya no se usa).<br>";
    } catch (Exception $e) {
        echo "ℹ️ No se encontró la columna 'placa' en 'combis', ya estaba eliminada.<br>";
    }

    // 4. Asegurar que las tablas existan (por si acaso)
    $db->exec("
        CREATE TABLE IF NOT EXISTS rutas (
            id INT AUTO_INCREMENT PRIMARY KEY,
            combi_id INT NOT NULL,
            nombre VARCHAR(255) NOT NULL,
            creada_por INT,
            fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    $db->exec("
        CREATE TABLE IF NOT EXISTS ruta_puntos (
            id INT AUTO_INCREMENT PRIMARY KEY,
            ruta_id INT NOT NULL,
            tipo ENUM('ida', 'regreso') NOT NULL,
            latitud DECIMAL(10, 8) NOT NULL,
            longitud DECIMAL(11, 8) NOT NULL,
            orden INT NOT NULL,
            fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    echo "✅ Tablas 'rutas' y 'ruta_puntos' verificadas.<br>";
    echo "<br><strong>¡Actualización completada!</strong> Ya puedes borrar este archivo y volver a probar la aplicación.";

} catch (Exception $e) {
    echo "<h3 style='color:red;'>Error Actualizando: " . $e->getMessage() . "</h3>";
}
?>
