<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

function aiChat(string $system, string $prompt, int $maxTokens=700): string {
    $key=trim((string)getenv('AI_API_KEY')); $url=trim((string)(getenv('AI_API_URL') ?: 'https://api.openai.com/v1/chat/completions'));
    if ($key==='') throw new RuntimeException('AI coaching is not configured yet. Add AI_API_KEY to your .env file.');
    $payload=json_encode(['model'=>getenv('AI_MODEL') ?: 'gpt-4o-mini','messages'=>[['role'=>'system','content'=>$system],['role'=>'user','content'=>$prompt]],'max_tokens'=>$maxTokens,'temperature'=>0.3], JSON_UNESCAPED_SLASHES);
    $ch=curl_init($url); curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_RETURNTRANSFER=>true,CURLOPT_HTTPHEADER=>['Content-Type: application/json','Authorization: Bearer '.$key],CURLOPT_POSTFIELDS=>$payload,CURLOPT_TIMEOUT=>35]);
    $body=curl_exec($ch); $code=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE); $err=curl_error($ch); curl_close($ch);
    if ($body===false || $code<200 || $code>=300) throw new RuntimeException('AI service is temporarily unavailable.');
    $data=json_decode($body,true); $text=$data['choices'][0]['message']['content'] ?? ''; if (!is_string($text)||trim($text)==='') throw new RuntimeException('AI service returned an empty response.'); return trim($text);
}

