# Healthcare Log Service

Centralized logging service for healthcare microservices using RabbitMQ and MongoDB.

## Features

- 🔄 **Asynchronous Logging**: Uses RabbitMQ for reliable message queuing
- 📊 **MongoDB Storage**: Stores logs in MongoDB with indexing for fast queries
- 🔍 **Log Filtering**: Filter logs by level, service, time range, and correlation ID
- 📈 **Statistics**: Get log statistics and analytics
- 🔗 **Correlation Tracking**: Track requests across microservices
- ✅ **Health Monitoring**: Health check endpoints for monitoring
- 🛡️ **Error Handling**: Graceful error handling and recovery

## Architecture

```
[Microservice] → [RabbitMQ] → [Log Service] → [MongoDB]
                     ↓
                [Log Consumer] → [Database]
```

## Installation

1. Install dependencies:
```bash
npm install
```

2. Configure environment variables:
```bash
cp .env.example .env
# Edit .env with your configuration
```

3. Start the services:
```bash
# Start MongoDB (if not using Docker)
mongod

# Start RabbitMQ (if not using Docker)
rabbitmq-server

# Start the log service
npm start
```

## Environment Variables

```
PORT=3000
MONGODB_URI=mongodb://localhost:27017/logdb
RABBITMQ_URL=amqp://localhost
NODE_ENV=development
```

## API Endpoints

### Send Log
```http
POST /logs
Content-Type: application/json

{
  "level": "info|warn|error|debug",
  "message": "Log message",
  "service": "service-name",
  "metadata": {
    "key": "value"
  }
}
```

### Send Audit Log
```http
POST /audit
Content-Type: application/json

{
  "action": "user_login",
  "service": "auth-service",
  "metadata": {
    "userId": "123",
    "ip": "192.168.1.1"
  }
}
```

### Retrieve Logs
```http
GET /logs?level=error&service=auth-service&from=2023-01-01&to=2023-12-31&limit=100&page=1
```

### Get Statistics
```http
GET /stats?service=auth-service&from=2023-01-01&to=2023-12-31
```

### Health Check
```http
GET /health
```

## Response Format

### Success Response
```json
{
  "success": true,
  "data": {},
  "correlationId": "uuid"
}
```

### Error Response
```json
{
  "error": "Error message",
  "correlationId": "uuid"
}
```

## Log Levels

- **info**: General information
- **warn**: Warning messages
- **error**: Error conditions
- **debug**: Debug information

## Correlation ID

Each request gets a correlation ID that can be used to track related logs across services:

- Set in header: `x-correlation-id`
- Returned in all responses
- Automatically generated if not provided

## Usage Examples

### From Node.js Application

```javascript
const axios = require('axios');

// Send log
await axios.post('http://log-service:3000/logs', {
  level: 'info',
  message: 'User authenticated successfully',
  service: 'auth-service',
  metadata: {
    userId: 'user123',
    sessionId: 'session456'
  }
});

// Send audit log
await axios.post('http://log-service:3000/audit', {
  action: 'patient_data_accessed',
  service: 'patient-service',
  metadata: {
    patientId: 'patient789',
    accessedBy: 'doctor123'
  }
});
```

### Using curl

```bash
# Send info log
curl -X POST http://localhost:3000/logs \
  -H "Content-Type: application/json" \
  -d '{
    "level": "info",
    "message": "Service started",
    "service": "appointment-service"
  }'

# Get logs
curl "http://localhost:3000/logs?level=error&limit=10"
```

## Testing

Run the test script to verify the log system:

```bash
npm test
```

This will:
1. Check health status
2. Send various types of logs
3. Retrieve and display logs
4. Show statistics

## Docker Support

Build and run with Docker:

```bash
# Build image
npm run docker:build

# Run container
npm run docker:run
```

## Monitoring

Monitor the service using the health endpoint:

- **Database status**: MongoDB connection
- **RabbitMQ status**: Message queue connection
- **Overall health**: Combined status

## Production Considerations

1. **Security**: Add authentication/authorization
2. **Rate Limiting**: Implement rate limiting for API endpoints
3. **Log Retention**: Set up log retention policies
4. **Monitoring**: Set up alerts for service health
5. **Scaling**: Use multiple consumer instances for high throughput
6. **Backup**: Regular MongoDB backups

## Troubleshooting

### Common Issues

1. **RabbitMQ Connection Failed**
   - Check RabbitMQ is running
   - Verify connection URL
   - Check firewall settings

2. **MongoDB Connection Failed**
   - Check MongoDB is running
   - Verify connection string
   - Check database permissions

3. **High Memory Usage**
   - Monitor log volume
   - Implement log rotation
   - Check for memory leaks

## License

MIT
