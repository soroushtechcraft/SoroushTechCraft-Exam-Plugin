<?php
/**
 * Plugin Name: SoroushTechCraft Exam
 * Plugin URI: https://soroushtechcraft.ir/
 * Description: Branded online exams for educational WordPress websites.
 * Version: 0.10.0
 * Requires at least: 6.2
 * Requires PHP: 8.2
 * Author: SoroushTechCraft
 * Author URI: https://soroushtechcraft.ir/
 * License: GPL-2.0-or-later
 * Text Domain: soroushtechcraft-exam
 */
defined('ABSPATH') || exit;

final class SCT_Exam_Plugin {
 const VERSION = '0.10.0';
 const DB_VERSION = '5';
 private string $table = '';

 public function __construct() {
  global $wpdb;
  $this->table = $wpdb->prefix . 'sct_exam_attempts';
  add_action('init',[$this,'register_type'],10);
  add_action('init',[$this,'seed_sample_exam_on_init'],20);
  add_action('init',[$this,'migrate_published_exam_pages'],30);
  add_action('init',[$this,'maybe_flush_rewrites'],99);
  add_action('transition_post_status',[$this,'sync_exam_page'],10,3);
  add_action('add_meta_boxes',[$this,'meta_box']);
  add_action('save_post_sct_exam',[$this,'save_meta'],10,2);
  add_shortcode('sct_exam',[$this,'shortcode']);
  add_shortcode('sct_exam_catalog',[$this,'catalog_shortcode']);
  add_shortcode('sct_exam_leaderboard',[$this,'leaderboard_shortcode']);
  add_filter('the_content',[$this,'single_exam_content'],20);
  add_action('wp_enqueue_scripts',[$this,'assets']);
  add_action('wp_ajax_sct_exam_start',[$this,'ajax_start']);
  add_action('wp_ajax_nopriv_sct_exam_start',[$this,'ajax_start']);
  add_action('wp_ajax_sct_exam_resume',[$this,'ajax_resume']);
  add_action('wp_ajax_nopriv_sct_exam_resume',[$this,'ajax_resume']);
  add_action('wp_ajax_sct_exam_answer',[$this,'ajax_answer']);
  add_action('wp_ajax_nopriv_sct_exam_answer',[$this,'ajax_answer']);
  add_action('wp_ajax_sct_exam_next',[$this,'ajax_next']);
  add_action('wp_ajax_nopriv_sct_exam_next',[$this,'ajax_next']);
  add_action('wp_ajax_sct_exam_finish',[$this,'ajax_finish']);
  add_action('wp_ajax_nopriv_sct_exam_finish',[$this,'ajax_finish']);
  add_action('admin_post_sct_exam_delete_attempts',[$this,'delete_attempts']);
  add_action('admin_post_sct_exam_update_attempts',[$this,'update_attempts']);
  add_action('admin_post_sct_exam_export_csv',[$this,'export_csv']);
  add_action('admin_menu',[$this,'admin_menu']);
  add_action('admin_enqueue_scripts',[$this,'admin_assets']);
  add_action('plugins_loaded',[$this,'maybe_upgrade']);
 }

