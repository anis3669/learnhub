<?php

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::firstOrCreate(['name' => 'student']);
    Role::firstOrCreate(['name' => 'teacher']);
    Role::firstOrCreate(['name' => 'admin']);

    $this->student = User::factory()->create([
        'phone' => '9800000002',
        'email_verified_at' => now(),
    ]);
    $this->student->assignRole('student');
});

it('blocks access to a course until its prerequisite is completed', function () {
    $prerequisite = Course::factory()->create(['title' => 'Python Beginner']);
    $dependent = Course::factory()->create([
        'title' => 'Python Intermediate',
        'prerequisite_course_id' => $prerequisite->id,
    ]);

    Enrollment::create([
        'user_id' => $this->student->id,
        'course_id' => $prerequisite->id,
        'progress_percent' => 50,
    ]);
    Enrollment::create([
        'user_id' => $this->student->id,
        'course_id' => $dependent->id,
        'progress_percent' => 0,
    ]);

    $this->actingAs($this->student)
        ->get(route('student.course.show', $dependent))
        ->assertRedirect(route('student.courses'))
        ->assertSessionHas('error', 'Complete '.$prerequisite->title.' first.');
});

it('allows access once the prerequisite course is completed', function () {
    $prerequisite = Course::factory()->create(['title' => 'Python Beginner']);
    $dependent = Course::factory()->create([
        'title' => 'Python Intermediate',
        'prerequisite_course_id' => $prerequisite->id,
    ]);

    Enrollment::create([
        'user_id' => $this->student->id,
        'course_id' => $prerequisite->id,
        'progress_percent' => 100,
        'completed_at' => now(),
    ]);
    Enrollment::create([
        'user_id' => $this->student->id,
        'course_id' => $dependent->id,
        'progress_percent' => 0,
    ]);

    $this->actingAs($this->student)
        ->get(route('student.course.show', $dependent))
        ->assertOk();
});

it('rejects self-referential and circular prerequisite chains', function () {
    $course = Course::factory()->create();

    $this->expect(fn () => $course->update(['prerequisite_course_id' => $course->id]))
        ->toThrow(ValidationException::class);

    $courseA = Course::factory()->create();
    $courseB = Course::factory()->create();
    $courseA->update(['prerequisite_course_id' => $courseB->id]);

    $this->expect(fn () => $courseB->update(['prerequisite_course_id' => $courseA->id]))
        ->toThrow(ValidationException::class);
});
