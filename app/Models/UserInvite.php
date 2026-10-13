<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUniversity;
use Illuminate\Database\Eloquent\Model;

class UserInvite extends Model
{
    use BelongsToUniversity;

    protected $fillable = [
        'user_id',
        'university_id',
        'email',
        'token',
        'expires_at',
        'used_at',
    ];

    protected $casts = [
        'used_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
