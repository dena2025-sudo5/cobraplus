<?php

namespace App\Http\Controllers;

use App\Models\Tutorial;
use App\Models\TutorialView;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class TutorialViewController extends Controller
{
    /**
     * Display tutorials for users
     */
    public function index(Request $request): Response
    {
        $user = Auth::user();
        $teamId = $user->currentTeam->id;

        $tutorials = Tutorial::active()
            ->when($request->category, function ($query, $category) {
                $query->where('category', $category);
            })
            ->when($request->search, function ($query, $search) {
                $query->where('title', 'like', "%{$search}%")
                      ->orWhere('description', 'like', "%{$search}%");
            })
            ->with(['views' => function ($query) use ($user) {
                $query->where('user_id', $user->id);
            }])
            ->ordered()
            ->get()
            ->map(function ($tutorial) {
                \Illuminate\Support\Facades\Log::info('🖼️ THUMBNAILS DEBUG - Public Index', [
                    'tutorial_id' => $tutorial->id,
                    'title' => $tutorial->title,
                    'thumbnail_path' => $tutorial->thumbnail_path,
                    'thumbnail_url' => $tutorial->thumbnail_url,
                ]);
                return [
                    'id' => $tutorial->id,
                    'title' => $tutorial->title,
                    'description' => $tutorial->description,
                    'type' => $tutorial->type,
                    'video_url' => $tutorial->video_url,
                    'video_path' => $tutorial->video_path ? asset('storage/' . $tutorial->video_path) : null,
                    'thumbnail_url' => $tutorial->thumbnail_url,
                    'category' => $tutorial->category,
                    'formatted_duration' => $tutorial->formatted_duration,
                    'views_count' => $tutorial->views_count,
                    'likes_count' => $tutorial->likes_count,
                    'dislikes_count' => $tutorial->dislikes_count,
                    'user_view' => $tutorial->views->first(),
                    'completed' => $tutorial->views->first()?->completed ?? false,
                    'progress_percentage' => $tutorial->views->first()?->progress_percentage ?? 0,
                    'user_reaction' => $tutorial->views->first()?->reaction,
                ];
            });

        $categories = Tutorial::active()->distinct()->pluck('category')->filter()->sort()->values();

        return Inertia::render('Tutorials/Index', [
            'tutorials' => $tutorials,
            'categories' => $categories,
            'filters' => $request->only(['search', 'category'])
        ]);
    }

    /**
     * Show specific tutorial
     */
    public function show(Tutorial $tutorial): Response
    {
        $user = Auth::user();
        $teamId = $user->currentTeam->id;

        // Get or create tutorial view record
        $tutorialView = TutorialView::firstOrCreate([
            'tutorial_id' => $tutorial->id,
            'user_id' => $user->id,
            'team_id' => $teamId
        ]);

        // Update last watched timestamp
        $tutorialView->update(['last_watched_at' => now()]);

        // Increment global view count (only once per user)
        if ($tutorialView->wasRecentlyCreated) {
            $tutorial->increment('views_count');
        }

        // Load comments from other users
        $comments = TutorialView::where('tutorial_id', $tutorial->id)
            ->whereNotNull('comment')
            ->with('user:id,name')
            ->orderBy('created_at', 'desc')
            ->get();

        return Inertia::render('Tutorials/Show', [
            'tutorial' => [
                'id' => $tutorial->id,
                'title' => $tutorial->title,
                'description' => $tutorial->description,
                'type' => $tutorial->type,
                'video_url' => $tutorial->video_url,
                'video_path' => $tutorial->video_path ? asset('storage/' . $tutorial->video_path) : null,
                'thumbnail_path' => $tutorial->thumbnail_path ? asset('storage/' . $tutorial->thumbnail_path) : null,
                'category' => $tutorial->category,
                'duration_seconds' => $tutorial->duration_seconds,
                'formatted_duration' => $tutorial->formatted_duration,
                'views_count' => $tutorial->views_count,
                'likes_count' => $tutorial->likes_count,
                'dislikes_count' => $tutorial->dislikes_count,
            ],
            'userView' => $tutorialView,
            'comments' => $comments
        ]);
    }

    /**
     * Update watch progress
     */
    public function updateProgress(Request $request, Tutorial $tutorial): JsonResponse
    {
        $validated = $request->validate([
            'watch_time_seconds' => 'required|integer|min:0',
            'completed' => 'boolean',
        ]);

        $user = Auth::user();
        $teamId = $user->currentTeam->id;

        $tutorialView = TutorialView::updateOrCreate([
            'tutorial_id' => $tutorial->id,
            'user_id' => $user->id,
            'team_id' => $teamId
        ], [
            'watch_time_seconds' => $validated['watch_time_seconds'],
            'completed' => $validated['completed'] ?? false,
            'last_watched_at' => now()
        ]);

        return response()->json([
            'success' => true,
            'progress_percentage' => $tutorialView->progress_percentage
        ]);
    }

    /**
     * Add reaction (like/dislike)
     */
    public function addReaction(Request $request, Tutorial $tutorial): JsonResponse
    {
        $validated = $request->validate([
            'reaction' => 'required|in:like,dislike'
        ]);

        $user = Auth::user();
        $teamId = $user->currentTeam->id;

        $tutorialView = TutorialView::updateOrCreate([
            'tutorial_id' => $tutorial->id,
            'user_id' => $user->id,
            'team_id' => $teamId
        ], [
            'reaction' => $validated['reaction']
        ]);

        // Get updated counts
        $tutorial->refresh();

        return response()->json([
            'success' => true,
            'likes_count' => $tutorial->likes_count,
            'dislikes_count' => $tutorial->dislikes_count,
            'user_reaction' => $validated['reaction']
        ]);
    }

    /**
     * Add comment
     */
    public function addComment(Request $request, Tutorial $tutorial): JsonResponse
    {
        $validated = $request->validate([
            'comment' => 'required|string|max:1000'
        ]);

        $user = Auth::user();
        $teamId = $user->currentTeam->id;

        $tutorialView = TutorialView::updateOrCreate([
            'tutorial_id' => $tutorial->id,
            'user_id' => $user->id,
            'team_id' => $teamId
        ], [
            'comment' => $validated['comment']
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Comentário adicionado com sucesso!'
        ]);
    }
}
