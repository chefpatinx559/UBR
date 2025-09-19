<?php
// Test simple pour vérifier que Laravel fonctionne
echo "Test de connexion à Laravel...\n";

// Test de la route de base
$url = 'http://localhost:8000/api/login';
$data = [
    'email' => 'marie@example.com',
    'password' => 'password123'
];

$options = [
    'http' => [
        'header' => "Content-type: application/json\r\n",
        'method' => 'POST',
        'content' => json_encode($data)
    ]
];

$context = stream_context_create($options);
$result = file_get_contents($url, false, $context);

if ($result === FALSE) {
    echo "❌ Erreur : Impossible de contacter l'API\n";
    echo "Vérifiez que le serveur Laravel est démarré avec : php artisan serve\n";
} else {
    echo "✅ Réponse reçue :\n";
    echo $result . "\n";
}
?>
