<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\Exam;
use App\Models\ExamAssignment;
use App\Models\ExamAttempt;
use App\Models\User;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $now = now();

        return view('admin.dashboard', [
            'teacherCount'     => User::where('role', 'teacher')->count(),
            'studentCount'     => User::where('role', 'student')->count(),
            'classroomCount'   => Classroom::count(),
            'examCount'        => Exam::count(),
            'publishedExams'   => Exam::where('status', 'published')->count(),
            'activeAssignments'=> ExamAssignment::where('available_from', '<=', $now)
                                    ->where(function ($q) use ($now) {
                                        $q->whereNull('deadline_at')->orWhere('deadline_at', '>=', $now);
                                    })->count(),
            'pendingUsers'     => User::whereNotNull('activation_token')->whereNull('activated_at')->count(),
            'recentUsers'      => User::where('role', '!=', 'admin')
                                    ->orderByDesc('created_at')
                                    ->limit(5)
                                    ->get(),
            'recentAttempts'   => ExamAttempt::with(['student', 'assignment.exam'])
                                    ->whereNotNull('finished_at')
                                    ->orderByDesc('finished_at')
                                    ->limit(5)
                                    ->get(),
        ]);
    }
}
