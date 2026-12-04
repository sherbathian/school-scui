<?php

namespace App\Http\Controllers;

use App\Models\School;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Throwable;

class ListingChangeController
{
    public function form(Request $request, string $slug)
    {
        $school = $this->ownedListing($request, $slug);

        return response()->view('directory.listing-change', [
            'school' => $school,
            'levels' => DB::table('education_levels')->orderBy('name')->pluck('name', 'id'),
            'facilities' => DB::table('facilities')->where('is_active', true)->orderBy('name')->pluck('name', 'id'),
            'latest' => DB::table('listing_changes')->where('school_id', $school->id)
                ->where('submitted_by', $request->user()->id)->latest('id')->first(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function submit(Request $request, string $slug)
    {
        $school = $this->ownedListing($request, $slug);
        $image = ['file', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=4096,max_height=4096'];
        $money = ['nullable', 'numeric', 'decimal:0,2', 'between:0,99999999.99'];
        $data = $request->validate([
            'description' => ['nullable', 'string', 'max:8000'],
            'website_url' => ['nullable', 'url:http,https', 'max:255'],
            'monthly_fee' => $money, 'admission_fee' => $money, 'annual_charges' => $money,
            'fee_level' => ['nullable', 'integer', 'exists:education_levels,id'],
            'levels' => ['sometimes', 'array', 'max:50'],
            'levels.*' => ['integer', 'distinct', 'exists:education_levels,id'],
            'facilities' => ['sometimes', 'array', 'max:50'],
            'facilities.*' => ['integer', 'distinct', Rule::exists('facilities', 'id')->where('is_active', true)],
            'logo' => ['nullable', ...$image],
            'photos' => ['sometimes', 'array', 'max:5'],
            'photos.*' => $image,
        ]);
        $payload = array_filter(array_diff_key($data, array_flip(['logo', 'photos', 'fee_level'])), fn ($value) => $value !== null && $value !== []);
        $uploads = $request->file('photos', []);
        if ($request->hasFile('logo')) {
            $uploads = ['logo' => $request->file('logo'), ...$uploads];
        }
        if ($payload === [] && $uploads === []) {
            return back()->withErrors(['description' => 'Enter a change or upload an image.'])->withInput();
        }
        $paths = [];
        try {
            DB::transaction(function () use ($request, $school, $payload, $data, $uploads, &$paths): void {
                School::query()->lockForUpdate()->findOrFail($school->id);
                $this->ownedListing($request, $school->slug);
                abort_if(DB::table('listing_changes')->where('school_id', $school->id)->where('status', 'pending')->exists(),
                    409, 'This listing already has changes awaiting review.');
                foreach ($uploads as $key => $upload) {
                    $path = $upload->store('listing-change-images', 'local');
                    abort_if($path === false, 503, 'Unable to store the image.');
                    $paths[] = $path;
                    $payload['images'][] = ['kind' => $key === 'logo' ? 'logo' : 'photo', 'path' => $path];
                }
                DB::table('listing_changes')->insert([
                    'school_id' => $school->id, 'submitted_by' => $request->user()->id,
                    'payload' => json_encode($payload + ['fee_level' => $data['fee_level'] ?? null], JSON_THROW_ON_ERROR),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($paths);
            throw $exception;
        }

        return redirect()->route('directory.dashboard')->with('directory_message', 'Listing changes submitted for review.');
    }

    public function image(Request $request, int $submission, int $index)
    {
        $record = DB::table('listing_changes')->find($submission);
        abort_unless($record, 404);
        $user = $request->user();
        $school = School::query()->findOrFail($record->school_id);
        abort_unless($user->is_active && (Gate::allows('moderateListings', School::class)
            || ($user->id === (int) $record->submitted_by && $user->ownedActiveSchools()->whereKey($school->id)->exists())), 403);
        $image = json_decode($record->payload, true, flags: JSON_THROW_ON_ERROR)['images'][$index] ?? null;
        abort_unless($image && Storage::disk('local')->exists($image['path']), 404);

        return Storage::disk('local')->response($image['path'], null, [
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function queue(Request $request)
    {
        Gate::authorize('moderateListings', School::class);
        $records = DB::table('listing_changes')->join('schools', 'schools.id', '=', 'listing_changes.school_id')
            ->where('listing_changes.status', 'pending')->whereNull('schools.deleted_at')
            ->orderBy('listing_changes.id')->select('listing_changes.id', 'listing_changes.created_at',
                'listing_changes.payload', 'schools.name', 'schools.slug')->paginate(20);
        $records->through(function (object $record): array {
            $changes = json_decode($record->payload, true, flags: JSON_THROW_ON_ERROR);
            $images = array_map(fn ($index, $image) => [
                'kind' => $image['kind'],
                'url' => route('listing-changes.image', [$record->id, $index], absolute: false),
            ], array_keys($changes['images'] ?? []), $changes['images'] ?? []);
            unset($changes['images']);

            return [
                'id' => $record->id, 'name' => $record->name, 'submittedAt' => $record->created_at,
                'changes' => $changes, 'images' => $images,
                'profileUrl' => 'https://taleemfinder.pk'.route('directory.profile', $record->slug, absolute: false),
            ];
        });

        Inertia::setRootView('admin.app');

        return Inertia::render('Admin/ListingChangeReviews', [
            'records' => $records,
            'adminName' => $request->user()->name,
            'message' => $request->session()->get('listing_review_message'),
            'reviewErrors' => $request->session()->get('errors')?->getBag('default')->all() ?? [],
            'reviewId' => $request->session()->getOldInput('review_id'),
            'oldNote' => $request->session()->getOldInput('review_note'),
            'levels' => DB::table('education_levels')->pluck('name', 'id'),
            'facilities' => DB::table('facilities')->pluck('name', 'id'),
        ])->toResponse($request)->header('Cache-Control', 'private, no-store');
    }

    public function review(Request $request, int $submission)
    {
        Gate::authorize('moderateListings', School::class);
        $request->merge(['review_id' => $submission]);
        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'review_note' => ['nullable', 'required_if:decision,rejected', 'string', 'max:500'],
        ]);
        $publicPaths = [];
        try {
            DB::transaction(function () use ($request, $submission, $data, &$publicPaths): void {
                $table = DB::table('listing_changes');
                $schoolId = (clone $table)->where('id', $submission)->value('school_id');
                $school = School::query()->lockForUpdate()->findOrFail($schoolId);
                $record = (clone $table)->where('id', $submission)->lockForUpdate()->firstOrFail();
                abort_unless($record->status === 'pending', 409);
                if ($data['decision'] === 'approved') {
                    abort_unless(School::query()->publicDirectory()->whereKey($schoolId)->exists(), 409, 'Listing is no longer public.');
                    $this->publish($school, $record, $publicPaths);
                }
                $table->where('id', $submission)->update([
                    'status' => $data['decision'], 'review_note' => $data['review_note'] ?? null,
                    'reviewed_by' => $request->user()->id, 'updated_at' => now(),
                ]);
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($publicPaths);
            throw $exception;
        }

        return redirect()->route($request->route()->getDomain() ? 'management.admin.listing-changes' : 'admin.listing-changes')
            ->with('listing_review_message', $data['decision'] === 'approved'
                ? 'Listing changes approved and published.' : 'Listing changes declined.');
    }

    private function publish(School $school, object $record, array &$publicPaths): void
    {
        $data = json_decode($record->payload, true, flags: JSON_THROW_ON_ERROR);
        $scope = ['school_id' => $school->id];
        $school->forceFill(array_intersect_key($data, array_flip(['description', 'website_url'])));
        foreach (['levels' => 'education_level', 'facilities' => 'facility'] as $field => $key) {
            foreach ($data[$field] ?? [] as $id) {
                DB::table('school_'.$key)->insertOrIgnore($scope + [$key.'_id' => $id]);
            }
        }
        $fees = array_intersect_key($data, array_flip(['monthly_fee', 'admission_fee', 'annual_charges']));
        if ($fees !== []) {
            DB::table('school_listing_fees')->insert($scope + $fees + [
                'education_level_id' => $data['fee_level'], 'currency' => 'PKR', 'effective_from' => today()->toDateString(),
                'last_confirmed_at' => now(), 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        foreach ($data['images'] ?? [] as $image) {
            $path = 'listing-media/'.basename($image['path']);
            $publicPaths[] = $path;
            $stream = Storage::disk('local')->readStream($image['path']);
            abort_unless(is_resource($stream), 503, 'Unable to read the image.');
            try {
                abort_unless(Storage::disk('public')->put($path, $stream), 503, 'Unable to publish the image.');
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }
            if ($image['kind'] === 'logo') {
                $school->logo_path = $path;
            } else {
                DB::table('school_media')->insert($scope + [
                    'kind' => 'photo', 'path' => $path, 'is_approved' => true, 'uploaded_by_user_id' => $record->submitted_by,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
        $school->save();
    }

    private function ownedListing(Request $request, string $slug): School
    {
        return $request->user()->ownedActiveSchools()->publicDirectory()->where('schools.slug', $slug)->firstOrFail();
    }
}
