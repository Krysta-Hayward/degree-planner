<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class History extends Model
{
    use HasFactory;

    protected $fillable = ['course', 'student', 'term', 'letterGrade', 'gpa'];

    public function courseDetails()
    {
        return $this->belongsTo(Course::class, 'course');
    }

    public function studentDetails()
    {
        return $this->belongsTo(User::class, 'student');
    }

    public function termDetails() {
        return $this->belongsTo(Term::class, 'term');
    }
    
}
