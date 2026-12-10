<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IaConversation extends Model
{
    protected $table = 'ia_conversations';

    protected $fillable = ['company_id', 'user_id', 'espace', 'agent', 'titre', 'projet_id'];

    public function messages()
    {
        return $this->hasMany(IaMessage::class, 'conversation_id')->orderBy('id');
    }

    /** Conversation du dossier courant et de l'utilisateur courant uniquement. */
    public function scopeDe($query, int $companyId, int $userId)
    {
        return $query->where('company_id', $companyId)->where('user_id', $userId);
    }
}
