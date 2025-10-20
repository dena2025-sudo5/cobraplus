<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tutorial;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

class TutorialController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response
    {
        $tutorials = Tutorial::query()
            ->when($request->search, function ($query, $search) {
                $query->where('title', 'like', "%{$search}%")
                      ->orWhere('description', 'like', "%{$search}%");
            })
            ->when($request->category, function ($query, $category) {
                $query->where('category', $category);
            })
            ->when($request->status, function ($query, $status) {
                $query->where('status', $status);
            })
            ->withCount(['views', 'completedViews', 'comments', 'reactions'])
            ->orderBy('sort_order')
            ->paginate(10)
            ->withQueryString();

        Log::info('🖼️ THUMBNAILS DEBUG - Admin Index', [
            'tutorials_count' => $tutorials->count(),
            'first_tutorial' => $tutorials->count() > 0 ? [
                'id' => $tutorials->first()->id,
                'title' => $tutorials->first()->title,
                'thumbnail_path' => $tutorials->first()->thumbnail_path,
                'thumbnail_url' => $tutorials->first()->thumbnail_url,
            ] : null
        ]);

        $categories = Tutorial::query()->distinct()->pluck('category')->filter()->sort()->values();

        return Inertia::render('Admin/Tutorials/Index', [
            'tutorials' => $tutorials,
            'categories' => $categories,
            'filters' => $request->only(['search', 'category', 'status'])
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        $categories = Tutorial::query()->distinct()->pluck('category')->filter()->sort()->values();
        
        return Inertia::render('Admin/Tutorials/Create', [
            'categories' => $categories
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        // Validação inicial
        $rules = [
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'type' => 'required|in:upload,youtube,vimeo',
            'video_file' => 'nullable|file|mimetypes:video/mp4,video/avi,video/quicktime,video/x-msvideo|max:8192', // 8MB (limite Replit)
            'thumbnail' => 'nullable|image|max:2048',
            'category' => 'nullable|string|max:100',
            'sort_order' => 'nullable|integer|min:0',
            'status' => 'required|in:active,inactive',
            'duration_seconds' => 'nullable|integer|min:0'
        ];

        // Validação condicional: video_url obrigatório para youtube/vimeo
        if (in_array($request->type, ['youtube', 'vimeo'])) {
            $rules['video_url'] = 'required|url';
        } else {
            $rules['video_url'] = 'nullable|url';
        }

        $messages = [
            'video_url.required' => 'A URL do vídeo é obrigatória para vídeos do YouTube ou Vimeo.',
            'video_url.url' => 'A URL do vídeo deve ser um link válido.',
            'video_file.max' => 'O arquivo de vídeo deve ter no máximo 8MB.',
            'video_file.mimetypes' => 'O arquivo deve ser um vídeo nos formatos: MP4, AVI ou MOV.',
            'video_file.file' => 'Erro no upload do arquivo de vídeo.',
            'thumbnail.max' => 'A imagem de capa deve ter no máximo 2MB.',
            'thumbnail.image' => 'A capa deve ser uma imagem válida.',
            'title.required' => 'O título é obrigatório.',
            'description.required' => 'A descrição é obrigatória.',
            'type.required' => 'O tipo de vídeo é obrigatório.',
            'status.required' => 'O status é obrigatório.'
        ];

        $validated = $request->validate($rules, $messages);

        // Handle video upload
        if ($request->hasFile('video_file') && $request->file('video_file')->isValid()) {
            try {
                $videoPath = $request->file('video_file')->store('tutorials/videos', 'public');
                $validated['video_path'] = $videoPath;
            } catch (\Exception $e) {
                return back()->withErrors([
                    'video_file' => 'Erro ao fazer upload do vídeo: ' . $e->getMessage()
                ])->withInput();
            }
        }

        // Handle thumbnail upload
        if ($request->hasFile('thumbnail') && $request->file('thumbnail')->isValid()) {
            try {
                Log::info('🖼️ UPLOAD THUMBNAIL - Iniciando upload', [
                    'file_name' => $request->file('thumbnail')->getClientOriginalName(),
                    'file_size' => $request->file('thumbnail')->getSize(),
                    'mime_type' => $request->file('thumbnail')->getMimeType(),
                    'temp_path' => $request->file('thumbnail')->getPathname()
                ]);

                $thumbnailPath = $request->file('thumbnail')->store('tutorials/thumbnails', 'public');
                $validated['thumbnail_path'] = $thumbnailPath;

                Log::info('✅ UPLOAD THUMBNAIL - Sucesso', [
                    'stored_path' => $thumbnailPath,
                    'full_path' => storage_path('app/public/' . $thumbnailPath),
                    'public_url' => Storage::disk('public')->url($thumbnailPath),
                    'file_exists' => Storage::disk('public')->exists($thumbnailPath)
                ]);

            } catch (\Exception $e) {
                Log::error('❌ UPLOAD THUMBNAIL - Erro', [
                    'error_message' => $e->getMessage(),
                    'error_trace' => $e->getTraceAsString()
                ]);
                
                return back()->withErrors([
                    'thumbnail' => 'Erro ao fazer upload da capa: ' . $e->getMessage() 
                ])->withInput();
            }
        } else {
            Log::info('⚠️ UPLOAD THUMBNAIL - Nenhum arquivo válido enviado', [
                'has_file' => $request->hasFile('thumbnail'),
                'is_valid' => $request->hasFile('thumbnail') ? $request->file('thumbnail')->isValid() : false
            ]);
        }

        // Validação adicional: arquivo ou URL deve existir
        if ($validated['type'] === 'upload' && !$request->hasFile('video_file')) {
            return back()->withErrors([
                'video_file' => 'É necessário enviar um arquivo de vídeo para upload local.'
            ])->withInput();
        }

        // Set default sort order
        if (!isset($validated['sort_order'])) {
            $lastOrder = Tutorial::query()->max('sort_order') ?? 0;
            $validated['sort_order'] = $lastOrder + 1;
        }

        $tutorial = Tutorial::create($validated);

        return redirect()->route('admin.tutorials.index')
                        ->with('success', 'Tutorial "' . $tutorial->title . '" criado com sucesso!');
    }

    /**
     * Display the specified resource.
     */
    public function show(Tutorial $tutorial): Response
    {
        $tutorial->load(['views.user', 'comments.user']);
        
        return Inertia::render('Admin/Tutorials/Show', [
            'tutorial' => $tutorial
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Tutorial $tutorial): Response
    {
        $categories = Tutorial::query()->distinct()->pluck('category')->filter()->sort()->values();
        
        Log::info('🖼️ THUMBNAILS DEBUG - Admin Edit', [
            'tutorial_id' => $tutorial->id,
            'title' => $tutorial->title,
            'thumbnail_path' => $tutorial->thumbnail_path,
            'thumbnail_url' => $tutorial->thumbnail_url,
        ]);
        
        return Inertia::render('Admin/Tutorials/Edit', [
            'tutorial' => $tutorial,
            'categories' => $categories
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Tutorial $tutorial): RedirectResponse
    {
        // Validação inicial
        $rules = [
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'type' => 'required|in:upload,youtube,vimeo',
            'video_file' => 'nullable|file|mimetypes:video/mp4,video/avi,video/quicktime,video/x-msvideo|max:8192', // 8MB (limite Replit)
            'thumbnail' => 'nullable|image|max:2048',
            'category' => 'nullable|string|max:100',
            'sort_order' => 'nullable|integer|min:0',
            'status' => 'required|in:active,inactive',
            'duration_seconds' => 'nullable|integer|min:0'
        ];

        // Validação condicional para video_url
        if (in_array($request->type, ['youtube', 'vimeo'])) {
            // Se mudou para youtube/vimeo, URL é obrigatória
            $rules['video_url'] = 'required|url';
        } else if ($request->type === 'upload') {
            // Se mudou para upload, URL é opcional (será limpa)
            $rules['video_url'] = 'nullable|url';
        }

        $messages = [
            'video_url.required' => 'A URL do vídeo é obrigatória para vídeos do YouTube ou Vimeo.',
            'video_url.url' => 'A URL do vídeo deve ser um link válido.',
            'video_file.max' => 'O arquivo de vídeo deve ter no máximo 8MB.',
            'video_file.mimetypes' => 'O arquivo deve ser um vídeo nos formatos: MP4, AVI ou MOV.',
            'video_file.file' => 'Erro no upload do arquivo de vídeo.',
            'thumbnail.max' => 'A imagem de capa deve ter no máximo 2MB.',
            'thumbnail.image' => 'A capa deve ser uma imagem válida.',
            'title.required' => 'O título é obrigatório.',
            'description.required' => 'A descrição é obrigatória.',
            'type.required' => 'O tipo de vídeo é obrigatório.',
            'status.required' => 'O status é obrigatório.'
        ];

        $validated = $request->validate($rules, $messages);

        // Handle video upload
        if ($request->hasFile('video_file') && $request->file('video_file')->isValid()) {
            try {
                // Delete old video if exists
                if ($tutorial->video_path) {
                    Storage::disk('public')->delete($tutorial->video_path);
                }
                $videoPath = $request->file('video_file')->store('tutorials/videos', 'public');
                $validated['video_path'] = $videoPath;
            } catch (\Exception $e) {
                return redirect()->back()->withErrors([
                    'video_file' => 'Erro ao fazer upload do vídeo: ' . $e->getMessage()
                ])->withInput();
            }
        }

        // Handle thumbnail upload
        if ($request->hasFile('thumbnail') && $request->file('thumbnail')->isValid()) {
            try {
                // Delete old thumbnail if exists
                if ($tutorial->thumbnail_path) {
                    Storage::disk('public')->delete($tutorial->thumbnail_path);
                }
                $thumbnailPath = $request->file('thumbnail')->store('tutorials/thumbnails', 'public');
                $validated['thumbnail_path'] = $thumbnailPath;
            } catch (\Exception $e) {
                return redirect()->back()->withErrors([
                    'thumbnail' => 'Erro ao fazer upload da capa: ' . $e->getMessage()
                ])->withInput();
            }
        }

        // Se mudou o tipo, limpar dados antigos
        if ($tutorial->type !== $validated['type']) {
            if ($validated['type'] === 'upload') {
                // Mudou para upload: limpar video_url
                $validated['video_url'] = null;
            } else {
                // Mudou para youtube/vimeo: limpar video_path
                if ($tutorial->video_path) {
                    Storage::disk('public')->delete($tutorial->video_path);
                }
                $validated['video_path'] = null;
            }
        }

        $tutorial->update($validated);

        return redirect()->route('admin.tutorials.index')
                        ->with('success', 'Tutorial "' . $tutorial->title . '" atualizado com sucesso!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Tutorial $tutorial): RedirectResponse
    {
        // Delete associated files
        if ($tutorial->video_path) {
            Storage::disk('public')->delete($tutorial->video_path);
        }
        if ($tutorial->thumbnail_path) {
            Storage::disk('public')->delete($tutorial->thumbnail_path);
        }

        $tutorial->delete();

        return redirect()->route('admin.tutorials.index')
                        ->with('success', 'Tutorial excluído com sucesso!');
    }

    /**
     * Update tutorial order
     */
    public function updateOrder(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tutorials' => 'required|array',
            'tutorials.*.id' => 'required|exists:tutorials,id',
            'tutorials.*.sort_order' => 'required|integer|min:0'
        ]);

        foreach ($validated['tutorials'] as $tutorialData) {
            Tutorial::where('id', $tutorialData['id'])
                   ->update(['sort_order' => $tutorialData['sort_order']]);
        }

        return redirect()->route('admin.tutorials.index')
                        ->with('success', 'Ordem dos tutoriais atualizada!');
    }
}
