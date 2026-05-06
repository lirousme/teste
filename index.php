<?php

declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use App\Neo4jSchemaService;

$view = $_GET['view'] ?? 'configurar_estrutura_do_banco';
$allowedViews = ['configurar_estrutura_do_banco'];

if (str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/api/schema')) {
    handleSchemaApi();
    exit;
}

if (!in_array($view, $allowedViews, true)) {
    http_response_code(404);
    $view = '404';
}

function handleSchemaApi(): void
{
    header('Content-Type: application/json; charset=utf-8');

    try {
        $service = new Neo4jSchemaService();
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

        if ($method === 'GET') {
            echo json_encode(['ok' => true, 'data' => $service->listSchema()], JSON_THROW_ON_ERROR);
            return;
        }

        $payload = json_decode(file_get_contents('php://input') ?: '{}', true, 512, JSON_THROW_ON_ERROR);
        $action = (string) ($payload['action'] ?? '');
        $type = (string) ($payload['type'] ?? '');

        match ($action) {
            'create' => $service->create($type, (string) ($payload['name'] ?? '')),
            'rename' => $service->rename($type, (string) ($payload['oldName'] ?? ''), (string) ($payload['newName'] ?? '')),
            'delete' => $service->delete($type, (string) ($payload['name'] ?? '')),
            default => throw new InvalidArgumentException('Ação inválida.'),
        };

        echo json_encode(['ok' => true, 'data' => $service->listSchema()], JSON_THROW_ON_ERROR);
    } catch (Throwable $exception) {
        http_response_code($exception instanceof InvalidArgumentException ? 422 : 500);
        echo json_encode([
            'ok' => false,
            'message' => $exception->getMessage(),
        ], JSON_THROW_ON_ERROR);
    }
}
?>
<!doctype html>
<html lang="pt-BR" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Neo4j Schema Configurator</title>
    <script>
        tailwind = { config: { darkMode: 'class' } };
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 antialiased">
    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <?php require __DIR__ . '/view/' . $view . '.php'; ?>
    </main>
    <script src="/public/app.js"></script>
</body>
</html>
