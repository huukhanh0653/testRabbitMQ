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
        level,
        message,
        service,
        metadata,
        environment: process.env.NODE_ENV || 'development',
        correlationId: this.correlationId || this.generateCorrelationId()
      };

      const routingKey = `log.${level}`;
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
        level: 'info',
        message: `Audit: ${action}`,
        service,
        metadata: {
          ...metadata,
          type: 'audit',
          action
        },
        environment: process.env.NODE_ENV || 'development',
        correlationId: this.correlationId || this.generateCorrelationId()
      };

      const routingKey = `audit.${service}`;
      await rabbitmqService.publishLog(routingKey, logData);
      
      return logData;
    } catch (error) {
      console.error('❌ Error sending audit log:', error);
      throw error;
    }
  }
}

module.exports = new LoggerService();
