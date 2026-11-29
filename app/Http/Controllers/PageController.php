<?php

namespace App\Http\Controllers;

/**
 * ទំព័រព័ត៌មានសាធារណៈ៖ ជំនួយ, គោលការណ៍ឯកជនភាព, លក្ខខណ្ឌប្រើប្រាស់
 */
class PageController extends Controller
{
    public function help()
    {
        return view('pages.show', [
            'title' => __('Help Center'),
            'intro' => __('Answers to common questions about learning and teaching on eLearn.'),
            'sections' => [
                ['id' => 'students', 'title' => __('For students'), 'items' => [
                    __('Find a course on the home page and click Enroll Now — all courses are free.'),
                    __('Open My Learning to continue where you left off. Mark each lesson complete to track your progress.'),
                    __('Pass the final quiz after finishing all lessons to download your certificate. Anyone can check it at Verify Certificate.'),
                    __('Use the lesson discussion or Messages to ask your instructor a question.'),
                ]],
                ['id' => 'instructor', 'title' => __('Become an instructor'), 'items' => [
                    __('When you sign up, choose "Teach" to get a teacher account.'),
                    __('In Teacher Studio, create a course, add sections and lessons (video, YouTube link, PDF or slides) and a final quiz.'),
                    __('Click Submit for review. An administrator publishes the course so students can find it.'),
                    __('Follow each student in Student Progress and export the report as CSV.'),
                ]],
                ['id' => 'contact', 'title' => __('Contact support'), 'items' => array_filter([
                    __('Logged-in users can message an administrator directly from Messages → New chat.'),
                    config('elearn.support_email') ? __('Email: :email', ['email' => config('elearn.support_email')]) : null,
                ])],
            ],
        ]);
    }

    public function privacy()
    {
        return view('pages.show', [
            'title' => __('Privacy Policy'),
            'intro' => __('How eLearn handles your information.'),
            'sections' => [
                ['id' => 'collect', 'title' => __('What we store'), 'items' => [
                    __('Your name, email address and password (stored encrypted).'),
                    __('Your learning activity: enrollments, completed lessons, quiz attempts and scores, comments and messages.'),
                ]],
                ['id' => 'use', 'title' => __('How it is used'), 'items' => [
                    __('To run your courses, show your progress and issue certificates.'),
                    __('Instructors see the progress and quiz results of students in their own courses.'),
                    __('Lesson files are only available to people enrolled in the course.'),
                ]],
                ['id' => 'rights', 'title' => __('Your choices'), 'items' => [
                    __('You can update your name and email, or delete your account, on your Profile page.'),
                ]],
            ],
        ]);
    }

    public function terms()
    {
        return view('pages.show', [
            'title' => __('Terms of Service'),
            'intro' => __('Rules for using eLearn.'),
            'sections' => [
                ['id' => 'accounts', 'title' => __('Accounts'), 'items' => [
                    __('Keep your password private. You are responsible for activity on your account.'),
                    __('Administrators may deactivate accounts that break these rules.'),
                ]],
                ['id' => 'conduct', 'title' => __('Learning honestly'), 'items' => [
                    __('Take quizzes yourself. Leaving the quiz page is recorded and visible to your instructor.'),
                    __('Be respectful in lesson discussions and messages.'),
                ]],
                ['id' => 'content', 'title' => __('Course content'), 'items' => [
                    __('Instructors are responsible for the materials they upload and must have the right to share them.'),
                    __('Do not redistribute course files outside the platform.'),
                ]],
            ],
        ]);
    }
}
