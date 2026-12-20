<?php

namespace App\Services\DemoNews;

/**
 * Original, fictional bilingual sample journalism for `news:seed-demo`.
 * Places and institutions are real so pages look believable; people quoted
 * are invented and the figures are illustrative, not reported facts.
 *
 * Body lines: "## " is a subheading, "> " a pull quote, "- a|b|c" a bullet list.
 *
 * @phpstan-type StoryText array{kicker: string, title: string, summary: string, body: list<string>, caption: string}
 * @phpstan-type Story array{key: string, category: string, author: string, tags: list<string>, status: string, hours: int, views: int, featured?: bool, breaking?: bool, video?: string, bn: StoryText, en: StoryText}
 */
final class DemoNewsCatalog
{
    /**
     * Categories keyed by English slug: [English name, Bengali name, parent key, hue].
     * Top-level ones match CategorySeeder and are reused when they already exist.
     *
     * @var array<string, array{0: string, 1: string, 2: string|null, 3: int}>
     */
    public const CATEGORIES = [
        'news' => ['News', 'সংবাদ', null, 0],
        'bangladesh' => ['Bangladesh', 'বাংলাদেশ', null, 140],
        'world' => ['World', 'বিশ্ব', null, 205],
        'sports' => ['Sports', 'খেলা', null, 25],
        'business' => ['Business', 'অর্থনীতি', null, 45],
        'technology' => ['Technology', 'প্রযুক্তি', null, 260],
        'entertainment' => ['Entertainment', 'বিনোদন', null, 320],
        'lifestyle' => ['Lifestyle', 'জীবনযাপন', null, 180],
        'politics' => ['Politics', 'রাজনীতি', 'bangladesh', 355],
        'education' => ['Education', 'শিক্ষা', 'bangladesh', 220],
        'health' => ['Health', 'স্বাস্থ্য', 'lifestyle', 165],
        'environment' => ['Environment', 'পরিবেশ', 'news', 110],
        'banking' => ['Banking & Finance', 'ব্যাংক ও আর্থিক খাত', 'business', 50],
        'cricket' => ['Cricket', 'ক্রিকেট', 'sports', 95],
        'football' => ['Football', 'ফুটবল', 'sports', 15],
    ];

    /**
     * Fictional journalists: [English name, Bengali name, English designation, Bengali designation, English bio, Bengali bio].
     *
     * @var array<string, array{0: string, 1: string, 2: string, 3: string, 4: string, 5: string}>
     */
    public const AUTHORS = [
        'tanjim' => ['Tanjim Hasan', 'তানজিম হাসান', 'Staff Correspondent, Dhaka', 'নিজস্ব প্রতিবেদক, ঢাকা',
            'Tanjim covers transport, city services and disasters. He has reported from Dhaka for nine years.',
            'তানজিম যোগাযোগ, নগর সেবা ও দুর্যোগ নিয়ে লেখেন। নয় বছর ধরে ঢাকা থেকে প্রতিবেদন করছেন।'],
        'rafiq' => ['Rafiqul Islam', 'রফিকুল ইসলাম', 'Chief Political Correspondent', 'প্রধান রাজনৈতিক প্রতিবেদক',
            'Rafiqul has covered parliament, elections and local government for more than fifteen years.',
            'রফিকুল পনেরো বছরের বেশি সময় ধরে সংসদ, নির্বাচন ও স্থানীয় সরকার নিয়ে প্রতিবেদন করছেন।'],
        'nasrin' => ['Nasrin Sultana', 'নাসরিন সুলতানা', 'Diplomatic Correspondent', 'কূটনৈতিক প্রতিবেদক',
            'Nasrin writes about foreign policy, migration and humanitarian affairs.',
            'নাসরিন পররাষ্ট্রনীতি, অভিবাসন ও মানবিক বিষয় নিয়ে লেখেন।'],
        'arif' => ['Arif Hossain', 'আরিফ হোসেন', 'Sports Reporter', 'ক্রীড়া প্রতিবেদক',
            'Arif follows cricket and football at home and abroad, and the grassroots leagues in between.',
            'আরিফ দেশ–বিদেশের ক্রিকেট ও ফুটবল এবং তৃণমূলের খেলাধুলা নিয়ে লেখেন।'],
        'tahmina' => ['Tahmina Rahman', 'তাহমিনা রহমান', 'Senior Economic Reporter', 'জ্যেষ্ঠ অর্থনৈতিক প্রতিবেদক',
            'Tahmina reports on prices, banking, trade and the garment industry.',
            'তাহমিনা মূল্যস্ফীতি, ব্যাংক, বাণিজ্য ও তৈরি পোশাকশিল্প নিয়ে প্রতিবেদন করেন।'],
        'imran' => ['Imran Kabir', 'ইমরান কবির', 'Technology Editor', 'প্রযুক্তি সম্পাদক',
            'Imran writes about digital payments, startups and how technology changes daily life.',
            'ইমরান ডিজিটাল লেনদেন, স্টার্টআপ এবং দৈনন্দিন জীবনে প্রযুক্তির প্রভাব নিয়ে লেখেন।'],
        'rumana' => ['Rumana Parvin', 'রুমানা পারভীন', 'Education Reporter', 'শিক্ষা প্রতিবেদক',
            'Rumana covers schools, exams and universities, with a focus on rural students.',
            'রুমানা বিদ্যালয়, পরীক্ষা ও বিশ্ববিদ্যালয় নিয়ে লেখেন; বিশেষ নজর গ্রামের শিক্ষার্থীদের দিকে।'],
        'sharmin' => ['Sharmin Akter', 'শারমিন আক্তার', 'Health Correspondent', 'স্বাস্থ্য প্রতিবেদক',
            'Sharmin reports on public health, hospitals and medicine prices.',
            'শারমিন জনস্বাস্থ্য, হাসপাতাল ও ওষুধের দাম নিয়ে প্রতিবেদন করেন।'],
        'sabbir' => ['Sabbir Ahmed', 'সাব্বির আহমেদ', 'Environment Correspondent, Khulna', 'পরিবেশ প্রতিবেদক, খুলনা',
            'Sabbir covers the Sundarbans, the coast and climate change from Khulna.',
            'সাব্বির খুলনা থেকে সুন্দরবন, উপকূল ও জলবায়ু পরিবর্তন নিয়ে লেখেন।'],
        'moumita' => ['Moumita Das', 'মৌমিতা দাস', 'Arts and Lifestyle Writer', 'বিনোদন ও জীবনযাপন প্রতিবেদক',
            'Moumita writes about film, music, food and city life.',
            'মৌমিতা চলচ্চিত্র, সংগীত, খাবার ও নগরজীবন নিয়ে লেখেন।'],
        'desk' => ['Online Desk', 'অনলাইন ডেস্ক', 'News desk', 'বার্তা বিভাগ',
            'Short reports and updates compiled by the online news desk.',
            'অনলাইন বার্তা বিভাগের সংকলিত সংক্ষিপ্ত খবর ও হালনাগাদ।'],
    ];

    /**
     * Tags keyed by English slug: [English name, Bengali name]. Tags double as SEO keywords.
     *
     * @var array<string, array{0: string, 1: string}>
     */
    public const TAGS = [
        'dhaka' => ['Dhaka', 'ঢাকা'],
        'transport' => ['Transport', 'যোগাযোগ'],
        'floods' => ['Floods', 'বন্যা'],
        'weather' => ['Weather', 'আবহাওয়া'],
        'elections' => ['Elections', 'নির্বাচন'],
        'local-government' => ['Local government', 'স্থানীয় সরকার'],
        'climate-change' => ['Climate change', 'জলবায়ু পরিবর্তন'],
        'rohingya' => ['Rohingya', 'রোহিঙ্গা'],
        'migration' => ['Migration', 'অভিবাসন'],
        'cricket' => ['Cricket', 'ক্রিকেট'],
        'football' => ['Football', 'ফুটবল'],
        'athletics' => ['Athletics', 'অ্যাথলেটিকস'],
        'inflation' => ['Inflation', 'মূল্যস্ফীতি'],
        'exports' => ['Exports', 'রপ্তানি'],
        'garments' => ['Garments', 'তৈরি পোশাক'],
        'banking' => ['Banking', 'ব্যাংক'],
        'fintech' => ['Fintech', 'ফিনটেক'],
        'artificial-intelligence' => ['Artificial intelligence', 'কৃত্রিম বুদ্ধিমত্তা'],
        'startups' => ['Startups', 'স্টার্টআপ'],
        'agriculture' => ['Agriculture', 'কৃষি'],
        'exams' => ['Exams', 'পরীক্ষা'],
        'schools' => ['Schools', 'বিদ্যালয়'],
        'dengue' => ['Dengue', 'ডেঙ্গু'],
        'public-health' => ['Public health', 'জনস্বাস্থ্য'],
        'cinema' => ['Cinema', 'চলচ্চিত্র'],
        'music' => ['Music', 'সংগীত'],
        'culture' => ['Culture', 'সংস্কৃতি'],
        'sundarbans' => ['Sundarbans', 'সুন্দরবন'],
        'wildlife' => ['Wildlife', 'বন্যপ্রাণী'],
        'air-pollution' => ['Air pollution', 'বায়ুদূষণ'],
        'food' => ['Food', 'খাবার'],
        'urban-life' => ['Urban life', 'নগরজীবন'],
    ];

