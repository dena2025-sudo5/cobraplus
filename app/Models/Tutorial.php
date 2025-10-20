<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Tutorial extends Model
{
    protected $fillable = [
        'title',
        'description',
        'type',
        'video_url',
        'video_path',
        'thumbnail_path',
        'category',
        'sort_order',
        'status',
        'views_count',
        'duration_seconds'
    ];

    protected $appends = [
        'thumbnail_url',
        'video_display_url',
        'formatted_duration'
    ];

    protected $casts = [
        'duration_seconds' => 'integer',
        'views_count' => 'integer',
        'sort_order' => 'integer'
    ];

    // Relacionamentos
    public function views(): HasMany
    {
        return $this->hasMany(TutorialView::class);
    }

    public function completedViews(): HasMany
    {
        return $this->hasMany(TutorialView::class)->where('completed', true);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(TutorialView::class)->whereNotNull('comment');
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(TutorialView::class)->whereNotNull('reaction');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('title');
    }

    public function scopeByCategory($query, $category)
    {
        return $query->where('category', $category);
    }

    // Acessores
    public function getLikesCountAttribute()
    {
        return $this->reactions()->where('reaction', 'like')->count();
    }

    public function getDislikesCountAttribute()
    {
        return $this->reactions()->where('reaction', 'dislike')->count();
    }

    public function getCompletionRateAttribute()
    {
        $totalViews = $this->views()->count();
        if ($totalViews === 0) return 0;
        
        $completedViews = $this->completedViews()->count();
        return round(($completedViews / $totalViews) * 100, 1);
    }

    public function getFormattedDurationAttribute()
    {
        if (!$this->duration_seconds) return '-';
        
        $minutes = floor($this->duration_seconds / 60);
        $seconds = $this->duration_seconds % 60;
        
        return sprintf('%d:%02d', $minutes, $seconds);
    }

    public function getThumbnailUrlAttribute()
    {
        if (!$this->thumbnail_path) {
            \Illuminate\Support\Facades\Log::debug('🖼️ THUMBNAIL URL - Sem thumbnail_path', ['tutorial_id' => $this->id]);
            return null;
        }
        
        $url = Storage::disk('public')->url($this->thumbnail_path);
        $exists = Storage::disk('public')->exists($this->thumbnail_path);
        
        \Illuminate\Support\Facades\Log::debug('🖼️ THUMBNAIL URL - Gerada', [
            'tutorial_id' => $this->id,
            'thumbnail_path' => $this->thumbnail_path,
            'generated_url' => $url,
            'file_exists' => $exists,
            'full_storage_path' => storage_path('app/public/' . $this->thumbnail_path)
        ]);
        
        return $url;
    }

    // Accessor para URLs de vídeos locais (não confundir com video_url que é para URLs externas)
    public function getVideoFileUrlAttribute()
    {
        if (!$this->video_path) return null;
        
        return Storage::disk('public')->url($this->video_path);
    }
    
    // Método para obter a URL correta do vídeo (local ou externa)
    public function getVideoDisplayUrlAttribute()
    {
        // Se é upload local, retorna a URL do arquivo
        if ($this->type === 'upload' && $this->video_path) {
            return Storage::disk('public')->url($this->video_path);
        }
        
        // Se é YouTube ou Vimeo, retorna a URL externa
        if (in_array($this->type, ['youtube', 'vimeo']) && $this->video_url) {
            return $this->video_url;
        }
        
        return null;
    }
}
