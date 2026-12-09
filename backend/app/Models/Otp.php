<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;


#[Fillable(['code', 'expires_at', 'attempts'])]
class Otp extends Model
{
    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }
}
