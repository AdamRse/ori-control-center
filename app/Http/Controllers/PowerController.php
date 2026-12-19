<?php

namespace App\Http\Controllers;

use App\Http\Requests\PowerRequest;
use App\Services\Host\HostAgentUnavailableException;
use App\Services\Host\Systemd;
use Illuminate\Http\JsonResponse;

class PowerController extends Controller
{
    /** Host reboot / poweroff (queued by the agent, which answers before the host goes down). */
    public function __invoke(PowerRequest $request, Systemd $systemd, string $action): JsonResponse
    {
        try {
            $systemd->power($action);
        } catch (HostAgentUnavailableException $e) {
            report($e);

            return response()->json(['message' => 'Échec : agent hôte injoignable ou commande refusée.'], 503);
        }

        return response()->json([
            'message' => $action === 'reboot'
                ? 'Redémarrage en cours : OCC sera de retour dans une à deux minutes.'
                : 'Arrêt en cours : OCC ne répondra plus jusqu\'au rallumage du Raspberry Pi.',
        ], 202);
    }
}
