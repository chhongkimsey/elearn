<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\Enrollment;
use App\Models\QuizAttempt;
use App\Support\CertificateIssuer;
use Illuminate\Http\Request;

class CertificateVerificationController extends Controller
{
    public function index(Request $request)
    {
        $code = strtoupper(trim((string) $request->input('code', '')));
        $verifiedData = null;
        $notFound = false;

        if ($code !== '') {
            $certificate = Certificate::with(['user', 'course.teacher', 'course.quiz'])->where('code', $code)->first()
                ?? $this->issueLegacy($code);

            if ($certificate && $certificate->user && $certificate->course) {
                $quiz = $certificate->course->quiz;
                $bestScore = $quiz
                    ? QuizAttempt::where('user_id', $certificate->user_id)->where('quiz_id', $quiz->id)->where('passed', true)->max('score')
                    : null;

                $verifiedData = [
                    'code'         => $certificate->code,
                    'student_name' => $certificate->user->name,
                    'course_title' => $certificate->course->title,
                    'teacher_name' => $certificate->course->teacher->name ?? 'Instructor',
                    'score'        => $bestScore,
                    'issued_date'  => $certificate->issued_at->translatedFormat('d M Y'),
                ];
            } else {
                $notFound = true;
            }
        }

        return view('certificates.verify', compact('code', 'verifiedData', 'notFound'));
    }

    /**
     * វិញ្ញាបនបត្រចាស់ (ទាញយកមុនមានតារាង certificates)៖ រកការចុះឈ្មោះដែលត្រូវនឹងលេខកូដ
     * ហើយចេញ row ថ្មីដោយរូបមន្តដដែល — PDF ចាស់នៅតែផ្ទៀងផ្ទាត់បាន
     */
    private function issueLegacy(string $code): ?Certificate
    {
        if (! preg_match('/^CERT-[0-9A-F]{10}$/', $code)) {
            return null;
        }

        $enrollment = Enrollment::with(['user', 'course'])->get()
            ->first(fn ($e) => Certificate::codeFor($e->user_id, $e->course_id) === $code);

        if (! $enrollment || ! $enrollment->user || ! $enrollment->course) {
            return null;
        }

        return CertificateIssuer::issueIfQualified($enrollment->user, $enrollment->course)?->load(['user', 'course.teacher', 'course.quiz']);
    }
}
