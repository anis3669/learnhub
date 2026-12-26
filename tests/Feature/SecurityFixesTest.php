<?php

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonVideoProgress;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::firstOrCreate(['name' => 'student']);
    Role::firstOrCreate(['name' => 'teacher']);
    Role::firstOrCreate(['name' => 'admin']);
});

it('does not award duplicate points when completing the same lesson twice', function () {
    $teacher = User::factory()->create();
    $teacher->assignRole('teacher');

    $student = User::factory()->create(['points' => 0]);
    $student->assignRole('student');

    $course = Course::factory()->create(['teacher_id' => $teacher->id, 'is_published' => true]);
    $lesson = Lesson::create([
        'course_id' => $course->id,
        'title' => 'Lesson 1',
        'order' => 1,
        'is_published' => true,
    ]);

    Enrollment::create(['user_id' => $student->id, 'course_id' => $course->id, 'progress_percent' => 0]);
    LessonVideoProgress::create([
        'user_id' => $student->id,
        'lesson_id' => $lesson->id,
        'watched_seconds' => 90,
        'duration_seconds' => 100,
        'watch_percentage' => 90,
        'completed' => true,
    ]);

    $this->actingAs($student)->post(route('student.lesson.complete', [$course, $lesson]))->assertRedirect();
    expect($student->fresh()->points)->toBe(20);

    $this->actingAs($student)->post(route('student.lesson.complete', [$course, $lesson]))->assertRedirect();
    expect($student->fresh()->points)->toBe(20);
});

it('prevents submitting a quiz attempt twice and rejects options from other questions', function () {
    $teacher = User::factory()->create();
    $teacher->assignRole('teacher');

    $student = User::factory()->create(['points' => 0]);
    $student->assignRole('student');

    $course = Course::factory()->create(['teacher_id' => $teacher->id, 'is_published' => true]);
    Enrollment::create(['user_id' => $student->id, 'course_id' => $course->id, 'progress_percent' => 0]);

    $quiz = Quiz::create([
        'course_id' => $course->id,
        'title' => 'Quiz 1',
        'time_limit_minutes' => 10,
        'passing_score' => 50,
        'is_published' => true,
    ]);

    $q1 = Question::create(['quiz_id' => $quiz->id, 'question_text' => 'Q1', 'type' => 'multiple_choice', 'points' => 10, 'order' => 1]);
    $wrongOpt = QuestionOption::create(['question_id' => $q1->id, 'option_text' => 'Wrong', 'is_correct' => false, 'order' => 1]);

    $q2 = Question::create(['quiz_id' => $quiz->id, 'question_text' => 'Q2', 'type' => 'multiple_choice', 'points' => 10, 'order' => 2]);
    $otherCorrectOpt = QuestionOption::create(['question_id' => $q2->id, 'option_text' => 'Other Correct', 'is_correct' => true, 'order' => 1]);

    $attempt = QuizAttempt::create(['user_id' => $student->id, 'quiz_id' => $quiz->id, 'started_at' => now()]);

    // Attempt to use Q2's correct option for Q1
    $this->actingAs($student)->post(route('student.quiz.submit', [$course, $quiz]), [
        'attempt_id' => $attempt->id,
        'answers' => [
            $q1->id => $otherCorrectOpt->id,
            $q2->id => $wrongOpt->id,
        ],
    ])->assertRedirect();

    expect($attempt->fresh()->score)->toBe(0);
    expect($student->fresh()->points)->toBe(10);

    // Re-submitting same attempt must not award more points
    $this->actingAs($student)->post(route('student.quiz.submit', [$course, $quiz]), [
        'attempt_id' => $attempt->id,
        'answers' => [],
    ])->assertRedirect();

    expect($student->fresh()->points)->toBe(10);
});

it('prevents teachers from editing lessons or quizzes belonging to another course', function () {
    $teacherA = User::factory()->create();
    $teacherA->assignRole('teacher');
    $teacherB = User::factory()->create();
    $teacherB->assignRole('teacher');

    $courseA = Course::factory()->create(['teacher_id' => $teacherA->id]);
    $courseB = Course::factory()->create(['teacher_id' => $teacherB->id]);

    $lessonB = Lesson::create(['course_id' => $courseB->id, 'title' => 'B Lesson', 'order' => 1, 'is_published' => true]);
    $quizB = Quiz::create(['course_id' => $courseB->id, 'title' => 'B Quiz', 'time_limit_minutes' => 10, 'passing_score' => 50, 'is_published' => true]);

    $this->actingAs($teacherA)
        ->get(route('teacher.lesson.edit', [$courseA, $lessonB]))
        ->assertForbidden();

    $this->actingAs($teacherA)
        ->get(route('teacher.quiz.edit', [$courseA, $quizB]))
        ->assertForbidden();
});

