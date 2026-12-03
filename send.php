<?php
declare(strict_types=1);
use PHPMailer\PHPMailer\PHPMailer;
ini_set('display_errors', '0');
ini_set('session.use_strict_mode', '1');
session_set_cookie_params(['secure'=>true,'httponly'=>true,'samesite'=>'Lax']);
session_start();
header('Cache-Control: no-store');
function respond(int $code, string $message): never {
    http_response_code($code);
    if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok'=>$code===200,'message'=>$message], JSON_UNESCAPED_UNICODE);
    } else {
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><html lang="cs"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Poptávka – SDK-K</title><body><main><h1>'.($code===200?'Děkuji za poptávku':'Poptávku se nepodařilo odeslat').'</h1><p>'.htmlspecialchars($message, ENT_QUOTES, 'UTF-8').'</p><a href="/#poptavka">Zpět na web</a></main></body></html>';
    }
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Allow: POST'); respond(405,'Použijte prosím poptávkový formulář.'); }
if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0)>0) respond(413,'Přílohy jsou příliš velké. Zkuste menší soubory.');
$token=$_POST['csrf'] ?? '';
if (!is_string($token) || !hash_equals($_SESSION['csrf'] ?? bin2hex(random_bytes(32)), $token)) respond(403,'Platnost formuláře vypršela. Obnovte stránku a zkuste to znovu.');
if (!empty($_POST['website'])) respond(422,'Formulář nebyl odeslán. Použijte prosím telefonní kontakt.');
function field(string $key, int $max, bool $required=false): string {
    $v=$_POST[$key] ?? ''; if (!is_string($v)) respond(422,'Zkontrolujte vyplněné údaje.');
    $v=trim($v); if (($required && $v==='') || strlen($v)>$max || str_contains($v,"\0")) respond(422,'Doplňte prosím údaje a dodržte délku polí.'); return $v;
}
$name=field('name',400,true); $phone=field('phone',80,true); $location=field('location',480,true); $message=field('message',12000,true);
if (!preg_match('/^[+()0-9\s.\/-]{6,40}$/u',$phone)) respond(422,'Zkontrolujte prosím telefonní číslo.');
$category=field('project_category',100);$timing=field('timing',100);
$allowedWork=['Stropy a podhledy','Příčky a předsazenky','Půdní vestavba','Jiná práce / poradit'];
$work=$_POST['work'] ?? []; if (!is_array($work) || count($work)>4 || count(array_filter($work,'is_string'))!==count($work) || array_diff($work,$allowedWork)) respond(422,'Zkontrolujte prosím výběr prací.');
$attachments=[];$files=$_FILES['attachments'] ?? null;$total=0;
if ($files!==null) {
    if (!isset($files['name'],$files['error'],$files['tmp_name']) || !is_array($files['name']) || !is_array($files['error']) || !is_array($files['tmp_name']) || count($files['name'])>5) respond(422,'Přiložte nejvýše 5 souborů.');
    $types=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','application/pdf'=>'pdf'];
    $mime=new finfo(FILEINFO_MIME_TYPE);
    foreach($files['name'] as $i=>$unused) {
        $error=$files['error'][$i] ?? UPLOAD_ERR_NO_FILE; if($error===UPLOAD_ERR_NO_FILE) continue;
        if($error!==UPLOAD_ERR_OK) respond(422,'Přílohu se nepodařilo načíst. Vyberte ji znovu nebo zkuste menší soubor.');
        $tmp=$files['tmp_name'][$i] ?? ''; if(!is_string($tmp) || !is_uploaded_file($tmp)) respond(422,'Neplatná příloha.');
        $size=filesize($tmp);$total+=$size;
        if($size<1 || $size>5*1024*1024 || $total>10*1024*1024) respond(422,'Každá příloha může mít nejvýše 5 MB, dohromady nejvýše 10 MB.');
        $type=$mime->file($tmp); if(!isset($types[$type])) respond(422,'Povoleny jsou jen soubory JPG, PNG, WebP a PDF.');
        $attachments[]=[$tmp,'priloha-'.($i+1).'.'.$types[$type],$type];
    }
}
$private=dirname(__DIR__).'/sdk-k-private';$configPath=$private.'/mail.php';
if(!is_file($configPath)) respond(503,'Odesílání není momentálně dostupné. Zavolejte prosím na 776 812 638.');
try {
    $config=require $configPath;
    if(!is_array($config) || empty($config['password'])) throw new RuntimeException('missing configuration');
    // Counters contain no contact details; the HMAC avoids storing raw IP addresses.
    if(empty($config['rate_secret'])) throw new RuntimeException('missing rate secret');
    $rateDir=$private.'/rate';if(!is_dir($rateDir) && !mkdir($rateDir,0700,true)) throw new RuntimeException('rate storage');
    foreach (glob($rateDir.'/*.json') ?: [] as $expired) { if (filemtime($expired)<time()-7200) @unlink($expired); }
    $file=$rateDir.'/'.hash_hmac('sha256',$_SERVER['REMOTE_ADDR'] ?? 'unknown',$config['rate_secret']).'.json';
    $handle=fopen($file,'c+');if(!$handle || !flock($handle,LOCK_EX)) throw new RuntimeException('rate lock');
    $history=json_decode(stream_get_contents($handle),true);$now=time();
    $history=is_array($history)?array_values(array_filter($history,fn($t)=>is_int($t)&&$t>$now-3600)):[];
    if(count($history)>=5){flock($handle,LOCK_UN);fclose($handle);respond(429,'Bylo odesláno více pokusů. Zkuste to za hodinu nebo zavolejte.');}
    $history[]=$now;ftruncate($handle,0);rewind($handle);fwrite($handle,json_encode($history));flock($handle,LOCK_UN);fclose($handle);
    require __DIR__.'/vendor/phpmailer/src/Exception.php';require __DIR__.'/vendor/phpmailer/src/PHPMailer.php';require __DIR__.'/vendor/phpmailer/src/SMTP.php';
    $mail=new PHPMailer(true);$mail->isSMTP();$mail->Host='smtp.sdk-k.cz';$mail->Port=465;$mail->SMTPSecure=PHPMailer::ENCRYPTION_SMTPS;$mail->SMTPAuth=true;
    $mail->Username='konupka@sdk-k.cz';$mail->Password=$config['password'];$mail->Timeout=20;$mail->CharSet='UTF-8';
    $mail->setFrom('konupka@sdk-k.cz','SDK-K · webová poptávka');$mail->addAddress('konupka@sdk-k.cz');
    $mail->Subject='Nová poptávka z sdk-k.cz';
    $mail->Body="Jméno: $name\nTelefon: $phone\nMísto: $location\nTyp zakázky: $category\nPráce: ".implode(', ',$work)."\nTermín: $timing\n\n$message";
    foreach($attachments as [$path,$filename,$type]) $mail->addAttachment($path,$filename,'base64',$type);
    $mail->send();
} catch(Throwable $e) { error_log('SDK-K inquiry send failed'); respond(503,'Poptávku se nepodařilo odeslat. Údaje zůstaly ve formuláři. Zkuste to později nebo zavolejte na 776 812 638.'); }
respond(200,'Děkuji, poptávka byla odeslána. Ozvu se vám na uvedený telefon.');
