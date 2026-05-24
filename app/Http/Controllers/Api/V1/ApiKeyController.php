<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\ApiKeyService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class ApiKeyController extends Controller
{
    use ApiResponse;

    public function __construct(private ApiKeyService $apiKeyService) {}

    public function generate(Request $request)
    {
        $merchant = $request->user();

        try {
            $result = $this->apiKeyService->generate($merchant, 'live');

            return $this->success([
                'api_key' => $result['api_key'],
                'secret_key' => $result['secret_key'],
                'message' => 'Store your secret key securely. It will not be shown again.',
            ], 'API keys generated', 201);
        } catch (\RuntimeException $e) {
            return $this->error($e->getMessage(), null, 403);
        }
    }

    public function regenerate(Request $request)
    {
        return $this->generate($request);
    }
}
