'use strict';

window.CigmaStandalone = (() => {
  const defaults = window.CIGMA_STATIC_DEFAULTS;
  const storage = (kind, action, key, value) => { try { return window[kind][action](key, value); } catch { return null; } };
  const normalize = value => {
    const url = new URL(value);
    if ((url.protocol !== 'https:' && !(url.protocol === 'http:' && ['localhost', '127.0.0.1', '[::1]'].includes(url.hostname))) || url.username || url.password || url.search || url.hash || !['', '/', '/api', '/api/'].includes(url.pathname)) throw new Error('Indique o endereço HTTPS da aplicação (ou localhost para desenvolvimento).');
    return url.origin;
  };
  let apiUrl;
  try { apiUrl = normalize(storage('localStorage', 'getItem', 'cigma.apiUrl') || defaults.apiUrl); } catch { apiUrl = normalize(defaults.apiUrl); }
  const sessionKey = () => 'cigma.session:' + apiUrl;
  let session = null;
  try { session = JSON.parse(storage('sessionStorage', 'getItem', sessionKey()) || 'null'); } catch { /* No saved session. */ }
  const clear = () => { storage('sessionStorage', 'removeItem', sessionKey()); session = null; };
  const page = value => {
    const url = new URL(value || location.href, location.href);
    const view = ['novo', 'pedidos', 'agenda', 'estatisticas', 'info', 'dados', 'campanhas', 'reg'].includes(url.searchParams.get('view')) ? url.searchParams.get('view') : 'novo';
    return {view, params: Object.fromEntries(url.searchParams)};
  };
  const pageUrl = (view, params = {}) => {
    const url = new URL(location.href); url.search = ''; url.hash = '';
    url.searchParams.set('view', view);
    const allowed = {novo: ['dia', 'horario', 'mes'], agenda: ['modo', 'data', 'mes', 'q', 'estado', 'periodo', 'page'], pedidos: ['q', 'estado', 'notificacao', 'canal', 'desde', 'ate', 'page'], estatisticas: ['ano', 'mes', 'base'], dados: ['secao', 'modelo'], campanhas: [], reg: ['id'], info: []}[view];
    if (!allowed) throw new Error('Página desconhecida.');
    for (const key of allowed) if (params[key] !== undefined && params[key] !== null && params[key] !== '') url.searchParams.set(key, params[key]);
    if (view === 'reg') url.searchParams.set('voltar', window.CIGMA_PAGE.view === 'reg' ? window.CIGMA_PAGE.returnUrl : location.href);
    return url.href;
  };
  const current = page();
  let returnUrl = pageUrl('agenda');
  try { const previous = new URL(current.params.voltar || returnUrl, location.href); if (previous.origin === location.origin && previous.pathname === location.pathname) returnUrl = previous.href; } catch { /* Use the agenda. */ }
  window.CIGMA_PAGE = {...current, returnUrl};
  window.CIGMA_ROUTES = Object.fromEntries(['novo', 'pedidos', 'agenda', 'estatisticas', 'info', 'dados', 'campanhas', 'reg'].map(view => [view, pageUrl(view)]));
  window.CIGMA_USER = null; window.CIGMA_CSRF = '';
  window.CIGMA_ENTITIES_API_URL = ''; window.CIGMA_ENTITIES_API_CONFIGURED = false;
  const profile = result => {
    window.CIGMA_USER = result.user;
    window.CIGMA_ENTITIES_API_URL = result.entities.url;
    window.CIGMA_ENTITIES_API_CONFIGURED = result.entities.configured;
  };
  const request = async (path, options = {}) => {
    const response = await fetch(apiUrl + '/api' + path, {...options, credentials: 'omit', redirect: 'error', headers: {Accept: 'application/json', ...(session?.token ? {Authorization: 'Bearer ' + session.token} : {}), ...options.headers}});
    const result = await response.json();
    if (!response.ok) { const error = new Error(result.errors ? Object.values(result.errors).flat().join(' ') : result.message || 'Não foi possível contactar a API.'); error.status = response.status; throw error; }
    return result;
  };
  const login = message => new Promise(resolve => {
    const dialog = document.createElement('dialog');
    dialog.style.cssText = 'border:1px solid #dce2eb;border-radius:12px;padding:28px;width:min(460px,90vw);color:#16243d';
    dialog.innerHTML = '<form><h2>Remoções a Pedido</h2><p>Iniciar sessão na aplicação</p><label>Endereço da aplicação<input name="api" class="in" type="url" required></label><label style="display:block;margin-top:16px">Utilizador<input name="username" class="in" autocomplete="username" required></label><label style="display:block;margin-top:16px">Palavra-passe<input name="password" class="in" type="password" autocomplete="current-password" required></label><p role="alert" style="color:#b3261e"></p><button class="btn pri" type="submit">Entrar</button></form>';
    const form = dialog.querySelector('form'), button = form.querySelector('button'), status = form.querySelector('[role=alert]');
    form.elements.api.value = apiUrl; status.textContent = message || '';
    dialog.addEventListener('cancel', event => event.preventDefault());
    form.onsubmit = async event => {
      event.preventDefault(); button.disabled = true; status.textContent = '';
      try {
        const nextUrl = normalize(form.elements.api.value);
        clear(); apiUrl = nextUrl;
        const result = await request('/auth/token', {method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({username: form.elements.username.value, password: form.elements.password.value})});
        session = {token: result.token, expires_at: result.expires_at};
        storage('sessionStorage', 'setItem', sessionKey(), JSON.stringify(session));
        storage('localStorage', 'setItem', 'cigma.apiUrl', apiUrl);
        form.elements.password.value = ''; profile(result); dialog.close(); dialog.remove(); resolve();
      } catch (error) { status.textContent = error.message === 'Failed to fetch' ? 'Não foi possível ligar à API. Verifique o endereço, a rede e a configuração CORS do servidor.' : error.message; }
      finally { button.disabled = false; }
    };
    document.body.append(dialog); dialog.showModal();
  });
  return {
    get apiUrl() { return apiUrl; },
    get token() { return session?.token || ''; },
    page, pageUrl,
    async ready() {
      if (session?.token && Date.parse(session.expires_at) > Date.now()) {
        try { profile(await request('/auth/session')); return; } catch { clear(); }
      }
      await login();
    },
    expire() { clear(); location.reload(); },
    async logout() {
      try { await request('/auth/session', {method: 'DELETE'}); } catch (error) { if (error.status !== 401) throw error; }
      clear(); location.reload();
    }
  };
})();
