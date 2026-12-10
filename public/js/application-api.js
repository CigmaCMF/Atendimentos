'use strict';

const PERFIL = '';
const TABLES = ['agend', 'feriados', 'impressoes', 'utilizadores', 'alertas'];
const SHARED_CFG = ['agendaDesde', 'agendaAte', 'limiteDia', 'precoAno', 'precoPart', 'precoEmp', 'txtNotas', 'txtNaoRecolhe', 'txtEspecificidades', 'linkOperadores', 'pastaFolhasTxt', 'apiAuto', 'canais', 'residuos', 'residuosRever', 'smsAtivo'];
const SID = crypto.randomUUID();
const uid = () => crypto.randomUUID();
const sleep = ms => new Promise(resolve => setTimeout(resolve, ms));
const Api = {
  webUrl(path) { return window.CIGMA_STATIC ? new URL(path, window.CigmaStandalone.apiUrl).href : path; },
  async raw(path, options = {}) {
    const standalone = window.CIGMA_STATIC ? window.CigmaStandalone : null;
    const headers = {'Accept': 'application/json', ...(standalone ? {Authorization: 'Bearer ' + standalone.token} : {'X-CSRF-TOKEN': window.CIGMA_CSRF}), ...(options.headers || {})};
    const response = await fetch((standalone ? standalone.apiUrl : '') + '/api' + path, {...options, credentials: standalone ? 'omit' : 'same-origin', headers});
    if (response.status === 401) {
      if (standalone) standalone.expire(); else location.href = '/login';
      throw new Error('Sessão terminada.');
    }
    return response;
  },
  async request(path, options = {}) {
    const headers = {...(options.headers || {})};
    if (options.body && !(options.body instanceof FormData)) { headers['Content-Type'] = 'application/json'; options.body = JSON.stringify(options.body); }
    const response = await this.raw(path, {...options, headers});
    const result = await response.json();
    if (!response.ok) {
      const message = result.errors ? Object.values(result.errors).flat().join(' ') : result.message;
      const error = new Error(message || `Não foi possível concluir o pedido (${response.status}).`); error.status = response.status; throw error;
    }
    return result;
  },
  get(path, params = {}) { return this.request(path + '?' + new URLSearchParams(params)); },
  post(path, body) { return this.request(path, {method: 'POST', body}); }
};
const RECORD_FIELDS = ['data', 'horario', 'codigo', 'codigoFA', 'canal', 'servico', 'motivo', 'nif', 'nome', 'telefone', 'email', 'morada', 'freguesia', 'objetos', 'obs', 'grupo', 'excecao', 'bdp', 'ate', 'conditions_informed', 'reservaNome', 'reservaContacto', 'ordemTrabalho'];
const RESOURCE_FIELDS = {
  agend: RECORD_FIELDS,
  feriados: ['data', 'desc'], utilizadores: ['utilizador', 'nome', 'email'],
  impressoes: ['data', 'ficheiro', 'onde', 'documento'], alertas: ['texto', 'inicio', 'fim', 'importante']
};
const recordData = (table, record) => Object.fromEntries(RESOURCE_FIELDS[table].filter(key => record[key] !== undefined).map(key => [key, record[key]]));
const same = (left, right) => JSON.stringify(left ?? null) === JSON.stringify(right ?? null);
const DB = {
  d: null, revision: 0, saveTimer: null, saveDirty: false, saveBusy: false, saveError: '', inFlight: null,
  bases: Object.fromEntries(TABLES.map(table => [table, new Map()])), removed: Object.fromEntries(TABLES.map(table => [table, new Map()])),
  ranges: new Map(), detailPromises: new Map(), agendaRequest: null, metadata: {}, settingVersions: {}, configBase: {}, checking: false,
  empty() { return {agend: [], feriados: [], impressoes: [], utilizadores: [], alertas: [], config: {...DEFAULT_CONFIG}}; },
  normalize(data) { return {...this.empty(), ...data, config: {...DEFAULT_CONFIG, ...data?.config}}; },
  async load() {
    const result = await Api.get('/app/bootstrap');
    if (!this.d) this.d = this.empty();
    this.metadata = result;
    this.revision = Number(result.revision);
    this.settingVersions = result.versions;
    this.d.config = {...DEFAULT_CONFIG, ...result.config}; this.configBase = structuredClone(this.d.config);
    for (const table of TABLES.filter(table => table !== 'agend')) {
      this.d[table] = result[table] || []; this.bases[table].clear();
      for (const record of this.d[table]) this.baseline(table, record);
    }
    this.merge(result.reservations);
    this.ranges.clear();
    this._v = (this._v || 0) + 1;
  },
  async refreshMetadata() {
    const result = await Api.get('/app/bootstrap');
    this.metadata = result;
    for (const table of TABLES.filter(table => table !== 'agend')) {
      if (this.operations(table).length) continue;
      this.d[table] = result[table] || []; this.bases[table].clear();
      for (const record of this.d[table]) this.baseline(table, record);
    }
    if (!SHARED_CFG.some(key => !same(this.d.config[key], this.configBase[key]))) {
      this.d.config = {...DEFAULT_CONFIG, ...result.config}; this.configBase = structuredClone(this.d.config); this.settingVersions = result.versions;
    }
    this.merge(result.reservations); this.ranges.clear();
  },
  async printDate(date) {
    const result = await Api.get('/app/resources/impressoes', {date});
    for (const row of result.data) {
      const current = this.get('impressoes', row.id);
      if (current && this.dirty('impressoes', current)) continue;
      if (current) Object.assign(current, row); else this.d.impressoes.push(row);
      this.baseline('impressoes', row);
    }
  },
  baseline(table, record) { this.bases[table].set(String(record.id), {data: recordData(table, record), version: record._version, requestVersion: record._request_version, record: structuredClone(record)}); },
  dirty(table, record) { const base = this.bases[table].get(String(record.id)); return !base || !same(recordData(table, record), base.data); },
  merge(rows) {
    for (const row of rows) {
      const index = this.d.agend.findIndex(record => String(record.id) === String(row.id));
      const current = this.d.agend[index];
      if (current && this.dirty('agend', current)) continue;
      const record = {...current, ...row};
      if (index >= 0) this.d.agend[index] = record; else this.d.agend.push(record);
      this.baseline('agend', record);
    }
    this._v = (this._v || 0) + 1;
  },
  async range(from, to, detail = false) {
    const key = `${from}|${to}|${detail}`;
    if (this.ranges.has(key)) return this.ranges.get(key);
    const promise = (async () => {
      const rows = []; let page = 1, last;
      do {
        const result = await Api.get('/agenda', {from, to, calendar: detail ? 0 : 1, page, per_page: 200});
        rows.push(...result.data); last = result.meta.last_page; page++;
      } while (page <= last);
      const found = new Set(rows.map(row => String(row.id)));
      this.d.agend = this.d.agend.filter(row => {
        if (row.data < from || row.data > to || found.has(String(row.id)) || this.dirty('agend', row)) return true;
        this.bases.agend.delete(String(row.id)); return false;
      });
      this.merge(rows);
      return rows;
    })();
    this.ranges.set(key, promise);
    try { return await promise; } catch (error) { this.ranges.delete(key); throw error; }
  },
  monthRange(month, detail = false) { const [year, n] = month.split('-').map(Number); return this.range(month + '-01', `${month}-${String(new Date(year, n, 0).getDate()).padStart(2, '0')}`, detail); },
  async detail(id, force = false) {
    const current = this.get('agend', id);
    if (current?._detail && !force) return current;
    if (this.detailPromises.has(String(id))) return this.detailPromises.get(String(id));
    const promise = Api.get('/agenda/' + encodeURIComponent(id)).then(result => { this.merge(result.group); return this.get('agend', id); });
    this.detailPromises.set(String(id), promise);
    try { const row = await promise; await this.printDate(row.data); return row; } finally { this.detailPromises.delete(String(id)); }
  },
  async query(params = {}) { const result = await Api.get('/agenda', params); this.merge(result.data); return result; },
  saveLocal() { this.saveDirty = true; this._v = (this._v || 0) + 1; clearTimeout(this.saveTimer); this.saveTimer = setTimeout(() => this.flush(), 150); renderSyncChip(); return true; },
  save() { return this.saveLocal(); },
  cfgSnap() {}, marcarCfg() {},
  operations(table) {
    const operations = [];
    for (const record of this.d[table]) {
      const base = this.bases[table].get(String(record.id));
      const data = recordData(table, record);
      if (!base || !same(data, base.data)) {
        const patch = base ? Object.fromEntries(Object.entries(data).filter(([key, value]) => !same(value, base.data[key]))) : data;
        operations.push({type: base ? 'update' : 'create', id: String(record.id), ...(base ? {version: base.version, request_version: base.requestVersion} : {}), data: patch});
      }
    }
    for (const [id, version] of this.removed[table]) operations.push({type: 'delete', id, version});
    return operations;
  },
  async flush() {
    clearTimeout(this.saveTimer);
    if (this.inFlight) { const ok = await this.inFlight; return ok ? this.flush() : false; }
    if (!this.saveDirty) return !this.saveError;
    this.saveBusy = true; this.saveError = ''; renderSyncChip();
    this.inFlight = this.write();
    let ok;
    try { ok = await this.inFlight; }
    finally { this.inFlight = null; this.saveBusy = false; renderSyncChip(); }
    return ok;
  },
  async write() {
    try {
      for (const table of TABLES) {
        let operations = this.operations(table);
        if (table === 'agend' && this.agendaRequest) operations = this.agendaRequest.operations;
        if (!operations.length) continue;
        let snapshots = new Map(this.d[table].map(record => [String(record.id), recordData(table, record)]));
        if (table === 'agend') {
          if (!this.agendaRequest) this.agendaRequest = {request_id: crypto.randomUUID(), operations, snapshots};
          snapshots = this.agendaRequest.snapshots;
        }
        const result = table === 'agend'
          ? await Api.post('/agenda/transactions', {request_id: this.agendaRequest.request_id, session: SID, operations})
          : await Api.post('/app/resources/' + table, {operations});
        if (table === 'agend') this.agendaRequest = null;
        for (const operation of operations) {
          if (operation.type === 'delete') { this.removed[table].delete(operation.id); this.bases[table].delete(operation.id); }
        }
        for (const row of result.data) {
          const current = this.get(table, row.id);
          if (!current) continue;
          const changedDuringSave = !same(recordData(table, current), snapshots.get(String(row.id)));
          const local = changedDuringSave ? recordData(table, current) : null;
          Object.assign(current, row); this.baseline(table, current);
          if (local) Object.assign(current, local);
        }
        this.revision = Number(result.revision);
      }
      const changes = Object.fromEntries(SHARED_CFG.filter(key => !same(this.d.config[key], this.configBase[key])).map(key => [key, this.d.config[key]]));
      if (Object.keys(changes).length) {
        await this.configure(changes);
      }
      this.saveDirty = TABLES.some(table => this.operations(table).length) || SHARED_CFG.some(key => !same(this.d.config[key], this.configBase[key]));
      this.ranges.clear();
      if (this.saveDirty) return this.write();
      try { await this.refreshMetadata(); } catch (_) { /* committed writes remain successful; polling retries metadata */ }
      return true;
    } catch (error) {
      this.saveDirty = true; this.saveError = error.message;
      toast('Não foi possível guardar: ' + esc(error.message), 'err', 12000);
      return false;
    }
  },
  async persist() { this.saveDirty = true; return this.flush(); },
  /* qualquer colaborador acrescenta um resíduo à lista partilhada (guardada nas configurações) */
  async addResiduo(nome) {
    const result = await Api.request('/app/waste-types', {method: 'POST', body: {nome}});
    const lista = result.config?.residuos; if (Array.isArray(lista)) { this.d.config.residuos = lista; this.configBase.residuos = structuredClone(lista); }
    this.settingVersions = result.versions || this.settingVersions; if (result.revision != null) this.revision = Number(result.revision); this.save();
    return result.nome;
  },
  async configure(changes) {
    const result = await Api.request('/app/settings', {method: 'PATCH', body: {changes, versions: this.settingVersions}});
    Object.assign(this.configBase, changes); this.settingVersions = result.versions; this.revision = Number(result.revision);
    return result;
  },
  async check() {
    if (this.saveDirty || this.saveBusy || this.checking) return;
    this.checking = true;
    try {
      const result = await Api.get('/app/revision');
      if (Number(result.revision) <= this.revision && this.metadata.today === hoje()) return;
      if (UI.view === 'reg' && R.editing) {
        const latest = await Api.get('/agenda/' + encodeURIComponent(R.rec.id));
        if (latest.data._version !== R.rec._version && !R.warned) { R.warned = true; toast('Este registo foi alterado noutra sessão. As suas alterações ainda não foram gravadas.', 'warn', 10000); }
        return;
      }
      const config = this.d.config, versions = this.settingVersions, base = this.configBase;
      await this.load();
      if (['dados', 'info'].includes(UI.view)) { this.d.config = config; this.settingVersions = versions; this.configBase = base; }
      if (UI.view === 'reg' && R.rec) await this.detail(R.rec.id, true);
      onDataChanged();
    } catch (error) { /* the next poll retries without discarding local input */ }
    finally { this.checking = false; }
  },
  all(table) { return this.d[table]; },
  get(table, id) { return this.d[table].find(record => String(record.id) === String(id)); },
  nextId() { return crypto.randomUUID(); },
  stamp(record) { record._m = Date.now(); record._by = window.CIGMA_USER.utilizador; return record; },
  insert(table, data) { const record = this.stamp({...data, id: crypto.randomUUID(), _c: crypto.randomUUID()}); this.d[table].push(record); this.save(); return record; },
  update(table, id, patch) { const record = this.get(table, id); if (record) { Object.assign(record, patch); this.stamp(record); this.save(); } return record; },
  remove(table, id) {
    const key = String(id), base = this.bases[table].get(key);
    if (base) this.removed[table].set(key, base.version);
    this.d[table] = this.d[table].filter(record => String(record.id) !== key); this.save();
  },
  rollbackAgenda() {
    this.d.agend = [...this.bases.agend.values()].map(base => structuredClone(base.record));
    this.agendaRequest = null; const ownHolds = this.d.agend.filter(record => record.codigo === 'A agendar' && record.sid === SID); if (typeof N !== 'undefined') { N.hold = ownHolds[0]?.id || null; N.extra = ownHolds.slice(1).map(record => record.id); }
    this.removed.agend.clear(); this.saveError = ''; this.saveDirty = TABLES.filter(table => table !== 'agend').some(table => this.operations(table).length); this.ranges.clear(); this._v = (this._v || 0) + 1;
  },
  lockOf(key) { const lock = this.get('agend', key.replace(/^agend:/, ''))?._lock; return lock && lock.sid !== SID ? lock : null; },
  async setLock(key) {
    try { const result = await Api.post('/agenda/' + encodeURIComponent(key.replace(/^agend:/, '')) + '/lock', {session: SID}); this.merge([result.data]); return true; }
    catch (error) { toast(esc(error.message), 'err'); return false; }
  },
  async releaseLock(key) {
    try { const result = await Api.post('/agenda/' + encodeURIComponent(key.replace(/^agend:/, '')) + '/lock', {session: SID, release: true}); this.merge([result.data]); }
    catch (error) { toast(esc(error.message), 'err'); }
  },
  async importData(data, mode = 'upsert', resource = null) {
    if (this.saveDirty && !await this.flush()) return false;
    this.lastImportResult = await Api.post('/app/import', {dados: data, mode, ...(Array.isArray(resource) ? {resources: resource} : {resource})});
    this.d = null; this.metadata = {}; this.saveDirty = false; this.saveError = ''; this.agendaRequest = null; for (const table of TABLES) { this.bases[table].clear(); this.removed[table].clear(); }
    this.ranges.clear(); await this.load(); return true;
  }
};

