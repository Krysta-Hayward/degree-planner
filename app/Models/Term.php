<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Term extends Model
{
    use HasFactory;

    protected $fillable = ['quarter', 'year'];

    public function courses()
    {
        return $this->hasMany(Term_Course::class, 'term');
    }
}
