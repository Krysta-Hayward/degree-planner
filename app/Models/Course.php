<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    use HasFactory;

    protected $fillable = ['courseNumber', 'name', 'credits', 'description'];

    public function programs() {
        return $this->belongsToMany(Program::class, 'program_courses', 'course', 'program');
    }

    public function prerequisites()
    {
        return $this->hasMany(Course_Prerequisite::class, 'course');
    }

    public function prerequisiteCourses()
    {
        return $this->belongsToMany(
            Course::class,
            'course_prerequisites',
            'course',
            'prereq'
        );
    }

    public function terms()
    {
        return $this->hasMany(Term_Course::class, 'course', 'id');
    }

    public function programs()
    {
        return $this->hasMany(Program::class, 'course');
    }

    public function enrollments()
    {
        return $this->hasMany(Enroll::class, 'course');
    }

    public function histories()
    {
        return $this->hasMany(History::class, 'course');
    }

    public function classrooms()
    {
        return $this->hasMany(Classroom::class, 'course');
    }

    public function requiredBy()
    {
        return $this->belongsToMany(
            Course::class,
            'course_prerequisites',
            'prereq',
            'course'
        );
    }
}
