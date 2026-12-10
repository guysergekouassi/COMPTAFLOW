<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IaMessage extends Model
{
    protected $table = 'ia_messages';

    protected $fillable = ['conversation_id', 'role', 'contenu', 'donnees'];

    protected $casts = ['donnees' => 'array'];

    public function conversation()
    {
        return $this->belongsTo(IaConversation::class, 'conversation_id');
    }
}
