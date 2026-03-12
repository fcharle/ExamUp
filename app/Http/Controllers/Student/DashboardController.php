<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\ExamAssignment;
use App\Models\ExamAttempt;
use App\Models\LearningTip;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $student = auth()->user();

        $classrooms = $student->classrooms()->with([
            'subjects' => fn ($q) => $q->orderBy('name'),
        ])->get();

        $attempts = ExamAttempt::where('student_id', $student->id)
            ->whereNotNull('finished_at')
            ->whereNotNull('score')
            ->with(['assignment.exam.questions', 'assignment.exam.subject', 'assignment.classroom'])
            ->latest('finished_at')
            ->get();

        $subjectData = [];

        foreach ($classrooms as $classroom) {
            foreach ($classroom->subjects as $subject) {
                $sid = $subject->id;

                if (! isset($subjectData[$sid])) {
                    $teacherId = $subject->pivot->teacher_id;
                    $subjectData[$sid] = [
                        'subject'   => $subject,
                        'teacher'   => $teacherId ? \App\Models\User::find($teacherId) : null,
                        'classroom' => $classroom,
                        'attempts'  => collect(),
                        'average'   => null,
                    ];
                }

                $subjectAttempts = $attempts->filter(fn ($a) =>
                    $a->assignment->exam->subject_id === $sid
                    && $a->assignment->classroom_id === $classroom->id
                );

                $subjectData[$sid]['attempts'] = $subjectData[$sid]['attempts']
                    ->merge($subjectAttempts)
                    ->sortByDesc('finished_at')
                    ->values();
            }
        }

        foreach ($subjectData as &$data) {
            $grades = $data['attempts']->map(function ($attempt) {
                $total = $attempt->assignment->exam->questions->sum('points');
                return $total > 0 ? ($attempt->score / $total) * 20 : 0;
            });
            $data['average'] = $grades->isNotEmpty() ? round($grades->avg(), 1) : null;
        }
        unset($data);

        $totalDone     = $attempts->count();
        $totalAssigned = $classrooms->sum(fn ($c) => $c->assignments()->count());

        $classroomIds = $classrooms->pluck('id');
        $now = now();
        $attemptedIds = ExamAttempt::where('student_id', $student->id)->pluck('assignment_id');

        $upcomingAssignments = ExamAssignment::whereIn('classroom_id', $classroomIds)
            ->whereNotIn('id', $attemptedIds)
            ->with(['exam.subject', 'classroom'])
            ->where(function ($q) use ($now) {
                $q->where(function ($q) use ($now) {
                    $q->where('mode', 'deadline')
                      ->where(function ($q) use ($now) {
                          $q->where('available_from', '>', $now)
                            ->orWhere(function ($q) use ($now) {
                                $q->whereNull('available_from')
                                  ->where('deadline_at', '>', $now);
                            });
                      });
                })->orWhere(function ($q) use ($now) {
                    $q->where('mode', 'supervised')
                      ->where('starts_at', '>', $now);
                });
            })
            ->orderByRaw("COALESCE(available_from, deadline_at, starts_at)")
            ->limit(8)
            ->get();

        $pendingTips = LearningTip::where('student_id', $student->id)
            ->whereNotIn('student_status', ['done'])
            ->with('subject')
            ->orderByRaw("FIELD(priority, 'high', 'medium', 'low')")
            ->limit(5)
            ->get();

        $alerts = $this->buildAlerts($student, $classroomIds, $attemptedIds, $now);

        return view('student.dashboard', compact(
            'subjectData', 'totalDone', 'totalAssigned',
            'upcomingAssignments', 'pendingTips', 'alerts'
        ));
    }

    private function buildAlerts($student, $classroomIds, $attemptedIds, $now): array
    {
        $alerts = [];

        // 1. Examen surveillé dans < 24h
        $urgentSupervised = ExamAssignment::whereIn('classroom_id', $classroomIds)
            ->whereNotIn('id', $attemptedIds)
            ->where('mode', 'supervised')
            ->where('starts_at', '>', $now)
            ->where('starts_at', '<=', $now->copy()->addHours(24))
            ->with('exam.subject')
            ->get();

        foreach ($urgentSupervised as $a) {
            $subject = $a->exam->subject?->name ?? 'un examen';
            $heure   = $a->starts_at->format('H\hi');
            $jour    = $a->starts_at->isToday() ? "aujourd'hui" : ($a->starts_at->isTomorrow() ? 'demain' : $a->starts_at->format('d/m'));
            $alerts[] = [
                'level'   => 'urgent',
                'title'   => "Examen {$jour} à {$heure}",
                'message' => "Votre examen « {$a->exam->title} » ({$subject}) commence {$jour} à {$heure}.",
                'link'    => route('student.assignments.show', $a),
            ];
        }

        // 2. Deadline aujourd'hui (< 24h)
        $deadlineToday = ExamAssignment::whereIn('classroom_id', $classroomIds)
            ->whereNotIn('id', $attemptedIds)
            ->where('mode', 'deadline')
            ->where('deadline_at', '>', $now)
            ->where('deadline_at', '<=', $now->copy()->addHours(24))
            ->with('exam.subject')
            ->get();

        foreach ($deadlineToday as $a) {
            $subject = $a->exam->subject?->name ?? 'un examen';
            $heure   = $a->deadline_at->format('H\hi');
            $alerts[] = [
                'level'   => 'urgent',
                'title'   => "Deadline aujourd'hui à {$heure}",
                'message' => "Rendez « {$a->exam->title} » ({$subject}) avant {$heure}.",
                'link'    => route('student.assignments.show', $a),
            ];
        }

        // 3. Deadline demain (24h à 48h)
        $deadlineTomorrow = ExamAssignment::whereIn('classroom_id', $classroomIds)
            ->whereNotIn('id', $attemptedIds)
            ->where('mode', 'deadline')
            ->where('deadline_at', '>', $now->copy()->addHours(24))
            ->where('deadline_at', '<=', $now->copy()->addHours(48))
            ->with('exam.subject')
            ->get();

        foreach ($deadlineTomorrow as $a) {
            $subject = $a->exam->subject?->name ?? 'un examen';
            $heure   = $a->deadline_at->format('H\hi');
            $alerts[] = [
                'level'   => 'important',
                'title'   => 'Rappel : deadline demain',
                'message' => "Pensez à rendre « {$a->exam->title} » ({$subject}) avant demain {$heure}.",
                'link'    => route('student.assignments.show', $a),
            ];
        }

        // 4. Examens disponibles maintenant
        $available = ExamAssignment::whereIn('classroom_id', $classroomIds)
            ->whereNotIn('id', $attemptedIds)
            ->with('exam.subject')
            ->get()
            ->filter(fn ($a) => $a->isAccessibleNow());

        foreach ($available as $a) {
            $subject = $a->exam->subject?->name ?? 'un examen';
            $alerts[] = [
                'level'   => 'info',
                'title'   => 'Examen disponible',
                'message' => "« {$a->exam->title} » ({$subject}) est maintenant disponible.",
                'link'    => route('student.assignments.show', $a),
            ];
        }

        // 5. Nouveaux conseils non lus
        $unreadTips = LearningTip::where('student_id', $student->id)
            ->where('student_status', 'unread')
            ->with('subject')
            ->orderByRaw("FIELD(priority, 'high', 'medium', 'low')")
            ->limit(3)
            ->get();

        foreach ($unreadTips as $tip) {
            $subject = $tip->subject?->name ? " ({$tip->subject->name})" : '';
            $alerts[] = [
                'level'   => $tip->priority === 'high' ? 'important' : 'info',
                'title'   => 'Nouveau conseil pédagogique',
                'message' => "Votre professeur vous a partagé un conseil{$subject} : « {$tip->title} ».",
                'link'    => $tip->subject_id ? route('student.subjects.show', $tip->subject_id) : null,
            ];
        }

        return $alerts;
    }
}
