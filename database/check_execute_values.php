<?php
// Vérification du nombre de valeurs dans execute
$values = [
    null, null, null, null,
    null, null, null,
    null, null, null,
    null, null, null, null,
    null, null, null, null,
    null, null, null, null,
    null,
    null, null, null,
    null, null, null, null, null,
    null, null, null, null,
    null, null, null, null,
    null, null, null, null,
    null, null, null, null,
    null,
    null, null, null,
    null, null, null,
    null, null, null,
    null, null, null,
    null, null, null,
];

echo "Nombre de valeurs dans execute : " . count($values) . "\n";
echo "Attendu : 60\n";
echo "Manquant : " . (60 - count($values)) . "\n";
