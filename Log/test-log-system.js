const axios = require('axios');

const API_BASE = 'http://localhost:3000';

async function testLogSystem() {
  try {
    console.log('🧪 Testing Log System...\n');

    // Test 1: Health check
    console.log('1. Testing health check...');
    const healthResponse = await axios.get(`${API_BASE}/health`);
    console.log('✅ Health check:', healthResponse.data.status);
    console.log('📊 Services status:');
    console.log('   - Database:', healthResponse.data.services.database.isConnected ? '✅' : '❌');
    console.log('   - RabbitMQ:', healthResponse.data.services.rabbitmq.isConnected ? '✅' : '❌');
    console.log('');

    // Test 2: Send info log
    console.log('2. Testing info log...');
    const infoLog = await axios.post(`${API_BASE}/logs`, {
      level: 'info',
      message: 'User authentication successful',
      service: 'auth-service',
      metadata: {
        userId: 'user123',
        sessionId: 'session456',
        ip: '192.168.1.100'
      }
    });
    console.log('✅ Info log sent:', infoLog.data.success);
    console.log('');

    // Test 3: Send error log
    console.log('3. Testing error log...');
    const errorLog = await axios.post(`${API_BASE}/logs`, {
      level: 'error',
      message: 'Database connection failed',
      service: 'patient-service',
      metadata: {
        error: 'Connection timeout',
        attempts: 3,
        lastAttempt: new Date().toISOString()
      }
    });
    console.log('✅ Error log sent:', errorLog.data.success);
    console.log('');

    // Test 4: Send audit log
    console.log('4. Testing audit log...');
    const auditLog = await axios.post(`${API_BASE}/audit`, {
      action: 'patient_data_accessed',
      service: 'patient-service',
      metadata: {
        patientId: 'patient789',
        accessedBy: 'doctor123',
        accessTime: new Date().toISOString(),
        accessLevel: 'read'
      }
    });
    console.log('✅ Audit log sent:', auditLog.data.success);
    console.log('');

    // Test 5: Send warning log
    console.log('5. Testing warning log...');
    const warningLog = await axios.post(`${API_BASE}/logs`, {
      level: 'warn',
      message: 'High memory usage detected',
      service: 'appointment-service',
      metadata: {
        memoryUsage: '85%',
        threshold: '80%',
        serverInstance: 'app-server-01'
      }
    });
    console.log('✅ Warning log sent:', warningLog.data.success);
    console.log('');

    // Wait a bit for logs to be processed
    console.log('⏳ Waiting for logs to be processed...');
    await new Promise(resolve => setTimeout(resolve, 2000));

    // Test 6: Retrieve logs
    console.log('6. Testing log retrieval...');
    const logsResponse = await axios.get(`${API_BASE}/logs?limit=10`);
    console.log(`✅ Retrieved ${logsResponse.data.data.length} logs`);
    console.log('📋 Recent logs:');
    logsResponse.data.data.slice(0, 3).forEach((log, index) => {
      console.log(`   ${index + 1}. [${log.level.toUpperCase()}] ${log.service}: ${log.message}`);
    });
    console.log('');

    // Test 7: Get statistics
    console.log('7. Testing statistics...');
    const statsResponse = await axios.get(`${API_BASE}/stats`);
    console.log('✅ Statistics retrieved');
    console.log('📈 Log statistics by service:');
    statsResponse.data.data.forEach(serviceStats => {
      console.log(`   - ${serviceStats._id}: ${serviceStats.totalLogs} logs`);
      serviceStats.levels.forEach(levelStats => {
        console.log(`     • ${levelStats.level}: ${levelStats.count}`);
      });
    });
    console.log('');

    console.log('🎉 All tests completed successfully!');

  } catch (error) {
    console.error('❌ Test failed:', error.message);
    if (error.response) {
      console.error('Response:', error.response.data);
    }
  }
}

// Run tests if this file is executed directly
if (require.main === module) {
  testLogSystem();
}

module.exports = testLogSystem;
