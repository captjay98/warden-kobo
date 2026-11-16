<?php

declare(strict_types=1);

// A separate PHP process for the approve-versus-revise race (11B.2). It boots the app, waits at the gate file, then does
// one thing and prints one JSON line. Run only by tests/Feature/ReviseRaceTest.php.

use App\Deals\OrderDrafting;
use Illuminate\Contracts\Console\Kernel;
use WardenKobo\Mcp\Context\DraftOrigin;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\Engine;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$spec = json_decode((string) $argv[1], true, 512, JSON_THROW_ON_ERROR);
CurrentWorkspace::set((int) $spec['workspace']);
$deadline = microtime(true) + 20;
while (! file_exists($spec['gate']) && microtime(true) < $deadline) {
    usleep(500);
}

try {
    if ($spec['action'] === 'approve') {
        $draft = app(Engine::class)->warden()->draftByRef($spec['ref']);
        app(Engine::class)->warden()->approve($draft, $draft->payloadHash, (string) $draft->payload['parties']['approver']);
    } else {
        app(OrderDrafting::class)->revise($spec['ref'], [['item_id' => (int) $spec['item'], 'qty' => 5]], 'standard', DraftOrigin::App);
    }
    echo json_encode(['ok' => true, 'action' => $spec['action']]), "\n";
} catch (Throwable $e) {
    echo json_encode(['ok' => false, 'action' => $spec['action'], 'error' => (new ReflectionClass($e))->getShortName(), 'message' => $e->getMessage()]), "\n";
}
