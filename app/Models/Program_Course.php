<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A degree program's name and description.
 * Its required courses are the rows in programs with the same name.
 */
class Program_Course extends Model
{
    protected $table = "program_courses";
    
    protected $fillable = ['program', 'course','requirement_group'];

    public function courseDetails()
    {
        return $this->belongsTo(Course::class, 'course');
    }
}