    /**
     * Hand-written stories. `hours` is how long ago a story went live, or how far
     * ahead a scheduled one will publish.
     *
     * @var list<Story>
     */
    public const STORIES = [
        [
            'key' => 'metro-rail-midnight', 'category' => 'bangladesh', 'author' => 'tanjim', 'tags' => ['dhaka', 'transport'],
            'status' => 'published', 'hours' => 3, 'views' => 9200, 'featured' => true,
            'en' => [
                'kicker' => 'Transport',
                'title' => 'Dhaka metro rail to run until midnight from next month',
                'summary' => 'Trains on the Uttara–Motijheel line will run 90 minutes later on weekdays, a change commuters have sought since the service opened.',
                'body' => [
                    'Metro rail services in Dhaka will run until midnight on weekdays from the first of next month, the operator said on Thursday, extending the timetable by an hour and a half to serve late-shift workers and students.',
                    'Trains will leave the terminal stations every 10 minutes after 9pm, against the current 12, and the last train will depart Uttara North at 11:40pm. Weekend hours stay the same.',
                    '## Why the change',
                    'The line now carries about 4 lakh passengers a day. Officials said a ridership survey found that one in five passengers finish work after 9pm and switch to buses or ride-sharing for the journey home, often at twice the cost.',
                    'Commuter groups welcomed the decision but asked for more feeder buses at stations such as Mirpur 10 and Agargaon, where crowds build up at night.',
                    '> "Getting home safely after a late shift has been my biggest worry. An extra hour and a half makes a real difference," said Farzana Haque, a hospital nurse who travels from Pallabi.',
                ],
                'caption' => 'Passengers board a metro train at Agargaon station during the evening rush.',
            ],
            'bn' => [
                'kicker' => 'যোগাযোগ',
                'title' => 'আগামী মাস থেকে মধ্যরাত পর্যন্ত চলবে ঢাকার মেট্রোরেল',
                'summary' => 'কর্মদিবসে উত্তরা–মতিঝিল রুটে ট্রেন চলবে আরও দেড় ঘণ্টা বেশি; চালুর পর থেকেই যাত্রীরা এ দাবি করে আসছিলেন।',
                'body' => [
                    'আগামী মাসের প্রথম দিন থেকে কর্মদিবসে মধ্যরাত পর্যন্ত চলবে ঢাকার মেট্রোরেল। বৃহস্পতিবার পরিচালনাকারী প্রতিষ্ঠান জানিয়েছে, রাতের পালায় কাজ করা কর্মী ও শিক্ষার্থীদের সুবিধার জন্য সময়সূচি দেড় ঘণ্টা বাড়ানো হচ্ছে।',
                    'রাত ৯টার পর প্রান্তিক স্টেশনগুলো থেকে ১০ মিনিট পরপর ট্রেন ছাড়বে, এখন যা ১২ মিনিট। উত্তরা উত্তর থেকে শেষ ট্রেন ছাড়বে রাত ১১টা ৪০ মিনিটে। ছুটির দিনের সময়সূচি অপরিবর্তিত থাকবে।',
                    '## কেন এই পরিবর্তন',
                    'এই লাইনে এখন দিনে প্রায় ৪ লাখ যাত্রী চলাচল করেন। কর্মকর্তারা জানান, যাত্রী জরিপে দেখা গেছে প্রতি পাঁচজনের একজনের কাজ শেষ হয় রাত ৯টার পর; তখন তাঁরা বাসে বা রাইড শেয়ারিংয়ে প্রায় দ্বিগুণ খরচে বাড়ি ফেরেন।',
                    'যাত্রী সংগঠনগুলো সিদ্ধান্তকে স্বাগত জানালেও মিরপুর ১০ ও আগারগাঁওয়ের মতো স্টেশনে রাতে ভিড় সামলাতে আরও ফিডার বাস চেয়েছে।',
                    '> "রাতের ডিউটি শেষে নিরাপদে বাড়ি ফেরাটাই ছিল সবচেয়ে বড় দুশ্চিন্তা। দেড় ঘণ্টা বাড়ায় সত্যিই অনেক সুবিধা হবে," বললেন পল্লবী থেকে যাতায়াত করা হাসপাতালের নার্স ফারজানা হক।',
                ],
                'caption' => 'সন্ধ্যার ভিড়ে আগারগাঁও স্টেশনে মেট্রোরেলে উঠছেন যাত্রীরা।',
            ],
        ],
        [
            'key' => 'sunamganj-flash-floods', 'category' => 'bangladesh', 'author' => 'tanjim', 'tags' => ['floods', 'weather', 'agriculture'],
            'status' => 'published', 'hours' => 1, 'views' => 6100, 'featured' => true, 'breaking' => true,
            'en' => [
                'kicker' => 'Flash floods',
                'title' => 'Flash floods cut off dozens of villages in Sunamganj',
                'summary' => 'Heavy rain upstream pushed rivers above the danger mark overnight; local officials have opened 40 shelters and are moving families to higher ground.',
                'body' => [
                    'Dozens of villages in Sunamganj were cut off on Saturday after heavy rain in the hills upstream sent water surging into the haor basin overnight.',
                    'The Surma was flowing 38 centimetres above the danger mark at the Sunamganj point by morning, according to the flood forecasting centre, and water was still rising in Tahirpur and Bishwambharpur sub-districts.',
                    'District officials said 40 flood shelters had been opened and boats were being used to move older people, children and livestock. Dry food and drinking water were being sent to the worst-hit unions.',
                    '## Crops at risk',
                    'Farmers fear for the boro seedbeds prepared in recent weeks. "If the water stays for more than three days, we will have to sow again," said Abdul Malek, a farmer in Tahirpur.',
                    'The forecasting centre expects the rivers to stay high for another 24 to 36 hours before beginning to fall.',
                ],
                'caption' => 'Villagers wade through floodwater in Tahirpur, Sunamganj.',
            ],
            'bn' => [
                'kicker' => 'আকস্মিক বন্যা',
                'title' => 'সুনামগঞ্জে আকস্মিক বন্যায় বিচ্ছিন্ন কয়েক ডজন গ্রাম',
                'summary' => 'উজানে ভারী বৃষ্টিতে রাতের মধ্যেই নদীর পানি বিপৎসীমা ছাড়িয়েছে; ৪০টি আশ্রয়কেন্দ্র খুলে পরিবারগুলোকে উঁচু জায়গায় সরিয়ে নিচ্ছে স্থানীয় প্রশাসন।',
                'body' => [
                    'উজানের পাহাড়ি এলাকায় ভারী বৃষ্টিতে রাতের মধ্যে হাওরে পানি ঢুকে শনিবার সুনামগঞ্জের কয়েক ডজন গ্রাম বিচ্ছিন্ন হয়ে পড়েছে।',
                    'বন্যা পূর্বাভাস ও সতর্কীকরণ কেন্দ্রের তথ্য অনুযায়ী, সকালে সুনামগঞ্জ পয়েন্টে সুরমা নদীর পানি বিপৎসীমার ৩৮ সেন্টিমিটার ওপর দিয়ে বইছিল। তাহিরপুর ও বিশ্বম্ভরপুর উপজেলায় পানি তখনো বাড়ছিল।',
                    'জেলা প্রশাসন জানিয়েছে, ৪০টি বন্যা আশ্রয়কেন্দ্র খোলা হয়েছে এবং নৌকায় করে বয়স্ক মানুষ, শিশু ও গবাদিপশু সরিয়ে নেওয়া হচ্ছে। সবচেয়ে ক্ষতিগ্রস্ত ইউনিয়নগুলোতে শুকনা খাবার ও খাবার পানি পাঠানো হচ্ছে।',
                    '## ঝুঁকিতে ফসল',
                    'সম্প্রতি তৈরি বোরো বীজতলা নিয়ে দুশ্চিন্তায় কৃষকেরা। তাহিরপুরের কৃষক আবদুল মালেক বলেন, "তিন দিনের বেশি পানি থাকলে আবার বীজ বুনতে হবে।"',
                    'পূর্বাভাস কেন্দ্র বলছে, আগামী ২৪ থেকে ৩৬ ঘণ্টা নদীর পানি উঁচুতে থাকবে, এরপর কমতে শুরু করবে।',
                ],
                'caption' => 'সুনামগঞ্জের তাহিরপুরে বন্যার পানি ভেঙে চলছেন গ্রামবাসী।',
            ],
        ],
        [
            'key' => 'draft-voter-list', 'category' => 'politics', 'author' => 'rafiq', 'tags' => ['elections'],
            'status' => 'published', 'hours' => 6, 'views' => 7400, 'featured' => true,
            'en' => [
                'kicker' => 'Election',
                'title' => 'Draft voter list adds 1.2 crore new names, EC says',
                'summary' => 'Citizens have until the end of the month to check entries and file claims or objections at upazila election offices or online.',
                'body' => [
                    'The Election Commission has published the draft electoral roll with about 1.2 crore new voters, most of them young people who turned 18 since the last update.',
                    "Citizens can check their entries at upazila election offices or through the commission's website and SMS service, and file claims, objections or correction requests until the end of the month.",
                    '## Women still under-registered',
                    'Commission figures show women make up 49 percent of the draft list, slightly below their share of the adult population. Officials said special registration camps would be held in garment-factory areas and char regions where the gap is widest.',
                    'Political parties have been invited to send observers to the verification process. The final roll is due to be published early next year.',
                ],
                'caption' => 'A voter checks her details at an upazila election office.',
            ],
            'bn' => [
                'kicker' => 'নির্বাচন',
                'title' => 'খসড়া ভোটার তালিকায় যুক্ত হলো ১ কোটি ২০ লাখ নতুন নাম',
                'summary' => 'মাসের শেষ পর্যন্ত উপজেলা নির্বাচন কার্যালয়ে বা অনলাইনে তথ্য যাচাই করে দাবি-আপত্তি জানাতে পারবেন নাগরিকেরা।',
                'body' => [
                    'প্রায় ১ কোটি ২০ লাখ নতুন ভোটার যুক্ত করে খসড়া ভোটার তালিকা প্রকাশ করেছে নির্বাচন কমিশন। নতুনদের বেশির ভাগই গত হালনাগাদের পর ১৮ বছর পূর্ণ করা তরুণ।',
                    'নাগরিকেরা উপজেলা নির্বাচন কার্যালয়ে গিয়ে অথবা কমিশনের ওয়েবসাইট ও এসএমএস সেবার মাধ্যমে নিজের তথ্য যাচাই করতে পারবেন। মাসের শেষ দিন পর্যন্ত দাবি, আপত্তি ও সংশোধনের আবেদন নেওয়া হবে।',
                    '## এখনো পিছিয়ে নারী ভোটার',
                    'কমিশনের হিসাবে খসড়া তালিকায় নারী ভোটার ৪৯ শতাংশ, যা প্রাপ্তবয়স্ক জনসংখ্যায় তাঁদের অংশের চেয়ে কিছুটা কম। কর্মকর্তারা জানান, যেসব পোশাকশিল্প এলাকা ও চরাঞ্চলে এই ব্যবধান সবচেয়ে বেশি, সেখানে বিশেষ নিবন্ধন ক্যাম্প করা হবে।',
                    'যাচাই প্রক্রিয়ায় পর্যবেক্ষক পাঠাতে রাজনৈতিক দলগুলোকে আমন্ত্রণ জানানো হয়েছে। আগামী বছরের শুরুতে চূড়ান্ত তালিকা প্রকাশের কথা রয়েছে।',
                ],
                'caption' => 'উপজেলা নির্বাচন কার্যালয়ে নিজের তথ্য যাচাই করছেন এক নারী ভোটার।',
            ],
        ],
        [
            'key' => 'upazila-budget-hearings', 'category' => 'politics', 'author' => 'rafiq', 'tags' => ['local-government'],
            'status' => 'review', 'hours' => 0, 'views' => 0,
            'en' => [
                'kicker' => 'Local government',
                'title' => 'Upazila councils to hold open budget hearings for the first time',
                'summary' => "Residents will be able to question spending plans before councils approve next year's budgets, under new guidelines from the local government division.",
                'body' => [
                    "Upazila councils across the country will hold public budget hearings before approving next year's spending plans, under guidelines issued by the local government division this week.",
                    'Each council must publish its draft budget on its notice board and website at least 15 days before the hearing, and record the questions raised by residents in the meeting minutes.',
                    'Governance researchers said the move could make it easier to track money for rural roads, schools and health centres, but warned that hearings would only matter if councils published how they responded.',
                    'The first hearings are expected in February, after training for council members and officials.',
                ],
                'caption' => 'Residents attend a meeting at an upazila council hall.',
            ],
            'bn' => [
                'kicker' => 'স্থানীয় সরকার',
                'title' => 'প্রথমবারের মতো উন্মুক্ত বাজেট শুনানি করবে উপজেলা পরিষদ',
                'summary' => 'স্থানীয় সরকার বিভাগের নতুন নির্দেশিকা অনুযায়ী, বাজেট অনুমোদনের আগে ব্যয়ের পরিকল্পনা নিয়ে প্রশ্ন তুলতে পারবেন এলাকাবাসী।',
                'body' => [
                    'আগামী বছরের ব্যয় পরিকল্পনা অনুমোদনের আগে দেশের সব উপজেলা পরিষদকে উন্মুক্ত বাজেট শুনানি করতে হবে। এ সপ্তাহে স্থানীয় সরকার বিভাগ এ বিষয়ে নির্দেশিকা জারি করেছে।',
                    'শুনানির অন্তত ১৫ দিন আগে প্রতিটি পরিষদকে নোটিশ বোর্ড ও ওয়েবসাইটে খসড়া বাজেট প্রকাশ করতে হবে। এলাকাবাসীর তোলা প্রশ্নগুলো সভার কার্যবিবরণীতে লিপিবদ্ধ করতে হবে।',
                    'সুশাসন নিয়ে কাজ করা গবেষকেরা বলছেন, এতে গ্রামীণ সড়ক, বিদ্যালয় ও স্বাস্থ্যকেন্দ্রের বরাদ্দ নজরে রাখা সহজ হবে। তবে প্রশ্নের জবাবে পরিষদ কী করল, তা প্রকাশ না করলে শুনানির সুফল মিলবে না বলেও সতর্ক করেছেন তাঁরা।',
                    'পরিষদ সদস্য ও কর্মকর্তাদের প্রশিক্ষণের পর ফেব্রুয়ারিতে প্রথম শুনানিগুলো হওয়ার কথা।',
                ],
                'caption' => 'উপজেলা পরিষদ মিলনায়তনে একটি সভায় এলাকাবাসী।',
            ],
        ],
        [
            'key' => 'climate-talks-loss-damage', 'category' => 'world', 'author' => 'nasrin', 'tags' => ['climate-change'],
            'status' => 'published', 'hours' => 20, 'views' => 3300,
            'en' => [
                'kicker' => 'Climate',
                'title' => 'Climate talks end with new pledges for countries hit by disasters',
                'summary' => 'Negotiators agreed to scale up the loss-and-damage fund, but vulnerable nations say the amounts still fall far short of the need.',
                'body' => [
                    'Global climate talks closed on Saturday with fresh pledges to the fund that helps poorer countries recover from floods, cyclones and droughts, after negotiations ran more than a day past schedule.',
                    'Delegates agreed to make it easier for frontline communities to apply for money directly, a demand pushed by low-lying nations including Bangladesh.',
                    "## 'A step, not a solution'",
                    'Climate-vulnerable countries welcomed the agreement but said the money pledged so far covers only a fraction of the losses they already face each year. Observers noted that the text again stopped short of a firm timetable for cutting fossil fuel use.',
                    'The next round of talks will focus on new national emission targets, which countries are expected to submit next year.',
                ],
                'caption' => 'Delegates in the plenary hall during the final session of the climate talks.',
            ],
            'bn' => [
                'kicker' => 'জলবায়ু',
                'title' => 'দুর্যোগে ক্ষতিগ্রস্ত দেশগুলোর জন্য নতুন প্রতিশ্রুতিতে শেষ হলো জলবায়ু সম্মেলন',
                'summary' => 'ক্ষয়ক্ষতি তহবিল বাড়াতে একমত হয়েছেন আলোচকেরা, তবে ঝুঁকিপূর্ণ দেশগুলো বলছে প্রয়োজনের তুলনায় তা এখনো অনেক কম।',
                'body' => [
                    'নির্ধারিত সময়ের এক দিনের বেশি আলোচনা গড়ানোর পর শনিবার শেষ হয়েছে বৈশ্বিক জলবায়ু সম্মেলন। বন্যা, ঘূর্ণিঝড় ও খরা থেকে দরিদ্র দেশগুলোর ঘুরে দাঁড়ানোর তহবিলে এসেছে নতুন প্রতিশ্রুতি।',
                    'দুর্যোগের সম্মুখসারির জনগোষ্ঠী যাতে সরাসরি অর্থের জন্য আবেদন করতে পারে, সে প্রক্রিয়া সহজ করতে একমত হয়েছেন প্রতিনিধিরা। বাংলাদেশসহ নিচু উপকূলের দেশগুলো এ দাবি জানিয়ে আসছিল।',
                    "## 'সমাধান নয়, একটি ধাপ'",
                    'জলবায়ু ঝুঁকিপূর্ণ দেশগুলো চুক্তিকে স্বাগত জানালেও বলেছে, এ পর্যন্ত প্রতিশ্রুত অর্থ প্রতিবছর তাদের ক্ষতির সামান্য অংশ মাত্র। পর্যবেক্ষকেরা বলছেন, জীবাশ্ম জ্বালানির ব্যবহার কমানোর সুনির্দিষ্ট সময়সূচি এবারও চূড়ান্ত পাঠে আসেনি।',
                    'পরবর্তী দফার আলোচনায় গুরুত্ব পাবে নতুন জাতীয় নিঃসরণ লক্ষ্যমাত্রা, যা আগামী বছর দেশগুলোর জমা দেওয়ার কথা।',
                ],
                'caption' => 'জলবায়ু সম্মেলনের সমাপনী অধিবেশনে প্রতিনিধিরা।',
            ],
        ],
        [
            'key' => 'rohingya-funding-gap', 'category' => 'world', 'author' => 'nasrin', 'tags' => ['rohingya', 'migration'],
            'status' => 'published', 'hours' => 30, 'views' => 5200, 'featured' => true,
            'en' => [
                'kicker' => 'Humanitarian',
                'title' => 'Funding gap threatens food rations for Rohingya refugees',
                'summary' => 'Aid agencies warn monthly food vouchers may be cut again early next year unless donors close a shortfall in the joint response plan.',
                'body' => [
                    "Aid agencies working in the Rohingya camps in Cox's Bazar have warned that monthly food assistance could be reduced again early next year because of a widening funding gap.",
                    'The joint response plan for the refugees has received less than half of the money it requested this year. Agencies said they had prioritised food, water and health care, but education and livelihood programmes had already been scaled back.',
                    'Camp health workers reported rising cases of malnutrition among children under five after the last reduction in rations, which was later reversed when new funds arrived.',
                    'Bangladesh hosts around a million Rohingya refugees who fled violence in Myanmar. Officials in Dhaka have repeatedly urged the international community to share the burden and to create conditions for safe and voluntary return.',
                ],
                'caption' => "Refugees collect food supplies at a distribution centre in Ukhiya, Cox's Bazar.",
            ],
            'bn' => [
                'kicker' => 'মানবিক সহায়তা',
                'title' => 'তহবিল–সংকটে রোহিঙ্গাদের খাদ্য সহায়তা কমার শঙ্কা',
                'summary' => 'দাতারা যৌথ সাড়াদান পরিকল্পনার ঘাটতি না মেটালে আগামী বছরের শুরুতে মাসিক খাদ্য ভাউচার আবার কমতে পারে বলে সতর্ক করেছে সহায়তা সংস্থাগুলো।',
                'body' => [
                    'কক্সবাজারের রোহিঙ্গা শিবিরে কাজ করা সহায়তা সংস্থাগুলো সতর্ক করেছে, তহবিল–ঘাটতি বাড়তে থাকায় আগামী বছরের শুরুতে মাসিক খাদ্য সহায়তা আবার কমানো হতে পারে।',
                    'রোহিঙ্গাদের জন্য যৌথ সাড়াদান পরিকল্পনায় এ বছর চাওয়া অর্থের অর্ধেকও আসেনি। সংস্থাগুলো জানিয়েছে, খাদ্য, পানি ও স্বাস্থ্যসেবাকে অগ্রাধিকার দেওয়া হয়েছে; তবে শিক্ষা ও জীবিকা কর্মসূচি এরই মধ্যে কাটছাঁট করতে হয়েছে।',
                    'শিবিরের স্বাস্থ্যকর্মীরা জানান, আগেরবার রেশন কমানোর পর পাঁচ বছরের কম বয়সী শিশুদের মধ্যে অপুষ্টি বেড়েছিল। পরে নতুন তহবিল আসায় সেই সিদ্ধান্ত প্রত্যাহার করা হয়।',
                    'মিয়ানমারে সহিংসতার মুখে পালিয়ে আসা প্রায় ১০ লাখ রোহিঙ্গাকে আশ্রয় দিয়েছে বাংলাদেশ। নিরাপদ ও স্বেচ্ছায় প্রত্যাবাসনের পরিবেশ তৈরি এবং দায়িত্ব ভাগাভাগির জন্য আন্তর্জাতিক সম্প্রদায়ের প্রতি বারবার আহ্বান জানিয়েছে ঢাকা।',
                ],
                'caption' => 'কক্সবাজারের উখিয়ায় একটি বিতরণকেন্দ্রে খাদ্যসামগ্রী নিচ্ছেন শরণার্থীরা।',
            ],
        ],
        [
            'key' => 'malaysia-digital-recruitment', 'category' => 'world', 'author' => 'nasrin', 'tags' => ['migration'],
            'status' => 'published', 'hours' => 48, 'views' => 2600,
            'en' => [
                'kicker' => 'Migration',
                'title' => 'Malaysia reopens hiring of foreign workers with a new digital system',
                'summary' => 'Recruiting agencies must register every job offer online, a change meant to curb the high fees migrant workers often pay to middlemen.',
                'body' => [
                    'Malaysia has reopened the recruitment of foreign workers for its construction, plantation and manufacturing sectors under a new online system that ties each visa to a verified job offer.',
                    'Under the rules, employers must register vacancies and wages on a government portal, and recruiting agencies in sending countries, including Bangladesh, can only process candidates against those listings.',
                    'Migrant rights groups said the system could reduce the fees workers pay to middlemen, which often run to several lakh taka, but stressed that enforcement in both countries would decide whether it worked.',
                    "Bangladesh's expatriates' welfare ministry said it would publish the list of approved agencies and set up help desks at district employment offices.",
                ],
                'caption' => 'Job seekers wait outside a district employment office.',
            ],
            'bn' => [
                'kicker' => 'প্রবাস',
                'title' => 'নতুন ডিজিটাল পদ্ধতিতে বিদেশি কর্মী নিয়োগ আবার চালু করল মালয়েশিয়া',
                'summary' => 'প্রতিটি চাকরির প্রস্তাব অনলাইনে নিবন্ধন করতে হবে রিক্রুটিং এজেন্সিগুলোকে; দালালদের কাছে কর্মীদের উচ্চ খরচ কমাতেই এই পরিবর্তন।',
                'body' => [
                    'নির্মাণ, বাগান ও উৎপাদন খাতে বিদেশি কর্মী নিয়োগ আবার চালু করেছে মালয়েশিয়া। নতুন অনলাইন পদ্ধতিতে প্রতিটি ভিসা যাচাই করা চাকরির প্রস্তাবের সঙ্গে যুক্ত থাকবে।',
                    'নিয়ম অনুযায়ী, নিয়োগকর্তাদের সরকারি পোর্টালে শূন্য পদ ও মজুরি নিবন্ধন করতে হবে। বাংলাদেশসহ কর্মী পাঠানো দেশগুলোর রিক্রুটিং এজেন্সি কেবল ওই তালিকার বিপরীতেই প্রার্থী পাঠাতে পারবে।',
                    'অভিবাসী অধিকার সংগঠনগুলো বলছে, এতে দালালদের পেছনে কর্মীদের কয়েক লাখ টাকা খরচ কমতে পারে। তবে দুই দেশেই নিয়ম কতটা কার্যকর হয়, তার ওপরই সাফল্য নির্ভর করবে।',
                    'অনুমোদিত এজেন্সির তালিকা প্রকাশ এবং জেলা কর্মসংস্থান অফিসে সহায়তা ডেস্ক খোলার কথা জানিয়েছে প্রবাসীকল্যাণ মন্ত্রণালয়।',
                ],
                'caption' => 'জেলা কর্মসংস্থান অফিসের সামনে অপেক্ষায় চাকরিপ্রত্যাশীরা।',
            ],
        ],
        [
            'key' => 'tigers-seal-odi-series', 'category' => 'cricket', 'author' => 'arif', 'tags' => ['cricket'],
            'status' => 'published', 'hours' => 9, 'views' => 11800, 'featured' => true,
            'en' => [
                'kicker' => 'Cricket',
                'title' => 'Tigers seal ODI series with a game to spare in Chattogram',
                'summary' => 'A century stand for the fourth wicket and a disciplined spin attack gave Bangladesh a 67-run win and an unbeatable 2-0 lead.',
                'body' => [
                    'Bangladesh sealed the three-match one-day series with a game to spare after a 67-run win at the Zahur Ahmed Chowdhury Stadium in Chattogram on Friday.',
                    'Put in to bat on a slow pitch, the hosts recovered from 61 for 3 through a 128-run stand for the fourth wicket, and the lower order added quick runs to reach 276 for 8.',
                    '## Spinners take control',
                    'The visitors were well placed at 120 for 2 before the spinners shared six wickets in the middle overs. They were bowled out for 209 in the 46th over.',
                    'The team management said it would give chances to two uncapped players in the final match on Monday.',
                ],
                'caption' => 'Bangladesh players celebrate a wicket in Chattogram.',
            ],
            'bn' => [
                'kicker' => 'ক্রিকেট',
                'title' => 'চট্টগ্রামে এক ম্যাচ হাতে রেখেই ওয়ানডে সিরিজ জিতল বাংলাদেশ',
                'summary' => 'চতুর্থ উইকেটে শতরানের জুটি আর স্পিনারদের নিয়ন্ত্রিত বোলিংয়ে ৬৭ রানের জয়ে ২–০তে এগিয়ে গেছে স্বাগতিকেরা।',
                'body' => [
                    'শুক্রবার চট্টগ্রামের জহুর আহমেদ চৌধুরী স্টেডিয়ামে ৬৭ রানে জিতে এক ম্যাচ হাতে রেখেই তিন ম্যাচের ওয়ানডে সিরিজ নিশ্চিত করেছে বাংলাদেশ।',
                    'মন্থর উইকেটে আগে ব্যাট করতে নেমে ৬১ রানে ৩ উইকেট হারিয়েছিল স্বাগতিকেরা। চতুর্থ উইকেটে ১২৮ রানের জুটিতে সেই চাপ সামলে ওঠে দল; শেষ দিকের দ্রুত রানে সংগ্রহ দাঁড়ায় ৮ উইকেটে ২৭৬।',
                    '## নিয়ন্ত্রণ নেন স্পিনাররা',
                    '২ উইকেটে ১২০ রান তুলে ভালো অবস্থানে ছিল সফরকারীরা। কিন্তু মাঝের ওভারগুলোতে স্পিনাররা ভাগাভাগি করে নেন ছয় উইকেট। ৪৬তম ওভারে ২০৯ রানে অলআউট হয় তারা।',
                    'সোমবারের শেষ ম্যাচে অভিষেক না হওয়া দুই খেলোয়াড়কে সুযোগ দেওয়ার কথা জানিয়েছে টিম ম্যানেজমেন্ট।',
                ],
                'caption' => 'চট্টগ্রামে উইকেট পাওয়ার পর বাংলাদেশ দলের উদ্‌যাপন।',
            ],
        ],
        [
            'key' => 'dhaka-derby-draw', 'category' => 'football', 'author' => 'arif', 'tags' => ['football', 'dhaka'],
            'status' => 'published', 'hours' => 26, 'views' => 4800,
            'en' => [
                'kicker' => 'Football',
                'title' => 'Late equaliser keeps league leaders unbeaten in Dhaka derby',
                'summary' => 'A stoppage-time header earned a 1-1 draw in front of a packed crowd, leaving the title race three points wide.',
                'body' => [
                    "A header three minutes into stoppage time rescued a 1-1 draw for the league leaders in Saturday's Dhaka derby, keeping their unbeaten run alive in front of a near-capacity crowd at the national stadium.",
                    'The home side had gone ahead early in the second half through a low shot from the edge of the box and defended deep for most of the remaining time.',
                    'The result leaves the leaders three points clear at the top after nine rounds. Both coaches praised the atmosphere, the biggest crowd of the season so far.',
                    'The league breaks for two weeks for international fixtures before resuming next month.',
                ],
                'caption' => 'Players challenge for a header during the Dhaka derby.',
            ],
            'bn' => [
                'kicker' => 'ফুটবল',
                'title' => 'শেষ মুহূর্তের গোলে ঢাকা ডার্বিতে অপরাজিতই থাকল শীর্ষ দল',
                'summary' => 'যোগ করা সময়ের হেডে ১–১ গোলে ড্র; শিরোপা লড়াইয়ে ব্যবধান থাকল তিন পয়েন্টের।',
                'body' => [
                    'যোগ করা সময়ের তৃতীয় মিনিটে হেডে গোল করে শনিবারের ঢাকা ডার্বিতে ১–১ গোলে ড্র করেছে লিগের শীর্ষ দল। প্রায় ভরা জাতীয় স্টেডিয়ামে অপরাজিত থাকার ধারা ধরে রেখেছে তারা।',
                    'দ্বিতীয়ার্ধের শুরুতে বক্সের বাইরে থেকে নিচু শটে এগিয়ে গিয়েছিল স্বাগতিক দল। বাকি সময়ের বেশির ভাগটাই তারা রক্ষণে মনোযোগ দিয়ে কাটিয়েছে।',
                    'নয় রাউন্ড শেষে শীর্ষ দল তিন পয়েন্টে এগিয়ে আছে। মৌসুমের সবচেয়ে বেশি দর্শকের উপস্থিতি আর গ্যালারির আবহের প্রশংসা করেছেন দুই দলের কোচই।',
                    'আন্তর্জাতিক ম্যাচের জন্য দুই সপ্তাহ বিরতির পর আগামী মাসে আবার শুরু হবে লিগ।',
                ],
                'caption' => 'ঢাকা ডার্বিতে হেডের লড়াইয়ে দুই দলের খেলোয়াড়েরা।',
            ],
        ],
        [
            'key' => 'national-school-games', 'category' => 'sports', 'author' => 'arif', 'tags' => ['athletics', 'schools'],
            'status' => 'scheduled', 'hours' => 8, 'views' => 0,
            'en' => [
                'kicker' => 'Athletics',
                'title' => 'National school games open with a record 3,000 athletes',
                'summary' => 'Under-17 sprinters and swimmers from all eight divisions will compete over five days in Rajshahi.',
                'body' => [
                    'The national school and madrasa games begin in Rajshahi on Sunday with a record 3,000 athletes from all eight divisions taking part.',
                    'Competitions in athletics, swimming, kabaddi and football will run over five days. Federation coaches will watch the finals to pick talent for national age-group camps.',
                    'Organisers said the number of girls taking part had doubled in three years, with the biggest rise in athletics and swimming.',
                ],
                'caption' => 'Young sprinters at the start line during a heat.',
            ],
            'bn' => [
                'kicker' => 'অ্যাথলেটিকস',
                'title' => 'রেকর্ড ৩ হাজার ক্রীড়াবিদ নিয়ে শুরু হচ্ছে জাতীয় স্কুল ক্রীড়া',
                'summary' => 'আট বিভাগের অনূর্ধ্ব–১৭ স্প্রিন্টার ও সাঁতারুরা রাজশাহীতে পাঁচ দিন ধরে প্রতিযোগিতা করবে।',
                'body' => [
                    'আট বিভাগের রেকর্ড ৩ হাজার ক্রীড়াবিদের অংশগ্রহণে রোববার রাজশাহীতে শুরু হচ্ছে জাতীয় স্কুল ও মাদ্রাসা ক্রীড়া প্রতিযোগিতা।',
                    'পাঁচ দিনে অ্যাথলেটিকস, সাঁতার, কাবাডি ও ফুটবলের লড়াই হবে। বয়সভিত্তিক জাতীয় ক্যাম্পের জন্য প্রতিভা বাছাই করতে ফাইনালগুলোয় উপস্থিত থাকবেন বিভিন্ন ফেডারেশনের কোচরা।',
                    'আয়োজকেরা জানিয়েছেন, তিন বছরে মেয়েদের অংশগ্রহণ দ্বিগুণ হয়েছে; সবচেয়ে বেশি বেড়েছে অ্যাথলেটিকস ও সাঁতারে।',
                ],
                'caption' => 'হিটের শুরুতে স্টার্টিং লাইনে তরুণ দৌড়বিদেরা।',
            ],
        ],
        [
            'key' => 'inflation-eases-november', 'category' => 'business', 'author' => 'tahmina', 'tags' => ['inflation', 'agriculture'],
            'status' => 'published', 'hours' => 12, 'views' => 6900, 'featured' => true,
            'en' => [
                'kicker' => 'Economy',
                'title' => 'Inflation eases for a third month as food prices cool',
                'summary' => 'Prices rose 8.9 percent year on year in November, down from 9.4 percent in October, helped by a good aman harvest and cheaper vegetables.',
                'body' => [
                    'Inflation in Bangladesh eased for a third straight month in November as food prices cooled after the aman harvest, according to figures from the statistics bureau.',
                    'Prices rose 8.9 percent from a year earlier, down from 9.4 percent in October. Food inflation fell to 9.1 percent, while non-food inflation was little changed at 8.7 percent.',
                    '## Still above target',
                    "Economists said the trend was encouraging but that inflation remained well above the central bank's target. They pointed to rice and edible oil import costs and the exchange rate as the main risks in the coming months.",
                    '- Overall inflation: 8.9% (October: 9.4%)|Food: 9.1% (October: 10.2%)|Non-food: 8.7% (October: 8.6%)',
                    'The central bank is due to announce its monetary policy for the second half of the fiscal year next month.',
                ],
                'caption' => 'Shoppers buy winter vegetables at Karwan Bazar in Dhaka.',
            ],
            'bn' => [
                'kicker' => 'অর্থনীতি',
                'title' => 'খাদ্যপণ্যের দাম কমায় টানা তৃতীয় মাসে কমল মূল্যস্ফীতি',
                'summary' => 'নভেম্বরে মূল্যস্ফীতি ছিল ৮ দশমিক ৯ শতাংশ, অক্টোবরে যা ছিল ৯ দশমিক ৪; আমনের ভালো ফলন ও সবজির দাম কমায় স্বস্তি।',
                'body' => [
                    'পরিসংখ্যান ব্যুরোর তথ্য অনুযায়ী, আমন ধান ওঠার পর খাদ্যপণ্যের দাম কমে আসায় নভেম্বরে টানা তৃতীয় মাসের মতো মূল্যস্ফীতি কমেছে।',
                    'গত বছরের একই সময়ের তুলনায় দাম বেড়েছে ৮ দশমিক ৯ শতাংশ, অক্টোবরে যা ছিল ৯ দশমিক ৪ শতাংশ। খাদ্য মূল্যস্ফীতি নেমেছে ৯ দশমিক ১ শতাংশে; খাদ্যবহির্ভূত মূল্যস্ফীতি প্রায় অপরিবর্তিত, ৮ দশমিক ৭ শতাংশ।',
                    '## লক্ষ্যমাত্রার চেয়ে এখনো বেশি',
                    'অর্থনীতিবিদেরা বলছেন, প্রবণতা আশাব্যঞ্জক হলেও মূল্যস্ফীতি এখনো কেন্দ্রীয় ব্যাংকের লক্ষ্যমাত্রার অনেক ওপরে। সামনের মাসগুলোতে চাল ও ভোজ্যতেলের আমদানি খরচ এবং বিনিময় হারকে বড় ঝুঁকি হিসেবে দেখছেন তাঁরা।',
                    '- সার্বিক মূল্যস্ফীতি: ৮.৯% (অক্টোবর: ৯.৪%)|খাদ্য: ৯.১% (অক্টোবর: ১০.২%)|খাদ্যবহির্ভূত: ৮.৭% (অক্টোবর: ৮.৬%)',
                    'অর্থবছরের দ্বিতীয়ার্ধের মুদ্রানীতি আগামী মাসে ঘোষণা করবে কেন্দ্রীয় ব্যাংক।',
                ],
                'caption' => 'ঢাকার কারওয়ান বাজারে শীতের সবজি কিনছেন ক্রেতারা।',
            ],
        ],
        [
            'key' => 'garment-exports-winter', 'category' => 'business', 'author' => 'tahmina', 'tags' => ['exports', 'garments'],
            'status' => 'published', 'hours' => 40, 'views' => 2900,
            'en' => [
                'kicker' => 'Exports',
                'title' => 'Garment exports climb 11 percent on strong winter orders',
                'summary' => 'Knitwear led the growth as European buyers restocked, though factory owners warn that higher gas prices are squeezing margins.',
                'body' => [
                    "Bangladesh's garment exports rose 11 percent year on year last month, driven by winter orders from European buyers, according to export promotion figures.",
                    'Knitwear shipments grew faster than woven garments, and exports to non-traditional markets such as Japan, Australia and India also rose.',
                    'Factory owners said the order pipeline looked healthy until March, but warned that gas shortages and higher energy prices were raising costs and delaying shipments at some mills.',
                    'Labour rights groups called on brands to share the higher costs rather than pass them on to workers through longer hours.',
                ],
                'caption' => 'Workers on a production line at a knitwear factory in Gazipur.',
            ],
            'bn' => [
                'kicker' => 'রপ্তানি',
                'title' => 'শীতের ক্রয়াদেশে পোশাক রপ্তানি বাড়ল ১১ শতাংশ',
                'summary' => 'ইউরোপের ক্রেতাদের চাহিদায় নিটওয়্যার এগিয়ে, তবে গ্যাসের বাড়তি দামে মুনাফা কমছে বলে জানাচ্ছেন কারখানামালিকেরা।',
                'body' => [
                    'রপ্তানি উন্নয়ন ব্যুরোর তথ্য অনুযায়ী, ইউরোপের ক্রেতাদের শীতের ক্রয়াদেশে গত মাসে তৈরি পোশাক রপ্তানি আগের বছরের একই সময়ের তুলনায় ১১ শতাংশ বেড়েছে।',
                    'ওভেনের চেয়ে নিটওয়্যারের রপ্তানি বেশি বেড়েছে। জাপান, অস্ট্রেলিয়া ও ভারতের মতো অপ্রচলিত বাজারেও রপ্তানি বেড়েছে।',
                    'কারখানামালিকেরা বলছেন, মার্চ পর্যন্ত ক্রয়াদেশের অবস্থা ভালো। তবে গ্যাস–সংকট ও জ্বালানির বাড়তি দামে খরচ বাড়ছে, কিছু কারখানায় চালান পাঠাতে দেরি হচ্ছে।',
                    'বাড়তি খরচ শ্রমিকদের ঘাড়ে না চাপিয়ে ব্র্যান্ডগুলোকে ভাগ নিতে আহ্বান জানিয়েছে শ্রম অধিকার সংগঠনগুলো।',
                ],
                'caption' => 'গাজীপুরের একটি নিটওয়্যার কারখানায় কাজ করছেন শ্রমিকেরা।',
            ],
        ],
        [
            'key' => 'sme-loans-15-days', 'category' => 'banking', 'author' => 'tahmina', 'tags' => ['banking'],
            'status' => 'archived', 'hours' => 400, 'views' => 1500,
            'en' => [
                'kicker' => 'Banking',
                'title' => 'Banks told to clear small business loan applications within 15 days',
                'summary' => "The central bank's new instruction also caps processing fees for cottage, micro and small enterprises.",
                'body' => [
                    'Banks must decide on loan applications from cottage, micro and small enterprises within 15 working days, the central bank said in a circular issued on Wednesday.',
                    'The instruction also caps processing fees for loans up to 50 lakh taka and asks banks to publish the documents they require on their websites.',
                    'Small business associations welcomed the move, saying long delays had pushed many entrepreneurs towards informal lenders charging much higher interest.',
                ],
                'caption' => 'A small workshop owner at work in Old Dhaka.',
            ],
            'bn' => [
                'kicker' => 'ব্যাংক',
                'title' => 'ক্ষুদ্র উদ্যোক্তার ঋণ আবেদন ১৫ দিনে নিষ্পত্তির নির্দেশ',
                'summary' => 'কুটির, অতিক্ষুদ্র ও ক্ষুদ্র উদ্যোগের ঋণে প্রক্রিয়াকরণ ফির সীমাও বেঁধে দিয়েছে কেন্দ্রীয় ব্যাংক।',
                'body' => [
                    'কুটির, অতিক্ষুদ্র ও ক্ষুদ্র উদ্যোগের ঋণ আবেদন ১৫ কর্মদিবসের মধ্যে নিষ্পত্তি করতে হবে। বুধবার এক প্রজ্ঞাপনে ব্যাংকগুলোকে এ নির্দেশ দিয়েছে কেন্দ্রীয় ব্যাংক।',
                    '৫০ লাখ টাকা পর্যন্ত ঋণে প্রক্রিয়াকরণ ফির সীমা বেঁধে দেওয়া হয়েছে। কোন কোন কাগজপত্র লাগবে, তা ওয়েবসাইটে প্রকাশ করতে বলা হয়েছে ব্যাংকগুলোকে।',
                    'ক্ষুদ্র ব্যবসায়ীদের সংগঠনগুলো সিদ্ধান্তকে স্বাগত জানিয়ে বলেছে, দীর্ঘসূত্রতার কারণে অনেক উদ্যোক্তা চড়া সুদের অনানুষ্ঠানিক ঋণের দিকে ঝুঁকছিলেন।',
                ],
                'caption' => 'পুরান ঢাকায় নিজের কারখানায় কাজ করছেন এক ক্ষুদ্র উদ্যোক্তা।',
            ],
        ],
        [
            'key' => 'mobile-wallets-record', 'category' => 'technology', 'author' => 'imran', 'tags' => ['fintech', 'banking'],
            'status' => 'published', 'hours' => 15, 'views' => 7800, 'featured' => true,
            'en' => [
                'kicker' => 'Fintech',
                'title' => 'Mobile wallet payments cross Tk 4,000 crore a day for the first time',
                'summary' => 'Merchant payments and utility bills are driving growth as more small shops accept QR codes.',
                'body' => [
                    'Daily transactions through mobile financial services crossed Tk 4,000 crore for the first time last month, central bank data show, as more shops and service providers accepted digital payments.',
                    'Cash-in and cash-out still make up the largest share, but merchant payments grew fastest, rising by nearly half in a year. Utility bills, school fees and ride fares are also increasingly paid by phone.',
                    '## Interoperable QR codes',
                    'Industry officials credited the national QR standard, which lets customers of any wallet or bank app pay at the same counter. Around three lakh small merchants now display the codes.',
                    'Consumer groups urged providers to cut cash-out charges and tighten protection against fraud calls, which remain the most common complaint.',
                ],
                'caption' => 'A customer pays by scanning a QR code at a grocery shop.',
            ],
            'bn' => [
                'kicker' => 'ফিনটেক',
                'title' => 'মোবাইল ওয়ালেটে দৈনিক লেনদেন প্রথমবার ৪ হাজার কোটি টাকা ছাড়াল',
                'summary' => 'দোকানে কিউআর কোডে কেনাকাটা আর পরিষেবা বিল পরিশোধে দ্রুত বাড়ছে লেনদেন।',
                'body' => [
                    'কেন্দ্রীয় ব্যাংকের তথ্য অনুযায়ী, গত মাসে মোবাইল আর্থিক সেবায় দৈনিক লেনদেন প্রথমবারের মতো ৪ হাজার কোটি টাকা ছাড়িয়েছে। আরও বেশি দোকান ও সেবাদাতা ডিজিটাল পেমেন্ট নেওয়ায় এই প্রবৃদ্ধি।',
                    'এখনো ক্যাশ–ইন ও ক্যাশ–আউটই লেনদেনের বড় অংশ। তবে মার্চেন্ট পেমেন্ট বেড়েছে সবচেয়ে দ্রুত, এক বছরে প্রায় দেড় গুণ। পরিষেবা বিল, স্কুলের বেতন ও যাতায়াত ভাড়াও এখন বেশি পরিশোধ হচ্ছে ফোনে।',
                    '## এক কিউআরে সব ওয়ালেট',
                    'খাতসংশ্লিষ্টরা বলছেন, জাতীয় কিউআর মানদণ্ড চালু হওয়ায় যেকোনো ওয়ালেট বা ব্যাংক অ্যাপের গ্রাহক একই কাউন্টারে টাকা দিতে পারছেন। প্রায় ৩ লাখ ক্ষুদ্র ব্যবসায়ী এখন এই কোড ব্যবহার করছেন।',
                    'ক্যাশ–আউট চার্জ কমানো এবং প্রতারণামূলক ফোনকল থেকে সুরক্ষা জোরদারের দাবি জানিয়েছে ভোক্তা সংগঠনগুলো; গ্রাহকদের অভিযোগের শীর্ষে এখনো এই প্রতারণা।',
                ],
                'caption' => 'মুদিদোকানে কিউআর কোড স্ক্যান করে দাম পরিশোধ করছেন এক ক্রেতা।',
            ],
        ],
        [
            'key' => 'open-bangla-speech-model', 'category' => 'technology', 'author' => 'imran', 'tags' => ['artificial-intelligence'],
            'status' => 'published', 'hours' => 33, 'views' => 4100,
            'en' => [
                'kicker' => 'Artificial intelligence',
                'title' => 'University lab releases open Bangla speech model for public services',
                'summary' => 'Researchers say the model understands regional accents better than existing tools and can be used free of charge by government and non-profit services.',
                'body' => [
                    'A university research lab in Dhaka has released an open-source speech recognition model for Bangla, trained on thousands of hours of recordings from all 64 districts.',
                    'The researchers said the model makes fewer errors with regional accents than the commercial tools they tested, particularly for speakers from Chattogram, Sylhet and the northern districts.',
                    'The model and its documentation are free to use for public-service and non-profit projects, such as helplines and agricultural advice services.',
                    'Privacy experts welcomed the release but said voice data collected through such services must be stored securely and deleted when no longer needed.',
                ],
                'caption' => 'Researchers test the speech model in a university lab.',
            ],
            'bn' => [
                'kicker' => 'কৃত্রিম বুদ্ধিমত্তা',
                'title' => 'সরকারি সেবার জন্য উন্মুক্ত বাংলা স্পিচ মডেল আনল বিশ্ববিদ্যালয়ের গবেষণাগার',
                'summary' => 'গবেষকেরা বলছেন, আঞ্চলিক উচ্চারণ এটি প্রচলিত টুলের চেয়ে ভালো বোঝে; সরকারি ও অলাভজনক সেবায় বিনা মূল্যে ব্যবহার করা যাবে।',
                'body' => [
                    '৬৪ জেলার হাজার হাজার ঘণ্টার কথোপকথনের রেকর্ডিং দিয়ে প্রশিক্ষিত একটি উন্মুক্ত বাংলা কণ্ঠস্বর শনাক্তকরণ মডেল প্রকাশ করেছে ঢাকার একটি বিশ্ববিদ্যালয়ের গবেষণাগার।',
                    'গবেষকেরা জানান, পরীক্ষা করা বাণিজ্যিক টুলগুলোর তুলনায় আঞ্চলিক উচ্চারণে, বিশেষ করে চট্টগ্রাম, সিলেট ও উত্তরাঞ্চলের বক্তাদের ক্ষেত্রে মডেলটির ভুল কম।',
                    'হেল্পলাইন ও কৃষি পরামর্শ সেবার মতো জনসেবা এবং অলাভজনক প্রকল্পে মডেল ও এর নথিপত্র বিনা মূল্যে ব্যবহার করা যাবে।',
                    'তথ্য সুরক্ষা বিশেষজ্ঞেরা উদ্যোগকে স্বাগত জানিয়ে বলেছেন, এসব সেবায় সংগ্রহ করা কণ্ঠের তথ্য নিরাপদে সংরক্ষণ করতে হবে এবং প্রয়োজন ফুরালে মুছে ফেলতে হবে।',
                ],
                'caption' => 'বিশ্ববিদ্যালয়ের গবেষণাগারে স্পিচ মডেল পরীক্ষা করছেন গবেষকেরা।',
            ],
        ],
        [
            'key' => 'agritech-seed-funding', 'category' => 'technology', 'author' => 'imran', 'tags' => ['startups', 'agriculture'],
            'status' => 'draft', 'hours' => 0, 'views' => 0,
            'en' => [
                'kicker' => 'Startups',
                'title' => 'Agri-tech startup raises seed funding to link farmers with city buyers',
                'summary' => 'The platform lets farmers in the north list produce by phone and promises payment within 48 hours.',
                'body' => [
                    'A Rangpur-based agri-tech startup has raised seed funding from local and regional investors to expand its platform connecting vegetable farmers directly with city wholesalers and supermarkets.',
                    'Farmers list their produce through a voice call or a simple app, and the company collects it from village hubs. It says farmers are paid within 48 hours.',
                    'The company plans to use the money to open cold-storage points in three more districts, where post-harvest losses are high.',
                ],
                'caption' => 'Farmers bring vegetables to a collection hub in Rangpur.',
            ],
            'bn' => [
                'kicker' => 'স্টার্টআপ',
                'title' => 'কৃষক ও শহরের ক্রেতাকে যুক্ত করতে বিনিয়োগ পেল কৃষিপ্রযুক্তি স্টার্টআপ',
                'summary' => 'উত্তরাঞ্চলের কৃষকেরা ফোনেই পণ্যের তালিকা দিতে পারবেন, ৪৮ ঘণ্টার মধ্যে মিলবে টাকা।',
                'body' => [
                    'সবজিচাষিদের সরাসরি শহরের পাইকার ও সুপারশপের সঙ্গে যুক্ত করার প্ল্যাটফর্ম সম্প্রসারণে দেশি ও আঞ্চলিক বিনিয়োগকারীদের কাছ থেকে প্রাথমিক বিনিয়োগ পেয়েছে রংপুরভিত্তিক একটি কৃষিপ্রযুক্তি স্টার্টআপ।',
                    'কৃষকেরা ফোনকল বা সহজ একটি অ্যাপের মাধ্যমে পণ্যের তালিকা দেন; প্রতিষ্ঠানটি গ্রামের সংগ্রহকেন্দ্র থেকে তা তুলে নেয়। ৪৮ ঘণ্টার মধ্যে কৃষকের টাকা পরিশোধ করা হয় বলে দাবি প্রতিষ্ঠানটির।',
                    'যেসব জেলায় ফসল তোলার পর অপচয় বেশি, এমন আরও তিন জেলায় হিমাগার স্থাপনে এই অর্থ ব্যবহার করা হবে।',
                ],
                'caption' => 'রংপুরে একটি সংগ্রহকেন্দ্রে সবজি নিয়ে আসছেন কৃষকেরা।',
            ],
        ],
        [
            'key' => 'hsc-results', 'category' => 'education', 'author' => 'rumana', 'tags' => ['exams', 'schools'],
            'status' => 'published', 'hours' => 4, 'views' => 10400, 'breaking' => true,
            'en' => [
                'kicker' => 'Exam results',
                'title' => 'HSC results published: pass rate rises, girls ahead again',
                'summary' => 'About 78 percent of candidates passed the higher secondary exams, with girls outperforming boys for the sixth year in a row.',
                'body' => [
                    "Results of this year's Higher Secondary Certificate and equivalent exams were published on Thursday, with 78 percent of candidates passing, up from 75 percent last year.",
                    'Girls outperformed boys in both the pass rate and the number of top GPA-5 grades, continuing a trend of recent years. Results improved most in the Rajshahi and Mymensingh boards.',
                    '## How to check results',
                    "- By SMS: type the board name, roll number and year and send it to the published short code|Online: on the education boards' results website|At school: from the candidate's college or exam centre",
                    'Students who want their scripts re-examined can apply from Friday for one week through their mobile operator.',
                ],
                'caption' => 'Students celebrate their results at a college in Dhaka.',
            ],
            'bn' => [
                'kicker' => 'পরীক্ষার ফল',
                'title' => 'এইচএসসির ফল প্রকাশ: পাসের হার বেড়েছে, এবারও এগিয়ে মেয়েরা',
                'summary' => 'উচ্চমাধ্যমিক পরীক্ষায় পাস করেছেন প্রায় ৭৮ শতাংশ পরীক্ষার্থী; টানা ষষ্ঠ বছরের মতো ছেলেদের ছাড়িয়ে গেছে মেয়েরা।',
                'body' => [
                    'বৃহস্পতিবার এ বছরের উচ্চমাধ্যমিক সার্টিফিকেট (এইচএসসি) ও সমমানের পরীক্ষার ফল প্রকাশ করা হয়েছে। পাসের হার ৭৮ শতাংশ, গত বছর যা ছিল ৭৫ শতাংশ।',
                    'পাসের হার ও জিপিএ–৫ দুটিতেই ছেলেদের চেয়ে এগিয়ে মেয়েরা; গত কয়েক বছরের ধারা এবারও অব্যাহত। ফলাফলে সবচেয়ে বেশি উন্নতি হয়েছে রাজশাহী ও ময়মনসিংহ বোর্ডে।',
                    '## যেভাবে জানা যাবে ফল',
                    '- এসএমএসে: বোর্ডের নাম, রোল নম্বর ও সাল লিখে নির্ধারিত শর্ট কোডে পাঠাতে হবে|অনলাইনে: শিক্ষা বোর্ডগুলোর ফলাফলের ওয়েবসাইটে|প্রতিষ্ঠানে: নিজ কলেজ বা পরীক্ষাকেন্দ্র থেকে',
                    'খাতা পুনর্নিরীক্ষণ করতে চাইলে শুক্রবার থেকে এক সপ্তাহ মোবাইল অপারেটরের মাধ্যমে আবেদন করা যাবে।',
                ],
                'caption' => 'ঢাকার একটি কলেজে ফল প্রকাশের পর শিক্ষার্থীদের উচ্ছ্বাস।',
            ],
        ],
        [
            'key' => 'solar-digital-classrooms', 'category' => 'education', 'author' => 'rumana', 'tags' => ['schools'],
            'status' => 'published', 'hours' => 56, 'views' => 2200,
            'en' => [
                'kicker' => 'Schools',
                'title' => 'Solar-powered digital classrooms reach 500 rural schools',
                'summary' => 'Teachers in char and haor areas say the classrooms keep lessons going during power cuts and help students who missed school during floods.',
                'body' => [
                    'Five hundred primary schools in char, haor and hill areas now have solar-powered digital classrooms, the primary education directorate said, with another 700 due by the end of next year.',
                    'Each classroom has a projector, a laptop loaded with offline lessons that follow the national curriculum, and batteries that last a full school day.',
                    'Teachers said the lessons helped students catch up after flood closures. "Children who missed weeks of school can watch the lessons again," said Shirin Akter, head teacher of a school in Kurigram.',
                    'Education researchers said the programme should be judged on learning outcomes, not equipment, and called for regular training for teachers.',
                ],
                'caption' => 'Pupils follow a lesson in a solar-powered classroom in Kurigram.',
            ],
            'bn' => [
                'kicker' => 'বিদ্যালয়',
                'title' => '৫০০ গ্রামীণ বিদ্যালয়ে পৌঁছাল সৌরচালিত ডিজিটাল ক্লাসরুম',
                'summary' => 'চর ও হাওরাঞ্চলের শিক্ষকেরা বলছেন, বিদ্যুৎ না থাকলেও এখন পাঠদান চলে, বন্যায় পিছিয়ে পড়া শিক্ষার্থীরাও সুবিধা পাচ্ছে।',
                'body' => [
                    'চর, হাওর ও পাহাড়ি এলাকার ৫০০টি প্রাথমিক বিদ্যালয়ে এখন সৌরচালিত ডিজিটাল ক্লাসরুম রয়েছে বলে জানিয়েছে প্রাথমিক শিক্ষা অধিদপ্তর। আগামী বছরের শেষ নাগাদ আরও ৭০০ বিদ্যালয়ে এটি পৌঁছানোর কথা।',
                    'প্রতিটি ক্লাসরুমে আছে একটি প্রজেক্টর, জাতীয় শিক্ষাক্রম অনুযায়ী অফলাইন পাঠ রাখা একটি ল্যাপটপ এবং পুরো স্কুলদিবস চলার মতো ব্যাটারি।',
                    'শিক্ষকেরা জানান, বন্যায় স্কুল বন্ধ থাকার পর শিক্ষার্থীদের পিছিয়ে পড়া পূরণে এই পাঠ কাজে লাগছে। কুড়িগ্রামের একটি বিদ্যালয়ের প্রধান শিক্ষক শিরিন আক্তার বলেন, "যারা কয়েক সপ্তাহ স্কুলে আসতে পারেনি, তারা আবার পাঠগুলো দেখে নিতে পারছে।"',
                    'শিক্ষা গবেষকেরা বলছেন, যন্ত্রপাতি নয়, শিক্ষার্থীরা কতটা শিখছে তা দিয়েই কর্মসূচির সাফল্য বিচার করা উচিত। শিক্ষকদের নিয়মিত প্রশিক্ষণের ওপরও জোর দিয়েছেন তাঁরা।',
                ],
                'caption' => 'কুড়িগ্রামে সৌরচালিত ক্লাসরুমে পাঠ নিচ্ছে শিক্ষার্থীরা।',
            ],
        ],
        [
            'key' => 'dengue-cases-fall', 'category' => 'health', 'author' => 'sharmin', 'tags' => ['dengue', 'public-health', 'dhaka'],
            'status' => 'published', 'hours' => 8, 'views' => 8800, 'featured' => true,
            'en' => [
                'kicker' => 'Public health',
                'title' => 'Dengue cases fall as winter sets in, but hospitals stay on alert',
                'summary' => 'Daily admissions have dropped by two-thirds since October; doctors warn that stagnant water at construction sites can still breed mosquitoes.',
                'body' => [
                    'Daily hospital admissions for dengue have fallen by about two-thirds since the peak in October, health directorate figures show, as cooler weather slows mosquito breeding.',
                    'Dhaka still accounts for nearly half of new cases. Hospitals have been told to keep dedicated dengue wards open until the end of January.',
                    '## What doctors advise',
                    '- See a doctor if a fever lasts more than two days|Drink plenty of fluids and avoid painkillers other than paracetamol unless prescribed|Empty containers, tyres and flower tubs that collect water',
                    'Entomologists warned that water left standing at construction sites and in basements can keep the Aedes mosquito breeding even in winter.',
                ],
                'caption' => 'A nurse checks on a patient in a dengue ward in Dhaka.',
            ],
            'bn' => [
                'kicker' => 'জনস্বাস্থ্য',
                'title' => 'শীতে কমছে ডেঙ্গু রোগী, তবু সতর্ক হাসপাতালগুলো',
                'summary' => 'অক্টোবরের পর দৈনিক ভর্তি কমেছে প্রায় দুই–তৃতীয়াংশ; নির্মাণাধীন ভবনে জমে থাকা পানিতে এখনো মশা জন্মাতে পারে বলে সতর্ক করছেন চিকিৎসকেরা।',
                'body' => [
                    'স্বাস্থ্য অধিদপ্তরের তথ্য অনুযায়ী, অক্টোবরের সর্বোচ্চ অবস্থার পর ডেঙ্গু নিয়ে হাসপাতালে দৈনিক ভর্তি প্রায় দুই–তৃতীয়াংশ কমেছে। ঠান্ডা আবহাওয়ায় মশার প্রজনন কমে আসাই এর কারণ।',
                    'নতুন রোগীর প্রায় অর্ধেক এখনো ঢাকার। জানুয়ারির শেষ পর্যন্ত হাসপাতালগুলোকে আলাদা ডেঙ্গু ওয়ার্ড চালু রাখতে বলা হয়েছে।',
                    '## চিকিৎসকদের পরামর্শ',
                    '- জ্বর দুই দিনের বেশি থাকলে চিকিৎসকের পরামর্শ নিন|প্রচুর তরল পান করুন; চিকিৎসকের পরামর্শ ছাড়া প্যারাসিটামল ছাড়া অন্য ব্যথানাশক খাবেন না|পানি জমে এমন পাত্র, টায়ার ও ফুলের টব খালি রাখুন',
                    'কীটতত্ত্ববিদেরা সতর্ক করেছেন, নির্মাণাধীন ভবন ও বেজমেন্টে জমে থাকা পানিতে শীতেও এডিস মশা জন্মাতে পারে।',
                ],
                'caption' => 'ঢাকার একটি হাসপাতালের ডেঙ্গু ওয়ার্ডে রোগীর খোঁজ নিচ্ছেন একজন নার্স।',
            ],
        ],
        [
            'key' => 'free-ncd-medicines', 'category' => 'health', 'author' => 'sharmin', 'tags' => ['public-health'],
            'status' => 'published', 'hours' => 70, 'views' => 3100,
            'en' => [
                'kicker' => 'Health care',
                'title' => 'Community clinics to give free diabetes and blood pressure medicines',
                'summary' => 'The scheme starts in 20 districts next month and aims to reach people who now travel to upazila hospitals for routine prescriptions.',
                'body' => [
                    'Community clinics in 20 districts will start giving free medicines for diabetes and high blood pressure next month, in a pilot the health ministry hopes to extend nationwide.',
                    'Patients will be diagnosed at upazila health complexes and then collect monthly supplies from their nearest clinic, saving long trips and the cost of buying medicines privately.',
                    'Public health experts said non-communicable diseases now cause most deaths in Bangladesh and welcomed the shift towards care close to home, but stressed the need for a reliable supply chain.',
                ],
                'caption' => "A health worker measures a patient's blood pressure at a community clinic.",
            ],
            'bn' => [
                'kicker' => 'স্বাস্থ্যসেবা',
                'title' => 'কমিউনিটি ক্লিনিকে মিলবে ডায়াবেটিস ও উচ্চ রক্তচাপের বিনা মূল্যের ওষুধ',
                'summary' => 'আগামী মাসে ২০ জেলায় কার্যক্রম শুরু; নিয়মিত ওষুধের জন্য যাঁরা উপজেলা হাসপাতালে যান, তাঁদের কাছে সেবা পৌঁছে দেওয়াই লক্ষ্য।',
                'body' => [
                    'আগামী মাস থেকে ২০ জেলার কমিউনিটি ক্লিনিকে ডায়াবেটিস ও উচ্চ রক্তচাপের ওষুধ বিনা মূল্যে দেওয়া শুরু হবে। পরীক্ষামূলক এই উদ্যোগ পরে সারা দেশে ছড়িয়ে দিতে চায় স্বাস্থ্য মন্ত্রণালয়।',
                    'উপজেলা স্বাস্থ্য কমপ্লেক্সে রোগনির্ণয়ের পর রোগীরা নিকটবর্তী ক্লিনিক থেকে প্রতি মাসের ওষুধ নিতে পারবেন। এতে দূরের যাতায়াত ও নিজের টাকায় ওষুধ কেনার খরচ বাঁচবে।',
                    'জনস্বাস্থ্যবিদেরা বলছেন, দেশে এখন বেশির ভাগ মৃত্যুর কারণ অসংক্রামক রোগ। বাড়ির কাছে সেবা পৌঁছানোর উদ্যোগকে তাঁরা স্বাগত জানালেও নিরবচ্ছিন্ন ওষুধ সরবরাহের ওপর জোর দিয়েছেন।',
                ],
                'caption' => 'কমিউনিটি ক্লিনিকে এক রোগীর রক্তচাপ মাপছেন স্বাস্থ্যকর্মী।',
            ],
        ],
        [
            'key' => 'dhaka-film-festival', 'category' => 'entertainment', 'author' => 'moumita', 'tags' => ['cinema', 'culture'],
            'status' => 'published', 'hours' => 18, 'views' => 5600, 'video' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
            'en' => [
                'kicker' => 'Cinema',
                'title' => 'Dhaka film festival opens with more than 200 films from 70 countries',
                'summary' => 'Nine days of screenings include a new section for debut directors from South Asia and free shows at university campuses.',
                'body' => [
                    'The Dhaka International Film Festival opened on Saturday with more than 200 films from about 70 countries, to be screened over nine days at venues across the city.',
                    "This year's programme adds a competition for debut directors from South Asia and free screenings at university campuses outside Dhaka.",
                    '## Local films in focus',
                    'Eleven Bangladeshi features are in the line-up, several of them shot outside the capital. Organisers said tickets for the opening weekend sold out within two days.',
                    'Workshops on screenwriting and film restoration are also open to students, with registration on the festival website.',
                ],
                'caption' => "Film lovers queue for tickets on the festival's opening day.",
            ],
            'bn' => [
                'kicker' => 'চলচ্চিত্র',
                'title' => '৭০ দেশের দুই শতাধিক ছবি নিয়ে শুরু ঢাকা চলচ্চিত্র উৎসব',
                'summary' => 'নয় দিনের উৎসবে থাকছে দক্ষিণ এশিয়ার নবীন নির্মাতাদের নতুন বিভাগ এবং বিশ্ববিদ্যালয় ক্যাম্পাসে বিনা মূল্যে প্রদর্শনী।',
                'body' => [
                    'প্রায় ৭০টি দেশের দুই শতাধিক চলচ্চিত্র নিয়ে শনিবার শুরু হয়েছে ঢাকা আন্তর্জাতিক চলচ্চিত্র উৎসব। নয় দিন ধরে শহরের বিভিন্ন মিলনায়তনে ছবিগুলো দেখানো হবে।',
                    'এবারের আয়োজনে যুক্ত হয়েছে দক্ষিণ এশিয়ার নবীন নির্মাতাদের প্রতিযোগিতা বিভাগ। ঢাকার বাইরের বিশ্ববিদ্যালয় ক্যাম্পাসেও বিনা মূল্যে ছবি দেখানো হবে।',
                    '## আলোয় দেশের ছবি',
                    'উৎসবে আছে ১১টি বাংলাদেশি পূর্ণদৈর্ঘ্য চলচ্চিত্র, যার কয়েকটির শুটিং হয়েছে রাজধানীর বাইরে। আয়োজকেরা জানান, উদ্বোধনী সপ্তাহান্তের টিকিট দুই দিনেই শেষ হয়ে গেছে।',
                    'চিত্রনাট্য লেখা ও চলচ্চিত্র সংরক্ষণ নিয়ে কর্মশালায় শিক্ষার্থীরাও অংশ নিতে পারবেন; নিবন্ধন করতে হবে উৎসবের ওয়েবসাইটে।',
                ],
                'caption' => 'উৎসবের প্রথম দিনে টিকিটের জন্য দর্শকদের সারি।',
            ],
        ],
        [
            'key' => 'lalon-festival-kushtia', 'category' => 'entertainment', 'author' => 'moumita', 'tags' => ['music', 'culture'],
            'status' => 'published', 'hours' => 60, 'views' => 3600,
            'en' => [
                'kicker' => 'Music',
                'title' => 'Thousands gather in Kushtia for the Lalon festival',
                'summary' => 'Bauls and devotees from across the country and abroad fill the shrine at Chheuria for three days of songs and discussion.',
                'body' => [
                    "Thousands of bauls, devotees and music lovers have gathered at the Lalon shrine in Chheuria, Kushtia, for the annual three-day festival marking the mystic poet's legacy.",
                    "Singers perform through the night on the main stage and in small circles around the shrine, while discussion sessions focus on Lalon's message of humanity beyond caste and creed.",
                    'Local administration has set up medical camps, extra toilets and a control room, and police said security had been tightened around the fair grounds.',
                ],
                'caption' => 'Bauls perform at the Lalon shrine in Chheuria, Kushtia.',
            ],
            'bn' => [
                'kicker' => 'সংগীত',
                'title' => 'লালন উৎসবে কুষ্টিয়ায় হাজারো মানুষের সমাগম',
                'summary' => 'দেশ–বিদেশ থেকে আসা বাউল ও ভক্তদের গানে আর আলোচনায় তিন দিন মুখর থাকবে ছেঁউড়িয়ার আখড়া।',
                'body' => [
                    'মরমি কবি লালন সাঁইয়ের স্মরণে তিন দিনের বার্ষিক উৎসবে কুষ্টিয়ার ছেঁউড়িয়ায় লালন আখড়ায় জড়ো হয়েছেন হাজারো বাউল, ভক্ত ও সংগীতপ্রেমী।',
                    'মূল মঞ্চে আর আখড়ার চারপাশে ছোট ছোট আসরে সারা রাত চলছে গান। আলোচনা পর্বে গুরুত্ব পাচ্ছে জাত–ধর্মের ঊর্ধ্বে মানবতার কথা বলা লালনের দর্শন।',
                    'স্থানীয় প্রশাসন মেডিকেল ক্যাম্প, বাড়তি শৌচাগার ও নিয়ন্ত্রণকক্ষ স্থাপন করেছে। মেলা প্রাঙ্গণ ঘিরে নিরাপত্তা জোরদার করার কথা জানিয়েছে পুলিশ।',
                ],
                'caption' => 'কুষ্টিয়ার ছেঁউড়িয়ায় লালন আখড়ায় গান গাইছেন বাউলেরা।',
            ],
        ],
        [
            'key' => 'sundarbans-tiger-survey', 'category' => 'environment', 'author' => 'sabbir', 'tags' => ['sundarbans', 'wildlife'],
            'status' => 'published', 'hours' => 22, 'views' => 9600, 'featured' => true,
            'en' => [
                'kicker' => 'Wildlife',
                'title' => 'Camera traps show tiger numbers rising in the Sundarbans',
                'summary' => 'The latest survey counted more tigers than four years ago, with cubs photographed in parts of the forest where none were seen before.',
                'body' => [
                    'Camera traps set across the Bangladesh part of the Sundarbans have recorded more tigers than the previous survey four years ago, the forest department said.',
                    'Surveyors photographed cubs in several blocks near Satkhira where none were recorded in the last count, a sign that the population is breeding across a wider area.',
                    '## Threats remain',
                    "Conservationists said the gains were fragile. Saltwater intrusion, poaching of deer, the tigers' main prey, and heavy shipping on rivers through the forest remain serious threats.",
                    'The department said it would expand smart patrolling and community programmes in villages on the forest edge, where conflict between people and tigers is most common.',
                ],
                'caption' => 'A Royal Bengal tiger photographed by a camera trap in the Sundarbans.',
            ],
            'bn' => [
                'kicker' => 'বন্যপ্রাণী',
                'title' => 'ক্যামেরা ফাঁদে ধরা পড়ল সুন্দরবনে বাঘ বাড়ার চিত্র',
                'summary' => 'সাম্প্রতিক জরিপে চার বছর আগের তুলনায় বেশি বাঘ পাওয়া গেছে; বনের যেসব অংশে আগে দেখা মেলেনি, সেখানেও মিলেছে শাবকের ছবি।',
                'body' => [
                    'সুন্দরবনের বাংলাদেশ অংশে বসানো ক্যামেরা ফাঁদে চার বছর আগের জরিপের চেয়ে বেশি বাঘের ছবি পাওয়া গেছে বলে জানিয়েছে বন বিভাগ।',
                    'সাতক্ষীরার কাছের কয়েকটি ব্লকে, যেখানে গতবার কোনো বাঘ ধরা পড়েনি, এবার শাবকের ছবি তুলেছেন জরিপকারীরা। এতে বোঝা যায়, আরও বড় এলাকাজুড়ে বাঘের প্রজনন হচ্ছে।',
                    '## ঝুঁকি রয়ে গেছে',
                    'সংরক্ষণবিদেরা বলছেন, এই অগ্রগতি এখনো ভঙ্গুর। লবণাক্ততা বৃদ্ধি, বাঘের প্রধান খাদ্য হরিণ শিকার এবং বনের ভেতরের নদীতে ভারী নৌযান চলাচল এখনো বড় হুমকি।',
                    'বনের প্রান্তের যেসব গ্রামে মানুষ ও বাঘের সংঘাত বেশি, সেখানে স্মার্ট টহল ও জনসম্পৃক্ত কর্মসূচি বাড়ানো হবে বলে জানিয়েছে বন বিভাগ।',
                ],
                'caption' => 'সুন্দরবনে ক্যামেরা ফাঁদে ধরা পড়া একটি রয়েল বেঙ্গল টাইগার।',
            ],
        ],
        [
            'key' => 'dhaka-winter-haze', 'category' => 'environment', 'author' => 'sabbir', 'tags' => ['air-pollution', 'dhaka', 'public-health'],
            'status' => 'published', 'hours' => 2, 'views' => 7100, 'breaking' => true,
            'en' => [
                'kicker' => 'Air pollution',
                'title' => "Dhaka's air turns 'very unhealthy' as winter haze returns",
                'summary' => "The capital ranked among the world's most polluted cities on Monday morning; doctors advise masks and limiting time outdoors for children and older people.",
                'body' => [
                    "Air quality in Dhaka fell into the 'very unhealthy' range on Monday morning as winter haze settled over the city, with fine particle levels many times the safe limit.",
                    'Environmental researchers blamed emissions from brick kilns around the city, construction dust and vehicle exhaust, made worse by calm winter air that traps pollutants near the ground.',
                    'Doctors advised people with asthma or heart disease, children and older people to stay indoors during the morning hours and to wear masks outside.',
                    'The environment department said mobile courts would step up checks on illegal brick kilns and uncovered construction sites this week.',
                ],
                'caption' => "Haze hangs over Dhaka's skyline on a winter morning.",
            ],
            'bn' => [
                'kicker' => 'বায়ুদূষণ',
                'title' => "শীতের ধোঁয়াশায় ঢাকার বাতাস 'খুবই অস্বাস্থ্যকর'",
                'summary' => 'সোমবার সকালে বিশ্বের সবচেয়ে দূষিত শহরের তালিকায় ওপরের দিকে ছিল রাজধানী; শিশু ও বয়স্কদের মাস্ক পরা ও বাইরে কম থাকার পরামর্শ চিকিৎসকদের।',
                'body' => [
                    "শীতের ধোঁয়াশা জেঁকে বসায় সোমবার সকালে ঢাকার বায়ুমান 'খুবই অস্বাস্থ্যকর' পর্যায়ে নেমে আসে। বাতাসে সূক্ষ্ম বস্তুকণার মাত্রা ছিল নিরাপদ সীমার কয়েক গুণ।",
                    'পরিবেশ গবেষকেরা বলছেন, শহরের চারপাশের ইটভাটা, নির্মাণকাজের ধুলা আর যানবাহনের ধোঁয়া এর প্রধান কারণ। শীতের স্থির বাতাসে দূষক মাটির কাছাকাছি আটকে থাকায় পরিস্থিতি আরও খারাপ হয়।',
                    'হাঁপানি বা হৃদ্‌রোগে আক্রান্ত ব্যক্তি, শিশু ও বয়স্কদের সকালের দিকে ঘরে থাকতে এবং বাইরে গেলে মাস্ক পরার পরামর্শ দিয়েছেন চিকিৎসকেরা।',
                    'অবৈধ ইটভাটা ও খোলা নির্মাণস্থলে এ সপ্তাহে ভ্রাম্যমাণ আদালতের অভিযান বাড়ানো হবে বলে জানিয়েছে পরিবেশ অধিদপ্তর।',
                ],
                'caption' => 'শীতের সকালে ঢাকার আকাশে ধোঁয়াশা।',
            ],
        ],
        [
            'key' => 'winter-pitha-festivals', 'category' => 'lifestyle', 'author' => 'moumita', 'tags' => ['food', 'culture'],
            'status' => 'published', 'hours' => 36, 'views' => 4400,
            'en' => [
                'kicker' => 'Food',
                'title' => 'Pitha festivals bring winter flavours back to the city',
                'summary' => 'From bhapa to patishapta, home cooks and small vendors are turning neighbourhood fairs into a celebration of seasonal rice cakes.',
                'body' => [
                    'Winter in Bangladesh means pitha, and this season neighbourhood pitha festivals are back in parks, school grounds and cultural centres across Dhaka and other cities.',
                    'Stalls run by home cooks offer dozens of varieties, from steamed bhapa pitha filled with date-palm molasses to thin patishapta rolled around coconut and kheer.',
                    '## A small business boost',
                    'Many of the sellers are women who sell from home for the rest of the year. Organisers said online pre-orders through social media had helped several stalls sell out every evening.',
                    'Nutritionists suggested enjoying pitha in moderation and choosing steamed varieties over fried ones.',
                ],
                'caption' => 'A vendor makes bhapa pitha at a winter fair in Dhaka.',
            ],
            'bn' => [
                'kicker' => 'খাবার',
                'title' => 'পিঠা উৎসবে শহরে ফিরল শীতের স্বাদ',
                'summary' => 'ভাপা থেকে পাটিসাপটা—ঘরোয়া রাঁধুনি আর ছোট বিক্রেতাদের হাতে পাড়ার মেলা হয়ে উঠছে মৌসুমি পিঠার উৎসব।',
                'body' => [
                    'বাংলাদেশে শীত মানেই পিঠা। এ মৌসুমে ঢাকাসহ বিভিন্ন শহরের পার্ক, স্কুলমাঠ ও সাংস্কৃতিক কেন্দ্রে আবার বসছে পাড়ার পিঠা উৎসব।',
                    'ঘরোয়া রাঁধুনিদের স্টলে মিলছে কয়েক ডজন রকমের পিঠা—খেজুরের গুড় দেওয়া ভাপা পিঠা থেকে নারকেল আর ক্ষীরের পুর দেওয়া পাতলা পাটিসাপটা।',
                    '## ছোট ব্যবসার সুযোগ',
                    'বিক্রেতাদের অনেকেই নারী, যাঁরা বছরের বাকি সময় বাড়ি থেকে ব্যবসা করেন। আয়োজকেরা জানান, সামাজিক যোগাযোগমাধ্যমে আগাম অর্ডারের কারণে কয়েকটি স্টলের পিঠা প্রতি সন্ধ্যায় শেষ হয়ে যাচ্ছে।',
                    'পুষ্টিবিদেরা পরিমিত পিঠা খাওয়ার এবং ভাজা পিঠার বদলে ভাপে তৈরি পিঠা বেছে নেওয়ার পরামর্শ দিয়েছেন।',
                ],
                'caption' => 'ঢাকার একটি শীতমেলায় ভাপা পিঠা বানাচ্ছেন এক বিক্রেতা।',
            ],
        ],
        [
            'key' => 'rooftop-gardens', 'category' => 'lifestyle', 'author' => 'moumita', 'tags' => ['urban-life', 'dhaka'],
            'status' => 'scheduled', 'hours' => 30, 'views' => 0,
            'en' => [
                'kicker' => 'Urban living',
                'title' => 'Rooftop gardens are cooling Dhaka homes, residents say',
                'summary' => 'City dwellers growing vegetables and fruit trees on their roofs report lower indoor temperatures and fresher food.',
                'body' => [
                    'A growing number of Dhaka residents are turning bare concrete roofs into gardens of vegetables, herbs and fruit trees, and many say their top-floor flats have become noticeably cooler.',
                    'The city corporation offers a rebate on holding tax for buildings with rooftop gardens covering a set share of the roof, and nurseries report rising demand for lightweight soil mixes and planters.',
                    'Gardeners advise starting small, checking that the roof is waterproofed and choosing easy crops such as chilli, spinach, tomato and lemon.',
                ],
                'caption' => 'A resident tends tomato plants on a rooftop garden in Mirpur.',
            ],
            'bn' => [
                'kicker' => 'নগরজীবন',
                'title' => 'ছাদবাগানে ঠান্ডা থাকছে ঢাকার বাসা, বলছেন বাসিন্দারা',
                'summary' => 'ছাদে সবজি আর ফলের গাছ লাগানো নগরবাসী বলছেন, ঘরের তাপমাত্রা কমেছে, পাতে উঠছে টাটকা খাবারও।',
                'body' => [
                    'ঢাকার অনেক বাসিন্দা খালি কংক্রিটের ছাদকে সাজাচ্ছেন সবজি, ভেষজ ও ফলগাছের বাগানে। তাঁদের অনেকেই বলছেন, ওপরতলার ফ্ল্যাট আগের চেয়ে লক্ষণীয়ভাবে ঠান্ডা থাকছে।',
                    'ছাদের নির্দিষ্ট অংশজুড়ে বাগান থাকলে ভবনের হোল্ডিং করে ছাড় দিচ্ছে সিটি করপোরেশন। নার্সারিগুলো জানাচ্ছে, হালকা মাটির মিশ্রণ ও টবের চাহিদা বাড়ছে।',
                    'অভিজ্ঞ ছাদবাগানিরা ছোট পরিসরে শুরু করা, ছাদের ওয়াটারপ্রুফিং ঠিক আছে কি না দেখে নেওয়া এবং মরিচ, পালংশাক, টমেটো ও লেবুর মতো সহজ ফসল বেছে নেওয়ার পরামর্শ দেন।',
                ],
                'caption' => 'মিরপুরে নিজের ছাদবাগানে টমেটোগাছের যত্ন নিচ্ছেন এক বাসিন্দা।',
            ],
        ],
    ];

