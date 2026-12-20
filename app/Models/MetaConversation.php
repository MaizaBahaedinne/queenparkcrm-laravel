<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** 💬 Conversation Messenger ou Instagram avec une personne. L'IA répond tant que l'équipe n'a pas repris la main. */
class MetaConversation extends Model
{
    protected $table = 'meta_conversations';

    protected $guarded = ['id'];

    /** Valeurs par défaut aussi sur un modèle tout juste créé (comme dans la table) */
    protected $attributes = ['ia_active' => true];

    protected function casts(): array
    {
        return ['ia_active' => 'boolean', 'pause_jusqu_a' => 'datetime', 'derniere_activite' => 'datetime'];
    }

    public function messages(): HasMany
    {
        // Par date : les anciens messages importés arrivent après les récents
        return $this->hasMany(MetaMessage::class, 'id_conversation')->orderBy('created_at')->orderBy('id');
    }

    public function prospect(): BelongsTo
    {
        return $this->belongsTo(Prospect::class, 'id_prospect');
    }

    /** L'IA peut répondre : pas reprise par l'équipe, et pas de réponse récente de l'équipe depuis Meta. */
    public function iaPeutRepondre(): bool
    {
        return $this->ia_active && (! $this->pause_jusqu_a || $this->pause_jusqu_a->isPast());
    }
}
