<?php

namespace App\Services;

use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;
use PhpAmqpLib\Channel\AMQPChannel;
use Illuminate\Support\Facades\Log;
use Exception;

// Suppress PHP deprecation warnings from php-amqplib
error_reporting(E_ALL & ~E_DEPRECATED);

class RabbitMQService
{
    private $connection;
    private $channel;
    private $exchangeName = 'healthcare_logs';
    private $queueName = 'logs_queue';
    private $isConnected = false;

    public function __construct()
    {
        $this->connect();
    }

    /**
     * Establish connection to RabbitMQ
     */
    private function connect()
    {
        try {
            $this->connection = new AMQPStreamConnection(
                env('RABBITMQ_HOST', 'rabbitmq'),
                env('RABBITMQ_PORT', 5672),
                env('RABBITMQ_USERNAME', 'admin'),
                env('RABBITMQ_PASSWORD', 'songcat_logdb'),
                env('RABBITMQ_VHOST', '/'),
                false, // insist
                'AMQPLAIN', // login method
                null, // login response
                'en_US', // locale
                3.0, // connection timeout
                3.0, // read write timeout
                null, // context
                false, // keepalive
                0 // heartbeat
            );

            $this->channel = $this->connection->channel();
            $this->setupExchangeAndQueue();
            $this->isConnected = true;

            Log::info('✅ Connected to RabbitMQ successfully', [
                'host' => env('RABBITMQ_HOST', 'rabbitmq'),
                'port' => env('RABBITMQ_PORT', 5672),
                'exchange' => $this->exchangeName,
                'queue' => $this->queueName
            ]);

        } catch (Exception $e) {
            Log::error('❌ Failed to connect to RabbitMQ: ' . $e->getMessage());
            $this->isConnected = false;
            // Don't throw exception to allow app to start without RabbitMQ
        }
    }

    /**
     * Setup exchange and queue
     */
    private function setupExchangeAndQueue()
    {
        if (!$this->channel) return;

        try {
            // Declare exchange (topic type for flexible routing)
            $this->channel->exchange_declare(
                $this->exchangeName,
                'topic',
                false,  // passive
                true,   // durable
                false,  // auto_delete
                false,  // internal
                false   // nowait
            );

            // Declare queue
            $this->channel->queue_declare(
                $this->queueName,
                false,  // passive
                true,   // durable
                false,  // exclusive
                false,  // auto_delete
                false   // nowait
            );

            // Bind queue to exchange with routing patterns
            $this->channel->queue_bind($this->queueName, $this->exchangeName, 'log.*');
            $this->channel->queue_bind($this->queueName, $this->exchangeName, 'error.*');
            $this->channel->queue_bind($this->queueName, $this->exchangeName, 'audit.*');
            $this->channel->queue_bind($this->queueName, $this->exchangeName, 'request.*');
            
            // Bind for incoming/outgoing request patterns
            $this->channel->queue_bind($this->queueName, $this->exchangeName, 'incoming_request.*');
            $this->channel->queue_bind($this->queueName, $this->exchangeName, 'outgoing_response.*');

            Log::info('📨 RabbitMQ exchange and queue configured successfully');

        } catch (Exception $e) {
            Log::error('❌ Failed to setup RabbitMQ exchange/queue: ' . $e->getMessage());
            $this->isConnected = false;
        }
    }

    /**
     * Publish log message to RabbitMQ
     */
    public function publishLog(string $level, string $message, string $service, array $metadata = [], string $correlationId = null)
    {
        if (!$this->isConnected || !$this->channel) {
            Log::warning('RabbitMQ not available, skipping message publication');
            return null;
        }

        try {
            $logData = [
                'timestamp' => now()->toISOString(),
                'level' => $level,
                'message' => $message,
                'service' => $service,
                'metadata' => $metadata,
                'environment' => env('APP_ENV', 'local'),
                'correlationId' => $correlationId ?: $this->generateCorrelationId(),
                'host' => gethostname() ?: 'unknown',
                'ip' => request()->ip() ?? 'unknown',
                'source' => 'testlog-api'
            ];

            $messageBody = json_encode($logData, JSON_UNESCAPED_UNICODE);
            $routingKey = "log.{$level}";

            $msg = new AMQPMessage($messageBody, [
                'delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT,
                'timestamp' => time(),
                'correlation_id' => $logData['correlationId'],
                'content_type' => 'application/json',
                'content_encoding' => 'UTF-8'
            ]);

            $this->channel->basic_publish($msg, $this->exchangeName, $routingKey);

            Log::debug("📤 Log published to RabbitMQ", [
                'routing_key' => $routingKey,
                'correlation_id' => $logData['correlationId'],
                'service' => $service,
                'level' => $level
            ]);

            return $logData['correlationId'];

        } catch (Exception $e) {
            Log::error('❌ Failed to publish log to RabbitMQ: ' . $e->getMessage());
            $this->isConnected = false;
            return null;
        }
    }