    /**
     * Districts for generated briefs: [English, Bengali, Bengali genitive, Bengali locative].
     *
     * @var list<array{0: string, 1: string, 2: string, 3: string}>
     */
    public const DISTRICTS = [
        ['Rajshahi', 'রাজশাহী', 'রাজশাহীর', 'রাজশাহীতে'],
        ['Khulna', 'খুলনা', 'খুলনার', 'খুলনায়'],
        ['Sylhet', 'সিলেট', 'সিলেটের', 'সিলেটে'],
        ['Barishal', 'বরিশাল', 'বরিশালের', 'বরিশালে'],
        ['Rangpur', 'রংপুর', 'রংপুরের', 'রংপুরে'],
        ['Mymensingh', 'ময়মনসিংহ', 'ময়মনসিংহের', 'ময়মনসিংহে'],
        ['Cumilla', 'কুমিল্লা', 'কুমিল্লার', 'কুমিল্লায়'],
        ['Bogura', 'বগুড়া', 'বগুড়ার', 'বগুড়ায়'],
        ['Jashore', 'যশোর', 'যশোরের', 'যশোরে'],
        ['Noakhali', 'নোয়াখালী', 'নোয়াখালীর', 'নোয়াখালীতে'],
        ['Dinajpur', 'দিনাজপুর', 'দিনাজপুরের', 'দিনাজপুরে'],
        ['Pabna', 'পাবনা', 'পাবনার', 'পাবনায়'],
        ['Tangail', 'টাঙ্গাইল', 'টাঙ্গাইলের', 'টাঙ্গাইলে'],
        ['Faridpur', 'ফরিদপুর', 'ফরিদপুরের', 'ফরিদপুরে'],
        ["Cox's Bazar", 'কক্সবাজার', 'কক্সবাজারের', 'কক্সবাজারে'],
        ['Patuakhali', 'পটুয়াখালী', 'পটুয়াখালীর', 'পটুয়াখালীতে'],
    ];

