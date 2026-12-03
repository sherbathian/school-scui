<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use App\Services\BranchModules;
use App\Services\GuardianResultAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class GuardianResultAccessController
{
    public function store(Request $request, int $school, int $guardian, GuardianResultAccess $access, BranchModules $modules): JsonResponse
    {
        $actor = $this->branchAdmin($request, $school);
        $modules->assertEnabled($school, 'exams', writing: true);
        $data = $request->validate([
            'student_id' => ['required', 'integer', 'min:1'],
            'user_id' => ['required', 'integer', 'min:1'],
            'identity_verified' => ['required', 'accepted'],
            'consent_confirmed' => ['required', 'accepted'],
        ]);
        $id = $access->verify($school, $guardian, $data['student_id'], $data['user_id'], $actor);

        return response()->json(['data' => ['id' => $id]], 201);
    }

    public function destroy(Request $request, int $school, int $guardian, int $link, GuardianResultAccess $access): Response
    {
        $actor = $this->branchAdmin($request, $school);
        $access->revoke($school, $guardian, $link, $actor);

        return response()->noContent();
    }

    private function branchAdmin(Request $request, int $school): User
    {
        $actor = $request->user();
        abort_unless($actor->is_active, 403);
        $branch = $actor->activeSchools()->findOrFail($school);
        abort_unless($actor->schools()->whereKey($school)->wherePivot('is_active', true)
            ->wherePivotIn('role', ['admin', 'school_admin'])->exists()
            && $actor->hasSchoolPermission($branch, 'guardians.manage'), 403);

        return $actor;
    }
}
