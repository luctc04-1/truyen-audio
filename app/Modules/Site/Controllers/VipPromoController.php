<?php

namespace App\Modules\Site\Controllers;

use App\Models\SystemSetting;
use App\Shared\Controllers\BaseController;
use Illuminate\Http\JsonResponse;

class VipPromoController extends BaseController
{
    public function show(): JsonResponse
    {
        $until = SystemSetting::vipFreeUntil();

        return $this->success([
            'active' => $until !== null,
            'until'  => $until?->toIso8601String(),
        ]);
    }
}