it('blocks student enrollment in unpublished courses', function () {
    $teacher = User::factory()->create();
    $teacher->assignRole('teacher');

    $student = User::factory()->create();
    $student->assignRole('student');

    $course = Course::factory()->create(['teacher_id' => $teacher->id, 'is_published' => false]);

    $this->actingAs($student)
        ->post(route('student.enroll', $course))
        ->assertRedirect(route('student.courses'));

    expect(Enrollment::where('user_id', $student->id)->where('course_id', $course->id)->exists())->toBeFalse();
});
<?php

use App\Models\Course;
use App\Models\CoursePayment;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonVideoProgress;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::firstOrCreate(['name' => 'student']);
    Role::firstOrCreate(['name' => 'teacher']);
    Role::firstOrCreate(['name' => 'admin']);
});

it('does not award duplicate points when completing the same lesson twice', function () {
    $teacher = User::factory()->create();
    $teacher->assignRole('teacher');

    $student = User::factory()->create(['points' => 0]);
    $student->assignRole('student');

    $course = Course::factory()->create(['teacher_id' => $teacher->id, 'is_published' => true]);
    $lesson = Lesson::create([
        'course_id' => $course->id,
        'title' => 'Lesson 1',
        'order' => 1,
        'is_published' => true,
    ]);

    Enrollment::create(['user_id' => $student->id, 'course_id' => $course->id, 'progress_percent' => 0]);
    LessonVideoProgress::create([
        'user_id' => $student->id,
        'lesson_id' => $lesson->id,
        'watched_seconds' => 90,
        'duration_seconds' => 100,
        'watch_percentage' => 90,
        'completed' => true,
    ]);

    $this->actingAs($student)->post(route('student.lesson.complete', [$course, $lesson]))->assertRedirect();
    expect($student->fresh()->points)->toBe(20);

    $this->actingAs($student)->post(route('student.lesson.complete', [$course, $lesson]))->assertRedirect();
    expect($student->fresh()->points)->toBe(20);
});

it('prevents submitting a quiz attempt twice and rejects options from other questions', function () {
    $teacher = User::factory()->create();
    $teacher->assignRole('teacher');

    $student = User::factory()->create(['points' => 0]);
    $student->assignRole('student');

    $course = Course::factory()->create(['teacher_id' => $teacher->id, 'is_published' => true]);
    Enrollment::create(['user_id' => $student->id, 'course_id' => $course->id, 'progress_percent' => 0]);

    $quiz = Quiz::create([
        'course_id' => $course->id,
        'title' => 'Quiz 1',
        'time_limit_minutes' => 10,
        'passing_score' => 50,
        'is_published' => true,
    ]);

    $q1 = Question::create(['quiz_id' => $quiz->id, 'question_text' => 'Q1', 'type' => 'multiple_choice', 'points' => 10, 'order' => 1]);
    $wrongOpt = QuestionOption::create(['question_id' => $q1->id, 'option_text' => 'Wrong', 'is_correct' => false, 'order' => 1]);

    $q2 = Question::create(['quiz_id' => $quiz->id, 'question_text' => 'Q2', 'type' => 'multiple_choice', 'points' => 10, 'order' => 2]);
    $otherCorrectOpt = QuestionOption::create(['question_id' => $q2->id, 'option_text' => 'Other Correct', 'is_correct' => true, 'order' => 1]);

    $attempt = QuizAttempt::create(['user_id' => $student->id, 'quiz_id' => $quiz->id, 'started_at' => now()]);

    // Attempt to use Q2's correct option for Q1
    $this->actingAs($student)->post(route('student.quiz.submit', [$course, $quiz]), [
        'attempt_id' => $attempt->id,
        'answers' => [
            $q1->id => $otherCorrectOpt->id,
            $q2->id => $wrongOpt->id,
        ],
    ])->assertRedirect();

    expect($attempt->fresh()->score)->toBe(0);
    expect($student->fresh()->points)->toBe(10);

    // Re-submitting same attempt must not award more points
    $this->actingAs($student)->post(route('student.quiz.submit', [$course, $quiz]), [
        'attempt_id' => $attempt->id,
        'answers' => [],
    ])->assertRedirect();

    expect($student->fresh()->points)->toBe(10);
});

