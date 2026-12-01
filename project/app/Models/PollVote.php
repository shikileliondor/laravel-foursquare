<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PollVote extends Model
{
    public $timestamps = false;

    protected $fillable = ['installation_hash', 'answers'];

    protected $hidden = ['installation_hash'];

    protected $casts = ['answers' => 'array'];
}
