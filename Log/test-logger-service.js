const logger = require('./services/logger');

// Test the updated logger service with new structure
async function testLoggerService() {
    console.log('🧪 Testing Updated Logger Service with New Structure');
    console.log('=====================================================\n');

    try {
        // Set a correlation ID for tracking
        logger.generateCorrelationId();
        console.log('🆔 Generated correlation ID:', logger.correlationId);

        // Test 1: Info log with user login event
        console.log('\n1. Testing INFO log - User Login:');
        const infoLog = await logger.info(
            'Bác sĩ A đã đăng nhập thành công',
            'patient-service',
            {
                event: 'UserLogin',
                userId: 'EMP123',
                ipAddress: '192.168.1.10',
                browser: 'Chrome',
                os: 'Windows',
                location: 'Hanoi',
                details: {
                    loginMethod: 'password',
                    userRole: 'Doctor'
                }
            }
        );
        console.log('✅ Info log sent:', JSON.stringify(infoLog, null, 2));

        // Test 2: Warning log with system alert
        console.log('\n2. Testing WARN log - System Alert:');
        const warnLog = await logger.warn(
            'Cảnh báo: Số lượng kết nối đến database cao',
            'database-service',
            {
                event: 'HighConnectionWarning',
                userId: 'SYSTEM',
                ipAddress: '192.168.1.100',
                browser: 'N/A',
                os: 'Linux',
                location: 'Data Center',
                details: {
                    currentConnections: 85,
                    maxConnections: 100,
                    threshold: 80
                }
            }
        );
        console.log('✅ Warning log sent:', JSON.stringify(warnLog, null, 2));

        // Test 3: Error log with external service failure
        console.log('\n3. Testing ERROR log - External Service Error:');
        const errorLog = await logger.error(
            'Lỗi kết nối đến service bên ngoài',
            'appointment-service',
            {
                event: 'ExternalServiceError',
                userId: 'EMP456',
                ipAddress: '192.168.1.20',
                browser: 'Firefox',
                os: 'macOS',
                location: 'Ho Chi Minh',
                details: {
                    service: 'payment-gateway',
                    errorCode: 'TIMEOUT',
                    attemptCount: 3
                }
            }
        );
        console.log('✅ Error log sent:', JSON.stringify(errorLog, null, 2));

        // Test 4: Debug log with data validation
        console.log('\n4. Testing DEBUG log - Data Validation:');
        const debugLog = await logger.debug(
            'Kiểm tra dữ liệu bệnh nhân trước khi lưu',
            'patient-service',
            {
                event: 'DataValidation',
                userId: 'EMP789',
                ipAddress: '192.168.1.30',
                browser: 'Safari',
                os: 'iOS',
                location: 'Da Nang',
                details: {
                    patientId: 'P001234',
                    validationRules: ['required_fields', 'format_check'],
                    validationResult: 'passed'
                }
            }
        );
        console.log('✅ Debug log sent:', JSON.stringify(debugLog, null, 2));

        // Test 5: Audit log with patient record update
        console.log('\n5. Testing AUDIT log - Patient Record Update:');
        const auditLog = await logger.audit(
            'patient_record_updated',
            'patient-service',
            {
                event: 'PatientRecordUpdate',
                userId: 'EMP999',
                ipAddress: '192.168.1.40',
                description: 'Bác sĩ B đã cập nhật hồ sơ bệnh án',
                browser: 'Chrome',
                os: 'Windows',
                location: 'Can Tho',
                details: {
                    patientId: 'P005678',
                    updatedFields: ['diagnosis', 'medication'],
                    oldValues: ['flu', 'paracetamol'],
                    newValues: ['covid-19', 'remdesivir'],
                    updateReason: 'test_result_received'
                }
            }
        );
        console.log('✅ Audit log sent:', JSON.stringify(auditLog, null, 2));

        // Test 6: Mock HTTP request logging
        console.log('\n6. Testing HTTP Request logging:');
        const mockReq = {
            method: 'POST',
            path: '/api/patients',
            originalUrl: '/api/patients?include=medical_history',
            url: '/api/patients?include=medical_history',
            query: { include: 'medical_history' },
            headers: {
                'user-agent': 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36',
                'content-type': 'application/json',
                'authorization': 'Bearer secret-token',
                'referer': 'https://hospital.example.com/patients'
            },
            ip: '192.168.1.50',
            user: { id: 'EMP111' }
        };

        const httpReqLog = await logger.logHttpRequest(mockReq, 'patient-api');
        console.log('✅ HTTP Request log sent:', JSON.stringify(httpReqLog, null, 2));

        // Test 7: Mock HTTP response logging
        console.log('\n7. Testing HTTP Response logging:');
        const mockRes = {
            statusCode: 201,
            getHeader: (name) => {
                const headers = { 'content-type': 'application/json' };
                return headers[name.toLowerCase()];
            }
        };

        const httpResLog = await logger.logHttpResponse(mockReq, mockRes, 245.6, 'patient-api');
        console.log('✅ HTTP Response log sent:', JSON.stringify(httpResLog, null, 2));

        console.log('\n🎉 All logger tests completed successfully!');
        console.log('\n📋 Log Structure Summary:');
        console.log('- timestamp: ISO date string');
        console.log('- level: INFO/WARN/ERROR/DEBUG (uppercase)');
        console.log('- service: microservice name');
        console.log('- event: event type/category');
        console.log('- userId: user identifier or "anonymous"');
        console.log('- ipAddress: client IP address');
        console.log('- description: human-readable message');
        console.log('- correlationId: request tracking ID');
        console.log('- metadata: structured data with browser, OS, location, details');
        console.log('- environment: development/staging/production');

    } catch (error) {
        console.error('❌ Logger test failed:', error.message);
        console.error('Stack trace:', error.stack);
    }
}

// Run the test
if (require.main === module) {
    testLoggerService();
}

module.exports = testLoggerService;
