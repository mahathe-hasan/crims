<?php
http_response_code(500);
header('Cache-Control: no-store, no-cache, must-revalidate');
$refId = 'ERR-500-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
$path  = htmlspecialchars($_SERVER['REQUEST_URI'] ?? '/', ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>500 — Internal Server Error | CRIMS</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&family=Unbounded:wght@600;700;900&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
<style>
:root{--bg:#101C2C;--fg:#F8FAFC;--card:#1C3047;--muted:#9FB3C8;--primary:#f43f5e;--glow:#ec4899;--neon:#27D9E8;--success:#22c55e;--border:rgba(159,179,200,.18);--grad:linear-gradient(135deg,var(--primary),var(--glow));--gtext:linear-gradient(180deg,var(--fg) 10%,var(--glow) 55%,var(--primary) 100%)}
*{box-sizing:border-box;margin:0;padding:0}html{color-scheme:dark}
body{background:var(--bg);color:var(--fg);font-family:Manrope,system-ui,sans-serif;min-height:100vh;overflow-x:hidden}
.mono{font-family:"JetBrains Mono",ui-monospace,monospace}.display{font-family:Unbounded,system-ui,sans-serif}
main{position:relative;min-height:100vh;overflow:hidden;padding:1.75rem 1rem}@media(min-width:640px){main{padding:2.5rem 2rem}}
.grid-bg{position:absolute;inset:0;pointer-events:none;background-image:linear-gradient(to right,rgba(255,255,255,.04) 1px,transparent 1px),linear-gradient(to bottom,rgba(255,255,255,.04) 1px,transparent 1px);background-size:48px 48px}
.wrap{position:relative;margin:0 auto;max-width:60rem}
.tg{background-image:var(--gtext);-webkit-background-clip:text;background-clip:text;color:transparent}
.muted{color:var(--muted)}.neon{color:var(--neon)}.pri{color:var(--primary)}
.panel{border:1px solid var(--border);background:rgba(28,48,71,.78);border-radius:1rem;backdrop-filter:blur(8px)}
header{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:.75rem;margin-bottom:1.75rem;font-size:.75rem;color:var(--muted)}
.pill{border:1px solid var(--border);border-radius:999px;padding:.25rem .75rem}
.hero{display:grid;gap:1.5rem;align-items:end}@media(min-width:768px){.hero{grid-template-columns:1.1fr 1fr}}
h1{font-size:clamp(4rem,15vw,7rem);font-weight:900;line-height:1;margin-top:.35rem}
h2{font-size:clamp(1.4rem,4vw,1.8rem);font-weight:700;margin-top:.75rem}.lead{margin-top:.65rem;color:var(--muted);line-height:1.6;font-size:.92rem}
.btns{display:flex;flex-wrap:wrap;gap:.75rem;margin-top:1.25rem}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:.5rem;height:2.85rem;padding:0 1.5rem;border-radius:999px;font:700 .9rem Manrope,sans-serif;cursor:pointer;text-decoration:none;border:1px solid var(--border);flex:1 1 140px;transition:transform .15s,border-color .15s}
.btn-hero{background:var(--grad);color:#fff;border:0}.btn-hero:hover{transform:translateY(-2px)}
.btn-glass{background:rgba(255,255,255,.05);color:var(--fg)}.btn-glass:hover{border-color:var(--neon)}
.term{font-size:.8rem}.dots{display:flex;gap:6px;padding:.65rem 1rem;border-bottom:1px solid var(--border)}.dots i{width:11px;height:11px;border-radius:50%}
.tbody{padding:1rem;display:flex;flex-direction:column;gap:.45rem;min-height:8.5rem}.tbody .p{color:var(--neon);margin-right:.45rem}
section.g{margin-top:2rem}.label{margin-bottom:.65rem;font-size:.72rem;letter-spacing:.14em;text-transform:uppercase;color:var(--muted)}
.gbar{display:flex;justify-content:space-between;flex-wrap:wrap;gap:.5rem;padding:.6rem 1rem;border-bottom:1px solid var(--border);font-size:.75rem;color:var(--muted)}
.gbody{padding:1.25rem;display:flex;flex-direction:column;align-items:center;gap:1rem}
.qbox{font-size:clamp(1.5rem,6vw,2.2rem);font-weight:800;color:#27D9E8;padding:.5rem 1.25rem;border-radius:12px;background:#101C2C;border:1px solid var(--border);min-width:220px;text-align:center}
.opts{display:grid;grid-template-columns:repeat(2,minmax(120px,170px));gap:10px;width:100%;justify-content:center}
.opt{height:58px;border-radius:14px;border:1px solid var(--border);background:#101C2C;color:var(--fg);font:700 1.2rem "JetBrains Mono",monospace;cursor:pointer;transition:transform .1s,border-color .15s,background .15s}
.opt:hover{border-color:#27D9E8}.opt:active{transform:scale(.95)}
.cr{display:flex;flex-direction:column;gap:.9rem;padding:1.15rem;margin-top:1.5rem}@media(min-width:640px){.cr{flex-direction:row;align-items:center;justify-content:space-between}}
.copy{display:inline-flex;align-items:center;gap:.5rem;padding:.5rem .85rem;border:1px solid var(--border);border-radius:.5rem;background:#101C2C;color:var(--fg);font-size:.75rem;cursor:pointer}.copy:hover{border-color:var(--neon)}
</style>
</head>
<body>
<main>
  <div class="grid-bg"></div>
  <div class="wrap">
    <header class="mono">
      <span>cst@crims:~</span>
      <span class="pill">status: <b class="pri">500</b></span>
    </header>
    <section class="hero">
      <div>
        <p class="mono neon" style="font-size:.82rem">// internal_server_error</p>
        <h1 class="display"><span>5</span><span class="tg">0</span><span>0</span></h1>
        <h2 class="display">Server Error</h2>
        <p class="lead">Something unexpected happened on the server. Try refreshing in a moment, go back, or test your brain with Quick Math Blitz below.</p>
        <div class="btns">
          <button type="button" class="btn btn-hero" onclick="location.reload()">Refresh Page</button>
          <button type="button" class="btn btn-glass" onclick="history.back()">Go Back</button>
        </div>
      </div>
      <div class="panel term mono">
        <div class="dots"><i style="background:#ef4444"></i><i style="background:#f59e0b"></i><i style="background:#22c55e"></i></div>
        <div class="tbody">
          <p><span class="p">$</span>systemctl status crims-app</p>
          <p class="pri"><span class="p">&gt;</span>HTTP/1.1 500 Internal Server Error</p>
          <p><span class="p">$</span>tail -n 1 /var/log/error.log</p>
          <p class="muted"><span class="p">&gt;</span>Server exception caught safely.</p>
        </div>
      </div>
    </section>

    <section class="g">
      <p class="label mono">Mini game · Quick Math Blitz (30s)</p>
      <div class="panel">
        <div class="gbar mono"><span>~/game/math_blitz.exe</span><span>SCORE <b class="neon" id="sc">0</b> · TIME <b class="pri" id="tm">30</b>s · BEST <span id="hi">0</span></span></div>
        <div class="gbody">
          <div class="qbox mono" id="qbox">Ready?</div>
          <div class="opts" id="opts"></div>
          <button type="button" class="btn btn-hero" id="startBtn" style="flex:0 0 auto;height:2.5rem;padding:0 1.5rem;font-size:.85rem">Start 30s Blitz</button>
        </div>
      </div>
    </section>

    <section class="panel cr">
      <div><p style="font-weight:600">Need Assistance?</p><p class="muted" style="font-size:.85rem">If this issue persists, please contact the <b>CRIMS System Administrator</b> and share the reference ID.</p></div>
      <button type="button" class="copy mono" id="copy" data-text="<?= $refId ?> — <?= $path ?>"><span id="copyLbl"><?= $refId ?></span></button>
    </section>
  </div>
</main>
<script>
const copyBtn=document.getElementById('copy');
copyBtn.addEventListener('click',async()=>{try{await navigator.clipboard.writeText(copyBtn.dataset.text);const l=document.getElementById('copyLbl'),o=l.textContent;l.textContent='Copied!';setTimeout(()=>l.textContent=o,1600)}catch(e){}});

// Mobile-friendly Quick Math Blitz
(()=>{
const qbox=document.getElementById('qbox'),opts=document.getElementById('opts'),sc=document.getElementById('sc'),tm=document.getElementById('tm'),hiEl=document.getElementById('hi'),btn=document.getElementById('startBtn');
let best=+(localStorage.getItem('crims-500-math')||0);hiEl.textContent=best;
let ans=0,score=0,t=30,run=false,clk=null;
function nextQ(){
  const a=2+Math.floor(Math.random()*18),b=2+Math.floor(Math.random()*15),op=['+','-','×'][Math.floor(Math.random()*3)];
  ans=op==='+'?a+b:(op==='-'?a-b:a*b);
  qbox.textContent=a+' '+op+' '+b+' = ?';
  const set=new Set([ans]);
  while(set.size<4){const d=ans+(Math.floor(Math.random()*13)-6);if(d!==ans)set.add(d)}
  opts.innerHTML='';
  [...set].sort(()=>Math.random()-0.5).forEach(v=>{
    const o=document.createElement('button');o.type='button';o.className='opt';o.textContent=v;
    o.addEventListener('pointerdown',()=>{
      if(!run)return;
      if(v===ans){score+=10;sc.textContent=score;nextQ()}else{score=Math.max(0,score-5);sc.textContent=score;o.style.borderColor='#ef4444'}
    });
    opts.appendChild(o);
  });
}
btn.addEventListener('click',()=>{
  clearInterval(clk);score=0;t=30;run=true;sc.textContent=0;tm.textContent=30;btn.textContent='Restart';nextQ();
  clk=setInterval(()=>{
    t--;tm.textContent=t;
    if(t<=0){run=false;clearInterval(clk);best=Math.max(best,score);localStorage.setItem('crims-500-math',best);hiEl.textContent=best;qbox.textContent='Score: '+score;opts.innerHTML='';btn.textContent='Play Again'}
  },1000);
});
})();
</script>
</body>
</html>
