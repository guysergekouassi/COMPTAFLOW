<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Models\Company;

class InternalNotification extends Model
{
    use HasFactory;

    protected $fillable = [
        'sender_id',
        'receiver_id',
        'title',
        'message',
        'type',
        'is_read',
        'company_id',
    ];

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function receiver()
    {
        return $this->belongsTo(User::class, 'receiver_id');
    }

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    /**
     * Non-lus d'un utilisateur dans une entreprise : les messages de cette
     * entreprise et les notifications de cette entreprise ou sans entreprise.
     */
    public static function nonLues(int $userId, int $companyId): int
    {
        return static::where('receiver_id', $userId)
            ->where('is_read', false)
            ->where(function ($q) use ($companyId) {
                $q->where('company_id', $companyId)
                    ->orWhere(fn ($w) => $w->whereNull('company_id')->where('type', '!=', 'message'));
            })
            ->count();
    }
}
