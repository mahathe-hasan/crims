<?php
http_response_code(401);
header('Cache-Control: no-store, no-cache, must-revalidate');
$refId = 'ERR-401-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
$path  = htmlspecialchars($_SERVER['REQUEST_URI'] ?? '/', ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>401 — Unauthorized | CRIMS</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&family=Unbounded:wght@600;700;900&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
<style>
:root{--bg:#101C2C;--fg:#F8FAFC;--card:#1C3047;--muted:#9FB3C8;--primary:#a855f7;--glow:#38bdf8;--neon:#27D9E8;--border:rgba(159,179,200,.18);--grad:linear-gradient(135deg,var(--primary),var(--glow));--gtext:linear-gradient(180deg,var(--fg) 10%,var(--glow) 55%,var(--primary) 100%)}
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
.mem-wrap{padding:1.25rem;display:flex;flex-direction:column;align-items:center;gap:1rem}
.pads{display:grid;grid-template-columns:repeat(2,minmax(110px,155px));gap:12px;width:100%;justify-content:center}
.pad{height:88px;border-radius:16px;border:2px solid var(--border);cursor:pointer;font:700 1.15rem "JetBrains Mono",monospace;color:#fff;transition:transform .12s,box-shadow .15s,filter .15s;opacity:.76}
.pad[data-i="0"]{background:#0ea5e9}.pad[data-i="1"]{background:#a855f7}.pad[data-i="2"]{background:#22c55e}.pad[data-i="3"]{background:#f59e0b}
.pad.lit{opacity:1;transform:scale(1.05);filter:brightness(1.35);box-shadow:0 0 26px currentColor}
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
      <span class="pill">status: <b class="pri">401</b></span>
    </header>
    <section class="hero">
      <div>
        <p class="mono neon" style="font-size:.82rem">// auth_required</p>
        <h1 class="display"><span>4</span><span class="tg">0</span><span>1</span></h1>
        <h2 class="display">Unauthorized</h2>
        <p class="lead">Authentication is required to view this resource. Please sign in again, go back, or test your memory with Cipher Pad below.</p>
        <div class="btns">
          <button type="button" class="btn btn-hero" onclick="location.reload()">Refresh Page</button>
          <button type="button" class="btn btn-glass" onclick="history.back()">Go Back</button>
        </div>
      </div>
      <div class="panel term mono">
        <div class="dots"><i style="background:#ef4444"></i><i style="background:#f59e0b"></i><i style="background:#22c55e"></i></div>
        <div class="tbody">
          <p><span class="p">$</span>auth-check --session</p>
          <p class="pri"><span class="p">&gt;</span>HTTP/1.1 401 Unauthorized</p>
          <p><span class="p">$</span>verify-token</p>
          <p class="muted"><span class="p">&gt;</span>Session expired or authentication required.</p>
        </div>
      </div>
    </section>

    <section class="g">
      <p class="label mono">Mini game · Cipher Memory</p>
      <div class="panel">
        <div class="gbar mono"><span>~/game/cipher_memory.exe</span><span>LEVEL <b class="neon" id="sc">00</b> · BEST <span id="hi">00</span></span></div>
        <div class="mem-wrap">
          <p class="mono muted" id="statusTxt" style="font-size:.82rem;text-align:center">&gt; Watch the glowing pads &amp; repeat the sequence!</p>
          <div class="pads">
            <button type="button" class="pad" data-i="0">01</button>
            <button type="button" class="pad" data-i="1">02</button>
            <button type="button" class="pad" data-i="2">03</button>
            <button type="button" class="pad" data-i="3">04</button>
          </div>
          <button type="button" class="btn btn-hero" id="startBtn" style="flex:0 0 auto;height:2.5rem;padding:0 1.4rem;font-size:.85rem">Start Sequence</button>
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

(()=>{
const pads=[...document.querySelectorAll('.pad')],st=document.getElementById('statusTxt'),sc=document.getElementById('sc'),hiEl=document.getElementById('hi'),startBtn=document.getElementById('startBtn');
let seq=[],idx=0,locked=true,best=+(localStorage.getItem('crims-401-best')||0);
const p2=n=>String(n).padStart(2,'0');hiEl.textContent=p2(best);
const flash=i=>new Promise(r=>{pads[i].classList.add('lit');setTimeout(()=>{pads[i].classList.remove('lit');setTimeout(r,140)},360)});
async function nextRound(){
  locked=true;idx=0;seq.push(Math.floor(Math.random()*4));sc.textContent=p2(seq.length-1);
  st.textContent='> Memorize sequence ('+seq.length+')...';
  await new Promise(r=>setTimeout(r,420));
  for(const n of seq)await flash(n);
  st.textContent='> Your turn! Tap '+seq.length+' pad(s).';locked=false;
}
startBtn.addEventListener('click',()=>{seq=[];startBtn.textContent='Restart';nextRound()});
pads.forEach(btn=>btn.addEventListener('pointerdown',async()=>{
  if(locked)return;
  const pick=+btn.dataset.i;await flash(pick);
  if(pick===seq[idx]){
    idx++;
    if(idx===seq.length){best=Math.max(best,seq.length);localStorage.setItem('crims-401-best',best);hiEl.textContent=p2(best);nextRound()}
  }else{locked=true;st.textContent='> Wrong sequence at level '+seq.length+'! Tap Restart to try again.'}
}));
})();
</script>
</body>
</html>
