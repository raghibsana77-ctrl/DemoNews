<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\Category;
use App\Models\Media;
use App\Models\Page;
use App\Models\Post;

final class DemoSeeder
{
    public static function run(int $authorId): void
    {
        $categoryIds = self::seedCategories();
        self::seedPages();
        self::seedPdf($authorId);
        self::seedPosts($categoryIds, $authorId);
    }

    /** Starter categories and legal pages, without demo news stories. */
    public static function seedPagesOnly(): void
    {
        self::seedCategories();
        self::seedPages();
    }

    /** @return array<string,int> */
    private static function seedCategories(): array
    {
        $categories = [
            'India' => ['india', '#b42318', 'The Republic, reported closely — from the Himalayas to the coasts.'],
            'Politics' => ['politics', '#7f1d1d', 'Power, policy and the people who shape both.'],
            'Business' => ['business', '#9a6700', 'Markets, startups and the economy that moves India.'],
            'Technology' => ['technology', '#1d4ed8', 'The ideas, devices and platforms changing how India lives.'],
            'Sports' => ['sports', '#047857', 'Cricket, hockey, football and the pursuit of excellence.'],
            'Entertainment' => ['entertainment', '#9d174d', 'Cinema, streaming, music and culture.'],
            'World' => ['world', '#374151', 'The world through an Indian lens.'],
            'Health' => ['health', '#0f766e', 'Public health, science and wellbeing.'],
            'Lifestyle' => ['lifestyle', '#b45309', 'Cities, food, travel and the way we live now.'],
        ];

        $categoryIds = [];
        $sort = 1;
        foreach ($categories as $name => [$slug, $color, $description]) {
            $existing = Category::findBySlug($slug);
            if (!$existing) {
                $id = Category::save([
                    'name' => $name,
                    'slug' => $slug,
                    'color' => $color,
                    'description' => $description,
                    'sort_order' => $sort,
                ]);
            } else {
                $id = (int) $existing['id'];
            }
            $categoryIds[$slug] = $id;
            $sort++;
        }

        return $categoryIds;
    }

    private static function seedPages(): void
    {
        $pages = [
            [
                'title' => 'About Us',
                'slug' => 'about',
                'meta' => 'Who we are, what we stand for and how we report.',
                'content' => '<p><strong>' . e(site_name()) . '</strong> is an independent digital newsroom built for readers who want clarity over noise. We report on the decisions, people and ideas shaping India — with context, care and a commitment to the public interest.</p>
<h2>Our promise</h2><p>We separate fact from claim, show our working where we can, and correct the record quickly when we get something wrong. Our journalism is for every Indian, not for a tribe.</p>
<h2>Editorial independence</h2><p>News decisions are made in the newsroom. Commercial partnerships never buy coverage, and sponsored content is always labelled.</p>
<h2>Talk to us</h2><p>Have a tip, a correction or a story that needs telling? Write to <a href="mailto:' . e(setting('contact_email')) . '">' . e(setting('contact_email')) . '</a>.</p>',
            ],
            [
                'title' => 'Editorial Standards',
                'slug' => 'editorial-standards',
                'meta' => 'How the newsroom verifies, corrects and handles sensitive stories.',
                'content' => '<p>Accuracy is a process, not a slogan. Before publication we verify claims with primary sources where possible, seek comment from people affected, and review sensitive stories for fairness and privacy.</p><h2>Corrections</h2><p>When we get something wrong we update the story promptly and say what changed. Email <a href="mailto:' . e(setting('contact_email')) . '">' . e(setting('contact_email')) . '</a> to request a correction.</p><h2>Comments</h2><p>Comments are moderated. We remove abuse, hate speech and spam. A verified email is required but never published.</p>',
            ],
            [
                'title' => 'Privacy Policy',
                'slug' => 'privacy',
                'meta' => 'What data this website collects and how it is handled.',
                'content' => '<p>We collect the minimum needed to run this website: your email address if you subscribe or comment, and limited technical data used to prevent abuse. We do not sell personal data.</p><h2>Cookies</h2><p>Only a necessary session cookie is used for staff sign-in and security. We do not set advertising cookies by default.</p><h2>Your choices</h2><p>You can unsubscribe from the newsletter at any time using the link in each email. To request deletion of a comment or subscription, contact the newsroom.</p>',
            ],
            [
                'title' => 'Terms of Use',
                'slug' => 'terms',
                'meta' => 'The rules for using this website.',
                'content' => '<p>By using this website you agree to use it lawfully and not to interfere with its operation. Content is protected by copyright and may not be republished without permission.</p><p>Comments reflect the views of their authors. We may remove content that violates our standards.</p><p>This site is provided as-is. Nothing here is legal or professional advice.</p>',
            ],
        ];
        foreach ($pages as $page) {
            if (!Page::findPublishedBySlug($page['slug'])) {
                Page::save([
                    'title' => $page['title'],
                    'slug' => $page['slug'],
                    'content' => $page['content'],
                    'status' => 'published',
                    'meta_description' => $page['meta'],
                ]);
            }
        }
    }

