
<?php
$hash = '$2y$10$s9EgOMN6s1XQDUxnSvE7xuiLAR3Uq8ejVYQf2yL9lOHm9ztxVgDcu'; // pega el hash real completo
var_dump(password_verify("admin123", $hash));