    /**
     * Publish request/response log
     */
    public function publishRequestLog(array $requestData, string $correlationId = null)
    {
        if (!$this->isConnected || !$this->channel) {
            Log::warning('RabbitMQ not available, skipping request log');
            return null;
        }

        try {
            $logData = array_merge($requestData, [
                'timestamp' => now()->toISOString(),
                'correlationId' => $correlationId ?: $this->generateCorrelationId(),
                'environment' => env('APP_ENV', 'local'),
                'source' => 'testlog-api'
            ]);

            $messageBody = json_encode($logData, JSON_UNESCAPED_UNICODE);
            
            // Create routing key based on request type and method
            $requestType = $requestData['type'] ?? 'request';
            $method = strtolower($requestData['method'] ?? 'unknown');
            $routingKey = "{$requestType}.{$method}";

            $msg = new AMQPMessage($messageBody, [
                'delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT,
                'timestamp' => time(),
                'correlation_id' => $logData['correlationId'],
                'content_type' => 'application/json',
                'content_encoding' => 'UTF-8'
            ]);

            $this->channel->basic_publish($msg, $this->exchangeName, $routingKey);

            Log::debug("📤 Request log published to RabbitMQ", [
                'routing_key' => $routingKey,
                'correlation_id' => $logData['correlationId'],
                'method' => $requestData['method'] ?? 'unknown',
                'url' => $requestData['url'] ?? 'unknown',
                'type' => $requestType
            ]);

            return $logData['correlationId'];

        } catch (Exception $e) {
            Log::error('❌ Failed to publish request log to RabbitMQ: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Generate correlation ID
     */
    private function generateCorrelationId(): string
    {
        return 'testlog_' . uniqid() . '_' . time();
    }

    /**
     * Get connection status
     */
    public function getConnectionStatus(): array
    {
        return [
            'connected' => $this->isConnected && $this->connection && $this->connection->isConnected(),
            'channel_open' => $this->channel && $this->channel->is_open(),
            'exchange' => $this->exchangeName,
            'queue' => $this->queueName,
            'host' => env('RABBITMQ_HOST', 'rabbitmq'),
            'port' => env('RABBITMQ_PORT', 5672),
            'username' => env('RABBITMQ_USERNAME', 'admin'),
            'vhost' => env('RABBITMQ_VHOST', '/'),
            'last_check' => now()->toISOString()
        ];
    }

    /**
     * Test connection by sending a ping message
     */
    public function testConnection(): bool
    {
        try {
            if (!$this->isConnected || !$this->channel) {
                return false;
            }

            // Try to send a test message
            $testData = [
                'type' => 'connection_test',
                'timestamp' => now()->toISOString(),
                'message' => 'RabbitMQ connection test'
            ];

            $msg = new AMQPMessage(json_encode($testData), [
                'delivery_mode' => AMQPMessage::DELIVERY_MODE_NON_PERSISTENT
            ]);

            $this->channel->basic_publish($msg, $this->exchangeName, 'log.test');
            
            return true;

        } catch (Exception $e) {
            Log::error('❌ RabbitMQ connection test failed: ' . $e->getMessage());
            $this->isConnected = false;
            return false;
        }
    }

    /**
     * Reconnect to RabbitMQ
     */
    public function reconnect()
    {
        $this->disconnect();
        $this->connect();
    }

    /**
     * Close connection
     */
    public function disconnect()
    {
        try {
            if ($this->channel) {
                $this->channel->close();
            }
            if ($this->connection) {
                $this->connection->close();
            }
            $this->isConnected = false;
            Log::info('📴 Disconnected from RabbitMQ');
        } catch (Exception $e) {
            Log::error('❌ Error disconnecting from RabbitMQ: ' . $e->getMessage());
        }
    }

    public function __destruct()
    {
        $this->disconnect();
    }
}