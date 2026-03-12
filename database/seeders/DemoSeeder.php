<?php

namespace Database\Seeders;

use App\Models\Answer;
use App\Models\Classroom;
use App\Models\Conversation;
use App\Models\Exam;
use App\Models\ExamAssignment;
use App\Models\ExamAttempt;
use App\Models\LearningTip;
use App\Models\Message;
use App\Models\Question;
use App\Models\StudentAnswer;
use App\Models\Subject;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        // ================================================================
        // RESET — purge de toutes les données de démonstration
        // (on conserve les comptes admin)
        // ================================================================
        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        DB::table('student_answers')->truncate();
        DB::table('exam_attempt_events')->truncate();
        DB::table('exam_attempts')->truncate();
        DB::table('exam_assignments')->truncate();
        DB::table('exam_questions')->truncate();
        DB::table('answers')->truncate();
        DB::table('questions')->truncate();
        DB::table('exams')->truncate();
        DB::table('classroom_subjects')->truncate();
        DB::table('classroom_teachers')->truncate();
        DB::table('class_students')->truncate();
        DB::table('classrooms')->truncate();
        DB::table('learning_tips')->truncate();
        DB::table('user_notifications')->truncate();
        DB::table('messages')->truncate();
        DB::table('conversation_participants')->truncate();
        DB::table('conversations')->truncate();
        DB::table('subjects')->truncate();

        User::where('role', '!=', 'admin')->forceDelete();

        DB::statement('SET FOREIGN_KEY_CHECKS=1');

        // ================================================================
        // MATIÈRES — variées, pas uniquement informatique
        // ================================================================
        $subjectData = [
            'Mathématiques'       => '#6366f1',
            'Français'            => '#ec4899',
            'Histoire-Géographie' => '#f59e0b',
            'Anglais'             => '#06b6d4',
            'Physique-Chimie'     => '#14b8a6',
            'SVT'                 => '#22c55e',
            'Informatique'        => '#3b82f6',
            'Algorithmique'       => '#ef4444',
            'Développement Web'   => '#10b981',
            'Philosophie'         => '#8b5cf6',
        ];

        $S = [];
        foreach ($subjectData as $name => $color) {
            $S[$name] = Subject::create(['name' => $name, 'color' => $color]);
        }

        // ================================================================
        // PROFESSEURS
        // ================================================================
        $teacherData = [
            ['name' => 'Sophie Marchand',  'email' => 'sophie@examup.local',  'subjects' => ['Mathématiques', 'Physique-Chimie']],
            ['name' => 'Marc Lefebvre',    'email' => 'marc@examup.local',    'subjects' => ['Français', 'Philosophie', 'Histoire-Géographie']],
            ['name' => 'Isabelle Petit',   'email' => 'isabelle@examup.local','subjects' => ['Anglais']],
            ['name' => 'Thomas Girard',    'email' => 'thomas@examup.local',  'subjects' => ['SVT', 'Physique-Chimie']],
            ['name' => 'Alice Martin',     'email' => 'alice@examup.local',   'subjects' => ['Informatique', 'Algorithmique']],
            ['name' => 'Bob Dupont',       'email' => 'bob@examup.local',     'subjects' => ['Développement Web', 'Informatique']],
        ];

        $T = [];
        foreach ($teacherData as $t) {
            $T[$t['email']] = User::create([
                'name'         => $t['name'],
                'email'        => $t['email'],
                'password'     => Hash::make('password'),
                'role'         => 'teacher',
                'activated_at' => now(),
            ]);
        }

        $sophie   = $T['sophie@examup.local'];
        $marc     = $T['marc@examup.local'];
        $isabelle = $T['isabelle@examup.local'];
        $thomas   = $T['thomas@examup.local'];
        $alice    = $T['alice@examup.local'];
        $bob      = $T['bob@examup.local'];

        // ================================================================
        // ÉTUDIANTS
        // ================================================================
        $studentData = [
            // Terminale S
            ['name' => 'Emma Rousseau',  'email' => 'emma@examup.local'],
            ['name' => 'Lucas Bernard',  'email' => 'lucas@examup.local'],
            ['name' => 'Chloé Petit',    'email' => 'chloe@examup.local'],
            ['name' => 'Nathan Leroy',   'email' => 'nathan@examup.local'],
            ['name' => 'Inès Moreau',    'email' => 'ines@examup.local'],
            ['name' => 'Hugo Simon',     'email' => 'hugo@examup.local'],
            // Seconde B
            ['name' => 'Léa Laurent',    'email' => 'lea@examup.local'],
            ['name' => 'Tom Michel',     'email' => 'tom@examup.local'],
            ['name' => 'Yasmine Dubois', 'email' => 'yasmine@examup.local'],
            ['name' => 'Axel Girard',    'email' => 'axel@examup.local'],
            ['name' => 'Camille Bonnet', 'email' => 'camille@examup.local'],
            ['name' => 'Théo Chevalier','email' => 'theo@examup.local'],
            // BTS SIO 1
            ['name' => 'Manon Leblanc',  'email' => 'manon@examup.local'],
            ['name' => 'Romain Garnier', 'email' => 'romain@examup.local'],
            ['name' => 'Zoé Faure',      'email' => 'zoe@examup.local'],
            ['name' => 'Antoine Perrin', 'email' => 'antoine@examup.local'],
            ['name' => 'Julie Morin',    'email' => 'julie@examup.local'],
            // BTS SIO 2 (archivée)
            ['name' => 'Kylian Lemaire', 'email' => 'kylian@examup.local'],
            ['name' => 'Sarah Dupuis',   'email' => 'sarah@examup.local'],
            ['name' => 'Florian Renard', 'email' => 'florian@examup.local'],
        ];

        $E = [];
        foreach ($studentData as $s) {
            $E[$s['email']] = User::create([
                'name'         => $s['name'],
                'email'        => $s['email'],
                'password'     => Hash::make('password'),
                'role'         => 'student',
                'activated_at' => now(),
            ]);
        }

        // ================================================================
        // CLASSES
        // ================================================================
        $termS = Classroom::create([
            'name'        => 'Terminale S',
            'teacher_id'  => $sophie->id,
            'school_year' => '2025-2026',
            'starts_at'   => '2025-09-01',
            'ends_at'     => '2026-06-30',
        ]);

        $secondeB = Classroom::create([
            'name'        => 'Seconde B',
            'teacher_id'  => $marc->id,
            'school_year' => '2025-2026',
            'starts_at'   => '2025-09-01',
            'ends_at'     => '2026-06-30',
        ]);

        $bts1 = Classroom::create([
            'name'        => 'BTS SIO 1',
            'teacher_id'  => $alice->id,
            'school_year' => '2025-2026',
            'starts_at'   => '2025-09-01',
            'ends_at'     => '2026-06-30',
        ]);

        // Classe archivée — promotion précédente
        $bts2arch = Classroom::create([
            'name'        => 'BTS SIO 2 (promo 2024)',
            'teacher_id'  => $bob->id,
            'school_year' => '2024-2025',
            'starts_at'   => '2024-09-01',
            'ends_at'     => '2025-06-30',
        ]);

        // Profs dans les classes
        $termS->teachers()->syncWithoutDetaching([$sophie->id, $marc->id, $isabelle->id, $thomas->id]);
        $secondeB->teachers()->syncWithoutDetaching([$marc->id, $isabelle->id, $thomas->id, $sophie->id]);
        $bts1->teachers()->syncWithoutDetaching([$alice->id, $bob->id, $sophie->id, $isabelle->id]);
        $bts2arch->teachers()->syncWithoutDetaching([$alice->id, $bob->id]);

        // Étudiants dans les classes
        $termSEmails    = ['emma@examup.local','lucas@examup.local','chloe@examup.local','nathan@examup.local','ines@examup.local','hugo@examup.local'];
        $secondeBEmails = ['lea@examup.local','tom@examup.local','yasmine@examup.local','axel@examup.local','camille@examup.local','theo@examup.local'];
        $bts1Emails     = ['manon@examup.local','romain@examup.local','zoe@examup.local','antoine@examup.local','julie@examup.local'];
        $bts2Emails     = ['kylian@examup.local','sarah@examup.local','florian@examup.local'];

        $termS->students()->syncWithoutDetaching(collect($termSEmails)->map(fn ($e) => $E[$e]->id));
        $secondeB->students()->syncWithoutDetaching(collect($secondeBEmails)->map(fn ($e) => $E[$e]->id));
        $bts1->students()->syncWithoutDetaching(collect($bts1Emails)->map(fn ($e) => $E[$e]->id));
        $bts2arch->students()->syncWithoutDetaching(collect($bts2Emails)->map(fn ($e) => $E[$e]->id));

        // Matières par classe
        $termS->subjects()->syncWithoutDetaching([
            $S['Mathématiques']->id       => ['teacher_id' => $sophie->id],
            $S['Français']->id            => ['teacher_id' => $marc->id],
            $S['Histoire-Géographie']->id => ['teacher_id' => $marc->id],
            $S['Anglais']->id             => ['teacher_id' => $isabelle->id],
            $S['Physique-Chimie']->id     => ['teacher_id' => $sophie->id],
            $S['SVT']->id                 => ['teacher_id' => $thomas->id],
            $S['Philosophie']->id         => ['teacher_id' => $marc->id],
        ]);
        $secondeB->subjects()->syncWithoutDetaching([
            $S['Mathématiques']->id       => ['teacher_id' => $sophie->id],
            $S['Français']->id            => ['teacher_id' => $marc->id],
            $S['Histoire-Géographie']->id => ['teacher_id' => $marc->id],
            $S['Anglais']->id             => ['teacher_id' => $isabelle->id],
            $S['Physique-Chimie']->id     => ['teacher_id' => $thomas->id],
            $S['SVT']->id                 => ['teacher_id' => $thomas->id],
        ]);
        $bts1->subjects()->syncWithoutDetaching([
            $S['Informatique']->id      => ['teacher_id' => $alice->id],
            $S['Algorithmique']->id     => ['teacher_id' => $alice->id],
            $S['Développement Web']->id => ['teacher_id' => $bob->id],
            $S['Mathématiques']->id     => ['teacher_id' => $sophie->id],
            $S['Anglais']->id           => ['teacher_id' => $isabelle->id],
        ]);
        $bts2arch->subjects()->syncWithoutDetaching([
            $S['Informatique']->id      => ['teacher_id' => $alice->id],
            $S['Développement Web']->id => ['teacher_id' => $bob->id],
        ]);

        // ================================================================
        // EXAMEN 1 — Mathématiques : Fonctions & Dérivées (Terminale S)
        // État : terminé, 6 copies corrigées et publiées
        // ================================================================
        $examMaths = Exam::create([
            'title'       => 'Fonctions et dérivées',
            'description' => 'Dérivation, étude de variations, extrema et tangentes.',
            'duration'    => 60,
            'status'      => 'published',
            'teacher_id'  => $sophie->id,
            'subject_id'  => $S['Mathématiques']->id,
        ]);

        $mq1 = $this->q($sophie->id, 'Dérivée d\'un produit', "Quelle est la dérivée de f(x) = (2x + 1)(x² − 3) ?", 'qcm', 3, 'medium', 'Dérivation');
        $ma1a = Answer::create(['question_id' => $mq1->id, 'answer_text' => '6x² + 2x − 6',  'is_correct' => true]);
        $ma1b = Answer::create(['question_id' => $mq1->id, 'answer_text' => '2(x² − 3)',      'is_correct' => false]);
        $ma1c = Answer::create(['question_id' => $mq1->id, 'answer_text' => '(2x+1)(2x)',     'is_correct' => false]);
               Answer::create(['question_id' => $mq1->id, 'answer_text' => '2x³ + x² − 6x', 'is_correct' => false]);

        $mq2 = $this->q($sophie->id, 'Signe de la dérivée', "Si f'(x) > 0 sur un intervalle, que peut-on dire de f sur cet intervalle ?", 'qcm', 2, 'easy', 'Dérivation');
        $ma2a = Answer::create(['question_id' => $mq2->id, 'answer_text' => 'f est décroissante',  'is_correct' => false]);
        $ma2b = Answer::create(['question_id' => $mq2->id, 'answer_text' => 'f est croissante',    'is_correct' => true]);
        $ma2c = Answer::create(['question_id' => $mq2->id, 'answer_text' => 'f admet un minimum',  'is_correct' => false]);
               Answer::create(['question_id' => $mq2->id, 'answer_text' => 'f est nulle',          'is_correct' => false]);

        $mq3 = $this->q($sophie->id, 'Étude de fonction', "Soit f(x) = x³ − 3x² + 2. Déterminez les variations de f et ses extrema locaux.", 'text', 5, 'hard', 'Dérivation');

        $mq4 = $this->q($sophie->id, 'Équation de tangente', "Calculez l'équation de la tangente à la courbe de f(x) = x² − 2x + 1 au point d'abscisse x = 2.", 'text', 4, 'medium', 'Dérivation');

        $examMaths->questions()->syncWithoutDetaching([$mq1->id, $mq2->id, $mq3->id, $mq4->id]);

        $assignMaths = ExamAssignment::create([
            'exam_id'        => $examMaths->id,
            'classroom_id'   => $termS->id,
            'mode'           => 'deadline',
            'available_from' => now()->subDays(12),
            'deadline_at'    => now()->subDays(5),
        ]);

        $baseM = now()->subDays(8);

        $this->makeGradedAttempt($assignMaths, $E['emma@examup.local'],
            [$mq1->id, $mq2->id, $mq3->id, $mq4->id], [
                $mq1->id => [(string)$ma1a->id, 3, "Exact, bravo !"],
                $mq2->id => [(string)$ma2b->id, 2, "Correct."],
                $mq3->id => ["f'(x) = 3x² - 6x = 3x(x-2). f'(x) < 0 sur ]0;2[ donc f décroissante. Maximum en x=0 : f(0)=2. Minimum en x=2 : f(2)=-2.", 5, "Parfait, développement complet."],
                $mq4->id => ["f'(x) = 2x - 2. f'(2) = 2. f(2) = 1. Tangente : y = 2(x-2) + 1 = 2x - 3.", 4, "Très bien."],
            ], $baseM->copy()->addHours(8), 14);

        $this->makeGradedAttempt($assignMaths, $E['lucas@examup.local'],
            [$mq1->id, $mq2->id, $mq3->id, $mq4->id], [
                $mq1->id => [(string)$ma1b->id, 0, "Non, il faut appliquer la règle du produit : (uv)' = u'v + uv'."],
                $mq2->id => [(string)$ma2b->id, 2, "Correct."],
                $mq3->id => ["La dérivée est 3x² - 6x. Elle s'annule en 0 et 2. Je ne suis pas sûr pour les signes.", 2, "Bonne idée mais développement incomplet. Le signe de f' sur chaque intervalle est à préciser."],
                $mq4->id => ["f'(2) = 2. La tangente est y = 2x - 3.", 4, "Bien."],
            ], $baseM->copy()->addHours(9), 8);

        $this->makeGradedAttempt($assignMaths, $E['chloe@examup.local'],
            [$mq1->id, $mq2->id, $mq3->id, $mq4->id], [
                $mq1->id => [(string)$ma1a->id, 3, "Exact."],
                $mq2->id => [(string)$ma2b->id, 2, "Correct."],
                $mq3->id => ["f'(x) = 3x²-6x. Racines : 0 et 2. Tableau de signe + variations. Min = -2, Max = 2.", 5, "Excellent, tableau de variations bien construit."],
                $mq4->id => ["Tangente en x=2 : f'(2)=2, f(2)=1. y = 2x-3.", 4, "Très bien."],
            ], $baseM->copy()->addHours(10), 14);

        $this->makeGradedAttempt($assignMaths, $E['nathan@examup.local'],
            [$mq1->id, $mq2->id, $mq3->id, $mq4->id], [
                $mq1->id => [(string)$ma1c->id, 0, "Non. Appliquer la formule (uv)' = u'v + uv'."],
                $mq2->id => [(string)$ma2a->id, 0, "Attention, c'est le contraire : f'>0 signifie croissance."],
                $mq3->id => ["Je n'ai pas eu le temps de terminer.", 1, "Effort insuffisant. Revoir le cours sur les tableaux de variations."],
                $mq4->id => ["f'(x) = 2x-2 donc f'(2) = 2. Tangente : y = 2x.", 2, "L'expression de la tangente est incomplète — il manque f(2) dans le calcul."],
            ], $baseM->copy()->addHours(11), 3);

        $this->makeGradedAttempt($assignMaths, $E['ines@examup.local'],
            [$mq1->id, $mq2->id, $mq3->id, $mq4->id], [
                $mq1->id => [(string)$ma1a->id, 3, "Exact."],
                $mq2->id => [(string)$ma2b->id, 2, "Correct."],
                $mq3->id => ["f'(x) = 3x(x-2). Positif hors [0,2], négatif sur ]0;2[. Max en 0 : f(0)=2. Min en 2 : f(2)=-2.", 4, "Bon, manque la confirmation que ce sont bien des extrema locaux (signe de f' qui change)."],
                $mq4->id => ["y = 2x - 3.", 4, "Très bien."],
            ], $baseM->copy()->addHours(12), 13);

        $this->makeGradedAttempt($assignMaths, $E['hugo@examup.local'],
            [$mq1->id, $mq2->id, $mq3->id, $mq4->id], [
                $mq1->id => [(string)$ma1a->id, 3, "Exact."],
                $mq2->id => [(string)$ma2c->id, 0, "Non. f'>0 signifie croissance, pas un extremum."],
                $mq3->id => ["f'(x) = 3x²-6x. Décroissante sur [0,2], croissante ailleurs.", 3, "Oublié de calculer les valeurs f(0) et f(2)."],
                $mq4->id => ["y = 2x - 3.", 4, "Bien."],
            ], $baseM->copy()->addHours(13), 10);

        // ================================================================
        // EXAMEN 2 — Français : Analyse littéraire (Terminale S, Marc)
        // État : terminé, copies soumises à corriger
        // ================================================================
        $examFr = Exam::create([
            'title'       => 'Analyse de texte — Voltaire, Candide',
            'description' => 'Étude d\'un extrait de Candide. Analyse stylistique et argumentation.',
            'duration'    => 90,
            'status'      => 'published',
            'teacher_id'  => $marc->id,
            'subject_id'  => $S['Français']->id,
        ]);

        $fq1 = $this->q($marc->id, 'Figure de style', "Quel procédé stylistique Voltaire utilise-t-il principalement dans Candide pour critiquer la société de son temps ?", 'qcm', 2, 'medium', 'Littérature');
        $fa1a = Answer::create(['question_id' => $fq1->id, 'answer_text' => 'La métaphore filée',    'is_correct' => false]);
        $fa1b = Answer::create(['question_id' => $fq1->id, 'answer_text' => "L'ironie et la satire", 'is_correct' => true]);
               Answer::create(['question_id' => $fq1->id, 'answer_text' => 'La personnification',   'is_correct' => false]);
               Answer::create(['question_id' => $fq1->id, 'answer_text' => "L'anaphore",            'is_correct' => false]);

        $fq2 = $this->q($marc->id, 'Analyse d\'extrait', "Analysez le passage suivant : «\u{00A0}Tout est au mieux dans le meilleur des mondes possibles.\u{00A0}» Identifiez le registre, les figures de style et la thèse de Voltaire.", 'text', 6, 'hard', 'Littérature');

        $fq3 = $this->q($marc->id, 'Contexte historique', "Dans quel contexte intellectuel Voltaire écrit-il Candide (1759) ? Quelles idées des Lumières défend-il ?", 'text', 4, 'medium', 'Littérature');

        $fq4 = $this->q($marc->id, 'Vocabulaire', "Que désigne l'«\u{00A0}optimisme philosophique\u{00A0}» dans le conte ?", 'qcm', 2, 'easy', 'Littérature');
               Answer::create(['question_id' => $fq4->id, 'answer_text' => 'Croire que tout va toujours bien dans notre monde',    'is_correct' => false]);
        $fa4b = Answer::create(['question_id' => $fq4->id, 'answer_text' => 'Thèse leibnizienne : ce monde est le meilleur possible', 'is_correct' => true]);
               Answer::create(['question_id' => $fq4->id, 'answer_text' => 'Attitude positive face à la vie',                       'is_correct' => false]);
               Answer::create(['question_id' => $fq4->id, 'answer_text' => 'Croire en le progrès scientifique',                     'is_correct' => false]);

        $examFr->questions()->syncWithoutDetaching([$fq1->id, $fq2->id, $fq3->id, $fq4->id]);

        $assignFr = ExamAssignment::create([
            'exam_id'        => $examFr->id,
            'classroom_id'   => $termS->id,
            'mode'           => 'deadline',
            'available_from' => now()->subDays(6),
            'deadline_at'    => now()->subDays(2),
        ]);

        $baseFr = now()->subDays(3);
        $this->makeAttempt($assignFr, $E['emma@examup.local'],
            [$fq1->id, $fq2->id, $fq3->id, $fq4->id], [
                $fq1->id => [(string)$fa1b->id, 2],
                $fq2->id => ["Voltaire utilise l'ironie en faisant dire à Pangloss que «tout est au mieux» alors que les personnages enchaînent les catastrophes. Le registre est satirique. Voltaire retourne la thèse de Leibniz contre elle-même.", null],
                $fq3->id => ["Voltaire écrit dans le contexte des Lumières, après le séisme de Lisbonne (1755). Il défend la raison critique, la tolérance et s'oppose à l'optimisme naïf de Leibniz.", null],
                $fq4->id => [(string)$fa4b->id, 2],
            ], $baseFr->copy()->addHours(8), 4);

        $this->makeAttempt($assignFr, $E['lucas@examup.local'],
            [$fq1->id, $fq2->id, $fq3->id, $fq4->id], [
                $fq1->id => [(string)$fa1b->id, 2],
                $fq2->id => ["C'est ironique. Pangloss dit que tout va bien alors que non.", null],
                $fq3->id => ["C'est au 18e siècle. Les Lumières. Voltaire est contre Leibniz.", null],
                $fq4->id => [(string)$fa1a->id, null],
            ], $baseFr->copy()->addHours(10), 2);

        $this->makeAttempt($assignFr, $E['chloe@examup.local'],
            [$fq1->id, $fq2->id, $fq3->id, $fq4->id], [
                $fq1->id => [(string)$fa1b->id, 2],
                $fq2->id => ["L'ironie voltairienne crée un décalage entre le discours optimiste de Pangloss et la réalité catastrophique vécue par les personnages. Registre satirique. Voltaire critique l'aveuglement dogmatique.", null],
                $fq3->id => ["Candide paraît en 1759, après le séisme de Lisbonne. Voltaire, figure des Lumières, rejette l'optimisme leibnizien et appelle à la raison, la tolérance et l'action concrète (« il faut cultiver notre jardin »).", null],
                $fq4->id => [(string)$fa4b->id, 2],
            ], $baseFr->copy()->addHours(9), 4);

        $this->makeAttempt($assignFr, $E['nathan@examup.local'],
            [$fq1->id, $fq2->id, $fq3->id, $fq4->id], [
                $fq1->id => [(string)$fa1a->id, null],
                $fq2->id => ["Je ne connais pas bien ce texte.", null],
                $fq3->id => ["Voltaire est un philosophe du 18e siècle.", null],
                $fq4->id => [(string)$fa1a->id, null],
            ], $baseFr->copy()->addHours(11), 0);

        // ================================================================
        // EXAMEN 3 — Anglais : Reading Comprehension (Seconde B)
        // État : disponible, deadline dans 3 jours
        // ================================================================
        $examEn = Exam::create([
            'title'       => 'Reading Comprehension — Environment',
            'description' => 'A text about climate change and sustainable development.',
            'duration'    => 45,
            'status'      => 'published',
            'teacher_id'  => $isabelle->id,
            'subject_id'  => $S['Anglais']->id,
        ]);

        $eq1 = $this->q($isabelle->id, 'True / False', "Scientists agree that the main driver of recent climate change is natural volcanic activity. True or False ?", 'qcm', 2, 'easy', 'Reading');
        Answer::create(['question_id' => $eq1->id, 'answer_text' => 'True',  'is_correct' => false]);
        Answer::create(['question_id' => $eq1->id, 'answer_text' => 'False', 'is_correct' => true]);

        $eq2 = $this->q($isabelle->id, 'Vocabulary', "Find a synonym for «sustainable» in the context of environmental protection.", 'qcm', 2, 'easy', 'Vocabulary');
        Answer::create(['question_id' => $eq2->id, 'answer_text' => 'Temporary',    'is_correct' => false]);
        Answer::create(['question_id' => $eq2->id, 'answer_text' => 'Long-lasting', 'is_correct' => true]);
        Answer::create(['question_id' => $eq2->id, 'answer_text' => 'Expensive',    'is_correct' => false]);
        Answer::create(['question_id' => $eq2->id, 'answer_text' => 'Profitable',   'is_correct' => false]);

        $eq3 = $this->q($isabelle->id, 'Written expression', "In 5 to 8 sentences, explain what actions young people can take to fight climate change. Use examples and your own ideas.", 'text', 6, 'medium', 'Expression écrite');

        $examEn->questions()->syncWithoutDetaching([$eq1->id, $eq2->id, $eq3->id]);

        ExamAssignment::create([
            'exam_id'        => $examEn->id,
            'classroom_id'   => $secondeB->id,
            'mode'           => 'deadline',
            'available_from' => now()->subDay(),
            'deadline_at'    => now()->addDays(3),
        ]);

        // ================================================================
        // EXAMEN 4 — Histoire-Géo : La Première Guerre Mondiale (Seconde B)
        // État : surveillé dans 4 jours
        // ================================================================
        $examHist = Exam::create([
            'title'       => 'La Première Guerre Mondiale (1914-1918)',
            'description' => 'Causes, déroulement, bilan humain et traités de paix.',
            'duration'    => 60,
            'status'      => 'published',
            'teacher_id'  => $marc->id,
            'subject_id'  => $S['Histoire-Géographie']->id,
        ]);

        $hq1 = $this->q($marc->id, 'Déclenchement', "En quelle année a débuté la Première Guerre Mondiale ?", 'qcm', 1, 'easy', 'Chronologie');
        Answer::create(['question_id' => $hq1->id, 'answer_text' => '1912', 'is_correct' => false]);
        Answer::create(['question_id' => $hq1->id, 'answer_text' => '1914', 'is_correct' => true]);
        Answer::create(['question_id' => $hq1->id, 'answer_text' => '1916', 'is_correct' => false]);
        Answer::create(['question_id' => $hq1->id, 'answer_text' => '1918', 'is_correct' => false]);

        $hq2 = $this->q($marc->id, 'Traité de paix', "Quel traité a officiellement mis fin à la Première Guerre Mondiale en 1919 ?", 'qcm', 2, 'easy', 'Chronologie');
        Answer::create(['question_id' => $hq2->id, 'answer_text' => 'Traité de Rome',       'is_correct' => false]);
        Answer::create(['question_id' => $hq2->id, 'answer_text' => 'Traité de Versailles', 'is_correct' => true]);
        Answer::create(['question_id' => $hq2->id, 'answer_text' => 'Traité de Paris',      'is_correct' => false]);
        Answer::create(['question_id' => $hq2->id, 'answer_text' => 'Traité de Genève',     'is_correct' => false]);

        $hq3 = $this->q($marc->id, 'Causes', "Expliquez les principales causes de la Première Guerre Mondiale en distinguant causes profondes et élément déclencheur.", 'text', 5, 'hard', 'Analyse');

        $hq4 = $this->q($marc->id, 'Bilan humain', "Quel est approximativement le nombre de morts militaires de la Première Guerre Mondiale ?", 'qcm', 2, 'medium', 'Bilan');
        Answer::create(['question_id' => $hq4->id, 'answer_text' => 'Environ 500 000',   'is_correct' => false]);
        Answer::create(['question_id' => $hq4->id, 'answer_text' => 'Environ 5 millions', 'is_correct' => false]);
        Answer::create(['question_id' => $hq4->id, 'answer_text' => 'Environ 10 millions','is_correct' => true]);
        Answer::create(['question_id' => $hq4->id, 'answer_text' => 'Environ 50 millions','is_correct' => false]);

        $examHist->questions()->syncWithoutDetaching([$hq1->id, $hq2->id, $hq3->id, $hq4->id]);

        ExamAssignment::create([
            'exam_id'           => $examHist->id,
            'classroom_id'      => $secondeB->id,
            'mode'              => 'supervised',
            'starts_at'         => now()->addDays(4)->setTime(10, 0),
            'ends_at'           => now()->addDays(4)->setTime(11, 0),
            'duration_override' => 60,
        ]);

        // ================================================================
        // EXAMEN 5 — SVT : La cellule eucaryote (Terminale S, Thomas)
        // État : disponible, deadline dans 2 jours
        // ================================================================
        $examSvt = Exam::create([
            'title'       => 'La cellule eucaryote',
            'description' => 'Structure, organites, membrane et division cellulaire.',
            'duration'    => 50,
            'status'      => 'published',
            'teacher_id'  => $thomas->id,
            'subject_id'  => $S['SVT']->id,
        ]);

        $svq1 = $this->q($thomas->id, 'Organites', "Quel organite est responsable de la synthèse des protéines ?", 'qcm', 2, 'easy', 'Structure cellulaire');
        Answer::create(['question_id' => $svq1->id, 'answer_text' => 'Mitochondrie',      'is_correct' => false]);
        Answer::create(['question_id' => $svq1->id, 'answer_text' => 'Ribosome',          'is_correct' => true]);
        Answer::create(['question_id' => $svq1->id, 'answer_text' => 'Noyau',             'is_correct' => false]);
        Answer::create(['question_id' => $svq1->id, 'answer_text' => 'Appareil de Golgi', 'is_correct' => false]);

        $svq2 = $this->q($thomas->id, 'Mitose', "Citez et expliquez brièvement les 4 phases de la mitose dans l'ordre.", 'text', 4, 'medium', 'Division cellulaire');

        $svq3 = $this->q($thomas->id, 'Rôle de l\'ADN', "Quel est le rôle de l'ADN dans la cellule ? Où se trouve-t-il principalement dans une cellule eucaryote ?", 'text', 4, 'medium', 'Génétique');

        $examSvt->questions()->syncWithoutDetaching([$svq1->id, $svq2->id, $svq3->id]);

        ExamAssignment::create([
            'exam_id'        => $examSvt->id,
            'classroom_id'   => $termS->id,
            'mode'           => 'deadline',
            'available_from' => now()->subDays(2),
            'deadline_at'    => now()->addDays(2),
        ]);

        // ================================================================
        // EXAMEN 6 — Informatique : POO avec PHP (BTS SIO 1, Alice)
        // État : deadline dans 5h — quelques copies déjà soumises
        // ================================================================
        $examPHP = Exam::create([
            'title'       => 'Programmation Orientée Objet — PHP 8',
            'description' => 'Classes, héritage, interfaces, traits et typage strict.',
            'duration'    => 75,
            'status'      => 'published',
            'teacher_id'  => $alice->id,
            'subject_id'  => $S['Informatique']->id,
        ]);

        $pq1 = $this->q($alice->id, 'Constructeur PHP', "En PHP, quel est le nom de la méthode constructeur d'une classe ?", 'qcm', 2, 'easy', 'POO');
        $pa1a = Answer::create(['question_id' => $pq1->id, 'answer_text' => '__new()',       'is_correct' => false]);
        $pa1b = Answer::create(['question_id' => $pq1->id, 'answer_text' => '__construct()', 'is_correct' => true]);
               Answer::create(['question_id' => $pq1->id, 'answer_text' => '__init()',      'is_correct' => false]);
               Answer::create(['question_id' => $pq1->id, 'answer_text' => '__create()',    'is_correct' => false]);

        $pq2 = $this->q($alice->id, 'Abstract vs Interface', "Quelle différence y a-t-il entre une abstract class et une interface en PHP ?", 'qcm', 3, 'medium', 'POO');
               Answer::create(['question_id' => $pq2->id, 'answer_text' => "Aucune, ce sont des synonymes",                                                              'is_correct' => false]);
        $pa2b = Answer::create(['question_id' => $pq2->id, 'answer_text' => "abstract class peut avoir des méthodes concrètes et des attributs ; interface uniquement des signatures", 'is_correct' => true]);
               Answer::create(['question_id' => $pq2->id, 'answer_text' => "abstract class ne peut pas être étendue, interface si",                                      'is_correct' => false]);
               Answer::create(['question_id' => $pq2->id, 'answer_text' => "interface peut avoir des attributs, abstract class non",                                     'is_correct' => false]);

        $pq3 = $this->q($alice->id, 'Classe PHP complète', "Écrivez une classe PHP Vehicule avec : attribut \$marque (privé), méthode getMarque(), et une sous-classe Voiture qui ajoute \$nbPortes.", 'code', 6, 'hard', 'POO', 'php', "<?php\n\nclass Vehicule {\n    // Votre code ici\n}\n\nclass Voiture extends Vehicule {\n    // Votre code ici\n}\n");

        $pq4 = $this->q($alice->id, 'Encapsulation', "Expliquez le principe d'encapsulation en POO et son intérêt.", 'text', 3, 'medium', 'POO');

        $examPHP->questions()->syncWithoutDetaching([$pq1->id, $pq2->id, $pq3->id, $pq4->id]);

        $assignPHP = ExamAssignment::create([
            'exam_id'        => $examPHP->id,
            'classroom_id'   => $bts1->id,
            'mode'           => 'deadline',
            'available_from' => now()->subDays(5),
            'deadline_at'    => now()->addHours(5),
        ]);

        $baseP = now()->subDays(2);
        $this->makeAttempt($assignPHP, $E['manon@examup.local'],
            [$pq1->id, $pq2->id, $pq3->id, $pq4->id], [
                $pq1->id => [(string)$pa1b->id, 2],
                $pq2->id => [(string)$pa2b->id, 3],
                $pq3->id => ["<?php\nclass Vehicule {\n    private string \$marque;\n    public function __construct(string \$marque) { \$this->marque = \$marque; }\n    public function getMarque(): string { return \$this->marque; }\n}\nclass Voiture extends Vehicule {\n    private int \$nbPortes;\n    public function __construct(string \$marque, int \$nbPortes) {\n        parent::__construct(\$marque);\n        \$this->nbPortes = \$nbPortes;\n    }\n}", null],
                $pq4->id => ["L'encapsulation masque les attributs d'une classe et n'expose que ce qui est nécessaire via des méthodes. Cela protège l'intégrité des données.", null],
            ], $baseP->copy()->addHours(9), 5);

        $this->makeAttempt($assignPHP, $E['romain@examup.local'],
            [$pq1->id, $pq2->id, $pq3->id, $pq4->id], [
                $pq1->id => [(string)$pa1a->id, null],
                $pq2->id => [(string)$pa2b->id, 3],
                $pq3->id => ["class Vehicule { public \$marque; }\nclass Voiture extends Vehicule { public \$nbPortes; }", null],
                $pq4->id => ["L'encapsulation c'est mettre des private sur les attributs.", null],
            ], $baseP->copy()->addHours(10), 3);

        // ================================================================
        // EXAMEN 7 — Algorithmique (BTS SIO 1, Alice) — brouillon
        // ================================================================
        $examAlgo = Exam::create([
            'title'       => 'Tris & Complexité algorithmique',
            'description' => 'Tri à bulles, tri fusion, récursivité et notation grand O.',
            'duration'    => 60,
            'status'      => 'draft',
            'teacher_id'  => $alice->id,
            'subject_id'  => $S['Algorithmique']->id,
        ]);

        $aq1 = $this->q($alice->id, 'Complexité tri bulle', "Quelle est la complexité du tri à bulles dans le pire cas ?", 'qcm', 2, 'medium', 'Complexité');
        Answer::create(['question_id' => $aq1->id, 'answer_text' => 'O(n)',       'is_correct' => false]);
        Answer::create(['question_id' => $aq1->id, 'answer_text' => 'O(n log n)', 'is_correct' => false]);
        Answer::create(['question_id' => $aq1->id, 'answer_text' => 'O(n²)',      'is_correct' => true]);
        Answer::create(['question_id' => $aq1->id, 'answer_text' => 'O(log n)',   'is_correct' => false]);

        $aq2 = $this->q($alice->id, 'Récursivité', "Implémentez en Python la fonction factorielle de manière récursive.", 'code', 4, 'easy', 'Récursivité', 'python', "def factorielle(n):\n    # cas de base + appel récursif\n    pass");

        $examAlgo->questions()->syncWithoutDetaching([$aq1->id, $aq2->id]);

        // ================================================================
        // EXAMEN 8 — Développement Web (BTS SIO 1, Bob)
        // État : disponible, deadline dans 6 jours
        // ================================================================
        $examWeb = Exam::create([
            'title'       => 'HTML5 & CSS3 — Fondamentaux',
            'description' => 'Sémantique HTML5, Flexbox, Grid et media queries.',
            'duration'    => 50,
            'status'      => 'published',
            'teacher_id'  => $bob->id,
            'subject_id'  => $S['Développement Web']->id,
        ]);

        $wq1 = $this->q($bob->id, 'Flexbox', "Quelle propriété CSS permet de centrer les éléments sur l'axe principal en Flexbox ?", 'qcm', 2, 'easy', 'CSS');
        Answer::create(['question_id' => $wq1->id, 'answer_text' => 'align-items',     'is_correct' => false]);
        Answer::create(['question_id' => $wq1->id, 'answer_text' => 'justify-content', 'is_correct' => true]);
        Answer::create(['question_id' => $wq1->id, 'answer_text' => 'flex-direction',  'is_correct' => false]);
        Answer::create(['question_id' => $wq1->id, 'answer_text' => 'place-items',     'is_correct' => false]);

        $wq2 = $this->q($bob->id, 'Sémantique HTML5', "Quelle balise représente le contenu principal d'une page en HTML5 ?", 'qcm', 2, 'easy', 'HTML');
        Answer::create(['question_id' => $wq2->id, 'answer_text' => '<div id="main">', 'is_correct' => false]);
        Answer::create(['question_id' => $wq2->id, 'answer_text' => '<main>',          'is_correct' => true]);
        Answer::create(['question_id' => $wq2->id, 'answer_text' => '<content>',       'is_correct' => false]);
        Answer::create(['question_id' => $wq2->id, 'answer_text' => '<section>',       'is_correct' => false]);

        $wq3 = $this->q($bob->id, 'Grid responsive', "Écrivez le CSS pour afficher 3 colonnes sur desktop (> 768px) et 1 colonne sur mobile avec CSS Grid.", 'code', 4, 'medium', 'CSS', null, "/* Votre CSS */\n.container {\n\n}\n\n@media (max-width: 768px) {\n  .container {\n\n  }\n}");

        $wq4 = $this->q($bob->id, 'Box model', "Expliquez le modèle de boîte CSS et l'impact de box-sizing: border-box.", 'text', 4, 'medium', 'CSS');

        $examWeb->questions()->syncWithoutDetaching([$wq1->id, $wq2->id, $wq3->id, $wq4->id]);

        ExamAssignment::create([
            'exam_id'        => $examWeb->id,
            'classroom_id'   => $bts1->id,
            'mode'           => 'deadline',
            'available_from' => now()->subDay(),
            'deadline_at'    => now()->addDays(6),
        ]);

        // ================================================================
        // EXAMEN 9 — Physique-Chimie : Circuits électriques (Terminale S)
        // État : surveillé dans 8 jours
        // ================================================================
        $examPhys = Exam::create([
            'title'       => 'Circuits électriques — Lois de Kirchhoff',
            'description' => 'Loi des nœuds, loi des mailles, résistances série/parallèle.',
            'duration'    => 55,
            'status'      => 'published',
            'teacher_id'  => $sophie->id,
            'subject_id'  => $S['Physique-Chimie']->id,
        ]);

        $phq1 = $this->q($sophie->id, 'Loi des nœuds', "Que stipule la loi des nœuds dans un circuit électrique ?", 'qcm', 2, 'easy', 'Électricité');
        Answer::create(['question_id' => $phq1->id, 'answer_text' => "La somme des tensions autour d'une maille est nulle", 'is_correct' => false]);
        Answer::create(['question_id' => $phq1->id, 'answer_text' => "La somme des courants entrant dans un nœud égale la somme des courants sortants", 'is_correct' => true]);
        Answer::create(['question_id' => $phq1->id, 'answer_text' => "La résistance totale est la somme des résistances", 'is_correct' => false]);
        Answer::create(['question_id' => $phq1->id, 'answer_text' => "L'intensité est constante dans tout le circuit", 'is_correct' => false]);

        $phq2 = $this->q($sophie->id, 'Résistances en parallèle', "Deux résistances de 10 Ω et 15 Ω sont branchées en parallèle. Calculez la résistance équivalente.", 'text', 4, 'medium', 'Électricité');

        $phq3 = $this->q($sophie->id, 'Loi d\'Ohm', "Énoncez la loi d'Ohm et écrivez la relation mathématique correspondante.", 'text', 2, 'easy', 'Électricité');

        $examPhys->questions()->syncWithoutDetaching([$phq1->id, $phq2->id, $phq3->id]);

        ExamAssignment::create([
            'exam_id'           => $examPhys->id,
            'classroom_id'      => $termS->id,
            'mode'              => 'supervised',
            'starts_at'         => now()->addDays(8)->setTime(14, 0),
            'ends_at'           => now()->addDays(8)->setTime(15, 0),
            'duration_override' => 55,
        ]);

        // ================================================================
        // EXAMEN 10 — Philosophie (Terminale S, Marc) — brouillon
        // ================================================================
        Exam::create([
            'title'       => 'La liberté — Dissertation',
            'description' => 'Disserter sur la notion de liberté à partir de Sartre et Rousseau.',
            'duration'    => 120,
            'status'      => 'draft',
            'teacher_id'  => $marc->id,
            'subject_id'  => $S['Philosophie']->id,
        ]);

        // ================================================================
        // CONSEILS D'APPRENTISSAGE
        // ================================================================
        $tips = [
            [
                'teacher'  => $sophie,
                'student'  => $E['lucas@examup.local'],
                'subject'  => $S['Mathématiques'],
                'title'    => 'Revoir la règle de dérivation du produit',
                'desc'     => "Tu as confondu la dérivée d'un produit avec la dérivée simple. Rappel : (uv)' = u'v + uv'. Refais les exercices du chapitre 3 avant le prochain DS.",
                'priority' => 'high',
            ],
            [
                'teacher'  => $sophie,
                'student'  => $E['nathan@examup.local'],
                'subject'  => $S['Mathématiques'],
                'title'    => 'Retravailler les tableaux de variations',
                'desc'     => "Ton examen montre que tu n'es pas à l'aise avec les tableaux de variations. Entraîne-toi avec les fiches de révision disponibles sur l'ENT.",
                'priority' => 'high',
            ],
            [
                'teacher'  => $marc,
                'student'  => $E['lucas@examup.local'],
                'subject'  => $S['Français'],
                'title'    => 'Approfondir l\'analyse stylistique',
                'desc'     => "Tes analyses sont trop superficielles. Pense à identifier les procédés (ironie, antiphrase, hyperbole...) et à les relier à l'intention de l'auteur.",
                'priority' => 'medium',
            ],
            [
                'teacher'  => $alice,
                'student'  => $E['romain@examup.local'],
                'subject'  => $S['Informatique'],
                'title'    => 'Revoir les principes fondamentaux de la POO',
                'desc'     => "Ton code manque d'encapsulation (tous les attributs sont publics). Relis le cours sur private/protected et les getters/setters.",
                'priority' => 'high',
            ],
            [
                'teacher'  => $isabelle,
                'student'  => $E['axel@examup.local'],
                'subject'  => $S['Anglais'],
                'title'    => 'Expand your vocabulary on environment topics',
                'desc'     => "For the upcoming exam, review key words: greenhouse effect, carbon footprint, renewable energy, biodiversity, fossil fuels...",
                'priority' => 'medium',
            ],
            [
                'teacher'  => $thomas,
                'student'  => $E['tom@examup.local'],
                'subject'  => $S['SVT'],
                'title'    => 'Revoir les phases de la mitose',
                'desc'     => "Mémorise l'ordre des 4 phases : Prophase → Métaphase → Anaphase → Télophase. Utilise le moyen mnémotechnique PMAT.",
                'priority' => 'low',
            ],
        ];

        foreach ($tips as $t) {
            LearningTip::create([
                'teacher_id'     => $t['teacher']->id,
                'student_id'     => $t['student']->id,
                'subject_id'     => $t['subject']->id,
                'title'          => $t['title'],
                'description'    => $t['desc'],
                'priority'       => $t['priority'],
                'student_status' => 'unread',
            ]);
        }

        // ================================================================
        // MESSAGERIE — groupes pédagogiques + conversations privées de démo
        // ================================================================

        // Groupe des professeurs
        $grpProfs = $this->makeConversation('group', 'Groupe des professeurs', 'teachers', null, null,
            [$sophie, $marc, $isabelle, $thomas, $alice, $bob]);

        // Groupes de classe
        $termSStudents  = collect($termSEmails)->map(fn ($e) => $E[$e]);
        $secondeBStudents = collect($secondeBEmails)->map(fn ($e) => $E[$e]);
        $bts1Students   = collect($bts1Emails)->map(fn ($e) => $E[$e]);

        $grpTermS   = $this->makeConversation('group', 'Terminale S', 'class', $termS, null,
            array_merge([$sophie, $marc, $isabelle, $thomas], $termSStudents->all()));

        $grpSecB    = $this->makeConversation('group', 'Seconde B', 'class', $secondeB, null,
            array_merge([$marc, $isabelle, $thomas, $sophie], $secondeBStudents->all()));

        $grpBts1    = $this->makeConversation('group', 'BTS SIO 1', 'class', $bts1, null,
            array_merge([$alice, $bob, $sophie, $isabelle], $bts1Students->all()));

        // Groupes classe + matière
        $grpTermSMaths  = $this->makeConversation('group', 'Terminale S — Mathématiques', 'class_subject', $termS, $S['Mathématiques'],
            array_merge([$sophie], $termSStudents->all()));

        $grpTermSFr     = $this->makeConversation('group', 'Terminale S — Français', 'class_subject', $termS, $S['Français'],
            array_merge([$marc], $termSStudents->all()));

        $grpSecBSvt     = $this->makeConversation('group', 'Seconde B — SVT', 'class_subject', $secondeB, $S['SVT'],
            array_merge([$thomas], $secondeBStudents->all()));

        $grpBts1Info    = $this->makeConversation('group', 'BTS SIO 1 — Informatique', 'class_subject', $bts1, $S['Informatique'],
            array_merge([$alice], $bts1Students->all()));

        $grpBts1Web     = $this->makeConversation('group', 'BTS SIO 1 — Développement Web', 'class_subject', $bts1, $S['Développement Web'],
            array_merge([$bob], $bts1Students->all()));

        // ── Messages de démo dans les groupes ──────────────────────────
        $now = Carbon::now();

        $this->addMessage($grpProfs, $sophie, "Bonjour à tous ! N'oubliez pas la réunion pédagogique vendredi à 15h.", $now->copy()->subDays(3)->setTime(9, 15));
        $this->addMessage($grpProfs, $marc, "Reçu, je serai là. Vous avez l'ordre du jour ?", $now->copy()->subDays(3)->setTime(10, 2));
        $this->addMessage($grpProfs, $sophie, "Je l'envoie en fin de journée.", $now->copy()->subDays(3)->setTime(10, 8));
        $this->addMessage($grpProfs, $alice, "Merci Sophie ! J'en profite pour rappeler que les notes de BTS SIO 1 doivent être saisies avant jeudi.", $now->copy()->subDays(2)->setTime(8, 45));

        $this->addMessage($grpTermS, $sophie, "Bonjour Terminale S ! Votre examen de maths est corrigé et disponible dans l'espace examens.", $now->copy()->subDays(5)->setTime(14, 30));
        $this->addMessage($grpTermS, $E['emma@examup.local'], "Merci Madame ! J'ai consulté ma note, c'est encourageant.", $now->copy()->subDays(5)->setTime(15, 12));
        $this->addMessage($grpTermS, $marc, "Pour le contrôle de français, préparez bien la partie analyse de texte. Je mettrai un document de révision en ligne.", $now->copy()->subDays(4)->setTime(17, 0));

        $this->addMessage($grpBts1, $alice, "Bonjour à tous ! Pensez à rendre votre projet PHP d'ici ce soir, la deadline est à 23h59.", $now->copy()->subHours(6)->setTime(8, 0));
        $this->addMessage($grpBts1, $E['romain@examup.local'], "D'accord, on est en train de finir les tests.", $now->copy()->subHours(5));
        $this->addMessage($grpBts1, $E['manon@examup.local'], "Question : est-ce qu'on peut utiliser un framework CSS pour la partie front ?", $now->copy()->subHours(4)->setTime(11, 22));
        $this->addMessage($grpBts1, $alice, "Oui, pas de problème tant que le code PHP reste le vôtre.", $now->copy()->subHours(4)->setTime(11, 35));

        $this->addMessage($grpBts1Info, $alice, "Pour ceux qui ont des questions sur le TP PDO, je suis disponible en salle info cet après-midi.", $now->copy()->subDays(1)->setTime(10, 0));

        $this->addMessage($grpTermSMaths, $sophie, "Rappel : les exercices de révision sur les intégrales sont à faire pour lundi.", $now->copy()->subDays(2)->setTime(16, 0));
        $this->addMessage($grpTermSMaths, $E['lucas@examup.local'], "L'exercice 4 est difficile, on peut avoir un indice ?", $now->copy()->subDays(2)->setTime(19, 30));
        $this->addMessage($grpTermSMaths, $sophie, "Regardez la méthode par substitution vue en cours.", $now->copy()->subDays(2)->setTime(20, 5));

        // ── Conversations privées ────────────────────────────────────────
        $privSophieEmma = $this->makeConversation('private', null, null, null, null, [$sophie, $E['emma@examup.local']]);
        $this->addMessage($privSophieEmma, $E['emma@examup.local'], "Bonjour Madame Marchand, j'ai une question sur l'exercice 3 du devoir.", $now->copy()->subDays(2)->setTime(18, 0));
        $this->addMessage($privSophieEmma, $sophie, "Bonjour Emma ! Quelle partie te pose problème ?", $now->copy()->subDays(2)->setTime(18, 20));
        $this->addMessage($privSophieEmma, $E['emma@examup.local'], "La partie sur la dérivée composée. Je ne suis pas sûre de ma méthode.", $now->copy()->subDays(2)->setTime(18, 25));
        $this->addMessage($privSophieEmma, $sophie, "Pense à appliquer la règle de la chaîne : f(g(x))' = f'(g(x)) × g'(x). Essaie à nouveau et montre-moi ta tentative.", $now->copy()->subDays(2)->setTime(18, 40));

        $privMarcLucas = $this->makeConversation('private', null, null, null, null, [$marc, $E['lucas@examup.local']]);
        $this->addMessage($privMarcLucas, $marc, "Bonjour Lucas, je voulais te signaler que ton rendu de français est bien, mais travaille l'introduction.", $now->copy()->subDays(1)->setTime(11, 0));
        $this->addMessage($privMarcLucas, $E['lucas@examup.local'], "Merci Monsieur, je le retravaillerai pour le prochain.", $now->copy()->subDays(1)->setTime(12, 30));

        $privAliceManon = $this->makeConversation('private', null, null, null, null, [$alice, $E['manon@examup.local']]);
        $this->addMessage($privAliceManon, $E['manon@examup.local'], "Madame, est-ce que je peux rendre le projet en retard ? J'ai eu un problème technique.", $now->copy()->subHours(3));
        $this->addMessage($privAliceManon, $alice, "Exceptionnellement, vous avez jusqu'à demain matin 9h. Envoyez-moi un message dès que c'est rendu.", $now->copy()->subHours(2)->addMinutes(30));

        // ================================================================
        // RÉSUMÉ
        // ================================================================
        $this->command->info('');
        $this->command->info('  ExamUp — nouvelles données de démonstration injectées');
        $this->command->info('');
        $this->command->info('  Professeurs (mdp : password)');
        foreach ($teacherData as $t) {
            $this->command->info("    {$t['email']}  →  {$t['name']}");
        }
        $this->command->info('');
        $this->command->info('  Étudiants (mdp : password)');
        foreach ($studentData as $s) {
            $this->command->info("    {$s['email']}");
        }
        $this->command->info('');
        $this->command->info('  Classes actives  : Terminale S | Seconde B | BTS SIO 1');
        $this->command->info('  Classe archivée  : BTS SIO 2 (promo 2024)');
        $this->command->info('');
        $this->command->info('  Matières : Maths · Français · Histoire · Anglais · Physique · SVT');
        $this->command->info('             Informatique · Algorithmique · Dev Web · Philosophie');
        $this->command->info('');
        $this->command->info('  Examens :');
        $this->command->info('    ✓ Maths — Terminale S — 6 copies corrigées et publiées');
        $this->command->info('    ✓ Français — Terminale S — 4 copies à corriger');
        $this->command->info('    • Anglais — Seconde B — disponible (deadline J+3)');
        $this->command->info('    • Histoire — Seconde B — surveillé dans 4 jours');
        $this->command->info('    • SVT — Terminale S — disponible (deadline J+2)');
        $this->command->info('    ↻ Informatique PHP — BTS SIO 1 — deadline dans 5h (2 copies)');
        $this->command->info('    ✎ Algorithmique — BTS SIO 1 — brouillon');
        $this->command->info('    • Développement Web — BTS SIO 1 — disponible (deadline J+6)');
        $this->command->info('    • Physique — Terminale S — surveillé dans 8 jours');
        $this->command->info('    ✎ Philosophie — Terminale S — brouillon');
        $this->command->info('');
    }

    // ----------------------------------------------------------------
    // Helpers
    // ----------------------------------------------------------------

    private function q(
        int $teacherId, string $title, string $text, string $type,
        int $points, string $difficulty = 'medium', ?string $category = null,
        ?string $language = null, ?string $starter = null
    ): Question {
        return Question::create([
            'teacher_id'    => $teacherId,
            'title'         => $title,
            'question_text' => $text,
            'type'          => $type,
            'points'        => $points,
            'difficulty'    => $difficulty,
            'category'      => $category,
            'language'      => $language,
            'starter_code'  => $starter,
        ]);
    }

    /**
     * Crée une conversation et y attache des participants.
     * $participants : tableau de User
     */
    private function makeConversation(
        string $type, ?string $name, ?string $groupType,
        ?Classroom $classroom, ?Subject $subject, array $participants
    ): Conversation {
        $conv = Conversation::create([
            'type'         => $type,
            'name'         => $name,
            'group_type'   => $groupType,
            'classroom_id' => $classroom?->id,
            'subject_id'   => $subject?->id,
        ]);
        $conv->participants()->attach(
            collect($participants)->pluck('id')->unique()->toArray()
        );
        return $conv;
    }

    /**
     * Ajoute un message dans une conversation et marque l'expéditeur comme ayant lu.
     */
    private function addMessage(Conversation $conv, User $sender, string $body, Carbon $when): Message
    {
        $msg = Message::create([
            'conversation_id' => $conv->id,
            'user_id'         => $sender->id,
            'body'            => $body,
            'created_at'      => $when,
            'updated_at'      => $when,
        ]);
        $conv->participants()->updateExistingPivot($sender->id, ['last_read_at' => $when]);
        return $msg;
    }

    /**
     * Copie soumise, non corrigée.
     * $answers : [question_id => [text, score_qcm_auto_ou_null]]
     */
    private function makeAttempt(
        ExamAssignment $assignment, User $student,
        array $questionOrder, array $answers,
        Carbon $startedAt, ?int $qcmScore = null
    ): ExamAttempt {
        $attempt = ExamAttempt::create([
            'assignment_id'  => $assignment->id,
            'student_id'     => $student->id,
            'question_order' => $questionOrder,
            'started_at'     => $startedAt,
            'finished_at'    => $startedAt->copy()->addMinutes(rand(25, 55)),
            'score'          => $qcmScore,
        ]);
        foreach ($answers as $qid => [$text, $score]) {
            StudentAnswer::create([
                'attempt_id'  => $attempt->id,
                'question_id' => $qid,
                'answer_text' => $text,
                'score'       => $score,
            ]);
        }
        return $attempt;
    }

    /**
     * Copie soumise, corrigée et publiée (graded_at renseigné).
     * $answers : [question_id => [text, score, feedback]]
     */
    private function makeGradedAttempt(
        ExamAssignment $assignment, User $student,
        array $questionOrder, array $answers,
        Carbon $startedAt, int $totalScore
    ): ExamAttempt {
        $attempt = ExamAttempt::create([
            'assignment_id'  => $assignment->id,
            'student_id'     => $student->id,
            'question_order' => $questionOrder,
            'started_at'     => $startedAt,
            'finished_at'    => $startedAt->copy()->addMinutes(rand(30, 55)),
            'score'          => $totalScore,
            'graded_at'      => $startedAt->copy()->addDays(2),
        ]);
        foreach ($answers as $qid => [$text, $score, $feedback]) {
            StudentAnswer::create([
                'attempt_id'       => $attempt->id,
                'question_id'      => $qid,
                'answer_text'      => $text,
                'score'            => $score,
                'teacher_feedback' => $feedback ?? null,
            ]);
        }
        return $attempt;
    }
}
