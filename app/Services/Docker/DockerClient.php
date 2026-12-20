<?php

namespace App\Services\Docker;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Docker Engine API through docker-proxy (.docker/docker-proxy/haproxy.cfg): HTTP over its Unix socket.
 * Only the routes allowed by the proxy: container list, stats, start/stop/restart.
 */
class DockerClient
{
    /**
     * All containers, stopped ones included (raw API objects).
     *
     * @return list<array<string, mixed>>
     *
     * @throws DockerUnavailableException
     */
    public function containers(): array
    {
        try {
            $json = $this->request()->get('/containers/json', ['all' => 1])->throw()->json();
        } catch (ConnectionException|RequestException $e) {
            throw new DockerUnavailableException("docker-proxy GET /containers/json failed: {$e->getMessage()}", previous: $e);
        }

        if (! is_array($json) || ! array_is_list($json)) {
            throw new DockerUnavailableException('docker-proxy GET /containers/json: invalid response.');
        }

        return $json;
    }

    /**
     * One stats sample per container (stream=false: Docker samples the CPU twice, ~1 s), requested in parallel.
     * A failed request yields null for that container only.
     *
     * @param  list<string>  $ids
     * @return array<string, ?array<string, mixed>>
     */
    public function stats(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $responses = Http::pool(
            fn (Pool $pool) => array_map(
                fn (string $id) => $this->request($pool->as($id))->get('/containers/'.rawurlencode($id).'/stats', ['stream' => 'false']),
                $ids,
            ),
            concurrency: config('occ.docker.concurrency'),
        );

        return array_map(
            fn (mixed $response) => $response instanceof Response && $response->successful() && is_array($response->json())
                ? $response->json()
                : null,
            $responses,
        );
    }

    /**
     * start/stop/restart (synchronous: stop waits for the process to exit). 304 = already in that state = success.
     *
     * @throws DockerUnavailableException
     */
    public function action(string $id, string $action): void
    {
        try {
            $this->request()->timeout(config('occ.docker.action_timeout'))
                ->post('/containers/'.rawurlencode($id).'/'.$action)->throw();
        } catch (ConnectionException|RequestException $e) {
            throw new DockerUnavailableException("docker-proxy POST {$action} {$id} failed: {$e->getMessage()}", previous: $e);
        }
    }

    private function request(?PendingRequest $request = null): PendingRequest
    {
        return ($request ?? Http::createPendingRequest())
            ->baseUrl('http://docker')
            ->withOptions(['curl' => [CURLOPT_UNIX_SOCKET_PATH => config('occ.docker.socket')]])
            ->acceptJson()
            ->timeout(config('occ.docker.timeout'))
            ->connectTimeout(1);
    }
}
