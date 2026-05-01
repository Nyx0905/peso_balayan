<?php
/**
 * MatchingEngine.php — PESO Balayan IMIS
 * Improved fair matching with better scoring logic
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/PESOMailer.php';

class MatchingEngine {

    // ── Education hierarchy ──────────────────────────────────────────────
    private static array $eduRank = [
        'Elementary'      => 1,
        'High School'     => 2,
        'Vocational/Tech' => 3,
        'College Level'   => 4,
        'Bachelor Degree' => 5,
        'Master Degree'   => 6,
        'Doctorate'       => 7,
    ];

    // ────────────────────────────────────────────────────────────────────
    // Run full matching (used by "Re-run Matching Engine" button)
    // ────────────────────────────────────────────────────────────────────
    public static function runFullMatch(): int {
        $pdo = Database::getConnection();
        $pdo->exec("TRUNCATE TABLE referrals_matching");

        $applicants = $pdo->query("SELECT * FROM applicants WHERE is_employed = 0")->fetchAll();
        $jobs       = $pdo->query("SELECT j.*, e.company_name FROM job_vacancies j JOIN employers e ON e.id = j.employer_id WHERE j.status = 'open'")->fetchAll();

        $inserted = 0;
        foreach ($applicants as $applicant) {
            foreach ($jobs as $job) {
                $result = self::calculateScore($applicant, $job);
                if ($result['score'] >= 45) {
                    self::upsertMatch($applicant['id'], $job['id'], $result['score'], $result['matched_skills']);
                    $inserted++;
                }
            }
        }
        return $inserted;
    }

    // ────────────────────────────────────────────────────────────────────
    // Run matching for a single new applicant
    // ────────────────────────────────────────────────────────────────────
    public static function runMatchForApplicant(int $applicantId): int {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare("SELECT * FROM applicants WHERE id = :id AND is_employed = 0");
        $stmt->execute([':id' => $applicantId]);
        $applicant = $stmt->fetch();

        if (!$applicant) return 0;

        $jobs = $pdo->query("
            SELECT j.*, e.company_name
            FROM job_vacancies j
            JOIN employers e ON j.employer_id = e.id
            WHERE j.status = 'open'
        ")->fetchAll();

        $inserted = 0;
        foreach ($jobs as $job) {
            $result = self::calculateScore($applicant, $job);
            if ($result['score'] >= 45) {
                self::upsertMatch($applicant['id'], $job['id'], $result['score'], $result['matched_skills']);

                if (!empty($applicant['email'])) {
                    try {
                        $mailer = new PESOMailer();
                        $mailer->sendJobMatchEmail([
                            'applicant_name' => $applicant['full_name'],
                            'job_title'      => $job['job_title'],
                            'company_name'   => $job['company_name'],
                            'match_score'    => $result['score'],
                            'to_email'       => $applicant['email'],
                        ]);
                    } catch (Exception $e) {
                        error_log("Match email failed for applicant {$applicantId}: " . $e->getMessage());
                    }
                }

                $inserted++;
            }
        }
        return $inserted;
    }

    // ────────────────────────────────────────────────────────────────────
    // IMPROVED FAIR SCORING LOGIC
    // Skills 40% | Education 30% | Experience 20% | Job Fit (Location) 10%
    // ────────────────────────────────────────────────────────────────────
    private static function calculateScore(array $applicant, array $job): array {
        $matchedSkills = [];

        // 1. SKILLS (40%)
        $appSkills = array_filter(array_map('trim', explode(',', strtolower($applicant['skills'] ?? ''))));
        $jobSkills = array_filter(array_map('trim', explode(',', strtolower($job['skills_required'] ?? ''))));

        $skillScore = 0.0;
        if (count($jobSkills) > 0) {
            $matches = array_intersect($appSkills, $jobSkills);
            $skillScore = count($matches) / count($jobSkills);
            $matchedSkills = array_map('ucwords', $matches);
        } else {
            $skillScore = 1.0; // No skills required = full score
        }

        // 2. EDUCATION (30%)
        $appEdu = self::$eduRank[$applicant['education_level'] ?? ''] ?? 0;
        $jobEdu = self::$eduRank[$job['education_req'] ?? ''] ?? 0;

        $eduScore = 0.0;
        if ($jobEdu === 0 || $appEdu >= $jobEdu) {
            $eduScore = 1.0;
        } elseif ($appEdu >= $jobEdu - 1) {
            $eduScore = 0.7;
        } elseif ($appEdu >= $jobEdu - 2) {
            $eduScore = 0.4;
        }

        // 3. EXPERIENCE (20%)
        $appExp = (int)($applicant['experience_yrs'] ?? 0);
        $jobExp = (int)($job['experience_yrs'] ?? 0);

        $expScore = 0.0;
        if ($jobExp === 0) {
            $expScore = 1.0;
        } elseif ($appExp >= $jobExp) {
            $expScore = 1.0;
        } elseif ($appExp >= max(0, $jobExp - 2)) {
            $expScore = 0.6;
        } elseif ($appExp >= 1) {
            $expScore = 0.3;
        }

        // 4. JOB FIT - LOCATION (10%)
        $appLocation = trim($applicant['municipality'] ?? $applicant['address'] ?? '');
        $jobLocation = trim($job['location'] ?? '');

        $locScore = 0.0;
        if (empty($jobLocation)) {
            $locScore = 1.0;
        } elseif (!empty($appLocation)) {
            $jl = strtolower($jobLocation);
            $al = strtolower($appLocation);
            if ($jl === $al || str_contains($jl, $al) || str_contains($al, $jl)) {
                $locScore = 1.0;
            } elseif (str_contains($jl, 'balayan') || str_contains($al, 'balayan')) {
                $locScore = 0.8;
            } else {
                $locScore = 0.3;
            }
        }

        // Final Score
        $totalScore = ($skillScore * 40) + ($eduScore * 30) + ($expScore * 20) + ($locScore * 10);

        return [
            'score'          => round($totalScore, 1),
            'matched_skills' => implode(', ', $matchedSkills) ?: '—',
        ];
    }

    // ────────────────────────────────────────────────────────────────────
    // Upsert Match Record
    // ────────────────────────────────────────────────────────────────────
    private static function upsertMatch(int $applicantId, int $jobId, float $score, string $matchedSkills): void {
        $pdo = Database::getConnection();
        $sql = "INSERT INTO referrals_matching
                    (applicant_id, job_id, match_score, matched_skills, status, matched_at)
                VALUES
                    (:aid, :jid, :score, :skills, 'pending', NOW())
                ON DUPLICATE KEY UPDATE
                    match_score    = VALUES(match_score),
                    matched_skills = VALUES(matched_skills),
                    matched_at     = NOW()";
        $pdo->prepare($sql)->execute([
            ':aid'    => $applicantId,
            ':jid'    => $jobId,
            ':score'  => $score,
            ':skills' => $matchedSkills,
        ]);
    }

    // Get top matches
    public static function getTopMatches(int $limit = 50): array {
        $pdo  = Database::getConnection();
        $stmt = $pdo->prepare("
            SELECT rm.*, a.full_name AS applicant_name, j.job_title, e.company_name
            FROM referrals_matching rm
            JOIN applicants a ON a.id = rm.applicant_id
            JOIN job_vacancies j ON j.id = rm.job_id
            JOIN employers e ON e.id = j.employer_id
            WHERE rm.status = 'pending'
            ORDER BY rm.match_score DESC
            LIMIT :lim
        ");
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // Get matches for a specific job
    public static function getMatchesForJob(int $jobId, int $limit = 8): array {
        $pdo  = Database::getConnection();
        $stmt = $pdo->prepare("
            SELECT rm.*, a.full_name AS applicant_name, a.email, a.phone,
                   j.job_title, e.company_name
            FROM referrals_matching rm
            JOIN applicants a ON a.id = rm.applicant_id
            JOIN job_vacancies j ON j.id = rm.job_id
            JOIN employers e ON e.id = j.employer_id
            WHERE rm.job_id = :jid AND rm.match_score >= 45
            ORDER BY rm.match_score DESC
            LIMIT :lim
        ");
        $stmt->bindValue(':jid', $jobId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}