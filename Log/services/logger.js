const rabbitmqService = require('./rabbitmq');
const { v4: uuidv4 } = require('uuid');

class LoggerService {
  constructor() {
    this.correlationId = null;
  }

  setCorrelationId(id) {
    this.correlationId = id;
  }

  generateCorrelationId() {
    this.correlationId = uuidv4();
    return this.correlationId;
  }

  async sendLog(level, message, service, metadata = {}) {
    try {
      const logData = {
        timestamp: new Date().toISOString(),
        level: level.toUpperCase(),
        service: service,
        event: metadata.event || 'GeneralEvent',
        userId: metadata.userId || 'anonymous',
        ipAddress: metadata.ipAddress || 'unknown',
        description: message,
        correlationId: this.correlationId || this.generateCorrelationId(),
        metadata: {
          browser: metadata.browser || 'unknown',
          os: metadata.os || 'unknown',
          location: metadata.location || 'unknown',
          details: metadata.details || {}
        },
        environment: process.env.NODE_ENV || 'development'
      };

      const routingKey = `log.${level.toLowerCase()}`;
      await rabbitmqService.publishLog(routingKey, logData);
      
      return logData;
    } catch (error) {
      console.error('❌ Error sending log:', error);
      throw error;
    }
  }

  async info(message, service, metadata = {}) {
    return this.sendLog('info', message, service, metadata);
  }

  async warn(message, service, metadata = {}) {
    return this.sendLog('warn', message, service, metadata);
  }

  async error(message, service, metadata = {}) {
    return this.sendLog('error', message, service, metadata);
  }

  async debug(message, service, metadata = {}) {
    return this.sendLog('debug', message, service, metadata);
  }

  // Audit logs với routing key khác
  async audit(action, service, metadata = {}) {
    try {
      const logData = {
        timestamp: new Date().toISOString(),
        level: 'INFO',
        service: service,
        event: metadata.event || 'AuditEvent',
        userId: metadata.userId || 'anonymous',
        ipAddress: metadata.ipAddress || 'unknown',
        description: metadata.description || `Audit: ${action}`,
        correlationId: this.correlationId || this.generateCorrelationId(),
        metadata: {
          browser: metadata.browser || 'unknown',
          os: metadata.os || 'unknown',
          location: metadata.location || 'unknown',
          details: {
            action: action,
            ...metadata.details || {}
          }
        },
        environment: process.env.NODE_ENV || 'development'
      };

      const routingKey = `audit.${service}`;
      await rabbitmqService.publishLog(routingKey, logData);
      
      return logData;
    } catch (error) {
      console.error('❌ Error sending audit log:', error);
      throw error;
    }
  }

  // Log HTTP requests theo cấu trúc mới
  async logHttpRequest(req, service = 'web-service') {
    const userAgent = req.headers['user-agent'] || '';
    
    return this.info(
      `HTTP Request: ${req.method} ${req.path}`,
      service,
      {
        event: 'HttpRequest',
        userId: req.user?.id || 'anonymous',
        ipAddress: req.ip || req.connection?.remoteAddress || 'unknown',
        browser: this.getBrowserFromUserAgent(userAgent),
        os: this.getOSFromUserAgent(userAgent),
        location: 'unknown', // Can be enhanced with GeoIP
        details: {
          method: req.method,
          url: req.originalUrl || req.url,
          path: req.path,
          query: req.query,
          headers: this.sanitizeHeaders(req.headers),
          userAgent: userAgent,
          referrer: req.headers.referer || req.headers.referrer,
          contentType: req.headers['content-type']
        }
      }
    );
  }

  // Log HTTP responses theo cấu trúc mới
  async logHttpResponse(req, res, responseTime, service = 'web-service') {
    const userAgent = req.headers['user-agent'] || '';
    const statusCode = res.statusCode;
    let level = 'INFO';
    
    if (statusCode >= 500) level = 'ERROR';
    else if (statusCode >= 400) level = 'WARN';
    
    return this.sendLog(
      level.toLowerCase(),
      `HTTP Response: ${statusCode} - ${this.getStatusText(statusCode)}`,
      service,
      {
        event: 'HttpResponse',
        userId: req.user?.id || 'anonymous',
        ipAddress: req.ip || req.connection?.remoteAddress || 'unknown',
        browser: this.getBrowserFromUserAgent(userAgent),
        os: this.getOSFromUserAgent(userAgent),
        location: 'unknown',
        details: {
          method: req.method,
          url: req.originalUrl || req.url,
          path: req.path,
          statusCode: statusCode,
          statusText: this.getStatusText(statusCode),
          responseTime: responseTime,
          contentType: res.getHeader('content-type')
        }
      }
    );
  }

  // Helper methods
  getBrowserFromUserAgent(userAgent) {
    if (userAgent.includes('Chrome')) return 'Chrome';
    if (userAgent.includes('Firefox')) return 'Firefox';
    if (userAgent.includes('Safari')) return 'Safari';
    if (userAgent.includes('Edge')) return 'Edge';
    if (userAgent.includes('Opera')) return 'Opera';
    return 'Other';
  }

  getOSFromUserAgent(userAgent) {
    if (userAgent.includes('Windows')) return 'Windows';
    if (userAgent.includes('Macintosh') || userAgent.includes('Mac OS')) return 'macOS';
    if (userAgent.includes('Linux')) return 'Linux';
    if (userAgent.includes('Android')) return 'Android';
    if (userAgent.includes('iPhone') || userAgent.includes('iPad')) return 'iOS';
    return 'Other';
  }

  sanitizeHeaders(headers) {
    const sensitiveHeaders = ['authorization', 'cookie', 'x-api-key', 'x-auth-token'];
    const sanitized = {};
    
    for (const [key, value] of Object.entries(headers)) {
      if (sensitiveHeaders.includes(key.toLowerCase())) {
        sanitized[key] = '[FILTERED]';
      } else {
        sanitized[key] = value;
      }
    }
    
    return sanitized;
  }

  getStatusText(statusCode) {
    const statusTexts = {
      200: 'OK',
      201: 'Created',
      204: 'No Content',
      400: 'Bad Request',
      401: 'Unauthorized',
      403: 'Forbidden',
      404: 'Not Found',
      422: 'Unprocessable Entity',
      500: 'Internal Server Error',
      502: 'Bad Gateway',
      503: 'Service Unavailable'
    };
    
    return statusTexts[statusCode] || 'Unknown';
  }
}

module.exports = new LoggerService();
