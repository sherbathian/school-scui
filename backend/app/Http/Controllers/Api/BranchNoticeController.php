<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BranchNotice;
use App\Services\BranchModules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BranchNoticeController extends Controller
{
    private const ADMINS = ['admin', 'school_admin', 'owner', 'group_admin'];

    public function __construct(private readonly BranchModules $modules) {}

    public function index(Request $request, int $school): JsonResponse
    {
        $manage = $this->authorizeBranch($request, $school);
        $notices = BranchNotice::query()->where('school_id', $school)
            ->unless($manage, fn ($query) => $query->where('status', 'published')
                ->where(fn ($expiry) => $expiry->whereNull('expires_at')->orWhere('expires_at', '>=', today()->toDateString())))
            ->latest('published_at')->orderByDesc('id')->get();

        return response()->json(['data' => $notices, 'can_manage' => $manage], 200, [], JSON_HEX_TAG);
    }

    public function store(Request $request, int $school): JsonResponse
    {
        $this->authorizeBranch($request, $school, writing: true);
        $data = $request->validate($this->rules('required') + ['status' => ['prohibited']]);
        $notice = BranchNotice::create($data + ['school_id' => $school, 'created_by' => $request->user()->id]);

        return response()->json(['data' => $notice->refresh()], 201, [], JSON_HEX_TAG);
    }

    public function update(Request $request, int $school, int $notice): JsonResponse
    {
        $this->authorizeBranch($request, $school, writing: true);
        $data = $request->validate($this->rules('sometimes') + ['status' => [Rule::in(['draft', 'published', 'archived'])]]);
        $updated = DB::transaction(function () use ($school, $notice, $data, $request): BranchNotice {
            $record = BranchNotice::query()->where('school_id', $school)->lockForUpdate()->findOrFail($notice);
            abort_if($record->status === 'archived', 409, 'Archived notices cannot be changed.');
            if (($data['status'] ?? null) === 'published' && $record->status !== 'published') {
                $record->published_by = $request->user()->id;
                $record->published_at = now();
            }
            $record->update($data);

            return $record->refresh();
        }, 3);

        return response()->json(['data' => $updated], 200, [], JSON_HEX_TAG);
    }

    private function authorizeBranch(Request $request, int $school, bool $writing = false): bool
    {
        $user = $request->user();
        abort_unless($user->is_active, 403);

        $branch = $user->activeSchools()->findOrFail($school);
        $role = $user->schoolAccessRole($branch);
        abort_unless(in_array($role, [...self::ADMINS, 'teacher', 'account', 'accountant', 'group_accountant'], true), 403);
        $manage = in_array($role, self::ADMINS, true) && $user->hasSchoolPermission($branch, 'notices.manage');
        abort_unless($writing ? $manage : ($manage || $user->hasSchoolPermission($branch, 'notices.view')), 403);
        abort_unless($this->modules->forBranch($school)->contains('slug', 'notices'), 403);
        $this->modules->assertEnabled($school, 'notices', writing: $writing);

        return $manage;
    }

    private function rules(string $presence): array
    {
        return [
            'title' => [$presence, 'required', 'string', 'max:150'],
            'body' => [$presence, 'required', 'string', 'max:5000'],
            'expires_at' => ['nullable', 'date_format:Y-m-d'],
            'school_id' => ['prohibited'],
            'created_by' => ['prohibited'],
            'published_by' => ['prohibited'],
            'published_at' => ['prohibited'],
        ];
    }
}