    /**
     * Short-brief templates used when more stories are asked for than are hand-written.
     * Placeholders: {d} district (English), {db} / {dg} / {dl} Bengali name / genitive /
     * locative, {a} and {b} numbers drawn from the given ranges.
     *
     * @var list<array{category: string, tags: list<string>, a: array{0: int, 1: int}, b: array{0: int, 1: int}, en: array{0: string, 1: string, 2: string, 3: string}, bn: array{0: string, 1: string, 2: string, 3: string}}>
     */
    public const BRIEFS = [
        [
            'category' => 'bangladesh', 'tags' => ['transport'], 'a' => [5, 40], 'b' => [0, 0],
            'en' => [
                'Road repairs begin on a key highway in {d}',
                'Work on a {a}-kilometre stretch is due to finish before the monsoon, with one-way traffic in place during the day.',
                'Repairs began this week on a {a}-kilometre stretch of the main highway through {d}, the roads department said, with completion targeted before the monsoon.',
                'Traffic will run one way on the affected section between 8am and 6pm. Drivers have been advised to allow extra time, especially on market days.',
            ],
            'bn' => [
                '{dg} গুরুত্বপূর্ণ মহাসড়কে সংস্কারকাজ শুরু',
                '{a} কিলোমিটার অংশের কাজ বর্ষার আগে শেষ করার লক্ষ্য; দিনের বেলা চলবে একমুখী যান চলাচল।',
                '{dg} প্রধান মহাসড়কের {a} কিলোমিটার অংশে এ সপ্তাহে সংস্কারকাজ শুরু হয়েছে। সড়ক বিভাগ জানিয়েছে, বর্ষার আগেই কাজ শেষ করার লক্ষ্য রয়েছে।',
                'সকাল ৮টা থেকে সন্ধ্যা ৬টা পর্যন্ত ওই অংশে একমুখী যান চলাচল করবে। বিশেষ করে হাটের দিনে চালকদের হাতে বাড়তি সময় নিয়ে বের হওয়ার পরামর্শ দেওয়া হয়েছে।',
            ],
        ],
        [
            'category' => 'politics', 'tags' => ['local-government'], 'a' => [0, 0], 'b' => [40, 400],
            'en' => [
                '{d} municipality approves budget after an open hearing',
                'Councillors adopted a Tk {b} crore budget with more money for drainage and street lights after residents raised concerns at a public hearing.',
                'The {d} municipality has approved a Tk {b} crore budget for next year after holding an open hearing where residents questioned spending on drainage, waste collection and street lighting.',
                'Councillors said the final budget increased allocations for drainage by a fifth. Opposition members said they would watch whether the money was spent as promised.',
            ],
            'bn' => [
                'উন্মুক্ত শুনানির পর {dg} পৌরসভার বাজেট পাস',
                'জনশুনানিতে বাসিন্দাদের উদ্বেগের পর পয়োনিষ্কাশন ও সড়কবাতিতে বরাদ্দ বাড়িয়ে {b} কোটি টাকার বাজেট অনুমোদন।',
                'উন্মুক্ত শুনানির পর আগামী বছরের জন্য {b} কোটি টাকার বাজেট অনুমোদন করেছে {dg} পৌরসভা। শুনানিতে পয়োনিষ্কাশন, বর্জ্য সংগ্রহ ও সড়কবাতির ব্যয় নিয়ে প্রশ্ন তোলেন বাসিন্দারা।',
                'কাউন্সিলররা জানান, চূড়ান্ত বাজেটে পয়োনিষ্কাশনে বরাদ্দ এক–পঞ্চমাংশ বাড়ানো হয়েছে। প্রতিশ্রুতি অনুযায়ী অর্থ খরচ হয় কি না, তা নজরে রাখবেন বলে জানিয়েছেন বিরোধী কাউন্সিলররা।',
            ],
        ],
        [
            'category' => 'world', 'tags' => ['migration'], 'a' => [80, 400], 'b' => [0, 0],
            'en' => [
                'Workers from {d} among the first to travel under a new overseas jobs deal',
                '{a} workers from the district have completed pre-departure training for jobs in the Gulf and East Asia under a government-to-government agreement.',
                '{a} workers from {d} are among the first group set to travel abroad under a new government-to-government jobs agreement, the district employment office said.',
                'They have completed language and safety training, and officials said the workers would pay only the fees set by the government, with no middlemen involved.',
            ],
            'bn' => [
                'নতুন চুক্তিতে প্রথম দফায় বিদেশে যাচ্ছেন {dg} কর্মীরা',
                'সরকারি পর্যায়ের চুক্তিতে উপসাগরীয় ও পূর্ব এশিয়ার দেশে কাজের জন্য প্রশিক্ষণ শেষ করেছেন জেলার {a} কর্মী।',
                'সরকারি পর্যায়ের নতুন কর্মসংস্থান চুক্তির আওতায় প্রথম দফায় বিদেশে যাচ্ছেন {dg} {a} কর্মী। জেলা কর্মসংস্থান অফিস এ তথ্য জানিয়েছে।',
                'তাঁরা ভাষা ও নিরাপত্তাবিষয়ক প্রশিক্ষণ শেষ করেছেন। কর্মকর্তারা জানান, কোনো দালাল ছাড়াই কর্মীরা শুধু সরকার নির্ধারিত ফি দেবেন।',
            ],
        ],
        [
            'category' => 'cricket', 'tags' => ['cricket'], 'a' => [20, 95], 'b' => [0, 0],
            'en' => [
                '{d} win the divisional under-16 cricket title',
                'A five-wicket haul from a 15-year-old left-arm spinner set up a {a}-run win in the final.',
                '{d} district won the divisional under-16 cricket championship on Sunday, beating the defending champions by {a} runs in the final.',
                'A 15-year-old left-arm spinner took five wickets, and coaches from the national academy who watched the match said several players would be invited to a winter camp.',
            ],
            'bn' => [
                'বিভাগীয় অনূর্ধ্ব–১৬ ক্রিকেটে চ্যাম্পিয়ন {db}',
                'ফাইনালে ১৫ বছর বয়সী বাঁহাতি স্পিনারের ৫ উইকেটে {a} রানের জয়।',
                'রোববার ফাইনালে বর্তমান চ্যাম্পিয়নদের {a} রানে হারিয়ে বিভাগীয় অনূর্ধ্ব–১৬ ক্রিকেট চ্যাম্পিয়নশিপ জিতেছে {db} জেলা দল।',
                '১৫ বছর বয়সী এক বাঁহাতি স্পিনার নিয়েছেন ৫ উইকেট। ম্যাচ দেখতে আসা জাতীয় একাডেমির কোচরা জানিয়েছেন, কয়েকজন খেলোয়াড়কে শীতকালীন ক্যাম্পে ডাকা হবে।',
            ],
        ],
        [
            'category' => 'business', 'tags' => ['inflation', 'agriculture'], 'a' => [15, 40], 'b' => [0, 0],
            'en' => [
                'Winter vegetable prices fall in {d} markets',
                'Cauliflower, cabbage and tomatoes are selling for up to {a} percent less than a month ago as harvests peak.',
                "Prices of winter vegetables have fallen sharply in {d}'s wholesale markets, with cauliflower, cabbage and tomatoes selling for up to {a} percent less than a month ago.",
                'Traders said supply had peaked with the harvest, while farmers complained that prices at the farm gate were barely covering their costs.',
            ],
            'bn' => [
                '{dg} বাজারে কমেছে শীতের সবজির দাম',
                'ভরা মৌসুমে এক মাসের ব্যবধানে ফুলকপি, বাঁধাকপি ও টমেটোর দাম কমেছে {a} শতাংশ পর্যন্ত।',
                '{dg} পাইকারি বাজারে শীতের সবজির দাম অনেকটাই কমেছে। এক মাস আগের তুলনায় ফুলকপি, বাঁধাকপি ও টমেটো বিক্রি হচ্ছে {a} শতাংশ পর্যন্ত কম দামে।',
                'ব্যবসায়ীরা বলছেন, ফসল তোলার ভরা মৌসুমে সরবরাহ সবচেয়ে বেশি। তবে কৃষকদের অভিযোগ, মাঠপর্যায়ে যে দাম মিলছে তাতে খরচই উঠছে না।',
            ],
        ],
        [
            'category' => 'technology', 'tags' => ['schools'], 'a' => [30, 120], 'b' => [0, 0],
            'en' => [
                'Free coding camp for girls opens in {d}',
                '{a} secondary school students will learn web basics and robotics over six weekends.',
                'A free coding camp for secondary school girls opened in {d} this week, with {a} students enrolled for six weekends of lessons in web basics and robotics.',
                'Organisers said they hoped to run the camp in more districts next year and would publish the course material online for teachers.',
            ],
            'bn' => [
                '{dl} মেয়েদের জন্য বিনা মূল্যের কোডিং ক্যাম্প',
                'ছয় সপ্তাহান্তে ওয়েবের প্রাথমিক পাঠ ও রোবোটিকস শিখবে মাধ্যমিকের {a} শিক্ষার্থী।',
                'মাধ্যমিক বিদ্যালয়ের ছাত্রীদের জন্য এ সপ্তাহে {dl} শুরু হয়েছে বিনা মূল্যের কোডিং ক্যাম্প। ছয় সপ্তাহান্তে ওয়েবের প্রাথমিক পাঠ ও রোবোটিকস শিখতে নিবন্ধন করেছে {a} জন শিক্ষার্থী।',
                'আয়োজকেরা জানান, আগামী বছর আরও জেলায় ক্যাম্প করার পরিকল্পনা রয়েছে। শিক্ষকদের জন্য পাঠ্য উপকরণ অনলাইনে প্রকাশ করা হবে।',
            ],
        ],
        [
            'category' => 'education', 'tags' => ['schools'], 'a' => [0, 0], 'b' => [8000, 30000],
            'en' => [
                'New library opens at {d} Government College',
                'The library has {b} books, a reading room open until 9pm and computers for online research.',
                'A new library with {b} books opened at {d} Government College this week, with a reading room that stays open until 9pm on weekdays.',
                'Students said the late opening hours would help those who work during the day, and the college plans to add digital journals next year.',
            ],
            'bn' => [
                '{db} সরকারি কলেজে নতুন গ্রন্থাগার',
                '{b}টি বই, রাত ৯টা পর্যন্ত খোলা পাঠকক্ষ আর অনলাইন গবেষণার জন্য কম্পিউটার।',
                'এ সপ্তাহে {db} সরকারি কলেজে {b}টি বই নিয়ে নতুন গ্রন্থাগার চালু হয়েছে। কর্মদিবসে পাঠকক্ষ খোলা থাকবে রাত ৯টা পর্যন্ত।',
                'শিক্ষার্থীরা বলছেন, দিনে যাঁরা কাজ করেন, দেরি পর্যন্ত খোলা থাকায় তাঁদের সুবিধা হবে। আগামী বছর ডিজিটাল জার্নাল যুক্ত করার পরিকল্পনা রয়েছে কলেজ কর্তৃপক্ষের।',
            ],
        ],
        [
            'category' => 'health', 'tags' => ['public-health'], 'a' => [40, 180], 'b' => [400, 1500],
            'en' => [
                'Free eye camp in {d} screens {b} patients',
                'Doctors identified {a} people needing cataract surgery, which will be done free at the district hospital.',
                "A two-day free eye camp in {d} screened {b} patients, most of them older people from rural unions, the district civil surgeon's office said.",
                'Doctors identified {a} people who need cataract surgery. Their operations will be carried out free of charge at the district hospital over the coming month.',
            ],
            'bn' => [
                '{dl} বিনা মূল্যের চক্ষুশিবিরে {b} রোগীর চোখ পরীক্ষা',
                'ছানি অস্ত্রোপচার প্রয়োজন এমন {a} জনকে শনাক্ত করেছেন চিকিৎসকেরা; জেলা হাসপাতালে বিনা মূল্যে হবে অস্ত্রোপচার।',
                '{dl} দুই দিনের বিনা মূল্যের চক্ষুশিবিরে {b} রোগীর চোখ পরীক্ষা করা হয়েছে। জেলা সিভিল সার্জনের কার্যালয় জানায়, তাঁদের বেশির ভাগই গ্রামীণ ইউনিয়নের বয়স্ক মানুষ।',
                'ছানি অস্ত্রোপচার প্রয়োজন এমন {a} জনকে শনাক্ত করেছেন চিকিৎসকেরা। আগামী এক মাসে জেলা হাসপাতালে বিনা মূল্যে তাঁদের অস্ত্রোপচার করা হবে।',
            ],
        ],
        [
            'category' => 'entertainment', 'tags' => ['culture'], 'a' => [6, 20], 'b' => [0, 0],
            'en' => [
                'Folk theatre festival returns to {d}',
                'Jatra troupes from {a} districts will perform over a week at the district Shilpakala Academy.',
                'A week-long folk theatre festival opened at the {d} district Shilpakala Academy, with jatra troupes from {a} districts performing classic and new plays.',
                'Organisers said the festival aimed to bring younger audiences back to jatra, and evening shows were free for students.',
            ],
            'bn' => [
                '{dl} আবার ফিরল লোকনাট্য উৎসব',
                'জেলা শিল্পকলা একাডেমিতে সপ্তাহজুড়ে পরিবেশনা করবে {a} জেলার যাত্রাদল।',
                '{db} জেলা শিল্পকলা একাডেমিতে শুরু হয়েছে সপ্তাহব্যাপী লোকনাট্য উৎসব। {a} জেলার যাত্রাদল পরিবেশন করছে ধ্রুপদি ও নতুন পালা।',
                'আয়োজকেরা জানান, তরুণ দর্শকদের যাত্রার কাছে ফেরানোই উৎসবের লক্ষ্য। শিক্ষার্থীদের জন্য সন্ধ্যার প্রদর্শনী বিনা মূল্যে।',
            ],
        ],
        [
            'category' => 'environment', 'tags' => ['climate-change'], 'a' => [0, 0], 'b' => [10000, 80000],
            'en' => [
                'Tree-planting drive in {d} targets {b} saplings',
                'Volunteers and schools will plant native species along roads and embankments before the dry season ends.',
                'Schools, volunteers and the forest department in {d} have launched a drive to plant {b} saplings of native trees along roads, canals and embankments.',
                'Officials said survival rates would be checked after six months, after earlier campaigns lost many saplings to grazing and lack of watering.',
            ],
            'bn' => [
                '{dl} {b} চারা রোপণের লক্ষ্যে বৃক্ষরোপণ অভিযান',
                'শুষ্ক মৌসুম শেষের আগে সড়ক ও বাঁধের পাশে দেশি প্রজাতির গাছ লাগাবে স্কুল ও স্বেচ্ছাসেবীরা।',
                'সড়ক, খাল ও বাঁধের পাশে দেশি প্রজাতির {b}টি চারা রোপণের অভিযান শুরু করেছে {dg} বিভিন্ন বিদ্যালয়, স্বেচ্ছাসেবী সংগঠন ও বন বিভাগ।',
                'কর্মকর্তারা জানান, ছয় মাস পর কতগুলো চারা টিকে আছে তা যাচাই করা হবে। আগের অভিযানে গবাদিপশুর মুখে পড়ে ও পানির অভাবে অনেক চারা নষ্ট হয়েছিল।',
            ],
        ],
        [
            'category' => 'lifestyle', 'tags' => ['culture'], 'a' => [40, 150], 'b' => [0, 0],
            'en' => [
                'Weekend craft market in {d} showcases local weavers',
                'More than {a} stalls are selling handloom saris, nakshi kantha and bamboo crafts directly from their makers.',
                'A weekend craft market in {d} has brought together more than {a} stalls of handloom saris, nakshi kantha and bamboo crafts, most of them run by the artisans themselves.',
                'Visitors said prices were lower than in city boutiques, and organisers plan to hold the market every month until spring.',
            ],
            'bn' => [
                '{dg} সাপ্তাহিক কারুপণ্য মেলায় স্থানীয় তাঁতিদের পণ্য',
                'তাঁতের শাড়ি, নকশিকাঁথা আর বাঁশের কারুপণ্য নিয়ে {a}টির বেশি স্টলে সরাসরি বিক্রি করছেন কারিগরেরা।',
                '{dl} সাপ্তাহিক কারুপণ্য মেলায় তাঁতের শাড়ি, নকশিকাঁথা ও বাঁশের পণ্য নিয়ে বসেছে {a}টির বেশি স্টল। বেশির ভাগ স্টল চালাচ্ছেন কারিগরেরা নিজেই।',
                'দর্শনার্থীরা বলছেন, শহরের বুটিকের চেয়ে এখানে দাম কম। বসন্ত পর্যন্ত প্রতি মাসে মেলা আয়োজনের পরিকল্পনা রয়েছে আয়োজকদের।',
            ],
        ],
    ];

