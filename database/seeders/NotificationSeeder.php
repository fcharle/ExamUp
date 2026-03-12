<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Database\Seeder;

class NotificationSeeder extends Seeder
{
    public function run(): void
    {
        // Effacer les notifications existantes de démo
        UserNotification::truncate();

        $studentEmails = [
            'emma@examup.local', 'lucas@examup.local', 'chloe@examup.local',
            'nathan@examup.local', 'ines@examup.local',
            'hugo@examup.local', 'lea@examup.local', 'tom@examup.local',
            'camille@examup.local', 'theo@examup.local', 'manon@examup.local',
            'zoe@examup.local', 'antoine@examup.local',
        ];

        $studentModels = User::whereIn('email', $studentEmails)->get()->keyBy('email');

        if ($studentModels->isEmpty()) {
            $this->command->warn('Aucun étudiant trouvé — lancez d\'abord DemoSeeder.');
            return;
        }

        $templates = [
            // Urgent
            [
                'type'  => 'exam_soon',
                'title' => 'Examen demain à 14h00',
                'body'  => 'Votre examen « SQL — Requêtes avancées » commence demain à 14h00. Révisez vos jointures et agrégats !',
                'link'  => '/student/assignments',
                'level' => 'urgent',
                'read'  => false,
                'delay' => 30,
            ],
            [
                'type'  => 'deadline_today',
                'title' => "Deadline aujourd'hui à 23h59",
                'body'  => "Vous devez rendre « Réseaux — Modèle OSI & TCP/IP » avant ce soir 23h59. Il vous reste peu de temps !",
                'link'  => '/student/assignments',
                'level' => 'urgent',
                'read'  => false,
                'delay' => 15,
            ],
            // Important
            [
                'type'  => 'deadline_tomorrow',
                'title' => 'Rappel : deadline demain',
                'body'  => "Pensez à rendre « Java — Fondamentaux POO » avant demain 23h59.",
                'link'  => '/student/assignments',
                'level' => 'important',
                'read'  => false,
                'delay' => 60,
            ],
            [
                'type'  => 'new_tip',
                'title' => 'Nouveau conseil pédagogique',
                'body'  => 'Votre professeur vous a partagé un conseil en Java : « Revoir la différence extends / implements ».',
                'link'  => '/student/subjects',
                'level' => 'important',
                'read'  => false,
                'delay' => 120,
            ],
            // Info
            [
                'type'  => 'exam_available',
                'title' => 'Examen disponible',
                'body'  => '« Développement Web — HTML & CSS » est maintenant accessible. Vous pouvez commencer quand vous êtes prêt(e).',
                'link'  => '/student/assignments',
                'level' => 'info',
                'read'  => false,
                'delay' => 180,
            ],
            [
                'type'  => 'result_available',
                'title' => 'Résultat publié — 10/14',
                'body'  => "Votre copie « Java — Fondamentaux POO » a été corrigée. Vous avez obtenu 10/14 (14,3/20).",
                'link'  => '/student/attempts',
                'level' => 'info',
                'read'  => true,
                'delay' => 3 * 24 * 60,
            ],
            [
                'type'  => 'result_available',
                'title' => 'Résultat publié — 5/10',
                'body'  => "Votre copie « Python — Structures de données » a été corrigée. Vous avez obtenu 5/10 (10/20). Consultez les corrections.",
                'link'  => '/student/attempts',
                'level' => 'info',
                'read'  => true,
                'delay' => 7 * 24 * 60,
            ],
        ];

        foreach ($studentModels as $student) {
            // Chaque étudiant reçoit un sous-ensemble de notifications
            $count = rand(3, count($templates));
            $selected = collect($templates)->shuffle()->take($count);

            foreach ($selected as $tpl) {
                UserNotification::create([
                    'user_id'    => $student->id,
                    'type'       => $tpl['type'],
                    'title'      => $tpl['title'],
                    'body'       => $tpl['body'],
                    'link'       => $tpl['link'],
                    'level'      => $tpl['level'],
                    'read_at'    => $tpl['read'] ? now()->subMinutes(rand(5, $tpl['delay'])) : null,
                    'created_at' => now()->subMinutes($tpl['delay']),
                    'updated_at' => now()->subMinutes($tpl['delay']),
                ]);
            }
        }

        // Quelques notifications pour les profs aussi
        $teacherEmails = ['alice@examup.local', 'bob@examup.local', 'claire@examup.local', 'david@examup.local'];
        $teachers = User::whereIn('email', $teacherEmails)->get();

        foreach ($teachers as $teacher) {
            UserNotification::create([
                'user_id'    => $teacher->id,
                'type'       => 'copies_pending',
                'title'      => 'Copies en attente de correction',
                'body'       => 'Vous avez des copies texte/code qui attendent votre correction. Rendez-vous dans la section Corrections.',
                'link'       => '/teacher/dashboard',
                'level'      => 'important',
                'read_at'    => null,
                'created_at' => now()->subHours(2),
                'updated_at' => now()->subHours(2),
            ]);

            UserNotification::create([
                'user_id'    => $teacher->id,
                'type'       => 'exam_started',
                'title'      => 'Examen en cours',
                'body'       => 'Des étudiants ont commencé à passer un de vos examens.',
                'link'       => '/teacher/exams',
                'level'      => 'info',
                'read_at'    => now()->subMinutes(30),
                'created_at' => now()->subHours(5),
                'updated_at' => now()->subMinutes(30),
            ]);
        }

        $this->command->info('  Notifications de démo créées pour ' . $studentModels->count() . ' étudiants et ' . $teachers->count() . ' professeurs.');
    }
}
