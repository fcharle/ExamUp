<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\BecomeTeacherController;
use App\Http\Controllers\ActivationController;
use App\Http\Controllers\Teacher\DashboardController as TeacherDashboardController;
use App\Http\Controllers\Teacher\ExamController as TeacherExamController;
use App\Http\Controllers\Teacher\QuestionController;
use App\Http\Controllers\Teacher\GradingController;
use App\Http\Controllers\Teacher\CorrectionController;
use App\Http\Controllers\Teacher\ClassroomController;
use App\Http\Controllers\Teacher\ExamAssignmentController;
use App\Http\Controllers\Teacher\QuestionBankController;
use App\Http\Controllers\Teacher\ExamQuestionsController;
use App\Http\Controllers\Teacher\ExamStatsController;
use App\Http\Controllers\Teacher\AiController as TeacherAiController;
use App\Http\Controllers\Teacher\LearningTipController as TeacherTipController;
use App\Http\Controllers\Teacher\SearchController as TeacherSearchController;
use App\Http\Controllers\Teacher\StudentController as TeacherStudentController;
use App\Http\Controllers\Student\LearningTipController as StudentTipController;
use App\Http\Controllers\Student\SearchController as StudentSearchController;
use App\Http\Controllers\Student\DashboardController as StudentDashboardController;
use App\Http\Controllers\Student\AiController as StudentAiController;
use App\Http\Controllers\Student\ExamController as StudentExamController;
use App\Http\Controllers\Student\ExamAttemptController;
use App\Http\Controllers\Student\SubjectController as StudentSubjectController;
use App\Http\Controllers\Student\AttemptReviewController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\ClassroomController as AdminClassroomController;
use App\Http\Controllers\Admin\SubjectController as AdminSubjectController;
use App\Http\Controllers\Admin\SearchController as AdminSearchController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\MessagingController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;

Route::get('/', function () {
    if (Auth::check()) {
        $role = Auth::user()->role;
        if ($role === 'admin')   return redirect()->route('admin.dashboard');
        if ($role === 'teacher') return redirect()->route('teacher.dashboard');
        return redirect()->route('student.dashboard');
    }
    return view('welcome');
});

/*
|--------------------------------------------------------------------------
| Activation de compte (sans auth)
|--------------------------------------------------------------------------
*/
Route::get('/activate/{token}', [ActivationController::class, 'show'])->name('activate.show');
Route::post('/activate/{token}', [ActivationController::class, 'activate'])->name('activate.submit');


Route::get('/dashboard', function () {
    $role = Auth::user()->role;
    if ($role === 'admin') return redirect()->route('admin.dashboard');
    if ($role === 'teacher') return redirect()->route('teacher.dashboard');
    return redirect()->route('student.dashboard');
})->middleware(['auth'])->name('dashboard');


