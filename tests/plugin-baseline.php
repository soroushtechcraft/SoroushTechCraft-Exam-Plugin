<?php
declare(strict_types=1);
$plugin=file_get_contents(dirname(__DIR__).'/soroushtechcraft-exam-plugin.php');
if(!is_string($plugin)) throw new RuntimeException('Unable to read plugin source.');
$required=[
 'register_activation_hook(__FILE__',
 'sct_exam_attempts',
 'attempt_hash',
 'result_hash',
 "status='in_progress'",
 "hash('sha256',$rawToken)",
 "strtotime($attempt['expires_at'].' UTC')",
 "current_user_can('manage_options')",
 'wp_verify_nonce',
 '$wpdb->update',
];
foreach($required as $needle) if(!str_contains($plugin,$needle)) throw new RuntimeException('Missing security/feature invariant: '.$needle);
$forbidden=['eval(','base64_decode(','gzinflate(','shell_exec(','exec(','system(','passthru('];
foreach($forbidden as $needle) if(str_contains($plugin,$needle)) throw new RuntimeException('Forbidden dynamic/system execution pattern detected: '.$needle);
echo "Plugin baseline checks passed.\n";
