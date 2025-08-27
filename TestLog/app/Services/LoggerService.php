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
            // Add request context to metadata if available
            if (request()) {
                $metadata = array_merge($metadata, [
                    'request_id' => $correlationId,
                    'user_agent' => request()->userAgent(),
                    'ip' => request()->ip(),
                    'url' => request()->fullUrl() ?? 'N/A',
                    'method' => request()->method() ?? 'N/A'
                ]);
            }

            // Send to RabbitMQ
            $this->rabbitMQService->publishLog($level, $message, $service, $metadata, $correlationId);
            
            // Also log locally for backup
            Log::{$level}($message, array_merge($metadata, [
                'correlation_id' => $correlationId,
                'sent_to_rabbitmq' => true
            ]));
            
            return $correlationId;

        } catch (\Exception $e) {
            // Fallback to local logging only if RabbitMQ fails
            Log::error('Failed to send log to RabbitMQ: ' . $e->getMessage());
            Log::{$level}($message, array_merge($metadata, [
                'correlation_id' => $correlationId,
                'sent_to_rabbitmq' => false,
                'fallback' => true
            ]));
            return $correlationId;
        }
    }

    /**
     * Log HTTP request details
     */
    public function logRequest(Request $request, string $service = 'testlog-api')
    {
        $correlationId = $this->getCorrelationId();
        
        $requestData = [
            'type' => 'http_request',
            'method' => $request->method(),
            'url' => $request->fullUrl(),
            'path' => $request->getPathInfo(),
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'headers' => $this->filterHeaders($request->headers->all()),
            'query_params' => $request->query(),
            'body_size' => strlen($request->getContent()),
            'service' => $service,
            'has_files' => $request->hasFile('*'),
            'is_json' => $request->isJson(),
            'content_type' => $request->header('Content-Type'),
            'accept' => $request->header('Accept')
        ];

        try {
            // Send to RabbitMQ
            $this->rabbitMQService->publishRequestLog($requestData, $correlationId);
            
            // Also log locally
            Log::info("HTTP Request: {$request->method()} {$request->getPathInfo()}", [
                'correlation_id' => $correlationId,
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'sent_to_rabbitmq' => true
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to log request to RabbitMQ: ' . $e->getMessage());
            Log::info("HTTP Request: {$request->method()} {$request->getPathInfo()}", [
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
        
        $responseData = [
            'type' => 'http_response',
            'status_code' => $statusCode,
            'status_text' => $this->getStatusText($statusCode),
            'content_length' => $contentLength,
            'duration_ms' => $duration ? round($duration * 1000, 2) : null,
            'service' => $service,
            'headers' => is_object($response) ? $this->filterHeaders($response->headers->all()) : [],
            'content_type' => is_object($response) ? $response->headers->get('Content-Type') : 'unknown'
        ];

        $level = $statusCode >= 400 ? 'error' : 'info';
        $message = "HTTP Response: {$statusCode} - {$this->getStatusText($statusCode)}";

        try {
            // Send to RabbitMQ
            $this->rabbitMQService->publishLog($level, $message, $service, $responseData, $correlationId);
            
            // Also log locally
            Log::{$level}($message, [
                'correlation_id' => $correlationId,
                'status_code' => $statusCode,
                'duration_ms' => $responseData['duration_ms'],
                'sent_to_rabbitmq' => true
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to log response to RabbitMQ: ' . $e->getMessage());
            Log::{$level}($message, [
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
        
        $auditData = array_merge($metadata, [
            'type' => 'audit',
            'action' => $action,
            'timestamp' => now()->toISOString(),
            'user_id' => auth()->id() ?? 'anonymous',
            'session_id' => session()->getId() ?? 'N/A',
            'ip' => request()->ip() ?? 'unknown',
            'user_agent' => request()->userAgent() ?? 'unknown'
        ]);

        $message = "Audit: {$action}";

        try {
            // Send to RabbitMQ with audit routing
            $this->rabbitMQService->publishLog('info', $message, $service, $auditData, $correlationId);
            
            // Also log locally
            Log::info($message, array_merge($auditData, [
                'correlation_id' => $correlationId,
                'sent_to_rabbitmq' => true
            ]));

        } catch (\Exception $e) {
            Log::error('Failed to send audit log to RabbitMQ: ' . $e->getMessage());
            Log::info($message, array_merge($auditData, [
                'correlation_id' => $correlationId,
                'sent_to_rabbitmq' => false,
                'fallback' => true
            ]));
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
}