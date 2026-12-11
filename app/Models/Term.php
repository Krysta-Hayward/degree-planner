<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Term extends Model
{
    use HasFactory;

    protected $fillable = ['quarter', 'year'];

    // "Fall 2026". The old quarterYear column is gone, but views and forms still use the name.
    protected function quarterYear(): Attribute
    {
        return Attribute::get(fn () => ucfirst($this->quarter).' '.$this->year);
    }

    public function courses()
    {
        return $this->hasMany(Term_Course::class, 'term');
    }
}
