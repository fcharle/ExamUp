<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiService
{
    private const API_URL = 'https://api.anthropic.com/v1/messages';
    private const MODEL   = 'claude-opus-4-6';

    private function call(string $system, string $userMessage, int $maxTokens = 4096): string
    {
        $apiKey = config('services.anthropic.key', '');

        if (empty($apiKey)) {
            throw new \RuntimeException('Clé API Anthropic manquante. Ajoutez ANTHROPIC_API_KEY dans votre fichier .env');
        }

        try {
            $response = Http::timeout(60)
                ->withHeaders([
                    'x-api-key'         => $apiKey,
                    'anthropic-version' => '2023-06-01',
                    'content-type'      => 'application/json',
                ])
                ->post(self::API_URL, [
                    'model'      => self::MODEL,
                    'max_tokens' => $maxTokens,
                    'system'     => $system,
                    'messages'   => [
                        ['role' => 'user', 'content' => $userMessage],
                    ],
                ]);

            if ($response->failed()) {
                $status = $response->status();
                $body   = $response->json();
                $msg    = $body['error']['message'] ?? 'Erreur inconnue';
                Log::error('Anthropic API error', ['status' => $status, 'body' => $body]);

                if ($status === 401) {
                    throw new \RuntimeException('Clé API invalide. Vérifiez ANTHROPIC_API_KEY dans votre .env');
                }
                if ($status === 429) {
                    throw new \RuntimeException('Limite de requêtes atteinte. Réessayez dans quelques instants.');
                }
                throw new \RuntimeException("Erreur API ({$status}) : {$msg}");
            }

            $data = $response->json();
            return $data['content'][0]['text'] ?? '';

        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            Log::error('Anthropic connection error', ['error' => $e->getMessage()]);
            throw new \RuntimeException('Impossible de contacter l\'API. Vérifiez votre connexion internet.');
        }
    }

    private function parseJson(string $text): mixed
    {
        // Strip markdown code fences if present
        if (preg_match('/```(?:json)?\s*([\s\S]*?)\s*```/', $text, $matches)) {
            $text = $matches[1];
        }
        $decoded = json_decode(trim($text), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            Log::warning('AiService: JSON parse failed', ['text' => substr($text, 0, 500)]);
        }
        return $decoded;
    }

    /**
     * Generate exam questions based on criteria.
     */
    public function generateQuestions(string $subject, string $level, string $type, string $topic, int $count): array
    {
        $system = 'Tu es un expert en création de questions d\'examen académiques. Tu génères des questions pédagogiques, précises et adaptées au niveau indiqué. Tu réponds UNIQUEMENT avec du JSON valide, sans markdown, sans commentaire.';

        $typeLabel  = match ($type) {
            'qcm'  => 'QCM (4 propositions, une seule bonne réponse)',
            'text' => 'question ouverte (réponse textuelle)',
            'code' => 'exercice de programmation (réponse en code source)',
            default => $type,
        };
        $levelLabel = match ($level) {
            'easy'   => 'débutant',
            'medium' => 'intermédiaire',
            'hard'   => 'avancé',
            default  => $level,
        };

        $answersSpec = $type === 'qcm'
            ? '"answers": [{"answer_text": "...", "is_correct": false}, ...] — exactement 4 réponses, une seule avec is_correct: true'
            : '';
        $codeSpec = $type === 'code'
            ? '"starter_code": "..." (code fourni à l\'étudiant, peut être vide), "language": "python|javascript|java|php|..."'
            : '';

        $prompt = "Génère {$count} question(s) d'examen pour :\n"
            . "- Matière : {$subject}\n"
            . "- Niveau : {$levelLabel}\n"
            . "- Type : {$typeLabel}\n"
            . "- Thème : {$topic}\n\n"
            . "Chaque question est un objet JSON avec les champs :\n"
            . "\"title\": titre court (max 80 caractères)\n"
            . "\"question_text\": énoncé complet et clair\n"
            . "\"type\": \"{$type}\"\n"
            . "\"difficulty\": \"easy\", \"medium\" ou \"hard\"\n"
            . "\"points\": entier de 1 à 5\n"
            . "\"category\": thème ou chapitre concerné\n"
            . ($answersSpec ? $answersSpec . "\n" : '')
            . ($codeSpec ? $codeSpec . "\n" : '')
            . "\nRéponds avec un tableau JSON : [{...}, {...}]";

        $text = $this->call($system, $prompt, 4096);
        $questions = $this->parseJson($text);

        if (!is_array($questions)) {
            throw new \RuntimeException('L\'IA n\'a pas retourné de questions valides. Réessayez avec un thème plus précis.');
        }

        return $questions;
    }

    /**
     * Generate a full exam draft with all questions.
     */
    public function generateExamDraft(string $subject, int $duration, int $totalQuestions, array $distribution, string $difficulty): array
    {
        $system = 'Tu es un expert en conception d\'examens académiques équilibrés. Tu crées des examens cohérents et progressifs. Tu réponds UNIQUEMENT avec du JSON valide.';

        $distParts = [];
        foreach ($distribution as $type => $count) {
            if ($count > 0) {
                $label = match ($type) {
                    'qcm'  => "{$count} QCM",
                    'text' => "{$count} question(s) ouverte(s)",
                    'code' => "{$count} exercice(s) de code",
                    default => "{$count} {$type}",
                };
                $distParts[] = $label;
            }
        }
        $distText   = implode(', ', $distParts) ?: "{$totalQuestions} questions";
        $diffLabel  = match ($difficulty) {
            'easy'   => 'facile',
            'medium' => 'intermédiaire',
            'hard'   => 'difficile',
            'mixed'  => 'progressive (facile → difficile)',
            default  => $difficulty,
        };

        $qcmNote  = isset($distribution['qcm']) && $distribution['qcm'] > 0
            ? 'Pour les QCM, ajoute "answers": [{answer_text, is_correct}] avec exactement 4 réponses dont une correcte.' : '';
        $codeNote = isset($distribution['code']) && $distribution['code'] > 0
            ? 'Pour les exercices code, ajoute "starter_code" et "language".' : '';

        $prompt = "Génère un examen complet de {$duration} minutes en {$subject}.\n"
            . "- {$totalQuestions} questions au total : {$distText}\n"
            . "- Difficulté : {$diffLabel}\n\n"
            . "Structure JSON attendue :\n"
            . "{\n"
            . "  \"title\": \"Titre de l'examen\",\n"
            . "  \"description\": \"Présentation de l'examen (2-3 phrases)\",\n"
            . "  \"questions\": [\n"
            . "    { \"title\": \"...\", \"question_text\": \"...\", \"type\": \"qcm|text|code\", \"difficulty\": \"easy|medium|hard\", \"points\": 1, \"category\": \"...\" }\n"
            . "  ]\n"
            . "}\n"
            . "IMPORTANT : le champ \"type\" doit être EXACTEMENT l'une de ces trois valeurs : \"qcm\", \"text\" ou \"code\". Aucune autre valeur n'est acceptée.\n"
            . ($qcmNote ? $qcmNote . "\n" : '')
            . ($codeNote ? $codeNote . "\n" : '')
            . "Les points totaux doivent être cohérents avec la durée et la difficulté.";

        $text  = $this->call($system, $prompt, 6000);
        $draft = $this->parseJson($text);

        if (!is_array($draft) || empty($draft['questions'])) {
            throw new \RuntimeException('L\'IA n\'a pas pu générer le plan d\'examen. Réessayez en ajustant les paramètres.');
        }

        // Normalise les types retournés par l'IA vers les valeurs acceptées
        $typeMap = [
            'multiple_choice' => 'qcm',
            'multiple-choice' => 'qcm',
            'mcq'             => 'qcm',
            'choix_multiple'  => 'qcm',
            'open'            => 'text',
            'open_ended'      => 'text',
            'essay'           => 'text',
            'short_answer'    => 'text',
            'texte'           => 'text',
            'ouvert'          => 'text',
            'programming'     => 'code',
            'coding'          => 'code',
            'code_execution'  => 'code',
        ];

        foreach ($draft['questions'] as &$q) {
            $rawType = strtolower(trim($q['type'] ?? ''));
            $q['type'] = $typeMap[$rawType] ?? (in_array($rawType, ['qcm', 'text', 'code']) ? $rawType : 'text');
        }
        unset($q);

        return $draft;
    }

    /**
     * Suggest a grade for a text/code student answer.
     */
    public function suggestGrading(string $questionText, string $questionType, int $maxPoints, string $studentAnswer, string $expectedElements = ''): array
    {
        $system = 'Tu es un correcteur expert et bienveillant. Tu analyses objectivement les réponses d\'étudiants et tu proposes des corrections justes et constructives. Tu réponds UNIQUEMENT avec du JSON valide.';

        $prompt = "Corrige cette réponse d'étudiant :\n\n"
            . "Question : {$questionText}\n"
            . "Type : {$questionType}\n"
            . "Note maximale : {$maxPoints} point(s)\n"
            . ($expectedElements ? "Éléments attendus : {$expectedElements}\n" : '')
            . "Réponse de l'étudiant :\n" . ($studentAnswer ?: '(aucune réponse fournie)') . "\n\n"
            . "Réponds avec un JSON :\n"
            . "{\n"
            . "  \"suggested_score\": <nombre entre 0 et {$maxPoints}>,\n"
            . "  \"feedback\": \"Commentaire constructif de 2-3 phrases pour l'étudiant\",\n"
            . "  \"rationale\": \"Justification en 1 phrase de la note proposée\"\n"
            . "}";

        $text   = $this->call($system, $prompt, 1024);
        $result = $this->parseJson($text);

        if (!is_array($result) || !array_key_exists('suggested_score', $result)) {
            throw new \RuntimeException('L\'IA n\'a pas pu analyser cette réponse.');
        }

        // Clamp score to valid range
        $result['suggested_score'] = max(0, min($maxPoints, (float) $result['suggested_score']));

        return $result;
    }

    /**
     * Analyze exam results to identify weak points and insights.
     */
    public function analyzeExamResults(array $examData): array
    {
        $system = 'Tu es un analyste pédagogique expert. Tu identifies les difficultés des étudiants à partir des résultats d\'un examen et tu fournis des recommandations concrètes. Tu réponds UNIQUEMENT avec du JSON valide.';

        $prompt = "Analyse les résultats de cet examen :\n\n"
            . "Titre : {$examData['title']}\n"
            . "Matière : {$examData['subject']}\n"
            . "Nombre d'étudiants ayant rendu : {$examData['student_count']}\n"
            . "Moyenne de la classe : " . ($examData['class_average'] !== null ? $examData['class_average'] . '/20' : 'Pas encore calculée') . "\n"
            . "Total points : {$examData['total_points']}\n\n"
            . "Performances par question :\n"
            . json_encode($examData['questions_stats'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n\n"
            . "Fournis un JSON avec :\n"
            . "{\n"
            . "  \"summary\": \"Résumé global en 2-3 phrases\",\n"
            . "  \"difficult_questions\": [{\"title\": \"...\", \"analysis\": \"Pourquoi c'est difficile\"}],\n"
            . "  \"weak_concepts\": [\"Notion 1\", \"Notion 2\"],\n"
            . "  \"strengths\": [\"Point fort 1\", \"Point fort 2\"],\n"
            . "  \"recommendations\": [\"Recommandation 1\", \"Recommandation 2\"]\n"
            . "}";

        $text   = $this->call($system, $prompt, 2048);
        $result = $this->parseJson($text);

        if (!is_array($result)) {
            throw new \RuntimeException('L\'IA n\'a pas pu analyser les résultats.');
        }

        return $result;
    }

    /**
     * Generate personalized feedback for a student after exam correction.
     */
    public function generateStudentFeedback(string $studentName, string $subject, float $grade, array $questionsResults): string
    {
        $system = 'Tu es un professeur bienveillant qui rédige des retours personnalisés et encourageants pour ses étudiants. Tu t\'adresses directement à l\'étudiant (tu/toi). Ton retour est court, précis et humain.';

        $resultsText = implode("\n", array_map(
            fn ($q) => "- {$q['title']} ({$q['type']}) : {$q['score']}/{$q['max']} pts",
            $questionsResults
        ));

        $emoji = $grade >= 15 ? 'Excellent travail' : ($grade >= 10 ? 'Bon travail' : 'Continue tes efforts');

        $prompt = "{$emoji}, {$studentName} ! Voici ton bilan pour l'examen de {$subject} (note : {$grade}/20).\n\n"
            . "Résultats par question :\n{$resultsText}\n\n"
            . "Rédige un message personnalisé de 3-4 phrases qui :\n"
            . "1. Félicite ou encourage selon la note\n"
            . "2. Identifie un ou deux points forts\n"
            . "3. Signale un axe d'amélioration concret\n"
            . "4. Termine par une phrase motivante\n"
            . "Sois précis et chaleureux. Ne répète pas la note.";

        return $this->call($system, $prompt, 512);
    }
}
