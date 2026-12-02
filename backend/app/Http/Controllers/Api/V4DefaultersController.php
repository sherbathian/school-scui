<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\BranchFinanceAvailability;
use App\Services\BranchModules;
use App\Services\V4OverdueBalances;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class V4DefaultersController extends Controller
{
    public function __invoke(Request $request, int $school, BranchFinanceAvailability $finance, BranchModules $modules, V4OverdueBalances $balances): JsonResponse
    {
        $user = $request->user();
        $branch = $user->activeSchools()->whereKey($school)->firstOrFail();
        abort_unless($user->is_active && $user->schoolAccessRole($branch) !== 'student'
            && $user->checkPermissionTo('fees.view', 'web') && $finance->allows($school), 403);
        $modules->assertEnabled($school, 'fees');

        $timezone = DB::table('branch_accounting_settings')->where('school_id', $school)->value('timezone') ?? 'Asia/Karachi';
        $today = today($timezone)->toDateString();
        $validated = $request->validate([
            'as_of' => ['sometimes', 'date_format:Y-m-d', 'before_or_equal:'.$today],
            'grade' => ['sometimes', 'integer', Rule::exists('grades', 'id')->where('school_id', $school)],
            'section' => ['sometimes', 'integer', Rule::exists('sections', 'id')->where('school_id', $school)],
            'age' => ['sometimes', Rule::in(['1-30', '31-60', 'over60'])],
            'sort' => ['sometimes', Rule::in(['total', 'oldest', 'name'])],
        ]);
        $date = $validated['as_of'] ?? $today;
        unset($validated['as_of']);

        return response()->json($balances->forBranch($school, $date, $validated), 200, [
            'Cache-Control' => 'no-store, private',
        ], JSON_HEX_TAG);
    }
}
