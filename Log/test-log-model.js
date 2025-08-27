const mongoose = require('mongoose');
const Log = require('./models/Log');

// Test the new Log model structure
async function testLogModel() {
    try {
        // Connect to MongoDB (using test database)
        await mongoose.connect('mongodb://localhost:27017/test_logs', {
            useNewUrlParser: true,
            useUnifiedTopology: true
        });
        
        console.log('🔗 Connected to MongoDB');
        
        // Clear existing logs for testing
        await Log.deleteMany({});
        console.log('🧹 Cleared existing logs');
        
        // Test data matching the required structure
        const testLogs = [
            {
                timestamp: new Date('2025-07-30T12:34:56Z'),
                level: 'INFO',
                service: 'patient-service',
                event: 'UserLogin',
                userId: 'EMP123',
                ipAddress: '192.168.1.10',
                description: 'Bác sĩ A đã đăng nhập thành công',
                correlationId: 'req_12345_login',
                metadata: {
                    browser: 'Chrome',
                    os: 'Windows',
                    location: 'Hanoi',
                    details: {
                        loginMethod: 'password',
                        userRole: 'Doctor'
                    }
                }
            },
            {
                level: 'WARN',
                service: 'database-service',
                event: 'HighConnectionWarning',
                userId: 'SYSTEM',
                ipAddress: '192.168.1.100',
                description: 'Cảnh báo: Số lượng kết nối đến database cao',
                correlationId: 'sys_67890_warning',
                metadata: {
                    browser: 'N/A',
                    os: 'Linux',
                    location: 'Data Center',
                    details: {
                        currentConnections: 85,
                        maxConnections: 100,
                        threshold: 80
                    }
                }
            },
            {
                level: 'ERROR',
                service: 'appointment-service',
                event: 'ExternalServiceError',
                userId: 'EMP456',
                ipAddress: '192.168.1.20',
                description: 'Lỗi kết nối đến service bên ngoài',
                correlationId: 'req_54321_error',
                metadata: {
                    browser: 'Firefox',
                    os: 'macOS',
                    location: 'Ho Chi Minh',
                    details: {
                        service: 'payment-gateway',
                        errorCode: 'TIMEOUT',
                        attemptCount: 3
                    }
                }
            },
            {
                level: 'DEBUG',
                service: 'patient-service',
                event: 'DataValidation',
                userId: 'EMP789',
                ipAddress: '192.168.1.30',
                description: 'Kiểm tra dữ liệu bệnh nhân trước khi lưu',
                correlationId: 'req_98765_debug',
                metadata: {
                    browser: 'Safari',
                    os: 'iOS',
                    location: 'Da Nang',
                    details: {
                        patientId: 'P001234',
                        validationRules: ['required_fields', 'format_check'],
                        validationResult: 'passed'
                    }
                }
            }
        ];
        
        // Insert test logs
        const insertedLogs = await Log.insertMany(testLogs);
        console.log(`✅ Inserted ${insertedLogs.length} test logs`);
        
        // Test static methods
        console.log('\n📊 Testing static methods:');
        
        // 1. Find by correlation ID
        const logsByCorrelation = await Log.findByCorrelationId('req_12345_login');
        console.log(`🔍 Logs by correlation ID: ${logsByCorrelation.length} found`);
        
        // 2. Find by user
        const logsByUser = await Log.findByUser('EMP123');
        console.log(`👤 Logs by user EMP123: ${logsByUser.length} found`);
        
        // 3. Find by service
        const logsByService = await Log.findByService('patient-service');
        console.log(`🏥 Logs by patient-service: ${logsByService.length} found`);
        
        // 4. Find errors
        const errorLogs = await Log.findErrors();
        console.log(`❌ Error logs: ${errorLogs.length} found`);
        
        // 5. Find by event
        const loginEvents = await Log.findByEvent('UserLogin');
        console.log(`🔐 Login events: ${loginEvents.length} found`);
        
        // 6. Get log statistics
        const stats = await Log.getLogStats();
        console.log(`📈 Log statistics:`, JSON.stringify(stats, null, 2));
        
        // 7. Find by time range (last hour)
        const recentLogs = await Log.findByTimeRange(
            new Date(Date.now() - 60 * 60 * 1000), // 1 hour ago
            new Date(), // now
            { service: 'patient-service' }
        );
        console.log(`⏰ Recent patient-service logs: ${recentLogs.length} found`);
        
        // Display sample log structure
        console.log('\n📋 Sample log structure:');
        const sampleLog = await Log.findOne({ event: 'UserLogin' });
        console.log(JSON.stringify(sampleLog.toObject(), null, 2));
        
        console.log('\n✅ All tests completed successfully!');
        
        // Verify indexes
        const indexes = await Log.collection.getIndexes();
        console.log('\n🗂️  Database indexes:', Object.keys(indexes));
        
    } catch (error) {
        console.error('❌ Test failed:', error.message);
        console.error(error.stack);
    } finally {
        // Close connection
        await mongoose.connection.close();
        console.log('🔌 Disconnected from MongoDB');
    }
}

// Run the test
if (require.main === module) {
    testLogModel();
}

module.exports = testLogModel;
