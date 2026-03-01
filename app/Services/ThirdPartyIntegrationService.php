<?php

namespace App\Services;

use App\Models\Incident;
use App\Models\Monitor;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ThirdPartyIntegrationService
{
    /**
     * Sync incident with external ticketing system (Jira, ServiceNow, etc.)
     */
    public function syncIncidentToTicketingSystem(Incident $incident, string $system): ?string
    {
        $ticketId = null;

        try {
            switch ($system) {
                case 'jira':
                    $ticketId = $this->createJiraTicket($incident);
                    break;
                case 'servicenow':
                    $ticketId = $this->createServiceNowTicket($incident);
                    break;
                case 'github':
                    $ticketId = $this->createGitHubIssue($incident);
                    break;
            }

            if ($ticketId) {
                // Store ticket ID on incident
                $incident->update([
                    'metadata' => array_merge($incident->metadata ?? [], [
                        "{$system}_ticket_id" => $ticketId
                    ])
                ]);
            }
        } catch (\Exception $e) {
            Log::error("Failed to sync incident to {$system}", [
                'incident_id' => $incident->id,
                'error' => $e->getMessage()
            ]);
        }

        return $ticketId;
    }

    /**
     * Post incident to status page (Statuspage.io, Cachet, etc.)
     */
    public function postToStatusPage(Incident $incident, string $provider): bool
    {
        try {
            switch ($provider) {
                case 'statuspage':
                    return $this->postToStatuspageIo($incident);
                case 'cachet':
                    return $this->postToCachet($incident);
            }
        } catch (\Exception $e) {
            Log::error("Failed to post to {$provider}", [
                'incident_id' => $incident->id,
                'error' => $e->getMessage()
            ]);
        }

        return false;
    }

    /**
     * Send metrics to APM/Datadog/New Relic
     */
    public function sendMetrics(Monitor $monitor, array $metrics): void
    {
        // Send to Datadog
        if (config('services.datadog.enabled')) {
            $this->sendToDatadog($monitor, $metrics);
        }

        // Send to New Relic
        if (config('services.newrelic.enabled')) {
            $this->sendToNewRelic($monitor, $metrics);
        }
    }

    private function createJiraTicket(Incident $incident): ?string
    {
        $response = Http::withBasicAuth(
            config('services.jira.username'),
            config('services.jira.token')
        )->post(config('services.jira.url') . '/rest/api/2/issue', [
            'fields' => [
                'project' => ['key' => config('services.jira.project')],
                'summary' => "[ALERT] {$incident->title}",
                'description' => $this->formatIncidentDescription($incident),
                'issuetype' => ['name' => 'Bug'],
                'priority' => ['name' => $this->mapSeverityToJiraPriority($incident->severity)],
            ]
        ]);

        if ($response->successful()) {
            return $response->json('key');
        }

        return null;
    }

    private function createServiceNowTicket(Incident $incident): ?string
    {
        $response = Http::withBasicAuth(
            config('services.servicenow.username'),
            config('services.servicenow.password')
        )->post(config('services.servicenow.url') . '/api/now/table/incident', [
            'short_description' => $incident->title,
            'description' => $this->formatIncidentDescription($incident),
            'urgency' => $incident->severity === 'critical' ? 1 : 2,
            'impact' => $incident->severity === 'critical' ? 1 : 2,
        ]);

        if ($response->successful()) {
            return $response->json('result.number');
        }

        return null;
    }

    private function createGitHubIssue(Incident $incident): ?string
    {
        $response = Http::withToken(config('services.github.token'))
            ->post("https://api.github.com/repos/" . config('services.github.repo') . "/issues", [
                'title' => "[ALERT] {$incident->title}",
                'body' => $this->formatIncidentDescription($incident),
                'labels' => ['incident', $incident->severity],
            ]);

        if ($response->successful()) {
            return $response->json('number');
        }

        return null;
    }

    private function postToStatuspageIo(Incident $incident): bool
    {
        $response = Http::withHeaders([
            'Authorization' => 'OAuth ' . config('services.statuspage.api_key')
        ])->post('https://api.statuspage.io/v1/pages/' . config('services.statuspage.page_id') . '/incidents', [
            'incident' => [
                'name' => $incident->title,
                'status' => $incident->status === 'resolved' ? 'resolved' : 'investigating',
                'body' => $incident->description,
                'components' => [
                    $incident->monitor->statuspage_component_id => 'major_outage'
                ]
            ]
        ]);

        return $response->successful();
    }

    private function postToCachet(Incident $incident): bool
    {
        $response = Http::withHeaders([
            'X-Cachet-Token' => config('services.cachet.api_key')
        ])->post(config('services.cachet.url') . '/api/v1/incidents', [
            'name' => $incident->title,
            'message' => $incident->description,
            'status' => $this->mapIncidentStatusToCachet($incident->status),
            'component_id' => $incident->monitor->cachet_component_id,
            'component_status' => 4, // Major outage
        ]);

        return $response->successful();
    }

    private function sendToDatadog(Monitor $monitor, array $metrics): void
    {
        $series = [];

        foreach ($metrics as $name => $value) {
            $series[] = [
                'metric' => "sitemonitor.{$name}",
                'points' => [[time(), $value]],
                'tags' => [
                    "monitor:{$monitor->name}",
                    "monitor_id:{$monitor->id}",
                    "type:{$monitor->type}",
                ],
            ];
        }

        Http::withHeaders([
            'DD-API-KEY' => config('services.datadog.api_key')
        ])->post('https://api.datadoghq.com/api/v1/series', [
            'series' => $series
        ]);
    }

    private function sendToNewRelic(Monitor $monitor, array $metrics): void
    {
        $events = [];

        foreach ($metrics as $name => $value) {
            $events[] = [
                'eventType' => 'SiteMonitorCheck',
                'monitorName' => $monitor->name,
                'monitorId' => $monitor->id,
                'monitorType' => $monitor->type,
                'metricName' => $name,
                'metricValue' => $value,
                'timestamp' => time(),
            ];
        }

        Http::withHeaders([
            'Api-Key' => config('services.newrelic.insert_key'),
            'Content-Type' => 'application/json'
        ])->post('https://insights-collector.newrelic.com/v1/accounts/' . config('services.newrelic.account_id') . '/events', $events);
    }

    private function formatIncidentDescription(Incident $incident): string
    {
        $monitor = $incident->monitor;
        
        return <<<DESC
**Monitor:** {$monitor->name}
**URL:** {$monitor->url}
**Type:** {$monitor->type}
**Severity:** {$incident->severity}
**Started:** {$incident->started_at}

**Description:**
{$incident->description}

[View in SiteMonitor]({$this->getAppUrl()}/incidents/{$incident->id})
DESC;
    }

    private function mapSeverityToJiraPriority(string $severity): string
    {
        return match ($severity) {
            'critical' => 'Highest',
            'major' => 'High',
            'minor' => 'Medium',
            default => 'Low',
        };
    }

    private function mapIncidentStatusToCachet(string $status): int
    {
        return match ($status) {
            'investigating' => 1,
            'identified' => 2,
            'watching' => 3,
            'resolved' => 4,
            default => 1,
        };
    }

    private function getAppUrl(): string
    {
        return config('app.url');
    }
}