 public static function activate(): void {
  global $wpdb;
  $table=$wpdb->prefix.'sct_exam_attempts';
  $charset=$wpdb->get_charset_collate();
  require_once ABSPATH.'wp-admin/includes/upgrade.php';
  $sql="CREATE TABLE {$table} (
   id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
   exam_id bigint(20) unsigned NOT NULL,
   student_name varchar(190) NOT NULL DEFAULT '',
   student_label varchar(190) NOT NULL DEFAULT '',
   attempt_hash char(64) NOT NULL,
   result_hash char(64) DEFAULT NULL,
   started_at datetime NOT NULL,
   submitted_at datetime DEFAULT NULL,
   expires_at datetime NOT NULL,
   score smallint(5) unsigned DEFAULT NULL,
   total_questions smallint(5) unsigned NOT NULL,
   current_question smallint(5) unsigned NOT NULL DEFAULT 0,
   question_order longtext DEFAULT NULL,
   answers_json longtext DEFAULT NULL,
   status varchar(20) NOT NULL DEFAULT 'in_progress',
   PRIMARY KEY  (id),
   UNIQUE KEY attempt_hash (attempt_hash),
   KEY exam_status (exam_id,status),
   KEY submitted_at (submitted_at)
  ) {$charset};";
  dbDelta($sql);
  update_option('sct_exam_db_version',self::DB_VERSION,false);
  self::register_type();
  flush_rewrite_rules();
 }

 private static function seed_sample_exam(): void {
  if(get_option('sct_exam_sample_seeded_v5')) return;
  $file=plugin_dir_path(__FILE__).'data/sample-icdl-questions.json';
  $questions=is_readable($file)?json_decode((string)file_get_contents($file),true):null;
  if(!is_array($questions)||count($questions)<1) return;
  $legacy_id=(int)get_option('sct_exam_sample_seeded_v4',get_option('sct_exam_sample_seeded_v3',0));
  if($legacy_id&&get_post_status($legacy_id)==='draft'){
   $legacy=json_decode((string)get_post_meta($legacy_id,'_sct_questions',true),true);
   $same=is_array($legacy)&&count($legacy)<=count($questions);
   if($same){foreach($legacy as $i=>$oldQuestion){$newQuestion=$questions[$i]??[];if(($oldQuestion['question']??null)!==($newQuestion['question']??null)||($oldQuestion['options']??null)!==($newQuestion['options']??null)||($oldQuestion['answer']??null)!==($newQuestion['answer']??null)){$same=false;break;}}}
   if($same){update_post_meta($legacy_id,'_sct_questions',wp_json_encode($questions,JSON_UNESCAPED_UNICODE));update_post_meta($legacy_id,'_sct_questions_per_attempt',40);update_option('sct_exam_sample_seeded_v5',$legacy_id,false);return;}
  }
  $id=wp_insert_post(['post_type'=>'sct_exam','post_status'=>'draft','post_title'=>__('ICDL Question Bank · 80 Questions','soroushtechcraft-exam'),'post_content'=>__('80-question sample bank. Each attempt draws a randomized set of 40 questions. Review, edit and publish when ready.','soroushtechcraft-exam')],true);
  if(is_wp_error($id)||!$id) return;
  update_post_meta($id,'_sct_duration',20);
  update_post_meta($id,'_sct_questions_per_attempt',40);
  update_post_meta($id,'_sct_questions',wp_json_encode($questions,JSON_UNESCAPED_UNICODE));
  update_option('sct_exam_sample_seeded_v5',(int)$id,false);
 }

 public function maybe_upgrade(): void {
  if(get_option('sct_exam_db_version')!==self::DB_VERSION) self::activate();
 }

 public function maybe_flush_rewrites(): void {
  if(get_option('sct_exam_rewrite_version')!==self::VERSION){flush_rewrite_rules(false);update_option('sct_exam_rewrite_version',self::VERSION,false);}
 }

 public function migrate_published_exam_pages(): void {
  if(get_option('sct_exam_page_migration_v1')) return;
  $ids=get_posts(['post_type'=>'sct_exam','post_status'=>'publish','numberposts'=>200,'fields'=>'ids']);
  foreach($ids as $id){$post=get_post($id);if($post instanceof WP_Post)$this->ensure_exam_page($post);}
  update_option('sct_exam_page_migration_v1',1,false);
 }

 public function sync_exam_page(string $new_status,string $old_status,WP_Post $post): void {
  if($post->post_type!=='sct_exam'||wp_is_post_revision($post->ID)) return;
  $page_id=(int)get_post_meta($post->ID,'_sct_public_page_id',true);
  if($new_status==='publish'){$this->ensure_exam_page($post);return;}
  if($page_id&&get_post_type($page_id)==='page') wp_update_post(['ID'=>$page_id,'post_status'=>'draft']);
 }

 private function ensure_exam_parent_page(): int {
  $saved=(int)get_option('sct_exam_parent_page_id',0);
  if($saved&&get_post_type($saved)==='page') return $saved;
  $existing=get_page_by_path('online-exams',OBJECT,'page');
  if($existing instanceof WP_Post){if(!has_shortcode((string)$existing->post_content,'sct_exam_catalog')) wp_update_post(['ID'=>$existing->ID,'post_content'=>rtrim((string)$existing->post_content)."\n\n[sct_exam_catalog]"]);update_option('sct_exam_parent_page_id',(int)$existing->ID,false);return (int)$existing->ID;}
  $id=wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_title'=>__('Online Exams','soroushtechcraft-exam'),'post_name'=>'online-exams','post_content'=>'[sct_exam_catalog]'],true);
  if(is_wp_error($id)||!$id) return 0;
  update_option('sct_exam_parent_page_id',(int)$id,false);
  return (int)$id;
 }

 private function ensure_exam_page(WP_Post $exam): int {
  $parent=$this->ensure_exam_parent_page();
  if(!$parent){update_post_meta($exam->ID,'_sct_page_generation_error',__('Could not create or locate the Online Exams parent page.','soroushtechcraft-exam'));return 0;}
  $page_id=(int)get_post_meta($exam->ID,'_sct_public_page_id',true);
  $page=['post_type'=>'page','post_status'=>'publish','post_title'=>$exam->post_title,'post_name'=>sanitize_title($exam->post_name),'post_parent'=>$parent,'post_content'=>'[sct_exam id="'.(int)$exam->ID.'"]'];
  if($page_id&&get_post_type($page_id)==='page'){$page['ID']=$page_id;$saved=wp_update_post($page,true);}else{$saved=wp_insert_post($page,true);}
  if(is_wp_error($saved)||!$saved){update_post_meta($exam->ID,'_sct_page_generation_error',is_wp_error($saved)?$saved->get_error_message():__('WordPress returned an empty page ID.','soroushtechcraft-exam'));return 0;}
  delete_post_meta($exam->ID,'_sct_page_generation_error');
  update_post_meta($exam->ID,'_sct_public_page_id',(int)$saved);
  return (int)$saved;
 }

 private function exam_page_url(int $exam_id): string {
  $page_id=(int)get_post_meta($exam_id,'_sct_public_page_id',true);
  if($page_id&&get_post_status($page_id)==='publish') return (string)get_permalink($page_id);
  return (string)get_permalink($exam_id);
 }

 public function seed_sample_exam_on_init(): void {
  self::seed_sample_exam();
 }

 public static function register_type(): void {
  register_post_type('sct_exam',['labels'=>['name'=>__('SCT Exams','soroushtechcraft-exam'),'singular_name'=>__('Exam','soroushtechcraft-exam'),'add_new_item'=>__('Add new exam','soroushtechcraft-exam'),'edit_item'=>__('Edit exam','soroushtechcraft-exam'),'all_items'=>__('All exams','soroushtechcraft-exam')],'public'=>false,'publicly_queryable'=>false,'exclude_from_search'=>true,'show_ui'=>true,'show_in_menu'=>true,'show_in_rest'=>true,'has_archive'=>false,'rewrite'=>false,'menu_icon'=>'dashicons-welcome-learn-more','supports'=>['title','editor','excerpt'],'capability_type'=>'post','map_meta_cap'=>true]);
  register_taxonomy('sct_exam_category',['sct_exam'],['labels'=>['name'=>__('Exam categories','soroushtechcraft-exam'),'singular_name'=>__('Exam category','soroushtechcraft-exam'),'add_new_item'=>__('Add exam category','soroushtechcraft-exam')],'public'=>false,'show_ui'=>true,'show_admin_column'=>true,'show_in_rest'=>true,'hierarchical'=>true,'rewrite'=>false]);
 }

 public function meta_box(): void {
  add_meta_box('sct_exam_data',__('Exam Settings · SoroushTechCraft','soroushtechcraft-exam'),[$this,'render_box'],'sct_exam','normal','high');
 }

 public function render_box(WP_Post $post): void {
  wp_nonce_field('sct_exam_save','sct_exam_nonce_admin');
  $duration=max(1,min(240,(int)get_post_meta($post->ID,'_sct_duration',true)?:20));
  $per_attempt=max(1,min(300,(int)get_post_meta($post->ID,'_sct_questions_per_attempt',true)?:40));
  $json=get_post_meta($post->ID,'_sct_questions',true);
  if(!$json) $json='[]';
  echo '<div class="sct-admin-wrap">';
  $public_page=(int)get_post_meta($post->ID,'_sct_public_page_id',true);$page_error=(string)get_post_meta($post->ID,'_sct_page_generation_error',true);
  if($public_page&&get_post_status($public_page)==='publish') echo '<p class="notice notice-success inline"><a href="'.esc_url(get_permalink($public_page)).'" target="_blank" rel="noopener noreferrer">'.esc_html__('Open public exam page','soroushtechcraft-exam').'</a></p>';
  elseif($page_error!=='') echo '<p class="notice notice-error inline">'.esc_html__('Exam page creation failed: ','soroushtechcraft-exam').esc_html($page_error).'</p>';
  $pass_percent=max(0,min(100,(int)get_post_meta($post->ID,'_sct_pass_percent',true)?:60));
  $leaderboard_enabled=(bool)get_post_meta($post->ID,'_sct_leaderboard_enabled',true);
  echo '<div class="sct-admin-toolbar"><label><strong>'.esc_html__('Duration (minutes)','soroushtechcraft-exam').'</strong> <input type="number" min="1" max="240" name="sct_duration" value="'.esc_attr((string)$duration).'"></label><label><strong>'.esc_html__('Questions per attempt','soroushtechcraft-exam').'</strong> <input type="number" min="1" max="300" name="sct_questions_per_attempt" value="'.esc_attr((string)$per_attempt).'"></label><span>'.esc_html__('Each attempt randomly selects this many questions from the bank.','soroushtechcraft-exam').'</span></div>';
  echo '<div class="sct-admin-toolbar"><label><strong>حدنصاب قبولی (%)</strong> <input type="number" min="0" max="100" name="sct_pass_percent" value="'.esc_attr((string)$pass_percent).'"></label><label><input type="checkbox" name="sct_leaderboard_enabled" value="1" '.checked($leaderboard_enabled,true,false).'> نمایش نام شرکت‌کنندگان در جدول رتبه‌بندی عمومی</label><p class="description">جدول رتبه‌بندی به‌صورت پیش‌فرض خاموش است؛ فقط با فعال‌سازی این گزینه نام‌های نمایشی منتشر می‌شوند.</p></div>';
  echo '<div class="sct-question-toolbar"><strong>'.esc_html__('Question bank','soroushtechcraft-exam').'</strong><button type="button" class="button button-primary" id="sct-add-question">+ '.esc_html__('Add question','soroushtechcraft-exam').'</button></div><div id="sct-question-list" data-empty="'.esc_attr__('No questions yet. Add your first question.','soroushtechcraft-exam').'"></div>';
  echo '<details class="sct-json-editor"><summary>'.esc_html__('Advanced: edit question JSON','soroushtechcraft-exam').'</summary><textarea class="widefat code" rows="14" id="sct_questions" name="sct_questions">'.esc_textarea($json).'</textarea><p class="description">'.esc_html__('The visual editor and JSON are synchronized when the post is saved.','soroushtechcraft-exam').'</p></details>';
  echo '<p class="description">'.esc_html__('Each question supports two to four options, one correct answer and an explanation. Add, edit, reorder or remove questions here.','soroushtechcraft-exam').'</p><p>Powered by <a href="https://soroushtechcraft.ir/" target="_blank" rel="noopener noreferrer">SoroushTechCraft</a></p></div>';
 }
 public function admin_assets(string $hook): void {
  $screen=function_exists('get_current_screen')?get_current_screen():null;
  if(!$screen||$screen->post_type!=='sct_exam'||!in_array($hook,['post.php','post-new.php'],true)) return;
  wp_enqueue_script('sct-exam-admin',plugin_dir_url(__FILE__).'assets/admin.js',[],self::VERSION,true);
  wp_enqueue_style('sct-exam-admin',plugin_dir_url(__FILE__).'assets/admin.css',[],self::VERSION);
 }

 public function save_meta(int $id, WP_Post $post): void {
  if(!isset($_POST['sct_exam_nonce_admin'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['sct_exam_nonce_admin'])),'sct_exam_save')||(defined('DOING_AUTOSAVE')&&DOING_AUTOSAVE)||!current_user_can('edit_post',$id)) return;
  $duration=isset($_POST['sct_duration'])?absint($_POST['sct_duration']):20;
  update_post_meta($id,'_sct_duration',min(240,max(1,$duration)));
  $perAttempt=isset($_POST['sct_questions_per_attempt'])?absint($_POST['sct_questions_per_attempt']):40;
  update_post_meta($id,'_sct_questions_per_attempt',min(300,max(1,$perAttempt)));
  $pass=isset($_POST['sct_pass_percent'])?absint($_POST['sct_pass_percent']):60;
  update_post_meta($id,'_sct_pass_percent',min(100,max(0,$pass)));
  update_post_meta($id,'_sct_leaderboard_enabled',isset($_POST['sct_leaderboard_enabled'])?1:0);
  if(!isset($_POST['sct_questions'])) return;
  $rows=json_decode(wp_unslash($_POST['sct_questions']),true);
  if(is_array($rows['questions']??null)) $rows=$rows['questions'];
  if(!is_array($rows)||count($rows)>300) return;
  $clean=[];
  foreach($rows as $row){
   if(!is_array($row)||!isset($row['question'],$row['options'],$row['answer'])||!is_array($row['options'])) continue;
   $opts=[];
   foreach(['A','B','C','D'] as $k) if(isset($row['options'][$k])) $opts[$k]=sanitize_text_field((string)$row['options'][$k]);
   $ans=strtoupper(sanitize_key((string)$row['answer']));
   $q=sanitize_textarea_field((string)$row['question']);
   if($q===''||count($opts)<2||!isset($opts[$ans])) continue;
   $clean[]=['question'=>$q,'options'=>$opts,'answer'=>$ans,'explanation'=>isset($row['explanation'])?sanitize_textarea_field((string)$row['explanation']):'','reference'=>isset($row['reference'])?sanitize_text_field((string)$row['reference']):''];
  }
  update_post_meta($id,'_sct_questions',wp_json_encode($clean,JSON_UNESCAPED_UNICODE));
 }

 public function assets(): void {
  wp_register_style('sct-exam',plugin_dir_url(__FILE__).'assets/exam.css',[],self::VERSION);
  wp_register_script('sct-exam',plugin_dir_url(__FILE__).'assets/exam.js',[],self::VERSION,true);
  wp_localize_script('sct-exam','SCTExam',['ajaxUrl'=>admin_url('admin-ajax.php'),'nonce'=>wp_create_nonce('sct_exam_frontend'),'strings'=>['start'=>'شروع آزمون','starting'=>'در حال آماده‌سازی آزمون…','next'=>'سؤال بعدی','finish'=>'مشاهده نتیجه','retry'=>'شرکت مجدد در آزمون','correct'=>'پاسخ شما صحیح است.','incorrect'=>'پاسخ شما نادرست است.','time'=>'زمان باقی‌مانده','question'=>'سؤال','of'=>'از','answer'=>'ثبت پاسخ','loading'=>'در حال بررسی پاسخ…','expired'=>'زمان آزمون به پایان رسید.']]);
 }

 public function single_exam_content(string $content): string {
  if(is_admin()||!is_singular('sct_exam')||!in_the_loop()||!is_main_query()||!is_singular()) return $content;
  global $post;
  if(!$post||$post->post_type!=='sct_exam'||$post->post_status!=='publish') return $content;
  if(has_shortcode($content,'sct_exam')) return do_shortcode($content);
  return $content.$this->shortcode(['id'=>$post->ID]);
 }

 public function catalog_shortcode($atts): string {
  $a=shortcode_atts(['per_page'=>12,'category'=>'','show_categories'=>'yes'],(array)$atts,'sct_exam_catalog');
  $perPage=max(1,min(48,absint($a['per_page'])?:12));
  $selected=isset($_GET['sct_category'])?sanitize_title(wp_unslash($_GET['sct_category'])):sanitize_title((string)$a['category']);
  $args=['post_type'=>'sct_exam','post_status'=>'publish','posts_per_page'=>$perPage,'orderby'=>'date','order'=>'DESC'];
  if($selected!=='') $args['tax_query']=[['taxonomy'=>'sct_exam_category','field'=>'slug','terms'=>$selected]];
  $query=new WP_Query($args);
  $terms=get_terms(['taxonomy'=>'sct_exam_category','hide_empty'=>true]);
  ob_start();
  echo '<section class="sct-catalog" dir="auto"><header class="sct-catalog__header"><div class="sct-catalog__eyebrow">SOROUSH TECH CRAFT · ONLINE EXAM CENTER</div><h2>'.esc_html__('Online examinations','soroushtechcraft-exam').'</h2><p>'.esc_html__('Choose an exam, review its details and start when you are ready.','soroushtechcraft-exam').'</p></header>';
  if($a['show_categories']==='yes'&&is_array($terms)&&!is_wp_error($terms)&&$terms){
   echo '<nav class="sct-catalog__filters" aria-label="'.esc_attr__('Exam categories','soroushtechcraft-exam').'"><a class="'.($selected===''?'is-active':'').'" href="'.esc_url(remove_query_arg('sct_category')).'">'.esc_html__('All exams','soroushtechcraft-exam').'</a>';
   foreach($terms as $term) echo '<a class="'.($selected===$term->slug?'is-active':'').'" href="'.esc_url(add_query_arg('sct_category',$term->slug,remove_query_arg('sct_category'))).'">'.esc_html($term->name).' <span>'.(int)$term->count.'</span></a>';
   echo '</nav>';
  }
  if($query->have_posts()){
   echo '<div class="sct-catalog__grid">';
   while($query->have_posts()){$query->the_post();$id=get_the_ID();$duration=max(1,min(240,(int)get_post_meta($id,'_sct_duration',true)?:20));$questions=json_decode((string)get_post_meta($id,'_sct_questions',true),true);$bankCount=is_array($questions)?count($questions):0;$count=max(1,min($bankCount,(int)get_post_meta($id,'_sct_questions_per_attempt',true)?:40));$description=get_the_excerpt();if($description==='')$description=wp_trim_words(wp_strip_all_tags(get_the_content()),26);$cats=get_the_terms($id,'sct_exam_category');
    echo '<article class="sct-catalog__card"><div class="sct-catalog__card-top"><span class="sct-catalog__tag">'.esc_html__('ONLINE EXAM','soroushtechcraft-exam').'</span><span class="sct-catalog__brand">SCT</span></div><h3><a href="'.esc_url($this->exam_page_url($id)).'">'.esc_html(get_the_title()).'</a></h3><p>'.esc_html($description).'</p><div class="sct-catalog__meta"><span>'.esc_html(sprintf(_n('%d question','%d questions',$count,'soroushtechcraft-exam'),$count)).'</span><span>'.esc_html(sprintf(_n('%d minute','%d minutes',$duration,'soroushtechcraft-exam'),$duration)).'</span></div>';
    if(is_array($cats)&&!is_wp_error($cats)){echo '<div class="sct-catalog__terms">';foreach($cats as $cat)echo '<span>'.esc_html($cat->name).'</span>';echo '</div>';}
    echo '<a class="sct-catalog__start" href="'.esc_url($this->exam_page_url($id)).'">'.esc_html__('View exam & start','soroushtechcraft-exam').' <span aria-hidden="true">←</span></a></article>';
   }
   echo '</div>';
  } else echo '<p class="sct-catalog__empty">'.esc_html__('No published exams found. Publish an exam from SCT Exams to display it here.','soroushtechcraft-exam').'</p>';
  wp_reset_postdata();
  echo '<footer class="sct-catalog__footer">Powered by <a href="https://soroushtechcraft.ir/" target="_blank" rel="noopener noreferrer">SoroushTechCraft</a></footer></section>';
  return (string)ob_get_clean();
 }

 public function shortcode($atts): string {
  $a=shortcode_atts(['id'=>0],$atts,'sct_exam');
  $id=absint($a['id']);
  $exam=get_post($id);
  if(!$exam||$exam->post_type!=='sct_exam'||$exam->post_status!=='publish') return '';
  $questions=json_decode((string)get_post_meta($id,'_sct_questions',true),true);
  if(!is_array($questions)||!$questions) return '<p>'.esc_html__('No valid questions are available.','soroushtechcraft-exam').'</p>';
  wp_enqueue_style('sct-exam');
  wp_enqueue_script('sct-exam');
  $duration=max(1,min(240,(int)get_post_meta($id,'_sct_duration',true)?:20));
  $perAttempt=max(1,min(count($questions),(int)get_post_meta($id,'_sct_questions_per_attempt',true)?:40));
  ob_start();
  echo '<section class="sct-exam" dir="rtl" lang="fa" data-exam-id="'.esc_attr((string)$id).'" data-duration="'.esc_attr((string)($duration*60)).'" data-total="'.esc_attr((string)$perAttempt).'">';
  echo '<header><div class="sct-exam__eyebrow">SOROUSH TECH CRAFT · EXAM ENGINE</div><h2>'.esc_html(get_the_title($exam)).'</h2><p class="sct-exam__intro">این آزمون شامل '.esc_html((string)$perAttempt).' سؤال از بانک '.esc_html((string)count($questions)).' سؤالی است و '.esc_html((string)$duration).' دقیقه زمان دارد. در هر بار شرکت، سؤال‌ها به‌صورت تصادفی انتخاب می‌شوند. پاسخ هر سؤال بلافاصله بررسی می‌شود و پس از مشاهده بازخورد می‌توانید به سؤال بعدی بروید. بازگشت به سؤال قبلی امکان‌پذیر نیست.</p></header>';
  echo '<div class="sct-exam__start" data-sct-start-panel><label class="sct-exam__student-label" for="sct-student-name-'.esc_attr((string)$id).'">نام نمایشی (اختیاری)</label><input class="sct-exam__student-input" id="sct-student-name-'.esc_attr((string)$id).'" type="text" maxlength="190" autocomplete="off" placeholder="در صورت تمایل نام خود را وارد کنید" data-sct-student-name><p>ثبت‌نام و ساخت حساب کاربری لازم نیست. در صورت خالی ماندن نام، مدیر می‌تواند بعداً نام و برچسب این تلاش را در پنل ثبت کند.</p><button type="button" data-sct-start>شروع آزمون</button></div>';
  echo '<div class="sct-exam__workspace" data-sct-workspace hidden><div class="sct-exam__status"><span class="sct-exam__timer">'.esc_html__('Time left','soroushtechcraft-exam').' <strong data-sct-timer>--:--</strong></span><span class="sct-exam__progress" data-sct-progress></span></div><div data-sct-question></div><div data-sct-feedback aria-live="polite"></div><div class="sct-exam__controls" data-sct-controls></div></div>';
  echo '<div class="sct-exam__result-view" data-sct-result hidden></div><div class="sct-exam__error" data-sct-error role="alert" hidden></div>';
  echo '<footer>Powered by <a href="https://soroushtechcraft.ir/" target="_blank" rel="noopener noreferrer">SoroushTechCraft</a></footer></section>';
  return (string)ob_get_clean();
 }

 private function ajax_exam_context(bool $allowExpired=false): array {
  check_ajax_referer('sct_exam_frontend','nonce');
  $exam_id=isset($_POST['exam_id'])?absint($_POST['exam_id']):0;
  $token=isset($_POST['token'])&&is_string($_POST['token'])?sanitize_text_field(wp_unslash($_POST['token'])):'';
  if(!$exam_id||!preg_match('/^[a-f0-9]{64}$/',$token)) wp_send_json_error(['message'=>'درخواست آزمون معتبر نیست.'],403);
  $exam=get_post($exam_id);
  if(!$exam||$exam->post_type!=='sct_exam'||$exam->post_status!=='publish') wp_send_json_error(['message'=>'این آزمون در دسترس نیست.'],404);
  global $wpdb;
  $attempt=$wpdb->get_row($wpdb->prepare("SELECT * FROM {$this->table} WHERE exam_id=%d AND attempt_hash=%s AND status='in_progress' LIMIT 1",$exam_id,hash('sha256',$token)),ARRAY_A);
  if(!$attempt) wp_send_json_error(['message'=>'این تلاش معتبر نیست یا قبلاً پایان یافته است.'],403);
  $expires=strtotime((string)$attempt['expires_at'].' UTC');
  if($expires===false||time()>$expires+5){
   if(!$allowExpired) wp_send_json_error(['message'=>'زمان آزمون به پایان رسیده است.'],410);
  }
  $questions=json_decode((string)get_post_meta($exam_id,'_sct_questions',true),true);
  if(!is_array($questions)||!$questions) wp_send_json_error(['message'=>'بانک سؤال معتبر نیست.'],500);
  $answers=json_decode((string)($attempt['answers_json']??''),true);
  if(!is_array($answers)) $answers=[];
  $questionOrder=json_decode((string)($attempt['question_order']??''),true);
  if(!is_array($questionOrder)||!$questionOrder){$questionOrder=array_slice(array_keys($questions),0,max(1,(int)$attempt['total_questions']));}
  $questionOrder=array_values(array_filter($questionOrder,static fn($index)=>is_int($index)&&array_key_exists($index,$questions)));
  return ['exam_id'=>$exam_id,'token'=>$token,'exam'=>$exam,'attempt'=>$attempt,'questions'=>$questions,'question_order'=>$questionOrder,'answers'=>$answers,'remaining'=>max(0,$expires-time())];
 }

 private function ajax_question_payload(array $context,int $index): array {
  $originalIndex=$context['question_order'][$index]??null;
  $q=is_int($originalIndex)?($context['questions'][$originalIndex]??null):null;
  if(!is_array($q)) return [];
  return ['index'=>$index,'total'=>count($context['question_order']),'question'=>(string)($q['question']??''),'options'=>array_map(static fn($v)=> (string)$v,(array)($q['options']??[])),'reference'=>(string)($q['reference']??''),'remaining'=>$context['remaining']];
 }

 private function ajax_answer_feedback(array $context,int $index,string $given): array {
  $originalIndex=$context['question_order'][$index]??null;
  $q=is_int($originalIndex)?($context['questions'][$originalIndex]??[]):[];
  $key=(string)($q['answer']??'');
  return ['correct'=>($given!==''&&hash_equals($key,$given)),'selected'=>$given,'correct_key'=>$key,'correct_label'=>(string)(($q['options']??[])[$key]??$key),'explanation'=>(string)($q['explanation']??''),'reference'=>(string)($q['reference']??'')];
 }

 public function ajax_start(): void {
  check_ajax_referer('sct_exam_frontend','nonce');
  $id=isset($_POST['exam_id'])?absint($_POST['exam_id']):0;
  $studentName=isset($_POST['student_name'])?sanitize_text_field(wp_unslash($_POST['student_name'])):'';
    if(function_exists('mb_substr')) $studentName=mb_substr($studentName,0,190);
  else $studentName=substr($studentName,0,190);
  $exam=get_post($id);
  if(!$exam||$exam->post_type!=='sct_exam'||$exam->post_status!=='publish') wp_send_json_error(['message'=>'این آزمون در دسترس نیست.'],404);
  $questions=json_decode((string)get_post_meta($id,'_sct_questions',true),true);
  if(!is_array($questions)||!$questions) wp_send_json_error(['message'=>'بانک سؤال معتبر نیست.'],500);
  $duration=max(1,min(240,(int)get_post_meta($id,'_sct_duration',true)?:20));
  $perAttempt=max(1,min(count($questions),(int)get_post_meta($id,'_sct_questions_per_attempt',true)?:40));
  $questionOrder=array_keys($questions);shuffle($questionOrder);$questionOrder=array_slice($questionOrder,0,$perAttempt);
  $token=bin2hex(random_bytes(32));
  $started=current_time('mysql',true);
  $expires=gmdate('Y-m-d H:i:s',time()+($duration*60));
  global $wpdb;
  $inserted=$wpdb->insert($this->table,['exam_id'=>$id,'student_name'=>$studentName,'attempt_hash'=>hash('sha256',$token),'started_at'=>$started,'expires_at'=>$expires,'total_questions'=>count($questionOrder),'current_question'=>0,'question_order'=>wp_json_encode($questionOrder),'status'=>'in_progress'],['%d','%s','%s','%s','%s','%d','%d','%s','%s']);
  if(!$inserted) wp_send_json_error(['message'=>'ایجاد تلاش آزمون ناموفق بود. دوباره تلاش کنید.'],500);
  $context=['questions'=>$questions,'question_order'=>$questionOrder,'remaining'=>$duration*60];
  wp_send_json_success(['token'=>$token,'question'=>$this->ajax_question_payload($context,0),'remaining'=>$duration*60]);
 }

 public function ajax_resume(): void {
  $context=$this->ajax_exam_context();
  $index=(int)$context['attempt']['current_question'];
  if(isset($context['answers'][(string)$index])){
   $given=(string)$context['answers'][(string)$index];
   wp_send_json_success(['state'=>'answered','question'=>$this->ajax_question_payload($context,$index),'feedback'=>$this->ajax_answer_feedback($context,$index,$given),'remaining'=>$context['remaining']]);
  }
  wp_send_json_success(['state'=>'question','question'=>$this->ajax_question_payload($context,$index),'remaining'=>$context['remaining']]);
 }

 public function ajax_answer(): void {
  $context=$this->ajax_exam_context();
  $index=isset($_POST['question_index'])?absint($_POST['question_index']):-1;
  $current=(int)$context['attempt']['current_question'];
  if($index!==$current||isset($context['answers'][(string)$index])) wp_send_json_error(['message'=>'این سؤال قبلاً پاسخ داده شده یا ترتیب آزمون معتبر نیست.'],409);
  $originalIndex=$context['question_order'][$index]??null;
  $q=is_int($originalIndex)?($context['questions'][$originalIndex]??null):null;
  $given=isset($_POST['answer'])&&is_string($_POST['answer'])?strtoupper(sanitize_key(wp_unslash($_POST['answer']))):'';
  if(!is_array($q)||!isset(($q['options']??[])[$given])) wp_send_json_error(['message'=>'یک گزینه معتبر انتخاب کنید.'],422);
  $context['answers'][(string)$index]=$given;
  global $wpdb;
  $updated=$wpdb->update($this->table,['answers_json'=>wp_json_encode($context['answers'],JSON_UNESCAPED_UNICODE)],['id'=>(int)$context['attempt']['id'],'status'=>'in_progress','current_question'=>$current],['%s'],['%d','%s','%d']);
  if($updated!==1) wp_send_json_error(['message'=>'ثبت پاسخ انجام نشد؛ وضعیت آزمون تغییر کرده است.'],409);
  wp_send_json_success(['feedback'=>$this->ajax_answer_feedback($context,$index,$given),'remaining'=>$context['remaining']]);
 }

 public function ajax_next(): void {
  $context=$this->ajax_exam_context();
  $current=(int)$context['attempt']['current_question'];
  if(!isset($context['answers'][(string)$current])) wp_send_json_error(['message'=>'ابتدا باید به سؤال جاری پاسخ دهید.'],409);
  $next=$current+1;
  if($next>=count($context['question_order'])){
   wp_send_json_success(['state'=>'result','result'=>$this->complete_attempt($context)]);
  }
  global $wpdb;
  $updated=$wpdb->update($this->table,['current_question'=>$next],['id'=>(int)$context['attempt']['id'],'status'=>'in_progress','current_question'=>$current],['%d'],['%d','%s','%d']);
  if($updated!==1) wp_send_json_error(['message'=>'جابجایی به سؤال بعدی ممکن نشد. صفحه را تازه‌سازی کنید.'],409);
  $context['attempt']['current_question']=$next;
  wp_send_json_success(['state'=>'question','question'=>$this->ajax_question_payload($context,$next)]);
 }

 public function ajax_finish(): void {
  $context=$this->ajax_exam_context(true);
  wp_send_json_success(['state'=>'result','result'=>$this->complete_attempt($context)]);
 }

 private function complete_attempt(array $context): array {
  $questions=$context['questions'];$answers=$context['answers'];$correct=0;$wrong=0;$unanswered=0;$penalty=0.0;
  foreach($context['question_order'] as $i=>$originalIndex){
   $q=$questions[$originalIndex]??[];
   $given=(string)($answers[(string)$i]??'');
   if($given===''){$unanswered++;continue;}
   if(hash_equals((string)($q['answer']??''),$given)){$correct++;continue;}
   $wrong++;$optionCount=max(2,count((array)($q['options']??[])));$penalty+=1/($optionCount-1);
  }
  $total=count($context['question_order']);
  $negativeScore=max(0.0,$correct-$penalty);
  $withoutPercent=round(($correct/max(1,$total))*100,2);
  $withPercent=round(($negativeScore/max(1,$total))*100,2);
  global $wpdb;
  $wpdb->update($this->table,['submitted_at'=>current_time('mysql',true),'score'=>$correct,'answers_json'=>wp_json_encode($answers,JSON_UNESCAPED_UNICODE),'status'=>'submitted'],['id'=>(int)$context['attempt']['id'],'status'=>'in_progress'],['%s','%d','%s','%s'],['%d','%s']);
  $passPercent=(int)get_post_meta((int)$context['exam_id'],'_sct_pass_percent',true);if($passPercent<1)$passPercent=60;
  return ['total'=>$total,'correct'=>$correct,'wrong'=>$wrong,'unanswered'=>$unanswered,'negative_score'=>round($negativeScore,2),'without_negative_score'=>$correct,'negative_percent'=>$withPercent,'without_negative_percent'=>$withoutPercent,'penalty'=>round($penalty,2),'pass_percent'=>$passPercent,'passed'=>($withoutPercent >= $passPercent),'student_name'=>(string)($context['attempt']['student_name']??''),'exam_title'=>(string)$context['exam']->post_title];
 }

 public function submit(): void {
  $id=isset($_POST['exam_id'])?absint($_POST['exam_id']):0;
  if(!$id||!isset($_POST['sct_exam_nonce'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['sct_exam_nonce'])),'sct_exam_submit_'.$id)) wp_die(esc_html__('Invalid submission.','soroushtechcraft-exam'),403);
  $exam=get_post($id);
  if(!$exam||$exam->post_type!=='sct_exam'||$exam->post_status!=='publish') wp_die(esc_html__('Exam unavailable.','soroushtechcraft-exam'),404);
  $attemptId=isset($_POST['attempt_id'])?absint($_POST['attempt_id']):0;
  $rawToken=isset($_POST['attempt_token'])?sanitize_text_field(wp_unslash($_POST['attempt_token'])):'';
  if(!$attemptId||!preg_match('/^[a-f0-9]{64}$/',$rawToken)) wp_die(esc_html__('Invalid exam attempt.','soroushtechcraft-exam'),403);
  global $wpdb;
  $attempt=$wpdb->get_row($wpdb->prepare("SELECT * FROM {$this->table} WHERE id=%d AND exam_id=%d AND attempt_hash=%s AND status='in_progress' LIMIT 1",$attemptId,$id,hash('sha256',$rawToken)),ARRAY_A);
  if(!$attempt) wp_die(esc_html__('This attempt is invalid or has already been submitted.','soroushtechcraft-exam'),403);
  $now=time();$expires=strtotime($attempt['expires_at'].' UTC');
  if($expires===false||$now>$expires+5){
   $wpdb->update($this->table,['status'=>'expired'],['id'=>$attemptId,'status'=>'in_progress'],['%s'],['%d','%s']);
   wp_die(esc_html__('The exam time has expired. Please start a new attempt.','soroushtechcraft-exam'),403);
  }
  $qs=json_decode((string)get_post_meta($id,'_sct_questions',true),true);
  if(!is_array($qs)||!$qs) wp_die(esc_html__('No questions.','soroushtechcraft-exam'),400);
  $answers=isset($_POST['answers'])&&is_array($_POST['answers'])?wp_unslash($_POST['answers']):[];
  $clean=[];$score=0;
  foreach($qs as $i=>$q){
   $given=isset($answers[$i])&&is_string($answers[$i])?strtoupper(sanitize_key($answers[$i])):'';
   if(!isset(($q['options']??[])[$given])) $given='';
   $clean[(string)$i]=$given;
   if($given!==''&&hash_equals((string)($q['answer']??''),$given)) $score++;
  }
  $total=count($qs);$resultToken=bin2hex(random_bytes(32));
  $updated=$wpdb->update($this->table,['result_hash'=>hash('sha256',$resultToken),'submitted_at'=>current_time('mysql',true),'score'=>$score,'answers_json'=>wp_json_encode($clean),'status'=>'submitted'],['id'=>$attemptId,'status'=>'in_progress'],['%s','%s','%d','%s','%s'],['%d','%s']);
  if($updated!==1) wp_die(esc_html__('This attempt was already submitted.','soroushtechcraft-exam'),409);
  $back=wp_get_referer()?:get_permalink($id);
  wp_safe_redirect(add_query_arg('sct_result',$resultToken,$back));exit;
 }

 public function admin_menu(): void {
  add_submenu_page('edit.php?post_type=sct_exam',__('Exam Attempts','soroushtechcraft-exam'),__('Exam Attempts','soroushtechcraft-exam'),'manage_options','sct-exam-attempts',[$this,'render_attempts']);
  add_submenu_page('edit.php?post_type=sct_exam','گزارش تحلیلی','گزارش تحلیلی','manage_options','sct-exam-analytics',[$this,'render_analytics']);
 }

 public function export_csv(): void {
  if(!current_user_can('manage_options')) wp_die(esc_html__('You are not allowed to export exam reports.','soroushtechcraft-exam'),403);
  check_admin_referer('sct_exam_export_csv');
  global $wpdb;
  $rows=$wpdb->get_results("SELECT a.id,a.student_name,a.student_label,a.exam_id,a.started_at,a.submitted_at,a.score,a.total_questions,a.status,p.post_title FROM {$this->table} a LEFT JOIN {$wpdb->posts} p ON p.ID=a.exam_id ORDER BY a.id DESC",ARRAY_A);
  nocache_headers();
  header('Content-Type: text/csv; charset=UTF-8');
  header('Content-Disposition: attachment; filename=soroushtechcraft-exam-results-'.gmdate('Y-m-d').'.csv');
  $out=fopen('php://output','w');if(!$out)wp_die('Could not create export.',500);
  fwrite($out,"\xEF\xBB\xBF");
  fputcsv($out,['ID','Participant','Admin label','Exam','Started UTC','Submitted UTC','Correct score','Question count','Status']);
  $safe=static function($value): string {$value=(string)$value;return preg_match('/^[=+@\\-\\t\\r]/',$value)?"'".$value:$value;};
  foreach($rows as $row) fputcsv($out,[(int)$row['id'],$safe($row['student_name']),$safe($row['student_label']),$safe($row['post_title']),$row['started_at'],$row['submitted_at'],$row['score'],$row['total_questions'],$row['status']]);
  fclose($out);exit;
 }

 public function render_analytics(): void {
  if(!current_user_can('manage_options')) wp_die(esc_html__('You are not allowed to view exam analytics.','soroushtechcraft-exam'),403);
  global $wpdb;
  $rows=$wpdb->get_results("SELECT exam_id,COUNT(*) AS attempts,SUM(status='submitted') AS completed,AVG(CASE WHEN status='submitted' AND total_questions>0 THEN score/total_questions*100 END) AS average_score,MAX(submitted_at) AS latest_submission FROM {$this->table} GROUP BY exam_id ORDER BY attempts DESC",ARRAY_A);
  echo '<div class="wrap"><h1>داشبورد تحلیل عملکرد آزمون‌ها</h1><p>آمار بر اساس تلاش‌های ثبت‌شده در این سایت محاسبه شده است.</p><table class="widefat striped"><thead><tr><th>آزمون</th><th>کل تلاش‌ها</th><th>تکمیل‌شده</th><th>میانگین درصد پاسخ صحیح</th><th>آخرین ارسال (UTC)</th></tr></thead><tbody>';
  foreach($rows as $row){
   $examId=(int)$row['exam_id'];$avg=$row['average_score']===null?'—':number_format((float)$row['average_score'],1).'%';
   echo '<tr><td>'.esc_html(get_the_title($examId)).'</td><td>'.(int)$row['attempts'].'</td><td>'.(int)$row['completed'].'</td><td>'.esc_html($avg).'</td><td>'.esc_html((string)$row['latest_submission']).'</td></tr>';
  }
  if(!$rows)echo '<tr><td colspan="5">هنوز داده‌ای ثبت نشده است.</td></tr>';
  echo '</tbody></table><p>Powered by <a href="https://soroushtechcraft.ir/" target="_blank" rel="noopener noreferrer">SoroushTechCraft</a></p></div>';
 }

 public function leaderboard_shortcode($atts): string {
  global $wpdb;
  $args=shortcode_atts(['exam_id'=>0,'limit'=>10],(array)$atts,'sct_exam_leaderboard');
  $examId=absint($args['exam_id']);$limit=max(1,min(50,absint($args['limit'])?:10));
  if(!$examId||get_post_type($examId)!=='sct_exam'||!get_post_meta($examId,'_sct_leaderboard_enabled',true))return '';
  $rows=$wpdb->get_results($wpdb->prepare("SELECT student_name,score,total_questions FROM {$this->table} WHERE exam_id=%d AND status='submitted' AND total_questions>0 AND student_name<>'' ORDER BY (score/total_questions) DESC,submitted_at ASC LIMIT %d",$examId,$limit),ARRAY_A);
  ob_start();
  echo '<section class="sct-exam-leaderboard" dir="rtl"><h3>جدول برترین شرکت‌کنندگان</h3><table><thead><tr><th>رتبه</th><th>نام نمایشی</th><th>درصد پاسخ صحیح</th></tr></thead><tbody>';
  $rank=0;
  foreach($rows as $row){$rank++;$percent=round(100*(int)$row['score']/max(1,(int)$row['total_questions']),1);echo '<tr><td>'.$rank.'</td><td>'.esc_html((string)$row['student_name']).'</td><td>'.esc_html((string)$percent).'%</td></tr>';}
  if(!$rows)echo '<tr><td colspan="3">هنوز نتیجه‌ای برای نمایش وجود ندارد.</td></tr>';
  echo '</tbody></table><footer>Powered by <a href="https://soroushtechcraft.ir/" target="_blank" rel="noopener noreferrer">SoroushTechCraft</a></footer></section>';
  return (string)ob_get_clean();
 }

 public function delete_attempts(): void {
  if(!current_user_can('manage_options')) wp_die(esc_html__('You are not allowed to delete exam reports.','soroushtechcraft-exam'),403);
  check_admin_referer('sct_exam_delete_attempts');
  $ids=isset($_POST['attempt_ids'])&&is_array($_POST['attempt_ids'])?array_values(array_unique(array_filter(array_map('absint',wp_unslash($_POST['attempt_ids']))))):[];
  global $wpdb;$deleted=0;
  foreach($ids as $id){$deleted+=(int)$wpdb->delete($this->table,['id'=>$id],['%d']);}
  wp_safe_redirect(add_query_arg('sct_deleted',$deleted,admin_url('edit.php?post_type=sct_exam&page=sct-exam-attempts')));exit;
 }

 public function render_attempts(): void {
  if(!current_user_can('manage_options')) wp_die(esc_html__('You are not allowed to view exam reports.','soroushtechcraft-exam'),403);
  global $wpdb;
  $rows=$wpdb->get_results("SELECT a.id,a.exam_id,a.student_name,a.student_label,a.started_at,a.submitted_at,a.score,a.total_questions,a.status,p.post_title FROM {$this->table} a LEFT JOIN {$wpdb->posts} p ON p.ID=a.exam_id ORDER BY a.id DESC LIMIT 100",ARRAY_A);
  echo '<div class="wrap"><h1>'.esc_html__('SoroushTechCraft Exam Attempts','soroushtechcraft-exam').'</h1><p>نام و برچسب هر تلاش را بدون ساخت حساب کاربری برای شرکت‌کننده ثبت یا ویرایش کنید. این اطلاعات فقط به همان تلاش آزمون متصل است.</p>';
  echo '<p><a class="button button-primary" href="'.esc_url(wp_nonce_url(admin_url('admin-post.php?action=sct_exam_export_csv'),'sct_exam_export_csv')).'">دریافت خروجی Excel / CSV</a></p>';
  if(isset($_GET['sct_deleted'])) echo '<div class="notice notice-success is-dismissible"><p>'.esc_html(sprintf(__('%d attempt record(s) deleted.','soroushtechcraft-exam'),absint($_GET['sct_deleted']))).'</p></div>';
  if(isset($_GET['sct_updated'])) echo '<div class="notice notice-success is-dismissible"><p>'.esc_html(sprintf(__('%d attempt record(s) updated.','soroushtechcraft-exam'),absint($_GET['sct_updated']))).'</p></div>';
  echo '<h2>نام‌گذاری و برچسب‌گذاری تلاش‌ها</h2><table class="widefat striped"><thead><tr><th>ID داخلی تلاش</th><th>نام شرکت‌کننده</th><th>برچسب مدیریتی</th><th>آزمون</th><th>تاریخ شروع</th><th>نمره</th><th>وضعیت</th><th>عملیات</th></tr></thead><tbody>';
  foreach($rows as $r){
   $id=(int)$r['id'];$formId='sct-update-attempt-'.$id;$score=$r['score']===null?'—':(int)$r['score'].' / '.(int)$r['total_questions'];
   echo '<tr><td><form id="'.esc_attr($formId).'" method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="sct_exam_update_attempts"><input type="hidden" name="attempt_id" value="'.$id.'">';
   echo wp_nonce_field('sct_exam_update_attempt_'.$id,'_wpnonce',true,false);
   echo '</form>'.$id.'</td><td><input form="'.esc_attr($formId).'" type="text" maxlength="190" name="student_name" value="'.esc_attr((string)$r['student_name']).'" placeholder="نام شرکت‌کننده"></td><td><input form="'.esc_attr($formId).'" type="text" maxlength="190" name="student_label" value="'.esc_attr((string)$r['student_label']).'" placeholder="مثلاً کلاس A / گروه اول"></td><td>'.esc_html((string)$r['post_title']).'</td><td>'.esc_html((string)$r['started_at']).'</td><td>'.esc_html($score).'</td><td>'.esc_html((string)$r['status']).'</td><td><button form="'.esc_attr($formId).'" type="submit" class="button button-primary">ذخیره</button></td></tr>';
  }
  if(!$rows) echo '<tr><td colspan="8">'.esc_html__('No attempts recorded yet.','soroushtechcraft-exam').'</td></tr>';
  echo '</tbody></table>';
  echo '<h2 style="margin-top:28px">حذف سوابق آزمون</h2><form method="post" action="'.esc_url(admin_url('admin-post.php')).'" onsubmit="return confirm(\''.esc_js(__('Delete the selected attempt records permanently?','soroushtechcraft-exam')).'\');"><input type="hidden" name="action" value="sct_exam_delete_attempts">';
  wp_nonce_field('sct_exam_delete_attempts');
  echo '<table class="widefat striped"><thead><tr><td class="check-column"><input type="checkbox" onclick="document.querySelectorAll(\'.sct-attempt-check\').forEach(x=>x.checked=this.checked)"></td><th>ID</th><th>شرکت‌کننده</th><th>آزمون</th><th>تاریخ ثبت</th><th>وضعیت</th></tr></thead><tbody>';
  foreach($rows as $r) echo '<tr><th class="check-column"><input class="sct-attempt-check" type="checkbox" name="attempt_ids[]" value="'.(int)$r['id'].'"></th><td>'.(int)$r['id'].'</td><td>'.esc_html((string)($r['student_name']?:'—')).'</td><td>'.esc_html((string)$r['post_title']).'</td><td>'.esc_html((string)$r['started_at']).'</td><td>'.esc_html((string)$r['status']).'</td></tr>';
  if(!$rows) echo '<tr><td colspan="6">سابقه‌ای برای حذف وجود ندارد.</td></tr>';
  echo '</tbody></table><p><button type="submit" class="button button-secondary">حذف سوابق انتخاب‌شده</button></p></form><p>Powered by <a href="https://soroushtechcraft.ir/" target="_blank" rel="noopener noreferrer">SoroushTechCraft</a></p></div>';
 }

 public function update_attempts(): void {
  if(!current_user_can('manage_options')) wp_die(esc_html__('You are not allowed to update exam reports.','soroushtechcraft-exam'),403);
  $id=isset($_POST['attempt_id'])?absint($_POST['attempt_id']):0;
  if(!$id) wp_die(esc_html__('Invalid attempt.','soroushtechcraft-exam'),400);
  check_admin_referer('sct_exam_update_attempt_'.$id);
  $name=isset($_POST['student_name'])?sanitize_text_field(wp_unslash($_POST['student_name'])):'';
  $label=isset($_POST['student_label'])?sanitize_text_field(wp_unslash($_POST['student_label'])):'';
  if(function_exists('mb_substr')){$name=mb_substr($name,0,190);$label=mb_substr($label,0,190);}else{$name=substr($name,0,190);$label=substr($label,0,190);}
  global $wpdb;
  $updated=$wpdb->update($this->table,['student_name'=>$name,'student_label'=>$label],['id'=>$id],['%s','%s'],['%d']);
  if($updated===false) wp_die(esc_html__('Could not update this attempt.','soroushtechcraft-exam'),500);
  wp_safe_redirect(add_query_arg('sct_updated',1,admin_url('edit.php?post_type=sct_exam&page=sct-exam-attempts')));exit;
 }
}

register_activation_hook(__FILE__,['SCT_Exam_Plugin','activate']);
register_deactivation_hook(__FILE__,static function(): void {flush_rewrite_rules(false);});
new SCT_Exam_Plugin();
