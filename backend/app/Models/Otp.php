<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

/**
 * `code` holds a bcrypt hash of the 6-digit code, never the code itself.
 */
#[Fillable(['code', 'expires_at', 'attempts'])]
#[Hidden(['code'])]
class Otp extends Model
{
    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }
}
