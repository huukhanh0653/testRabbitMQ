# TestLog API

A lightweight logging service API built with Laravel and RabbitMQ. This is a pure backend application focused on collecting and forwarding log messages.

## 🚀 Features

- **Pure API Backend**: No frontend, JSON responses only
- **RabbitMQ Integration**: Reliable message queuing for logs
- **Request/Response Logging**: Automatic HTTP request tracking
- **Correlation ID Support**: Track requests across services
- **Health Monitoring**: System health endpoints
- **Lightweight**: No database dependencies

## 📋 Requirements

- PHP 8.2+
- Composer
- RabbitMQ server

## 🛠️ Installation

1. **Clone and install**
```bash
git clone <repository-url>
cd TestLog
composer install
```

2. **Environment setup**
```bash
cp .env.example .env
php artisan key:generate
```

3. **Configure RabbitMQ in .env**
```bash
RABBITMQ_HOST=localhost
RABBITMQ_PORT=5672
RABBITMQ_USERNAME=admin
RABBITMQ_PASSWORD=songcat_logdb
RABBITMQ_VHOST=/
```

4. **Start RabbitMQ (Docker)**
```bash
# From the Log service directory
cd ../Log
docker-compose up -d
```

5. **Start the API**
```bash
php artisan serve
```

The API will be available at `http://localhost:8000`

## 📡 API Endpoints

### System
- `GET /api/health` - Health check with RabbitMQ status
- `GET /api/info` - API information and available endpoints

### Logging
- `POST /api/logs/send` - Send custom log message
- `POST /api/logs/test` - Test all log levels
- `GET /api/logs/status` - RabbitMQ connection status

## 📝 Usage Examples

### Health Check
```bash
curl http://localhost:8000/api/health
```

### Send Log Message
```bash
curl -X POST http://localhost:8000/api/logs/send \
  -H "Content-Type: application/json" \
  -H "X-Correlation-ID: test-123" \
  -d '{
    "level": "info",
    "message": "User logged in",
    "service": "auth-service",
    "metadata": {
      "user_id": 123,
      "ip": "192.168.1.1"
    }
  }'
```

### Test All Log Types
```bash
curl -X POST http://localhost:8000/api/logs/test
```

### Check RabbitMQ Status
```bash
curl http://localhost:8000/api/logs/status
```

## 🔧 Configuration

The application automatically configures RabbitMQ exchange and queues:

- **Exchange**: `healthcare_logs` (topic)
- **Queue**: `logs_queue`
- **Routing Keys**: `log.*`, `error.*`, `audit.*`

## 📊 Message Format

All log messages are sent as JSON with this structure:

```json
{
  "timestamp": "2025-08-27T10:30:00.000000Z",
  "level": "info",
  "message": "Log message",
  "service": "service-name",
  "metadata": {},
  "environment": "local",
  "correlationId": "testlog_123456",
  "host": "hostname",
  "ip": "192.168.1.1"
}
```

## 🧪 Testing

```bash
# Run tests
php artisan test

# Format code
php artisan pint
```

## 🐳 Docker Support

The application works with the RabbitMQ setup from the Log service:

```bash
# Start RabbitMQ and MongoDB
cd ../Log
docker-compose up -d

# The TestLog API connects to RabbitMQ automatically
```

## 🔍 Monitoring

Monitor the service:

- Health endpoint: `/api/health`
- RabbitMQ Management UI: `http://localhost:15672`
- Logs: `storage/logs/laravel.log`

## 📄 License

MIT License
