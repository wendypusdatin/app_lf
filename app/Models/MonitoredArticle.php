<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MonitoredArticle extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'media_source_id',
        'policy_topic_id',
        'title',
        'article_url',
        'external_hash',
        'raw_content',
        'general_category',
        'policy_scope',
        'kemensos_aspect',
        'policy_stance',
        'public_sentiment',
        'sentiment_score',
        'executive_summary',
        'ai_insights',
        'status',
        'published_at',
    ];

    protected $casts = [
        'sentiment_score' => 'decimal:2',
        'ai_insights' => 'array',
        'published_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(MediaSource::class, 'media_source_id');
    }

    public function policyTopic(): BelongsTo
    {
        return $this->belongsTo(PolicyTopic::class, 'policy_topic_id');
    }
}
