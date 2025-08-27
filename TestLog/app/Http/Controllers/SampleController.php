<?php
namespace App\Http\Controllers;
use Exception;
use App\Services\RabbitMQService;
use Illuminate\Http\Request;

class SampleController extends Controller
{
    public function index()
    {
        return response()->json([
            'message' => 'Welcome to the TestLog API',
            'features' => [
                'Automatic request/response logging',
                'RabbitMQ integration',
                'Correlation ID tracking'
            ],
            'correlation_id' => request()->attributes->get('correlation_id')
        ]);
    }

    public function testPost(Request $request)
    {
        return response()->json([
            'message' => 'POST request received successfully',
            'received_data' => $request->all(),
            'correlation_id' => request()->attributes->get('correlation_id')
        ]);
    }

    public function testError()
    {
        return response()->json([
            'error' => 'This is a test error response',
            'correlation_id' => request()->attributes->get('correlation_id')
        ], 500);
    }

    public function rabbitMQStatus()
    {
        $rabbitMQService = app(RabbitMQService::class);
        $status = $rabbitMQService->getConnectionStatus();
        $testResult = $rabbitMQService->testConnection();

        return response()->json([
            'rabbitmq_status' => $status,
            'connection_test' => $testResult ? 'PASSED' : 'FAILED',
            'correlation_id' => request()->attributes->get('correlation_id')
        ]);
    }
}
