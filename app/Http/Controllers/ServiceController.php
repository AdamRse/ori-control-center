<?php

namespace App\Http\Controllers;

use App\Http\Requests\UnitActionRequest;
use App\Services\Host\HostAgentUnavailableException;
use App\Services\Host\Systemd;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class ServiceController extends Controller
{
    private const DONE = ['start' => 'Démarrage', 'stop' => 'Arrêt', 'restart' => 'Redémarrage'];

    public function index(Systemd $systemd): View
    {
        return view('pages.services', $systemd->units());
    }

    /** Current state (resync after a WebSocket gap). */
    public function units(Systemd $systemd): JsonResponse
    {
        return response()->json($systemd->units());
    }

    /** Queues the action (systemd --no-block) and returns the fresh state; the final state arrives live. */
    public function action(UnitActionRequest $request, Systemd $systemd, string $unit, string $action): JsonResponse
    {
        try {
            $systemd->action($unit, $action);
        } catch (HostAgentUnavailableException $e) {
            report($e);

            return response()->json(['message' => "Échec : agent hôte injoignable ou action refusée pour {$unit}."], 503);
        }

        return response()->json(['message' => self::DONE[$action]." de {$unit} demandé.", ...$systemd->units()], 202);
    }
}
