<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\CommunityStats;
use Illuminate\Http\JsonResponse;

/** Statistik komunitas publik: total instalasi dan peta sebaran agregat. */
class CommunityStatsController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json(CommunityStats::get());
    }
}
