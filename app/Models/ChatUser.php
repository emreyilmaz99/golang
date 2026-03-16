<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatUser extends Model
{
    protected $fillable = ['username', 'token', 'is_online', 'last_seen'];

    protected $hidden = ['token'];

    public function messages()
    {
        return $this->hasMany(ChatMessage::class, 'username', 'username');
    }
}