    /**
     * Standalone ticker items (not linked to a story): [severity, hours until expiry, English, Bengali].
     *
     * @var array<string, array{0: string, 1: int, 2: string, 3: string}>
     */
    public const TICKER = [
        'fog-ferry' => ['urgent', 6, 'Ferry services on the Paturia–Daulatdia route suspended due to dense fog', 'ঘন কুয়াশায় পাটুরিয়া–দৌলতদিয়া নৌপথে ফেরি চলাচল বন্ধ'],
        'cold-wave' => ['developing', 48, 'Weather office forecasts a cold wave across the northern districts from Tuesday', 'মঙ্গলবার থেকে উত্তরাঞ্চলের জেলাগুলোতে শৈত্যপ্রবাহের পূর্বাভাস'],
    ];

    /**
     * Reader messages for the contact inbox: [name, email, subject, message, locale, status].
     *
     * @var array<string, array{0: string, 1: string, 2: string, 3: string, 4: string, 5: string}>
     */
    public const MESSAGES = [
        'correction-flood' => ['Kamrul Hasan', 'kamrul.hasan@example.com', 'Correction: Sunamganj flood report',
            'In your Sunamganj flood report, one of the unions in Tahirpur is spelled differently from the official name. Could you please check and correct it?', 'en', 'new'],
        'metro-feedback' => ['নাজমা বেগম', 'najma.begum@example.com', 'মেট্রোরেলের সময়সূচি',
            'রাতের মেট্রোরেলের খবরটি খুব কাজে লেগেছে। ফিডার বাসের রুট নিয়ে আরও বিস্তারিত প্রতিবেদন চাই।', 'bn', 'read'],
        'news-tip' => ['Tanvir Ahmed', 'tanvir.ahmed@example.com', 'News tip: road repairs left unfinished',
            'The road repair work near our upazila bazar stopped two months ago and the half-dug road is now dangerous at night. Your reporters may want to look into it.', 'en', 'new'],
        'dengue-thanks' => ['সুমাইয়া ইসলাম', 'sumaiya.islam@example.com', 'ডেঙ্গু প্রতিবেদন',
            'ডেঙ্গু নিয়ে চিকিৎসকদের পরামর্শগুলো খুব সহজভাবে লেখা হয়েছে। আমাদের পাড়ার গ্রুপে শেয়ার করেছি। ধন্যবাদ।', 'bn', 'replied'],
        'ad-enquiry' => ['Rashed Karim', 'rashed.karim@example.com', 'Advertising enquiry',
            'We are a small furniture brand in Dhaka and would like to know your rates for sidebar banners on the Lifestyle section.', 'en', 'archived'],
        'site-feedback' => ['Mitu Rahman', 'mitu.rahman@example.com', 'Website feedback',
            'The new site loads quickly on my phone. It would be great to have a way to save stories to read later.', 'en', 'new'],
    ];
}
