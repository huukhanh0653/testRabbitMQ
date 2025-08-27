<?php

require_once 'bootstrap/app.php';

use App\Services\LoggerService;
use App\Services\RabbitMQService;

echo "🧪 Testing New Log Structure\n";
echo "=============================\n\n";

try {
    // Create services
    $rabbitMQService = new RabbitMQService();
    $loggerService = new LoggerService($rabbitMQService);
    
    echo "1. Testing Info Log with custom metadata:\n";
    $correlationId = $loggerService->info(
        'Bác sĩ A đã đăng nhập thành công',
        'patient-service',
        [
            'event' => 'UserLogin',
            'userId' => 'EMP123',
            'ipAddress' => '192.168.1.10',
            'location' => 'Hanoi',
            'details' => [
                'loginMethod' => 'password',
                'userRole' => 'Doctor'
            ]
        ]
    );
    echo "✅ Info log sent with correlation ID: $correlationId\n\n";
    
    echo "2. Testing Warning Log:\n";
    $correlationId2 = $loggerService->warning(
        'Cảnh báo: Số lượng kết nối đến database cao',
        'database-service',
        [
            'event' => 'HighConnectionWarning',
            'userId' => 'SYSTEM',
            'details' => [
                'currentConnections' => 85,
                'maxConnections' => 100,
                'threshold' => 80
            ]
        ]
    );
    echo "✅ Warning log sent with correlation ID: $correlationId2\n\n";
    
    echo "3. Testing Error Log:\n";
    $correlationId3 = $loggerService->error(
        'Lỗi kết nối đến service bên ngoài',
        'appointment-service',
        [
            'event' => 'ExternalServiceError',
            'userId' => 'EMP456',
            'details' => [
                'service' => 'payment-gateway',
                'errorCode' => 'TIMEOUT',
                'attemptCount' => 3
            ]
        ]
    );
    echo "✅ Error log sent with correlation ID: $correlationId3\n\n";
    
    echo "4. Testing Audit Log:\n";
    $correlationId4 = $loggerService->audit(
        'patient_record_updated',
        'patient-service',
        [
            'event' => 'PatientRecordUpdate',
            'userId' => 'EMP789',
            'description' => 'Bác sĩ B đã cập nhật hồ sơ bệnh án',
            'userRole' => 'Doctor',
            'resource' => 'patient_record',
            'location' => 'Ho Chi Minh',
            'details' => [
                'patientId' => 'P001234',
                'updatedFields' => ['diagnosis', 'medication'],
                'oldValues' => ['flu', 'paracetamol'],
                'newValues' => ['covid-19', 'remdesivir']
            ]
        ]
    );
    echo "✅ Audit log sent with correlation ID: $correlationId4\n\n";
    
    echo "5. Testing Connection Status:\n";
    $status = $loggerService->getConnectionStatus();
    echo "RabbitMQ Connection Status: " . json_encode($status, JSON_PRETTY_PRINT) . "\n\n";
    
    echo "✅ All tests completed successfully!\n";
    echo "\nLog structure follows MongoDB-like format:\n";
    echo "- timestamp: ISO date\n";
    echo "- level: INFO/WARN/ERROR/DEBUG\n";
    echo "- service: microservice name\n";
    echo "- event: event type\n";
    echo "- userId: user identifier\n";
    echo "- ipAddress: client IP\n";
    echo "- description: human readable message\n";
    echo "- correlationId: request tracking ID\n";
    echo "- metadata: structured data with browser, OS, location, details\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}
