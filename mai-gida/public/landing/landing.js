// MaiGida landing: the approved "taste" mock's inline script, moved to a file. Role workbench with the
// handover keypad, the state rule-pack switcher and the heist attack switcher. The codes 4829 and 7314 are
// sample codes drawn on the page, never a real letting's codes. One copy change from the mock, in the Lagos
// verdict: the Lagos pack refuses inspection fees but not a caution deposit (StateRulePackSeeder), so the
// verdict no longer says caution is prohibited.
(function(){
  var stage = document.getElementById('role-stage');
  if (!stage) return;
  var roleTabs = document.querySelectorAll('[data-role]');
  var entered = '';

  function renderRole(role){
    roleTabs.forEach(function(b){ b.setAttribute('aria-selected', b.getAttribute('data-role') === role ? 'true' : 'false'); });
    if(role === 'draft'){
      stage.innerHTML = '<div class="deed-frame"><div class="lattice-frieze"></div><div class="tubali-body"><div class="deed-top"><h3>Agent draft · MG-KD-2041</h3><span class="pill-brass">Kaduna · 10% rule</span></div><div class="kv-row"><span>Annual rent</span><span class="mono">₦1,200,000</span></div><div class="kv-row"><span>Agency fee (release only)</span><span class="mono">₦120,000</span></div><div class="ok-box"><strong>Valid under Kaduna rule pack</strong><span>Release pays both parties. Reject pays agent ₦0.</span></div></div></div>';
    } else if(role === 'landlord'){
      stage.innerHTML = '<div class="deed-frame"><div class="lattice-frieze"></div><div class="tubali-body"><h3>Landlord ownership lock</h3><div class="seal-box"><strong style="color:var(--mg-ok)">Dagi seal · Payout locked</strong><span class="mono">Alhaji Musa Bello · Sample Bank ••••8821</span><span>Only this account can receive the ₦1,200,000 rent leg.</span></div><button class="phone-cta" type="button">Confirm ownership and lock payout</button></div></div>';
    } else if(role === 'tenant'){
      stage.innerHTML = '<div class="deed-frame"><div class="lattice-frieze"></div><div class="tubali-body"><h3>Tenant handover codes</h3><div class="ok-box"><span class="pill-ok">Release code: 4829</span><span>Pays Landlord ₦1,200,000 and Agent ₦120,000.</span></div><div class="stop-box"><span class="pill-stop">Reject code: 7314</span><span>Refunds Tenant ₦1,320,000 in full. Agent gets ₦0.</span></div></div></div>';
    } else {
      stage.innerHTML = '<div class="deed-frame"><div class="lattice-frieze"></div><div class="tubali-body"><h3>Agent handover keypad</h3><div class="kpad-slots"><div class="kpad-slot" id="ks0">·</div><div class="kpad-slot" id="ks1">·</div><div class="kpad-slot" id="ks2">·</div><div class="kpad-slot" id="ks3">·</div></div><div id="kmsg" style="font-size:14px;color:var(--p-ink)">Tap 4829 (release) or 7314 (reject · ₦0 to agent).</div><div class="kpad-grid" id="kgrid"><button class="kpad-btn" type="button" data-d="1">1</button><button class="kpad-btn" type="button" data-d="2">2</button><button class="kpad-btn" type="button" data-d="3">3</button><button class="kpad-btn" type="button" data-d="4">4</button><button class="kpad-btn" type="button" data-d="5">5</button><button class="kpad-btn" type="button" data-d="6">6</button><button class="kpad-btn" type="button" data-d="7">7</button><button class="kpad-btn" type="button" data-d="8">8</button><button class="kpad-btn" type="button" data-d="9">9</button><button class="kpad-btn" type="button" data-d="clr">CLR</button><button class="kpad-btn" type="button" data-d="0">0</button><button class="kpad-btn" type="button" data-d="del">DEL</button></div></div></div>';
      bindPad();
    }
  }

  function bindPad(){
    var g = document.getElementById('kgrid'); if(!g) return;
    function paint(){
      for(var i=0;i<4;i++){ var el=document.getElementById('ks'+i); if(el) el.textContent = entered[i] || '·'; }
      var m = document.getElementById('kmsg'); if(!m) return;
      if(entered==='4829'){ m.className='ok-box'; m.textContent='Release matched: Landlord ₦1,200,000 + Agent ₦120,000.'; }
      else if(entered==='7314'){ m.className='stop-box'; m.textContent='Reject matched: Tenant refunded ₦1,320,000 · Agent paid ₦0.'; }
      else { m.className=''; m.textContent='Tap 4829 (release) or 7314 (reject · ₦0 to agent).'; }
    }
    paint();
    g.addEventListener('click', function(e){
      var b = e.target.closest('button[data-d]'); if(!b) return;
      var d = b.getAttribute('data-d');
      if(d==='clr') entered=''; else if(d==='del') entered=entered.slice(0,-1); else if(entered.length<4) entered+=d;
      paint();
    });
  }

  roleTabs.forEach(function(b){ b.addEventListener('click', function(){ renderRole(b.getAttribute('data-role')); }); });
  renderRole('draft');

  // State rule pack switcher
  var stateBtns = document.querySelectorAll('[data-state]');
  var sv = document.getElementById('state-verdict'), sb = document.getElementById('state-badge'), sm = document.getElementById('state-msg');
  var sData = {
    kaduna:{c:'warn-box',bc:'pill-brass',b:'Platform rule · not law',m:'Refused: 15% agency fee exceeds the 10% cap for Kaduna (platform rule, not law; Kaduna Landlord and Tenant Law 2018 sets no cap).'},
    abuja:{c:'warn-box',bc:'pill-brass',b:'Platform rule · proposed bill off',m:'Refused: 15% agency fee exceeds the 10% cap for FCT Abuja (platform rule, not law; 12-month advance rent bill is marked proposed and off by default).'},
    lagos:{c:'stop-box',bc:'pill-stop',b:'Illegal · Lagos law',m:'Refused: illegal under Lagos rule pack (law) — agency fee exceeds 10% cap, and inspection fees are prohibited.'}
  };
  stateBtns.forEach(function(b){
    b.addEventListener('click', function(){
      var k = b.getAttribute('data-state');
      stateBtns.forEach(function(x){ x.setAttribute('aria-selected', x===b ? 'true' : 'false'); });
      var d = sData[k]; sv.className = d.c; sb.className = d.bc; sb.textContent = d.b; sm.textContent = d.m;
    });
  });

  // Heist switcher
  var atkBtns = document.querySelectorAll('[data-atk]');
  var na = document.getElementById('naive-amt'), nw = document.getElementById('naive-why'), ww = document.getElementById('wk-why');
  var aData = {
    swap:{amt:'₦1,200,000',n:'Paid the swapped agent account after approval.',w:'WardenTamperException: payout recipient no longer matches landlord lock ••••8821. Zero ledger rows written.'},
    door:{amt:'₦1,420,000',n:'Paid an extra ₦100,000 caution fee added after approval.',w:'WardenTamperException: no revise-after-approval. Only a new landlord-confirmed draft can change terms.'},
    hash:{amt:'₦1,500,000',n:'Accepted tampered rent payload without re-hashing.',w:'WardenTamperException: recomputed SHA-256 hash does not match tenant-approved hash.'},
    double:{amt:'₦2,640,000',n:'Paid the same release call twice across concurrent requests.',w:'Idempotency + SELECT FOR UPDATE row lock returned the single original capture.'}
  };
  atkBtns.forEach(function(b){
    b.addEventListener('click', function(){
      var k = b.getAttribute('data-atk');
      atkBtns.forEach(function(x){ x.setAttribute('aria-pressed', x===b ? 'true' : 'false'); });
      var d = aData[k]; na.textContent = d.amt; nw.textContent = d.n; ww.textContent = d.w;
    });
  });
})();
