<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** 💬 Message d'une conversation Facebook / Instagram : du client, de l'IA ou de l'équipe. */
class MetaMessage extends Model
{
    protected $table = 'meta_messages';

    protected $guarded = ['id'];

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(MetaConversation::class, 'id_conversation');
    }
}
