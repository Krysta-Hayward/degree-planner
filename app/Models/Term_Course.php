<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Term_Course extends Model
{
    use HasFactory;

    protected $table = 'term_courses';

    protected $fillable = ['term', 'course'];

    public function courseDetails()
    {
        return $this->belongsTo(Course::class, 'course');
    }

    public function plans()
    {
        return $this->hasMany(Plan::class, 'class');
    }

    public function termDetails()
    {
        return $this->belongsTo(Term::class, 'term');
    }
}