it('prevents teachers from editing lessons or quizzes belonging to another course', function () {
    $teacherA = User::factory()->create();
    $teacherA->assignRole('teacher');
    $teacherB = User::factory()->create();
    $teacherB->assignRole('teacher');

    $courseA = Course::factory()->create(['teacher_id' => $teacherA->id]);
    $courseB = Course::factory()->create(['teacher_id' => $teacherB->id]);

    $lessonB = Lesson::create(['course_id' => $courseB->id, 'title' => 'B Lesson', 'order' => 1, 'is_published' => true]);
    $quizB = Quiz::create(['course_id' => $courseB->id, 'title' => 'B Quiz', 'time_limit_minutes' => 10, 'passing_score' => 50, 'is_published' => true]);

    $this->actingAs($teacherA)
        ->get(route('teacher.lesson.edit', [$courseA, $lessonB]))
        ->assertForbidden();

    $this->actingAs($teacherA)
        ->get(route('teacher.quiz.edit', [$courseA, $quizB]))
        ->assertForbidden();
});

it('blocks student enrollment in unpublished courses', function () {
    $teacher = User::factory()->create();
    $teacher->assignRole('teacher');

    $student = User::factory()->create();
    $student->assignRole('student');

    $course = Course::factory()->create(['teacher_id' => $teacher->id, 'is_published' => false]);

    $this->actingAs($student)
        ->post(route('student.enroll', $course))
        ->assertRedirect(route('student.courses'));

    expect(Enrollment::where('user_id', $student->id)->where('course_id', $course->id)->exists())->toBeFalse();
});

it('blocks paid course content after its payment is refunded', function () {
    $teacher = User::factory()->create();
    $teacher->assignRole('teacher');

    $student = User::factory()->create();
    $student->assignRole('student');

    $course = Course::factory()->create([
        'teacher_id' => $teacher->id,
        'category' => 'Premium',
        'price' => 100,
        'is_published' => true,
    ]);
    $lesson = Lesson::create([
        'course_id' => $course->id,
        'title' => 'Paid lesson',
        'order' => 1,
        'is_published' => true,
    ]);
    $quiz = Quiz::create([
        'course_id' => $course->id,
        'title' => 'Paid quiz',
        'time_limit_minutes' => 10,
        'passing_score' => 50,
        'is_published' => true,
    ]);

    Enrollment::create(['user_id' => $student->id, 'course_id' => $course->id, 'progress_percent' => 0]);
    CoursePayment::create([
        'user_id' => $student->id,
        'course_id' => $course->id,
        'amount' => 100,
        'payment_gateway' => 'khalti',
        'purchase_order_id' => 'refunded_order',
        'pidx' => 'REFUNDED_PIDX',
        'status' => 'refunded',
    ]);

    $this->actingAs($student)
        ->get(route('student.lesson', [$course, $lesson]))
        ->assertRedirect(route('student.courses'));

    $this->actingAs($student)
        ->get(route('student.quiz', [$course, $quiz]))
        ->assertRedirect(route('student.courses'));
});

it('blocks direct access to unpublished lessons', function () {
    $teacher = User::factory()->create();
    $teacher->assignRole('teacher');

    $student = User::factory()->create();
    $student->assignRole('student');

    $course = Course::factory()->create(['teacher_id' => $teacher->id, 'is_published' => true]);
    $lesson = Lesson::create([
        'course_id' => $course->id,
        'title' => 'Draft lesson',
        'order' => 1,
        'is_published' => false,
    ]);
    Enrollment::create(['user_id' => $student->id, 'course_id' => $course->id, 'progress_percent' => 0]);

    $this->actingAs($student)
        ->get(route('student.lesson', [$course, $lesson]))
        ->assertForbidden();
});

it('does not allow payment initiation to bypass a course prerequisite', function () {
    $teacher = User::factory()->create();
    $teacher->assignRole('teacher');

    $student = User::factory()->create();
    $student->assignRole('student');

    $prerequisite = Course::factory()->create([
        'teacher_id' => $teacher->id,
        'is_published' => true,
    ]);
    $course = Course::factory()->create([
        'teacher_id' => $teacher->id,
        'is_published' => true,
        'prerequisite_course_id' => $prerequisite->id,
    ]);

    $this->actingAs($student)
        ->post(route('student.course.payment.initiate', $course))
        ->assertRedirect(route('student.courses'));

    expect(Enrollment::where('user_id', $student->id)->where('course_id', $course->id)->exists())->toBeFalse();
    expect(CoursePayment::where('user_id', $student->id)->where('course_id', $course->id)->exists())->toBeFalse();
});
