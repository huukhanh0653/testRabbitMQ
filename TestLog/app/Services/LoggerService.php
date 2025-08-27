<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;

class LoggerService
{
    private $rabbitMQService;
    private $correlationId;

    public function __construct(RabbitMQService $rabbitMQService)
    {
        $this->rabbitMQService = $rabbitMQService;
    }

    /**
     * Set correlation ID for tracking requests
     */
    public function setCorrelationId(string $correlationId)
    {
        $this->correlationId = $correlationId;
        return $this;
    }

    /**
     * Get or generate correlation ID
     */
    public function getCorrelationId(): string
    {
        if (!$this->correlationId) {
            $this->correlationId = 'testlog_' . uniqid() . '_' . time();
        }
        return $this->correlationId;
    }

    /**
     * Log info message
     */
    public function info(string $message, string $service = 'testlog-api', array $metadata = [])
    {
        return $this->log('info', $message, $service, $metadata);
    }

    /**
     * Log warning message
     */
    public function warning(string $message, string $service = 'testlog-api', array $metadata = [])
    {
        return $this->log('warning', $message, $service, $metadata);
    }

    /**
     * Log error message
     */
    public function error(string $message, string $service = 'testlog-api', array $metadata = [])
    {
        return $this->log('error', $message, $service, $metadata);
    }

    /**
     * Log debug message
     */
    public function debug(string $message, string $service = 'testlog-api', array $metadata = [])
    {
        return $this->log('debug', $message, $service, $metadata);
    }

    /**
     * Common log method
     */
    private function log(string $level, string $message, string $service, array $metadata)
    {
        $correlationId = $this->getCorrelationId();
        
        try {
            // Build standardized log structure
            $logData = [
                'timestamp' => now()->toISOString(),
                'level' => strtoupper($level),
                'service' => $service,
                'event' => $metadata['event'] ?? 'GeneralEvent',
                'userId' => $metadata['userId'] ?? auth()->id() ?? 'anonymous',
                'ipAddress' => request() ? request()->ip() : ($metadata['ipAddress'] ?? 'unknown'),
                'description' => $message,
                'correlationId' => $correlationId,
                'metadata' => [
                    'browser' => $this->getBrowserInfo(),
                    'os' => $this->getOSInfo(),
                    'location' => $metadata['location'] ?? 'unknown',
                    'details' => array_merge($this->getRequestDetails(), $metadata['details'] ?? [])
                ]
            ];

            // Send to RabbitMQ
            $this->rabbitMQService->publishLog($level, $message, $service, $logData, $correlationId);
            
            // Also log locally for backup
            Log::{$level}($message, array_merge($logData, [
                'sent_to_rabbitmq' => true
            ]));
            
            return $correlationId;

        } catch (\Exception $e) {
            // Fallback to local logging only if RabbitMQ fails
            Log::error('Failed to send log to RabbitMQ: ' . $e->getMessage());
            Log::{$level}($message, [
                'correlation_id' => $correlationId,
                'sent_to_rabbitmq' => false,
                'fallback' => true
            ]);
            return $correlationId;
        }
    }

