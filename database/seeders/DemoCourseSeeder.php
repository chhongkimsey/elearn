<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Course;
use App\Models\CourseReview;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Section;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DemoCourseSeeder extends Seeder
{
    public function run(): void
    {
        $teacher = User::where('role', 'teacher')->first() ?? User::first();
        $student = User::where('role', 'student')->first() ?? User::latest()->first();

        if (!$teacher) {
            return;
        }

        $webDev = Category::firstOrCreate(['slug' => 'web-development'], ['name' => 'Web Development']);
        $network = Category::firstOrCreate(['slug' => 'network-security'], ['name' => 'Network & Security']);
        $database = Category::firstOrCreate(['slug' => 'database-design'], ['name' => 'Database Design']);

        $coursesData = [
            [
                'category_id' => $webDev->id,
                'title' => 'Full-Stack Laravel 12 & Tailwind CSS Bootcamp',
                'level' => 'beginner',
                'description' => "Build complete, production-ready web applications from scratch using Laravel, Tailwind CSS, MySQL, and real-time WebSockets with Laravel Reverb.\n\nWhat you will learn:\n- Database Architecture & Eloquent Relationships\n- Authentication & Role-Based Access Control (RBAC)\n- Real-time Classroom Discussions & Events\n- Automated PDF Certificate Generation",
                'sections' => [
                    [
                        'title' => 'Section 1: Getting Started with Laravel',
                        'lessons' => [
                            ['title' => '1.1 Environment Setup & Installation', 'type' => 'video_link', 'url' => 'https://www.youtube.com/watch?v=ImtZ5yENzgE', 'duration' => 900],
                            ['title' => '1.2 Understanding MVC Architecture & Routing', 'type' => 'video_link', 'url' => 'https://www.youtube.com/watch?v=MYyJ4PuL4pY', 'duration' => 1200],
                        ],
                    ],
                    [
                        'title' => 'Section 2: Database & Eloquent ORM',
                        'lessons' => [
                            ['title' => '2.1 Migrations, Seeders & Factories', 'type' => 'video_link', 'url' => 'https://www.youtube.com/watch?v=rIfdg_Ot-LI', 'duration' => 1050],
                            ['title' => '2.2 Mastering One-to-Many & Many-to-Many', 'type' => 'video_link', 'url' => 'https://www.youtube.com/watch?v=2_3P7N7z_m0', 'duration' => 1500],
                        ],
                    ],
                ],
            ],
            [
                'category_id' => $database->id,
                'title' => 'Mastering MySQL Database Administration & Optimization',
                'level' => 'intermediate',
                'description' => "Deep dive into relational database design, indexing strategies, query optimization, and normalization standards (1NF, 2NF, 3NF) for high-performance backend systems.",
                'sections' => [
                    [
                        'title' => 'Section 1: Database Design Fundamentals',
                        'lessons' => [
                            ['title' => '1.1 Entity Relationship Diagrams (ERD)', 'type' => 'video_link', 'url' => 'https://www.youtube.com/watch?v=QpdhBUYk7Kk', 'duration' => 840],
                            ['title' => '1.2 Primary Keys, Foreign Keys & Indexing', 'type' => 'video_link', 'url' => 'https://www.youtube.com/watch?v=-GS0OxFJsYQ', 'duration' => 1100],
                        ],
                    ],
                ],
            ],
            [
                'category_id' => $network->id,
                'title' => 'Enterprise Network Routing & Switching (Cisco & MikroTik)',
                'level' => 'advanced',
                'description' => "Learn enterprise network architecture, dynamic routing protocols (OSPF, EIGRP), VLAN segmentation, and infrastructure security best practices.",
                'sections' => [
                    [
                        'title' => 'Section 1: Dynamic Routing Protocols',
                        'lessons' => [
                            ['title' => '1.1 Configuring Single-Area OSPF', 'type' => 'video_link', 'url' => 'https://www.youtube.com/watch?v=kfvJ8QVJscc', 'duration' => 960],
                            ['title' => '1.2 EIGRP Topology & Load Balancing', 'type' => 'video_link', 'url' => 'https://www.youtube.com/watch?v=S1k5W_T_s6w', 'duration' => 1320],
                        ],
                    ],
                ],
            ],
        ];

        foreach ($coursesData as $cData) {
            $course = Course::updateOrCreate(
                ['title' => $cData['title']],
                [
                    'teacher_id' => $teacher->id,
                    'category_id' => $cData['category_id'],
                    'slug' => Str::slug($cData['title']),
                    'description' => $cData['description'],
                    'status' => 'published',
                    'level' => $cData['level'],
                ]
            );

            foreach ($cData['sections'] as $sData) {
                $section = Section::firstOrCreate(
                    ['course_id' => $course->id, 'title' => $sData['title']]
                );

                foreach ($sData['lessons'] as $lIndex => $lData) {
                    Lesson::firstOrCreate(
                        ['section_id' => $section->id, 'title' => $lData['title']],
                        [
                            'content_type' => $lData['type'],
                            'content_url' => $lData['url'],
                            'duration' => $lData['duration'],
                            'order_sort' => $lIndex + 1,
                        ]
                    );
                }
            }

            if ($student && $student->id !== $teacher->id) {
                Enrollment::firstOrCreate([
                    'user_id' => $student->id,
                    'course_id' => $course->id,
                ]);

                CourseReview::updateOrCreate(
                    ['user_id' => $student->id, 'course_id' => $course->id],
                    [
                        'rating' => 5,
                        'comment' => 'Clear explanations and practical real-world examples! Highly recommended for anyone looking to master these concepts.',
                    ]
                );
            }
        }
    }
}