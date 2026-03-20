(function($){
  // Guard: data from PHP
  if (!window.ci9aipData) return;
  
  // Guard: prevent multiple script executions
  if (window.ci9aipScriptLoaded) return;
  window.ci9aipScriptLoaded = true;
  
  const { ajaxurl, livePreviewNonce, saveNonce, postId, i18n, initialAgentsJSON, testNonce } = window.ci9aipData;
  let modelOptions = window.ci9aipData.modelOptions || [];
  
  // Models loaded

  const listEl = document.getElementById('aip-agents-list');
  const inputEl = document.getElementById('ci9aip_agents_json');
  const addBtn = document.getElementById('aip-agent-add');
  const postForm = document.getElementById('post');
  const statusEl = document.getElementById('aip-agents-status');
  const testOut = document.getElementById('aip-test-output');
  const testPipelineBtn = document.getElementById('aip-test-pipeline');
  const testPipelineStatus = document.getElementById('aip-test-pipeline-status');
  
  // Elements check
  
  if (!listEl || !inputEl || !addBtn) {
    // Missing required elements
    return;
  }

  let agents = [];
  let pipelineState = { running: false, order: [], current: -1 };
  
  // Carregar agents: preferir o hidden como fonte da verdade; se vazio, usar o JSON localizado
  try {
    if (inputEl && inputEl.value) {
      agents = JSON.parse(inputEl.value) || [];
    } else if (initialAgentsJSON) {
      agents = JSON.parse(initialAgentsJSON) || [];
    } else {
      agents = [];
    }
  } catch(e){ 
    agents = []; 
  }

  function setStatus(t, ok){ if (!statusEl) return; statusEl.textContent = t; statusEl.style.color = ok===false ? '#b32d2e' : '#666'; }
  function hasText(s){ return (typeof s === 'string') && s.trim().length > 0; }

  function clearEl(el){ if (el) el.innerHTML = ''; }
  function clearTestOutput(){ clearEl(testOut); }
  function renderPostPreviewTo(container, result, label){
    if (!container) return;
    clearEl(container);
    const wrap = document.createElement('div'); wrap.className = 'aip-test-box';
    if (label){ const h = document.createElement('div'); h.style.fontWeight='600'; h.style.marginBottom='6px'; h.textContent = label; wrap.appendChild(h); }
    let data = result;
    if (typeof data === 'string') {
      try { data = JSON.parse(data); } catch(e) { /* keep string */ }
    }
    if (data && typeof data === 'object' && !Array.isArray(data) && data.title && data.content){
      const title = document.createElement('h3'); title.textContent = data.title; wrap.appendChild(title);
      if (data.excerpt){ const ex = document.createElement('p'); ex.textContent = data.excerpt; ex.style.color='#555'; wrap.appendChild(ex); }
      const content = document.createElement('div'); content.className = 'aip-post-content'; content.innerHTML = data.content; wrap.appendChild(content);
      if (Array.isArray(data.tags) && data.tags.length){ const small = document.createElement('div'); small.style.marginTop='8px'; small.style.fontSize='12px'; small.style.color='#666'; small.textContent = 'Tags: ' + data.tags.join(', '); wrap.appendChild(small); }
      if (data.image_prompt){ const promptWrap = document.createElement('div'); promptWrap.style.marginTop='10px'; promptWrap.style.padding='8px'; promptWrap.style.backgroundColor='#f0f8ff'; promptWrap.style.border='1px solid #ddeeff'; promptWrap.style.borderRadius='4px'; promptWrap.innerHTML = '<strong>Image Prompt:</strong><br/>' + data.image_prompt; wrap.appendChild(promptWrap); }
      if (data.image_url){ const imgWrap = document.createElement('div'); imgWrap.style.marginTop='10px'; imgWrap.innerHTML = '<img src="'+data.image_url+'" style="max-width:100%;height:auto;border:1px solid #ddd;border-radius:4px;"/>'; wrap.appendChild(imgWrap); }
      // Botão criar post
      const actions = document.createElement('div'); actions.style.marginTop = '10px';
      const btn = document.createElement('button'); btn.className = 'button button-primary'; btn.textContent = (i18n.createThisPost || 'Create this post');
      const spin = document.createElement('span'); spin.className = 'spinner'; spin.style.float='none'; spin.style.verticalAlign='middle'; spin.style.marginLeft='6px'; spin.style.display='none';
      actions.appendChild(btn); actions.appendChild(spin); wrap.appendChild(actions);
      btn.addEventListener('click', function(){
        btn.disabled = true; btn.textContent = (i18n.creating || 'Creating…'); spin.style.display='inline-block'; spin.classList.add('is-active');
        const fd = new FormData();
        fd.append('action', 'ci9aip_create_post_from_agent_preview');
        fd.append('_wpnonce', (window.ci9aipData && window.ci9aipData.createNonce) ? window.ci9aipData.createNonce : '');
        fd.append('prompt_id', String(postId));
        fd.append('payload', JSON.stringify({
          title: data.title || '',
          excerpt: data.excerpt || '',
          content: data.content || '',
          tags: Array.isArray(data.tags) ? data.tags : [],
          image_url: data.image_url || ''
        }));
        fetch(ajaxurl, { method:'POST', body: fd })
          .then(r => {
            const ct = r.headers.get('content-type') || '';
            if (!r.ok) { return r.text().then(t => { throw new Error(t || ('HTTP '+r.status)); }); }
            if (ct.includes('application/json')) { return r.json(); }
            return r.text().then(t => { try { return JSON.parse(t); } catch(e){ throw new Error(t||'Invalid response'); } });
          })
          .then(resp => {
            if (!resp || !resp.success) throw new Error((resp && resp.data && resp.data.message) ? resp.data.message : 'Error');
            const p = resp.data && resp.data.post ? resp.data.post : null;
            if (p){
              const links = document.createElement('div'); links.style.marginTop='8px';
              links.innerHTML = '<a target="_blank" class="button button-secondary" href="'+p.edit_url+'">'+(i18n.edit||'Edit')+'</a> <a target="_blank" class="button" href="'+p.view_url+'">'+(i18n.view||'View')+'</a>';
              actions.innerHTML = ''; actions.appendChild(links);
            } else { actions.innerHTML = '<span class="aip-muted">'+(i18n.createdSuccess || 'Post created successfully!')+'</span>'; }
          })
          .catch(err => { actions.insertAdjacentHTML('afterend', '<div class="notice notice-error"><p>'+ (err && err.message ? err.message : 'Error') +'</p></div>'); })
          .finally(()=>{ spin.classList.remove('is-active'); spin.style.display='none'; });
      });
    } else {
      const pre = document.createElement('pre'); pre.className='aip-test-pre'; pre.textContent = JSON.stringify(result, null, 2); wrap.appendChild(pre);
    }
    container.appendChild(wrap);
  }
  function renderPostPreview(result, label){ renderPostPreviewTo(testOut, result, label); }

  function formatNowBR(){
    const d = new Date();
    const dd = String(d.getDate()).padStart(2,'0');
    const mm = String(d.getMonth()+1).padStart(2,'0');
    const yyyy = d.getFullYear();
    const HH = String(d.getHours()).padStart(2,'0');
    const MM = String(d.getMinutes()).padStart(2,'0');
    const SS = String(d.getSeconds()).padStart(2,'0');
    return `${dd}/${mm}/${yyyy} - ${HH}h${MM}min ${SS}sec`;
  }

  function btnStartLoading(btn){ if (!btn) return; btn.disabled = true; if (!btn.querySelector('.spinner')){ const sp = document.createElement('span'); sp.className='spinner is-active'; sp.style.float='none'; sp.style.marginLeft='6px'; sp.style.position='relative'; sp.style.top='-2px'; sp.style.width='12px'; sp.style.height='12px'; sp.style.minHeight='12px'; sp.style.flexShrink='0'; btn.appendChild(sp); } }
  function btnStopLoading(btn){ if (!btn) return; btn.disabled = false; const sp = btn.querySelector('.spinner'); if (sp) sp.remove(); }

  // Validation helpers
  function markInvalidUI(){
    // Remove marks and previous errors
    listEl.querySelectorAll('textarea').forEach(function(t){ t.classList.remove('aip-invalid'); });
    listEl.querySelectorAll('.aip-error').forEach(function(e){ e.parentNode && e.parentNode.removeChild(e); });
    // Mark invalid and append messages
    agents.forEach(function(a, idx){
      const card = listEl.querySelector('[data-agent-index="'+idx+'"]'); if (!card) return;
      var firstArea = card.querySelectorAll('textarea')[0];
      var secondArea = card.querySelectorAll('textarea')[1];

      if (!hasText(a.prompt_content) && secondArea){
        secondArea.classList.add('aip-invalid');
        var msg2 = document.createElement('span'); msg2.className = 'aip-error'; msg2.textContent = (i18n.errorPromptRequired || 'Content Prompt is required.');
        secondArea.parentNode.appendChild(msg2);
      }
    });
  }
  function isValidAgents(){
    for (let i=0;i<agents.length;i++){
      if (!hasText(agents[i].prompt_content)) return false;
    }
    return true;
  }

  function debounceSave(){
    // Autosave desativado por solicitação do usuário. Apenas marca UI.
    if (!isValidAgents()) { markInvalidUI(); setStatus(i18n.fixRequired || 'Please fill required fields', false); return; }
    setStatus('Changes not saved yet');
  }

  // Debounce para preview dinâmico
  let previewTimeouts = new Map();
  function debouncePreview(idx, field, value, delay = 500) {
    const key = `${idx}-${field}`;
    
    // Limpa timeout anterior se existir
    if (previewTimeouts.has(key)) {
      clearTimeout(previewTimeouts.get(key));
    }
    
    // Define novo timeout
    const timeoutId = setTimeout(() => {
      updatePreview(idx, field, value);
      previewTimeouts.delete(key);
    }, delay);
    
    previewTimeouts.set(key, timeoutId);
  }

  function uid(){ return (self.crypto && crypto.randomUUID) ? crypto.randomUUID() : ('id_'+Math.random().toString(36).slice(2)); }
  function ensureAtLeastOne(){ if (!agents.some(a=>a.enabled)) { if (agents[0]) agents[0].enabled = true; } }
  function ensureUniqueIds(){
    const seen = Object.create(null);
    let fixed = 0;
    for (let i=0;i<agents.length;i++){
      const cur = agents[i] || {};
      const curId = (typeof cur.id === 'string') ? cur.id : '';
      if (curId === '' || seen[curId]){
        agents[i].id = uid();
        delete agents[i].assistant_id;
        delete agents[i].thread_id;
        fixed++;
      }
      seen[agents[i].id] = true;
    }
    if (fixed>0) { /* ensureUniqueIds fixed */ }
  }
  function saveHidden(){ ensureAtLeastOne(); ensureUniqueIds(); try { inputEl.value = JSON.stringify(agents); } catch(e) { console && console.warn && console.warn('ci9aip: JSON stringify failed', e); } }
  // Debug helpers
  function summarizeAgents(list){
    try { return list.map(function(a, i){ return { i, id: String(a && a.id || ''), name: String(a && a.name || ''), enabled: !!(a && a.enabled) }; }); } catch(e) { return []; }
  }
  window.ci9aipDump = function(){
    const hidden = (inputEl && inputEl.value) ? String(inputEl.value) : '';
    const cards = Array.from(listEl.querySelectorAll('.aip-agent-card')).map(function(el){ return { idx: parseInt(el.getAttribute('data-agent-index')), id: el.getAttribute('data-agent-id') }; });
    const data = { 
      summary: summarizeAgents(agents), 
      hiddenLength: hidden.length, 
      hiddenTail: hidden.slice(-200), 
      domCards: cards,
      agents: agents.map((a, i) => ({ index: i, id: a.id, name: a.name }))
    };
    // dump data
    return data;
  };
  // IDs helper
  window.ci9aipIds = function(){
    let hiddenIds = [];
    try { const parsed = JSON.parse(inputEl.value||'[]'); if (Array.isArray(parsed)) hiddenIds = parsed.map(x=>String((x&&x.id)||'')); } catch(_){ hiddenIds = []; }
    const memIds = agents.map(a=>String((a&&a.id)||''));
    const domIds = Array.from(listEl.querySelectorAll('.aip-agent-card')).map(el=>String(el.getAttribute('data-agent-id')||''));
    const data = { memIds, hiddenIds, domIds };
    // ids data
    return data;
  };
  // autosave removido
  function removeAt(idx){ if (agents.length<=1) return; agents.splice(idx,1); renderWithTestStatePreservation(); debounceSave(); }
  function duplicateAt(idx){
    const a = JSON.parse(JSON.stringify(agents[idx]));
    // Regenera ID e limpa quaisquer vínculos com contexto remoto/preview
    a.id = uid();
    a.name = (a.name||'Agent') + ' (copy)';
    // Nunca herdar identificadores de assistant/thread ao duplicar
    delete a.assistant_id;
    delete a.thread_id;
    delete a.__lastTestResult;
    agents.splice(idx+1,0,a);
    // duplicateAt
    renderWithTestStatePreservation();
    debounceSave();
  }
  function addAgent(){ const newAg = { id: uid(), name:'Agent', enabled:true, model:(modelOptions[0]||'gpt-4o-mini'), instructions:'', prompt_content:'', created_at:new Date().toISOString(), updated_at:new Date().toISOString() }; agents.push(newAg); /* addAgent */ renderWithTestStatePreservation(); debounceSave(); }
  
  async function refreshModelList(buttonEl) {
    if (!buttonEl) return;
    
    // Add loading state with proper Dashicon
    const iconEl = buttonEl.querySelector('.dashicons');
    if (iconEl) {
      iconEl.classList.add('aip-spinning');
    }
    buttonEl.disabled = true;
    buttonEl.classList.add('aip-loading');
    
    try {
      const fd = new FormData();
      fd.append('action', 'ci9aip_refresh_models');
      fd.append('_wpnonce', (window.ci9aipData && window.ci9aipData.saveNonce) ? window.ci9aipData.saveNonce : '');
      
      const response = await fetch(ajaxurl, { method: 'POST', body: fd });
      const data = await response.json();
      
      if (data && data.success && Array.isArray(data.data)) {
        // Update model options
        modelOptions = data.data;
        window.ci9aipData.modelOptions = data.data;
        
        // Re-render all agent model selects
        renderWithTestStatePreservation();
        
        // Models refreshed successfully
        
        // Brief success feedback
        if (iconEl) {
          iconEl.classList.remove('dashicons-update');
          iconEl.classList.add('dashicons-yes-alt');
          setTimeout(() => {
            iconEl.classList.remove('dashicons-yes-alt');
            iconEl.classList.add('dashicons-update');
          }, 1000);
        }
      } else {
        throw new Error(data?.data?.message || 'Failed to refresh models');
      }
    } catch (error) {
      // Error refreshing models
      alert('Failed to refresh model list: ' + error.message);
    } finally {
      // Remove loading state
      if (iconEl) {
        iconEl.classList.remove('aip-spinning');
      }
      buttonEl.disabled = false;
      buttonEl.classList.remove('aip-loading');
    }
  }
  function update(idx, field, value){ 
    agents[idx][field] = value; 
    agents[idx].updated_at = new Date().toISOString(); 
    saveHidden(); 
    // update agent 
    
    // Atualização dinâmica do preview com debounce para campos de texto
    if (field === 'prompt_content') {
      debouncePreview(idx, field, value);
    } else {
      // Para outros campos, atualiza imediatamente
      updatePreview(idx, field, value);
    }
    
    markInvalidUI(); 
    debounceSave(); 
  }

  async function processVariablesInText(text){
    if(!text) return '';
    // processVariablesInText called
    try{
      // Get prompt ID from page URL or form
      const urlParams = new URLSearchParams(window.location.search);
      const prompt_id = urlParams.get('post') || document.querySelector('input[name="post_ID"]')?.value || 0;
      
      const r = await fetch(ajaxurl, { 
        method:'POST', 
        headers:{'Content-Type':'application/x-www-form-urlencoded'}, 
        body:new URLSearchParams({ 
          action:'ci9aip_preview_variables', 
          text: text, 
          prompt_id: prompt_id,
          _wpnonce: livePreviewNonce 
        }) 
      });
      if (!r.ok) {
        // Failed to process variables
        return text; // Return original text if processing fails
      }
      const j = await r.json();
      if (j && j.success){
        // processVariablesInText result
        return j.data || text;
      } else {
        // Variable processing failed
        return text; // Return original text if processing fails
      }
    } catch(e){ 
      // Error processing variables
      return text; // Return original text if processing fails
    }
  }

  function updatePreview(idx, field, value){
    // updatePreview called
    const card = listEl.querySelector('[data-agent-index="'+idx+'"]'); 
    if (!card) { return; }
    
    // Check if agent exists and if the preview box is visible (agent expanded)
    if(!agents[idx]) {
      return;
    }
    
    // Check if preview box is visible (only update if agent is expanded)
    const previewBox = card.querySelector('.aip-preview-box');
    if(!previewBox || !previewBox.offsetParent) {
      return;
    }
    
    const apply = (val, which)=>{ 
      // For prompt_content, we only have one preview box
      const box = card.querySelector('.aip-preview-box');
      if(!box) { return; }
      const t=box.querySelector('.preview-text'); 
      if(t){ 
        // Updating preview text
        // Convert line breaks to HTML and preserve formatting for better readability
        const formattedVal = val
          .replace(/\n/g, '<br>')
          .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
          .replace(/^(#{1,6})\s+(.*)$/gm, '<h$1>$2</h$1>')
          .replace(/^-\s+(.*)$/gm, '• $1')
          .replace(/^\*\s+(.*)$/gm, '• $1');
        t.innerHTML = formattedVal; 
      } else {
        // Preview text element not found
      }
    };
    
    if (field === 'instructions'){
      // Guard: Skip variable processing during pipeline execution
      if (pipelineState.running) {
        apply(value, 'instructions');
      } else {
        processVariablesInText(value).then(v=>{ apply(v, 'instructions'); });
      }
    } else if (field === 'prompt_content'){
      // Guard: Skip variable processing during pipeline execution
      if (pipelineState.running) {
        apply(value, 'prompt');
      } else {
        processVariablesInText(value).then(v=>{ apply(v, 'prompt'); });
      }
    }
  }

  function optionsHtml(list, selected){ return list.map(function(o){ return '<option value="'+o+'"'+(o===selected?' selected':'')+'>'+o+'</option>'; }).join(''); }

  // Attach delegated events ONCE
  function attachDelegatesOnce(){
    if (listEl.__delegatesAttached) return;
    listEl.__delegatesAttached = true;
    listEl.addEventListener('click', function(ev){
      const t = ev.target;
      const card = t.closest('.aip-agent-card');
      if (!card) return;
      const idx = parseInt(card.getAttribute('data-agent-index'));
      if (Number.isNaN(idx)) return;
      if (t.classList.contains('aip-dup')) { duplicateAt(idx); }
      else if (t.classList.contains('aip-del')) { removeAt(idx); }
      else if (t.classList.contains('aip-mv-up')) { if (idx>0){ const tmp=agents[idx-1]; agents[idx-1]=agents[idx]; agents[idx]=tmp; renderWithTestStatePreservation(); debounceSave(); } }
      else if (t.classList.contains('aip-mv-down')) { if (idx<agents.length-1){ const tmp=agents[idx+1]; agents[idx+1]=agents[idx]; agents[idx]=tmp; renderWithTestStatePreservation(); debounceSave(); } }
      else if (t.classList.contains('aip-refresh-models')) { refreshModelList(t); }
      else if (t.classList.contains('aip-agent-toggle')) { 
        agents[idx].expanded = !agents[idx].expanded; 
        saveHidden(); 
        renderWithTestStatePreservation(); 
        
        // If agent was just expanded, process preview
        if(agents[idx].expanded) {
          setTimeout(function(){
            // Agent expanded, processing preview
            updatePreview(idx, 'prompt_content', agents[idx].prompt_content || '');
          }, 100); // Small delay to ensure DOM is ready
        }
      }
      else if (t.classList.contains('aip-test')) {
        // Lógica do botão de teste movida para dentro do attachDelegatesOnce
        if (!isValidAgents()) { markInvalidUI(); setStatus(i18n.fixRequired || 'Please fill required fields', false); return; }
        btnStartLoading(t);
        const agentOut = card.querySelector('.aip-agent-test-output');
        clearEl(agentOut);
        saveHidden();
        const ag = agents[idx]; if (!ag || !ag.id){ btnStopLoading(t); return; }
        const fd = new FormData();
        fd.append('action','ci9aip_test_agent');
        fd.append('_wpnonce', testNonce || '');
        fd.append('prompt_id', String(postId));
        fd.append('agent_id', String(ag.id));
        // Enviar dados atuais dos agentes da tela (sem salvar no banco)
        fd.append('current_agents_data', JSON.stringify(agents));
        // Enviar dados atuais de instruções e prompt content da tela
        const instructionsField = document.querySelector('#ci9aip_instructions');
        const promptContentField = document.querySelector('#ci9aip_prompt_content');
        if (instructionsField) fd.append('current_instructions', instructionsField.value);
        if (promptContentField) fd.append('current_prompt_content', promptContentField.value);
        fetch(ajaxurl, { method:'POST', body: fd }).then(r=>r.json()).then(function(resp){
          setStatus(i18n.testDone || 'Test completed');
          
          // Validate response structure
          if (!resp || typeof resp !== 'object') {
            throw new Error('Resposta inválida do servidor');
          }

          // Check for error response
          if (resp.success === false) {
            const errorMessage = resp.data?.message || 'Erro desconhecido';
            
            // Check if this is a JSON truncation error
            if (errorMessage.includes('Failed to decode JSON') || errorMessage.includes('Syntax error')) {
              // Detected JSON truncation error
              // Don't throw error immediately, let the retry logic handle it
              return handleJSONTruncationError(ag, idx, agentOut, fd);
            }
            
            throw new Error(errorMessage);
          }

          // Validate required fields in result
          const res = (resp && resp.success) ? (resp.data && resp.data.result) : resp;
          
          if (res && typeof res === 'object') {
            // Validate required fields
            const requiredFields = ['title', 'excerpt', 'content', 'tags', 'image_prompt'];
            for (const field of requiredFields) {
              if (!res[field]) {
                // Campo obrigatório ausente
              }
            }
            
            // Check content length
            if (res.content && res.content.length > 50000) {
              // Content too long, might be truncated
            }
          }
          
          btnStopLoading(t);
          if (resp && resp.success) {
            ag.__lastTestResult = { result: resp.data.result, label: resp.data.label };
            renderPostPreviewTo(agentOut, resp.data.result, resp.data.label);
          } else {
            agentOut.innerHTML = '<div style="color:red;">Error: ' + (resp.data || 'Unknown error') + '</div>';
          }
        }).catch(function(err){
          btnStopLoading(t);
          agentOut.innerHTML = '<div style="color:red;">Error: ' + err.message + '</div>';
        }).finally(function(){
          updateTestButtonsState();
        });
      }
    });
    listEl.addEventListener('input', function(ev){
      const t = ev.target;
      const idx = parseInt(t.getAttribute('data-index'));
      if (Number.isNaN(idx)) return;
      if (t.classList.contains('aip-name')) update(idx, 'name', t.value);
      else if (t.classList.contains('aip-prompt')) update(idx, 'prompt_content', t.value);
    });
    // Persist on blur também (salva imediatamente ao sair do campo)
    // Autosave no blur desativado
    listEl.addEventListener('change', function(ev){
      const t = ev.target;
      const idx = parseInt(t.getAttribute('data-index'));
      if (Number.isNaN(idx)) return;
      if (t.classList.contains('aip-enabled')) update(idx, 'enabled', t.checked);
      else if (t.classList.contains('aip-model')) update(idx, 'model', t.value);
    });
  }

  attachDelegatesOnce();

  function renderWithTestStatePreservation(){
    // Store current test state before render
    const testStates = new Map();
    const cards = listEl.querySelectorAll('.aip-agent-card');
    cards.forEach(function(card) {
      const cardIdx = parseInt(card.getAttribute('data-agent-index'));
      const btn = card.querySelector('.aip-test');
      if (btn && btn.disabled) {
        const spinner = btn.querySelector('.spinner');
        testStates.set(cardIdx, {
          disabled: true,
          hasSpinner: !!spinner
        });
      }
    });
    
    render();
    
    // Restore test state after render
    testStates.forEach(function(state, cardIdx) {
      const card = listEl.querySelector('[data-agent-index="' + cardIdx + '"]');
      if (card) {
        const btn = card.querySelector('.aip-test');
        if (btn && state.disabled) {
          btn.disabled = true;
          if (state.hasSpinner) {
            btnStartLoading(btn);
          }
        }
      }
    });
  }

  function render(){
    // Garante IDs únicos e sincroniza com hidden antes de desenhar
    ensureUniqueIds();
    saveHidden();
    let hiddenParsed = [];
    try { hiddenParsed = JSON.parse(inputEl.value || '[]'); if (!Array.isArray(hiddenParsed)) hiddenParsed = []; } catch(_) { hiddenParsed = []; }
    
    // Debug render
    // Rendering agents
    
    // render pairing
    listEl.innerHTML = agents.map(function(a, idx){
      var isExpanded = !!a.expanded;
      return (
        '<div class="aip-agent-card" data-agent-index="'+idx+'">'
        + '  <div class="aip-agent-head">'
        + '    <div style="display:flex;gap:8px;align-items:center;">'
        + '      <span class="aip-drag-handle" title="Drag to reorder">≡</span>'
        + '      <input class="aip-name" data-index="'+idx+'" type="text" value="'+(a.name||'').replace(/\"/g,'&quot;')+'" placeholder="'+i18n.agentName+'" style="width:240px;" />'
        + '      <label style="display:inline-flex;align-items:center;gap:6px;"><input class="aip-enabled" data-index="'+idx+'" type="checkbox" '+(a.enabled?'checked':'')+' /> '+i18n.enabled+'</label>'
        + '      <span class="aip-agent-toggle" data-index="'+idx+'">'+(isExpanded? i18n.collapse : i18n.expand)+'</span>'
        + '    </div>'
        + '    <div class="aip-agent-actions">'
        + '      <button type="button" class="button aip-mv-up" data-index="'+idx+'">↑</button>'
        + '      <button type="button" class="button aip-mv-down" data-index="'+idx+'">↓</button>'
        + '      <button type="button" class="button aip-dup" data-index="'+idx+'">'+i18n.duplicate+'</button>'
        + '      <button type="button" class="button aip-test" data-index="'+idx+'" title="'+(i18n.testThisAgentTooltip || 'Executes all previous agents if needed, then tests this agent')+'">'+(i18n.testThisAgent || 'Test this agent')+'</button>'
        + '      <button type="button" class="button button-link-delete aip-del" data-index="'+idx+'">'+i18n.remove+'</button>'
        + '    </div>'
        + '  </div>'
        + '  <div class="aip-agent-content '+(isExpanded?'expanded':'')+'">'
        + '    <div class="aip-agent-grid">'
        + '      <p class="full"><label><strong>'+i18n.model+'</strong></label><br/><div class="aip-model-row"><select class="aip-model" data-index="'+idx+'">'+optionsHtml(modelOptions, a.model||'')+'</select><button type="button" class="aip-refresh-models" data-index="'+idx+'" title="'+(i18n.refreshModels || 'Refresh model list')+'"><span class="dashicons dashicons-update"></span></button></div></p>'

        + '      <p class="full"><label><strong>'+i18n.contentPrompt+'</strong></label><br/><textarea class="aip-prompt" data-index="'+idx+'" rows="4" style="width:100%;">'+(a.prompt_content||'').replace(/</g,'&lt;')+'</textarea></p>'
        + '      <div class="full aip-preview-box collapsed">'
        + '        <div class="aip-preview-header" style="cursor:pointer;display:flex;align-items:center;justify-content:space-between;margin-bottom:5px;">'
        + '          <small style="color:#666;">📝 Preview (variables processed):</small>'
        + '          <span class="aip-preview-toggle" style="color:#666;font-size:12px;display:flex;align-items:center;gap:4px;">'
        + '            <span class="aip-toggle-icon">▼</span>'
        + '            <span class="aip-toggle-text">Expandir</span>'
        + '          </span>'
        + '        </div>'
        + '        <div class="aip-preview-content" style="display:none;">'
        + '          <span class="preview-text">'+(a.prompt_content_preview || a.prompt_content || '')+'</span>'
        + '        </div>'
        + '      </div>'
        + '      <div class="full"><div class="aip-agent-test-output"></div></div>'
        + '    </div>'
        + '  </div>'
        + '</div>'
      );
    }).join('');

    // Event delegation is attached once outside render

    // Pós-render: nada a fazer; DOM usa apenas índice. IDs são responsabilidade do backend/hidden.

    // jQuery UI Sortable
    $(listEl).sortable({ handle: '.aip-drag-handle', items: '> .aip-agent-card', placeholder: 'aip-sort-placeholder', helper:'clone', tolerance:'pointer', forcePlaceholderSize:true, update: function(){ const newOrder = $(listEl).children('.aip-agent-card').map(function(){ return parseInt(this.getAttribute('data-agent-index')); }).get(); const reordered=[]; newOrder.forEach(function(oldIdx){ reordered.push(agents[oldIdx]); }); agents=reordered; renderWithTestStatePreservation(); debounceSave(); } });

    // Initial previews and validation marks
    // Setting up initial previews
    agents.forEach(function(a, idx){ 
      const card=listEl.querySelector('[data-agent-index="'+idx+'"]'); 
      if(!card) { return; }
      
      // Only process preview for expanded agents
      if(!a.expanded) {
        // Initial: Skipping preview for collapsed agent
        return;
      }
      

      
      // Process prompt content  
      if(a.prompt_content) {
        // Guard: Skip variable processing during pipeline execution to avoid duplicate calls
        if (pipelineState.running) {
          const t=card.querySelector('.aip-preview-box:last-of-type .preview-text'); 
          if(t) {
            // Pipeline running: Using cached content without processing
            t.textContent = a.prompt_content || '';
          }
        } else {
          // Initial: Processing prompt_content for agent
          processVariablesInText(a.prompt_content||'').then(function(v){ 
            const t=card.querySelector('.aip-preview-box:last-of-type .preview-text'); 
            if(t) {
              // Initial: Setting prompt_content preview
              t.textContent=v; 
            } else {
              // Initial: Prompt content preview element not found
            }
          });
        }
      }
    });
    // Re-hydrate last test previews into cards (so collapsed agents show after expanding)
    agents.forEach(function(a, idx){ if (!a.__lastTestResult) return; const card=listEl.querySelector('[data-agent-index="'+idx+'"]'); if(!card) return; const out=card.querySelector('.aip-agent-test-output'); if (out) { renderPostPreviewTo(out, a.__lastTestResult.result, a.__lastTestResult.label); } });
    // If pipeline is running, keep UI consistent: disable all test buttons, show spinner on current agent
    if (pipelineState.running){
      const cards = listEl.querySelectorAll('.aip-agent-card');
      cards.forEach(function(card){ const btn = card.querySelector('.aip-test'); if (btn){ btn.disabled = true; const i = parseInt(card.getAttribute('data-agent-index')); if (pipelineState.order[pipelineState.current] === i){ btnStartLoading(btn); } else { const sp = btn.querySelector('.spinner'); if (sp) sp.remove(); } } });
    }
    markInvalidUI();
    saveHidden();
  }

  // Test pipeline button
  (function(){
    if (!testPipelineBtn) return;
    
    // Guard: prevent multiple event listeners on pipeline button
    if (testPipelineBtn.dataset.listenerAdded) return;
    testPipelineBtn.dataset.listenerAdded = 'true';
    
    testPipelineBtn.addEventListener('click', async function(){
      if (!isValidAgents()) { markInvalidUI(); setStatus(i18n.fixRequired || 'Please fill required fields', false); return; }
      if (testPipelineStatus) { testPipelineStatus.textContent = (i18n.testing || 'Testing…'); testPipelineStatus.style.color = '#666'; }
      btnStartLoading(testPipelineBtn);
      // Disable all per-agent test buttons and prep spinners
      const cards = Array.from(listEl.querySelectorAll('.aip-agent-card'));
      const btns = cards.map(c => c.querySelector('.aip-test')).filter(Boolean);
      btns.forEach(b => b.disabled = true);
      pipelineState.running = true;
      pipelineState.order = [];
      pipelineState.current = -1;
      // Apply disabled state immediately on fresh DOM
      renderWithTestStatePreservation();

      clearTestOutput();
      saveHidden();
      try {
        // Build enabled agents order
        const order = [];
        agents.forEach((a, idx) => { if (a && a.enabled) order.push(idx); });
        pipelineState.order = order.slice();
        let lastRes = null;
        for (let step = 0; step < order.length; step++){
          const idx = order[step];
          pipelineState.current = step;
          renderWithTestStatePreservation();
          const card = listEl.querySelector('[data-agent-index="'+idx+'"]');
          const btn = card ? card.querySelector('.aip-test') : null;
          const out = card ? card.querySelector('.aip-agent-test-output') : null;
          if (testPipelineStatus){ testPipelineStatus.textContent = 'Testing agent '+(step+1)+'/'+order.length+': '+(agents[idx].name||'Agent'); }
          if (btn) btnStartLoading(btn);
          // call test_agent for this agent
          const fd = new FormData(); fd.append('action','ci9aip_test_agent'); fd.append('_wpnonce', testNonce || ''); fd.append('prompt_id', String(postId)); fd.append('agent_id', String(agents[idx].id));
          // Enviar dados atuais dos agentes da tela (sem salvar no banco)
          fd.append('current_agents_data', JSON.stringify(agents));
          // Enviar dados atuais de instruções e prompt content da tela
          const instructionsField = document.querySelector('#ci9aip_instructions');
          const promptContentField = document.querySelector('#ci9aip_prompt_content');
          if (instructionsField) fd.append('current_instructions', instructionsField.value);
          if (promptContentField) fd.append('current_prompt_content', promptContentField.value);
          const resp = await fetch(ajaxurl, { method:'POST', body: fd }).then(r=>r.json());
          const ok = resp && resp.success;
          const res = ok ? (resp.data && resp.data.result) : resp;
          const stamp = formatNowBR();
          agents[idx].__lastTestResult = { result: (res||{}), label: (i18n.testThisAgent || 'Test this agent') + ' - ' + (agents[idx].name || 'Agent') + ' - ' + stamp };
          if (out) renderPostPreviewTo(out, res || {}, agents[idx].__lastTestResult.label);
          lastRes = res;
          if (btn) btnStopLoading(btn);
        }
        if (testPipelineStatus){ testPipelineStatus.textContent = (i18n.testDone || 'Test completed'); testPipelineStatus.style.color = '#198754'; }
        renderPostPreview(lastRes || {}, (i18n.testPipeline || 'Test post (pipeline)'));
      } catch (e){
        if (testPipelineStatus){ testPipelineStatus.textContent = (i18n.testFailed || 'Test failed'); testPipelineStatus.style.color = '#b32d2e'; }
      } finally {
        btnStopLoading(testPipelineBtn);
        // Reset pipeline UI state and re-render to ensure all buttons are enabled
        pipelineState.running = false; pipelineState.order = []; pipelineState.current = -1;
        renderWithTestStatePreservation();
      }
    });
  })();

  // Event listener duplicado removido - lógica movida para attachDelegatesOnce()

  // Event listener for preview toggle (collapse/expand)
  (function(){
    if (!listEl) return;
    listEl.addEventListener('click', function(ev){
      const header = ev.target.closest('.aip-preview-header');
      if (!header) return;
      
      const previewBox = header.closest('.aip-preview-box');
      const toggleText = previewBox.querySelector('.aip-toggle-text');
      const toggleIcon = previewBox.querySelector('.aip-toggle-icon');
      
      if (previewBox && toggleText && toggleIcon) {
        const isCollapsed = previewBox.classList.contains('collapsed');
        
        if (isCollapsed) {
          // Expandir
          previewBox.classList.remove('collapsed');
          toggleText.textContent = 'Minimizar';
          toggleIcon.textContent = '▲';
        } else {
          // Minimizar
          previewBox.classList.add('collapsed');
          toggleText.textContent = 'Expandir';
          toggleIcon.textContent = '▼';
        }
      }
    });
  })();

  if (postForm) {
    postForm.addEventListener('submit', function(e){
      if (!isValidAgents()){
        e.preventDefault();
        markInvalidUI();
        setStatus(i18n.fixRequired || 'Please fill required fields', false);
        const firstInvalid = listEl.querySelector('.aip-invalid');
        if (firstInvalid) { firstInvalid.scrollIntoView({behavior:'smooth', block:'center'}); firstInvalid.focus(); }
      } else {
        saveHidden();
      }
    });
    // Forçar salvar JSON ao clicar nos botões padrão do WP (Publish/Update/Save Draft)
    const submitButtons = ['publish', 'save-post', 'post-preview', 'post-preview-iframe'];
    submitButtons.forEach(function(id){ const b = document.getElementById(id); if (b) { b.addEventListener('click', function(){ saveHidden(); }); } });
  }

  async function checkAgentPrerequisites(agentId) {
    try {
      const response = await fetch(ajaxurl, {
        method: 'POST', 
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({
          action: 'ci9aip_check_agent_prerequisites',
          _wpnonce: testNonce,
          prompt_id: postId,
          agent_id: agentId
        })
      });
      const data = await response.json();
      return data.success && data.data.can_execute;
    } catch (error) {
      return false;
    }
  }

  function updateTestButtonsState() {
    agents.forEach(async function(agent, idx) {
      const card = listEl.querySelector('[data-agent-index="' + idx + '"]');
      if (!card) return;
      
      const btn = card.querySelector('.aip-test');
      if (!btn) return;
      
      // Para o primeiro agente, sempre pode executar
      if (idx === 0) {
        btn.disabled = false;
        btn.title = '';
        return;
      }
      
      // Para outros agentes, verifica pré-requisitos
      const canExecute = await checkAgentPrerequisites(agent.id);
      btn.disabled = !canExecute;
      btn.title = canExecute ? '' : 'Previous agents must be executed first';
      
      if (!canExecute) {
        btn.style.opacity = '0.5';
      } else {
        btn.style.opacity = '1';
      }
    });
  }

  setTimeout(function() {
    updateTestButtonsState();
  }, 500);

  addBtn.addEventListener('click', addAgent);
  render(); // Initial render - no test state to preserve yet
})(jQuery);
