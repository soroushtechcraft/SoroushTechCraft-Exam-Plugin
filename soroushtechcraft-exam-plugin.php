<?php
/**
 * Plugin Name: SoroushTechCraft Exam
 * Plugin URI: https://soroushtechcraft.ir/
 * Description: Branded online exams for educational WordPress websites.
 * Version: 0.1.1
 * Requires at least: 6.2
 * Requires PHP: 8.2
 * Author: SoroushTechCraft
 * Author URI: https://soroushtechcraft.ir/
 * License: GPL-2.0-or-later
 * Text Domain: soroushtechcraft-exam
 */
defined('ABSPATH') || exit;
final class SCT_Exam_Plugin {
 public function __construct() {
  add_action('init',[$this,'register_type']); add_action('add_meta_boxes',[$this,'meta_box']);
  add_action('save_post_sct_exam',[$this,'save_meta'],10,2); add_shortcode('sct_exam',[$this,'shortcode']);
  add_action('wp_enqueue_scripts',[$this,'assets']); add_action('admin_post_sct_exam_submit',[$this,'submit']);
  add_action('admin_post_nopriv_sct_exam_submit',[$this,'submit']);
 }
 public function register_type(): void {
  register_post_type('sct_exam',['labels'=>['name'=>__('SCT Exams','soroushtechcraft-exam'),'singular_name'=>__('Exam','soroushtechcraft-exam')],'public'=>false,'show_ui'=>true,'show_in_menu'=>true,'menu_icon'=>'dashicons-welcome-learn-more','supports'=>['title','editor'],'capability_type'=>'post','map_meta_cap'=>true]);
 }
 public function meta_box(): void { add_meta_box('sct_exam_data',__('Exam Settings · SoroushTechCraft','soroushtechcraft-exam'),[$this,'render_box'],'sct_exam','normal','high'); }
 public function render_box(WP_Post $post): void {
  wp_nonce_field('sct_exam_save','sct_exam_nonce_admin');
  $duration=max(1,min(240,(int)get_post_meta($post->ID,'_sct_duration',true)?:20));
  $json=get_post_meta($post->ID,'_sct_questions',true);
  if(!$json) $json=wp_json_encode([['question'=>'Replace this sample with verified licensed content.','options'=>['A'=>'Option A','B'=>'Option B','C'=>'Option C','D'=>'Option D'],'answer'=>'A','explanation'=>'','source'=>'']],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
  echo '<p><label>Duration (minutes) <input type="number" min="1" max="240" name="sct_duration" value="'.esc_attr((string)$duration).'"></label></p>';
  echo '<p><label for="sct_questions"><strong>Questions JSON</strong></label></p><textarea class="widefat code" rows="18" id="sct_questions" name="sct_questions">'.esc_textarea($json).'</textarea>';
  echo '<p class="description">Question fields: question, options (A-D), answer, optional explanation and source URL. Answer keys stay server-side.</p><p>Powered by <a href="https://soroushtechcraft.ir/" target="_blank" rel="noopener noreferrer">SoroushTechCraft</a></p>';
 }
 public function save_meta(int $id, WP_Post $post): void {
  if(!isset($_POST['sct_exam_nonce_admin'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['sct_exam_nonce_admin'])),'sct_exam_save')||(defined('DOING_AUTOSAVE')&&DOING_AUTOSAVE)||!current_user_can('edit_post',$id)) return;
  $duration=isset($_POST['sct_duration'])?absint($_POST['sct_duration']):20; update_post_meta($id,'_sct_duration',min(240,max(1,$duration)));
  if(!isset($_POST['sct_questions'])) return; $rows=json_decode(wp_unslash($_POST['sct_questions']),true);
  $packageSourceUrl=isset($rows['source']['url'])?esc_url_raw((string)$rows['source']['url']):''; if(is_array($rows['questions']??null)) $rows=$rows['questions']; if(!is_array($rows)||count($rows)>300) return; $clean=[];
  foreach($rows as $row){if(!is_array($row)||!isset($row['question'],$row['options'],$row['answer'])||!is_array($row['options']))continue;
   $opts=[];foreach(['A','B','C','D'] as $k)if(isset($row['options'][$k]))$opts[$k]=sanitize_text_field((string)$row['options'][$k]);
   $ans=strtoupper(sanitize_key((string)$row['answer']));$q=sanitize_textarea_field((string)$row['question']);
   if($q===''||count($opts)<2||!isset($opts[$ans]))continue;
   $clean[]=['question'=>$q,'options'=>$opts,'answer'=>$ans,'explanation'=>isset($row['explanation'])?sanitize_textarea_field((string)$row['explanation']):'','source'=>isset($row['source'])?sanitize_text_field((string)$row['source']):'','source_url'=>isset($row['source_url'])?esc_url_raw((string)$row['source_url']):$packageSourceUrl];
  }
  update_post_meta($id,'_sct_questions',wp_json_encode($clean,JSON_UNESCAPED_UNICODE));
 }
 public function assets(): void {wp_register_style('sct-exam',plugin_dir_url(__FILE__).'assets/exam.css',[],'0.1.1');wp_register_script('sct-exam',plugin_dir_url(__FILE__).'assets/exam.js',[],'0.1.1',true);}
 public function shortcode($atts): string {
  $a=shortcode_atts(['id'=>0],$atts,'sct_exam');$id=absint($a['id']);$exam=get_post($id);
  if(!$exam||$exam->post_type!=='sct_exam'||$exam->post_status!=='publish')return '';
  $qs=json_decode((string)get_post_meta($id,'_sct_questions',true),true);if(!is_array($qs)||!$qs)return '<p>'.esc_html__('No valid questions are available.','soroushtechcraft-exam').'</p>';
  wp_enqueue_style('sct-exam');wp_enqueue_script('sct-exam');$duration=max(1,min(240,(int)get_post_meta($id,'_sct_duration',true)?:20));
  ob_start();echo '<section class="sct-exam" dir="auto" data-duration="'.esc_attr((string)($duration*60)).'"><header><div class="sct-exam__eyebrow">SOROUSH TECH CRAFT · EXAM ENGINE</div><h2>'.esc_html(get_the_title($exam)).'</h2><div class="sct-exam__timer">Time left <strong data-sct-timer></strong></div></header>';
  if(isset($_GET['sct_result'])){$token=sanitize_key(wp_unslash($_GET['sct_result']));$res=get_transient('sct_exam_result_'.$token);if(is_array($res)){echo '<div class="sct-exam__result" role="status"><strong>'.esc_html(sprintf(__('Your score: %1$d / %2$d','soroushtechcraft-exam'),$res['score'],$res['total'])).'</strong><p>'.esc_html(sprintf(__('Percentage: %d%%','soroushtechcraft-exam'),$res['percent'])).'</p></div>';delete_transient('sct_exam_result_'.$token);}}
  else {echo '<form method="post" class="sct-exam__form" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="sct_exam_submit"><input type="hidden" name="exam_id" value="'.esc_attr((string)$id).'">';wp_nonce_field('sct_exam_submit_'.$id,'sct_exam_nonce');
   foreach($qs as $i=>$q){echo '<fieldset><legend>'.esc_html(sprintf(__('Question %d','soroushtechcraft-exam'),$i+1)).'</legend><p>'.esc_html((string)($q['question']??'')).'</p>';foreach(($q['options']??[]) as $k=>$v)echo '<label class="sct-exam__option"><input type="radio" name="answers['.esc_attr((string)$i).']" value="'.esc_attr((string)$k).'"> '.esc_html((string)$k).'. '.esc_html((string)$v).'</label>';if(!empty($q['source'])){echo '<small class="sct-exam__source">'.esc_html__('Source:','soroushtechcraft-exam').' '.esc_html((string)$q['source']);if(!empty($q['source_url']))echo ' · <a href="'.esc_url((string)$q['source_url']).'" target="_blank" rel="noopener noreferrer">'.esc_html__('View source','soroushtechcraft-exam').'</a>';echo '</small>';}echo '</fieldset>';}
   echo '<button type="submit">'.esc_html__('Submit exam','soroushtechcraft-exam').'</button></form>';}
  echo '<footer>Powered by <a href="https://soroushtechcraft.ir/" target="_blank" rel="noopener noreferrer">SoroushTechCraft</a></footer></section>';return (string)ob_get_clean();
 }
 public function submit(): void {
  $id=isset($_POST['exam_id'])?absint($_POST['exam_id']):0;
  if(!$id||!isset($_POST['sct_exam_nonce'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['sct_exam_nonce'])),'sct_exam_submit_'.$id))wp_die(esc_html__('Invalid submission.','soroushtechcraft-exam'),403);
  $exam=get_post($id);if(!$exam||$exam->post_type!=='sct_exam'||$exam->post_status!=='publish')wp_die(esc_html__('Exam unavailable.','soroushtechcraft-exam'),404);
  $qs=json_decode((string)get_post_meta($id,'_sct_questions',true),true);if(!is_array($qs)||!$qs)wp_die(esc_html__('No questions.','soroushtechcraft-exam'),400);
  $answers=isset($_POST['answers'])&&is_array($_POST['answers'])?wp_unslash($_POST['answers']):[];$score=0;
  foreach($qs as $i=>$q){$given=isset($answers[$i])?strtoupper(sanitize_key((string)$answers[$i])):'';if(hash_equals((string)($q['answer']??''),$given))$score++;}
  $total=count($qs);$token=sanitize_key(wp_generate_password(24,false,false));set_transient('sct_exam_result_'.$token,['score'=>$score,'total'=>$total,'percent'=>(int)round($score/max(1,$total)*100)],10*MINUTE_IN_SECONDS);
  $back=wp_get_referer()?:get_permalink($id);wp_safe_redirect(add_query_arg('sct_result',$token,$back));exit;
 }
}
new SCT_Exam_Plugin();