// Only the optional workstation folder handle is local. Business data and PDFs use the API.
const LocalFiles = {
  db: null,
  open() {
    if (this.db) return Promise.resolve(this.db);
    return new Promise((resolve, reject) => { const request = indexedDB.open('cigma_workstation_preferences', 1); request.onupgradeneeded = () => request.result.createObjectStore('preferences'); request.onsuccess = () => { this.db = request.result; resolve(this.db); }; request.onerror = () => reject(request.error); });
  },
  async kvGet(key) { return new Promise(async (resolve, reject) => { try { const db = await this.open(); const request = db.transaction('preferences').objectStore('preferences').get(key); request.onsuccess = () => resolve(request.result); request.onerror = () => reject(request.error); } catch (error) { reject(error); } }); },
  async kvSet(key, value) { const db = await this.open(); return new Promise((resolve, reject) => { const transaction = db.transaction('preferences', 'readwrite'); transaction.objectStore('preferences').put(value, key); transaction.oncomplete = resolve; transaction.onerror = () => reject(transaction.error); }); },
  async kvDel(key) { const db = await this.open(); return new Promise((resolve, reject) => { const transaction = db.transaction('preferences', 'readwrite'); transaction.objectStore('preferences').delete(key); transaction.oncomplete = resolve; transaction.onerror = () => reject(transaction.error); }); }
};
const Files = {
  async list(owner) { return (await Api.get('/documents', {owner})).data; },
  async add({owner, name, blob}) { const body = new FormData(); body.append('owner', owner); body.append('file', blob, name); return (await Api.post('/documents', body)).id; },
  async get(id) { const response = await Api.raw('/documents/' + encodeURIComponent(id)); if (!response.ok) throw new Error('Não foi possível abrir o documento.'); return {blob: await response.blob()}; },
  del(id) { return Api.request('/documents/' + encodeURIComponent(id), {method: 'DELETE'}); }
};
