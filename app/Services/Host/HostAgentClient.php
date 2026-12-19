<?php

namespace App\Services\Host;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

/**
 * Client of the host-agent (.docker/host-agent/agent.php): HTTP over its Unix socket + Bearer token.
 * Every failure (not configured, socket missing, timeout, error status) becomes a HostAgentUnavailableException.
 */
class HostAgentClient
{
    /**
     * @return array<string, mixed>
     *
     * @throws HostAgentUnavailableException
     */
    public function get(string $path): array
    {
        return $this->request('GET', $path);
    }

    /**
     * Action routes (no body): the agent answers 202 once the job is queued.
     *
     * @return array<string, mixed>
     *
     * @throws HostAgentUnavailableException
     */
    public function post(string $path): array
    {
        return $this->request('POST', $path);
    }

    /**
     * @return array<string, mixed>
     *
     * @throws HostAgentUnavailableException
     */
    private function request(string $method, string $path): array
    {
        $config = config('occ.host_agent');

        if (blank($config['token'])) {
            throw new HostAgentUnavailableException('host-agent: OCC_AGENT_TOKEN is not set.');
        }

        try {
            $json = Http::baseUrl('http://host-agent')
                ->withOptions(['curl' => [CURLOPT_UNIX_SOCKET_PATH => $config['socket']]])
                ->withToken($config['token'])
                ->acceptJson()
                ->timeout($config['timeout'])
                ->connectTimeout(1)
                ->send($method, $path)
                ->throw()
                ->json();
        } catch (ConnectionException|RequestException $e) {
            throw new HostAgentUnavailableException("host-agent {$method} {$path} failed: {$e->getMessage()}", previous: $e);
        }

        if (! is_array($json)) {
            throw new HostAgentUnavailableException("host-agent {$method} {$path}: invalid response.");
        }

        return $json;
    }
}