    private static function seedPdf(int $authorId): void
    {
        try {
            $dir = Config::root('storage/uploads/' . gmdate('Y/m'));
            if (!is_dir($dir)) {
                mkdir($dir, 0750, true);
            }
            $name = bin2hex(random_bytes(12)) . '.pdf';
            $path = $dir . '/' . $name;
            $text = 'BharatPulse Demo Edition';
            $sub = 'Replace this demo with your own e-paper.';
            $escape = static fn (string $s): string => str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $s);
            $stream = "BT /F1 28 Tf 70 740 Td (" . $escape($text) . ") Tj /F1 12 Tf 0 -40 Td (" . $escape($sub) . ") Tj ET\n";
            $pdf = "%PDF-1.4\n";
            $objects = [
                "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n",
                "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n",
                "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 5 0 R >> >> /Contents 4 0 R >>\nendobj\n",
                "4 0 obj\n<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "endstream\nendobj\n",
                "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n",
            ];
            $offsets = [];
            $body = '';
            foreach ($objects as $i => $obj) {
                $offsets[$i + 1] = strlen($pdf) + strlen($body);
                $body .= $obj;
            }
            $xref = strlen($pdf) + strlen($body);
            $pdf .= $body . "xref\n0 6\n0000000000 65535 f \n";
            for ($i = 1; $i <= 5; $i++) {
                $pdf .= str_pad((string) $offsets[$i], 10, '0', STR_PAD_LEFT) . " 00000 n \n";
            }
            $pdf .= "trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n" . $xref . "\n%%EOF\n";
            file_put_contents($path, $pdf);
            @chmod($path, 0640);

            $media = Media::create([
                'file_path' => gmdate('Y/m') . '/' . $name,
                'original_name' => 'BharatPulse-demo-epaper.pdf',
                'mime_type' => 'application/pdf',
                'extension' => 'pdf',
                'kind' => 'pdf',
                'size_bytes' => strlen($pdf),
                'width' => null,
                'height' => null,
                'duration_seconds' => null,
                'alt_text' => 'BharatPulse demo e-paper',
                'caption' => 'Demo e-paper — replace with your published edition.',
                'checksum' => hash('sha256', $pdf),
                'uploaded_by' => $authorId,
                'created_at' => now(),
            ]);
            $_SESSION['_demo_pdf_id'] = $media['id'] ?? null;
        } catch (\Throwable) {
            $_SESSION['_demo_pdf_id'] = null;
        }
    }

    private static function seedPosts(array $categories, int $authorId): void
    {
        if ((int) Database::pdo()->query('SELECT COUNT(*) FROM posts')->fetchColumn() > 0) {
            return;
        }
        $pdfId = $_SESSION['_demo_pdf_id'] ?? null;
        unset($_SESSION['_demo_pdf_id']);

        $posts = [
            [
                'title' => 'A new chapter for India’s cities: the quiet rebuild of public transport',
                'category' => 'india',
                'type' => 'article',
                'excerpt' => 'From electric buses in Pune to metro extensions in Chennai, a patient urban transformation is taking shape — and it is changing the daily commute for millions.',
                'tags' => 'India, Cities, Transport, Infrastructure',
                'featured' => 1,
                'breaking' => 0,
                'hours_ago' => 1,
                'content' => '<p>The morning rush at Pune’s Swargate depot used to begin with the smell of diesel. Now the first buses rolling out are electric, quieter and cheaper to run. It is one small scene in a much larger shift across Indian cities.</p><p>Towns and metros are rethinking how people move. The goal is not just new trains and buses, but a network where a daily commute does not begin and end with a private car.</p><h2>The last mile is the hardest mile</h2><p>New corridors make headlines. Feeder services, safe footpaths and reliable timetables decide whether people actually use them. Officials in three states told us the same thing: the next phase is about integration, not ribbon-cutting.</p><blockquote>“A metro station is only as useful as the street around it,” said one city transport planner.</blockquote><p>There are real constraints. Fare boxes are stretched, contracts are complex and maintenance is unglamorous. Yet the direction of travel is clear. The question is whether the pace can match the ambition.</p>',
            ],
            [
                'title' => 'Explained: what the new data protection rules mean for your phone',
                'category' => 'technology',
                'type' => 'article',
                'excerpt' => 'Consent screens will change, apps will have to explain more, and deleting your data should get easier. Here is the practical version, without the jargon.',
                'tags' => 'Technology, Privacy, Data Protection, Explainer',
                'featured' => 1,
                'breaking' => 1,
                'hours_ago' => 2,
                'content' => '<p>India’s data protection regime is moving from principle to practice. For users, the most visible change will be how apps ask for permission before collecting personal information.</p><h2>What changes for you</h2><ul><li>Clearer notices about what data is collected and why.</li><li>Easier ways to withdraw consent.</li><li>Stronger expectations for deleting accounts and data.</li></ul><p>The details matter, especially for small developers who must now build compliance into products that were designed to move fast. But the underlying idea is simple: your data is yours, and consent should mean something.</p><h2>What to watch</h2><p>Enforcement will decide how much changes on the ground. Watch how quickly grievance systems respond and whether companies make deletion genuinely simple.</p>',
            ],
            [
                'title' => 'The small-town startups betting on India’s next billion users',
                'category' => 'business',
                'type' => 'article',
                'excerpt' => 'Away from Bengaluru’s glass towers, founders in Indore, Coimbatore and Guwahati are building for customers the big platforms often miss.',
                'tags' => 'Business, Startups, India, Economy',
                'featured' => 1,
                'breaking' => 0,
                'hours_ago' => 3,
                'content' => '<p>In a two-room office above a sweet shop in Indore, a team of six is building software for neighbourhood pharmacies. Their customers do not care about valuation multiples. They care whether the billing works when the internet drops.</p><p>This is the other startup story: less spectacle, more stubborn problem-solving. Founders outside the metro hubs are close to the customer, lean on costs and deeply familiar with the constraints of their markets.</p><h2>Capital follows patience</h2><p>Investors are paying attention, but the bar is high. The winners will be those who can grow without losing the discipline that got them started.</p>',
            ],
            [
                'title' => 'Inside the training camp where India’s next fast bowlers are made',
                'category' => 'sports',
                'type' => 'article',
                'excerpt' => 'On a dusty ground in Rajkot, a generation of quicks is learning that speed is only half the craft. The other half is patience.',
                'tags' => 'Sports, Cricket, India, Rajkot',
                'featured' => 0,
                'breaking' => 0,
                'hours_ago' => 4,
                'content' => '<p>The run-up is measured in strides, but the work is measured in years. At a training camp in Rajkot, teenage fast bowlers begin before sunrise with mobility drills and end with ice baths.</p><p>Coaches here talk less about raw pace and more about repeatability: landing the same length, under pressure, on the fourth day of a match.</p><blockquote>“Anyone can bowl one fast over. We are looking for the one who can bowl the next ten.”</blockquote><p>India’s pace pipeline has never been deeper. The challenge now is managing young bodies and expectations in equal measure.</p>',
            ],
            [
                'title' => 'Why a plate of home-style food is the new restaurant trend',
                'category' => 'lifestyle',
                'type' => 'article',
                'excerpt' => 'Menus across Indian cities are turning towards the food people actually grew up eating — and chefs are better for it.',
                'tags' => 'Lifestyle, Food, Culture',
                'featured' => 0,
                'breaking' => 0,
                'hours_ago' => 6,
                'content' => '<p>The most interesting dish on many new menus is not a spectacle. It is a dal that tastes like it was cooked at home, a seasonal sabzi with a sharp tempering, rice that is not apologised for.</p><p>Chefs say the shift is partly economic and partly emotional. Diners want comfort, authenticity and a story they recognise.</p><h2>The memory economy</h2><p>Food has always carried memory. What is new is how confidently Indian restaurants are putting that memory at the centre of the plate.</p>',
            ],
            [
                'title' => 'The monsoon ledger: how one district is preparing for a drier year',
                'category' => 'india',
                'type' => 'article',
                'excerpt' => 'Farmers, engineers and local officials are testing a simple idea: store water where the rain already falls.',
                'tags' => 'India, Climate, Water, Agriculture',
                'featured' => 0,
                'breaking' => 0,
                'hours_ago' => 8,
                'content' => '<p>Every year the same question returns with the clouds. Will there be enough rain? This year, one district is trying to worry less about the answer and more about what it does with the water that does arrive.</p><p>Check dams, farm ponds and revived tanks are being mapped and maintained. It is not a silver bullet, but it buys time.</p><h2>Measured optimism</h2><p>The work is slow. That may be exactly why it matters.</p>',
            ],
            [
                'title' => 'Watch: The night train that connects two Indias',
                'category' => 'india',
                'type' => 'video',
                'excerpt' => 'A 14-hour journey, a shared compartment and a thousand small conversations. Our reporters travel the length of a country on a single train.',
                'tags' => 'India, Video, Railways, Society',
                'featured' => 0,
                'breaking' => 0,
                'hours_ago' => 10,
                'content' => '<p>Railway stations are India’s most honest waiting rooms. We boarded a night train to listen to the country it carries.</p><p>This video report follows passengers across fourteen hours and three states, from the platform tea stall to the quiet of a middle berth.</p><p><em>Video player appears here when you attach an MP4 or WebM file to this story in the admin panel.</em></p>',
            ],
            [
                'title' => 'Podcast: A reporter’s notebook from the borders of the internet',
                'category' => 'technology',
                'type' => 'audio',
                'excerpt' => 'What happens when a village gets fast internet for the first time? A conversation about access, aspiration and the things that do not change.',
                'tags' => 'Podcast, Technology, Internet, India',
                'featured' => 0,
                'breaking' => 0,
                'hours_ago' => 12,
                'content' => '<p>In this episode, we speak to a reporter who spent three months in a district where fibre first arrived last year. The story is not simply about speed tests.</p><p>It is about a generation learning in public, small businesses finding new customers, and the old habits that survive every upgrade.</p><p><em>Attach an MP3 or WAV file in the admin panel to enable the audio player.</em></p>',
            ],
            [
                'title' => 'In pictures: the craftspeople keeping a 400-year-old art alive',
                'category' => 'lifestyle',
                'type' => 'photo',
                'excerpt' => 'Hundreds of kilometres from the nearest gallery, a family workshop is preserving a tradition one careful line at a time.',
                'tags' => 'Photo Story, Culture, Art, India',
                'featured' => 0,
                'breaking' => 0,
                'hours_ago' => 15,
                'content' => '<p>The workshop opens before the street wakes. Brushes, pigment and paper are laid out with the precision of a ritual.</p><p>This photo story visits the people who have kept the craft alive through wars, markets and changing taste.</p><p><em>Add a featured image and insert more images from the media library to complete this photo essay.</em></p>',
            ],
            [
                'title' => 'The budget arithmetic: where the money comes from, and where it goes',
                'category' => 'politics',
                'type' => 'article',
                'excerpt' => 'Beyond the headlines, a budget is a set of choices. We break down the numbers that shape schools, hospitals and household budgets.',
                'tags' => 'Politics, Budget, Economy, Explainer',
                'featured' => 0,
                'breaking' => 0,
                'hours_ago' => 18,
                'content' => '<p>Budget season produces big numbers and small print. The big numbers tell you the scale of the state. The small print tells you who it is for.</p><h2>Reading the fine print</h2><p>Look at allocations, not announcements. Look at how quickly money is actually spent. Look at who bears the cost of a tax change.</p><p>We spoke to economists and public finance researchers to build a plain-language guide to the choices being made.</p>',
            ],
            [
                'title' => 'What a warming Arabian Sea means for the coast',
                'category' => 'world',
                'type' => 'article',
                'excerpt' => 'Fishing communities are already adapting to changing currents. The science is complex, but the lived experience is not.',
                'tags' => 'World, Climate, Oceans, India',
                'featured' => 0,
                'breaking' => 0,
                'hours_ago' => 22,
                'content' => '<p>The sea does not read forecasts. Along India’s western coast, families who have fished the same waters for generations describe changes they can feel: different winds, shorter seasons, stranger catches.</p><p>Scientists are careful about attributing any single event to climate change. The long-term trend, however, is not in doubt.</p>',
            ],
            [
                'title' => 'The quiet revolution in India’s primary health centres',
                'category' => 'health',
                'type' => 'article',
                'excerpt' => 'Better supply chains, tele-consultations and a new focus on essential medicines are changing the first point of care for millions.',
                'tags' => 'Health, Public Health, India, Policy',
                'featured' => 0,
                'breaking' => 0,
                'hours_ago' => 28,
                'content' => '<p>The first point of care in much of India is a small clinic with a big mandate. When it works, it saves lives and decongests hospitals. When it does not, the cost is measured in missed diagnoses.</p><p>A quiet set of improvements is underway: better medicine stocks, digital records and staff training. They rarely make headlines, but they are the scaffolding of a healthier country.</p>',
            ],
            [
                'title' => 'The city after midnight: who keeps Mumbai awake?',
                'category' => 'lifestyle',
                'type' => 'article',
                'excerpt' => 'Bakers, nurses, cab drivers and newspaper vendors share the same hours. We follow the people who make the morning possible.',
                'tags' => 'Mumbai, Cities, Society, India',
                'featured' => 0,
                'breaking' => 0,
                'hours_ago' => 34,
                'content' => '<p>At 2 a.m. the city is not asleep. It is working a different shift. A bakery in Bandra is cooling its first batch of pav. At a hospital in Parel, the handover is underway. On the Western Express Highway, a cabbie waits for a fare that will pay for the night.</p><p>We spent a week with the people who keep Mumbai running while the rest of it rests.</p>',
            ],
            [
                'title' => 'E-Paper: The morning edition, in your pocket',
                'category' => 'india',
                'type' => 'pdf',
                'excerpt' => 'Read the full paper, page by page, wherever you are. A demo edition is included with this CMS.',
                'tags' => 'E-Paper, Edition, News',
                'featured' => 0,
                'breaking' => 0,
                'hours_ago' => 40,
                'content' => '<p>The e-paper gives you the complete edition in a format that works on phones, tablets and desktops. Use the viewer below or download the PDF.</p>',
                'attachment_media_id' => $pdfId,
            ],
        ];

        foreach ($posts as $index => $item) {
            if (!isset($categories[$item['category']])) {
                continue;
            }
            $published = datetime_local(gmdate('Y-m-d H:i:s', time() - ((int) $item['hours_ago'] * 3600)));
            Post::save([
                'title' => $item['title'],
                'excerpt' => $item['excerpt'],
                'content' => $item['content'],
                'content_type' => $item['type'],
                'category_id' => $categories[$item['category']],
                'author_id' => $authorId,
                'status' => 'published',
                'is_featured' => $item['featured'],
                'is_breaking' => $item['breaking'],
                'allow_comments' => 1,
                'language' => 'en',
                'tags' => $item['tags'],
                'attachment_media_id' => $item['attachment_media_id'] ?? null,
                'published_at' => $published,
            ]);
        }
    }
}
