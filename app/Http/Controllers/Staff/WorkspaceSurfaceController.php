<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\StaffSavedView;
use App\Services\Staff\StaffActivityCenterService;
use App\Services\Staff\StaffWorkspacePersonalizationService;
use App\Services\Staff\StaffUniversalSearchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class WorkspaceSurfaceController extends Controller
{
    public function search(Request $request, StaffUniversalSearchService $search): JsonResponse
    {
        $query = trim((string) $request->string('q')->value());

        return response()->json(
            $search->search($request->user(), mb_substr($query, 0, 120))
        );
    }

    public function activity(Request $request, StaffActivityCenterService $activity): JsonResponse
    {
        return response()->json(
            $activity->summarize($request->user())
        );
    }

    public function storeSavedView(Request $request, StaffWorkspacePersonalizationService $workspace): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:160',
            'current_url' => 'required|string|max:500',
            'pinned' => 'nullable|boolean',
        ]);

        try {
            $workspace->storeSavedViewFromUrl(
                $request->user(),
                $validated['name'],
                $validated['current_url'],
                (bool) ($validated['pinned'] ?? false)
            );
        } catch (RuntimeException $exception) {
            return back()->with('workspace_error', $exception->getMessage());
        }

        return back()->with('workspace_success', 'Saved view added.');
    }

    public function destroySavedView(StaffSavedView $savedView, Request $request, StaffWorkspacePersonalizationService $workspace): RedirectResponse
    {
        $workspace->deleteSavedView($request->user(), $savedView);

        return back()->with('workspace_success', 'Saved view removed.');
    }

    public function toggleFavorite(Request $request, StaffWorkspacePersonalizationService $workspace): RedirectResponse
    {
        $validated = $request->validate([
            'current_url' => 'required|string|max:500',
        ]);

        try {
            $favorited = $workspace->toggleFavoriteFromUrl($request->user(), $validated['current_url']);
        } catch (RuntimeException $exception) {
            return back()->with('workspace_error', $exception->getMessage());
        }

        return back()->with('workspace_success', $favorited ? 'Pinned to favorites.' : 'Removed from favorites.');
    }
}
