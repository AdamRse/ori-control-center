<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContainerActionRequest;
use App\Services\Docker\Docker;
use App\Services\Docker\DockerUnavailableException;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class DockerController extends Controller
{
    private const DONE = ['start' => 'démarré', 'stop' => 'arrêté', 'restart' => 'redémarré'];

    /** Fast first render (list only); the page then loads CPU/RAM through containers(). */
    public function index(Docker $docker): View
    {
        return view('pages.docker', $docker->containers(stats: false));
    }

    /** Current state with CPU/RAM (after the first render, resync after a WebSocket gap). */
    public function containers(Docker $docker): JsonResponse
    {
        return response()->json($docker->containers());
    }

    /** Docker actions are synchronous: the returned state is final. */
    public function action(ContainerActionRequest $request, Docker $docker, string $container, string $action): JsonResponse
    {
        try {
            $found = $docker->find($container);
            if ($found === null) {
                return response()->json(['message' => 'Conteneur introuvable.'], 404);
            }

            $name = ltrim((string) ($found['Names'][0] ?? ''), '/');
            if (Docker::isProtected($found)) {
                return response()->json(['message' => "{$name} fait partie d'OCC : action impossible depuis OCC."], 403);
            }

            $docker->action($container, $action);
        } catch (DockerUnavailableException $e) {
            report($e);

            return response()->json(['message' => 'Échec : docker-proxy injoignable ou action refusée par Docker.'], 503);
        }

        return response()->json(['message' => "{$name} ".self::DONE[$action].'.', ...$docker->containers()]);
    }
}