    /**
     * Log HTTP request details
     */
    public function logRequest(Request $request, string $service = 'testlog-api')
    {
        $correlationId = $this->getCorrelationId();
        
        // Build standardized log structure for HTTP requests
        $logData = [
            'timestamp' => now()->toISOString(),
            'level' => 'INFO',
            'service' => $service,
            'event' => 'HttpRequest',
            'userId' => auth()->id() ?? 'anonymous',
            'ipAddress' => $request->ip(),
            'description' => "HTTP Request: {$request->method()} {$request->getPathInfo()}",
            'correlationId' => $correlationId,
            'metadata' => [
                'browser' => $this->getBrowserInfo(),
                'os' => $this->getOSInfo(),
                'location' => 'unknown', // Can be enhanced with GeoIP
                'details' => [
                    'method' => $request->method(),
                    'url' => $request->fullUrl(),
                    'path' => $request->getPathInfo(),
                    'headers' => $this->filterHeaders($request->headers->all()),
                    'queryParams' => $request->query(),
                    'bodySize' => strlen($request->getContent()),
                    'hasFiles' => $this->hasAnyFiles($request),
                    'isJson' => $request->isJson(),
                    'contentType' => $request->header('Content-Type'),
                    'accept' => $request->header('Accept')
                ]
            ]
        ];

        try {
            // Send to RabbitMQ
            $this->rabbitMQService->publishRequestLog($logData, $correlationId);
            
            // Also log locally
            Log::info($logData['description'], [
                'correlation_id' => $correlationId,
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'sent_to_rabbitmq' => true
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to log request to RabbitMQ: ' . $e->getMessage());
            Log::info($logData['description'], [
                'correlation_id' => $correlationId,
                'ip' => $request->ip(),
                'sent_to_rabbitmq' => false,
                'fallback' => true
            ]);
        }

        return $correlationId;
    }

    /**
     * Log HTTP response details
     */
    public function logResponse($response, string $service = 'testlog-api', float $duration = null)
    {
        $correlationId = $this->getCorrelationId();
        
        $statusCode = is_object($response) ? $response->getStatusCode() : 200;
        $contentLength = is_object($response) ? strlen($response->getContent()) : 0;
        $level = $statusCode >= 500 ? 'ERROR' : ($statusCode >= 400 ? 'WARN' : 'INFO');
        
        // Build standardized log structure for HTTP responses
        $logData = [
            'timestamp' => now()->toISOString(),
            'level' => $level,
            'service' => $service,
            'event' => 'HttpResponse',
            'userId' => auth()->id() ?? 'anonymous',
            'ipAddress' => request() ? request()->ip() : 'unknown',
            'description' => "HTTP Response: {$statusCode} - {$this->getStatusText($statusCode)}",
            'correlationId' => $correlationId,
            'metadata' => [
                'browser' => $this->getBrowserInfo(),
                'os' => $this->getOSInfo(),
                'location' => 'unknown',
                'details' => [
                    'statusCode' => $statusCode,
                    'statusText' => $this->getStatusText($statusCode),
                    'contentLength' => $contentLength,
                    'durationMs' => $duration ? round($duration * 1000, 2) : null,
                    'headers' => is_object($response) ? $this->filterHeaders($response->headers->all()) : [],
                    'contentType' => is_object($response) ? $response->headers->get('Content-Type') : 'unknown'
                ]
            ]
        ];

        $logLevel = strtolower($level);

        try {
            // Send to RabbitMQ
            $this->rabbitMQService->publishLog($logLevel, $logData['description'], $service, $logData, $correlationId);
            
            // Also log locally
            Log::{$logLevel}($logData['description'], [
                'correlation_id' => $correlationId,
                'status_code' => $statusCode,
                'duration_ms' => $logData['metadata']['details']['durationMs'],
                'sent_to_rabbitmq' => true
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to log response to RabbitMQ: ' . $e->getMessage());
            Log::{$logLevel}($logData['description'], [
                'correlation_id' => $correlationId,
                'status_code' => $statusCode,
                'sent_to_rabbitmq' => false,
                'fallback' => true
            ]);
        }

        return $correlationId;
    }

    /**
     * Log audit action
     */
    public function audit(string $action, string $service = 'testlog-api', array $metadata = [])
    {
        $correlationId = $this->getCorrelationId();
        
        // Build standardized log structure for audit events
        $logData = [
            'timestamp' => now()->toISOString(),
            'level' => 'INFO',
            'service' => $service,
            'event' => $metadata['event'] ?? 'AuditEvent',
            'userId' => $metadata['userId'] ?? auth()->id() ?? 'anonymous',
            'ipAddress' => request() ? request()->ip() : ($metadata['ipAddress'] ?? 'unknown'),
            'description' => $metadata['description'] ?? "Audit: {$action}",
            'correlationId' => $correlationId,
            'metadata' => [
                'browser' => $this->getBrowserInfo(),
                'os' => $this->getOSInfo(),
                'location' => $metadata['location'] ?? 'unknown',
                'details' => array_merge([
                    'action' => $action,
                    'sessionId' => session()->getId() ?? 'N/A',
                    'userRole' => $metadata['userRole'] ?? 'unknown',
                    'resource' => $metadata['resource'] ?? 'unknown',
                    'changes' => $metadata['changes'] ?? []
                ], $metadata['details'] ?? [])
            ]
        ];

        try {
            // Send to RabbitMQ with audit routing
            $this->rabbitMQService->publishLog('info', $logData['description'], $service, $logData, $correlationId);
            
            // Also log locally
            Log::info($logData['description'], [
                'correlation_id' => $correlationId,
                'action' => $action,
                'user_id' => $logData['userId'],
                'sent_to_rabbitmq' => true
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to send audit log to RabbitMQ: ' . $e->getMessage());
            Log::info($logData['description'], [
                'correlation_id' => $correlationId,
                'action' => $action,
                'user_id' => $logData['userId'],
                'sent_to_rabbitmq' => false,
                'fallback' => true
            ]);
        }

        return $correlationId;
    }

    /**
     * Get RabbitMQ connection status
     */
    public function getConnectionStatus(): array
    {
        return $this->rabbitMQService->getConnectionStatus();
    }

    /**
     * Test RabbitMQ connection
     */
    public function testConnection(): bool
    {
        return $this->rabbitMQService->testConnection();
    }

    /**
     * Filter sensitive headers
     */
    private function filterHeaders(array $headers): array
    {
        $sensitiveHeaders = ['authorization', 'cookie', 'set-cookie', 'x-api-key', 'x-auth-token'];
        
        $filtered = [];
        foreach ($headers as $key => $value) {
            if (in_array(strtolower($key), $sensitiveHeaders)) {
                $filtered[$key] = '[FILTERED]';
            } else {
                $filtered[$key] = $value;
            }
        }
        
        return $filtered;
    }

    /**
     * Get HTTP status text
     */
    private function getStatusText(int $statusCode): string
    {
        $statusTexts = [
            200 => 'OK',
            201 => 'Created',
            204 => 'No Content',
            400 => 'Bad Request',
            401 => 'Unauthorized',
            403 => 'Forbidden',
            404 => 'Not Found',
            422 => 'Unprocessable Entity',
            500 => 'Internal Server Error',
            502 => 'Bad Gateway',
            503 => 'Service Unavailable'
        ];

        return $statusTexts[$statusCode] ?? 'Unknown';
    }

    /**
     * Bulk log multiple messages at once
     */
    public function bulkLog(array $logs, string $service = 'testlog-api')
    {
        $correlationId = $this->getCorrelationId();
        $results = [];

        foreach ($logs as $log) {
            $level = $log['level'] ?? 'info';
            $message = $log['message'] ?? '';
            $metadata = $log['metadata'] ?? [];

            $results[] = $this->log($level, $message, $service, $metadata);
        }

        return $results;
    }

    /**
     * Get browser information from User-Agent
     */
    private function getBrowserInfo(): string
    {
        if (!request() || !request()->userAgent()) {
            return 'unknown';
        }

        $userAgent = request()->userAgent();
        
        if (strpos($userAgent, 'Chrome') !== false) return 'Chrome';
        if (strpos($userAgent, 'Firefox') !== false) return 'Firefox';
        if (strpos($userAgent, 'Safari') !== false) return 'Safari';
        if (strpos($userAgent, 'Edge') !== false) return 'Edge';
        if (strpos($userAgent, 'Opera') !== false) return 'Opera';
        
        return 'Other';
    }

    /**
     * Get OS information from User-Agent
     */
    private function getOSInfo(): string
    {
        if (!request() || !request()->userAgent()) {
            return 'unknown';
        }

        $userAgent = request()->userAgent();
        
        if (strpos($userAgent, 'Windows') !== false) return 'Windows';
        if (strpos($userAgent, 'Macintosh') !== false || strpos($userAgent, 'Mac OS') !== false) return 'macOS';
        if (strpos($userAgent, 'Linux') !== false) return 'Linux';
        if (strpos($userAgent, 'Android') !== false) return 'Android';
        if (strpos($userAgent, 'iPhone') !== false || strpos($userAgent, 'iPad') !== false) return 'iOS';
        
        return 'Other';
    }

    /**
     * Get request details
     */
    private function getRequestDetails(): array
    {
        if (!request()) {
            return [];
        }

        return [
            'url' => request()->fullUrl(),
            'method' => request()->method(),
            'contentType' => request()->header('Content-Type'),
            'acceptLanguage' => request()->header('Accept-Language'),
            'referrer' => request()->header('Referer'),
            'isAjax' => request()->ajax(),
            'isJson' => request()->isJson(),
            'hasFiles' => $this->hasAnyFiles(request())
        ];
    }

    /**
     * Check if request has any files (safe version)
     */
    private function hasAnyFiles($request): bool
    {
        try {
            return count($request->allFiles()) > 0;
        } catch (\Exception $e) {
            return false;
        }
    }
}