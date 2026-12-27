<?php
http_response_code(403);
header('Cache-Control: no-store, no-cache, must-revalidate');
$refId = 'ERR-403-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
$path  = htmlspecialchars($_SERVER['REQUEST_URI'] ?? '/', ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>403 — Access Forbidden | CRIMS</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&family=Unbounded:wght@600;700;900&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
<style>
:root{--bg:#101C2C;--fg:#F8FAFC;--card:#1C3047;--muted:#9FB3C8;--primary:#ef4444;--glow:#f97316;--neon:#27D9E8;--border:rgba(159,179,200,.18);--grad:linear-gradient(135deg,var(--primary),var(--glow));--gtext:linear-gradient(180deg,var(--fg) 10%,var(--glow) 55%,var(--primary) 100%)}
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
.gbar{display:flex;justify-content:space-between;gap:.5rem;padding:.6rem 1rem;border-bottom:1px solid var(--border);font-size:.75rem;color:var(--muted)}
.gbody{padding:1.25rem;display:flex;flex-direction:column;align-items:center;gap:1rem}
.ttt{display:grid;grid-template-columns:repeat(3,minmax(76px,98px));gap:10px;width:100%;justify-content:center}
.cell{aspect-ratio:1/1;border-radius:14px;border:1px solid var(--border);background:#101C2C;font:900 2rem Unbounded,sans-serif;color:var(--fg);cursor:pointer;display:flex;align-items:center;justify-content:center;transition:transform .1s,border-color .15s}
.cell.x{color:#27D9E8;border-color:rgba(39,217,232,.45)}.cell.o{color:#f97316;border-color:rgba(249,115,22,.45)}
.cell:active{transform:scale(.94)}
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
      <span class="pill">status: <b class="pri">403</b></span>
    </header>
    <section class="hero">
      <div>
        <p class="mono neon" style="font-size:.82rem">// access_forbidden</p>
        <h1 class="display"><span>4</span><span class="tg">0</span><span>3</span></h1>
        <h2 class="display">Access Forbidden</h2>
        <p class="lead">You do not have permission to access this protected resource. Go back, refresh, or challenge the Firewall AI to Tic-Tac-Toe below.</p>
        <div class="btns">
          <button type="button" class="btn btn-hero" onclick="location.reload()">Refresh Page</button>
          <button type="button" class="btn btn-glass" onclick="history.back()">Go Back</button>
        </div>
      </div>
      <div class="panel term mono">
        <div class="dots"><i style="background:#ef4444"></i><i style="background:#f59e0b"></i><i style="background:#22c55e"></i></div>
        <div class="tbody">
          <p><span class="p">$</span>firewall --verify</p>
          <p class="pri"><span class="p">&gt;</span>HTTP/1.1 403 Forbidden</p>
          <p><span class="p">$</span>policy-status</p>
          <p class="muted"><span class="p">&gt;</span>Access blocked by CRIMS Security Guard.</p>
        </div>
      </div>
    </section>

    <section class="g">
      <p class="label mono">Mini game · Tic-Tac-Toe vs Firewall</p>
      <div class="panel">
        <div class="gbar mono"><span>~/game/tictactoe_ai.exe</span><span>WINS <b class="neon" id="sc">0</b></span></div>
        <div class="gbody">
          <p class="mono muted" id="st" style="font-size:.82rem">&gt; You are X. Tap any square to play!</p>
          <div class="ttt" id="board"></div>
          <button type="button" class="btn btn-glass" id="rst" style="flex:0 0 auto;height:2.4rem;padding:0 1.4rem;font-size:.82rem">New Match</button>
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

// Mobile-friendly Tic-Tac-Toe vs AI
(()=>{
const boardEl=document.getElementById('board'),st=document.getElementById('st'),sc=document.getElementById('sc'),rst=document.getElementById('rst');
const wins=[[0,1,2],[3,4,5],[6,7,8],[0,3,6],[1,4,7],[2,5,8],[0,4,8],[2,4,6]];
let b=Array(9).fill(''),over=false,wCount=+(localStorage.getItem('crims-403-wins')||0);sc.textContent=wCount;
function checkWin(p){return wins.some(w=>w.every(i=>b[i]===p))}
function render(){
  boardEl.innerHTML='';
  b.forEach((v,i)=>{
    const c=document.createElement('button');c.type='button';c.className='cell '+(v==='X'?'x':v==='O'?'o':'');
    c.textContent=v;c.addEventListener('pointerdown',()=>play(i));boardEl.appendChild(c);
  });
}
function aiMove(){
  const empty=b.map((v,i)=>v===''?i:-1).filter(i=>i>=0);
  if(!empty.length)return;
  for(const p of ['O','X']){
    for(const i of empty){b[i]=p;if(checkWin(p)){b[i]='O';return}b[i]='';}
  }
  const pick=empty.includes(4)?4:empty[Math.floor(Math.random()*empty.length)];
  b[pick]='O';
}
function play(i){
  if(over||b[i]!=='')return;
  b[i]='X';
  if(checkWin('X')){over=true;wCount++;localStorage.setItem('crims-403-wins',wCount);sc.textContent=wCount;st.textContent='> YOU WIN! Firewall bypassed (in game only)!';render();return}
  if(!b.includes('')){over=true;st.textContent='> DRAW! Tap New Match.';render();return}
  aiMove();
  if(checkWin('O')){over=true;st.textContent='> FIREWALL WINS! Try again.';}
  else if(!b.includes('')){over=true;st.textContent='> DRAW! Tap New Match.';}
  else st.textContent='> Your turn (X)';
  render();
}
rst.addEventListener('click',()=>{b=Array(9).fill('');over=false;st.textContent='> You are X. Tap any square to play!';render()});
render();
})();
</script>
</body>
</html>
