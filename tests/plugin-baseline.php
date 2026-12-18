<?php
declare(strict_types=1);
$plugin=file_get_contents(dirname(__DIR__).'/soroushtechcraft-exam-plugin.php');
if(!is_string($plugin)) throw new RuntimeException('Unable to read plugin source.');
$required=[
 'register_activation_hook(__FILE__',
 'current_question',
 'student_name',
 'student_label',
 'update_attempts',
 'question_order',
 'questions_per_attempt',
 'ajax_finish',
 'delete_attempts',
 'sct_exam_delete_attempts',
 'ajax_start',
 'ajax_answer',
 'ajax_next',
 'complete_attempt',
 'seed_sample_exam_on_init',
 'sct_exam_sample_seeded_v4',
 'sct_exam_attempts',
 'attempt_hash',
 'result_hash',
 "status='in_progress'",
 "hash('sha256',\$rawToken)",
 "expires_at'].' UTC'",
 "current_user_can('manage_options')",
 'wp_verify_nonce',
 '$wpdb->update',
];
foreach($required as $needle) if(!str_contains($plugin,$needle)) throw new RuntimeException('Missing security/feature invariant: '.$needle);
$forbidden=['eval(','base64_decode(','gzinflate(','shell_exec(','exec(','system(','passthru('];
foreach($forbidden as $needle) if(str_contains($plugin,$needle)) throw new RuntimeException('Forbidden dynamic/system execution pattern detected: '.$needle);
$sample=file_get_contents(dirname(__DIR__).'/data/sample-icdl-questions.json');
$questions=json_decode((string)$sample,true);
if(!is_array($questions)||count($questions)!==80) throw new RuntimeException('Expected exactly 80 bundled ICDL sample questions.');
foreach($questions as $question){if(empty($question['question'])||empty($question['options'])||!isset($question['answer'],$question['options'][$question['answer']])) throw new RuntimeException('Invalid sample question structure.');if(isset($question['source'])||isset($question['source_url'])) throw new RuntimeException('Sample bank must not contain source fields.');}
$admin=file_get_contents(dirname(__DIR__).'/assets/admin.js');
foreach(['sct-add-question','Remove','Correct answer'] as $needle) if(!str_contains((string)$admin,$needle)) throw new RuntimeException('Missing visual editor control: '.$needle);
if(!str_contains($plugin,"const VERSION = '0.10.0';")) throw new RuntimeException('Plugin version was not bumped.');
if(!str_contains($plugin,' * Version: 0.10.0')) throw new RuntimeException('Plugin header version does not match the code version.');
if(str_contains($plugin,'source_url')||str_contains($plugin,'asrenokhbegan')) throw new RuntimeException('Third-party source URLs/branding must not be present.');
if(!str_contains($plugin,'ensure_exam_page')||!str_contains($plugin,'wp_insert_post')||!str_contains($plugin,'[sct_exam id=')) throw new RuntimeException('Published exams must create real WordPress pages containing the exam shortcode.');
if(!str_contains($plugin,'add_shortcode(\'sct_exam\'')) throw new RuntimeException('Exam shortcode is not registered.');
foreach($questions as $question){if(empty($question['reference'])) throw new RuntimeException('Every sample question must retain its educational reference label.');}
if(!str_contains((string)file_get_contents(dirname(__DIR__).'/assets/admin.js'),'reference')) throw new RuntimeException('Question reference editor is missing.');
$frontend=file_get_contents(dirname(__DIR__).'/assets/exam.js');
$style=file_get_contents(dirname(__DIR__).'/assets/exam.css');
foreach(['شرکت مجدد در آزمون','sct_exam_answer','sct_exam_next','sct_exam_resume',"addEventListener('change'"] as $needle) if(!str_contains((string)$frontend,$needle)) throw new RuntimeException('Missing sequential exam frontend behavior: '.$needle);
foreach(['without_negative_percent','negative_percent'] as $needle) if(!str_contains($plugin,$needle)) throw new RuntimeException('Missing scoring mode: '.$needle);
if(!str_contains($plugin,'dir="rtl"')) throw new RuntimeException('Exam output must declare RTL direction.');
if(!str_contains((string)$style,'.sct-exam__pie')) throw new RuntimeException('Pie chart styling is missing.');
if(!str_contains((string)$style,'.sct-exam__result-view>h3{text-align:center')) throw new RuntimeException('Centered result heading is missing.');
if(!str_contains((string)$frontend,'آزمون به پایان رسیده')) throw new RuntimeException('Requested completion heading text is missing.');
if(!str_contains($plugin,"'total'=>count(\$context['question_order'])")) throw new RuntimeException('Progress count must use selected attempt questions, not the full bank.');
if(!str_contains($plugin,'name="student_label"')) throw new RuntimeException('Admin participant label editor is missing.');
foreach(array_slice($questions,40) as $question){if(($question['reference']??'')!=='سؤال تألیفی SoroushTechCraft بر اساس سرفصل‌های عمومی ICDL') throw new RuntimeException('New authored questions must be clearly attributed.');}
if(!str_contains($plugin,'shuffle($questionOrder)')) throw new RuntimeException('Randomized question selection/order is missing.');
if(!str_contains((string)file_get_contents(dirname(__DIR__).'/assets/exam.js'),'پایان آزمون و مشاهده نتیجه')) throw new RuntimeException('User-controlled early finish is missing.');
if(!str_contains((string)file_get_contents(dirname(__DIR__).'/assets/exam.css'),'max-height:min(58vh,560px)')) throw new RuntimeException('Compact scrollable question panel is missing.');
foreach(['export_csv','render_analytics','leaderboard_shortcode','_sct_pass_percent','_sct_leaderboard_enabled','sct_exam_export_csv'] as $needle) if(!str_contains($plugin,$needle)) throw new RuntimeException('Missing 0.10.0 feature: '.$needle);
foreach(['چاپ گواهی / ذخیره PDF','حدنصاب قبولی'] as $needle) if(!str_contains((string)$frontend,$needle)) throw new RuntimeException('Missing certificate/pass frontend feature: '.$needle);
echo "Plugin baseline checks passed (80-question bank, randomized attempts, analytics and certificates).\\n";
