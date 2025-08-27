<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Services\RabbitMQService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class LogRequests
{
    private $rabbitMQService;

    public function __construct(RabbitMQService $rabbitMQService)
    {
        $this->rabbitMQService = $rabbitMQService;
    }

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $startTime = microtime(true);
        $correlationId = $this->generateCorrelationId();
        
        // Add correlation ID to request for tracking
        $request->attributes->set('correlation_id', $correlationId);

        // Log incoming request
        $this->logRequest($request, $correlationId);

        // Process the request
        $response = $next($request);

        // Calculate response time
        $endTime = microtime(true);
        $responseTime = round(($endTime - $startTime) * 1000, 2); // in milliseconds

        // Log outgoing response
        $this->logResponse($request, $response, $responseTime, $correlationId);

        // Add correlation ID to response headers for tracking
        $response->headers->set('X-Correlation-ID', $correlationId);

        return $response;
    }

    /**
     * Log incoming request
     */
    private function logRequest(Request $request, string $correlationId): void
    {
        try {
            // Build standardized request log structure
            $requestData = [
                'timestamp' => now()->toISOString(),
                'level' => 'INFO',
                'service' => 'testlog-api',
                'event' => 'HttpRequest',
                'userId' => auth()->id() ?? 'anonymous',
                'ipAddress' => $request->ip(),
                'description' => "HTTP Request: {$request->getMethod()} {$request->path()}",
                'correlationId' => $correlationId,
                'metadata' => [
                    'browser' => $this->getBrowserInfo($request),
                    'os' => $this->getOSInfo($request),
                    'location' => 'unknown',
                    'details' => [
                        'method' => $request->getMethod(),
                        'url' => $request->fullUrl(),
                        'path' => $request->path(),
                        'queryParameters' => $request->query->all(),
                        'headers' => $this->sanitizeHeaders($request->headers->all()),
                        'body' => $this->sanitizeRequestBody($request),
                        'contentType' => $request->getContentType(),
                        'contentLength' => $request->header('Content-Length'),
                        'referer' => $request->header('Referer'),
                        'accept' => $request->header('Accept'),
                        'userAgent' => $request->userAgent(),
                        'isJson' => $request->isJson(),
                        'hasFiles' => count($request->allFiles()) > 0
                    ]
                ]
            ];

            // Send to RabbitMQ
            $this->rabbitMQService->publishRequestLog($requestData, $correlationId);

            // Also log to Laravel log for backup
            Log::info('📥 Incoming Request', [
                'level' => 'info',
                'correlation_id' => $correlationId,
                'method' => $request->getMethod(),
                'url' => $request->fullUrl(),
                'ip' => $request->ip()
            ]);

        } catch (\Exception $e) {
            Log::error('❌ Failed to log request: ' . $e->getMessage());
        }
    }

    /**
     * Log outgoing response
     */
    private function logResponse(Request $request, Response $response, float $responseTime, string $correlationId): void
    {
        try {
            // Determine log level based on status code and response time
            $statusLevel = $this->getLogLevelFromStatusCode($response->getStatusCode());
            $timeLevel = $this->getLogLevelFromResponseTime($responseTime);
            
            // Use the higher severity level
            $level = $this->getHigherLogLevel($statusLevel, $timeLevel);
            
            // Build standardized response log structure
            $responseData = [
                'timestamp' => now()->toISOString(),
                'level' => strtoupper($level),
                'service' => 'testlog-api',
                'event' => 'HttpResponse',
                'userId' => auth()->id() ?? 'anonymous',
                'ipAddress' => $request->ip(),
                'description' => "HTTP Response: {$response->getStatusCode()} - " . (Response::$statusTexts[$response->getStatusCode()] ?? 'Unknown'),
                'correlationId' => $correlationId,
                'metadata' => [
                    'browser' => $this->getBrowserInfo($request),
                    'os' => $this->getOSInfo($request),
                    'location' => 'unknown',
                    'details' => [
                        'method' => $request->getMethod(),
                        'url' => $request->fullUrl(),
                        'path' => $request->path(),
                        'statusCode' => $response->getStatusCode(),
                        'statusText' => Response::$statusTexts[$response->getStatusCode()] ?? 'Unknown',
                        'responseTimeMs' => $responseTime,
                        'headers' => $this->sanitizeHeaders($response->headers->all()),
                        'contentType' => $response->headers->get('Content-Type'),
                        'contentLength' => $response->headers->get('Content-Length') ?: strlen($response->getContent()),
                        'body' => $this->sanitizeResponseBody($response)
                    ]
                ]
            ];

            // Send to RabbitMQ
            $this->rabbitMQService->publishRequestLog($responseData, $correlationId);

            // Also log to Laravel log for backup
            Log::log($level, '📤 Outgoing Response', [
                'level' => $level,
                'correlation_id' => $correlationId,
                'status' => $response->getStatusCode(),
                'response_time' => $responseTime . 'ms',
                'url' => $request->fullUrl()
            ]);

        } catch (\Exception $e) {
            Log::error('❌ Failed to log response: ' . $e->getMessage());
        }
    }

    /**
     * Sanitize request body (remove sensitive data)
     */
    private function sanitizeRequestBody(Request $request): array
    {
        $body = [];
        
        // Get all input data
        $input = $request->all();
        
        // Remove sensitive fields
        $sensitiveFields = ['password', 'password_confirmation', 'token', 'api_key', 'secret', 'credit_card', 'ssn'];
        
        foreach ($input as $key => $value) {
            if (in_array(strtolower($key), $sensitiveFields) || Str::contains(strtolower($key), $sensitiveFields)) {
                $body[$key] = '[REDACTED]';
            } else {
                // Limit large values
                if (is_string($value) && strlen($value) > 1000) {
                    $body[$key] = substr($value, 0, 1000) . '... [TRUNCATED]';
                } else {
                    $body[$key] = $value;
                }
            }
        }

        // Handle file uploads
        $allFiles = $request->allFiles();
        if (!empty($allFiles)) {
            $files = [];
            foreach ($allFiles as $key => $file) {
                if (is_array($file)) {
                    $files[$key] = array_map(function($f) {
                        return [
                            'name' => $f->getClientOriginalName(),
                            'size' => $f->getSize(),
                            'type' => $f->getClientMimeType()
                        ];
                    }, $file);
                } else {
                    $files[$key] = [
                        'name' => $file->getClientOriginalName(),
                        'size' => $file->getSize(),
                        'type' => $file->getClientMimeType()
                    ];
                }
            }
            $body['_files'] = $files;
        }

        return $body;
    }

    /**
     * Sanitize response body
     */
    private function sanitizeResponseBody(Response $response): string
    {
        $content = $response->getContent();
        
        // Only log first 2000 characters to avoid huge logs
        if (strlen($content) > 2000) {
            return substr($content, 0, 2000) . '... [TRUNCATED]';
        }
        
        // Try to decode JSON to check for sensitive data
        $decoded = json_decode($content, true);
        if (is_array($decoded)) {
            $sanitized = $this->sanitizeArray($decoded);
            return json_encode($sanitized);
        }
        
        return $content;
    }

    /**
     * Sanitize array data recursively
     */
    private function sanitizeArray(array $data): array
    {
        $sensitiveFields = ['password', 'token', 'api_key', 'secret', 'credit_card', 'ssn'];
        
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->sanitizeArray($value);
            } elseif (in_array(strtolower($key), $sensitiveFields) || Str::contains(strtolower($key), $sensitiveFields)) {
                $data[$key] = '[REDACTED]';
            }
        }
        
        return $data;
    }

    /**
     * Sanitize headers (remove sensitive headers)
     */
    private function sanitizeHeaders(array $headers): array
    {
        $sensitiveHeaders = ['authorization', 'cookie', 'x-api-key', 'x-auth-token'];
        
        foreach ($headers as $key => $value) {
            if (in_array(strtolower($key), $sensitiveHeaders)) {
                $headers[$key] = '[REDACTED]';
            }
        }
        
        return $headers;
    }

    /**
     * Generate unique correlation ID
     */
    private function generateCorrelationId(): string
    {
        return 'req_' . Str::uuid()->toString();
    }

    /**
     * Determine log level based on HTTP status code
     */
    private function getLogLevelFromStatusCode(int $statusCode): string
    {
        if ($statusCode >= 500) {
            return 'error';     // 5xx Server Errors
        } elseif ($statusCode >= 400) {
            return 'warning';   // 4xx Client Errors
        } elseif ($statusCode >= 300) {
            return 'info';      // 3xx Redirects
        } else {
            return 'info';      // 2xx Success, 1xx Informational
        }
    }

    /**
     * Determine log level based on response time
     */
    private function getLogLevelFromResponseTime(float $responseTime): string
    {
        if ($responseTime > 5000) {      // > 5 seconds
            return 'error';
        } elseif ($responseTime > 2000) {  // > 2 seconds
            return 'warning';
        } else {
            return 'info';
        }
    }

    /**
     * Get the higher severity log level between two levels
     */
    private function getHigherLogLevel(string $level1, string $level2): string
    {
        $levelPriority = [
            'info' => 1,
            'warning' => 2,
            'error' => 3
        ];

        $priority1 = $levelPriority[$level1] ?? 1;
        $priority2 = $levelPriority[$level2] ?? 1;

        return $priority1 >= $priority2 ? $level1 : $level2;
    }

    /**
     * Get browser information from User-Agent
     */
    private function getBrowserInfo(Request $request): string
    {
        $userAgent = $request->userAgent();
        
        if (!$userAgent) return 'unknown';
        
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
    private function getOSInfo(Request $request): string
    {
        $userAgent = $request->userAgent();
        
        if (!$userAgent) return 'unknown';
        
        if (strpos($userAgent, 'Windows') !== false) return 'Windows';
        if (strpos($userAgent, 'Macintosh') !== false || strpos($userAgent, 'Mac OS') !== false) return 'macOS';
        if (strpos($userAgent, 'Linux') !== false) return 'Linux';
        if (strpos($userAgent, 'Android') !== false) return 'Android';
        if (strpos($userAgent, 'iPhone') !== false || strpos($userAgent, 'iPad') !== false) return 'iOS';
        
        return 'Other';
    }
}
