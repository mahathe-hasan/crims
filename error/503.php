<?php
http_response_code(503);
header('Cache-Control: no-store, no-cache, must-revalidate');
$refId = 'ERR-503-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
$path  = htmlspecialchars($_SERVER['REQUEST_URI'] ?? '/', ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>503 — Service Unavailable | CRIMS</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&family=Unbounded:wght@600;700;900&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
<style>
:root{--bg:#101C2C;--fg:#F8FAFC;--card:#1C3047;--muted:#9FB3C8;--primary:#22c55e;--glow:#27D9E8;--neon:#27D9E8;--border:rgba(159,179,200,.18);--grad:linear-gradient(135deg,var(--primary),var(--glow));--gtext:linear-gradient(180deg,var(--fg) 10%,var(--glow) 55%,var(--primary) 100%)}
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
.btn-hero{background:var(--grad);color:#101C2C;border:0}.btn-hero:hover{transform:translateY(-2px)}
.btn-glass{background:rgba(255,255,255,.05);color:var(--fg)}.btn-glass:hover{border-color:var(--neon)}
.term{font-size:.8rem}.dots{display:flex;gap:6px;padding:.65rem 1rem;border-bottom:1px solid var(--border)}.dots i{width:11px;height:11px;border-radius:50%}
.tbody{padding:1rem;display:flex;flex-direction:column;gap:.45rem;min-height:8.5rem}.tbody .p{color:var(--neon);margin-right:.45rem}
section.g{margin-top:2rem}.label{margin-bottom:.65rem;font-size:.72rem;letter-spacing:.14em;text-transform:uppercase;color:var(--muted)}
.gbar{display:flex;justify-content:space-between;gap:.5rem;padding:.6rem 1rem;border-bottom:1px solid var(--border);font-size:.75rem;color:var(--muted)}
.rxpad{width:100%;min-height:185px;border:0;background:#101C2C;color:#fff;font:700 1.15rem Manrope,sans-serif;cursor:pointer;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:.4rem;padding:1.5rem;border-radius:0 0 1rem 1rem;transition:background .15s;user-select:none}
.rxpad.wait{background:#7c2d12}.rxpad.go{background:#15803d}.rxpad.early{background:#991b1b}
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
      <span class="pill">status: <b class="pri">503</b></span>
    </header>
    <section class="hero">
      <div>
        <p class="mono neon" style="font-size:.82rem">// service_unavailable</p>
        <h1 class="display"><span>5</span><span class="tg">0</span><span>3</span></h1>
        <h2 class="display">Service Unavailable</h2>
        <p class="lead">The server is temporarily busy or under maintenance. Refresh in a moment, go back, or test your reaction speed below.</p>
        <div class="btns">
          <button type="button" class="btn btn-hero" onclick="location.reload()">Refresh Page</button>
          <button type="button" class="btn btn-glass" onclick="history.back()">Go Back</button>
        </div>
      </div>
      <div class="panel term mono">
        <div class="dots"><i style="background:#ef4444"></i><i style="background:#f59e0b"></i><i style="background:#22c55e"></i></div>
        <div class="tbody">
          <p><span class="p">$</span>ping -c 1 db.crims.local</p>
          <p class="pri"><span class="p">&gt;</span>HTTP/1.1 503 Service Unavailable</p>
          <p><span class="p">$</span>maintenance --status</p>
          <p class="muted"><span class="p">&gt;</span>Server temporarily busy. Please retry shortly.</p>
        </div>
      </div>
    </section>

    <section class="g">
      <p class="label mono">Mini game · Reaction Speed Test</p>
      <div class="panel">
        <div class="gbar mono"><span>~/game/reaction_test.exe</span><span>LAST <b class="neon" id="last">--</b> · BEST <span id="hi">--</span></span></div>
        <button type="button" class="rxpad" id="rxpad">
          <span id="rxTitle" style="font-size:1.3rem">Tap here to start</span>
          <span id="rxSub" class="mono muted" style="font-size:.8rem">Wait for GREEN, then tap as fast as you can!</span>
        </button>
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

// Mobile-friendly Reaction Speed Test
(()=>{
const pad=document.getElementById('rxpad'),title=document.getElementById('rxTitle'),sub=document.getElementById('rxSub'),lastEl=document.getElementById('last'),hiEl=document.getElementById('hi');
let best=+(localStorage.getItem('crims-503-rx')||0);if(best)hiEl.textContent=best+'ms';
let st='idle',t0=0,timer=null;
pad.addEventListener('pointerdown',()=>{
  if(st==='idle'||st==='done'){
    st='wait';pad.className='rxpad wait';title.textContent='Wait for GREEN...';sub.textContent='Do not tap yet!';
    timer=setTimeout(()=>{st='go';t0=performance.now();pad.className='rxpad go';title.textContent='TAP NOW!';sub.textContent='Go! Go! Go!'},1200+Math.random()*2500);
  }else if(st==='wait'){
    clearTimeout(timer);st='done';pad.className='rxpad early';title.textContent='Too early!';sub.textContent='Tap again to retry';
  }else if(st==='go'){
    const ms=Math.round(performance.now()-t0);st='done';pad.className='rxpad';
    lastEl.textContent=ms+'ms';
    if(!best||ms<best){best=ms;localStorage.setItem('crims-503-rx',best);hiEl.textContent=best+'ms'}
    title.textContent=ms+' ms';sub.textContent='Tap to try again!';
  }
});
})();
</script>
</body>
</html>