function scanWithOpswat(string $path, string $filename): string {
    $key=trim((string)getenv('OPSWAT_METADEFENDER_API_KEY')); if($key==='') throw new RuntimeException('CV upload is disabled until OPSWAT_METADEFENDER_API_KEY is configured.');
    if(!function_exists('curl_file_create')) throw new RuntimeException('PHP cURL is required for scanning.');
    $ch=curl_init('https://api.metadefender.com/v4/file');
    $file=curl_file_create($path, mime_content_type($path) ?: 'application/octet-stream', $filename);
    curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_RETURNTRANSFER=>true,CURLOPT_HTTPHEADER=>['apikey: '.$key,'samplesharing: 0'],CURLOPT_POSTFIELDS=>['file'=>$file],CURLOPT_TIMEOUT=>40]);
    $raw=curl_exec($ch); $code=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE); curl_close($ch);
    if($raw===false || $code<200 || $code>=300) throw new RuntimeException('Scanner unavailable; upload was not accepted.');
    $data=json_decode($raw,true); $id=$data['data_id'] ?? ''; if(!is_string($id)||$id==='') throw new RuntimeException('Scanner did not return a scan ID.');
    for($i=0;$i<15;$i++){
        if($i) sleep(1);
        $ch=curl_init('https://api.metadefender.com/v4/file/'.rawurlencode($id)); curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_HTTPHEADER=>['apikey: '.$key,'samplesharing: 0'],CURLOPT_TIMEOUT=>15]);
        $raw=curl_exec($ch); $code=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE); curl_close($ch); if($raw===false||$code<200||$code>=300) continue;
        $report=json_decode($raw,true); $results=$report['scan_results'] ?? [];
        if((int)($results['progress_percentage'] ?? 0)>=100) return ((int)($results['scan_all_result_i'] ?? -1)===0) ? 'clean' : 'rejected';
    }
    throw new RuntimeException('Scan has not completed; upload was not accepted.');
}
function ownedDocument(int $id,int $owner): ?array { $q=db()->prepare('SELECT * FROM documents WHERE id=? AND owner_id=?');$q->execute([$id,$owner]);return $q->fetch() ?: null; }
function getProfile(int $userId): array { $q=db()->prepare('SELECT p.*,u.name,u.email,u.role FROM profiles p JOIN users u ON u.id=p.user_id WHERE p.user_id=?');$q->execute([$userId]);return $q->fetch() ?: []; }
function layoutHeader(string $title): void {
 $u=currentUser(); $flash=getFlash();
 ?><!doctype html><html lang="en" data-theme="light"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="color-scheme" content="light dark"><meta name="theme-color" content="#173b75"><meta name="mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-status-bar-style" content="default"><meta name="apple-mobile-web-app-title" content="Youth2Work"><title><?=e($title)?> · Youth2Work</title><link rel="manifest" href="manifest.webmanifest"><link rel="icon" type="image/png" sizes="192x192" href="assets/icons/icon-192.png"><link rel="apple-touch-icon" href="assets/icons/icon-192.png"><link rel="stylesheet" href="assets/style.css"></head><body><header class="topbar"><a class="brand" href="?page=home"><span class="brand-mark">Y</span><span>Youth2Work <b>SA</b></span></a><nav><a href="?page=jobs">Find opportunities</a><a href="?page=external-jobs">External jobs</a><?php if($u&&$u['role']==='admin'):?><a href="?page=external-posts">Manage external jobs</a><?php endif;?><?php if($u):?><a href="?page=dashboard">Dashboard</a><?php endif;?><a href="?page=coach">Career coach</a><button class="theme-toggle" type="button" id="themeToggle" aria-label="Switch to dark mode" title="Switch theme"><span id="themeIcon" aria-hidden="true">☾</span><span class="theme-label">Dark mode</span></button><button class="install-app-button" type="button" id="installAppButton" hidden>＋ Install app</button><?php if($u):?><form class="inline" method="post" action="?action=logout"><input type="hidden" name="_csrf" value="<?=e(csrfToken())?>"><button class="link-button">Sign out</button></form><?php else:?><a href="?page=login">Sign in</a><a class="nav-cta" href="?page=register">Join Youth2Work</a><?php endif;?></nav></header><main class="container"><?php if($flash):?><div class="flash <?=e($flash[0])?>"><?=e($flash[1])?></div><?php endif; ?>
 <?php
}
function layoutFooter(): void { $token=csrfToken(); ?><div class="chat-widget" id="chatWidget" data-csrf="<?=e($token)?>"><button type="button" class="chat-launcher" id="chatLauncher" aria-expanded="false" aria-controls="chatPanel"><span class="chat-launcher-icon" aria-hidden="true">✦</span><span>Ask Youth2Work</span><span class="chat-status-dot"></span></button><section class="chat-panel" id="chatPanel" aria-label="Youth2Work assistant" hidden><header class="chat-head"><div class="chat-avatar">Y</div><div class="chat-head-copy"><strong>Youth2Work Assistant</strong><small><span class="online-dot"></span> Career and platform support</small></div><button type="button" id="chatClose" class="chat-close" aria-label="Close chat">×</button></header><div class="chat-messages" id="chatMessages" aria-live="polite"><div class="chat-bubble bot">Hi! 👋 I can help with CVs, job applications, interviews, skills development and using Youth2Work. What would you like help with?</div><div class="chat-suggestions"><button type="button" data-prompt="How can I improve my CV?">Improve my CV</button><button type="button" data-prompt="How do I prepare for an interview?">Interview tips</button><button type="button" data-prompt="How do I apply for jobs on Youth2Work?">Applying for jobs</button></div></div><form id="chatForm" class="chat-compose"><label class="sr-only" for="chatQuestion">Your message</label><textarea id="chatQuestion" name="question" rows="1" maxlength="1200" placeholder="Ask a question…" required></textarea><button type="submit" id="chatSend" aria-label="Send message">➤</button></form><div class="chat-disclaimer">Don’t share passwords, ID numbers or banking details.</div></section></div><script>
(function(){
 const root=document.documentElement, toggle=document.getElementById('themeToggle'), icon=document.getElementById('themeIcon'), label=toggle&&toggle.querySelector('.theme-label');
 function applyTheme(theme){root.dataset.theme=theme;try{localStorage.setItem('youth2work-theme',theme)}catch(e){}if(icon)icon.textContent=theme==='dark'?'☀':'☾';if(label)label.textContent=theme==='dark'?'Light mode':'Dark mode';if(toggle)toggle.setAttribute('aria-label',theme==='dark'?'Switch to light mode':'Switch to dark mode')}
 let saved='light';try{saved=localStorage.getItem('youth2work-theme')||'light'}catch(e){}applyTheme(saved==='dark'?'dark':'light');if(toggle)toggle.addEventListener('click',()=>applyTheme(root.dataset.theme==='dark'?'light':'dark'));
 const launcher=document.getElementById('chatLauncher'),panel=document.getElementById('chatPanel'),close=document.getElementById('chatClose'),messages=document.getElementById('chatMessages'),form=document.getElementById('chatForm'),input=document.getElementById('chatQuestion'),send=document.getElementById('chatSend'),widget=document.getElementById('chatWidget');if(!launcher||!panel)return;
 function setOpen(open){panel.hidden=!open;launcher.setAttribute('aria-expanded',String(open));launcher.classList.toggle('is-open',open);if(open)setTimeout(()=>input.focus(),50)}launcher.addEventListener('click',()=>setOpen(panel.hidden));close.addEventListener('click',()=>setOpen(false));
 function addMessage(text,kind){const el=document.createElement('div');el.className='chat-bubble '+kind;el.textContent=text;messages.appendChild(el);messages.scrollTop=messages.scrollHeight;return el}
 async function sendMessage(text){text=(text||'').trim();if(!text||send.disabled)return;addMessage(text,'user');input.value='';send.disabled=true;send.textContent='…';const wait=addMessage('Thinking through that…','bot typing');try{const body=new URLSearchParams({_csrf:widget.dataset.csrf,question:text});const response=await fetch('?action=chatbot',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded;charset=UTF-8','Accept':'application/json'},body});const data=await response.json();wait.remove();addMessage(data.answer||'Sorry, I could not answer that just now.','bot');if(!data.ok&&response.status>=500)addMessage('Please try again in a moment.','bot')}catch(e){wait.remove();addMessage('I couldn’t connect just now. Please check your connection and try again.','bot')}finally{send.disabled=false;send.textContent='➤';input.focus()}}
 form.addEventListener('submit',e=>{e.preventDefault();sendMessage(input.value)});input.addEventListener('keydown',e=>{if(e.key==='Enter'&&!e.shiftKey){e.preventDefault();form.requestSubmit()}});messages.querySelectorAll('[data-prompt]').forEach(b=>b.addEventListener('click',()=>sendMessage(b.dataset.prompt)));
})();
</script></main><footer><div><b>Youth2Work</b><p>Connecting South African talent with opportunity.</p></div><small>Protect your personal information. Never pay a recruiter to apply for a job.</small></footer>
<script>
(function(){
  const installButton=document.getElementById('installAppButton');
  let installPrompt=null;
  const isStandalone=()=>window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone===true;
  if(installButton && !isStandalone()){
    window.addEventListener('beforeinstallprompt', event=>{event.preventDefault();installPrompt=event;installButton.hidden=false;});
    installButton.addEventListener('click',async()=>{
      if(!installPrompt){alert('To install Youth2Work, use your browser menu and choose “Install app” or “Add to Home Screen”.');return;}
      installPrompt.prompt();
      await installPrompt.userChoice;
      installPrompt=null;
      installButton.hidden=true;
    });
    window.addEventListener('appinstalled',()=>{installButton.hidden=true;installPrompt=null;});
  }
  if('serviceWorker' in navigator && (location.protocol==='https:' || location.hostname==='localhost' || location.hostname==='127.0.0.1')){
    window.addEventListener('load',()=>navigator.serviceWorker.register(new URL('sw.js',document.baseURI).toString()).then(reg=>{
      reg.addEventListener('updatefound',()=>{const worker=reg.installing;if(!worker)return;worker.addEventListener('statechange',()=>{if(worker.state==='installed'&&navigator.serviceWorker.controller){const toast=document.createElement('div');toast.className='pwa-update-toast';toast.textContent='Youth2Work has an update. Refresh to use the latest version.';document.body.appendChild(toast);toast.addEventListener('click',()=>location.reload());}});});
    }).catch(()=>{}));
  }
  window.addEventListener('online',()=>document.documentElement.classList.remove('is-offline'));
  window.addEventListener('offline',()=>document.documentElement.classList.add('is-offline'));
  if(!navigator.onLine)document.documentElement.classList.add('is-offline');
})();
</script></body></html><?php }
