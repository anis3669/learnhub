<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class Course extends Model
{
    use HasFactory;

    protected $fillable = [
        'teacher_id', 'title', 'description', 'thumbnail', 'category',
        'level', 'is_published', 'duration_hours', 'price', 'prerequisite_course_id',
    ];

    protected $casts = [
        'is_published' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $course): void {
            if (blank($course->prerequisite_course_id)) {
                return;
            }

            if ((int) $course->prerequisite_course_id === (int) $course->id) {
                throw ValidationException::withMessages([
                    'prerequisite_course_id' => 'A course cannot be its own prerequisite.',
                ]);
            }

            $prerequisite = static::find($course->prerequisite_course_id);
            if ($prerequisite && ! $prerequisite->is_published) {
                throw ValidationException::withMessages([
                    'prerequisite_course_id' => 'Only published courses can be used as prerequisites.',
                ]);
            }

            $visited = [];
            $current = $prerequisite;

            while ($current) {
                if ((int) $current->id === (int) $course->id) {
                    throw ValidationException::withMessages([
                        'prerequisite_course_id' => 'This prerequisite would create a circular course chain.',
                    ]);
                }

                if (in_array($current->id, $visited, true)) {
                    throw ValidationException::withMessages([
                        'prerequisite_course_id' => 'This prerequisite would create a circular course chain.',
                    ]);
                }

                $visited[] = $current->id;
                $current = $current->prerequisite_course_id ? static::find($current->prerequisite_course_id) : null;
            }
        });
    }

    public function teacher()
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function lessons()
    {
        return $this->hasMany(Lesson::class)->orderBy('order');
    }

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class);
    }

    public function students()
    {
        return $this->belongsToMany(User::class, 'enrollments')->withPivot('progress_percent', 'completed_at')->withTimestamps();
    }

    public function quizzes()
    {
        return $this->hasMany(Quiz::class);
    }

    public function discussions()
    {
        return $this->hasMany(DiscussionPost::class)->latest();
    }

    public function prerequisiteCourse()
    {
        return $this->belongsTo(self::class, 'prerequisite_course_id');
    }

    public function unlockedCourses()
    {
        return $this->hasMany(self::class, 'prerequisite_course_id');
    }

    public function getThumbnailUrlAttribute()
    {
        if ($this->thumbnail) {
            return asset('storage/'.$this->thumbnail);
        }
        $colors = ['6366f1', 'ec4899', 'f59e0b', '10b981', '3b82f6', 'ef4444'];
        $color = $colors[$this->id % count($colors)];

        return "https://via.placeholder.com/800x450/{$color}/ffffff?text=".urlencode($this->title);
    }

    public function requiresPayment(): bool
    {
        return $this->category === 'Premium' && $this->price > 0;
    }

    public function isPremium(): bool
    {
        return $this->category === 'Premium';
    }

    public function payment()
    {
        return $this->hasOne(CoursePayment::class);
    }
}
