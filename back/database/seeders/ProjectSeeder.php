<?php

namespace Database\Seeders;

use App\Models\Kind;
use App\Models\Project;
use Illuminate\Database\Seeder;

/**
 * The real projects, taken from the owner's CV. Safe to run again at any time:
 * a project that already exists (matched by slug) is left alone, so edits made in the
 * dashboard are never overwritten. Images are uploaded from the dashboard.
 */
class ProjectSeeder extends Seeder
{
    public function run(): void
    {
        // the placeholder rows an earlier version of this seeder created ("Project 1".."Project 7")
        Project::whereIn('slug', array_map(fn ($n) => "project-{$n}", range(1, 7)))
            ->where('url', 'https://example.com')
            ->get()->each->delete();

        $projects = [
            [
                'slug' => 'barmagy',
                'title' => 'Barmagy',
                'kind' => 'edtech',
                'summary' => [
                    'ar' => 'منصة عربية لتعليم البرمجة لطلاب الثانوي: كورسات بتتفتح بالترتيب، وامتحانات بتصحيح آمن، وبوابات للأدمن والمدرس والطالب وولي الأمر، ودفع أونلاين وشات لحظي.',
                    'en' => 'An Arabic-first programming education platform for high-school students: sequential courses, securely graded exams, portals for admins, teachers, students and guardians, online payments and live chat.',
                ],
                'stack' => ['Laravel', 'React', 'TypeScript', 'Paymob', 'WebSockets'],
                'role' => ['ar' => 'Backend Developer', 'en' => 'Backend Developer'],
                'is_featured' => true,
            ],
            [
                'slug' => 'hadidi-win',
                'title' => 'Hadidi Win',
                'kind' => 'erp',
                'summary' => [
                    'ar' => 'نظام ERP متعدد البوابات لمصنع شبابيك وأبواب: لوحة للموظفين وبوابة للموزّعين وتطبيق للعملاء وشاشات للمصنع، مع تسعير بالمتر المربع ومحاسبة ومخزون ومراحل تصنيع.',
                    'en' => 'A multi-portal ERP for a window and door manufacturer: staff dashboard, distributor portal, client app and factory kiosks, with per-square-meter pricing, accounting, inventory and a manufacturing workflow.',
                ],
                'stack' => ['Laravel', 'Next.js', 'Sanctum', 'Spatie Permission', 'PHPUnit'],
                'role' => ['ar' => 'Backend Developer', 'en' => 'Backend Developer'],
                'is_featured' => true,
            ],
            [
                'slug' => 'data-enrichment',
                'title' => 'Data Enrichment',
                'kind' => 'saas',
                'summary' => [
                    'ar' => 'منصة بيانات شركات وجهات اتصال بنظام اشتراكات، مع تسجيل دخول آمن وصلاحيات دقيقة وحماية من الإساءة وسجل نشاط.',
                    'en' => 'A company and contact data platform sold by subscription, with secure sign-in, granular permissions, abuse protection and an activity log.',
                ],
                'stack' => ['Laravel', 'Sanctum', 'Stripe', 'Spatie Permission', 'Activitylog'],
            ],
            [
                'slug' => 'harm',
                'title' => 'Harm',
                'kind' => 'erp',
                'summary' => [
                    'ar' => 'نظام تذاكر لخدمة ما بعد البيع والصيانة: دورة حالات كاملة بسجل، وتتبّع SLA بتنبيهات، ومخازن متعددة، وواجهة API لتطبيق الفنيين، وشات وإشعارات لحظية.',
                    'en' => 'An after-sales service and maintenance ticketing system: a full status lifecycle with history, SLA tracking with breach alerts, multi-warehouse inventory, an API for the technician app, and real-time chat and notifications.',
                ],
                'stack' => ['Laravel', 'MySQL', 'Passport', 'Docker', 'Redis', 'Nginx'],
            ],
            [
                'slug' => 'gamex',
                'title' => 'GameX',
                'kind' => 'edtech',
                'summary' => [
                    'ar' => 'منصة توعية بالأمن السيبراني بأسلوب الألعاب: وحدات تفاعلية واختبارات وسيناريوهات، ومحاكاة تصيّد، وواجهة متعددة اللغات منها العربي.',
                    'en' => 'A gamified cybersecurity awareness platform: interactive modules, quizzes, scenario challenges and phishing simulations, with a multilingual interface including Arabic.',
                ],
                'stack' => ['i18n'], // the CV does not list GameX's stack: fill it in from the dashboard
            ],
        ];

        foreach ($projects as $i => $p) {
            Project::firstOrCreate(
                ['slug' => $p['slug']], // explicit: model events are not relied on here
                [
                    'title' => $p['title'],
                    'kind_id' => Kind::where('slug', $p['kind'])->value('id'),
                    'summary' => $p['summary'],
                    'stack' => $p['stack'],
                    'role' => $p['role'] ?? null,
                    'is_featured' => $p['is_featured'] ?? false,
                    'is_published' => true,
                    'sort_order' => $i + 1,
                ],
            );
        }
    }
}