Route::middleware(['auth'])->group(function () {

    Route::get('/become-teacher', [BecomeTeacherController::class, 'show'])->name('become-teacher.show');
    Route::post('/become-teacher', [BecomeTeacherController::class, 'update'])->name('become-teacher.update');


    /*
    |--------------------------------------------------------------------------
    | Espace administrateur
    |--------------------------------------------------------------------------
    */

    Route::middleware(['role:admin'])->prefix('admin')->name('admin.')->group(function () {

        Route::get('/dashboard', AdminDashboardController::class)->name('dashboard');
        Route::get('/search', AdminSearchController::class)->name('search');

        // Gestion des utilisateurs
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [AdminUserController::class, 'create'])->name('users.create');
        Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
        Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');

        // Banque de matières
        Route::get('/subjects', [AdminSubjectController::class, 'index'])->name('subjects.index');
        Route::post('/subjects', [AdminSubjectController::class, 'store'])->name('subjects.store');
        Route::put('/subjects/{subject}', [AdminSubjectController::class, 'update'])->name('subjects.update');
        Route::delete('/subjects/{subject}', [AdminSubjectController::class, 'destroy'])->name('subjects.destroy');

        // Gestion des classes
        Route::get('/classrooms', [AdminClassroomController::class, 'index'])->name('classrooms.index');
        Route::get('/classrooms/create', [AdminClassroomController::class, 'create'])->name('classrooms.create');
        Route::post('/classrooms', [AdminClassroomController::class, 'store'])->name('classrooms.store');
        Route::get('/classrooms/{classroom}', [AdminClassroomController::class, 'show'])->name('classrooms.show');
        Route::put('/classrooms/{classroom}', [AdminClassroomController::class, 'update'])->name('classrooms.update');
        Route::delete('/classrooms/{classroom}', [AdminClassroomController::class, 'destroy'])->name('classrooms.destroy');
        Route::post('/classrooms/{classroom}/students', [AdminClassroomController::class, 'addStudent'])->name('classrooms.students.add');
        Route::delete('/classrooms/{classroom}/students/{student}', [AdminClassroomController::class, 'removeStudent'])->name('classrooms.students.remove');
        // Gestion des matières dans une classe
        Route::post('/classrooms/{classroom}/subjects', [AdminClassroomController::class, 'attachSubject'])->name('classrooms.subjects.attach');
        Route::delete('/classrooms/{classroom}/subjects/{subject}', [AdminClassroomController::class, 'detachSubject'])->name('classrooms.subjects.detach');
        Route::put('/classrooms/{classroom}/subjects/{subject}/teacher', [AdminClassroomController::class, 'updateSubjectTeacher'])->name('classrooms.subjects.teacher');
        // Création rapide de professeur (AJAX)
        Route::post('/classrooms/teacher/create', [AdminClassroomController::class, 'createTeacher'])->name('classrooms.teacher.create');
    });


    /*
    |--------------------------------------------------------------------------
    | Espace enseignant
    |--------------------------------------------------------------------------
    */

    Route::middleware(['role:teacher'])->prefix('teacher')->name('teacher.')->group(function () {

        Route::get('/dashboard', TeacherDashboardController::class)->name('dashboard');

        // Examens (CRUD complet)
        Route::resource('exams', TeacherExamController::class);

        // Questions d'un examen
        Route::get('/exams/{exam}/questions/create', [QuestionController::class, 'create'])->name('questions.create');
        Route::post('/exams/{exam}/questions', [QuestionController::class, 'store'])->name('questions.store');
        Route::get('/exams/{exam}/questions/{question}/edit', [QuestionController::class, 'edit'])->name('questions.edit');
        Route::put('/exams/{exam}/questions/{question}', [QuestionController::class, 'update'])->name('questions.update');
        Route::delete('/exams/{exam}/questions/{question}', [QuestionController::class, 'destroy'])->name('questions.destroy');

        // Assignation d'un examen à une classe
        Route::get('/exams/{exam}/assign', [ExamAssignmentController::class, 'create'])->name('exams.assign.create');
        Route::post('/exams/{exam}/assign', [ExamAssignmentController::class, 'store'])->name('exams.assign.store');
        Route::get('/assignments/{assignment}/edit', [ExamAssignmentController::class, 'edit'])->name('assignments.edit');
        Route::put('/assignments/{assignment}', [ExamAssignmentController::class, 'update'])->name('assignments.update');
        Route::delete('/assignments/{assignment}', [ExamAssignmentController::class, 'destroy'])->name('assignments.destroy');

        // Correction
        Route::get('/exams/{exam}/grading', [GradingController::class, 'index'])->name('grading.index');
        Route::get('/exams/{exam}/grading/{attempt}', [GradingController::class, 'show'])->name('grading.show');
        Route::post('/exams/{exam}/grading/{attempt}', [GradingController::class, 'update'])->name('grading.update');
        Route::post('/exams/{exam}/grading/{attempt}/publish', [GradingController::class, 'publish'])->name('grading.publish');
        Route::post('/exams/{exam}/grading/{attempt}/save-and-next', [GradingController::class, 'saveAndNext'])->name('grading.save-and-next');

        // Corrections workflow
        Route::get('/corrections', [CorrectionController::class, 'index'])->name('corrections.index');
        Route::get('/corrections/history', [CorrectionController::class, 'history'])->name('corrections.history');
        Route::get('/corrections/{assignment}/batch', [CorrectionController::class, 'batch'])->name('corrections.batch');
        Route::get('/corrections/{assignment}/next', [CorrectionController::class, 'next'])->name('corrections.next');

        // Classes (lecture seule — gestion par l'admin)
        Route::get('/classrooms', [ClassroomController::class, 'index'])->name('classrooms.index');
        Route::get('/classrooms/{classroom}', [ClassroomController::class, 'show'])->name('classrooms.show');

        // Mes élèves (classes actives uniquement)
        Route::get('/students', [TeacherStudentController::class, 'index'])->name('students.index');

        // Banque de questions
        Route::get('/question-bank', [QuestionBankController::class, 'index'])->name('question-bank.index');
        Route::get('/question-bank/create', [QuestionBankController::class, 'create'])->name('question-bank.create');
        Route::post('/question-bank', [QuestionBankController::class, 'store'])->name('question-bank.store');
        Route::get('/question-bank/{question}/edit', [QuestionBankController::class, 'edit'])->name('question-bank.edit');
        Route::put('/question-bank/{question}', [QuestionBankController::class, 'update'])->name('question-bank.update');
        Route::delete('/question-bank/{question}', [QuestionBankController::class, 'destroy'])->name('question-bank.destroy');

        // Gestion du pool de questions d'un examen
        Route::get('/exams/{exam}/question-pool', [ExamQuestionsController::class, 'index'])->name('exams.questions.index');
        Route::post('/exams/{exam}/questions/{question}/attach', [ExamQuestionsController::class, 'attach'])->name('exams.questions.attach');
        Route::delete('/exams/{exam}/questions/{question}/detach', [ExamQuestionsController::class, 'detach'])->name('exams.questions.detach');

        // Statistiques d'un examen
        Route::get('/exams/{exam}/stats', [ExamStatsController::class, 'show'])->name('exams.stats');

        // Assistant IA
        Route::prefix('ai')->name('ai.')->group(function () {
            Route::post('/generate-questions', [TeacherAiController::class, 'generateQuestions'])->name('generate-questions');
            Route::post('/generate-exam-draft', [TeacherAiController::class, 'generateExamDraft'])->name('generate-exam-draft');
            Route::post('/suggest-grading', [TeacherAiController::class, 'suggestGrading'])->name('suggest-grading');
            Route::get('/analyze-exam/{exam}', [TeacherAiController::class, 'analyzeExam'])->name('analyze-exam');
            Route::post('/save-questions', [TeacherAiController::class, 'saveQuestions'])->name('ai.save-questions');
        });

        // Conseils d'apprentissage
        Route::resource('tips', TeacherTipController::class)->except(['show']);

        // Recherche globale
        Route::get('/search', TeacherSearchController::class)->name('search');
    });


    /*
    |--------------------------------------------------------------------------
    | Espace étudiant
    |--------------------------------------------------------------------------
    */

    Route::middleware(['role:student'])->prefix('student')->name('student.')->group(function () {

        Route::get('/dashboard', StudentDashboardController::class)->name('dashboard');

        // Mes examens (via assignations)
        Route::get('/assignments', [StudentExamController::class, 'index'])->name('assignments.index');
        Route::get('/assignments/{assignment}', [StudentExamController::class, 'show'])->name('assignments.show');

        // Matières
        Route::get('/subjects', [StudentSubjectController::class, 'index'])->name('subjects.index');
        Route::get('/subjects/{subject}', [StudentSubjectController::class, 'show'])->name('subjects.show');

        // Passage d'examen
        Route::post('/assignments/{assignment}/start', [ExamAttemptController::class, 'start'])->name('assignments.start');
        Route::get('/attempts/{attempt}', [ExamAttemptController::class, 'take'])->name('attempts.take');
        Route::post('/attempts/{attempt}/submit', [ExamAttemptController::class, 'submit'])->name('attempts.submit');
        Route::post('/attempts/{attempt}/autosave', [ExamAttemptController::class, 'autosave'])->name('attempts.autosave');
        Route::post('/attempts/{attempt}/event', [ExamAttemptController::class, 'logEvent'])->name('attempts.event');

        // Consultation d'une copie corrigée
        Route::get('/attempts/{attempt}/review', [AttemptReviewController::class, 'show'])->name('attempts.review');

        // Bilan IA personnalisé
        Route::get('/attempts/{attempt}/ai-feedback', [StudentAiController::class, 'feedback'])->name('attempts.ai-feedback');

        // Statut d'un conseil
        Route::patch('/tips/{tip}/status', [StudentTipController::class, 'updateStatus'])->name('tips.status');

        // Recherche globale
        Route::get('/search', StudentSearchController::class)->name('search');
    });

    /*
    |--------------------------------------------------------------------------
    | Messagerie interne (tous rôles)
    |--------------------------------------------------------------------------
    */

    Route::prefix('messages')->name('messages.')->group(function () {
        Route::get('/new',              [MessagingController::class, 'create'])->name('new');
        Route::get('/unread-count',     [MessagingController::class, 'unreadCount'])->name('unread-count');
        Route::get('/',                 [MessagingController::class, 'index'])->name('index');
        Route::post('/',                [MessagingController::class, 'storePrivate'])->name('store');
        Route::get('/{conversation}',   [MessagingController::class, 'show'])->name('show');
        Route::post('/{conversation}',  [MessagingController::class, 'sendMessage'])->name('send');
    });

    /*
    |--------------------------------------------------------------------------
    | Notifications
    |--------------------------------------------------------------------------
    */
    
    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/',             [NotificationController::class, 'index'])->name('index');
        Route::get('/count',        [NotificationController::class, 'unreadCount'])->name('count');
        Route::post('/mark-read',   [NotificationController::class, 'markAllRead'])->name('markAllRead');
        Route::patch('/{notification}/read', [NotificationController::class, 'markOneRead'])->name('markOneRead');
    });

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::delete('/profile/avatar', [ProfileController::class, 'destroyAvatar'])->name('profile.avatar.destroy');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});


require __DIR__.'/auth.php';
