<!DOCTYPE html>
<html lang="pt-PT">
<head>
<script>window.CIGMA_PAGE = @json($appPage); window.CIGMA_ROUTES = @json($appRoutes); window.CIGMA_USER = @json($appUser); window.CIGMA_CSRF = @json(csrf_token()); window.CIGMA_ENTITIES_API_URL = @json(config('services.entities.url')); window.CIGMA_ENTITIES_API_CONFIGURED = @json(app(\App\Services\EntitiesApiClient::class)->configured());</script>
@verbatim
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Remoções a Pedido</title>
<style>
:root{
  --navy:#16243d; --navy-2:#20324f; --navy-3:#2b3f60;
  --teal:#2a7090; --teal-2:#358bb1; --teal-soft:#e4f0f5; --teal-line:#b9d6e3;
  --bg:#f2f4f7; --surface:#ffffff; --surface-2:#f8f9fb; --line:#dfe4ea; --line-2:#eceff3;
  --text:#1c2532; --muted:#667385; --faint:#8e99a8;
  --ok:#2d7a4c; --ok-soft:#e2f2e8; --warn:#a85f00; --warn-soft:#fdf0dc;
  --amber:#8a6a00; --amber-soft:#fbf3cf; --err:#b3261e; --err-soft:#fbe5e3;
  --violet:#5b4b9a; --violet-soft:#ece9f7; --grey-soft:#eceff2;
  --r:8px; --r-sm:6px;
  --shadow:0 1px 2px rgba(22,36,61,.05),0 2px 10px rgba(22,36,61,.06);
  --font:"Century Gothic","Segoe UI",system-ui,-apple-system,"Helvetica Neue",Arial,sans-serif;
}
*{box-sizing:border-box}
html,body{margin:0;height:100%}
body{font-family:var(--font);font-size:14px;color:var(--text);background:var(--bg);line-height:1.45}
button,input,select,textarea{font:inherit;color:inherit}
a{color:var(--teal)}
svg.i{width:18px;height:18px;flex:none;stroke:currentColor;fill:none;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.app{display:grid;grid-template-columns:248px 1fr;min-height:100vh}

/* ---------- Sidebar ---------- */
.side{background:var(--navy);color:#cfd8e6;display:flex;flex-direction:column;position:sticky;top:0;height:100vh;overflow-y:auto}
.brand{height:56px;padding:0 18px;display:flex;flex-direction:column;justify-content:center;position:relative;overflow:hidden;border-bottom:1px solid rgba(255,255,255,.07);flex:none}
.brand::before{content:"";position:absolute;inset:0;opacity:.16;
  background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='40' height='40' viewBox='0 0 40 40'%3E%3Cg fill='none' stroke='%2378b6d1' stroke-width='1.2'%3E%3Cpath d='M20 4c4 6 10 10 16 16-6 6-12 10-16 16-4-6-10-10-16-16 6-6 12-10 16-16z'/%3E%3Ccircle cx='20' cy='20' r='4'/%3E%3Cpath d='M0 0l6 6M40 0l-6 6M0 40l6-6M40 40l-6-6'/%3E%3C/g%3E%3C/svg%3E");
  background-size:40px 40px}
.brand>*{position:relative}
.brand .k{font-size:11px;letter-spacing:.14em;text-transform:uppercase;color:#8fbfd5}
.brand .t{font-size:16px;font-weight:700;color:#fff;margin-top:2px;line-height:1.2}
.nav{padding:10px 10px 12px;flex:1;display:flex;flex-direction:column}
.nav .navsp{flex:1;min-height:12px}
.nav .g{font-size:10.5px;letter-spacing:.12em;text-transform:uppercase;color:#7f90aa;padding:14px 10px 6px}
.nav .g:not(:first-child){margin-top:18px}
.nav button{display:flex;align-items:center;gap:10px;width:100%;border:0;background:none;color:#cfd8e6;padding:8px 10px;border-radius:var(--r-sm);cursor:pointer;text-align:left;font-size:13.5px}
.nav button:hover{background:var(--navy-2);color:#fff}
.nav button.on{background:var(--teal);color:#fff}
.nav button .n{margin-left:auto;font-size:11px;background:rgba(255,255,255,.14);padding:1px 7px;border-radius:10px}
.nav button.on .n{background:rgba(255,255,255,.25)}
.side .foot{padding:12px 18px;font-size:11px;color:#7f90aa;border-top:1px solid rgba(255,255,255,.07)}

/* ---------- Topbar ---------- */
.main{min-width:0;display:flex;flex-direction:column}
.top{height:56px;background:var(--surface);border-bottom:1px solid var(--line);display:flex;align-items:center;gap:12px;padding:0 24px;position:sticky;top:0;z-index:20}
.top .ttl{font-weight:700;font-size:15px;color:var(--navy)}
.top .sp{flex:1}
.userchip{display:flex;align-items:center;gap:10px;border:1px solid var(--line);border-radius:20px;padding:4px 12px 4px 4px;background:var(--surface);cursor:pointer}
.userchip .av{width:28px;height:28px;border-radius:50%;background:var(--teal);color:#fff;display:grid;place-items:center;font-size:12px;font-weight:700}
.userchip .nm{font-size:12.5px;line-height:1.15}
.userchip .nm small{display:block;color:var(--muted);font-size:11px}
.view{padding:22px 28px 48px;max-width:1640px;width:100%;margin:0 auto}

.syncchip{display:inline-flex;align-items:center;gap:7px;border:1px solid var(--line);background:var(--surface);border-radius:16px;padding:4px 11px;font-size:12px;cursor:pointer;color:var(--muted);white-space:nowrap}
.syncchip i{width:8px;height:8px;border-radius:50%;background:#9aa4b1;flex:none}
.syncchip.ok{color:var(--ok)}.syncchip.ok i{background:var(--ok)}
.syncchip.sync i,.syncchip.pend i{background:var(--teal);animation:pl 1s infinite}
.syncchip.perm{color:var(--warn);border-color:#f2d3a3;background:var(--warn-soft)}.syncchip.perm i{background:var(--warn)}
.syncchip.err{color:var(--err);border-color:#efc4c0;background:var(--err-soft)}.syncchip.err i{background:var(--err)}
@keyframes pl{50%{opacity:.25}}
.requests-actions{justify-content:flex-end}
.request-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,320px),1fr));gap:16px}
.request-card{min-width:0;overflow-wrap:anywhere}
.request-card>.cb{display:flex;flex-direction:column;gap:12px}
.request-applicant{font-size:16px;color:var(--navy);margin:0}
.request-section{font-size:13px;line-height:1.6}
.requests-pagination{justify-content:center}
/* ---------- Generic ---------- */
h1.h{font-size:21px;margin:0;color:var(--navy);font-weight:700}
.sub{color:var(--muted);font-size:13px;margin-top:2px}
.head{display:flex;align-items:flex-end;justify-content:space-between;gap:16px;margin-bottom:18px;flex-wrap:wrap}
.row{display:flex;gap:10px;align-items:center;flex-wrap:wrap}
.card{background:var(--surface);border:1px solid var(--line);border-radius:var(--r);box-shadow:var(--shadow)}
.card>.ch{flex-wrap:wrap;padding:12px 16px;border-bottom:1px solid var(--line-2);display:flex;align-items:center;gap:8px;font-weight:700;color:var(--navy);font-size:13.5px}
.card>.ch .sp{flex:1}
.card>.cb{padding:16px}
.btn{display:inline-flex;align-items:center;gap:7px;border:1px solid var(--line);background:var(--surface);padding:7px 13px;border-radius:var(--r-sm);cursor:pointer;font-size:13px;white-space:nowrap;color:var(--text)}
.btn:hover{border-color:var(--teal-line);background:var(--teal-soft)}
.btn svg.i{width:16px;height:16px}
.btn.pri{background:var(--teal);border-color:var(--teal);color:#fff}
.btn.pri:hover{background:var(--teal-2)}
.btn.navy{background:var(--navy);border-color:var(--navy);color:#fff}
.btn.navy:hover{background:var(--navy-3)}
.btn.dan{color:var(--err);border-color:#efc4c0}
.btn.dan:hover{background:var(--err-soft)}
.btn.ghost{border-color:transparent;background:transparent}
.btn.ghost:hover{background:var(--grey-soft)}
.btn.sm{padding:4px 9px;font-size:12px}
.btn:disabled{opacity:.5;cursor:not-allowed}
.ibtn{border:0;background:none;padding:5px;border-radius:6px;cursor:pointer;color:var(--muted);display:inline-grid;place-items:center}
.ibtn:hover{background:var(--grey-soft);color:var(--navy)}

.badge{display:inline-flex;align-items:center;gap:6px;font-size:12px;padding:2px 9px;border-radius:12px;white-space:nowrap;font-weight:600}
.badge::before{content:"";width:7px;height:7px;border-radius:50%;background:currentColor}
.b-pa{background:var(--warn-soft);color:var(--warn)}
.b-ai{background:var(--amber-soft);color:var(--amber)}
.b-aa{background:var(--violet-soft);color:var(--violet)}
.b-ag{background:var(--ok-soft);color:var(--ok)}
.b-ca{background:var(--grey-soft);color:#5d6673}
.b-gap{background:var(--teal-soft);color:var(--teal)}
.tag{white-space:nowrap;font-size:11px;padding:1px 7px;border-radius:4px;background:var(--grey-soft);color:var(--muted);font-weight:600}
.tag.aud{background:#e6eef9;color:#2a4f86}
.tag.reu{background:#f4e9f2;color:#7d3a72}
.tag.off{background:var(--err-soft);color:var(--err)}

/* fields */
.fg{display:grid;gap:14px 16px;grid-template-columns:repeat(2,minmax(0,1fr))}
.fg .full{grid-column:1/-1}
.f label,.lbl{display:block;font-size:11.5px;font-weight:700;color:var(--muted);margin-bottom:4px;letter-spacing:.02em}
.f label .req{color:var(--err)}
.in,select.in,textarea.in{width:100%;border:1px solid var(--line);border-radius:var(--r-sm);padding:7px 10px;background:var(--surface);min-height:36px;outline:none}
textarea.in{resize:vertical;min-height:70px}
.in:focus{border-color:var(--teal);box-shadow:0 0 0 3px rgba(42,112,144,.15)}
.in.bad{border-color:var(--err);box-shadow:0 0 0 3px rgba(179,38,30,.12)}
fieldset{border:0;margin:0;padding:0;min-width:0}
fieldset:disabled .in{background:var(--surface-2);color:var(--text);border-color:var(--line-2);-webkit-text-fill-color:var(--text);opacity:1}
fieldset:disabled select.in{appearance:none}
.in[readonly]{background:var(--surface-2)}
.hint{font-size:11.5px;color:var(--muted);margin-top:4px}
.hint.err{color:var(--err)} .hint.ok{color:var(--ok)}
.ig{display:flex;gap:6px}
.ig .in{flex:1}
.chk{display:inline-flex;align-items:center;gap:7px;cursor:pointer;font-size:13px;user-select:none}
.chk input{accent-color:var(--teal);width:16px;height:16px}

/* tables */
.tw{overflow-x:auto}
table.t{width:100%;border-collapse:collapse;font-size:13px}
table.t th{text-align:left;font-size:11px;letter-spacing:.06em;text-transform:uppercase;color:var(--muted);font-weight:700;padding:9px 12px;border-bottom:1px solid var(--line);background:var(--surface-2);white-space:nowrap}
table.t td{padding:9px 12px;border-bottom:1px solid var(--line-2);vertical-align:middle}
table.t tr.cl{cursor:pointer}
table.t tr.cl:hover td{background:#f4f8fb}
table.t td.num{font-variant-numeric:tabular-nums;white-space:nowrap}
table.t td.mut{color:var(--muted)}
table.t td.wrap{max-width:260px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.empty{padding:40px 16px;text-align:center;color:var(--muted)}
.empty b{display:block;color:var(--navy);font-size:15px;margin-bottom:4px}

/* chips/kpis */
.chips{display:flex;gap:8px;flex-wrap:wrap}
.chipb{border:1px solid var(--line);background:var(--surface);border-radius:20px;padding:5px 12px;font-size:12.5px;cursor:pointer;display:inline-flex;gap:7px;align-items:center}
.chipb b{font-variant-numeric:tabular-nums}
.chipb.on{background:var(--navy);color:#fff;border-color:var(--navy)}
.kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;margin-bottom:16px}
.kpi{background:var(--surface);border:1px solid var(--line);border-radius:var(--r);padding:14px 16px;box-shadow:var(--shadow)}
.kpi .l{font-size:11.5px;color:var(--muted);font-weight:700;letter-spacing:.03em}
.kpi .v{font-size:26px;font-weight:700;color:var(--navy);font-variant-numeric:tabular-nums;margin-top:2px}
.kpi .s{font-size:12px;color:var(--muted)}

/* alerts */
.al{display:flex;gap:10px;padding:11px 14px;border-radius:var(--r-sm);font-size:13px;border:1px solid}
.al svg.i{margin-top:1px}
.al.warn{background:var(--warn-soft);border-color:#f2d3a3;color:#6d4300}
.al.err{background:var(--err-soft);border-color:#efc4c0;color:#7c1a14}
.al.info{background:var(--teal-soft);border-color:var(--teal-line);color:#1d4b61}
.al.ok{background:var(--ok-soft);border-color:#b9dfc7;color:#1e5534}
.al b{display:block;margin-bottom:2px}
.notes-banner{white-space:pre-wrap}

/* pedido layout */
.pgrid{display:grid;grid-template-columns:minmax(500px,1.2fr) minmax(380px,1fr);gap:20px;align-items:start}
.pside .kv{grid-template-columns:130px 1fr}
.pcol{display:flex;flex-direction:column;gap:16px}
.pside{display:flex;flex-direction:column;gap:14px;position:sticky;top:88px}
.phead{display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:16px}
.phead .idn{font-size:21px;font-weight:700;color:var(--navy)}
.phead .ed{font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--teal);background:var(--teal-soft);padding:3px 8px;border-radius:4px}
.phead .sp{flex:1}
.meta{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;font-size:12.5px}
.meta .lbl{margin-bottom:2px}
.kv{display:grid;grid-template-columns:110px 1fr;gap:6px 10px;font-size:13px}
.kv dt{color:var(--muted);font-weight:700;font-size:11.5px;padding-top:1px}
.kv dd{margin:0;white-space:pre-wrap;word-break:break-word}
.mini{display:flex;flex-direction:column}
.mini a{display:block;padding:8px 0;border-bottom:1px solid var(--line-2);text-decoration:none;color:var(--text);font-size:12.5px;cursor:pointer}
.mini a:last-child{border-bottom:0}
.mini a:hover .mt{color:var(--teal)}
.mini .mt{font-weight:700;display:flex;gap:8px;align-items:center}
.mini .ms{color:var(--muted);font-size:12px;margin-top:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.hist{white-space:pre-wrap;font-size:12px;color:var(--muted);max-height:220px;overflow:auto;line-height:1.6}
.files a{display:flex;align-items:center;gap:8px;padding:7px 0;border-bottom:1px solid var(--line-2);font-size:12.5px;text-decoration:none;color:var(--text)}
.files a:last-child{border-bottom:0}
.files a span{flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.meter{height:8px;border-radius:4px;background:var(--grey-soft);overflow:hidden;margin-top:6px}
.meter i{display:block;height:100%;background:var(--teal)}
.meter.full i{background:var(--err)}

/* split lists (guiões) */
.split{display:grid;grid-template-columns:320px minmax(0,1fr);gap:18px;align-items:start}
.list{max-height:calc(100vh - 290px);overflow:auto}
.list .it{display:flex;align-items:center;gap:8px;padding:10px 14px;border-bottom:1px solid var(--line-2);cursor:pointer;font-size:13px}
.list .it:hover{background:#f4f8fb}
.list .it.on{background:var(--teal-soft);box-shadow:inset 3px 0 0 var(--teal)}
.list .it .x{flex:1;min-width:0}
.list .it .x small{display:block;color:var(--muted);font-size:11.5px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.gh{padding:8px 14px;font-size:11px;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);background:var(--surface-2);border-bottom:1px solid var(--line-2);font-weight:700}
.rules{font-size:13px}
.rules h4{margin:14px 0 4px;color:var(--navy);font-size:13px}
.rules h4:first-child{margin-top:0}
.rules p{margin:0 0 4px}

.split3{display:grid;grid-template-columns:300px minmax(0,1fr) 320px;gap:18px;align-items:start}
@media (max-width:1250px){.split3{grid-template-columns:300px minmax(0,1fr)}.split3>:last-child{grid-column:1/-1}}
/* pager */
.pager{display:flex;align-items:center;gap:8px;justify-content:space-between;padding:10px 14px;border-top:1px solid var(--line-2);font-size:12.5px;color:var(--muted)}

/* calendar */
.cal{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));border-left:1px solid var(--line-2);border-top:1px solid var(--line-2)}
.cal .dh{font-size:11px;text-transform:uppercase;letter-spacing:.08em;color:var(--muted);font-weight:700;padding:8px;border-right:1px solid var(--line-2);border-bottom:1px solid var(--line-2);background:var(--surface-2)}
.cal .d{min-height:112px;border-right:1px solid var(--line-2);border-bottom:1px solid var(--line-2);padding:6px;font-size:12px;background:var(--surface)}
.cal .d.o{background:var(--surface-2);color:var(--faint)}
.cal .d.td .dn{background:var(--teal);color:#fff}
.cal .dn{display:inline-grid;place-items:center;min-width:22px;height:22px;border-radius:11px;font-weight:700;font-size:12px;padding:0 4px}
.cal .ev{display:block;margin-top:3px;padding:3px 6px;border-radius:4px;background:#e6eef9;color:#23466f;font-size:11.5px;cursor:pointer;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;border-left:3px solid #2a4f86}
.cal .ev.reu{background:#f4e9f2;color:#6b2f61;border-left-color:#7d3a72}
.cal .ev:hover{filter:brightness(.96)}
.cal .rp{display:block;margin-top:3px;font-size:11px;font-weight:700;color:#7d3a72}

/* stats */
.sgrid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
.bars{display:flex;flex-direction:column;gap:9px}
.bar{display:grid;grid-template-columns:170px 1fr 48px;gap:10px;align-items:center;font-size:12.5px}
.bar .bl{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.bar .bt{height:14px;background:var(--line-2);border-radius:3px;overflow:hidden}
.bar .bt i{display:block;height:100%;background:var(--teal);border-radius:3px}
.bar .bv{text-align:right;font-variant-numeric:tabular-nums;font-weight:700;color:var(--navy)}
.cols{display:flex;align-items:flex-end;gap:6px;height:180px;padding-top:16px}
.cols .c{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:flex-end;height:100%;gap:4px;min-width:0}
.cols .c i{display:block;width:100%;max-width:38px;background:var(--teal);border-radius:3px 3px 0 0;min-height:2px}
.cols .c b{font-size:11px;color:var(--navy);font-variant-numeric:tabular-nums}
.cols .c span{font-size:10.5px;color:var(--muted);white-space:nowrap}

/* modal / toast / drawer */
.ov{position:fixed;inset:0;background:rgba(14,22,38,.45);display:grid;place-items:center;z-index:100;padding:20px;animation:fi .12s}
.md{background:var(--surface);border-radius:10px;width:min(560px,100%);max-height:calc(100vh - 40px);display:flex;flex-direction:column;box-shadow:0 20px 60px rgba(0,0,0,.25)}
.md.w{width:min(820px,100%)}
.md .mh{padding:14px 18px;border-bottom:1px solid var(--line-2);font-weight:700;color:var(--navy);display:flex;align-items:center}
.md .mh .sp{flex:1}
.md .mb{padding:18px;overflow:auto}
.md .mf{padding:12px 18px;border-top:1px solid var(--line-2);display:flex;gap:8px;justify-content:flex-end;flex-wrap:wrap}
.md .mf .sp{flex:1}
@keyframes fi{from{opacity:0}to{opacity:1}}
.toasts{position:fixed;right:20px;bottom:20px;display:flex;flex-direction:column;gap:8px;z-index:200;max-width:420px}
.toast{background:var(--navy);color:#fff;padding:11px 14px;border-radius:var(--r-sm);box-shadow:0 8px 24px rgba(0,0,0,.2);font-size:13px;display:flex;gap:10px;align-items:flex-start;animation:fi .15s}
.toast.err{background:#8f1f18}.toast.warn{background:#7a4a00}.toast.ok{background:#1f5c39}
.drawer{position:fixed;top:0;right:0;bottom:0;width:min(440px,100%);background:var(--surface);box-shadow:-10px 0 40px rgba(0,0,0,.15);z-index:90;display:flex;flex-direction:column;transform:translateX(105%);transition:transform .18s}
.drawer.on{transform:none}
.drawer .mh{padding:14px 18px;border-bottom:1px solid var(--line-2);font-weight:700;color:var(--navy);display:flex;align-items:center}
.drawer .mh .sp{flex:1}
.drawer textarea{flex:1;border:0;padding:18px;resize:none;outline:none;font-size:13.5px;line-height:1.6}
.drawer .ft{padding:10px 18px;font-size:11.5px;color:var(--muted);border-top:1px solid var(--line-2)}
.cnt{background:#e8833a;color:#fff;border-radius:10px;font-size:11px;padding:0 7px;font-weight:700;line-height:18px}
.cnt.imp{background:var(--err)}
.drawer .dbody{flex:1;overflow:auto;padding:16px 18px}
.drawer .sec{font-size:11px;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);font-weight:700;margin:14px 0 8px}
.drawer .sec:first-child{margin-top:0}
.alr{padding:10px 12px;border-radius:6px;background:#fffaf2;border:1px solid #f2d3a3;border-left:4px solid #e8a33a;margin-bottom:8px}
.alr.imp{border-left-color:var(--err);border-color:#efc4c0;background:var(--err-soft)}
.alr.fut,.alr.exp{background:var(--surface-2);border-color:var(--line);border-left-color:#b8c0cc}
.alr .tx{white-space:pre-wrap;font-size:13px;word-break:break-word}
.alr .mt{font-size:11.5px;color:var(--muted);margin-top:5px;display:flex;gap:6px;align-items:center;flex-wrap:wrap}
.alr .mt .sp{flex:1}
.alr .tg{font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--err)}
.dot{width:8px;height:8px;border-radius:50%;background:#e8833a;display:inline-block}

.mapimg{width:100%;border-radius:6px;border:1px solid var(--line);cursor:zoom-in;display:block}
.dropz{border:2px dashed var(--line);border-radius:var(--r);padding:28px;text-align:center;color:var(--muted)}
code.p{font-size:11.5px;background:var(--surface-2);border:1px solid var(--line-2);padding:2px 6px;border-radius:4px;word-break:break-all}
.hide{display:none!important}
.mt8{margin-top:8px}.mt12{margin-top:12px}.mt16{margin-top:16px}
.muted{color:var(--muted)}
.gap16{display:flex;flex-direction:column;gap:16px}


/* ---------- Remoções: calendário de escolha, horários, estados ---------- */
.b-livre{background:#eef6f0;color:#4f7d5f}
.b-ema{background:var(--violet-soft);color:var(--violet)}
.b-res{background:var(--amber-soft);color:var(--amber)}
.b-ag{background:#e6eef9;color:#2a4f86}
.b-rea{background:var(--ok-soft);color:var(--ok)}
.b-nr{background:var(--err-soft);color:var(--err)}
.b-can{background:var(--grey-soft);color:#5d6673}
.b-tol{background:#f4e9f2;color:#7d3a72}
.mcal{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:6px}
.mcal .dh{font-size:10.5px;text-transform:uppercase;letter-spacing:.08em;color:var(--muted);font-weight:700;text-align:center;padding:2px 0 4px}
.mcal button{position:relative;border:1px solid var(--line);background:var(--surface);border-radius:8px;min-height:58px;padding:6px 4px 5px;cursor:pointer;display:flex;flex-direction:column;align-items:center;justify-content:space-between;gap:2px;font-size:15px;font-weight:700;color:var(--navy)}
.mcal button small{font-size:10.5px;font-weight:600;color:var(--ok);white-space:nowrap}
.mcal button:hover:not(:disabled){border-color:var(--teal);background:var(--teal-soft)}
.mcal button:disabled{cursor:default;background:var(--surface-2);color:#b4bcc7;border-color:var(--line-2)}
.mcal button:disabled small{color:#b4bcc7}
.mcal button.low small{color:var(--warn)}
.mcal button.full small{color:var(--err)}
.mcal button.td{box-shadow:inset 0 -3px 0 var(--teal)}
.mcal button.sel{background:var(--navy);border-color:var(--navy);color:#fff}
.mcal button.sel small{color:#cfe3ee}
.mcal .blank{min-height:58px}
.mcal button .fx{position:absolute;top:3px;right:5px;font-size:9px;font-weight:700;color:#7d3a72}
.legend{display:flex;gap:14px;flex-wrap:wrap;font-size:11.5px;color:var(--muted);margin-top:10px}
.legend i{display:inline-block;width:9px;height:9px;border-radius:50%;margin-right:5px;vertical-align:-1px}
.slots{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}
.slot{border:1px solid var(--line);border-radius:8px;padding:12px;background:var(--surface);text-align:left;cursor:pointer;display:flex;flex-direction:column;gap:3px}
.slot b{font-size:15px;color:var(--navy);font-variant-numeric:tabular-nums}
.slot span{font-size:12px;color:var(--ok);font-weight:600}
.slot:hover:not(:disabled){border-color:var(--teal);background:var(--teal-soft)}
.slot:disabled{cursor:not-allowed;background:var(--surface-2)}
.slot:disabled b{color:#9aa4b1}.slot:disabled span{color:var(--muted);font-weight:400}
.slot.mine{border-color:var(--teal);background:var(--teal-soft);box-shadow:inset 3px 0 0 var(--teal)}
.selbar{display:flex;align-items:center;gap:12px;flex-wrap:wrap;padding:12px 16px;background:var(--teal-soft);border:1px solid var(--teal-line);border-radius:var(--r);margin-bottom:16px}
.selbar .big{font-size:16px;font-weight:700;color:var(--navy)}
.selbar .sp{flex:1}
.steps{display:flex;gap:6px;align-items:center;font-size:12.5px;color:var(--muted);margin-bottom:14px}
.steps b{display:inline-grid;place-items:center;width:20px;height:20px;border-radius:50%;background:var(--line);color:var(--muted);font-size:11px;margin-right:6px}
.steps .on{color:var(--navy);font-weight:700}.steps .on b{background:var(--teal);color:#fff}
.steps .done b{background:var(--ok);color:#fff}
.steps .ln{flex:0 0 28px;height:1px;background:var(--line)}
.shortcuts{display:flex;gap:6px;flex-wrap:wrap;margin-top:6px}
.shortcuts button{border:1px dashed var(--teal-line);background:var(--surface);color:var(--teal);border-radius:12px;padding:2px 10px;font-size:11.5px;cursor:pointer}
.shortcuts button:hover{background:var(--teal-soft)}
.agt td.h{font-weight:700;color:var(--navy);white-space:nowrap;font-variant-numeric:tabular-nums;width:120px}
.agt tr.vazio td{color:var(--faint)}
.price{display:grid;grid-template-columns:1fr auto auto;gap:4px 14px;font-size:13px;align-items:center}
.price .hd{font-size:11px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.05em}
.price .v{font-variant-numeric:tabular-nums;text-align:right;font-weight:600}
.pre{white-space:pre-wrap;font-size:13px;line-height:1.6}
.strip{display:grid;grid-template-columns:repeat(auto-fill,minmax(92px,1fr));gap:8px}
.strip button{border:1px solid var(--line);background:var(--surface);border-radius:8px;padding:8px;cursor:pointer;text-align:left}
.strip button:hover{border-color:var(--teal);background:var(--teal-soft)}
.strip button .d{font-size:11px;color:var(--muted);text-transform:capitalize}
.strip button .n{font-size:15px;font-weight:700;color:var(--navy)}
.strip button .f{font-size:11px;font-weight:700;color:var(--ok)}
.strip button .f.low{color:var(--warn)}.strip button .f.zero{color:var(--err)}
.cal .slt{display:flex;gap:2px;margin-top:4px}
.cal .slt i{flex:1;height:6px;border-radius:2px;background:#d7efe0}
.cal .slt i.o{background:#2a4f86}.cal .slt i.r{background:#e0b84a}.cal .slt i.t{background:#7d3a72}.cal .slt i.x{background:#e3e7ec}
.cal .d.clk{cursor:pointer}.cal .d.clk:hover{background:#f4f8fb}
.cal .cod{display:block;font-size:11px;color:#23466f;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-top:2px}
.cal .fer{display:block;font-size:11px;color:#7d3a72;font-weight:700;margin-top:4px}
.cnt-d{font-variant-numeric:tabular-nums;font-weight:700}
@media (max-width:860px){.slots{grid-template-columns:repeat(2,minmax(0,1fr))}.mcal button{min-height:46px;font-size:13px}.mcal button small{font-size:9.5px}.mcal{gap:3px}}

/* calendário de horários do novo pedido: dias úteis com os horários clicáveis */
.hcal{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:6px}
.hcal .dh{font-size:10.5px;text-transform:uppercase;letter-spacing:.08em;color:var(--muted);font-weight:700;text-align:center;padding:0 0 2px}
.hcal .dc{border:1px solid var(--line);border-radius:8px;padding:6px;min-height:78px;background:var(--surface);display:flex;flex-direction:column;gap:5px}
.hcal .dc.off{background:var(--surface-2);border-color:var(--line-2);color:#b4bcc7}
.hcal .dc.off .dn{color:#b4bcc7}
.hcal .dc.td{box-shadow:inset 0 -3px 0 var(--teal)}
.hcal .dn{display:flex;align-items:baseline;justify-content:space-between;gap:4px;font-weight:700;font-size:13px;color:var(--navy)}
.hcal .dn small{font-size:10px;font-weight:600;color:var(--ok);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.hcal .dc.off .dn small{color:#7d3a72;font-weight:600}
.hcal .dn small.full{color:var(--err)}
.hcal .hs{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:3px}
.hcal .hs button{border:1px solid #9fd3b2;background:#eef8f1;color:#1e6b3c;border-radius:4px;font-size:11px;font-weight:700;padding:4px 0;cursor:pointer;font-variant-numeric:tabular-nums;line-height:1.1}
.hcal .hs button:hover:not(:disabled){background:var(--ok);border-color:var(--ok);color:#fff}
.hcal .hs button:disabled{background:#eceff2;border-color:#e6e9ed;color:#b0b8c3;cursor:not-allowed;font-weight:500}
.hcal .hs button.mine{background:var(--teal);border-color:var(--teal);color:#fff;font-weight:700}
.hcal .hs button.cur{background:#fff;border:1px dashed var(--teal);color:var(--teal);font-weight:700}
.hcal .hs button.blk{grid-column:1/-1;padding:7px 0}
.hcal .hs button.exc{background:#fdf0dc;border:1px dashed #d9a441;color:#8a5a00}
.hcal .hs button.exc:hover:not(:disabled){background:#e8a33a;border-color:#e8a33a;color:#fff}
.hcal .dn small.excl{color:#a85f00}
.legend i{border:0}
.pcol.fix{position:sticky;top:88px;max-height:calc(100vh - 100px);overflow:auto;scrollbar-width:thin;padding-bottom:2px}
.pside.livre{position:static}
/* Novo pedido: página fixa, colunas com scroll próprio e barra oculta */
@media (min-width:1101px){
  .view:has(#nMain){padding-bottom:0}
  html:has(#nMain){overflow:hidden}
  .pgrid:has(>#nMain){align-items:stretch}
  .pgrid>#nMain,.pgrid>#nSide,.pgrid>#nPrecos{position:static!important;max-height:none!important;align-self:stretch!important;min-height:0;overflow-y:auto;overscroll-behavior:contain;scrollbar-width:none;padding:2px 3px 16px;margin:0 -3px}
  .pgrid>#nMain::-webkit-scrollbar,.pgrid>#nSide::-webkit-scrollbar,.pgrid>#nPrecos::-webkit-scrollbar{display:none}
  /* condições do serviço: o card ocupa a altura disponível e só o texto faz scroll (título sempre visível) */
  #nSide .ccond{flex:1 1 auto;min-height:220px;display:flex;flex-direction:column}
  #nSide .ccond>.cb{flex:1 1 auto;min-height:0;overflow-y:auto;scrollbar-width:none;overscroll-behavior:contain}
  #nSide .ccond>.cb::-webkit-scrollbar{display:none}
}
/* Novo pedido em ecrãs largos: terceira coluna com os preços, fixa */
.pprecos{display:none}
@media (min-width:1400px){
  .view:has(#nPrecos){max-width:2200px}
  .pgrid:has(>#nPrecos){grid-template-columns:minmax(520px,1.2fr) minmax(380px,1fr) minmax(290px,340px)}
  .pprecos{display:flex;flex-direction:column;gap:14px;position:sticky;top:88px;align-self:start;max-height:calc(100vh - 150px);overflow-y:auto;scrollbar-width:none;overscroll-behavior:contain}
  .pprecos::-webkit-scrollbar{display:none}
  #nSide .cprecos{display:none}
}
.nhead{position:sticky;top:56px;z-index:15;background:var(--bg);margin:-22px -28px 0;padding:12px 28px 10px}
.nhead .head{margin-bottom:0!important;align-items:center}
.nhead .head{margin-bottom:12px}

/* cabeçalhos de página fixos */
.view>.head,.view>.phead,.view>.fixo{position:sticky;top:56px;z-index:15;background:var(--bg);margin:-22px -28px 6px;padding:22px 28px 12px}
.view>.fixo .head{margin-bottom:14px}.view>.fixo .kpis{margin-bottom:0}
.pside{top:calc(var(--hh, 56px) + 6px)}

/* texto formatado e editor */
.rich{font-size:13px;line-height:1.6;word-break:break-word}
.rich p,.rich div{margin:0}
.rich h3{font-size:15px;color:var(--navy);margin:10px 0 4px}.rich h4{font-size:13.5px;color:var(--navy);margin:8px 0 2px}
.rich ul,.rich ol{margin:4px 0;padding-left:22px}
.rich blockquote{margin:6px 0;padding:6px 10px;border-left:3px solid var(--teal);background:var(--teal-soft);border-radius:0 4px 4px 0}
.rich img{max-width:100%;height:auto;border-radius:4px;vertical-align:middle}
.rich a{color:var(--teal);text-decoration:underline}
.rich hr{border:0;border-top:1px solid var(--line);margin:10px 0}
.rich table{border-collapse:collapse}.rich td,.rich th{border:1px solid var(--line);padding:3px 6px}
.rtbar{display:flex;flex-wrap:wrap;gap:3px;align-items:center;padding:6px;border:1px solid var(--line);border-bottom:0;border-radius:var(--r-sm) var(--r-sm) 0 0;background:var(--surface-2);position:sticky;top:-18px;z-index:2}
.rtb{border:1px solid transparent;background:none;min-width:28px;height:28px;border-radius:4px;cursor:pointer;font-size:13px;color:var(--text);display:inline-grid;place-items:center;padding:0 5px}
.rtb:hover{background:#fff;border-color:var(--line)}
.rtb svg.i{width:16px;height:16px}
.rtsel{height:28px;border:1px solid var(--line);border-radius:4px;background:#fff;font-size:12px;padding:0 4px}
.rtsep{width:1px;height:20px;background:var(--line);margin:0 4px}
.rtpal{display:inline-flex;align-items:center;gap:2px}.rtlab{font-weight:700;font-size:12px;margin-right:3px}
.rtc{width:16px;height:16px;border-radius:3px;border:1px solid rgba(0,0,0,.15);cursor:pointer;padding:0;font-size:10px;line-height:14px;color:var(--muted)}
.rtedit{min-height:300px;max-height:calc(100vh - 330px);overflow:auto;border:1px solid var(--line);border-radius:0 0 var(--r-sm) var(--r-sm);padding:12px 14px;outline:none;background:#fff}
.rtedit:focus{border-color:var(--teal);box-shadow:0 0 0 3px rgba(42,112,144,.12)}
.rtedit img.sel{outline:3px solid var(--teal)}
.rtimgbar{display:flex;gap:6px;align-items:center;font-size:12px;padding:6px;border:1px solid var(--line);border-bottom:0;background:var(--teal-soft)}

/* navegação por tabs no topo */
.app{display:block}
.top{padding:0 20px 0 24px;gap:10px}
.tbrand{font-weight:700;font-size:15px;color:var(--navy);white-space:nowrap;padding-right:18px;margin-right:4px;border-right:1px solid var(--line);line-height:24px;cursor:default}
.tabs{display:flex;align-items:stretch;height:100%;gap:2px;overflow-x:auto;scrollbar-width:none}
.tabs::-webkit-scrollbar{display:none}
.tabs button{display:flex;align-items:center;gap:7px;border:0;background:none;color:var(--muted);padding:0 14px;font-size:13.5px;cursor:pointer;white-space:nowrap;border-bottom:3px solid transparent;border-top:3px solid transparent;font-weight:600}
.tabs button:hover{color:var(--navy);background:var(--surface-2)}
.tabs button.on{color:var(--navy);border-bottom-color:var(--teal)}
.tabs button.on svg.i{color:var(--teal)}
.tabs button .n{font-size:11px;background:#e8833a;color:#fff;padding:0 7px;border-radius:10px;line-height:18px}
.tcfg{width:36px;height:36px}
.tcfg.on{background:var(--teal-soft);color:var(--teal)}
.view{max-width:1720px}

/* barra de topo escura (como o antigo menu lateral) */
.top{background:var(--navy);border-bottom:0;box-shadow:0 2px 8px rgba(22,36,61,.18);position:sticky}
.top>*{position:relative}
.tbrand{color:#fff;border-right:0;align-self:stretch;display:flex;align-items:center;margin-left:-24px;padding:0 24px;background:#0e1829;position:relative;overflow:hidden;font-size:15.5px;letter-spacing:.01em}
.tbrand::before{content:"";position:absolute;inset:0;opacity:.18;pointer-events:none;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='40' height='40' viewBox='0 0 40 40'%3E%3Cg fill='none' stroke='%2378b6d1' stroke-width='1.2'%3E%3Cpath d='M20 4c4 6 10 10 16 16-6 6-12 10-16 16-4-6-10-10-16-16 6-6 12-10 16-16z'/%3E%3Ccircle cx='20' cy='20' r='4'/%3E%3Cpath d='M0 0l6 6M40 0l-6 6M0 40l6-6M40 40l-6-6'/%3E%3C/g%3E%3C/svg%3E");background-size:40px 40px}
.tbrand{margin-right:0!important}
.tbrand+.tabs{margin-left:-10px}
.tbrand::after{content:"";position:absolute;right:0;top:0;bottom:0;width:3px;background:var(--teal)}
.tabs button{color:#cfd8e6}
.tabs button:hover{color:#fff;background:var(--navy-2)}
.tabs button.on{color:#fff;background:var(--navy-2);border-bottom-color:#4fb3d9}
.tabs button.on svg.i{color:#8fd0ea}
.top .syncchip{background:rgba(255,255,255,.07);border-color:rgba(255,255,255,.16);color:#cfd8e6}
.top .syncchip.ok{color:#9fe0b8}.top .syncchip.ok i{background:#5fd08a}
.top .syncchip.perm{background:var(--warn-soft);color:var(--warn);border-color:#f2d3a3}
.top .syncchip.err{background:var(--err-soft);color:var(--err);border-color:#efc4c0}
.top .btn.ghost{color:#cfd8e6}.top .btn.ghost:hover{background:var(--navy-2);color:#fff}
.top .userchip{background:rgba(255,255,255,.07);border-color:rgba(255,255,255,.16)}
.top .userchip .nm{color:#fff}.top .userchip .nm small{color:#8fbfd5}
.top .userchip .av{background:var(--teal-2)}
.top .ibtn{color:#cfd8e6}.top .ibtn:hover{background:var(--navy-2);color:#fff}
.tcfg.on{background:var(--teal);color:#fff}
@media (max-width:1100px){.tbrand{display:none}.top .btn#btnNotas{padding:6px 8px}}
@media (max-width:860px){.top{flex-wrap:wrap;height:auto;padding:6px 12px;row-gap:0}.tabs{order:10;width:100%;height:44px;flex:0 0 100%}.split{grid-template-columns:1fr!important}.userchip .nm{display:none}.userchip{padding:3px}.top .sp{display:none}.top>.syncchip{margin-left:auto}}
@media (max-width:1100px){.pcol.fix{position:static!important;max-height:none!important;overflow:visible}}
@media (max-width:860px){.nhead,.view>.head,.view>.phead,.view>.fixo{position:static;margin:0 0 16px;padding:0}}
@media (max-width:860px){.hcal{gap:3px}.hcal .dc{padding:3px;min-height:64px}.hcal .hs button{font-size:9.5px;padding:3px 0}.hcal .dn small{display:none}}
@media (max-width:1100px){.pgrid{grid-template-columns:minmax(0,1fr)}.pside{position:static}.sgrid{grid-template-columns:1fr}.meta{grid-template-columns:repeat(2,1fr)}}
@media (max-width:860px){
  .app{grid-template-columns:1fr}
  .side{position:static;height:auto}
  .nav{flex-direction:row;overflow-x:auto;padding:6px}
  .nav .navsp{display:none}
  .brand{height:auto;padding:12px 16px}
  .nav .g{display:none}
  .nav button{width:auto;white-space:nowrap}
  .side .foot,.brand .k{display:none}
  .split,.split3{grid-template-columns:1fr}
  .top .ttl,.userchip .nm small,.syncchip span{display:none}
  .top .btn{padding:6px 8px}
  .card>.ch .in{width:100%!important}
  .head .row{width:100%}
  .fg[style]{grid-template-columns:1fr!important}
  .cal .d{min-height:70px;padding:3px}.cal .ev{font-size:10px;padding:2px 3px}
  .fg{grid-template-columns:1fr}
  .top{padding:0 16px}.view{padding:16px}
  .bar{grid-template-columns:110px 1fr 40px}
}
@media print{
  .side,.top,.pside,.noprint,.toasts{display:none!important}
  .app{display:block}.view{padding:0}.pgrid{display:block}
  .card{box-shadow:none;break-inside:avoid}
  body{background:#fff}
}
/* barras de scroll ocultas em toda a ferramenta (o scroll continua a funcionar com a roda do rato, o touchpad e o teclado) */
*{scrollbar-width:none!important;-ms-overflow-style:none}
*::-webkit-scrollbar{display:none!important;width:0!important;height:0!important}

.settings-navigation{margin:8px 0 20px}
.settings-tabs{display:flex;flex-wrap:wrap;gap:10px}
.settings-tabs .btn{min-width:130px;justify-content:center;text-decoration:none}
.settings-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:20px;align-items:start;margin-bottom:24px}
.settings-grid>[hidden]{display:none!important}
.settings-grid>[data-settings-group="utilizadores"],.settings-grid>[data-settings-group="modelos"]{grid-column:1/-1}
.email-notification-form{padding:8px 0 16px}
.email-notification-form>#emailEditor{margin:18px 0}
.email-notification-form>.chk{margin:18px 0 12px}
.email-editor{display:flex;flex-direction:column;gap:16px;margin:16px 0}
.email-editor>.f{margin:0}
.email-formatting{margin:6px 0 10px}
.email-variable{margin:12px 0 6px}
.email-editor>iframe{margin-bottom:12px}
@media(max-width:900px){.settings-grid{grid-template-columns:1fr}.settings-tabs .btn{flex:1;min-width:130px}}
</style>
</head>
<body>
<form id="logoutForm" method="post" action="/logout" hidden><input type="hidden" name="_token" value=""></form>
<div class="app">
  <div class="main">
    <header class="top">
      <div class="tbrand" id="tBrand" title="">Remoções a Pedido</div>
      <nav class="tabs" id="nav"></nav>
      <div class="sp"></div>
      <button class="syncchip" id="syncChip"></button>
      <button class="btn ghost" id="btnNotas" title="Notas e alertas da equipa"><svg class="i"><use href="#i-note"/></svg>Notas/Alertas <span class="cnt hide" id="notasDot"></span></button>
      <div class="userchip" id="userChip" title="Mudar de utilizador"></div>
      <button class="ibtn tcfg" id="btnCfg" title="Dados e configuração"><svg class="i"><use href="#i-gear"/></svg></button>
    </header>
    <main class="view" id="view"></main>
  </div>
</div>

<div class="drawer" id="notasDrawer" aria-hidden="true">
  <div class="mh"><svg class="i"><use href="#i-note"/></svg>&nbsp; Notas / Alertas<span class="sp"></span><button class="ibtn" id="notasClose" aria-label="Fechar"><svg class="i"><use href="#i-x"/></svg></button></div>
  <div class="dbody" id="alList"></div>
  <div class="ft" style="display:flex;justify-content:flex-end"><button class="btn pri" id="alNovo"><svg class="i"><use href="#i-plus"/></svg>Novo alerta</button></div>
</div>
<div class="toasts" id="toasts"></div>

<svg width="0" height="0" style="position:absolute" aria-hidden="true">
  <symbol id="i-notepad" viewBox="0 0 24 24"><rect x="4" y="3" width="16" height="19" rx="2"/><path d="M8 1v4M16 1v4M8 10h.01M11 10h5M8 14h.01M11 14h5M8 18h.01M11 18h5"/></symbol>
  <symbol id="i-inbox" viewBox="0 0 24 24"><path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.5 5h13l3.5 7v6a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2v-6z"/></symbol>
  <symbol id="i-plus" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>
  <symbol id="i-search" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></symbol>
  <symbol id="i-cal" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></symbol>
  <symbol id="i-chart" viewBox="0 0 24 24"><path d="M3 3v18h18"/><path d="M8 17V11M13 17V7M18 17v-4"/></symbol>
  <symbol id="i-book" viewBox="0 0 24 24"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20V3H6.5A2.5 2.5 0 0 0 4 5.5z"/><path d="M4 19.5A2.5 2.5 0 0 0 6.5 22H20v-5"/></symbol>
  <symbol id="i-users" viewBox="0 0 24 24"><circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0"/><path d="M16 4a4 4 0 0 1 0 8M22 21a7 7 0 0 0-5-6.7"/></symbol>
  <symbol id="i-ban" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m5.6 5.6 12.8 12.8"/></symbol>
  <symbol id="i-map" viewBox="0 0 24 24"><path d="M9 4 3 6v14l6-2 6 2 6-2V4l-6 2z"/><path d="M9 4v14M15 6v14"/></symbol>
  <symbol id="i-link" viewBox="0 0 24 24"><path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7"/><path d="M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7"/></symbol>
  <symbol id="i-gear" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/></symbol>
  <symbol id="i-edit" viewBox="0 0 24 24"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></symbol>
  <symbol id="i-save" viewBox="0 0 24 24"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><path d="M17 21v-8H7v8M7 3v5h8"/></symbol>
  <symbol id="i-x" viewBox="0 0 24 24"><path d="M18 6 6 18M6 6l12 12"/></symbol>
  <symbol id="i-mail" viewBox="0 0 24 24"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 6-10 7L2 6"/></symbol>
  <symbol id="i-clip" viewBox="0 0 24 24"><path d="m21.4 11.1-9.2 9.2a6 6 0 0 1-8.5-8.5l9.2-9.2a4 4 0 0 1 5.7 5.7l-9.2 9.2a2 2 0 0 1-2.8-2.8l8.5-8.5"/></symbol>
  <symbol id="i-file" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/></symbol>
  <symbol id="i-trash" viewBox="0 0 24 24"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/></symbol>
  <symbol id="i-down" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5M12 15V3"/></symbol>
  <symbol id="i-up" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m17 8-5-5-5 5M12 3v12"/></symbol>
  <symbol id="i-print" viewBox="0 0 24 24"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></symbol>
  <symbol id="i-info" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 16v-4M12 8h.01"/></symbol>
  <symbol id="i-alert" viewBox="0 0 24 24"><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><path d="M12 9v4M12 17h.01"/></symbol>
  <symbol id="i-hist" viewBox="0 0 24 24"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5M12 7v5l3 2"/></symbol>
  <symbol id="i-left" viewBox="0 0 24 24"><path d="m15 18-6-6 6-6"/></symbol>
  <symbol id="i-right" viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></symbol>
  <symbol id="i-user" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></symbol>
  <symbol id="i-note" viewBox="0 0 24 24"><path d="M15.5 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V8.5z"/><path d="M15 3v6h6M7 13h10M7 17h6"/></symbol>
  <symbol id="i-copy" viewBox="0 0 24 24"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></symbol>
  <symbol id="i-ext" viewBox="0 0 24 24"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6M15 3h6v6M10 14 21 3"/></symbol>
  <symbol id="i-home" viewBox="0 0 24 24"><path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/></symbol>
  <symbol id="i-lock" viewBox="0 0 24 24"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></symbol>
  <symbol id="i-pdf" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h2a1.5 1.5 0 0 1 0 3H8v-5M8 16v2M14 13v5M14 13h2.5M14 15.5h2"/></symbol>
  <symbol id="i-db" viewBox="0 0 24 24"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14c0 1.7 4 3 9 3s9-1.3 9-3V5M3 12c0 1.7 4 3 9 3s9-1.3 9-3"/></symbol>
  <symbol id="i-dup" viewBox="0 0 24 24"><rect x="8" y="8" width="13" height="13" rx="2"/><path d="M16 8V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h3"/></symbol>
  <symbol id="i-cloud" viewBox="0 0 24 24"><path d="M17.5 19H9a7 7 0 1 1 6.7-9h1.8a4.5 4.5 0 1 1 0 9z"/></symbol>
  <symbol id="i-truck" viewBox="0 0 24 24"><path d="M1 4h14v12H1zM15 9h4l4 4v3h-8"/><circle cx="5.5" cy="18.5" r="2"/><circle cx="18.5" cy="18.5" r="2"/></symbol>
  <symbol id="i-check" viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></symbol>
  <symbol id="i-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></symbol>
  <symbol id="i-euro" viewBox="0 0 24 24"><path d="M18 7a7 7 0 1 0 0 10M4 10h10M4 14h10"/></symbol>
  <symbol id="i-repeat" viewBox="0 0 24 24"><path d="m17 1 4 4-4 4"/><path d="M3 11V9a4 4 0 0 1 4-4h14M7 23l-4-4 4-4"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/></symbol>
</svg>
<script>
/* Leitor de ficheiros Access (.accdb/.mdb): mdb-reader 3.2.0 (MIT, Copyright (c) 2020 Andi Pätzold),
   com o polyfill "buffer" (MIT, Feross Aboukhadijeh), base64-js e ieee754 (MIT). Encriptação removida. */
(function(){
var __defs={},__cache={};
function define(name,deps,factory){__defs[name]={deps:deps,factory:factory};}
function __req(name){if(__cache[name])return __cache[name].exports;var d=__defs[name];if(!d)throw new Error("módulo em falta: "+name);var module={exports:{}};__cache[name]=module;var args=d.deps.map(function(x){return x==="require"?__req:x==="exports"?module.exports:x==="module"?module:__req(x);});var r=d.factory.apply(null,args);if(r!==undefined)module.exports=r;return module.exports;}
define("base64-js",["require","exports","module"],function(require,exports,module){
'use strict'

exports.byteLength = byteLength
exports.toByteArray = toByteArray
exports.fromByteArray = fromByteArray

var lookup = []
var revLookup = []
var Arr = typeof Uint8Array !== 'undefined' ? Uint8Array : Array

var code = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789+/'
for (var i = 0, len = code.length; i < len; ++i) {
  lookup[i] = code[i]
  revLookup[code.charCodeAt(i)] = i
}

// Support decoding URL-safe base64 strings, as Node.js does.
// See: https://en.wikipedia.org/wiki/Base64#URL_applications
revLookup['-'.charCodeAt(0)] = 62
revLookup['_'.charCodeAt(0)] = 63

function getLens (b64) {
  var len = b64.length

  if (len % 4 > 0) {
    throw new Error('Invalid string. Length must be a multiple of 4')
  }

  // Trim off extra bytes after placeholder bytes are found
  // See: https://github.com/beatgammit/base64-js/issues/42
  var validLen = b64.indexOf('=')
  if (validLen === -1) validLen = len

  var placeHoldersLen = validLen === len
    ? 0
    : 4 - (validLen % 4)

  return [validLen, placeHoldersLen]
}

// base64 is 4/3 + up to two characters of the original data
function byteLength (b64) {
  var lens = getLens(b64)
  var validLen = lens[0]
  var placeHoldersLen = lens[1]
  return ((validLen + placeHoldersLen) * 3 / 4) - placeHoldersLen
}

function _byteLength (b64, validLen, placeHoldersLen) {
  return ((validLen + placeHoldersLen) * 3 / 4) - placeHoldersLen
}

function toByteArray (b64) {
  var tmp
  var lens = getLens(b64)
  var validLen = lens[0]
  var placeHoldersLen = lens[1]

  var arr = new Arr(_byteLength(b64, validLen, placeHoldersLen))

  var curByte = 0

  // if there are placeholders, only get up to the last complete 4 chars
  var len = placeHoldersLen > 0
    ? validLen - 4
    : validLen

  var i
  for (i = 0; i < len; i += 4) {
    tmp =
      (revLookup[b64.charCodeAt(i)] << 18) |
      (revLookup[b64.charCodeAt(i + 1)] << 12) |
      (revLookup[b64.charCodeAt(i + 2)] << 6) |
      revLookup[b64.charCodeAt(i + 3)]
    arr[curByte++] = (tmp >> 16) & 0xFF
    arr[curByte++] = (tmp >> 8) & 0xFF
    arr[curByte++] = tmp & 0xFF
  }

  if (placeHoldersLen === 2) {
    tmp =
      (revLookup[b64.charCodeAt(i)] << 2) |
      (revLookup[b64.charCodeAt(i + 1)] >> 4)
    arr[curByte++] = tmp & 0xFF
  }

  if (placeHoldersLen === 1) {
    tmp =
      (revLookup[b64.charCodeAt(i)] << 10) |
      (revLookup[b64.charCodeAt(i + 1)] << 4) |
      (revLookup[b64.charCodeAt(i + 2)] >> 2)
    arr[curByte++] = (tmp >> 8) & 0xFF
    arr[curByte++] = tmp & 0xFF
  }

  return arr
}

function tripletToBase64 (num) {
  return lookup[num >> 18 & 0x3F] +
    lookup[num >> 12 & 0x3F] +
    lookup[num >> 6 & 0x3F] +
    lookup[num & 0x3F]
}

function encodeChunk (uint8, start, end) {
  var tmp
  var output = []
  for (var i = start; i < end; i += 3) {
    tmp =
      ((uint8[i] << 16) & 0xFF0000) +
      ((uint8[i + 1] << 8) & 0xFF00) +
      (uint8[i + 2] & 0xFF)
    output.push(tripletToBase64(tmp))
  }
  return output.join('')
}

function fromByteArray (uint8) {
  var tmp
  var len = uint8.length
  var extraBytes = len % 3 // if we have 1 byte left, pad 2 bytes
  var parts = []
  var maxChunkLength = 16383 // must be multiple of 3

  // go through the array every three bytes, we'll deal with trailing stuff later
  for (var i = 0, len2 = len - extraBytes; i < len2; i += maxChunkLength) {
    parts.push(encodeChunk(uint8, i, (i + maxChunkLength) > len2 ? len2 : (i + maxChunkLength)))
  }

  // pad the end with zeros, but make sure to not forget the extra bytes
  if (extraBytes === 1) {
    tmp = uint8[len - 1]
    parts.push(
      lookup[tmp >> 2] +
      lookup[(tmp << 4) & 0x3F] +
      '=='
    )
  } else if (extraBytes === 2) {
    tmp = (uint8[len - 2] << 8) + uint8[len - 1]
    parts.push(
      lookup[tmp >> 10] +
      lookup[(tmp >> 4) & 0x3F] +
      lookup[(tmp << 2) & 0x3F] +
      '='
    )
  }

  return parts.join('')
}

});
define("ieee754",["require","exports","module"],function(require,exports,module){
/*! ieee754. BSD-3-Clause License. Feross Aboukhadijeh <https://feross.org/opensource> */
exports.read = function (buffer, offset, isLE, mLen, nBytes) {
  let e, m
  const eLen = (nBytes * 8) - mLen - 1
  const eMax = (1 << eLen) - 1
  const eBias = eMax >> 1
  let nBits = -7
  let i = isLE ? (nBytes - 1) : 0
  const d = isLE ? -1 : 1
  let s = buffer[offset + i]

  i += d

  e = s & ((1 << (-nBits)) - 1)
  s >>= (-nBits)
  nBits += eLen
  while (nBits > 0) {
    e = (e * 256) + buffer[offset + i]
    i += d
    nBits -= 8
  }

  m = e & ((1 << (-nBits)) - 1)
  e >>= (-nBits)
  nBits += mLen
  while (nBits > 0) {
    m = (m * 256) + buffer[offset + i]
    i += d
    nBits -= 8
  }

  if (e === 0) {
    e = 1 - eBias
  } else if (e === eMax) {
    return m ? NaN : ((s ? -1 : 1) * Infinity)
  } else {
    m = m + Math.pow(2, mLen)
    e = e - eBias
  }
  return (s ? -1 : 1) * m * Math.pow(2, e - mLen)
}

exports.write = function (buffer, value, offset, isLE, mLen, nBytes) {
  let e, m, c
  let eLen = (nBytes * 8) - mLen - 1
  const eMax = (1 << eLen) - 1
  const eBias = eMax >> 1
  const rt = (mLen === 23 ? Math.pow(2, -24) - Math.pow(2, -77) : 0)
  let i = isLE ? 0 : (nBytes - 1)
  const d = isLE ? 1 : -1
  const s = value < 0 || (value === 0 && 1 / value < 0) ? 1 : 0

  value = Math.abs(value)

  if (isNaN(value) || value === Infinity) {
    m = isNaN(value) ? 1 : 0
    e = eMax
  } else {
    e = Math.floor(Math.log(value) / Math.LN2)
    if (value * (c = Math.pow(2, -e)) < 1) {
      e--
      c *= 2
    }
    if (e + eBias >= 1) {
      value += rt / c
    } else {
      value += rt * Math.pow(2, 1 - eBias)
    }
    if (value * c >= 2) {
      e++
      c /= 2
    }

    if (e + eBias >= eMax) {
      m = 0
      e = eMax
    } else if (e + eBias >= 1) {
      m = ((value * c) - 1) * Math.pow(2, mLen)
      e = e + eBias
    } else {
      m = value * Math.pow(2, eBias - 1) * Math.pow(2, mLen)
      e = 0
    }
  }

  while (mLen >= 8) {
    buffer[offset + i] = m & 0xff
    i += d
    m /= 256
    mLen -= 8
  }

  e = (e << mLen) | m
  eLen += mLen
  while (eLen > 0) {
    buffer[offset + i] = e & 0xff
    i += d
    e /= 256
    eLen -= 8
  }

  buffer[offset + i - d] |= s * 128
}

});
define("buffer",["require","exports","module"],function(require,exports,module){
/*!
 * The buffer module from node.js, for the browser.
 *
 * @author   Feross Aboukhadijeh <https://feross.org>
 * @license  MIT
 */
/* eslint-disable no-proto */

'use strict'

const base64 = require('base64-js')
const ieee754 = require('ieee754')
const customInspectSymbol =
  (typeof Symbol === 'function' && typeof Symbol['for'] === 'function') // eslint-disable-line dot-notation
    ? Symbol['for']('nodejs.util.inspect.custom') // eslint-disable-line dot-notation
    : null

exports.Buffer = Buffer
exports.SlowBuffer = SlowBuffer
exports.INSPECT_MAX_BYTES = 50

const K_MAX_LENGTH = 0x7fffffff
exports.kMaxLength = K_MAX_LENGTH

/**
 * Not used internally, but exported to maintain api compatability
 * Uses 32-bit implementation value from Node defined in String:kMaxLength
 *
 * @see https://github.com/nodejs/node/blob/main/deps/v8/include/v8-primitive.h#L126
 * @see https://github.com/nodejs/node/blob/main/src/node_buffer.cc#L1298
 * @see https://github.com/nodejs/node/blob/main/lib/buffer.js#L142
 */
const K_STRING_MAX_LENGTH = (1 << 28) - 16
exports.kStringMaxLength = K_STRING_MAX_LENGTH

exports.constants = {
  MAX_LENGTH: K_MAX_LENGTH,
  MAX_STRING_LENGTH: K_STRING_MAX_LENGTH
}

exports.Blob = typeof Blob !== 'undefined' ? Blob : undefined
exports.File = typeof File !== 'undefined' ? File : undefined
exports.atob = typeof atob !== 'undefined' ? atob : undefined
exports.btoa = typeof btoa !== 'undefined' ? btoa : undefined

/**
 * If `Buffer.TYPED_ARRAY_SUPPORT`:
 *   === true    Use Uint8Array implementation (fastest)
 *   === false   Print warning and recommend using `buffer` v4.x which has an Object
 *               implementation (most compatible, even IE6)
 *
 * Browsers that support typed arrays are IE 10+, Firefox 4+, Chrome 7+, Safari 5.1+,
 * Opera 11.6+, iOS 4.2+.
 *
 * We report that the browser does not support typed arrays if the are not subclassable
 * using __proto__. Firefox 4-29 lacks support for adding new properties to `Uint8Array`
 * (See: https://bugzilla.mozilla.org/show_bug.cgi?id=695438). IE 10 lacks support
 * for __proto__ and has a buggy typed array implementation.
 */
Buffer.TYPED_ARRAY_SUPPORT = typedArraySupport()

if (!Buffer.TYPED_ARRAY_SUPPORT && typeof console !== 'undefined' &&
    typeof console.error === 'function') {
  console.error(
    'This browser lacks typed array (Uint8Array) support which is required by ' +
    '`buffer` v5.x. Use `buffer` v4.x if you require old browser support.'
  )
}

function typedArraySupport () {
  // Can typed array instances be augmented?
  try {
    const arr = new Uint8Array(1)
    const proto = { foo: function () { return 42 } }
    Object.setPrototypeOf(proto, Uint8Array.prototype)
    Object.setPrototypeOf(arr, proto)
    return arr.foo() === 42
  } catch (e) {
    return false
  }
}

Object.defineProperty(Buffer.prototype, 'parent', {
  enumerable: true,
  get: function () {
    if (!Buffer.isBuffer(this)) return undefined
    return this.buffer
  }
})

Object.defineProperty(Buffer.prototype, 'offset', {
  enumerable: true,
  get: function () {
    if (!Buffer.isBuffer(this)) return undefined
    return this.byteOffset
  }
})

function createBuffer (length) {
  if (length > K_MAX_LENGTH) {
    throw new RangeError('The value "' + length + '" is invalid for option "size"')
  }
  // Return an augmented `Uint8Array` instance
  const buf = new Uint8Array(length)
  Object.setPrototypeOf(buf, Buffer.prototype)
  return buf
}

/**
 * The Buffer constructor returns instances of `Uint8Array` that have their
 * prototype changed to `Buffer.prototype`. Furthermore, `Buffer` is a subclass of
 * `Uint8Array`, so the returned instances will have all the node `Buffer` methods
 * and the `Uint8Array` methods. Square bracket notation works as expected -- it
 * returns a single octet.
 *
 * The `Uint8Array` prototype remains unmodified.
 */

function Buffer (arg, encodingOrOffset, length) {
  // Common case.
  if (typeof arg === 'number') {
    if (typeof encodingOrOffset === 'string') {
      throw new TypeError(
        'The "string" argument must be of type string. Received type number'
      )
    }
    return allocUnsafe(arg)
  }
  return from(arg, encodingOrOffset, length)
}

Buffer.poolSize = 8192 // not used by this implementation

function from (value, encodingOrOffset, length) {
  if (typeof value === 'string') {
    return fromString(value, encodingOrOffset)
  }

  if (ArrayBuffer.isView(value)) {
    return fromArrayView(value)
  }

  if (value == null) {
    throw new TypeError(
      'The first argument must be one of type string, Buffer, ArrayBuffer, Array, ' +
      'or Array-like Object. Received type ' + (typeof value)
    )
  }

  if (isInstance(value, ArrayBuffer) ||
      (value && isInstance(value.buffer, ArrayBuffer))) {
    return fromArrayBuffer(value, encodingOrOffset, length)
  }

  if (typeof SharedArrayBuffer !== 'undefined' &&
      (isInstance(value, SharedArrayBuffer) ||
      (value && isInstance(value.buffer, SharedArrayBuffer)))) {
    return fromArrayBuffer(value, encodingOrOffset, length)
  }

  if (typeof value === 'number') {
    throw new TypeError(
      'The "value" argument must not be of type number. Received type number'
    )
  }

  const valueOf = value.valueOf && value.valueOf()
  if (valueOf != null && valueOf !== value) {
    return Buffer.from(valueOf, encodingOrOffset, length)
  }

  const b = fromObject(value)
  if (b) return b

  if (typeof Symbol !== 'undefined' && Symbol.toPrimitive != null &&
      typeof value[Symbol.toPrimitive] === 'function') {
    return Buffer.from(value[Symbol.toPrimitive]('string'), encodingOrOffset, length)
  }

  throw new TypeError(
    'The first argument must be one of type string, Buffer, ArrayBuffer, Array, ' +
    'or Array-like Object. Received type ' + (typeof value)
  )
}

/**
 * Functionally equivalent to Buffer(arg, encoding) but throws a TypeError
 * if value is a number.
 * Buffer.from(str[, encoding])
 * Buffer.from(array)
 * Buffer.from(buffer)
 * Buffer.from(arrayBuffer[, byteOffset[, length]])
 **/
Buffer.from = function (value, encodingOrOffset, length) {
  return from(value, encodingOrOffset, length)
}

// Note: Change prototype *after* Buffer.from is defined to workaround Chrome bug:
// https://github.com/feross/buffer/pull/148
Object.setPrototypeOf(Buffer.prototype, Uint8Array.prototype)
Object.setPrototypeOf(Buffer, Uint8Array)

function assertSize (size) {
  if (typeof size !== 'number') {
    throw new TypeError('"size" argument must be of type number')
  } else if (size < 0) {
    throw new RangeError('The value "' + size + '" is invalid for option "size"')
  }
}

function alloc (size, fill, encoding) {
  assertSize(size)
  if (size <= 0) {
    return createBuffer(size)
  }
  if (fill !== undefined) {
    // Only pay attention to encoding if it's a string. This
    // prevents accidentally sending in a number that would
    // be interpreted as a start offset.
    return typeof encoding === 'string'
      ? createBuffer(size).fill(fill, encoding)
      : createBuffer(size).fill(fill)
  }
  return createBuffer(size)
}

/**
 * Creates a new filled Buffer instance.
 * alloc(size[, fill[, encoding]])
 **/
Buffer.alloc = function (size, fill, encoding) {
  return alloc(size, fill, encoding)
}

function allocUnsafe (size) {
  assertSize(size)
  return createBuffer(size < 0 ? 0 : checked(size) | 0)
}

/**
 * Equivalent to Buffer(num), by default creates a non-zero-filled Buffer instance.
 * */
Buffer.allocUnsafe = function (size) {
  return allocUnsafe(size)
}
/**
 * Equivalent to SlowBuffer(num), by default creates a non-zero-filled Buffer instance.
 */
Buffer.allocUnsafeSlow = function (size) {
  return allocUnsafe(size)
}

function fromString (string, encoding) {
  if (typeof encoding !== 'string' || encoding === '') {
    encoding = 'utf8'
  }

  if (!Buffer.isEncoding(encoding)) {
    throw new TypeError('Unknown encoding: ' + encoding)
  }

  const length = byteLength(string, encoding) | 0
  let buf = createBuffer(length)

  const actual = buf.write(string, encoding)

  if (actual !== length) {
    // Writing a hex string, for example, that contains invalid characters will
    // cause everything after the first invalid character to be ignored. (e.g.
    // 'abxxcd' will be treated as 'ab')
    buf = buf.slice(0, actual)
  }

  return buf
}

function fromArrayLike (array) {
  const length = array.length < 0 ? 0 : checked(array.length) | 0
  const buf = createBuffer(length)
  for (let i = 0; i < length; i += 1) {
    buf[i] = array[i] & 255
  }
  return buf
}

function fromArrayView (arrayView) {
  if (isInstance(arrayView, Uint8Array)) {
    const copy = new Uint8Array(arrayView)
    return fromArrayBuffer(copy.buffer, copy.byteOffset, copy.byteLength)
  }
  return fromArrayLike(arrayView)
}

function fromArrayBuffer (array, byteOffset, length) {
  if (byteOffset < 0 || array.byteLength < byteOffset) {
    throw new RangeError('"offset" is outside of buffer bounds')
  }

  if (array.byteLength < byteOffset + (length || 0)) {
    throw new RangeError('"length" is outside of buffer bounds')
  }

  let buf
  if (byteOffset === undefined && length === undefined) {
    buf = new Uint8Array(array)
  } else if (length === undefined) {
    buf = new Uint8Array(array, byteOffset)
  } else {
    buf = new Uint8Array(array, byteOffset, length)
  }

  // Return an augmented `Uint8Array` instance
  Object.setPrototypeOf(buf, Buffer.prototype)

  return buf
}

function fromObject (obj) {
  if (Buffer.isBuffer(obj)) {
    // Note: Probably not necessary anymore.
    const len = checked(obj.length) | 0
    const buf = createBuffer(len)

    if (buf.length === 0) {
      return buf
    }

    obj.copy(buf, 0, 0, len)
    return buf
  }

  if (obj.length !== undefined) {
    if (typeof obj.length !== 'number' || numberIsNaN(obj.length)) {
      return createBuffer(0)
    }
    return fromArrayLike(obj)
  }

  if (obj.type === 'Buffer' && Array.isArray(obj.data)) {
    return fromArrayLike(obj.data)
  }
}

function checked (length) {
  // Note: cannot use `length < K_MAX_LENGTH` here because that fails when
  // length is NaN (which is otherwise coerced to zero.)
  if (length >= K_MAX_LENGTH) {
    throw new RangeError('Attempt to allocate Buffer larger than maximum ' +
                         'size: 0x' + K_MAX_LENGTH.toString(16) + ' bytes')
  }
  return length | 0
}

function SlowBuffer (length) {
  if (+length != length) { // eslint-disable-line eqeqeq
    length = 0
  }
  return Buffer.alloc(+length)
}

Buffer.isBuffer = function isBuffer (b) {
  return b != null && b._isBuffer === true &&
    b !== Buffer.prototype // so Buffer.isBuffer(Buffer.prototype) will be false
}

Buffer.compare = function compare (a, b) {
  if (!isInstance(a, Uint8Array) || !isInstance(b, Uint8Array)) {
    throw new TypeError(
      'The "buf1", "buf2" arguments must be one of type Buffer or Uint8Array'
    )
  }

  if (a === b) return 0

  let x = a.length
  let y = b.length

  for (let i = 0, len = Math.min(x, y); i < len; ++i) {
    if (a[i] !== b[i]) {
      x = a[i]
      y = b[i]
      break
    }
  }

  if (x < y) return -1
  if (y < x) return 1
  return 0
}

Buffer.isEncoding = function isEncoding (encoding) {
  switch (String(encoding).toLowerCase()) {
    case 'hex':
    case 'utf8':
    case 'utf-8':
    case 'ascii':
    case 'latin1':
    case 'binary':
    case 'base64':
    case 'ucs2':
    case 'ucs-2':
    case 'utf16le':
    case 'utf-16le':
      return true
    default:
      return false
  }
}

Buffer.concat = function concat (list, length) {
  if (!Array.isArray(list)) {
    throw new TypeError('"list" argument must be an Array of Buffers')
  }

  if (list.length === 0) {
    return Buffer.alloc(0)
  }

  let i
  if (length === undefined) {
    length = 0
    for (i = 0; i < list.length; ++i) {
      length += list[i].length
    }
  }

  const buffer = Buffer.allocUnsafe(length)
  let pos = 0
  for (i = 0; i < list.length; ++i) {
    const buf = list[i]
    if (!isInstance(buf, Uint8Array)) {
      throw new TypeError('"list" argument must be an Array of Buffers')
    }
    if (pos + buf.length > buffer.length) {
      buffer.set(buf.subarray(0, buffer.length - pos), pos)
      break
    }
    buffer.set(buf, pos)
    pos += buf.length
  }
  return buffer
}

function byteLength (string, encoding) {
  if (ArrayBuffer.isView(string) || isInstance(string, ArrayBuffer)) {
    return string.byteLength
  }
  if (typeof SharedArrayBuffer !== 'undefined' &&
      isInstance(string, SharedArrayBuffer)) {
    return string.byteLength
  }
  if (typeof string !== 'string') {
    throw new TypeError(
      'The "string" argument must be one of type string, Buffer, or ArrayBuffer. ' +
      'Received type ' + typeof string
    )
  }

  const len = string.length
  const mustMatch = (arguments.length > 2 && arguments[2] === true)
  if (!mustMatch && len === 0) return 0

  // Use a for loop to avoid recursion
  let loweredCase = false
  for (;;) {
    switch (encoding) {
      case 'ascii':
      case 'latin1':
      case 'binary':
        return len
      case 'utf8':
      case 'utf-8':
        return utf8ToBytes(string).length
      case 'ucs2':
      case 'ucs-2':
      case 'utf16le':
      case 'utf-16le':
        return len * 2
      case 'hex':
        return len >>> 1
      case 'base64':
        return base64ToBytes(string).length
      default:
        if (loweredCase) {
          return mustMatch ? -1 : utf8ToBytes(string).length // assume utf8
        }
        encoding = ('' + encoding).toLowerCase()
        loweredCase = true
    }
  }
}
Buffer.byteLength = byteLength

function slowToString (encoding, start, end) {
  let loweredCase = false

  // No need to verify that "this.length <= MAX_UINT32" since it's a read-only
  // property of a typed array.

  // This behaves neither like String nor Uint8Array in that we set start/end
  // to their upper/lower bounds if the value passed is out of range.
  // undefined is handled specially as per ECMA-262 6th Edition,
  // Section 13.3.3.7 Runtime Semantics: KeyedBindingInitialization.
  if (start === undefined || start < 0) {
    start = 0
  }
  // Return early if start > this.length. Done here to prevent potential uint32
  // coercion fail below.
  if (start > this.length) {
    return ''
  }

  if (end === undefined || end > this.length) {
    end = this.length
  }

  if (end <= 0) {
    return ''
  }

  // Force coercion to uint32. This will also coerce falsey/NaN values to 0.
  end >>>= 0
  start >>>= 0

  if (end <= start) {
    return ''
  }

  if (!encoding) encoding = 'utf8'

  while (true) {
    switch (encoding) {
      case 'hex':
        return hexSlice(this, start, end)

      case 'utf8':
      case 'utf-8':
        return utf8Slice(this, start, end)

      case 'ascii':
        return asciiSlice(this, start, end)

      case 'latin1':
      case 'binary':
        return latin1Slice(this, start, end)

      case 'base64':
        return base64Slice(this, start, end)

      case 'ucs2':
      case 'ucs-2':
      case 'utf16le':
      case 'utf-16le':
        return utf16leSlice(this, start, end)

      default:
        if (loweredCase) throw new TypeError('Unknown encoding: ' + encoding)
        encoding = (encoding + '').toLowerCase()
        loweredCase = true
    }
  }
}

// This property is used by `Buffer.isBuffer` (and the `is-buffer` npm package)
// to detect a Buffer instance. It's not possible to use `instanceof Buffer`
// reliably in a browserify context because there could be multiple different
// copies of the 'buffer' package in use. This method works even for Buffer
// instances that were created from another copy of the `buffer` package.
// See: https://github.com/feross/buffer/issues/154
Buffer.prototype._isBuffer = true

function swap (b, n, m) {
  const i = b[n]
  b[n] = b[m]
  b[m] = i
}

Buffer.prototype.swap16 = function swap16 () {
  const len = this.length
  if (len % 2 !== 0) {
    throw new RangeError('Buffer size must be a multiple of 16-bits')
  }
  for (let i = 0; i < len; i += 2) {
    swap(this, i, i + 1)
  }
  return this
}

Buffer.prototype.swap32 = function swap32 () {
  const len = this.length
  if (len % 4 !== 0) {
    throw new RangeError('Buffer size must be a multiple of 32-bits')
  }
  for (let i = 0; i < len; i += 4) {
    swap(this, i, i + 3)
    swap(this, i + 1, i + 2)
  }
  return this
}

Buffer.prototype.swap64 = function swap64 () {
  const len = this.length
  if (len % 8 !== 0) {
    throw new RangeError('Buffer size must be a multiple of 64-bits')
  }
  for (let i = 0; i < len; i += 8) {
    swap(this, i, i + 7)
    swap(this, i + 1, i + 6)
    swap(this, i + 2, i + 5)
    swap(this, i + 3, i + 4)
  }
  return this
}

Buffer.prototype.toString = function toString () {
  const length = this.length
  if (length === 0) return ''
  if (arguments.length === 0) return utf8Slice(this, 0, length)
  return slowToString.apply(this, arguments)
}

Buffer.prototype.toLocaleString = Buffer.prototype.toString

Buffer.prototype.equals = function equals (b) {
  if (this === b) return true
  return Buffer.compare(this, b) === 0
}

Buffer.prototype.inspect = function inspect () {
  let str = ''
  const max = exports.INSPECT_MAX_BYTES
  str = this.toString('hex', 0, max).replace(/(.{2})/g, '$1 ').trim()
  if (this.length > max) str += ' ... '
  return '<Buffer ' + str + '>'
}
if (customInspectSymbol) {
  Buffer.prototype[customInspectSymbol] = Buffer.prototype.inspect
}

Buffer.prototype.compare = function compare (target, start, end, thisStart, thisEnd) {
  if (!isInstance(target, Uint8Array)) {
    throw new TypeError(
      'The "target" argument must be one of type Buffer or Uint8Array. ' +
      'Received type ' + (typeof target)
    )
  }

  if (start === undefined) {
    start = 0
  }
  if (end === undefined) {
    end = target ? target.length : 0
  }
  if (thisStart === undefined) {
    thisStart = 0
  }
  if (thisEnd === undefined) {
    thisEnd = this.length
  }

  if (start < 0 || end > target.length || thisStart < 0 || thisEnd > this.length) {
    throw new RangeError('out of range index')
  }

  if (thisStart >= thisEnd && start >= end) {
    return 0
  }
  if (thisStart >= thisEnd) {
    return -1
  }
  if (start >= end) {
    return 1
  }

  start >>>= 0
  end >>>= 0
  thisStart >>>= 0
  thisEnd >>>= 0

  if (this === target) return 0

  let x = thisEnd - thisStart
  let y = end - start
  const len = Math.min(x, y)

  for (let i = 0; i < len; ++i) {
    if (this[thisStart + i] !== target[start + i]) {
      x = this[thisStart + i]
      y = target[start + i]
      break
    }
  }

  if (x < y) return -1
  if (y < x) return 1
  return 0
}

// Finds either the first index of `val` in `buffer` at offset >= `byteOffset`,
// OR the last index of `val` in `buffer` at offset <= `byteOffset`.
//
// Arguments:
// - buffer - a Buffer to search
// - val - a string, Buffer, or number
// - byteOffset - an index into `buffer`; will be clamped to an int32
// - encoding - an optional encoding, relevant is val is a string
// - dir - true for indexOf, false for lastIndexOf
function bidirectionalIndexOf (buffer, val, byteOffset, encoding, dir) {
  // Empty buffer means no match
  if (buffer.length === 0) return -1

  // Normalize byteOffset
  if (typeof byteOffset === 'string') {
    encoding = byteOffset
    byteOffset = 0
  } else if (byteOffset > 0x7fffffff) {
    byteOffset = 0x7fffffff
  } else if (byteOffset < -0x80000000) {
    byteOffset = -0x80000000
  }
  byteOffset = +byteOffset // Coerce to Number.
  if (numberIsNaN(byteOffset)) {
    // byteOffset: it it's undefined, null, NaN, "foo", etc, search whole buffer
    byteOffset = dir ? 0 : (buffer.length - 1)
  }

  // Normalize byteOffset: negative offsets start from the end of the buffer
  if (byteOffset < 0) byteOffset = buffer.length + byteOffset
  if (byteOffset >= buffer.length) {
    if (dir) return -1
    else byteOffset = buffer.length - 1
  } else if (byteOffset < 0) {
    if (dir) byteOffset = 0
    else return -1
  }

  // Normalize val
  if (typeof val === 'string') {
    val = Buffer.from(val, encoding)
  }

  // Finally, search either indexOf (if dir is true) or lastIndexOf
  if (Buffer.isBuffer(val)) {
    // Special case: looking for empty string/buffer always fails
    if (val.length === 0) {
      return -1
    }
    return arrayIndexOf(buffer, val, byteOffset, encoding, dir)
  } else if (typeof val === 'number') {
    val = val & 0xFF // Search for a byte value [0-255]
    if (typeof Uint8Array.prototype.indexOf === 'function') {
      if (dir) {
        return Uint8Array.prototype.indexOf.call(buffer, val, byteOffset)
      } else {
        return Uint8Array.prototype.lastIndexOf.call(buffer, val, byteOffset)
      }
    }
    return arrayIndexOf(buffer, [val], byteOffset, encoding, dir)
  }

  throw new TypeError('val must be string, number or Buffer')
}

function arrayIndexOf (arr, val, byteOffset, encoding, dir) {
  let indexSize = 1
  let arrLength = arr.length
  let valLength = val.length

  if (encoding !== undefined) {
    encoding = String(encoding).toLowerCase()
    if (encoding === 'ucs2' || encoding === 'ucs-2' ||
        encoding === 'utf16le' || encoding === 'utf-16le') {
      if (arr.length < 2 || val.length < 2) {
        return -1
      }
      indexSize = 2
      arrLength /= 2
      valLength /= 2
      byteOffset /= 2
    }
  }

  function read (buf, i) {
    if (indexSize === 1) {
      return buf[i]
    } else {
      return buf.readUInt16BE(i * indexSize)
    }
  }

  let i
  if (dir) {
    let foundIndex = -1
    for (i = byteOffset; i < arrLength; i++) {
      if (read(arr, i) === read(val, foundIndex === -1 ? 0 : i - foundIndex)) {
        if (foundIndex === -1) foundIndex = i
        if (i - foundIndex + 1 === valLength) return foundIndex * indexSize
      } else {
        if (foundIndex !== -1) i -= i - foundIndex
        foundIndex = -1
      }
    }
  } else {
    if (byteOffset + valLength > arrLength) byteOffset = arrLength - valLength
    for (i = byteOffset; i >= 0; i--) {
      let found = true
      for (let j = 0; j < valLength; j++) {
        if (read(arr, i + j) !== read(val, j)) {
          found = false
          break
        }
      }
      if (found) return i
    }
  }

  return -1
}

Buffer.prototype.includes = function includes (val, byteOffset, encoding) {
  return this.indexOf(val, byteOffset, encoding) !== -1
}

Buffer.prototype.indexOf = function indexOf (val, byteOffset, encoding) {
  return bidirectionalIndexOf(this, val, byteOffset, encoding, true)
}

Buffer.prototype.lastIndexOf = function lastIndexOf (val, byteOffset, encoding) {
  return bidirectionalIndexOf(this, val, byteOffset, encoding, false)
}

function hexWrite (buf, string, offset, length) {
  offset = Number(offset) || 0
  const remaining = buf.length - offset
  if (!length) {
    length = remaining
  } else {
    length = Number(length)
    if (length > remaining) {
      length = remaining
    }
  }

  const strLen = string.length

  if (length > (strLen >>> 1)) {
    length = strLen >>> 1
  }

  for (let i = 0; i < length; ++i) {
    const a = string.charCodeAt(i * 2 + 0)
    const b = string.charCodeAt(i * 2 + 1)
    const hi = hexCharValueTable[a & 0x7f]
    const lo = hexCharValueTable[b & 0x7f]

    if ((a | b | hi | lo) & ~0x7f) {
      return i
    }

    buf[offset + i] = (hi << 4) | lo
  }

  return length
}

function utf8Write (buf, string, offset, length) {
  return blitBuffer(utf8ToBytes(string, buf.length - offset), buf, offset, length)
}

function asciiWrite (buf, string, offset, length) {
  return blitBuffer(asciiToBytes(string), buf, offset, length)
}

function base64Write (buf, string, offset, length) {
  return blitBuffer(base64ToBytes(string), buf, offset, length)
}

function ucs2Write (buf, string, offset, length) {
  return blitBuffer(utf16leToBytes(string, buf.length - offset), buf, offset, length)
}

Buffer.prototype.write = function write (string, offset, length, encoding) {
  // Buffer#write(string)
  if (offset === undefined) {
    encoding = 'utf8'
    length = this.length
    offset = 0
  // Buffer#write(string, encoding)
  } else if (length === undefined && typeof offset === 'string') {
    encoding = offset
    length = this.length
    offset = 0
  // Buffer#write(string, offset[, length][, encoding])
  } else if (isFinite(offset)) {
    offset = offset >>> 0
    if (isFinite(length)) {
      length = length >>> 0
      if (encoding === undefined) encoding = 'utf8'
    } else {
      encoding = length
      length = undefined
    }
  } else {
    throw new Error(
      'Buffer.write(string, encoding, offset[, length]) is no longer supported'
    )
  }

  const remaining = this.length - offset
  if (length === undefined || length > remaining) length = remaining

  if ((string.length > 0 && (length < 0 || offset < 0)) || offset > this.length) {
    throw new RangeError('Attempt to write outside buffer bounds')
  }

  if (!encoding) encoding = 'utf8'

  let loweredCase = false
  for (;;) {
    switch (encoding) {
      case 'hex':
        return hexWrite(this, string, offset, length)

      case 'utf8':
      case 'utf-8':
        return utf8Write(this, string, offset, length)

      case 'ascii':
      case 'latin1':
      case 'binary':
        return asciiWrite(this, string, offset, length)

      case 'base64':
        // Warning: maxLength not taken into account in base64Write
        return base64Write(this, string, offset, length)

      case 'ucs2':
      case 'ucs-2':
      case 'utf16le':
      case 'utf-16le':
        return ucs2Write(this, string, offset, length)

      default:
        if (loweredCase) throw new TypeError('Unknown encoding: ' + encoding)
        encoding = ('' + encoding).toLowerCase()
        loweredCase = true
    }
  }
}

Buffer.prototype.toJSON = function toJSON () {
  return {
    type: 'Buffer',
    data: Array.prototype.slice.call(this, 0)
  }
}

function base64Slice (buf, start, end) {
  if (start === 0 && end === buf.length) {
    return base64.fromByteArray(buf)
  } else {
    return base64.fromByteArray(buf.slice(start, end))
  }
}

function utf8Slice (buf, start, end) {
  end = Math.min(buf.length, end)
  const res = []

  let i = start
  while (i < end) {
    const firstByte = buf[i]
    let codePoint = null
    let bytesPerSequence = (firstByte > 0xEF)
      ? 4
      : (firstByte > 0xDF)
          ? 3
          : (firstByte > 0xBF)
              ? 2
              : 1

    if (i + bytesPerSequence <= end) {
      let secondByte, thirdByte, fourthByte, tempCodePoint

      switch (bytesPerSequence) {
        case 1:
          if (firstByte < 0x80) {
            codePoint = firstByte
          }
          break
        case 2:
          secondByte = buf[i + 1]
          if ((secondByte & 0xC0) === 0x80) {
            tempCodePoint = (firstByte & 0x1F) << 0x6 | (secondByte & 0x3F)
            if (tempCodePoint > 0x7F) {
              codePoint = tempCodePoint
            }
          }
          break
        case 3:
          secondByte = buf[i + 1]
          thirdByte = buf[i + 2]
          if ((secondByte & 0xC0) === 0x80 && (thirdByte & 0xC0) === 0x80) {
            tempCodePoint = (firstByte & 0xF) << 0xC | (secondByte & 0x3F) << 0x6 | (thirdByte & 0x3F)
            if (tempCodePoint > 0x7FF && (tempCodePoint < 0xD800 || tempCodePoint > 0xDFFF)) {
              codePoint = tempCodePoint
            }
          }
          break
        case 4:
          secondByte = buf[i + 1]
          thirdByte = buf[i + 2]
          fourthByte = buf[i + 3]
          if ((secondByte & 0xC0) === 0x80 && (thirdByte & 0xC0) === 0x80 && (fourthByte & 0xC0) === 0x80) {
            tempCodePoint = (firstByte & 0xF) << 0x12 | (secondByte & 0x3F) << 0xC | (thirdByte & 0x3F) << 0x6 | (fourthByte & 0x3F)
            if (tempCodePoint > 0xFFFF && tempCodePoint < 0x110000) {
              codePoint = tempCodePoint
            }
          }
      }
    }

    if (codePoint === null) {
      // we did not generate a valid codePoint so insert a
      // replacement char (U+FFFD) and advance only 1 byte
      codePoint = 0xFFFD
      bytesPerSequence = 1
    } else if (codePoint > 0xFFFF) {
      // encode to utf16 (surrogate pair dance)
      codePoint -= 0x10000
      res.push(codePoint >>> 10 & 0x3FF | 0xD800)
      codePoint = 0xDC00 | codePoint & 0x3FF
    }

    res.push(codePoint)
    i += bytesPerSequence
  }

  return decodeCodePointsArray(res)
}

// Based on http://stackoverflow.com/a/22747272/680742, the browser with
// the lowest limit is Chrome, with 0x10000 args.
// We go 1 magnitude less, for safety
const MAX_ARGUMENTS_LENGTH = 0x1000

function decodeCodePointsArray (codePoints) {
  const len = codePoints.length
  if (len <= MAX_ARGUMENTS_LENGTH) {
    return String.fromCharCode.apply(String, codePoints) // avoid extra slice()
  }

  // Decode in chunks to avoid "call stack size exceeded".
  let res = ''
  let i = 0
  while (i < len) {
    res += String.fromCharCode.apply(
      String,
      codePoints.slice(i, i += MAX_ARGUMENTS_LENGTH)
    )
  }
  return res
}

function asciiSlice (buf, start, end) {
  let ret = ''
  end = Math.min(buf.length, end)

  for (let i = start; i < end; ++i) {
    ret += String.fromCharCode(buf[i] & 0x7F)
  }
  return ret
}

function latin1Slice (buf, start, end) {
  let ret = ''
  end = Math.min(buf.length, end)

  for (let i = start; i < end; ++i) {
    ret += String.fromCharCode(buf[i])
  }
  return ret
}

function hexSlice (buf, start, end) {
  const len = buf.length

  if (!start || start < 0) start = 0
  if (!end || end < 0 || end > len) end = len

  let out = ''
  for (let i = start; i < end; ++i) {
    out += hexSliceLookupTable[buf[i]]
  }
  return out
}

function utf16leSlice (buf, start, end) {
  const bytes = buf.slice(start, end)
  let res = ''
  // If bytes.length is odd, the last 8 bits must be ignored (same as node.js)
  for (let i = 0; i < bytes.length - 1; i += 2) {
    res += String.fromCharCode(bytes[i] + (bytes[i + 1] * 256))
  }
  return res
}

Buffer.prototype.slice = function slice (start, end) {
  const len = this.length
  start = ~~start
  end = end === undefined ? len : ~~end

  if (start < 0) {
    start += len
    if (start < 0) start = 0
  } else if (start > len) {
    start = len
  }

  if (end < 0) {
    end += len
    if (end < 0) end = 0
  } else if (end > len) {
    end = len
  }

  if (end < start) end = start

  const newBuf = this.subarray(start, end)
  // Return an augmented `Uint8Array` instance
  Object.setPrototypeOf(newBuf, Buffer.prototype)

  return newBuf
}

/*
 * Need to make sure that buffer isn't trying to write out of bounds.
 */
function checkOffset (offset, ext, length) {
  if ((offset % 1) !== 0 || offset < 0) throw new RangeError('offset is not uint')
  if (offset + ext > length) throw new RangeError('Trying to access beyond buffer length')
}

Buffer.prototype.readUintLE =
Buffer.prototype.readUIntLE = function readUIntLE (offset, byteLength, noAssert) {
  offset = offset >>> 0
  byteLength = byteLength >>> 0
  if (!noAssert) checkOffset(offset, byteLength, this.length)

  let val = this[offset]
  let mul = 1
  let i = 0
  while (++i < byteLength && (mul *= 0x100)) {
    val += this[offset + i] * mul
  }

  return val
}

Buffer.prototype.readUintBE =
Buffer.prototype.readUIntBE = function readUIntBE (offset, byteLength, noAssert) {
  offset = offset >>> 0
  byteLength = byteLength >>> 0
  if (!noAssert) {
    checkOffset(offset, byteLength, this.length)
  }

  let val = this[offset + --byteLength]
  let mul = 1
  while (byteLength > 0 && (mul *= 0x100)) {
    val += this[offset + --byteLength] * mul
  }

  return val
}

Buffer.prototype.readUint8 =
Buffer.prototype.readUInt8 = function readUInt8 (offset, noAssert) {
  offset = offset >>> 0
  if (!noAssert) checkOffset(offset, 1, this.length)
  return this[offset]
}

Buffer.prototype.readUint16LE =
Buffer.prototype.readUInt16LE = function readUInt16LE (offset, noAssert) {
  offset = offset >>> 0
  if (!noAssert) checkOffset(offset, 2, this.length)
  return this[offset] | (this[offset + 1] << 8)
}

Buffer.prototype.readUint16BE =
Buffer.prototype.readUInt16BE = function readUInt16BE (offset, noAssert) {
  offset = offset >>> 0
  if (!noAssert) checkOffset(offset, 2, this.length)
  return (this[offset] << 8) | this[offset + 1]
}

Buffer.prototype.readUint32LE =
Buffer.prototype.readUInt32LE = function readUInt32LE (offset, noAssert) {
  offset = offset >>> 0
  if (!noAssert) checkOffset(offset, 4, this.length)

  return ((this[offset]) |
      (this[offset + 1] << 8) |
      (this[offset + 2] << 16)) +
      (this[offset + 3] * 0x1000000)
}

Buffer.prototype.readUint32BE =
Buffer.prototype.readUInt32BE = function readUInt32BE (offset, noAssert) {
  offset = offset >>> 0
  if (!noAssert) checkOffset(offset, 4, this.length)

  return (this[offset] * 0x1000000) +
    ((this[offset + 1] << 16) |
    (this[offset + 2] << 8) |
    this[offset + 3])
}

Buffer.prototype.readBigUInt64LE = defineBigIntMethod(function readBigUInt64LE (offset) {
  offset = offset >>> 0
  validateNumber(offset, 'offset')
  const first = this[offset]
  const last = this[offset + 7]
  if (first === undefined || last === undefined) {
    boundsError(offset, this.length - 8)
  }

  const lo = first +
    this[++offset] * 2 ** 8 +
    this[++offset] * 2 ** 16 +
    this[++offset] * 2 ** 24

  const hi = this[++offset] +
    this[++offset] * 2 ** 8 +
    this[++offset] * 2 ** 16 +
    last * 2 ** 24

  return BigInt(lo) + (BigInt(hi) << BigInt(32))
})

Buffer.prototype.readBigUInt64BE = defineBigIntMethod(function readBigUInt64BE (offset) {
  offset = offset >>> 0
  validateNumber(offset, 'offset')
  const first = this[offset]
  const last = this[offset + 7]
  if (first === undefined || last === undefined) {
    boundsError(offset, this.length - 8)
  }

  const hi = first * 2 ** 24 +
    this[++offset] * 2 ** 16 +
    this[++offset] * 2 ** 8 +
    this[++offset]

  const lo = this[++offset] * 2 ** 24 +
    this[++offset] * 2 ** 16 +
    this[++offset] * 2 ** 8 +
    last

  return (BigInt(hi) << BigInt(32)) + BigInt(lo)
})

Buffer.prototype.readIntLE = function readIntLE (offset, byteLength, noAssert) {
  offset = offset >>> 0
  byteLength = byteLength >>> 0
  if (!noAssert) checkOffset(offset, byteLength, this.length)

  let val = this[offset]
  let mul = 1
  let i = 0
  while (++i < byteLength && (mul *= 0x100)) {
    val += this[offset + i] * mul
  }
  mul *= 0x80

  if (val >= mul) val -= Math.pow(2, 8 * byteLength)

  return val
}

Buffer.prototype.readIntBE = function readIntBE (offset, byteLength, noAssert) {
  offset = offset >>> 0
  byteLength = byteLength >>> 0
  if (!noAssert) checkOffset(offset, byteLength, this.length)

  let i = byteLength
  let mul = 1
  let val = this[offset + --i]
  while (i > 0 && (mul *= 0x100)) {
    val += this[offset + --i] * mul
  }
  mul *= 0x80

  if (val >= mul) val -= Math.pow(2, 8 * byteLength)

  return val
}

Buffer.prototype.readInt8 = function readInt8 (offset, noAssert) {
  offset = offset >>> 0
  if (!noAssert) checkOffset(offset, 1, this.length)
  if (!(this[offset] & 0x80)) return (this[offset])
  return ((0xff - this[offset] + 1) * -1)
}

Buffer.prototype.readInt16LE = function readInt16LE (offset, noAssert) {
  offset = offset >>> 0
  if (!noAssert) checkOffset(offset, 2, this.length)
  const val = this[offset] | (this[offset + 1] << 8)
  return (val & 0x8000) ? val | 0xFFFF0000 : val
}

Buffer.prototype.readInt16BE = function readInt16BE (offset, noAssert) {
  offset = offset >>> 0
  if (!noAssert) checkOffset(offset, 2, this.length)
  const val = this[offset + 1] | (this[offset] << 8)
  return (val & 0x8000) ? val | 0xFFFF0000 : val
}

Buffer.prototype.readInt32LE = function readInt32LE (offset, noAssert) {
  offset = offset >>> 0
  if (!noAssert) checkOffset(offset, 4, this.length)

  return (this[offset]) |
    (this[offset + 1] << 8) |
    (this[offset + 2] << 16) |
    (this[offset + 3] << 24)
}

Buffer.prototype.readInt32BE = function readInt32BE (offset, noAssert) {
  offset = offset >>> 0
  if (!noAssert) checkOffset(offset, 4, this.length)

  return (this[offset] << 24) |
    (this[offset + 1] << 16) |
    (this[offset + 2] << 8) |
    (this[offset + 3])
}

Buffer.prototype.readBigInt64LE = defineBigIntMethod(function readBigInt64LE (offset) {
  offset = offset >>> 0
  validateNumber(offset, 'offset')
  const first = this[offset]
  const last = this[offset + 7]
  if (first === undefined || last === undefined) {
    boundsError(offset, this.length - 8)
  }

  const val = this[offset + 4] +
    this[offset + 5] * 2 ** 8 +
    this[offset + 6] * 2 ** 16 +
    (last << 24) // Overflow

  return (BigInt(val) << BigInt(32)) +
    BigInt(first +
    this[++offset] * 2 ** 8 +
    this[++offset] * 2 ** 16 +
    this[++offset] * 2 ** 24)
})

Buffer.prototype.readBigInt64BE = defineBigIntMethod(function readBigInt64BE (offset) {
  offset = offset >>> 0
  validateNumber(offset, 'offset')
  const first = this[offset]
  const last = this[offset + 7]
  if (first === undefined || last === undefined) {
    boundsError(offset, this.length - 8)
  }

  const val = (first << 24) + // Overflow
    this[++offset] * 2 ** 16 +
    this[++offset] * 2 ** 8 +
    this[++offset]

  return (BigInt(val) << BigInt(32)) +
    BigInt(this[++offset] * 2 ** 24 +
    this[++offset] * 2 ** 16 +
    this[++offset] * 2 ** 8 +
    last)
})

Buffer.prototype.readFloatLE = function readFloatLE (offset, noAssert) {
  offset = offset >>> 0
  if (!noAssert) checkOffset(offset, 4, this.length)
  return ieee754.read(this, offset, true, 23, 4)
}

Buffer.prototype.readFloatBE = function readFloatBE (offset, noAssert) {
  offset = offset >>> 0
  if (!noAssert) checkOffset(offset, 4, this.length)
  return ieee754.read(this, offset, false, 23, 4)
}

Buffer.prototype.readDoubleLE = function readDoubleLE (offset, noAssert) {
  offset = offset >>> 0
  if (!noAssert) checkOffset(offset, 8, this.length)
  return ieee754.read(this, offset, true, 52, 8)
}

Buffer.prototype.readDoubleBE = function readDoubleBE (offset, noAssert) {
  offset = offset >>> 0
  if (!noAssert) checkOffset(offset, 8, this.length)
  return ieee754.read(this, offset, false, 52, 8)
}

function checkInt (buf, value, offset, ext, max, min) {
  if (!Buffer.isBuffer(buf)) throw new TypeError('"buffer" argument must be a Buffer instance')
  if (value > max || value < min) throw new RangeError('"value" argument is out of bounds')
  if (offset + ext > buf.length) throw new RangeError('Index out of range')
}

Buffer.prototype.writeUintLE =
Buffer.prototype.writeUIntLE = function writeUIntLE (value, offset, byteLength, noAssert) {
  value = +value
  offset = offset >>> 0
  byteLength = byteLength >>> 0
  if (!noAssert) {
    const maxBytes = Math.pow(2, 8 * byteLength) - 1
    checkInt(this, value, offset, byteLength, maxBytes, 0)
  }

  let mul = 1
  let i = 0
  this[offset] = value & 0xFF
  while (++i < byteLength && (mul *= 0x100)) {
    this[offset + i] = (value / mul) & 0xFF
  }

  return offset + byteLength
}

Buffer.prototype.writeUintBE =
Buffer.prototype.writeUIntBE = function writeUIntBE (value, offset, byteLength, noAssert) {
  value = +value
  offset = offset >>> 0
  byteLength = byteLength >>> 0
  if (!noAssert) {
    const maxBytes = Math.pow(2, 8 * byteLength) - 1
    checkInt(this, value, offset, byteLength, maxBytes, 0)
  }

  let i = byteLength - 1
  let mul = 1
  this[offset + i] = value & 0xFF
  while (--i >= 0 && (mul *= 0x100)) {
    this[offset + i] = (value / mul) & 0xFF
  }

  return offset + byteLength
}

Buffer.prototype.writeUint8 =
Buffer.prototype.writeUInt8 = function writeUInt8 (value, offset, noAssert) {
  value = +value
  offset = offset >>> 0
  if (!noAssert) checkInt(this, value, offset, 1, 0xff, 0)
  this[offset] = (value & 0xff)
  return offset + 1
}

Buffer.prototype.writeUint16LE =
Buffer.prototype.writeUInt16LE = function writeUInt16LE (value, offset, noAssert) {
  value = +value
  offset = offset >>> 0
  if (!noAssert) checkInt(this, value, offset, 2, 0xffff, 0)
  this[offset] = (value & 0xff)
  this[offset + 1] = (value >>> 8)
  return offset + 2
}

Buffer.prototype.writeUint16BE =
Buffer.prototype.writeUInt16BE = function writeUInt16BE (value, offset, noAssert) {
  value = +value
  offset = offset >>> 0
  if (!noAssert) checkInt(this, value, offset, 2, 0xffff, 0)
  this[offset] = (value >>> 8)
  this[offset + 1] = (value & 0xff)
  return offset + 2
}

Buffer.prototype.writeUint32LE =
Buffer.prototype.writeUInt32LE = function writeUInt32LE (value, offset, noAssert) {
  value = +value
  offset = offset >>> 0
  if (!noAssert) checkInt(this, value, offset, 4, 0xffffffff, 0)
  this[offset + 3] = (value >>> 24)
  this[offset + 2] = (value >>> 16)
  this[offset + 1] = (value >>> 8)
  this[offset] = (value & 0xff)
  return offset + 4
}

Buffer.prototype.writeUint32BE =
Buffer.prototype.writeUInt32BE = function writeUInt32BE (value, offset, noAssert) {
  value = +value
  offset = offset >>> 0
  if (!noAssert) checkInt(this, value, offset, 4, 0xffffffff, 0)
  this[offset] = (value >>> 24)
  this[offset + 1] = (value >>> 16)
  this[offset + 2] = (value >>> 8)
  this[offset + 3] = (value & 0xff)
  return offset + 4
}

function wrtBigUInt64LE (buf, value, offset, min, max) {
  checkIntBI(value, min, max, buf, offset, 7)

  let lo = Number(value & BigInt(0xffffffff))
  buf[offset++] = lo
  lo = lo >> 8
  buf[offset++] = lo
  lo = lo >> 8
  buf[offset++] = lo
  lo = lo >> 8
  buf[offset++] = lo
  let hi = Number(value >> BigInt(32) & BigInt(0xffffffff))
  buf[offset++] = hi
  hi = hi >> 8
  buf[offset++] = hi
  hi = hi >> 8
  buf[offset++] = hi
  hi = hi >> 8
  buf[offset++] = hi
  return offset
}

function wrtBigUInt64BE (buf, value, offset, min, max) {
  checkIntBI(value, min, max, buf, offset, 7)

  let lo = Number(value & BigInt(0xffffffff))
  buf[offset + 7] = lo
  lo = lo >> 8
  buf[offset + 6] = lo
  lo = lo >> 8
  buf[offset + 5] = lo
  lo = lo >> 8
  buf[offset + 4] = lo
  let hi = Number(value >> BigInt(32) & BigInt(0xffffffff))
  buf[offset + 3] = hi
  hi = hi >> 8
  buf[offset + 2] = hi
  hi = hi >> 8
  buf[offset + 1] = hi
  hi = hi >> 8
  buf[offset] = hi
  return offset + 8
}

Buffer.prototype.writeBigUInt64LE = defineBigIntMethod(function writeBigUInt64LE (value, offset = 0) {
  return wrtBigUInt64LE(this, value, offset, BigInt(0), BigInt('0xffffffffffffffff'))
})

Buffer.prototype.writeBigUInt64BE = defineBigIntMethod(function writeBigUInt64BE (value, offset = 0) {
  return wrtBigUInt64BE(this, value, offset, BigInt(0), BigInt('0xffffffffffffffff'))
})

Buffer.prototype.writeIntLE = function writeIntLE (value, offset, byteLength, noAssert) {
  value = +value
  offset = offset >>> 0
  if (!noAssert) {
    const limit = Math.pow(2, (8 * byteLength) - 1)

    checkInt(this, value, offset, byteLength, limit - 1, -limit)
  }

  let i = 0
  let mul = 1
  let sub = 0
  this[offset] = value & 0xFF
  while (++i < byteLength && (mul *= 0x100)) {
    if (value < 0 && sub === 0 && this[offset + i - 1] !== 0) {
      sub = 1
    }
    this[offset + i] = ((value / mul) >> 0) - sub & 0xFF
  }

  return offset + byteLength
}

Buffer.prototype.writeIntBE = function writeIntBE (value, offset, byteLength, noAssert) {
  value = +value
  offset = offset >>> 0
  if (!noAssert) {
    const limit = Math.pow(2, (8 * byteLength) - 1)

    checkInt(this, value, offset, byteLength, limit - 1, -limit)
  }

  let i = byteLength - 1
  let mul = 1
  let sub = 0
  this[offset + i] = value & 0xFF
  while (--i >= 0 && (mul *= 0x100)) {
    if (value < 0 && sub === 0 && this[offset + i + 1] !== 0) {
      sub = 1
    }
    this[offset + i] = ((value / mul) >> 0) - sub & 0xFF
  }

  return offset + byteLength
}

Buffer.prototype.writeInt8 = function writeInt8 (value, offset, noAssert) {
  value = +value
  offset = offset >>> 0
  if (!noAssert) checkInt(this, value, offset, 1, 0x7f, -0x80)
  if (value < 0) value = 0xff + value + 1
  this[offset] = (value & 0xff)
  return offset + 1
}

Buffer.prototype.writeInt16LE = function writeInt16LE (value, offset, noAssert) {
  value = +value
  offset = offset >>> 0
  if (!noAssert) checkInt(this, value, offset, 2, 0x7fff, -0x8000)
  this[offset] = (value & 0xff)
  this[offset + 1] = (value >>> 8)
  return offset + 2
}

Buffer.prototype.writeInt16BE = function writeInt16BE (value, offset, noAssert) {
  value = +value
  offset = offset >>> 0
  if (!noAssert) checkInt(this, value, offset, 2, 0x7fff, -0x8000)
  this[offset] = (value >>> 8)
  this[offset + 1] = (value & 0xff)
  return offset + 2
}

Buffer.prototype.writeInt32LE = function writeInt32LE (value, offset, noAssert) {
  value = +value
  offset = offset >>> 0
  if (!noAssert) checkInt(this, value, offset, 4, 0x7fffffff, -0x80000000)
  this[offset] = (value & 0xff)
  this[offset + 1] = (value >>> 8)
  this[offset + 2] = (value >>> 16)
  this[offset + 3] = (value >>> 24)
  return offset + 4
}

Buffer.prototype.writeInt32BE = function writeInt32BE (value, offset, noAssert) {
  value = +value
  offset = offset >>> 0
  if (!noAssert) checkInt(this, value, offset, 4, 0x7fffffff, -0x80000000)
  if (value < 0) value = 0xffffffff + value + 1
  this[offset] = (value >>> 24)
  this[offset + 1] = (value >>> 16)
  this[offset + 2] = (value >>> 8)
  this[offset + 3] = (value & 0xff)
  return offset + 4
}

Buffer.prototype.writeBigInt64LE = defineBigIntMethod(function writeBigInt64LE (value, offset = 0) {
  return wrtBigUInt64LE(this, value, offset, -BigInt('0x8000000000000000'), BigInt('0x7fffffffffffffff'))
})

Buffer.prototype.writeBigInt64BE = defineBigIntMethod(function writeBigInt64BE (value, offset = 0) {
  return wrtBigUInt64BE(this, value, offset, -BigInt('0x8000000000000000'), BigInt('0x7fffffffffffffff'))
})

function checkIEEE754 (buf, value, offset, ext, max, min) {
  if (offset + ext > buf.length) throw new RangeError('Index out of range')
  if (offset < 0) throw new RangeError('Index out of range')
}

function writeFloat (buf, value, offset, littleEndian, noAssert) {
  value = +value
  offset = offset >>> 0
  if (!noAssert) {
    checkIEEE754(buf, value, offset, 4, 3.4028234663852886e+38, -3.4028234663852886e+38)
  }
  ieee754.write(buf, value, offset, littleEndian, 23, 4)
  return offset + 4
}

Buffer.prototype.writeFloatLE = function writeFloatLE (value, offset, noAssert) {
  return writeFloat(this, value, offset, true, noAssert)
}

Buffer.prototype.writeFloatBE = function writeFloatBE (value, offset, noAssert) {
  return writeFloat(this, value, offset, false, noAssert)
}

function writeDouble (buf, value, offset, littleEndian, noAssert) {
  value = +value
  offset = offset >>> 0
  if (!noAssert) {
    checkIEEE754(buf, value, offset, 8, 1.7976931348623157E+308, -1.7976931348623157E+308)
  }
  ieee754.write(buf, value, offset, littleEndian, 52, 8)
  return offset + 8
}

Buffer.prototype.writeDoubleLE = function writeDoubleLE (value, offset, noAssert) {
  return writeDouble(this, value, offset, true, noAssert)
}

Buffer.prototype.writeDoubleBE = function writeDoubleBE (value, offset, noAssert) {
  return writeDouble(this, value, offset, false, noAssert)
}

// copy(targetBuffer, targetStart=0, sourceStart=0, sourceEnd=buffer.length)
Buffer.prototype.copy = function copy (target, targetStart, start, end) {
  if (!isInstance(target, Uint8Array)) throw new TypeError('argument should be a Buffer')
  if (!start) start = 0
  if (!end && end !== 0) end = this.length
  if (targetStart >= target.length) targetStart = target.length
  if (!targetStart) targetStart = 0
  if (end > 0 && end < start) end = start

  // Copy 0 bytes; we're done
  if (end === start) return 0
  if (target.length === 0 || this.length === 0) return 0

  // Fatal error conditions
  if (targetStart < 0) {
    throw new RangeError('targetStart out of bounds')
  }
  if (start < 0 || start >= this.length) throw new RangeError('Index out of range')
  if (end < 0) throw new RangeError('sourceEnd out of bounds')

  // Are we oob?
  if (end > this.length) end = this.length
  if (target.length - targetStart < end - start) {
    end = target.length - targetStart + start
  }

  const len = end - start

  if (this === target && typeof Uint8Array.prototype.copyWithin === 'function') {
    // Use built-in when available, missing from IE11
    this.copyWithin(targetStart, start, end)
  } else {
    Uint8Array.prototype.set.call(
      target,
      this.subarray(start, end),
      targetStart
    )
  }

  return len
}

// Usage:
//    buffer.fill(number[, offset[, end]])
//    buffer.fill(buffer[, offset[, end]])
//    buffer.fill(string[, offset[, end]][, encoding])
Buffer.prototype.fill = function fill (val, start, end, encoding) {
  // Handle string cases:
  if (typeof val === 'string') {
    if (typeof start === 'string') {
      encoding = start
      start = 0
      end = this.length
    } else if (typeof end === 'string') {
      encoding = end
      end = this.length
    }
    if (encoding !== undefined && typeof encoding !== 'string') {
      throw new TypeError('encoding must be a string')
    }
    if (typeof encoding === 'string' && !Buffer.isEncoding(encoding)) {
      throw new TypeError('Unknown encoding: ' + encoding)
    }
    if (val.length === 1) {
      const code = val.charCodeAt(0)
      if ((encoding === 'utf8' && code < 128) ||
          encoding === 'latin1') {
        // Fast path: If `val` fits into a single byte, use that numeric value.
        val = code
      }
    }
  } else if (typeof val === 'number') {
    val = val & 255
  } else if (typeof val === 'boolean') {
    val = Number(val)
  }

  // Invalid ranges are not set to a default, so can range check early.
  if (start < 0 || this.length < start || this.length < end) {
    throw new RangeError('Out of range index')
  }

  if (end <= start) {
    return this
  }

  start = start >>> 0
  end = end === undefined ? this.length : end >>> 0

  if (!val) val = 0

  let i
  if (typeof val === 'number') {
    for (i = start; i < end; ++i) {
      this[i] = val
    }
  } else {
    const bytes = isInstance(val, Uint8Array)
      ? val
      : Buffer.from(val, encoding)
    const len = bytes.length
    if (len === 0) {
      throw new TypeError('The value "' + val +
        '" is invalid for argument "value"')
    }
    for (i = 0; i < end - start; ++i) {
      this[i + start] = bytes[i % len]
    }
  }

  return this
}

// CUSTOM ERRORS
// =============

// Simplified versions from Node, changed for Buffer-only usage
const errors = {}
function E (sym, getMessage, Base) {
  function NodeError () {
    const err = new Base(getMessage.apply(null, arguments))

    Object.setPrototypeOf(err, NodeError.prototype)

    // Node.js `err.code` properties are own/enumerable properties.
    err.code = sym
    // Add the error code to the name to include it in the stack trace.
    err.name = `${err.name} [${sym}]`
    // Remove NodeError from the stack trace.
    if (Error.captureStackTrace) {
      Error.captureStackTrace(err, NodeError)
    }
    // Access the stack to generate the error message including the error code
    // from the name.
    err.stack // eslint-disable-line no-unused-expressions
    // Reset the name to the actual name.
    delete err.name

    return err
  }

  Object.setPrototypeOf(NodeError.prototype, Base.prototype)
  Object.setPrototypeOf(NodeError, Base)

  NodeError.prototype.toString = function toString () {
    return `${this.name} [${sym}]: ${this.message}`
  }

  errors[sym] = NodeError
}

E('ERR_BUFFER_OUT_OF_BOUNDS',
  function (name) {
    if (name) {
      return `${name} is outside of buffer bounds`
    }

    return 'Attempt to access memory outside buffer bounds'
  }, RangeError)
E('ERR_INVALID_ARG_TYPE',
  function (name, actual) {
    return `The "${name}" argument must be of type number. Received type ${typeof actual}`
  }, TypeError)
E('ERR_OUT_OF_RANGE',
  function (str, range, input) {
    let msg = `The value of "${str}" is out of range.`
    let received = input
    if (Number.isInteger(input) && Math.abs(input) > 2 ** 32) {
      received = addNumericalSeparator(String(input))
    } else if (typeof input === 'bigint') {
      received = String(input)
      if (input > BigInt(2) ** BigInt(32) || input < -(BigInt(2) ** BigInt(32))) {
        received = addNumericalSeparator(received)
      }
      received += 'n'
    }
    msg += ` It must be ${range}. Received ${received}`
    return msg
  }, RangeError)

function addNumericalSeparator (val) {
  let res = ''
  let i = val.length
  const start = val[0] === '-' ? 1 : 0
  for (; i >= start + 4; i -= 3) {
    res = `_${val.slice(i - 3, i)}${res}`
  }
  return `${val.slice(0, i)}${res}`
}

// CHECK FUNCTIONS
// ===============

function checkBounds (buf, offset, byteLength) {
  validateNumber(offset, 'offset')
  if (buf[offset] === undefined || buf[offset + byteLength] === undefined) {
    boundsError(offset, buf.length - (byteLength + 1))
  }
}

function checkIntBI (value, min, max, buf, offset, byteLength) {
  if (value > max || value < min) {
    const n = typeof min === 'bigint' ? 'n' : ''
    let range
    if (byteLength > 3) {
      if (min === 0 || min === BigInt(0)) {
        range = `>= 0${n} and < 2${n} ** ${(byteLength + 1) * 8}${n}`
      } else {
        range = `>= -(2${n} ** ${(byteLength + 1) * 8 - 1}${n}) and < 2 ** ` +
                `${(byteLength + 1) * 8 - 1}${n}`
      }
    } else {
      range = `>= ${min}${n} and <= ${max}${n}`
    }
    throw new errors.ERR_OUT_OF_RANGE('value', range, value)
  }
  checkBounds(buf, offset, byteLength)
}

function validateNumber (value, name) {
  if (typeof value !== 'number') {
    throw new errors.ERR_INVALID_ARG_TYPE(name, 'number', value)
  }
}

function boundsError (value, length, type) {
  if (Math.floor(value) !== value) {
    validateNumber(value, type)
    throw new errors.ERR_OUT_OF_RANGE(type || 'offset', 'an integer', value)
  }

  if (length < 0) {
    throw new errors.ERR_BUFFER_OUT_OF_BOUNDS()
  }

  throw new errors.ERR_OUT_OF_RANGE(type || 'offset',
                                    `>= ${type ? 1 : 0} and <= ${length}`,
                                    value)
}

// HELPER FUNCTIONS
// ================

const INVALID_BASE64_RE = /[^+/0-9A-Za-z-_]/g

function base64clean (str) {
  // Node takes equal signs as end of the Base64 encoding
  str = str.split('=')[0]
  // Node strips out invalid characters like \n and \t from the string, base64-js does not
  str = str.trim().replace(INVALID_BASE64_RE, '')
  // Node converts strings with length < 2 to ''
  if (str.length < 2) return ''
  // Node allows for non-padded base64 strings (missing trailing ===), base64-js does not
  while (str.length % 4 !== 0) {
    str = str + '='
  }
  return str
}

function utf8ToBytes (string, units) {
  units = units || Infinity
  let codePoint
  const length = string.length
  let leadSurrogate = null
  const bytes = []

  for (let i = 0; i < length; ++i) {
    codePoint = string.charCodeAt(i)

    // is surrogate component
    if (codePoint > 0xD7FF && codePoint < 0xE000) {
      // last char was a lead
      if (!leadSurrogate) {
        // no lead yet
        if (codePoint > 0xDBFF) {
          // unexpected trail
          if ((units -= 3) > -1) bytes.push(0xEF, 0xBF, 0xBD)
          continue
        } else if (i + 1 === length) {
          // unpaired lead
          if ((units -= 3) > -1) bytes.push(0xEF, 0xBF, 0xBD)
          continue
        }

        // valid lead
        leadSurrogate = codePoint

        continue
      }

      // 2 leads in a row
      if (codePoint < 0xDC00) {
        if ((units -= 3) > -1) bytes.push(0xEF, 0xBF, 0xBD)
        leadSurrogate = codePoint
        continue
      }

      // valid surrogate pair
      codePoint = (leadSurrogate - 0xD800 << 10 | codePoint - 0xDC00) + 0x10000
    } else if (leadSurrogate) {
      // valid bmp char, but last char was a lead
      if ((units -= 3) > -1) bytes.push(0xEF, 0xBF, 0xBD)
    }

    leadSurrogate = null

    // encode utf8
    if (codePoint < 0x80) {
      if ((units -= 1) < 0) break
      bytes.push(codePoint)
    } else if (codePoint < 0x800) {
      if ((units -= 2) < 0) break
      bytes.push(
        codePoint >> 0x6 | 0xC0,
        codePoint & 0x3F | 0x80
      )
    } else if (codePoint < 0x10000) {
      if ((units -= 3) < 0) break
      bytes.push(
        codePoint >> 0xC | 0xE0,
        codePoint >> 0x6 & 0x3F | 0x80,
        codePoint & 0x3F | 0x80
      )
    } else if (codePoint < 0x110000) {
      if ((units -= 4) < 0) break
      bytes.push(
        codePoint >> 0x12 | 0xF0,
        codePoint >> 0xC & 0x3F | 0x80,
        codePoint >> 0x6 & 0x3F | 0x80,
        codePoint & 0x3F | 0x80
      )
    } else {
      throw new Error('Invalid code point')
    }
  }

  return bytes
}

function asciiToBytes (str) {
  const byteArray = []
  for (let i = 0; i < str.length; ++i) {
    // Node's code seems to be doing this and not & 0x7F..
    byteArray.push(str.charCodeAt(i) & 0xFF)
  }
  return byteArray
}

function utf16leToBytes (str, units) {
  let c, hi, lo
  const byteArray = []
  for (let i = 0; i < str.length; ++i) {
    if ((units -= 2) < 0) break

    c = str.charCodeAt(i)
    hi = c >> 8
    lo = c % 256
    byteArray.push(lo)
    byteArray.push(hi)
  }

  return byteArray
}

function base64ToBytes (str) {
  return base64.toByteArray(base64clean(str))
}

function blitBuffer (src, dst, offset, length) {
  let i
  for (i = 0; i < length; ++i) {
    if ((i + offset >= dst.length) || (i >= src.length)) break
    dst[i + offset] = src[i]
  }
  return i
}

// ArrayBuffer or Uint8Array objects from other contexts (i.e. iframes) do not pass
// the `instanceof` check but they should be treated as of that type.
// See: https://github.com/feross/buffer/issues/166
function isInstance (obj, type) {
  return obj instanceof type ||
    (obj != null && obj.constructor != null && obj.constructor.name != null &&
      obj.constructor.name === type.name) ||
    (type === Uint8Array && Buffer.isBuffer(obj))
}
function numberIsNaN (obj) {
  // For IE11 support
  return obj !== obj // eslint-disable-line no-self-compare
}

// Create lookup table for `toString('hex')`
// See: https://github.com/feross/buffer/issues/219
const hexSliceLookupTable = (function () {
  const alphabet = '0123456789abcdef'
  const table = new Array(256)
  for (let i = 0; i < 16; ++i) {
    const i16 = i * 16
    for (let j = 0; j < 16; ++j) {
      table[i16 + j] = alphabet[i] + alphabet[j]
    }
  }
  return table
})()

// hex lookup table for Buffer.from(x, 'hex')
/* eslint-disable no-multi-spaces, indent */
const hexCharValueTable = [
  -1, -1, -1, -1, -1, -1, -1, -1,
  -1, -1, -1, -1, -1, -1, -1, -1,
  -1, -1, -1, -1, -1, -1, -1, -1,
  -1, -1, -1, -1, -1, -1, -1, -1,
  -1, -1, -1, -1, -1, -1, -1, -1,
  -1, -1, -1, -1, -1, -1, -1, -1,
   0,  1,  2,  3,  4,  5,  6,  7,
   8,  9, -1, -1, -1, -1, -1, -1,
  -1, 10, 11, 12, 13, 14, 15, -1,
  -1, -1, -1, -1, -1, -1, -1, -1,
  -1, -1, -1, -1, -1, -1, -1, -1,
  -1, -1, -1, -1, -1, -1, -1, -1,
  -1, 10, 11, 12, 13, 14, 15, -1,
  -1, -1, -1, -1, -1, -1, -1, -1,
  -1, -1, -1, -1, -1, -1, -1, -1,
  -1, -1, -1, -1, -1, -1, -1, -1
]
/* eslint-enable no-multi-spaces, indent */

// Return not function with Error if BigInt not supported
function defineBigIntMethod (fn) {
  return typeof BigInt === 'undefined' ? BufferBigIntNotDefined : fn
}

function BufferBigIntNotDefined () {
  throw new Error('BigInt not supported')
}

});

var Buffer=__req("buffer").Buffer;
var __createBinding = (this && this.__createBinding) || (Object.create ? (function(o, m, k, k2) {
    if (k2 === undefined) k2 = k;
    var desc = Object.getOwnPropertyDescriptor(m, k);
    if (!desc || ("get" in desc ? !m.__esModule : desc.writable || desc.configurable)) {
      desc = { enumerable: true, get: function() { return m[k]; } };
    }
    Object.defineProperty(o, k2, desc);
}) : (function(o, m, k, k2) {
    if (k2 === undefined) k2 = k;
    o[k2] = m[k];
}));
var __exportStar = (this && this.__exportStar) || function(m, exports) {
    for (var p in m) if (p !== "default" && !Object.prototype.hasOwnProperty.call(exports, p)) __createBinding(exports, m, p);
};
var __classPrivateFieldSet = (this && this.__classPrivateFieldSet) || function (receiver, state, value, kind, f) {
    if (kind === "m") throw new TypeError("Private method is not writable");
    if (kind === "a" && !f) throw new TypeError("Private accessor was defined without a setter");
    if (typeof state === "function" ? receiver !== state || !f : !state.has(receiver)) throw new TypeError("Cannot write private member to an object whose class did not declare it");
    return (kind === "a" ? f.call(receiver, value) : f ? f.value = value : state.set(receiver, value)), value;
};
var __classPrivateFieldGet = (this && this.__classPrivateFieldGet) || function (receiver, state, kind, f) {
    if (kind === "a" && !f) throw new TypeError("Private accessor was defined without a getter");
    if (typeof state === "function" ? receiver !== state || !f : !state.has(receiver)) throw new TypeError("Cannot read private member from an object whose class did not declare it");
    return kind === "m" ? f : kind === "a" ? f.call(receiver) : f ? f.value : state.get(receiver);
};
var __importDefault = (this && this.__importDefault) || function (mod) {
    return (mod && mod.__esModule) ? mod : { "default": mod };
};
var __createBinding = (this && this.__createBinding) || (Object.create ? (function(o, m, k, k2) {
    if (k2 === undefined) k2 = k;
    var desc = Object.getOwnPropertyDescriptor(m, k);
    if (!desc || ("get" in desc ? !m.__esModule : desc.writable || desc.configurable)) {
      desc = { enumerable: true, get: function() { return m[k]; } };
    }
    Object.defineProperty(o, k2, desc);
}) : (function(o, m, k, k2) {
    if (k2 === undefined) k2 = k;
    o[k2] = m[k];
}));
var __exportStar = (this && this.__exportStar) || function(m, exports) {
    for (var p in m) if (p !== "default" && !Object.prototype.hasOwnProperty.call(exports, p)) __createBinding(exports, m, p);
};
var __classPrivateFieldSet = (this && this.__classPrivateFieldSet) || function (receiver, state, value, kind, f) {
    if (kind === "m") throw new TypeError("Private method is not writable");
    if (kind === "a" && !f) throw new TypeError("Private accessor was defined without a setter");
    if (typeof state === "function" ? receiver !== state || !f : !state.has(receiver)) throw new TypeError("Cannot write private member to an object whose class did not declare it");
    return (kind === "a" ? f.call(receiver, value) : f ? f.value = value : state.set(receiver, value)), value;
};
var __classPrivateFieldGet = (this && this.__classPrivateFieldGet) || function (receiver, state, kind, f) {
    if (kind === "a" && !f) throw new TypeError("Private accessor was defined without a getter");
    if (typeof state === "function" ? receiver !== state || !f : !state.has(receiver)) throw new TypeError("Cannot read private member from an object whose class did not declare it");
    return kind === "m" ? f : kind === "a" ? f.call(receiver) : f ? f.value : state.get(receiver);
};
var __importDefault = (this && this.__importDefault) || function (mod) {
    return (mod && mod.__esModule) ? mod : { "default": mod };
};
var __createBinding = (this && this.__createBinding) || (Object.create ? (function(o, m, k, k2) {
    if (k2 === undefined) k2 = k;
    var desc = Object.getOwnPropertyDescriptor(m, k);
    if (!desc || ("get" in desc ? !m.__esModule : desc.writable || desc.configurable)) {
      desc = { enumerable: true, get: function() { return m[k]; } };
    }
    Object.defineProperty(o, k2, desc);
}) : (function(o, m, k, k2) {
    if (k2 === undefined) k2 = k;
    o[k2] = m[k];
}));
var __exportStar = (this && this.__exportStar) || function(m, exports) {
    for (var p in m) if (p !== "default" && !Object.prototype.hasOwnProperty.call(exports, p)) __createBinding(exports, m, p);
};
var __classPrivateFieldSet = (this && this.__classPrivateFieldSet) || function (receiver, state, value, kind, f) {
    if (kind === "m") throw new TypeError("Private method is not writable");
    if (kind === "a" && !f) throw new TypeError("Private accessor was defined without a setter");
    if (typeof state === "function" ? receiver !== state || !f : !state.has(receiver)) throw new TypeError("Cannot write private member to an object whose class did not declare it");
    return (kind === "a" ? f.call(receiver, value) : f ? f.value = value : state.set(receiver, value)), value;
};
var __classPrivateFieldGet = (this && this.__classPrivateFieldGet) || function (receiver, state, kind, f) {
    if (kind === "a" && !f) throw new TypeError("Private accessor was defined without a getter");
    if (typeof state === "function" ? receiver !== state || !f : !state.has(receiver)) throw new TypeError("Cannot read private member from an object whose class did not declare it");
    return kind === "m" ? f : kind === "a" ? f.call(receiver) : f ? f.value : state.get(receiver);
};
var __importDefault = (this && this.__importDefault) || function (mod) {
    return (mod && mod.__esModule) ? mod : { "default": mod };
};
define("src/types", ["require", "exports"], function (require, exports) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.ColumnTypes = void 0;
    exports.ColumnTypes = {
        Boolean: "boolean",
        Byte: "byte",
        Integer: "integer",
        Long: "long",
        Currency: "currency",
        Float: "float",
        Double: "double",
        DateTime: "datetime",
        Binary: "binary",
        Text: "text",
        OLE: "ole",
        Memo: "memo",
        RepID: "repid",
        Numeric: "numeric",
        Complex: "complex",
        BigInt: "bigint",
        DateTimeExtended: "datetimextended",
    };
});
define("src/column", ["require", "exports", "src/types"], function (require, exports, types_js_1) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.getColumnType = getColumnType;
    exports.parseColumnFlags = parseColumnFlags;
    const columnTypeMap = {
        0x01: types_js_1.ColumnTypes.Boolean,
        0x02: types_js_1.ColumnTypes.Byte,
        0x03: types_js_1.ColumnTypes.Integer,
        0x04: types_js_1.ColumnTypes.Long,
        0x05: types_js_1.ColumnTypes.Currency,
        0x06: types_js_1.ColumnTypes.Float,
        0x07: types_js_1.ColumnTypes.Double,
        0x08: types_js_1.ColumnTypes.DateTime,
        0x09: types_js_1.ColumnTypes.Binary,
        0x0a: types_js_1.ColumnTypes.Text,
        0x0b: types_js_1.ColumnTypes.OLE,
        0x0c: types_js_1.ColumnTypes.Memo,
        0x0f: types_js_1.ColumnTypes.RepID,
        0x10: types_js_1.ColumnTypes.Numeric,
        0x12: types_js_1.ColumnTypes.Complex,
        0x13: types_js_1.ColumnTypes.BigInt,
        0x14: types_js_1.ColumnTypes.DateTimeExtended,
    };
    function getColumnType(typeValue) {
        const type = columnTypeMap[typeValue];
        if (type === undefined) {
            throw new Error("Unsupported column type");
        }
        return type;
    }
    function parseColumnFlags(flags) {
        return {
            fixedLength: !!(flags & 0x01),
            nullable: !!(flags & 0x02),
            autoLong: !!(flags & 0x04),
            autoUUID: !!(flags & 0x40),
        };
    }
});
define("src/SortOrder", ["require", "exports"], function (require, exports) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.GENERAL_SORT_ORDER = exports.GENERAL_LEGACY_SORT_ORDER = exports.GENERAL_97_SORT_ORDER = void 0;
    const GENERAL_SORT_ORDER_VALUE = 1033;
    exports.GENERAL_97_SORT_ORDER = Object.freeze({ value: GENERAL_SORT_ORDER_VALUE, version: -1 });
    exports.GENERAL_LEGACY_SORT_ORDER = Object.freeze({ value: GENERAL_SORT_ORDER_VALUE, version: 0 });
    exports.GENERAL_SORT_ORDER = Object.freeze({ value: GENERAL_SORT_ORDER_VALUE, version: 1 });
});
define("src/JetFormat/types", ["require", "exports"], function (require, exports) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
});
define("src/JetFormat/Jet4Format", ["require", "exports", "src/SortOrder"], function (require, exports, SortOrder_js_1) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.jet4Format = void 0;
    exports.jet4Format = {
        codecType: 0,
        pageSize: 4096,
        textEncoding: "ucs-2",
        defaultSortOrder: SortOrder_js_1.GENERAL_LEGACY_SORT_ORDER,
        databaseDefinitionPage: {
            encryptedSize: 128,
            passwordSize: 40,
            creationDateOffset: 0x72,
            defaultSortOrder: {
                offset: 0x6e,
                size: 4,
            },
        },
        dataPage: {
            recordCountOffset: 12,
            record: {
                countOffset: 12,
                columnCountSize: 2,
                variableColumnCountSize: 2,
            },
        },
        tableDefinitionPage: {
            rowCountOffset: 16,
            variableColumnCountOffset: 43,
            columnCountOffset: 45,
            logicalIndexCountOffset: 47,
            realIndexCountOffset: 51,
            realIndexStartOffset: 63,
            realIndexEntrySize: 12,
            columnsDefinition: {
                typeOffset: 0,
                indexOffset: 5,
                variableIndexOffset: 7,
                flagsOffset: 15,
                fixedIndexOffset: 21,
                sizeOffset: 23,
                entrySize: 25,
                complexTypeIdOffset: 9,
            },
            columnNames: {
                nameLengthSize: 2,
            },
            usageMapOffset: 55,
        },
    };
});
define("src/JetFormat/Jet12Format", ["require", "exports", "src/JetFormat/Jet4Format"], function (require, exports, Jet4Format_js_1) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.jet12Format = void 0;
    exports.jet12Format = {
        ...Jet4Format_js_1.jet4Format,
        codecType: 2,
    };
});
define("src/JetFormat/Jet14Format", ["require", "exports", "src/SortOrder", "src/JetFormat/Jet12Format"], function (require, exports, SortOrder_js_2, Jet12Format_js_1) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.jet14Format = void 0;
    exports.jet14Format = {
        ...Jet12Format_js_1.jet12Format,
        defaultSortOrder: SortOrder_js_2.GENERAL_SORT_ORDER,
    };
});
define("src/JetFormat/Jet15Format", ["require", "exports", "src/JetFormat/Jet14Format"], function (require, exports, Jet14Format_js_1) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.jet15Format = void 0;
    exports.jet15Format = Jet14Format_js_1.jet14Format;
});
define("src/JetFormat/Jet16Format", ["require", "exports", "src/JetFormat/Jet15Format"], function (require, exports, Jet15Format_js_1) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.jet16Format = void 0;
    exports.jet16Format = Jet15Format_js_1.jet15Format;
});
define("src/JetFormat/Jet17Format", ["require", "exports", "src/JetFormat/Jet16Format"], function (require, exports, Jet16Format_js_1) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.jet17Format = void 0;
    exports.jet17Format = Jet16Format_js_1.jet16Format;
});
define("src/JetFormat/Jet3Format", ["require", "exports", "src/SortOrder"], function (require, exports, SortOrder_js_3) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.jet3Format = void 0;
    exports.jet3Format = {
        codecType: 0,
        pageSize: 2048,
        textEncoding: "unknown",
        defaultSortOrder: SortOrder_js_3.GENERAL_97_SORT_ORDER,
        databaseDefinitionPage: {
            encryptedSize: 126,
            passwordSize: 20,
            creationDateOffset: null,
            defaultSortOrder: {
                offset: 0x3a,
                size: 2,
            },
        },
        dataPage: {
            recordCountOffset: 8,
            record: {
                countOffset: 8,
                columnCountSize: 1,
                variableColumnCountSize: 1,
            },
        },
        tableDefinitionPage: {
            rowCountOffset: 12,
            columnCountOffset: 25,
            variableColumnCountOffset: 23,
            logicalIndexCountOffset: 27,
            realIndexCountOffset: 31,
            realIndexStartOffset: 43,
            realIndexEntrySize: 8,
            columnsDefinition: {
                typeOffset: 0,
                indexOffset: 1,
                variableIndexOffset: 3,
                flagsOffset: 13,
                fixedIndexOffset: 14,
                sizeOffset: 16,
                entrySize: 18,
            },
            columnNames: {
                nameLengthSize: 1,
            },
            usageMapOffset: 35,
        },
    };
});
define("src/JetFormat/MSISAMFormat", ["require", "exports", "src/JetFormat/Jet4Format"], function (require, exports, Jet4Format_js_2) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.msisamFormat = void 0;
    exports.msisamFormat = {
        ...Jet4Format_js_2.jet4Format,
        codecType: 1,
    };
});
define("src/JetFormat/index", ["require", "exports", "src/JetFormat/Jet12Format", "src/JetFormat/Jet14Format", "src/JetFormat/Jet15Format", "src/JetFormat/Jet16Format", "src/JetFormat/Jet17Format", "src/JetFormat/Jet3Format", "src/JetFormat/Jet4Format", "src/JetFormat/MSISAMFormat"], function (require, exports, Jet12Format_js_2, Jet14Format_js_2, Jet15Format_js_2, Jet16Format_js_2, Jet17Format_js_1, Jet3Format_js_1, Jet4Format_js_3, MSISAMFormat_js_1) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.getJetFormat = getJetFormat;
    const OFFSET_VERSION = 0x14;
    const OFFSET_ENGINE_NAME = 0x4;
    const MSISAM_ENGINE = "MSISAM Database";
    function getJetFormat(buffer) {
        const version = buffer[OFFSET_VERSION];
        switch (version) {
            case 0x00:
                return Jet3Format_js_1.jet3Format;
            case 0x01:
                if (buffer.slice(OFFSET_ENGINE_NAME, OFFSET_ENGINE_NAME + MSISAM_ENGINE.length).toString("ascii") ===
                    MSISAM_ENGINE) {
                    return MSISAMFormat_js_1.msisamFormat;
                }
                return Jet4Format_js_3.jet4Format;
            case 0x02:
                return Jet12Format_js_2.jet12Format;
            case 0x03:
                return Jet14Format_js_2.jet14Format;
            case 0x04:
                return Jet15Format_js_2.jet15Format;
            case 0x05:
                return Jet16Format_js_2.jet16Format;
            case 0x06:
                return Jet17Format_js_1.jet17Format;
            default:
                throw new Error(`Unsupported version '${version}'`);
        }
    }
});
define("src/codec-handler/types", ["require", "exports"], function (require, exports) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
});
define("src/codec-handler/handlers/identity", ["require", "exports"], function (require, exports) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.createIdentityHandler = createIdentityHandler;
    function createIdentityHandler() {
        return {
            decryptPage: (b) => b,
            verifyPassword: () => true,
        };
    }
});
define("src/environment/types", ["require", "exports"], function (require, exports) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
});
define("src/environment/index", ["require", "exports"], function (require, exports) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.environment = void 0;
    const naoSuportado = () => { throw new Error("Base de dados encriptada ou com palavra-passe: não suportada. Remova a palavra-passe no Access e tente de novo."); };
    exports.environment = {
        inflate: () => { throw new Error("Anexos comprimidos do Access não são suportados."); },
        createDecipheriv: naoSuportado,
        createHash: naoSuportado,
    };
});
define("src/crypto/types", ["require", "exports"], function (require, exports) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
});
define("src/crypto/blockDecrypt", ["require", "exports", "src/environment/index"], function (require, exports, index_js_1) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.blockDecrypt = blockDecrypt;
    function blockDecrypt(cipher, key, iv, data) {
        const algorithm = `${cipher.algorithm}-${key.length * 8}-${cipher.chaining.slice(-3)}`;
        const decipher = index_js_1.environment.createDecipheriv(algorithm, key, iv);
        decipher.setAutoPadding(false);
        return decipher.update(data);
    }
});
define("src/util", ["require", "exports"], function (require, exports) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.getBitmapValue = getBitmapValue;
    exports.roundToFullByte = roundToFullByte;
    exports.xor = xor;
    exports.isEmptyBuffer = isEmptyBuffer;
    exports.intToBuffer = intToBuffer;
    exports.fixBufferLength = fixBufferLength;
    exports.isInRange = isInRange;
    exports.maskTableId = maskTableId;
    function getBitmapValue(bitmap, pos) {
        const byteNumber = Math.floor(pos / 8);
        const bitNumber = pos % 8;
        return !!(bitmap[byteNumber] & (1 << bitNumber));
    }
    function roundToFullByte(bits) {
        return Math.floor((bits + 7) / 8);
    }
    function xor(a, b) {
        const length = Math.max(a.length, b.length);
        const buffer = Buffer.allocUnsafe(length);
        for (let i = 0; i < length; i++) {
            buffer[i] = a[i] ^ b[i];
        }
        return buffer;
    }
    function isEmptyBuffer(buffer) {
        return buffer.every((v) => v === 0);
    }
    function intToBuffer(n) {
        const buffer = Buffer.allocUnsafe(4);
        buffer.writeInt32LE(n);
        return buffer;
    }
    function fixBufferLength(buffer, length, padByte = 0) {
        if (buffer.length > length) {
            return buffer.slice(0, length);
        }
        if (buffer.length < length) {
            return Buffer.from(buffer).fill(padByte, buffer.length, length);
        }
        return buffer;
    }
    function isInRange(from, to, value) {
        return from <= value && value <= to;
    }
    function maskTableId(id) {
        return id & 0x00ffffff;
    }
});
define("src/crypto/hash", ["require", "exports", "src/environment/index", "src/util"], function (require, exports, index_js_2, util_js_1) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.hash = hash;
    function hash(algorithm, buffers, length) {
        const digest = index_js_2.environment.createHash(algorithm);
        for (const buffer of buffers) {
            digest.update(buffer);
        }
        const result = digest.digest();
        if (length !== undefined) {
            return (0, util_js_1.fixBufferLength)(result, length);
        }
        return result;
    }
});
define("src/crypto/deriveKey", ["require", "exports", "src/util", "src/crypto/hash"], function (require, exports, util_js_2, hash_js_1) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.deriveKey = deriveKey;
    function deriveKey(password, blockBytes, algorithm, salt, iterations, keyByteLength) {
        const baseHash = (0, hash_js_1.hash)(algorithm, [salt, password]);
        const iterHash = iterateHash(algorithm, baseHash, iterations);
        const finalHash = (0, hash_js_1.hash)(algorithm, [iterHash, blockBytes]);
        return (0, util_js_2.fixBufferLength)(finalHash, keyByteLength, 0x36);
    }
    function iterateHash(algorithm, baseBuffer, iterations) {
        let iterHash = baseBuffer;
        for (let i = 0; i < iterations; ++i) {
            iterHash = (0, hash_js_1.hash)(algorithm, [(0, util_js_2.intToBuffer)(i), iterHash]);
        }
        return iterHash;
    }
});
define("src/crypto/rc4", ["require", "exports"], function (require, exports) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.decryptRC4 = decryptRC4;
    exports.createRC4Decrypter = createRC4Decrypter;
    function decryptRC4(key, data) {
        const decrypt = createRC4Decrypter(key);
        return decrypt(data);
    }
    function createRC4Decrypter(key) {
        const S = createKeyStream(key);
        let i = 0;
        let j = 0;
        return (data) => {
            const resultBuffer = Buffer.from(data);
            for (let k = 0; k < data.length; ++k) {
                i = (i + 1) % 256;
                j = (j + S[i]) % 256;
                [S[i], S[j]] = [S[j], S[i]];
                resultBuffer[k] ^= S[(S[i] + S[j]) % 256];
            }
            return resultBuffer;
        };
    }
    function createKeyStream(key) {
        const S = new Uint8Array(256);
        for (let i = 0; i < 256; ++i) {
            S[i] = i;
        }
        let j = 0;
        for (let i = 0; i < 256; ++i) {
            j = (j + S[i] + key[i % key.length]) % 256;
            [S[i], S[j]] = [S[j], S[i]];
        }
        return S;
    }
});
define("src/crypto/index", ["require", "exports", "src/crypto/blockDecrypt", "src/crypto/deriveKey", "src/crypto/hash", "src/crypto/rc4"], function (require, exports, blockDecrypt_js_1, deriveKey_js_1, hash_js_2, rc4_js_1) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    __exportStar(blockDecrypt_js_1, exports);
    __exportStar(deriveKey_js_1, exports);
    __exportStar(hash_js_2, exports);
    __exportStar(rc4_js_1, exports);
});
define("src/codec-handler/util", ["require", "exports", "src/util"], function (require, exports, util_js_3) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.getPageEncodingKey = getPageEncodingKey;
    function getPageEncodingKey(encodingKey, pageNumber) {
        const pageIndexBuffer = Buffer.alloc(4);
        pageIndexBuffer.writeUInt32LE(pageNumber);
        return (0, util_js_3.xor)(pageIndexBuffer, encodingKey);
    }
});
define("src/codec-handler/handlers/jet", ["require", "exports", "src/crypto/index", "src/util", "src/codec-handler/handlers/identity", "src/codec-handler/util"], function (require, exports, index_js_3, util_js_4, identity_js_1, util_js_5) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.createJetCodecHandler = createJetCodecHandler;
    const KEY_OFFSET = 0x3e;
    const KEY_SIZE = 4;
    function createJetCodecHandler(databaseDefinitionPage) {
        const encodingKey = databaseDefinitionPage.slice(KEY_OFFSET, KEY_OFFSET + KEY_SIZE);
        if ((0, util_js_4.isEmptyBuffer)(encodingKey)) {
            return (0, identity_js_1.createIdentityHandler)();
        }
        const decryptPage = (pageBuffer, pageIndex) => {
            const pagekey = (0, util_js_5.getPageEncodingKey)(encodingKey, pageIndex);
            return (0, index_js_3.decryptRC4)(pagekey, pageBuffer);
        };
        return {
            decryptPage,
            verifyPassword: () => true,
        };
    }
});
define("src/codec-handler/handlers/office/agile/types", ["require", "exports"], function (require, exports) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
});
define("src/codec-handler/handlers/office/agile/EncryptionDescriptor", ["require", "exports"], function (require, exports) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.parseEncryptionDescriptor = parseEncryptionDescriptor;
    class XMLParser {
        constructor(_o) { }
        parse(_x) { throw new Error("Encriptação Office não suportada."); }
    }
    const xmlParser = new XMLParser({
        ignoreAttributes: false,
        attributeNamePrefix: "",
        parseAttributeValue: true,
    });
    const RESERVED_VALUE = 0x40;
    function parseEncryptionDescriptor(buffer) {
        const reservedValue = buffer.readInt16LE(4);
        if (reservedValue !== RESERVED_VALUE) {
            throw new Error(`Unexpected reserved value ${reservedValue}`);
        }
        const xmlBuffer = buffer.slice(8);
        const xmlString = xmlBuffer.toString("ascii");
        const parsedXML = xmlParser.parse(xmlString);
        const keyData = parsedXML.encryption.keyData;
        const keyEncryptor = parsedXML.encryption.keyEncryptors.keyEncryptor["p:encryptedKey"];
        return {
            keyData: {
                blockSize: keyData.blockSize,
                cipher: {
                    algorithm: keyData.cipherAlgorithm,
                    chaining: keyData.cipherChaining,
                },
                hash: {
                    size: keyData.hashSize,
                    algorithm: keyEncryptor.hashAlgorithm,
                },
                salt: Buffer.from(keyData.saltValue, "base64"),
            },
            passwordKeyEncryptor: {
                blockSize: keyEncryptor.blockSize,
                keyBits: keyEncryptor.keyBits,
                spinCount: keyEncryptor.spinCount,
                cipher: {
                    algorithm: keyEncryptor.cipherAlgorithm,
                    chaining: keyEncryptor.cipherChaining,
                },
                hash: {
                    size: keyEncryptor.hashSize,
                    algorithm: keyEncryptor.hashAlgorithm,
                },
                salt: Buffer.from(keyEncryptor.saltValue, "base64"),
                encrypted: {
                    keyValue: Buffer.from(keyEncryptor.encryptedKeyValue, "base64"),
                    verifierHashInput: Buffer.from(keyEncryptor.encryptedVerifierHashInput, "base64"),
                    verifierHashValue: Buffer.from(keyEncryptor.encryptedVerifierHashValue, "base64"),
                },
            },
        };
    }
});
define("src/codec-handler/handlers/office/agile/index", ["require", "exports", "src/crypto/index", "src/util", "src/codec-handler/util", "src/codec-handler/handlers/office/agile/EncryptionDescriptor"], function (require, exports, index_js_4, util_js_6, util_js_7, EncryptionDescriptor_js_1) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.createAgileCodecHandler = createAgileCodecHandler;
    const ENC_VERIFIER_INPUT_BLOCK = [0xfe, 0xa7, 0xd2, 0x76, 0x3b, 0x4b, 0x9e, 0x79];
    const ENC_VERIFIER_VALUE_BLOCK = [0xd7, 0xaa, 0x0f, 0x6d, 0x30, 0x61, 0x34, 0x4e];
    const ENC_VALUE_BLOCK = [0x14, 0x6e, 0x0b, 0xe7, 0xab, 0xac, 0xd0, 0xd6];
    function createAgileCodecHandler(encodingKey, encryptionProvider, password) {
        const { keyData, passwordKeyEncryptor } = (0, EncryptionDescriptor_js_1.parseEncryptionDescriptor)(encryptionProvider);
        const key = decryptKeyValue(password, passwordKeyEncryptor);
        const decryptPage = (b, pageNumber) => {
            const pageEncodingKey = (0, util_js_7.getPageEncodingKey)(encodingKey, pageNumber);
            const iv = (0, index_js_4.hash)(keyData.hash.algorithm, [keyData.salt, pageEncodingKey], keyData.blockSize);
            return (0, index_js_4.blockDecrypt)(keyData.cipher, key, iv, b);
        };
        const verifyPassword = () => {
            const verifier = decryptVerifierHashInput(password, passwordKeyEncryptor);
            const verifierHash = decryptVerifierHashValue(password, passwordKeyEncryptor);
            let testHash = (0, index_js_4.hash)(passwordKeyEncryptor.hash.algorithm, [verifier]);
            const blockSize = passwordKeyEncryptor.blockSize;
            if (testHash.length % blockSize != 0) {
                const hashLength = Math.floor((testHash.length + blockSize - 1) / blockSize) * blockSize;
                testHash = (0, util_js_6.fixBufferLength)(testHash, hashLength);
            }
            return verifierHash.equals(testHash);
        };
        return {
            decryptPage,
            verifyPassword,
        };
    }
    function decryptKeyValue(password, passwordKeyEncryptor) {
        const key = (0, index_js_4.deriveKey)(password, Buffer.from(ENC_VALUE_BLOCK), passwordKeyEncryptor.hash.algorithm, passwordKeyEncryptor.salt, passwordKeyEncryptor.spinCount, (0, util_js_6.roundToFullByte)(passwordKeyEncryptor.keyBits));
        return (0, index_js_4.blockDecrypt)(passwordKeyEncryptor.cipher, key, passwordKeyEncryptor.salt, passwordKeyEncryptor.encrypted.keyValue);
    }
    function decryptVerifierHashInput(password, passwordKeyEncryptor) {
        const key = (0, index_js_4.deriveKey)(password, Buffer.from(ENC_VERIFIER_INPUT_BLOCK), passwordKeyEncryptor.hash.algorithm, passwordKeyEncryptor.salt, passwordKeyEncryptor.spinCount, (0, util_js_6.roundToFullByte)(passwordKeyEncryptor.keyBits));
        return (0, index_js_4.blockDecrypt)(passwordKeyEncryptor.cipher, key, passwordKeyEncryptor.salt, passwordKeyEncryptor.encrypted.verifierHashInput);
    }
    function decryptVerifierHashValue(password, passwordKeyEncryptor) {
        const key = (0, index_js_4.deriveKey)(password, Buffer.from(ENC_VERIFIER_VALUE_BLOCK), passwordKeyEncryptor.hash.algorithm, passwordKeyEncryptor.salt, passwordKeyEncryptor.spinCount, (0, util_js_6.roundToFullByte)(passwordKeyEncryptor.keyBits));
        return (0, index_js_4.blockDecrypt)(passwordKeyEncryptor.cipher, key, passwordKeyEncryptor.salt, passwordKeyEncryptor.encrypted.verifierHashValue);
    }
});
define("src/codec-handler/handlers/office/CryptoAlgorithm", ["require", "exports"], function (require, exports) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.CRYPTO_ALGORITHMS = void 0;
    const EXTERNAL = {
        id: 0,
        encryptionVerifierHashLength: 0,
        keySizeMin: 0,
        keySizeMax: 0,
    };
    const RC4 = {
        id: 0x6801,
        encryptionVerifierHashLength: 20,
        keySizeMin: 0x28,
        keySizeMax: 0x200,
    };
    const AES_128 = {
        id: 0x6801,
        encryptionVerifierHashLength: 32,
        keySizeMin: 0x80,
        keySizeMax: 0x80,
    };
    const AES_192 = {
        id: 0x660f,
        encryptionVerifierHashLength: 32,
        keySizeMin: 0xc0,
        keySizeMax: 0xc0,
    };
    const AES_256 = {
        id: 0x6610,
        encryptionVerifierHashLength: 32,
        keySizeMin: 0x100,
        keySizeMax: 0x100,
    };
    exports.CRYPTO_ALGORITHMS = { EXTERNAL, RC4, AES_128, AES_192, AES_256 };
});
define("src/codec-handler/handlers/office/HashAlgorithm", ["require", "exports"], function (require, exports) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.HASH_ALGORITHMS = void 0;
    const EXTERNAL = { id: 0 };
    const SHA1 = { id: 0x8004 };
    exports.HASH_ALGORITHMS = { EXTERNAL, SHA1 };
});
define("src/codec-handler/handlers/office/EncryptionHeader", ["require", "exports", "src/util", "src/codec-handler/handlers/office/CryptoAlgorithm", "src/codec-handler/handlers/office/HashAlgorithm"], function (require, exports, util_js_8, CryptoAlgorithm_js_1, HashAlgorithm_js_1) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.EncryptionHeaderFlags = void 0;
    exports.parseEncryptionHeader = parseEncryptionHeader;
    exports.isFlagSet = isFlagSet;
    const FLAGS_OFFSET = 0;
    const CRYPTO_OFFSET = 8;
    const HASH_OFFSET = 12;
    const KEY_SIZE_OFFSET = 16;
    exports.EncryptionHeaderFlags = {
        FCRYPTO_API_FLAG: 0x04,
        FDOC_PROPS_FLAG: 0x08,
        FEXTERNAL_FLAG: 0x10,
        FAES_FLAG: 0x20,
    };
    function parseEncryptionHeader(buffer, validCryptoAlgorithms, validHashAlgorithm) {
        const flags = buffer.readInt32LE(FLAGS_OFFSET);
        const cryptoAlgorithm = getCryptoAlgorithm(buffer.readInt32LE(CRYPTO_OFFSET), flags);
        const hashAlgorithm = getHashAlgorithm(buffer.readInt32LE(HASH_OFFSET), flags);
        const keySize = getKeySize(buffer.readInt32LE(KEY_SIZE_OFFSET), cryptoAlgorithm, getCSPName(buffer.slice(32)));
        if (!validCryptoAlgorithms.includes(cryptoAlgorithm)) {
            throw new Error("Invalid encryption algorithm");
        }
        if (!validHashAlgorithm.includes(hashAlgorithm)) {
            throw new Error("Invalid hash algorithm");
        }
        if (!(0, util_js_8.isInRange)(cryptoAlgorithm.keySizeMin, cryptoAlgorithm.keySizeMax, keySize)) {
            throw new Error("Invalid key size");
        }
        if (keySize % 8 !== 0) {
            throw new Error("Key size must be multiple of 8");
        }
        return {
            cryptoAlgorithm,
            hashAlgorithm,
            keySize,
        };
    }
    function getCryptoAlgorithm(id, flags) {
        if (id === CryptoAlgorithm_js_1.CRYPTO_ALGORITHMS.EXTERNAL.id) {
            if (isFlagSet(flags, exports.EncryptionHeaderFlags.FEXTERNAL_FLAG)) {
                return CryptoAlgorithm_js_1.CRYPTO_ALGORITHMS.EXTERNAL;
            }
            if (isFlagSet(flags, exports.EncryptionHeaderFlags.FCRYPTO_API_FLAG)) {
                if (isFlagSet(flags, exports.EncryptionHeaderFlags.FAES_FLAG)) {
                    return CryptoAlgorithm_js_1.CRYPTO_ALGORITHMS.AES_128;
                }
                else {
                    return CryptoAlgorithm_js_1.CRYPTO_ALGORITHMS.RC4;
                }
            }
            throw new Error("Unsupported encryption algorithm");
        }
        const algorithm = Object.values(CryptoAlgorithm_js_1.CRYPTO_ALGORITHMS).find((alg) => alg.id === id);
        if (algorithm) {
            return algorithm;
        }
        throw new Error("Unsupported encryption algorithm");
    }
    function getHashAlgorithm(id, flags) {
        if (id === HashAlgorithm_js_1.HASH_ALGORITHMS.EXTERNAL.id) {
            if (isFlagSet(flags, exports.EncryptionHeaderFlags.FEXTERNAL_FLAG)) {
                return HashAlgorithm_js_1.HASH_ALGORITHMS.EXTERNAL;
            }
            return HashAlgorithm_js_1.HASH_ALGORITHMS.SHA1;
        }
        const algorithm = Object.values(HashAlgorithm_js_1.HASH_ALGORITHMS).find((alg) => alg.id === id);
        if (algorithm) {
            return algorithm;
        }
        throw new Error("Unsupported hash algorithm");
    }
    function getCSPName(buffer) {
        const str = buffer.toString("utf16le");
        return str.slice(0, str.length - 1);
    }
    function getKeySize(keySize, algorithm, cspName) {
        if (keySize !== 0) {
            return keySize;
        }
        if (algorithm === CryptoAlgorithm_js_1.CRYPTO_ALGORITHMS.RC4) {
            const cspLowerTrimmed = cspName.trim().toLowerCase();
            if (cspLowerTrimmed.length === 0 || cspLowerTrimmed.includes(" base ")) {
                return 0x28;
            }
            else {
                return 0x80;
            }
        }
        return 0;
    }
    function isFlagSet(flagValue, flagMask) {
        return (flagValue & flagMask) !== 0;
    }
});
define("src/codec-handler/handlers/office/EncryptionVerifier", ["require", "exports"], function (require, exports) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.parseEncryptionVerifier = parseEncryptionVerifier;
    const SALT_SIZE_OFFSET = 138;
    const SALT_OFFSET = 142;
    const ENC_VERIFIER_SIZE = 16;
    const SALT_SIZE = 16;
    function parseEncryptionVerifier(encryptionProvider, cryptoAlgorithm) {
        const saltSize = encryptionProvider.readInt32LE(SALT_SIZE_OFFSET);
        if (saltSize !== SALT_SIZE) {
            throw new Error("Wrong salt size");
        }
        const salt = encryptionProvider.slice(SALT_OFFSET, SALT_OFFSET + SALT_SIZE);
        const encryptionVerifierOffset = SALT_OFFSET + SALT_SIZE;
        const verifierHashSizeOffset = encryptionVerifierOffset + ENC_VERIFIER_SIZE;
        const verifierHashOffset = verifierHashSizeOffset + 4;
        const encryptionVerifier = encryptionProvider.slice(encryptionVerifierOffset, verifierHashSizeOffset);
        const encryptionVerifierHashSize = encryptionProvider.readInt32LE(verifierHashSizeOffset);
        const encryptionVerifierHash = encryptionProvider.slice(verifierHashOffset, verifierHashOffset + cryptoAlgorithm.encryptionVerifierHashLength);
        return { salt, encryptionVerifier, encryptionVerifierHash, encryptionVerifierHashSize };
    }
});
define("src/codec-handler/handlers/office/rc4-cryptoapi", ["require", "exports", "src/crypto/index", "src/util", "src/codec-handler/util", "src/codec-handler/handlers/office/CryptoAlgorithm", "src/codec-handler/handlers/office/EncryptionHeader", "src/codec-handler/handlers/office/EncryptionVerifier", "src/codec-handler/handlers/office/HashAlgorithm"], function (require, exports, index_js_5, util_js_9, util_js_10, CryptoAlgorithm_js_2, EncryptionHeader_js_1, EncryptionVerifier_js_1, HashAlgorithm_js_2) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.createRC4CryptoAPICodecHandler = createRC4CryptoAPICodecHandler;
    const VALID_CRYPTO_ALGORITHMS = [CryptoAlgorithm_js_2.CRYPTO_ALGORITHMS.RC4];
    const VALID_HASH_ALGORITHMS = [HashAlgorithm_js_2.HASH_ALGORITHMS.SHA1];
    function createRC4CryptoAPICodecHandler(encodingKey, encryptionProvider, password) {
        const headerLength = encryptionProvider.readInt32LE(8);
        const headerBuffer = encryptionProvider.slice(12, 12 + headerLength);
        const encryptionHeader = (0, EncryptionHeader_js_1.parseEncryptionHeader)(headerBuffer, VALID_CRYPTO_ALGORITHMS, VALID_HASH_ALGORITHMS);
        const encryptionVerifier = (0, EncryptionVerifier_js_1.parseEncryptionVerifier)(encryptionProvider, encryptionHeader.cryptoAlgorithm);
        const baseHash = (0, index_js_5.hash)("sha1", [encryptionVerifier.salt, password]);
        const decryptPage = (pageBuffer, pageIndex) => {
            const pageEncodingKey = (0, util_js_10.getPageEncodingKey)(encodingKey, pageIndex);
            const encryptionKey = getEncryptionKey(encryptionHeader, baseHash, pageEncodingKey);
            return (0, index_js_5.decryptRC4)(encryptionKey, pageBuffer);
        };
        return {
            decryptPage,
            verifyPassword: () => {
                const encryptionKey = getEncryptionKey(encryptionHeader, baseHash, (0, util_js_9.intToBuffer)(0));
                const rc4Decrypter = (0, index_js_5.createRC4Decrypter)(encryptionKey);
                const verifier = rc4Decrypter(encryptionVerifier.encryptionVerifier);
                const verifierHash = (0, util_js_9.fixBufferLength)(rc4Decrypter(encryptionVerifier.encryptionVerifierHash), encryptionVerifier.encryptionVerifierHashSize);
                const testHash = (0, util_js_9.fixBufferLength)((0, index_js_5.hash)("sha1", [verifier]), encryptionVerifier.encryptionVerifierHashSize);
                return verifierHash.equals(testHash);
            },
        };
    }
    function getEncryptionKey(header, baseHash, data) {
        const key = (0, index_js_5.hash)("sha1", [baseHash, data], (0, util_js_9.roundToFullByte)(header.keySize));
        if (header.keySize === 40) {
            return key.slice(0, (0, util_js_9.roundToFullByte)(128));
        }
        return key;
    }
});
define("src/codec-handler/handlers/office/index", ["require", "exports", "src/util", "src/codec-handler/handlers/identity", "src/codec-handler/handlers/office/agile/index", "src/codec-handler/handlers/office/EncryptionHeader", "src/codec-handler/handlers/office/rc4-cryptoapi"], function (require, exports, util_js_11, identity_js_2, index_js_6, EncryptionHeader_js_2, rc4_cryptoapi_js_1) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.createOfficeCodecHandler = createOfficeCodecHandler;
    const MAX_PASSWORD_LENGTH = 255;
    const CRYPT_STRUCTURE_OFFSET = 0x299;
    const KEY_OFFSET = 0x3e;
    const KEY_SIZE = 4;
    function createOfficeCodecHandler(databaseDefinitionPage, password) {
        const encodingKey = databaseDefinitionPage.slice(KEY_OFFSET, KEY_OFFSET + KEY_SIZE);
        if ((0, util_js_11.isEmptyBuffer)(encodingKey)) {
            return (0, identity_js_2.createIdentityHandler)();
        }
        const passwordBuffer = Buffer.from(password.substring(0, MAX_PASSWORD_LENGTH), "utf16le");
        const infoLength = databaseDefinitionPage.readUInt16LE(CRYPT_STRUCTURE_OFFSET);
        const encryptionProviderBuffer = databaseDefinitionPage.slice(CRYPT_STRUCTURE_OFFSET + 2, CRYPT_STRUCTURE_OFFSET + 2 + infoLength);
        const version = `${encryptionProviderBuffer.readUInt16LE(0)}.${encryptionProviderBuffer.readUInt16LE(2)}`;
        switch (version) {
            case "4.4":
                return (0, index_js_6.createAgileCodecHandler)(encodingKey, encryptionProviderBuffer, passwordBuffer);
            case "4.3":
            case "3.3":
                throw new Error("Extensible encryption provider is not supported");
            case "4.2":
            case "3.2":
            case "2.2": {
                const flags = encryptionProviderBuffer.readInt32LE(4);
                if ((0, EncryptionHeader_js_2.isFlagSet)(flags, EncryptionHeader_js_2.EncryptionHeaderFlags.FCRYPTO_API_FLAG)) {
                    if ((0, EncryptionHeader_js_2.isFlagSet)(flags, EncryptionHeader_js_2.EncryptionHeaderFlags.FAES_FLAG)) {
                        throw new Error("Not implemented yet");
                    }
                    else {
                        try {
                            return (0, rc4_cryptoapi_js_1.createRC4CryptoAPICodecHandler)(encodingKey, encryptionProviderBuffer, passwordBuffer);
                        }
                        catch (e) {
                        }
                        throw new Error("Not implemented yet");
                    }
                }
                else {
                    throw new Error("Unknown encryption");
                }
            }
            case "1.1":
                throw new Error("Not implemented yet");
            default:
                throw new Error(`Unsupported encryption provider: ${version}`);
        }
    }
});
define("src/codec-handler/create", ["require", "exports", "src/JetFormat/index", "src/codec-handler/handlers/identity", "src/codec-handler/handlers/jet", "src/codec-handler/handlers/office/index"], function (require, exports, index_js_7, identity_js_3, jet_js_1, index_js_8) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.createCodecHandler = createCodecHandler;
    function createCodecHandler(databaseDefinitionPage, password) {
        const format = (0, index_js_7.getJetFormat)(databaseDefinitionPage);
        switch (format.codecType) {
            case 0:
                return (0, jet_js_1.createJetCodecHandler)(databaseDefinitionPage);
            case 2:
                return (0, index_js_8.createOfficeCodecHandler)(databaseDefinitionPage, password);
            default:
                return (0, identity_js_3.createIdentityHandler)();
        }
    }
});
define("src/codec-handler/index", ["require", "exports", "src/codec-handler/create", "src/codec-handler/types"], function (require, exports, create_js_1, types_js_2) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.createCodecHandler = void 0;
    Object.defineProperty(exports, "createCodecHandler", { enumerable: true, get: function () { return create_js_1.createCodecHandler; } });
    __exportStar(types_js_2, exports);
});
define("src/data/datetime", ["require", "exports"], function (require, exports) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.readDateTime = readDateTime;
    function readDateTime(buffer) {
        const td = buffer.readDoubleLE();
        const daysDiff = 25569;
        return new Date(Math.round((td - daysDiff) * 86400 * 1000));
    }
});
define("src/PageType", ["require", "exports"], function (require, exports) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.assertPageType = assertPageType;
    function assertPageType(buffer, pageType) {
        if (buffer[0] !== pageType) {
            throw new Error(`Wrong page type. Expected ${pageType} but received ${buffer[0]}.`);
        }
    }
});
define("src/dependencies/iconv-lite/index", ["require", "exports"], function (require, exports) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.decodeWindows1252 = decodeWindows1252;
    const ASCII_CHARS = Array.from({ length: 128 })
        .map((_, i) => String.fromCharCode(i))
        .join("");
    const WINDOWS_1252_CHARS = "€�‚ƒ„…†‡ˆ‰Š‹Œ�Ž��‘’“”•–—˜™š›œ�žŸ ¡¢£¤¥¦§¨©ª«¬­®¯°±²³´µ¶·¸¹º»¼½¾¿ÀÁÂÃÄÅÆÇÈÉÊËÌÍÎÏÐÑÒÓÔÕÖ×ØÙÚÛÜÝÞßàáâãäåæçèéêëìíîïðñòóôõö÷øùúûüýþÿ";
    function decodeWindows1252(buffer) {
        const chars = `${ASCII_CHARS}${WINDOWS_1252_CHARS}`;
        const charsBuffer = Buffer.from(chars, "ucs2");
        const result = Buffer.alloc(buffer.length * 2);
        for (let i = 0; i < buffer.length; ++i) {
            const index = buffer[i] * 2;
            result[i * 2] = charsBuffer[index];
            result[i * 2 + 1] = charsBuffer[index + 1];
        }
        return result.toString("ucs2");
    }
});
define("src/unicodeCompression", ["require", "exports", "src/dependencies/iconv-lite/index"], function (require, exports, index_js_9) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.uncompressText = uncompressText;
    function uncompressText(buffer, format) {
        if (format.textEncoding === "unknown") {
            return (0, index_js_9.decodeWindows1252)(buffer);
        }
        if (buffer.length <= 2 || (buffer.readUInt8(0) & 0xff) !== 0xff || (buffer.readUInt8(1) & 0xff) !== 0xfe) {
            return buffer.toString("ucs-2");
        }
        let compressedMode = true;
        let curPos = 2;
        const uncompressedBuffer = Buffer.alloc((buffer.length - curPos) * 2);
        let uncompressedBufferPos = 0;
        while (curPos < buffer.length) {
            if (buffer.readUInt8(curPos) === 0) {
                compressedMode = !compressedMode;
                curPos++;
            }
            else if (compressedMode) {
                uncompressedBuffer[uncompressedBufferPos++] = buffer.readUInt8(curPos++);
                uncompressedBuffer[uncompressedBufferPos++] = 0;
            }
            else if (buffer.length - curPos >= 2) {
                uncompressedBuffer[uncompressedBufferPos++] = buffer.readUInt8(curPos++);
                uncompressedBuffer[uncompressedBufferPos++] = buffer.readUInt8(curPos++);
            }
            else {
                break;
            }
        }
        return uncompressedBuffer.slice(0, uncompressedBufferPos).toString("ucs-2");
    }
});
define("src/Database", ["require", "exports", "src/codec-handler/index", "src/crypto/index", "src/data/datetime", "src/JetFormat/index", "src/PageType", "src/unicodeCompression", "src/util"], function (require, exports, index_js_10, index_js_11, datetime_js_1, index_js_12, PageType_js_1, unicodeCompression_js_1, util_js_12) {
    "use strict";
    var _Database_instances, _Database_buffer, _Database_format, _Database_codecHandler, _Database_databaseDefinitionPage, _Database_getPasswordMask;
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.Database = void 0;
    const PASSWORD_OFFSET = 0x42;
    class Database {
        constructor(buffer, password) {
            _Database_instances.add(this);
            _Database_buffer.set(this, void 0);
            _Database_format.set(this, void 0);
            _Database_codecHandler.set(this, void 0);
            _Database_databaseDefinitionPage.set(this, void 0);
            __classPrivateFieldSet(this, _Database_buffer, buffer, "f");
            (0, PageType_js_1.assertPageType)(__classPrivateFieldGet(this, _Database_buffer, "f"), 0);
            __classPrivateFieldSet(this, _Database_format, (0, index_js_12.getJetFormat)(__classPrivateFieldGet(this, _Database_buffer, "f")), "f");
            __classPrivateFieldSet(this, _Database_databaseDefinitionPage, Buffer.alloc(__classPrivateFieldGet(this, _Database_format, "f").pageSize), "f");
            __classPrivateFieldGet(this, _Database_buffer, "f").copy(__classPrivateFieldGet(this, _Database_databaseDefinitionPage, "f"), 0, 0, __classPrivateFieldGet(this, _Database_format, "f").pageSize);
            decryptHeader(__classPrivateFieldGet(this, _Database_databaseDefinitionPage, "f"), __classPrivateFieldGet(this, _Database_format, "f"));
            __classPrivateFieldSet(this, _Database_codecHandler, (0, index_js_10.createCodecHandler)(__classPrivateFieldGet(this, _Database_databaseDefinitionPage, "f"), password), "f");
            if (!__classPrivateFieldGet(this, _Database_codecHandler, "f").verifyPassword()) {
                throw new Error("Wrong password");
            }
        }
        get format() {
            return __classPrivateFieldGet(this, _Database_format, "f");
        }
        getPassword() {
            let passwordBuffer = __classPrivateFieldGet(this, _Database_databaseDefinitionPage, "f").slice(PASSWORD_OFFSET, PASSWORD_OFFSET + __classPrivateFieldGet(this, _Database_format, "f").databaseDefinitionPage.passwordSize);
            const mask = __classPrivateFieldGet(this, _Database_instances, "m", _Database_getPasswordMask).call(this);
            if (mask !== null) {
                passwordBuffer = (0, util_js_12.xor)(passwordBuffer, mask);
            }
            if ((0, util_js_12.isEmptyBuffer)(passwordBuffer)) {
                return null;
            }
            let password = (0, unicodeCompression_js_1.uncompressText)(passwordBuffer, __classPrivateFieldGet(this, _Database_format, "f"));
            const nullCharIndex = password.indexOf("\0");
            if (nullCharIndex >= 0) {
                password = password.slice(0, nullCharIndex);
            }
            return password;
        }
        getCreationDate() {
            if (__classPrivateFieldGet(this, _Database_format, "f").databaseDefinitionPage.creationDateOffset === null) {
                return null;
            }
            const creationDateBuffer = __classPrivateFieldGet(this, _Database_databaseDefinitionPage, "f").slice(__classPrivateFieldGet(this, _Database_format, "f").databaseDefinitionPage.creationDateOffset, __classPrivateFieldGet(this, _Database_format, "f").databaseDefinitionPage.creationDateOffset + 8);
            return (0, datetime_js_1.readDateTime)(creationDateBuffer);
        }
        getDefaultSortOrder() {
            const value = __classPrivateFieldGet(this, _Database_databaseDefinitionPage, "f").readUInt16LE(__classPrivateFieldGet(this, _Database_format, "f").databaseDefinitionPage.defaultSortOrder.offset + 3);
            if (value === 0) {
                return __classPrivateFieldGet(this, _Database_format, "f").defaultSortOrder;
            }
            let version = __classPrivateFieldGet(this, _Database_format, "f").defaultSortOrder.version;
            if (__classPrivateFieldGet(this, _Database_format, "f").databaseDefinitionPage.defaultSortOrder.size == 4) {
                version = __classPrivateFieldGet(this, _Database_databaseDefinitionPage, "f").readUInt8(__classPrivateFieldGet(this, _Database_format, "f").databaseDefinitionPage.defaultSortOrder.offset + 3);
            }
            return Object.freeze({ value, version });
        }
        getPage(page) {
            if (page === 0) {
                return __classPrivateFieldGet(this, _Database_databaseDefinitionPage, "f");
            }
            const offset = page * __classPrivateFieldGet(this, _Database_format, "f").pageSize;
            if (__classPrivateFieldGet(this, _Database_buffer, "f").length < offset) {
                throw new Error(`Page ${page} does not exist`);
            }
            const pageBuffer = __classPrivateFieldGet(this, _Database_buffer, "f").slice(offset, offset + __classPrivateFieldGet(this, _Database_format, "f").pageSize);
            return __classPrivateFieldGet(this, _Database_codecHandler, "f").decryptPage(pageBuffer, page);
        }
        findPageRow(pageRow) {
            const page = pageRow >> 8;
            const row = pageRow & 0xff;
            const pageBuffer = this.getPage(page);
            return this.findRow(pageBuffer, row);
        }
        findRow(pageBuffer, row) {
            const rco = __classPrivateFieldGet(this, _Database_format, "f").dataPage.recordCountOffset;
            if (row > 1000) {
                throw new Error("Cannot read rows > 1000");
            }
            const start = pageBuffer.readUInt16LE(rco + 2 + row * 2);
            const nextStart = row === 0 ? __classPrivateFieldGet(this, _Database_format, "f").pageSize : pageBuffer.readUInt16LE(rco + row * 2);
            return pageBuffer.slice(start, nextStart);
        }
    }
    exports.Database = Database;
    _Database_buffer = new WeakMap(), _Database_format = new WeakMap(), _Database_codecHandler = new WeakMap(), _Database_databaseDefinitionPage = new WeakMap(), _Database_instances = new WeakSet(), _Database_getPasswordMask = function _Database_getPasswordMask() {
        if (__classPrivateFieldGet(this, _Database_format, "f").databaseDefinitionPage.creationDateOffset === null) {
            return null;
        }
        const mask = Buffer.alloc(__classPrivateFieldGet(this, _Database_format, "f").databaseDefinitionPage.passwordSize);
        const dateValue = __classPrivateFieldGet(this, _Database_databaseDefinitionPage, "f").readDoubleLE(__classPrivateFieldGet(this, _Database_format, "f").databaseDefinitionPage.creationDateOffset);
        mask.writeInt32LE(Math.floor(dateValue));
        for (let i = 0; i < mask.length; ++i) {
            mask[i] = mask[i % 4];
        }
        return mask;
    };
    const ENCRYPTION_START = 0x18;
    const ENCRYPTION_KEY = [0xc7, 0xda, 0x39, 0x6b];
    function decryptHeader(buffer, format) {
        const decryptedBuffer = (0, index_js_11.decryptRC4)(Buffer.from(ENCRYPTION_KEY), buffer.slice(ENCRYPTION_START, ENCRYPTION_START + format.databaseDefinitionPage.encryptedSize));
        decryptedBuffer.copy(buffer, ENCRYPTION_START);
    }
});
define("src/SysObject", ["require", "exports"], function (require, exports) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.SysObjectTypes = void 0;
    exports.isSysObjectType = isSysObjectType;
    exports.isSystemObject = isSystemObject;
    exports.SysObjectTypes = {
        Form: 0x00,
        Table: 0x01,
        Macro: 0x02,
        SystemTable: 0x03,
        Report: 0x04,
        Query: 0x05,
        LinkedTable: 0x06,
        Module: 0x07,
        Relationship: 0x08,
        DatabaseProperty: 0x0b,
    };
    function isSysObjectType(typeValue) {
        return Object.values(exports.SysObjectTypes).includes(typeValue);
    }
    const SYSTEM_OBJECT_FLAG = 0x80000000;
    const ALT_SYSTEM_OBJECT_FLAG = 0x02;
    const SYSTEM_OBJECT_FLAGS = SYSTEM_OBJECT_FLAG | ALT_SYSTEM_OBJECT_FLAG;
    function isSystemObject(o) {
        return (o.flags & SYSTEM_OBJECT_FLAGS) !== 0;
    }
});
define("src/data/bigint", ["require", "exports"], function (require, exports) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.readBigInt = readBigInt;
    function readBigInt(buffer) {
        return buffer.readBigInt64LE();
    }
});
define("src/data/binary", ["require", "exports"], function (require, exports) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.readBinary = readBinary;
    function readBinary(buffer) {
        const result = Buffer.alloc(buffer.length);
        buffer.copy(result);
        return result;
    }
});
define("src/data/byte", ["require", "exports"], function (require, exports) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.readByte = readByte;
    function readByte(buffer) {
        return buffer.readUInt8();
    }
});
define("src/data/complex/attachment", ["require", "exports", "src/environment/index"], function (require, exports, index_js_13) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.decodeAttachmentFileData = decodeAttachmentFileData;
    const DATA_TYPES = {
        RAW: 0,
        COMPRESSED: 1,
    };
    function decodeAttachmentFileData(buffer) {
        if (buffer.length < 8) {
            throw new Error("Unknown encoded attachment data format");
        }
        const typeFlag = buffer.readInt32LE(0);
        const dataLen = buffer.readInt32LE(4);
        let content = buffer.subarray(8);
        switch (typeFlag) {
            case DATA_TYPES.COMPRESSED:
                content = index_js_13.environment.inflate(content);
                break;
            case DATA_TYPES.RAW:
                break;
            default:
                throw new Error(`Unknown encoded attachment data type ${typeFlag}`);
        }
        if (content.length < 4) {
            throw new Error("Invalid attachment content header");
        }
        const headerLen = content.readInt32LE(0);
        if (headerLen < 4 || headerLen > content.length) {
            throw new Error("Invalid attachment header length");
        }
        const payloadEnd = Math.min(dataLen, content.length);
        if (headerLen >= payloadEnd) {
            throw new Error("Invalid attachment header length");
        }
        return content.subarray(headerLen, payloadEnd);
    }
});
define("src/systemTables", ["require", "exports", "src/Table"], function (require, exports, Table_js_1) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.getMSysObjectsTable = getMSysObjectsTable;
    function getMSysObjectsTable(database) {
        return new Table_js_1.Table("MSysObjects", database, 2);
    }
});
define("src/data/complex/complexColumnsData", ["require", "exports", "src/systemTables", "src/Table", "src/util"], function (require, exports, systemTables_js_1, Table_js_2, util_js_13) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.getComplexColumnsData = getComplexColumnsData;
    const MSYS_COMPLEX_COLUMNS_TABLE = "MSysComplexColumns";
    function getMsysComplexColumnsPage(database) {
        const msysObjectsData = (0, systemTables_js_1.getMSysObjectsTable)(database).getData({
            columns: ["Id", "Name"],
        });
        const complexColRow = msysObjectsData.find((r) => r.Name === MSYS_COMPLEX_COLUMNS_TABLE);
        if (!complexColRow) {
            throw new Error(`MSysComplexColumns table not found in MSysObjects table`);
        }
        return (0, util_js_13.maskTableId)(complexColRow.Id);
    }
    function getComplexColumnsData(database) {
        const msysComplexColumnsPage = getMsysComplexColumnsPage(database);
        const msysComplexColumns = new Table_js_2.Table(MSYS_COMPLEX_COLUMNS_TABLE, database, msysComplexColumnsPage);
        return msysComplexColumns.getData();
    }
});
define("src/data/complex/utils", ["require", "exports", "src/data/complex/complexColumnsData", "src/systemTables", "src/util"], function (require, exports, complexColumnsData_js_1, systemTables_js_2, util_js_14) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.resolveFlatTableForComplexColumn = resolveFlatTableForComplexColumn;
    function resolveFlatTableForComplexColumn(database, column) {
        const msysObjectsData = (0, systemTables_js_2.getMSysObjectsTable)(database).getData({
            columns: ["Id", "Name"],
        });
        const complexColsData = (0, complexColumnsData_js_1.getComplexColumnsData)(database);
        const tableDefPageMasked = (0, util_js_14.maskTableId)(column.complex.tableDefinitionPage);
        for (const row of complexColsData) {
            const rowFlatTableId = row.FlatTableID;
            if (!rowFlatTableId) {
                continue;
            }
            const rowConceptualTableId = row.ConceptualTableID;
            const tableMatch = typeof rowConceptualTableId === "number" && rowConceptualTableId === tableDefPageMasked;
            if (!tableMatch) {
                continue;
            }
            const complexTypeIdMatch = typeof row.ComplexTypeObjectID === "number" && row.ComplexTypeObjectID === column.complex.typeId;
            const complexIdMatch = typeof row.ComplexID === "number" && row.ComplexID === column.complex.typeId;
            const columnNameMatch = typeof row.ColumnName === "string" && row.ColumnName.toLowerCase() === column.name.toLowerCase();
            if (!complexTypeIdMatch && !complexIdMatch && !columnNameMatch) {
                continue;
            }
            const flatTableId = (0, util_js_14.maskTableId)(rowFlatTableId);
            const flatTableRow = msysObjectsData.find((r) => (0, util_js_14.maskTableId)(r.Id) === flatTableId);
            if (!flatTableRow) {
                throw new Error(`Flat table not found for complex column ${column.name}`);
            }
            return {
                tableName: flatTableRow.Name,
                firstPage: flatTableId,
            };
        }
        throw new Error(`Flat table not found for complex column ${column.name}`);
    }
});
define("src/data/complex/index", ["require", "exports", "src/Table", "src/types", "src/data/complex/attachment", "src/data/complex/utils"], function (require, exports, Table_js_3, types_js_3, attachment_js_1, utils_js_1) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.readComplex = readComplex;
    const ATTACHMENT_TYPE_COLUMN_NAMES = new Set([
        "FileName",
        "FileType",
        "FileData",
        "FileURL",
        "FileTimeStamp",
        "FileFlags",
    ]);
    function readComplex(buffer, column, database) {
        try {
            const complexTypeId = column.complex?.typeId;
            const tableDefinitionPage = column.complex?.tableDefinitionPage;
            if (complexTypeId === undefined || tableDefinitionPage === undefined) {
                throw new Error("Complex column is not valid");
            }
            const complexColumnDefinition = {
                ...column,
                complex: {
                    typeId: complexTypeId,
                    tableDefinitionPage,
                },
            };
            const foreignKey = buffer.readInt32LE(0);
            if (foreignKey <= 0) {
                throw new Error("Foreign key value is not valid");
            }
            const { tableName: flatTableName, firstPage: flatTableFirstPage } = (0, utils_js_1.resolveFlatTableForComplexColumn)(database, complexColumnDefinition);
            const flatTable = new Table_js_3.Table(flatTableName, database, flatTableFirstPage);
            const foreignKeyColumn = flatTable
                .getColumns()
                .find((c) => c.type === types_js_3.ColumnTypes.Long && !c.autoLong && !ATTACHMENT_TYPE_COLUMN_NAMES.has(c.name));
            if (!foreignKeyColumn) {
                throw new Error("Foreign key column not found");
            }
            const flatData = flatTable.getData();
            const matchingRows = flatData.filter((row) => row[foreignKeyColumn.name] === foreignKey);
            return matchingRows.map((row) => {
                const attachment = {
                    name: row.FileName,
                    type: row.FileType,
                    data: (0, attachment_js_1.decodeAttachmentFileData)(row.FileData),
                };
                if (row.FileURL) {
                    attachment.url = row.FileURL;
                }
                if (row.FileTimeStamp) {
                    attachment.timestamp = row.FileTimeStamp;
                }
                if (row.FileFlags) {
                    attachment.flags = row.FileFlags;
                }
                return attachment;
            });
        }
        catch (error) {
            throw new Error("Failed to read complex column", { cause: error });
        }
    }
});
define("src/array", ["require", "exports"], function (require, exports) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.doCarry = doCarry;
    exports.multiplyArray = multiplyArray;
    exports.addArray = addArray;
    exports.toArray = toArray;
    function doCarry(values) {
        const result = [...values];
        const length = result.length;
        for (let i = 0; i < length - 1; ++i) {
            result[i + 1] += Math.floor(result[i] / 10);
            result[i] %= 10;
        }
        result[length - 1] %= 10;
        return result;
    }
    function multiplyArray(a, b) {
        if (a.length !== b.length) {
            throw new Error("Array a and b must have the same length");
        }
        const result = new Array(a.length).fill(0);
        for (let i = 0; i < a.length; ++i) {
            if (a[i] === 0)
                continue;
            for (let j = 0; j < b.length; j++) {
                result[i + j] += a[i] * b[j];
            }
        }
        return doCarry(result.slice(0, a.length));
    }
    function addArray(a, b) {
        if (a.length !== b.length) {
            throw new Error("Array a and b must have the same length");
        }
        const length = a.length;
        const result = [];
        for (let i = 0; i < length; ++i) {
            result[i] = a[i] + b[i];
        }
        return doCarry(result);
    }
    function toArray(v, length) {
        return doCarry([v, ...new Array(length - 1).fill(0)]);
    }
});
define("src/data/util", ["require", "exports"], function (require, exports) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.buildValue = buildValue;
    function buildValue(array, scale, negative) {
        const length = array.length;
        let value = "";
        if (negative) {
            value += "-";
        }
        let top = length;
        while (top > 0 && top - 1 > scale && !array[top - 1]) {
            top--;
        }
        if (top === 0) {
            value += "0";
        }
        else {
            for (let i = top; i > 0; i--) {
                if (i === scale) {
                    value += ".";
                }
                value += array[i - 1].toString();
            }
        }
        return value;
    }
});
define("src/data/currency", ["require", "exports", "src/array", "src/data/util"], function (require, exports, array_js_1, util_js_15) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.readCurrency = readCurrency;
    const MAX_PRECISION = 20;
    function readCurrency(buffer) {
        const bytesCount = 8;
        const scale = 4;
        let product = (0, array_js_1.toArray)(0, MAX_PRECISION);
        let multiplier = (0, array_js_1.toArray)(1, MAX_PRECISION);
        const bytes = buffer.slice(0, bytesCount);
        let negative = false;
        if (bytes[bytesCount - 1] & 0x80) {
            negative = true;
            for (let i = 0; i < bytesCount; ++i) {
                bytes[i] = ~bytes[i];
            }
            for (let i = 0; i < bytesCount; ++i) {
                ++bytes[i];
                if (bytes[i] != 0) {
                    break;
                }
            }
        }
        for (const byte of bytes) {
            product = (0, array_js_1.addArray)(product, (0, array_js_1.multiplyArray)(multiplier, (0, array_js_1.toArray)(byte, MAX_PRECISION)));
            multiplier = (0, array_js_1.multiplyArray)(multiplier, (0, array_js_1.toArray)(256, MAX_PRECISION));
        }
        return (0, util_js_15.buildValue)(product, scale, negative);
    }
});
define("src/data/datetimextended", ["require", "exports"], function (require, exports) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.readDateTimeExtended = readDateTimeExtended;
    const DAYS_START = 0;
    const DAYS_LENGTH = 19;
    const SECONDS_START = DAYS_START + DAYS_LENGTH + 1;
    const SECONDS_LENGTH = 12;
    const NANOS_START = SECONDS_START + SECONDS_LENGTH;
    const NANOS_LENGTH = 7;
    function readDateTimeExtended(buffer) {
        const days = parseBigInt(buffer.slice(DAYS_START, DAYS_START + DAYS_LENGTH));
        const seconds = parseBigInt(buffer.slice(SECONDS_START, SECONDS_START + SECONDS_LENGTH));
        const nanos = parseBigInt(buffer.slice(NANOS_START, NANOS_START + NANOS_LENGTH)) * 100n;
        return format(days, seconds, nanos);
    }
    function parseBigInt(buffer) {
        return BigInt(buffer.toString("ascii"));
    }
    function format(days, seconds, nanos) {
        const date = new Date(0);
        date.setUTCFullYear(1);
        date.setUTCDate(date.getUTCDate() + Number(days));
        date.setUTCSeconds(date.getUTCSeconds() + Number(seconds));
        let result = "";
        result += date.getFullYear().toString().padStart(4, "0");
        result += `.${(date.getUTCMonth() + 1).toString().padStart(2, "0")}`;
        result += `.${date.getUTCDate().toString().padStart(2, "0")}`;
        result += ` ${date.getUTCHours().toString().padStart(2, "0")}`;
        result += `:${date.getUTCMinutes().toString().padStart(2, "0")}`;
        result += `:${date.getUTCSeconds().toString().padStart(2, "0")}`;
        result += `.${nanos.toString().padStart(9, "0")}`;
        return result;
    }
});
define("src/data/double", ["require", "exports"], function (require, exports) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.readDouble = readDouble;
    function readDouble(buffer) {
        return buffer.readDoubleLE();
    }
});
define("src/data/float", ["require", "exports"], function (require, exports) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.readFloat = readFloat;
    function readFloat(buffer) {
        return buffer.readFloatLE();
    }
});
define("src/data/integer", ["require", "exports"], function (require, exports) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.readInteger = readInteger;
    function readInteger(buffer) {
        return buffer.readInt16LE();
    }
});
define("src/data/memo", ["require", "exports", "src/unicodeCompression"], function (require, exports, unicodeCompression_js_2) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.readMemo = readMemo;
    const TYPE_THIS_PAGE = 0x80;
    const TYPE_OTHER_PAGE = 0x40;
    const TYPE_OTHER_PAGES = 0x00;
    function readMemo(buffer, _col, database) {
        const memoLength = buffer.readUIntLE(0, 3);
        const type = buffer.readUInt8(3);
        switch (type) {
            case TYPE_THIS_PAGE: {
                const compressedText = buffer.slice(12, 12 + memoLength);
                return (0, unicodeCompression_js_2.uncompressText)(compressedText, database.format);
            }
            case TYPE_OTHER_PAGE: {
                const pageRow = buffer.readUInt32LE(4);
                const rowBuffer = database.findPageRow(pageRow);
                const compressedText = rowBuffer.slice(0, memoLength);
                return (0, unicodeCompression_js_2.uncompressText)(compressedText, database.format);
            }
            case TYPE_OTHER_PAGES: {
                let pageRow = buffer.readInt32LE(4);
                let memoDataBuffer = Buffer.alloc(0);
                do {
                    const rowBuffer = database.findPageRow(pageRow);
                    if (memoDataBuffer.length + rowBuffer.length - 4 > memoLength) {
                        break;
                    }
                    if (rowBuffer.length === 0) {
                        break;
                    }
                    memoDataBuffer = Buffer.concat([memoDataBuffer, rowBuffer.slice(4)]);
                    pageRow = rowBuffer.readInt32LE(0);
                } while (pageRow !== 0);
                const compressedText = memoDataBuffer.slice(0, memoLength);
                return (0, unicodeCompression_js_2.uncompressText)(compressedText, database.format);
            }
            default:
                throw new Error(`Unknown memo type ${type}`);
        }
    }
});
define("src/data/numeric", ["require", "exports", "src/array", "src/data/util"], function (require, exports, array_js_2, util_js_16) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.readNumeric = readNumeric;
    const MAX_PRECISION = 40;
    function readNumeric(buffer, column) {
        let product = (0, array_js_2.toArray)(0, MAX_PRECISION);
        let multiplier = (0, array_js_2.toArray)(1, MAX_PRECISION);
        const bytes = buffer.slice(1, 17);
        for (let i = 0; i < bytes.length; ++i) {
            const byte = bytes[12 - 4 * Math.floor(i / 4) + (i % 4)];
            product = (0, array_js_2.addArray)(product, (0, array_js_2.multiplyArray)(multiplier, (0, array_js_2.toArray)(byte, MAX_PRECISION)));
            multiplier = (0, array_js_2.multiplyArray)(multiplier, (0, array_js_2.toArray)(256, MAX_PRECISION));
        }
        const negative = !!(buffer[0] & 0x80);
        return (0, util_js_16.buildValue)(product, column.scale, negative);
    }
});
define("src/data/ole", ["require", "exports"], function (require, exports) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.readOLE = readOLE;
    const TYPES = {
        THIS_PAGE: 0x80,
        OTHER_PAGE: 0x40,
        OTHER_PAGES: 0x00,
    };
    function readOLE(buffer, _col, database) {
        const length = buffer.readUIntLE(0, 3);
        const type = buffer.readUInt8(3);
        switch (type) {
            case TYPES.THIS_PAGE: {
                return buffer.slice(12, 12 + length);
            }
            case TYPES.OTHER_PAGE: {
                const pageRow = buffer.readUInt32LE(4);
                const rowBuffer = database.findPageRow(pageRow);
                return rowBuffer.slice(0, length);
            }
            case TYPES.OTHER_PAGES: {
                let pageRow = buffer.readInt32LE(4);
                const result = Buffer.alloc(length);
                let offset = 0;
                do {
                    const rowBuffer = database.findPageRow(pageRow);
                    if (rowBuffer.length <= 4) {
                        break;
                    }
                    pageRow = rowBuffer.readUInt32LE(0);
                    const newChunk = rowBuffer.subarray(4);
                    newChunk.copy(result, offset);
                    offset += newChunk.length;
                } while (pageRow !== 0);
                return result.subarray(0, length);
            }
            default: {
                throw new Error(`Unknown OLE type ${type}`);
            }
        }
    }
});
define("src/data/repid", ["require", "exports"], function (require, exports) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.readRepID = readRepID;
    function readRepID(buffer) {
        return (buffer.slice(0, 4).swap32().toString("hex") +
            "-" +
            buffer.slice(4, 6).swap16().toString("hex") +
            "-" +
            buffer.slice(6, 8).swap16().toString("hex") +
            "-" +
            buffer.slice(8, 10).toString("hex") +
            "-" +
            buffer.slice(10, 16).toString("hex"));
    }
});
define("src/data/text", ["require", "exports", "src/unicodeCompression"], function (require, exports, unicodeCompression_js_3) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.readText = readText;
    function readText(buffer, _col, database) {
        return (0, unicodeCompression_js_3.uncompressText)(buffer, database.format);
    }
});
define("src/data/long", ["require", "exports"], function (require, exports) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.readLong = readLong;
    function readLong(buffer, _column, _database) {
        return buffer.readInt32LE(0);
    }
});
define("src/data/index", ["require", "exports", "src/types", "src/data/bigint", "src/data/binary", "src/data/byte", "src/data/complex/index", "src/data/currency", "src/data/datetime", "src/data/datetimextended", "src/data/double", "src/data/float", "src/data/integer", "src/data/memo", "src/data/numeric", "src/data/ole", "src/data/repid", "src/data/text", "src/data/long"], function (require, exports, types_js_4, bigint_js_1, binary_js_1, byte_js_1, index_js_14, currency_js_1, datetime_js_2, datetimextended_js_1, double_js_1, float_js_1, integer_js_1, memo_js_1, numeric_js_1, ole_js_1, repid_js_1, text_js_1, long_js_1) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.readFieldValue = readFieldValue;
    const readFnByColType = {
        [types_js_4.ColumnTypes.BigInt]: bigint_js_1.readBigInt,
        [types_js_4.ColumnTypes.Binary]: binary_js_1.readBinary,
        [types_js_4.ColumnTypes.Byte]: byte_js_1.readByte,
        [types_js_4.ColumnTypes.Complex]: index_js_14.readComplex,
        [types_js_4.ColumnTypes.Currency]: currency_js_1.readCurrency,
        [types_js_4.ColumnTypes.DateTime]: datetime_js_2.readDateTime,
        [types_js_4.ColumnTypes.DateTimeExtended]: datetimextended_js_1.readDateTimeExtended,
        [types_js_4.ColumnTypes.Double]: double_js_1.readDouble,
        [types_js_4.ColumnTypes.Float]: float_js_1.readFloat,
        [types_js_4.ColumnTypes.Integer]: integer_js_1.readInteger,
        [types_js_4.ColumnTypes.Long]: long_js_1.readLong,
        [types_js_4.ColumnTypes.Text]: text_js_1.readText,
        [types_js_4.ColumnTypes.Memo]: memo_js_1.readMemo,
        [types_js_4.ColumnTypes.Numeric]: numeric_js_1.readNumeric,
        [types_js_4.ColumnTypes.OLE]: ole_js_1.readOLE,
        [types_js_4.ColumnTypes.RepID]: repid_js_1.readRepID,
    };
    function readFieldValue(buffer, column, database) {
        if (column.type === types_js_4.ColumnTypes.Boolean) {
            throw new Error("readFieldValue does not handle type boolean");
        }
        const read = readFnByColType[column.type];
        if (!read) {
            return `Column type ${column.type} is currently not supported`;
        }
        return read(buffer, column, database);
    }
});
define("src/usage-map", ["require", "exports", "src/util", "src/PageType"], function (require, exports, util_js_17, PageType_js_2) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.findMapPages = findMapPages;
    function findMapPages(buffer, database) {
        switch (buffer[0]) {
            case 0x00:
                return findMapPages0(buffer);
            case 0x01:
                return findMapPages1(buffer, database);
            default:
                throw new Error("Unknown usage map type");
        }
    }
    function findMapPages0(buffer) {
        const pageStart = buffer.readUInt32LE(1);
        const bitmap = buffer.slice(5);
        return getPagesFromBitmap(bitmap, pageStart);
    }
    function findMapPages1(buffer, database) {
        const bitmapLength = (database.format.pageSize - 4) * 8;
        const mapCount = Math.floor((buffer.length - 1) / 4);
        const pages = [];
        for (let mapIndex = 0; mapIndex < mapCount; ++mapIndex) {
            const page = buffer.readUInt32LE(1 + mapIndex * 4);
            if (page === 0) {
                continue;
            }
            const pageBuffer = database.getPage(page);
            (0, PageType_js_2.assertPageType)(pageBuffer, 5);
            const bitmap = pageBuffer.slice(4);
            pages.push(...getPagesFromBitmap(bitmap, mapIndex * bitmapLength));
        }
        return pages;
    }
    function getPagesFromBitmap(bitmap, pageStart) {
        const pages = [];
        for (let i = 0; i < bitmap.length * 8; i++) {
            if ((0, util_js_17.getBitmapValue)(bitmap, i)) {
                pages.push(pageStart + i);
            }
        }
        return pages;
    }
});
define("src/Table", ["require", "exports", "src/index", "src/column", "src/data/index", "src/PageType", "src/unicodeCompression", "src/usage-map", "src/util"], function (require, exports, index_js_15, column_js_1, index_js_16, PageType_js_3, unicodeCompression_js_4, usage_map_js_1, util_js_18) {
    "use strict";
    var _Table_instances, _Table_name, _Table_database, _Table_firstDefinitionPage, _Table_definitionBuffer, _Table_dataPages, _Table_rowCount, _Table_columnCount, _Table_variableColumnCount, _Table_realIndexCount, _Table_getColumnDefinitions, _Table_getDataPage, _Table_getRecordOffsets, _Table_getDataFromPage;
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.Table = void 0;
    class Table {
        constructor(name, database, firstDefinitionPage) {
            _Table_instances.add(this);
            _Table_name.set(this, void 0);
            _Table_database.set(this, void 0);
            _Table_firstDefinitionPage.set(this, void 0);
            _Table_definitionBuffer.set(this, void 0);
            _Table_dataPages.set(this, void 0);
            _Table_rowCount.set(this, void 0);
            _Table_columnCount.set(this, void 0);
            _Table_variableColumnCount.set(this, void 0);
            _Table_realIndexCount.set(this, void 0);
            __classPrivateFieldSet(this, _Table_name, name, "f");
            __classPrivateFieldSet(this, _Table_database, database, "f");
            __classPrivateFieldSet(this, _Table_firstDefinitionPage, firstDefinitionPage, "f");
            let nextDefinitionPage = __classPrivateFieldGet(this, _Table_firstDefinitionPage, "f");
            let buffer;
            while (nextDefinitionPage > 0) {
                const curBuffer = __classPrivateFieldGet(this, _Table_database, "f").getPage(nextDefinitionPage);
                (0, PageType_js_3.assertPageType)(curBuffer, 2);
                if (!buffer) {
                    buffer = curBuffer;
                }
                else {
                    buffer = Buffer.concat([buffer, curBuffer.slice(8)]);
                }
                nextDefinitionPage = curBuffer.readUInt32LE(4);
            }
            if (!buffer) {
                throw new Error("Could not find table definition page");
            }
            __classPrivateFieldSet(this, _Table_definitionBuffer, buffer, "f");
            __classPrivateFieldSet(this, _Table_rowCount, __classPrivateFieldGet(this, _Table_definitionBuffer, "f").readUInt32LE(__classPrivateFieldGet(this, _Table_database, "f").format.tableDefinitionPage.rowCountOffset), "f");
            __classPrivateFieldSet(this, _Table_columnCount, __classPrivateFieldGet(this, _Table_definitionBuffer, "f").readUInt16LE(__classPrivateFieldGet(this, _Table_database, "f").format.tableDefinitionPage.columnCountOffset), "f");
            __classPrivateFieldSet(this, _Table_variableColumnCount, __classPrivateFieldGet(this, _Table_definitionBuffer, "f").readUInt16LE(__classPrivateFieldGet(this, _Table_database, "f").format.tableDefinitionPage.variableColumnCountOffset), "f");
            __classPrivateFieldSet(this, _Table_realIndexCount, __classPrivateFieldGet(this, _Table_definitionBuffer, "f").readInt32LE(__classPrivateFieldGet(this, _Table_database, "f").format.tableDefinitionPage.realIndexCountOffset), "f");
            const usageMapBuffer = __classPrivateFieldGet(this, _Table_database, "f").findPageRow(__classPrivateFieldGet(this, _Table_definitionBuffer, "f").readUInt32LE(__classPrivateFieldGet(this, _Table_database, "f").format.tableDefinitionPage.usageMapOffset));
            __classPrivateFieldSet(this, _Table_dataPages, (0, usage_map_js_1.findMapPages)(usageMapBuffer, __classPrivateFieldGet(this, _Table_database, "f")), "f");
        }
        get name() {
            return __classPrivateFieldGet(this, _Table_name, "f");
        }
        get rowCount() {
            return __classPrivateFieldGet(this, _Table_rowCount, "f");
        }
        get columnCount() {
            return __classPrivateFieldGet(this, _Table_columnCount, "f");
        }
        getColumn(name) {
            const column = this.getColumns().find((c) => c.name === name);
            if (column === undefined) {
                throw new Error(`Could not find column with name ${name}`);
            }
            return column;
        }
        getColumns() {
            const columnDefinitions = __classPrivateFieldGet(this, _Table_instances, "m", _Table_getColumnDefinitions).call(this);
            columnDefinitions.sort((a, b) => a.index - b.index);
            return columnDefinitions.map(({ index, variableIndex, fixedIndex, ...rest }) => rest);
        }
        getColumnNames() {
            return this.getColumns().map((column) => column.name);
        }
        getData(options = {}) {
            const columnDefinitions = __classPrivateFieldGet(this, _Table_instances, "m", _Table_getColumnDefinitions).call(this);
            const data = [];
            const columns = columnDefinitions.filter((c) => options.columns === undefined || options.columns.includes(c.name));
            let rowsToSkip = options?.rowOffset ?? 0;
            let rowsToRead = options?.rowLimit ?? Infinity;
            for (const dataPage of __classPrivateFieldGet(this, _Table_dataPages, "f")) {
                if (rowsToRead <= 0) {
                    break;
                }
                const pageBuffer = __classPrivateFieldGet(this, _Table_instances, "m", _Table_getDataPage).call(this, dataPage);
                const recordOffsets = __classPrivateFieldGet(this, _Table_instances, "m", _Table_getRecordOffsets).call(this, pageBuffer);
                if (recordOffsets.length <= rowsToSkip) {
                    rowsToSkip -= recordOffsets.length;
                    continue;
                }
                const recordOffsetsToLoad = recordOffsets.slice(rowsToSkip, rowsToSkip + rowsToRead);
                const recordsOnPage = __classPrivateFieldGet(this, _Table_instances, "m", _Table_getDataFromPage).call(this, pageBuffer, recordOffsetsToLoad, columns);
                data.push(...recordsOnPage);
                rowsToRead -= recordsOnPage.length;
                rowsToSkip = 0;
            }
            return data;
        }
    }
    exports.Table = Table;
    _Table_name = new WeakMap(), _Table_database = new WeakMap(), _Table_firstDefinitionPage = new WeakMap(), _Table_definitionBuffer = new WeakMap(), _Table_dataPages = new WeakMap(), _Table_rowCount = new WeakMap(), _Table_columnCount = new WeakMap(), _Table_variableColumnCount = new WeakMap(), _Table_realIndexCount = new WeakMap(), _Table_instances = new WeakSet(), _Table_getColumnDefinitions = function _Table_getColumnDefinitions() {
        const columns = [];
        let curDefinitionPos = __classPrivateFieldGet(this, _Table_database, "f").format.tableDefinitionPage.realIndexStartOffset +
            __classPrivateFieldGet(this, _Table_realIndexCount, "f") * __classPrivateFieldGet(this, _Table_database, "f").format.tableDefinitionPage.realIndexEntrySize;
        let namesCursorPos = curDefinitionPos + __classPrivateFieldGet(this, _Table_columnCount, "f") * __classPrivateFieldGet(this, _Table_database, "f").format.tableDefinitionPage.columnsDefinition.entrySize;
        for (let i = 0; i < __classPrivateFieldGet(this, _Table_columnCount, "f"); ++i) {
            const columnBuffer = __classPrivateFieldGet(this, _Table_definitionBuffer, "f").slice(curDefinitionPos, curDefinitionPos + __classPrivateFieldGet(this, _Table_database, "f").format.tableDefinitionPage.columnsDefinition.entrySize);
            const type = (0, column_js_1.getColumnType)(__classPrivateFieldGet(this, _Table_definitionBuffer, "f").readUInt8(curDefinitionPos + __classPrivateFieldGet(this, _Table_database, "f").format.tableDefinitionPage.columnsDefinition.typeOffset));
            const nameLength = __classPrivateFieldGet(this, _Table_definitionBuffer, "f").readUIntLE(namesCursorPos, __classPrivateFieldGet(this, _Table_database, "f").format.tableDefinitionPage.columnNames.nameLengthSize);
            namesCursorPos += __classPrivateFieldGet(this, _Table_database, "f").format.tableDefinitionPage.columnNames.nameLengthSize;
            const name = (0, unicodeCompression_js_4.uncompressText)(__classPrivateFieldGet(this, _Table_definitionBuffer, "f").slice(namesCursorPos, namesCursorPos + nameLength), __classPrivateFieldGet(this, _Table_database, "f").format);
            namesCursorPos += nameLength;
            const column = {
                name,
                type,
                index: columnBuffer.readUInt8(__classPrivateFieldGet(this, _Table_database, "f").format.tableDefinitionPage.columnsDefinition.indexOffset),
                variableIndex: columnBuffer.readUInt8(__classPrivateFieldGet(this, _Table_database, "f").format.tableDefinitionPage.columnsDefinition.variableIndexOffset),
                size: type === index_js_15.ColumnTypes.Boolean
                    ? 0
                    : columnBuffer.readUInt16LE(__classPrivateFieldGet(this, _Table_database, "f").format.tableDefinitionPage.columnsDefinition.sizeOffset),
                fixedIndex: columnBuffer.readUInt16LE(__classPrivateFieldGet(this, _Table_database, "f").format.tableDefinitionPage.columnsDefinition.fixedIndexOffset),
                ...(0, column_js_1.parseColumnFlags)(columnBuffer.readUInt8(__classPrivateFieldGet(this, _Table_database, "f").format.tableDefinitionPage.columnsDefinition.flagsOffset)),
            };
            if (type === index_js_15.ColumnTypes.Numeric) {
                column.precision = columnBuffer.readUInt8(11);
                column.scale = columnBuffer.readUInt8(12);
            }
            if (type === index_js_15.ColumnTypes.Complex) {
                const complexTypeIdOffset = __classPrivateFieldGet(this, _Table_database, "f").format.tableDefinitionPage.columnsDefinition.complexTypeIdOffset;
                if (complexTypeIdOffset !== undefined) {
                    column.complex = {
                        typeId: columnBuffer.readInt32LE(complexTypeIdOffset),
                        tableDefinitionPage: __classPrivateFieldGet(this, _Table_firstDefinitionPage, "f"),
                    };
                }
                else {
                    throw new Error("Complex columns are not supported");
                }
            }
            columns.push(column);
            curDefinitionPos += __classPrivateFieldGet(this, _Table_database, "f").format.tableDefinitionPage.columnsDefinition.entrySize;
        }
        return columns;
    }, _Table_getDataPage = function _Table_getDataPage(page) {
        const pageBuffer = __classPrivateFieldGet(this, _Table_database, "f").getPage(page);
        (0, PageType_js_3.assertPageType)(pageBuffer, 1);
        if (pageBuffer.readUInt32LE(4) !== __classPrivateFieldGet(this, _Table_firstDefinitionPage, "f")) {
            throw new Error(`Data page ${page} does not belong to table ${__classPrivateFieldGet(this, _Table_name, "f")}`);
        }
        return pageBuffer;
    }, _Table_getRecordOffsets = function _Table_getRecordOffsets(pageBuffer) {
        const recordCount = pageBuffer.readUInt16LE(__classPrivateFieldGet(this, _Table_database, "f").format.dataPage.recordCountOffset);
        const recordOffsets = [];
        for (let record = 0; record < recordCount; ++record) {
            const offsetMask = 0x1fff;
            let recordStart = pageBuffer.readUInt16LE(__classPrivateFieldGet(this, _Table_database, "f").format.dataPage.record.countOffset + 2 + record * 2);
            if (recordStart & 0x4000) {
                continue;
            }
            recordStart &= offsetMask;
            const nextStart = record === 0
                ? __classPrivateFieldGet(this, _Table_database, "f").format.pageSize
                : pageBuffer.readUInt16LE(__classPrivateFieldGet(this, _Table_database, "f").format.dataPage.record.countOffset + record * 2) & offsetMask;
            const recordLength = nextStart - recordStart;
            const recordEnd = recordStart + recordLength - 1;
            recordOffsets.push([recordStart, recordEnd]);
        }
        return recordOffsets;
    }, _Table_getDataFromPage = function _Table_getDataFromPage(pageBuffer, recordOffsets, columns) {
        const lastColumnIndex = Math.max(...columns.map((c) => c.index), 0);
        const data = [];
        for (const [recordStart, recordEnd] of recordOffsets) {
            const rowColumnCount = pageBuffer.readUIntLE(recordStart, __classPrivateFieldGet(this, _Table_database, "f").format.dataPage.record.columnCountSize);
            const bitmaskSize = (0, util_js_18.roundToFullByte)(rowColumnCount);
            let rowVariableColumnCount = 0;
            const variableColumnOffsets = [];
            if (__classPrivateFieldGet(this, _Table_variableColumnCount, "f") > 0) {
                switch (__classPrivateFieldGet(this, _Table_database, "f").format.dataPage.record.variableColumnCountSize) {
                    case 1: {
                        rowVariableColumnCount = pageBuffer.readUInt8(recordEnd - bitmaskSize);
                        const recordLength = recordEnd - recordStart + 1;
                        let jumpCount = Math.floor((recordLength - 1) / 256);
                        const columnPointer = recordEnd - bitmaskSize - jumpCount - 1;
                        if ((columnPointer - recordStart - rowVariableColumnCount) / 256 < jumpCount) {
                            --jumpCount;
                        }
                        let jumpsUsed = 0;
                        for (let i = 0; i < rowVariableColumnCount + 1; ++i) {
                            while (jumpsUsed < jumpCount &&
                                i === pageBuffer.readUInt8(recordEnd - bitmaskSize - jumpsUsed - 1)) {
                                ++jumpsUsed;
                            }
                            variableColumnOffsets.push(pageBuffer.readUInt8(columnPointer - i) + jumpsUsed * 256);
                        }
                        break;
                    }
                    case 2: {
                        rowVariableColumnCount = pageBuffer.readUInt16LE(recordEnd - bitmaskSize - 1);
                        for (let i = 0; i < rowVariableColumnCount + 1; ++i) {
                            variableColumnOffsets.push(pageBuffer.readUInt16LE(recordEnd - bitmaskSize - 3 - i * 2));
                        }
                        break;
                    }
                }
            }
            const rowFixedColumnCount = rowColumnCount - rowVariableColumnCount;
            const nullMask = pageBuffer.slice(recordEnd - bitmaskSize + 1, recordEnd - bitmaskSize + 1 + (0, util_js_18.roundToFullByte)(lastColumnIndex + 1));
            let fixedColumnsFound = 0;
            const recordValues = {};
            for (const column of [...columns].sort((a, b) => a.index - b.index)) {
                let value = undefined;
                let start;
                let size;
                if (!(0, util_js_18.getBitmapValue)(nullMask, column.index)) {
                    value = null;
                }
                if (column.fixedLength && fixedColumnsFound < rowFixedColumnCount) {
                    const colStart = column.fixedIndex + __classPrivateFieldGet(this, _Table_database, "f").format.dataPage.record.columnCountSize;
                    start = recordStart + colStart;
                    size = column.size;
                    ++fixedColumnsFound;
                }
                else if (!column.fixedLength && column.variableIndex < rowVariableColumnCount) {
                    const colStart = variableColumnOffsets[column.variableIndex];
                    start = recordStart + colStart;
                    size = variableColumnOffsets[column.variableIndex + 1] - colStart;
                }
                else {
                    start = 0;
                    value = null;
                    size = 0;
                }
                if (column.type === index_js_15.ColumnTypes.Boolean) {
                    value = value === undefined;
                }
                else if (value !== null) {
                    value = (0, index_js_16.readFieldValue)(pageBuffer.slice(start, start + size), column, __classPrivateFieldGet(this, _Table_database, "f"));
                }
                recordValues[column.name] = value;
            }
            data.push(recordValues);
        }
        return data;
    };
});
define("src/MDBReader", ["require", "exports", "src/Database", "src/PageType", "src/SysObject", "src/Table", "src/systemTables", "src/util"], function (require, exports, Database_js_1, PageType_js_4, SysObject_js_1, Table_js_4, systemTables_js_3, util_js_19) {
    "use strict";
    var _MDBReader_buffer, _MDBReader_sysObjects, _MDBReader_database;
    Object.defineProperty(exports, "__esModule", { value: true });
    class MDBReader {
        constructor(buffer, { password } = {}) {
            _MDBReader_buffer.set(this, void 0);
            _MDBReader_sysObjects.set(this, void 0);
            _MDBReader_database.set(this, void 0);
            __classPrivateFieldSet(this, _MDBReader_buffer, buffer, "f");
            (0, PageType_js_4.assertPageType)(__classPrivateFieldGet(this, _MDBReader_buffer, "f"), 0);
            __classPrivateFieldSet(this, _MDBReader_database, new Database_js_1.Database(__classPrivateFieldGet(this, _MDBReader_buffer, "f"), password ?? ""), "f");
            const mSysObjectsTable = (0, systemTables_js_3.getMSysObjectsTable)(__classPrivateFieldGet(this, _MDBReader_database, "f")).getData({
                columns: ["Id", "Name", "Type", "Flags"],
            });
            __classPrivateFieldSet(this, _MDBReader_sysObjects, mSysObjectsTable.map((mSysObject) => {
                const objectType = mSysObject.Type & 0x7f;
                return {
                    objectName: mSysObject.Name,
                    objectType: (0, SysObject_js_1.isSysObjectType)(objectType) ? objectType : null,
                    tablePage: (0, util_js_19.maskTableId)(mSysObject.Id),
                    flags: mSysObject.Flags,
                };
            }), "f");
        }
        getCreationDate() {
            return __classPrivateFieldGet(this, _MDBReader_database, "f").getCreationDate();
        }
        getPassword() {
            return __classPrivateFieldGet(this, _MDBReader_database, "f").getPassword();
        }
        getDefaultSortOrder() {
            return __classPrivateFieldGet(this, _MDBReader_database, "f").getDefaultSortOrder();
        }
        getTableNames({ normalTables = true, systemTables = false, linkedTables = false, } = {}) {
            const filteredSysObjects = [];
            for (const sysObject of __classPrivateFieldGet(this, _MDBReader_sysObjects, "f")) {
                if (sysObject.objectType === SysObject_js_1.SysObjectTypes.Table) {
                    if (!(0, SysObject_js_1.isSystemObject)(sysObject)) {
                        if (normalTables) {
                            filteredSysObjects.push(sysObject);
                        }
                    }
                    else if (systemTables) {
                        filteredSysObjects.push(sysObject);
                    }
                }
                else if (sysObject.objectType === SysObject_js_1.SysObjectTypes.LinkedTable && linkedTables) {
                    filteredSysObjects.push(sysObject);
                }
            }
            return filteredSysObjects.map((o) => o.objectName);
        }
        getTable(name) {
            const sysObject = __classPrivateFieldGet(this, _MDBReader_sysObjects, "f")
                .filter((o) => o.objectType === SysObject_js_1.SysObjectTypes.Table)
                .find((o) => o.objectName === name);
            if (!sysObject) {
                throw new Error(`Could not find table with name ${name}`);
            }
            return new Table_js_4.Table(name, __classPrivateFieldGet(this, _MDBReader_database, "f"), sysObject.tablePage);
        }
    }
    _MDBReader_buffer = new WeakMap(), _MDBReader_sysObjects = new WeakMap(), _MDBReader_database = new WeakMap();
    exports.default = MDBReader;
});
define("src/index", ["require", "exports", "src/MDBReader", "src/types"], function (require, exports, MDBReader_js_1, types_js_5) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.default = void 0;
    Object.defineProperty(exports, "default", { enumerable: true, get: function () { return __importDefault(MDBReader_js_1).default; } });
    __exportStar(types_js_5, exports);
});

var g=typeof window!=="undefined"?window:globalThis;
g.MDBReader=__req("src/index").default;g.MDBBuffer=Buffer;
})();
</script>
<script>
/* logótipo da CMF para a folha de serviço */
const LOGO_JPG = {w:560,h:187,b64:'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'};
</script>
<script>
"use strict";
/* =====================================================================
   CIGMA · Agendamento de Remoções a Pedido — aplicação web
   Reproduz as funcionalidades do ficheiro CIGMA.RemoçãoPedido.xlsm (VBA + Access)
   Dados: API Laravel, base de dados relacional e documentos privados no servidor.
   ===================================================================== */

const VERSAO = '3.0 · API';
const HORARIOS = ['08:00 - 09:00', '09:00 - 10:00', '10:00 - 11:00', '11:00 - 12:00', '12:00 - 13:00', '13:00 - 14:00'];
const FREGUESIAS = ['Imaculado Coração de Maria', 'Monte', 'Santa Luzia', 'Santa Maria Maior', 'Santo António', 'São Gonçalo', 'São Martinho', 'São Pedro', 'São Roque', 'Sé'];
const ESTADOS = ['Em agendamento', 'Reservado', 'Agendado', 'Realizado', 'Não realizado', 'Cancelado', 'Tolerância'];
const BADGE = {'Livre': 'b-livre', 'Em agendamento': 'b-ema', 'Reservado': 'b-res', 'Agendado': 'b-ag', 'Realizado': 'b-rea', 'Não realizado': 'b-nr', 'Cancelado': 'b-can', 'Tolerância': 'b-tol'};
const TIPOS_CANCEL = ['Cancelado pelo Munícipe', 'Cancelado pelo Departamento', 'Outro'];
const PAGE = 12;
const RESERVA_MIN = 60;        /* validade de uma reserva («Reservar horário») */
const HOLD_MIN = 6;            /* horário bloqueado enquanto se preenche o formulário (renovado a cada minuto enquanto o formulário está aberto) */
const HORA_FOLHA = 15;         /* a partir desta hora a folha do dia útil seguinte pode já ter sido impressa */

const TXT_NAO_RECOLHE = ` - Entulho (Informar que existe outro serviço para este tipo de recolha)
 - Tinteiros
 - Latas de Tinta
 - Óleos de Motor
 - Pedras
 - Vasos de Planta (em pedra ou barro)
 - Telhas
 - Tanque de água antigo (fibracimento amianto)
 - Esvaziar uma casa completa (material excessivo para a recolha)
 - Placas de gesso em quantidades excessivas

 * Madeiras e paletes: só recolhido até um máximo de 1,1 m3 (1100 litros) - valor definido legalmente para a produção de um resíduo doméstico
 * As paletes de madeira, não reutilizáveis, podem ser entregues, a custo zero, na Estação de Transferência da ARM do Porto Novo`;
const TXT_ESPECIFICIDADES = `Escolas não camarárias, Secretarias, Associações, IPSS, Governo (caso solicitem a recolha gratuita):
 → Enviar Funchal Alerta para o Ambiente para o Diretor autorizar que a recolha seja gratuita.

Não marcar na agenda os pedidos de:
 • Escolas Camarárias
 • Assembleia Legislativa da Madeira
 • Mercado Abastecedor`;

const DEFAULT_CONFIG = {
  apiAuto: true,
  agendaDesde: '2026-01-01',
  agendaAte: '2026-12-31',
  limiteDia: 5,
  precoAno: 2026, precoPart: 17.3368, precoEmp: 30.316,
  txtNotas: '',
  txtNaoRecolhe: TXT_NAO_RECOLHE,
  txtEspecificidades: TXT_ESPECIFICIDADES,
  linkOperadores: 'https://www.madeira.gov.pt//Portals/12/Documentos/Ambiente/OTR/Lista_OGR_Actualizada_a_19-12-2025_20260119103645.pdf',
  pastaFolhasTxt: '\\\\cmf\\ficheiros\\CIGMA-AMBIENTE\\Base de Dados\\Folhas de Serviço'
};

/* ---------------- utilidades ---------------- */
const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const ic = n => `<svg class="i"><use href="#i-${n}"/></svg>`;
const digits = s => String(s ?? '').replace(/\D/g, '');
const norm = s => String(s ?? '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();
const pad = n => String(n).padStart(2, '0');
function localStr(d = new Date(), secs = true) {
  return `${d.getFullYear()}-${pad(d.getMonth()+1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}` + (secs ? `:${pad(d.getSeconds())}` : '');
}
const nowStr = () => localStr();
function toDate(s) { if (!s) return null; const d = new Date(s); return isNaN(d) ? null : d; }
function fmtD(s) { const d = toDate(s); return d ? `${pad(d.getDate())}/${pad(d.getMonth()+1)}/${d.getFullYear()}` : ''; }
function fmtDT(s) { const d = toDate(s); return d ? `${fmtD(s)} ${pad(d.getHours())}:${pad(d.getMinutes())}` : ''; }
function fmtDTs(s) { const d = toDate(s); return d ? `${fmtD(s)} ${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}` : ''; }
function sameDay(a, b) { const x = toDate(a), y = toDate(b); return x && y && x.toDateString() === y.toDateString(); }
function diasDesde(s) { const d = toDate(s); return d ? Math.floor((Date.now() - d) / 864e5) : null; }
const MESES = ['janeiro','fevereiro','março','abril','maio','junho','julho','agosto','setembro','outubro','novembro','dezembro'];
const MESES_C = ['jan','fev','mar','abr','mai','jun','jul','ago','set','out','nov','dez'];
const DIAS = ['domingo','segunda-feira','terça-feira','quarta-feira','quinta-feira','sexta-feira','sábado'];
const cap = s => s.charAt(0).toUpperCase() + s.slice(1);
function fmtLong(d) { return `${DIAS[d.getDay()]}, ${d.getDate()} de ${MESES[d.getMonth()]} de ${d.getFullYear()}`; }

/* Aceita "dd/mm/aaaa hh:mm[:ss]", "aaaa-mm-dd[ hh:mm[:ss]]" ou ISO */
function parseFlex(v) {
  if (v == null) return null;
  const s = String(v).trim(); if (!s) return null;
  let m = s.match(/^(\d{1,2})[\/.-](\d{1,2})[\/.-](\d{4})(?:[ T](\d{1,2}):(\d{2})(?::(\d{2}))?)?/);
  if (m) return localStr(new Date(+m[3], +m[2]-1, +m[1], +(m[4]||0), +(m[5]||0), +(m[6]||0)));
  m = s.match(/^(\d{4})-(\d{1,2})-(\d{1,2})(?:[ T](\d{1,2}):(\d{2})(?::(\d{2}))?)?/);
  if (m) return localStr(new Date(+m[1], +m[2]-1, +m[3], +(m[4]||0), +(m[5]||0), +(m[6]||0)));
  const d = new Date(s); return isNaN(d) ? null : localStr(d);
}
/* Validação do dígito de controlo do NIF português */
function nifValido(n) {
  if (!/^\d{9}$/.test(n)) return false;
  let s = 0; for (let i = 0; i < 8; i++) s += +n[i] * (9 - i);
  const r = s % 11; const cd = r < 2 ? 0 : 11 - r;
  return cd === +n[8];
}
function debounce(fn, ms = 250) { let t; return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms); }; }
function uniq(arr) { return Array.from(new Set(arr.filter(v => v != null && String(v).trim() !== ''))); }
const sortPT = (a, b) => String(a).localeCompare(String(b), 'pt');
function download(name, content, type = 'text/plain') {
  const blob = content instanceof Blob ? content : new Blob([content], {type});
  const a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = name;
  document.body.appendChild(a); a.click(); setTimeout(() => { URL.revokeObjectURL(a.href); a.remove(); }, 1000);
}
function toCSV(rows, cols) {
  const q = v => { const s = String(v ?? ''); return /[;"\n\r]/.test(s) ? '"' + s.replace(/"/g, '""') + '"' : s; };
  return '﻿' + [cols.map(c => q(c.label)).join(';'), ...rows.map(r => cols.map(c => q(c.get(r))).join(';'))].join('\r\n');
}
function parseCSV(text) {
  text = text.replace(/^﻿/, '');
  const first = text.split(/\r?\n/)[0] || '';
  const sep = (first.split(';').length > first.split(',').length) ? ';' : (first.split('\t').length > first.split(',').length ? '\t' : ',');
  const rows = []; let row = [], cell = '', q = false;
  for (let i = 0; i < text.length; i++) {
    const c = text[i];
    if (q) { if (c === '"') { if (text[i+1] === '"') { cell += '"'; i++; } else q = false; } else cell += c; }
    else if (c === '"') q = true;
    else if (c === sep) { row.push(cell); cell = ''; }
    else if (c === '\n' || c === '\r') { if (c === '\r' && text[i+1] === '\n') i++; row.push(cell); rows.push(row); row = []; cell = ''; }
    else cell += c;
  }
  if (cell !== '' || row.length) { row.push(cell); rows.push(row); }
  return rows.filter(r => r.some(c => c.trim() !== ''));
}
function bytesToB64(bytes) { let s = ''; for (let i = 0; i < bytes.length; i += 0x8000) s += String.fromCharCode.apply(null, bytes.subarray(i, i + 0x8000)); return btoa(s); }
const utf8B64 = str => bytesToB64(new TextEncoder().encode(str));
function wrap76(s) { return s.replace(/.{1,76}/g, '$&\r\n'); }
function blobToDataURL(b) { return new Promise((res, rej) => { const r = new FileReader(); r.onload = () => res(r.result); r.onerror = rej; r.readAsDataURL(b); }); }
async function dataURLToBlob(u) { return (await fetch(u)).blob(); }

const PREVIEW = false;
</script>
@endverbatim
<script src="{{ asset('js/application-api.js') }}?v={{ filemtime(public_path('js/application-api.js')) }}"></script>
@verbatim
<script>
const Session = {
  get() { return window.CIGMA_USER || null; },
  set(u) { window.CIGMA_USER = {...window.CIGMA_USER, nome: u.nome || window.CIGMA_USER.nome, email: u.email || window.CIGMA_USER.email}; renderUserChip(); },
  get user() { return this.get(); },
  get login() { return (this.get() || {}).utilizador || ''; }
};

/* ---------------- UI: toasts, modais ---------------- */
function toast(msg, type = 'ok', ms) {
  const el = document.createElement('div'); el.className = 'toast ' + type;
  el.innerHTML = ic(type === 'err' || type === 'warn' ? 'alert' : 'info') + `<div>${msg}</div>`;
  $('#toasts').appendChild(el);
  setTimeout(() => el.remove(), ms || (type === 'err' ? 7000 : 3800));
}
function modal({title, body, actions = [], wide = false, onOpen, dismiss = true}) {
  const ov = document.createElement('div'); ov.className = 'ov';
  ov.innerHTML = `<div class="md ${wide ? 'w' : ''}" role="dialog" aria-modal="true"><div class="mh">${title}<span class="sp"></span>${dismiss ? `<button class="ibtn" data-x aria-label="Fechar">${ic('x')}</button>` : ''}</div><div class="mb">${body}</div>${actions.length ? '<div class="mf"></div>' : ''}</div>`;
  const close = () => { ov.remove(); document.removeEventListener('keydown', onKey); };
  const onKey = e => { if (e.key === 'Escape' && dismiss) close(); };
  document.addEventListener('keydown', onKey);
  if (dismiss) { ov.addEventListener('mousedown', e => { if (e.target === ov) close(); }); $('[data-x]', ov).onclick = close; }
  const mf = $('.mf', ov);
  actions.forEach(a => {
    if (a.spacer) { const s = document.createElement('span'); s.className = 'sp'; mf.appendChild(s); return; }
    const b = document.createElement('button'); b.className = 'btn ' + (a.cls || ''); b.innerHTML = (a.icon ? ic(a.icon) : '') + a.label;
    b.onclick = async () => { b.disabled = true; try { await (a.onClick ? a.onClick(close, ov) : close()); } catch (error) { toast(esc(error.message || error), 'err', 10000); } finally { b.disabled = false; } }; mf.appendChild(b);
  });
  document.body.appendChild(ov);
  if (onOpen) onOpen(ov, close);
  const f = $('input:not([type=hidden]):not([readonly]),select,textarea', $('.mb', ov)); if (f) setTimeout(() => f.focus(), 30);
  return {ov, close};
}
function confirmDlg(msg, {ok = 'Confirmar', danger = false, title = 'Confirmar'} = {}) {
  return new Promise(res => {
    const m = modal({title, body: `<div>${msg}</div>`, actions: [
      {label: 'Cancelar', onClick: c => { c(); res(false); }},
      {label: ok, cls: danger ? 'dan' : 'pri', onClick: c => { c(); res(true); }}
    ]});
    $('[data-x]', m.ov).addEventListener('click', () => res(false));
  });
}
function promptDlg(title, label, value = '') {
  return new Promise(res => {
    const m = modal({title, body: `<div class="f"><label>${label}</label><input class="in" id="pq" value="${esc(value)}"></div>`, actions: [
      {label: 'Cancelar', onClick: c => { c(); res(null); }},
      {label: 'OK', cls: 'pri', onClick: c => { const v = $('#pq', m.ov).value.trim(); c(); res(v); }}
    ]});
    $('#pq', m.ov).addEventListener('keydown', e => { if (e.key === 'Enter') { const v = e.target.value.trim(); m.close(); res(v); } });
    $('[data-x]', m.ov).addEventListener('click', () => res(null));
  });
}
function pickFile(accept = '', multiple = false) {
  return new Promise(res => {
    const i = document.createElement('input'); i.type = 'file'; i.accept = accept; i.multiple = multiple;
    i.onchange = () => res(Array.from(i.files || [])); i.click();
  });
}
function fillSelect(el, opts, value, placeholder = '') {
  const list = opts.map(o => typeof o === 'object' ? o : {v: o, t: o});
  if (value && !list.some(o => o.v === value)) list.push({v: value, t: value + ' (inativo)'});
  el.innerHTML = (placeholder !== null ? `<option value="">${esc(placeholder)}</option>` : '') + list.map(o => `<option value="${esc(o.v)}">${esc(o.t)}</option>`).join('');
  el.value = value || '';
}
const badge = e => e ? `<span class="badge ${BADGE[e] || 'b-can'}">${esc(e)}</span>` : '<span class="muted">—</span>';
async function copyText(t) { try { await navigator.clipboard.writeText(t); toast('Copiado para a área de transferência.'); } catch (e) { promptDlg('Copiar', 'Selecione e copie:', t); } }
function utilizadorNome(login) { const u = DB.all('utilizadores').find(u => norm(u.utilizador) === norm(login)); return u ? u.nome || login : login; }

/* =====================================================================
   REGRAS DE NEGÓCIO · horários, estados, feriados
   No Access cada horário livre era uma linha vazia pré-criada. Aqui um horário está livre
   quando nenhum registo activo o ocupa, num dia útil aberto (não feriado, dentro do período da agenda).
   ===================================================================== */
const ymd = (d = new Date()) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
const hoje = () => ymd();
function dOf(s) { const [y, m, d] = String(s).slice(0, 10).split('-').map(Number); return new Date(y, m - 1, d); }
function addDias(s, n) { const d = dOf(s); d.setDate(d.getDate() + n); return ymd(d); }
const fmtY = s => s ? `${s.slice(8, 10)}/${s.slice(5, 7)}/${s.slice(0, 4)}` : '';
const diaSemana = s => DIAS[dOf(s).getDay()];
const fimDeSemana = s => { const w = dOf(s).getDay(); return w === 0 || w === 6; };
function feriadoDe(s) { return DB.all('feriados').find(f => f.data === s); }
function diaAberto(s) { const c = DB.d.config; return !fimDeSemana(s) && !feriadoDe(s) && s >= (c.agendaDesde || '0000') && s <= (c.agendaAte || '9999'); }

function estadoDe(r) {
  if (!r) return 'Livre';
  const cod = String(r.codigo || '').trim(), serv = String(r.servico || '').trim();
  if (!cod) return 'Livre';
  if (/^cancelad|^outro$/i.test(serv)) return 'Cancelado';
  if (cod === 'A agendar') return 'Em agendamento';
  if (cod === 'Reserva') return 'Reservado';
  if (norm(cod) === 'tolerancia') return 'Tolerância';
  if (serv === 'Sim') return 'Realizado';
  if (serv === 'Não') return 'Não realizado';
  return 'Agendado';
}
const t0 = r => r._t0 || 0;
function expiraEm(r) {
  const cod = r.codigo;
  if (cod === 'A agendar') return r.ate || (r._t0 || r._m || 0) + HOLD_MIN * 60e3;
  if (cod === 'Reserva') { const d = toDate(r.dataRegisto); return (d ? d.getTime() : (r._m || 0)) + RESERVA_MIN * 60e3; }
  return Infinity;
}
const expirado = r => expiraEm(r) < Date.now();
function ativo(r) { const e = estadoDe(r); return e !== 'Livre' && e !== 'Cancelado' && !expirado(r); }

/* índice data|horário → registos activos (o mais antigo ocupa o horário) */
let _idx = null, _idxKey = '';
function indice() {
  const key = (DB._v || 0) + '|' + Math.floor(Date.now() / 20000) + '|' + DB.d.agend.length;
  if (_idx && _idxKey === key) return _idx;
  const m = new Map();
  for (const r of DB.d.agend) {
    if (!r.data || !r.horario || !ativo(r)) continue;
    for (const horario of HORARIOS.filter(h => h.slice(0, 5) >= r.horario.slice(0, 5) && h.slice(0, 5) < r.horario.slice(-5))) { const k = r.data + '|' + horario; (m.get(k) || m.set(k, []).get(k)).push(r); }
  }
  for (const l of m.values()) l.sort((a, b) => t0(a) - t0(b) || String(a._c || '').localeCompare(String(b._c || '')) || a.id - b.id);
  _idx = m; _idxKey = key; return m;
}
const ocupantes = (s, h) => indice().get(s + '|' + h) || [];
const ocupante = (s, h) => ocupantes(s, h)[0] || null;
/* Regra: 6 horários por dia, mas só se agendam 5; o restante fica para situações excecionais */
const limiteDia = () => Math.min(6, Math.max(1, +DB.d.config.limiteDia || 5));
function ocupadosDia(s, excl = []) { return HORARIOS.filter(h => { const o = ocupante(s, h); return o && !excl.includes(o.id); }).length; }
function precisaExcecao(s, n = 1, excl = []) { return ocupadosDia(s, excl) + n > limiteDia(); }
/* horários disponíveis dentro do limite diário (sem contar os de exceção) */
function livresDia(s) { if (!diaAberto(s)) return 0; const l = HORARIOS.filter(h => !ocupante(s, h)).length; return Math.max(0, Math.min(l, limiteDia() - ocupadosDia(s))); }
function toleranciaDia(s) { return HORARIOS.some(h => { const o = ocupante(s, h); return o && estadoDe(o) === 'Tolerância'; }); }

/* próximo dia útil (exclui fins-de-semana, feriados e dias com Tolerância) — equivalente a ProximoDiaUtil */
function proximoDiaUtil(de = hoje()) {
  if (de === hoje() && DB.metadata.today === hoje() && DB.metadata.next_work_day) return DB.metadata.next_work_day;
  let d = addDias(de, 1);
  for (let i = 0; i < 60 && (fimDeSemana(d) || feriadoDe(d) || toleranciaDia(d)); i++) d = addDias(d, 1);
  return d;
}
function folhaImpressa(s) { return DB.all('impressoes').filter(i => i.data === s).sort((a, b) => sortPT(b.em, a.em))[0] || null; }
/* aviso «a folha de serviço pode já ter sido impressa» */
function avisoFolha(s) {
  const imp = folhaImpressa(s);
  if (imp) return `A folha de serviço de <b>${fmtY(s)}</b> já foi impressa por <b>${esc(utilizadorNome(imp.por))}</b> em ${fmtDT(imp.em)}. Se continuar, terá de a imprimir de novo e entregar a versão actualizada.`;
  if (s === proximoDiaUtil() && new Date().getHours() >= HORA_FOLHA) return `A folha de serviço de <b>${fmtY(s)}</b> pode já ter sido impressa (são mais de ${HORA_FOLHA}h00 do dia útil anterior).`;
  return '';
}

/* Código Funchal Alerta → FNC-<número>-<aa>  (FormatarCodigoFxAlerta) */
function formatarCodigo(txt) {
  txt = String(txt || '').trim().toUpperCase().replace(/\s+/g, '');
  if (!txt) return '';
  if (norm(txt) === 'tolerancia') return 'TOLERÂNCIA';
  const aa = String(new Date().getFullYear()).slice(2);
  const p = txt.split('-'); let num, ano;
  if (p.length === 1) { num = txt.startsWith('FNC') ? txt.slice(3) : txt; ano = aa; }
  else if (p.length === 2) { if (p[0] === 'FNC') { num = p[1]; ano = aa; } else { num = p[0].replace(/^FNC/, ''); ano = p[1]; } }
  else if (p.length === 3) { num = p[1]; ano = p[2]; }
  else return '';
  if (!/^\d+$/.test(num)) return '';
  if (!/^\d{2}$/.test(ano)) ano = aa;
  return `FNC-${num}-${ano}`;
}
function fmtTel(v) { const t = String(v || '').replace(/ /g, ''); return /^\d+$/.test(t) ? t.replace(/(\d{3})(?=\d)/g, '$1 ') : String(v || ''); }
const fmtNif = n => /^\d{9}$/.test(n || '') ? n.replace(/(\d{3})(\d{3})(\d{3})/, '$1 $2 $3') : (n || '');
const tsH = () => fmtDTs(nowStr());
function addHist(r, linha) { r.historico = (String(r.historico || '').trim() ? r.historico.replace(/\s+$/, '') + '\n\n' : '') + linha; }
const euro = v => (Number(v) || 0).toLocaleString('pt-PT', {style: 'currency', currency: 'EUR'});

/* remove reservas expiradas e horários bloqueados há demasiado tempo (AtualizarReservas / LimparAgendamentos) */
function limparExpirados() {
  const expired = DB.d.agend.filter(record => ['A agendar', 'Reserva'].includes(record.codigo) && expirado(record));
  for (const record of expired) DB.bases.agend.delete(String(record.id));
  const ids = new Set(expired.map(record => record.id));
  DB.d.agend = DB.d.agend.filter(record => !ids.has(record.id));
  if (ids.size) DB._v = (DB._v || 0) + 1;
  return ids.size;
}

/* Dois postos escolheram o mesmo horário ao mesmo tempo: fica quem escolheu primeiro.
   Devolve os bloqueios/reservas deste posto que perderam o horário. */
function resolverColisoes() { return []; }
function duplicados(s, h) { return ocupantes(s, h).length > 1; }
/* Banco de Portugal: ocupa sempre o intervalo das 08:00 às 12:00 (4 horários do mesmo pedido, ligados pelo campo «grupo») */
const BDP = {nif: '500792771', horarios: ['08:00 - 09:00', '09:00 - 10:00', '10:00 - 11:00', '11:00 - 12:00']};
const BLOCO_BDP = {horarios: BDP.horarios, nome: 'Banco de Portugal'};
function blocoLivre(dia, horarios, excl = []) { return diaAberto(dia) && horarios.every(h => ocupantes(dia, h).every(o => excl.includes(o.id))); }
function grupoDe(r) { return r && r.grupo ? DB.d.agend.filter(x => x.grupo === r.grupo).sort((a, b) => sortPT(a.horario, b.horario)) : r ? [r] : []; }
function intervalo(hs) { hs = hs.slice().sort(); return hs.length > 1 ? `${hs[0].slice(0, 5)} - ${hs[hs.length - 1].slice(-5)}` : hs[0] || ''; }
function horarioTxt(r) { const g = grupoDe(r).filter(x => x.data === r.data); return g.length > 1 ? intervalo(g.map(x => x.horario)) : r.horario; }

/* feriados nacionais, regionais (Madeira) e municipal (Funchal) */
function pascoa(y) {
  const a = y % 19, b = Math.floor(y / 100), c = y % 100, d = Math.floor(b / 4), e = b % 4, f = Math.floor((b + 8) / 25), g = Math.floor((b - f + 1) / 3),
    h = (19 * a + b - d - g + 15) % 30, i = Math.floor(c / 4), k = c % 4, l = (32 + 2 * e + 2 * i - h - k) % 7, m = Math.floor((a + 11 * h + 22 * l) / 451),
    mes = Math.floor((h + l - 7 * m + 114) / 31), dia = ((h + l - 7 * m + 114) % 31) + 1;
  return new Date(y, mes - 1, dia);
}
function feriadosDoAno(y) {
  const p = pascoa(y); const rel = n => { const d = new Date(p); d.setDate(d.getDate() + n); return ymd(d); };
  const f = (m, d) => `${y}-${pad(m)}-${pad(d)}`;
  return [
    [f(1, 1), 'Ano Novo'], [rel(-2), 'Sexta-feira Santa'], [rel(0), 'Páscoa'], [f(4, 25), 'Dia da Liberdade'], [f(5, 1), 'Dia do Trabalhador'],
    [rel(60), 'Corpo de Deus'], [f(6, 10), 'Dia de Portugal'], [f(7, 1), 'Dia da Região Autónoma da Madeira'], [f(8, 15), 'Assunção de Nossa Senhora'],
    [f(8, 21), 'Dia da Cidade do Funchal'], [f(10, 5), 'Implantação da República'], [f(11, 1), 'Dia de Todos os Santos'], [f(12, 1), 'Restauração da Independência'],
    [f(12, 8), 'Imaculada Conceição'], [f(12, 25), 'Natal'], [f(12, 26), 'Primeira Oitava']
  ].map(([data, desc]) => ({data, desc}));
}
</script>
<script>
/* =====================================================================
   NAVEGAÇÃO
   ===================================================================== */
const NAV = [
  {g: 'Agenda'},
  {id: 'novo', l: 'Novo pedido', i: 'plus'},
  {id: 'agenda', l: 'Agenda', i: 'cal', count: () => DB.metadata.pending_count || 0, countTip: 'serviços por validar'},
  {id: 'estatisticas', l: 'Estatísticas', i: 'chart'},
  {g: 'Informação de apoio'},
  {id: 'info', l: 'Preços e regras', i: 'euro'},
  {spacer: true},
  {g: 'Sistema'},
  {id: 'dados', l: 'Dados e configuração', i: 'lock'}
];
const UI = {view: window.CIGMA_PAGE.view, params: window.CIGMA_PAGE.params || {}};

function renderNav() {
  const cur = UI.view === 'reg' ? (UI.prev && UI.prev.view) || 'agenda' : UI.view;
  $('#nav').innerHTML = NAV.filter(n => !n.g && !n.spacer && n.id !== 'dados').map(n => {
    const c = n.count ? n.count() : 0;
    return `<button data-nav="${n.id}" class="${cur === n.id ? 'on' : ''}">${ic(n.i)}${n.l}${n.count && c ? `<span class="n" title="${c} ${n.countTip || ''}">${c}</span>` : ''}</button>`;
  }).join('');
  $$('#nav [data-nav]').forEach(b => b.onclick = () => {
    const n = NAV.find(x => x.id === b.dataset.nav);
    if (n.ext) { const url = DB.d.config[n.ext]; if (url) window.open(url, '_blank'); else toast('Defina o endereço em Dados e configuração.', 'warn'); return; }
    go(n.id, n.id === 'novo' ? {novo: true} : {});
  });
  const cfg = $('#btnCfg'); if (cfg) {
    const canManage = !!(Session.user && Session.user.isAdministrator);
    cfg.classList.toggle('hide', !canManage);
    cfg.classList.toggle('on', cur === 'dados');
    cfg.onclick = canManage ? () => go('dados') : null;
  }
  $('#tBrand').title = `CIGMA · Câmara Municipal do Funchal · versão ${VERSAO}`;
}
async function go(view, params = {}) {
  /* páginas antigas, agora reunidas na Agenda */
  if (view === 'dashboard') { view = 'novo'; params = {novo: true}; }
  if (view === 'calendario') { view = 'agenda'; params = {modo: 'mes'}; }
  if (view === 'consulta') { view = 'agenda'; params = {modo: 'lista'}; }
  if (view === 'imprimir' || view === 'validar') { params = {modo: 'dia', data: params.data || (view === 'imprimir' ? proximoDiaUtil() : hoje())}; view = 'agenda'; }
  if (UI.view === 'novo' && !await sairNovo(view === 'novo' && params.novo)) return;
  if (UI.view === 'reg' && R.editing && R.dirty && !await confirmDlg('Existem alterações por gravar neste registo. Pretende sair sem gravar?', {ok: 'Sair sem gravar', danger: true, title: 'Alterações por gravar'})) return;
  if (view === 'dados' && !(Session.user && Session.user.isAdministrator)) {
    toast('Acesso reservado a utilizadores com perfil Administrador.', 'err');
    return;
  }
  if (DB.saveDirty && !await DB.flush()) return;
  if (UI.view === 'reg' && R.editing && R.rec) { await DB.releaseLock('agend:' + R.rec.id); R.editing = false; R.dirty = false; }
  window.location.assign(pageUrl(view, params));
}
function pageUrl(view, params = {}) {
  const path = view === 'reg' ? window.CIGMA_ROUTES.reg.replace('__KEY__', encodeURIComponent(params.id)) : window.CIGMA_ROUTES[view];
  if (!path) throw new Error('Página desconhecida.');
  const url = new URL(path, location.origin);
  const allowed = view === 'novo' ? ['dia', 'horario', 'mes'] : view === 'agenda' ? ['modo', 'data', 'mes', 'q', 'estado', 'periodo', 'page'] : view === 'estatisticas' ? ['ano', 'mes'] : view === 'pedidos' ? ['q', 'estado', 'notificacao', 'canal', 'desde', 'ate', 'page'] : view === 'dados' ? ['secao', 'modelo'] : [];
  for (const key of allowed) if (params[key] !== undefined && params[key] !== null && params[key] !== '') url.searchParams.set(key, params[key]);
  if (view === 'reg') url.searchParams.set('voltar', UI.view === 'reg' ? window.CIGMA_PAGE.returnUrl : location.pathname + location.search);
  return url.pathname + url.search;
}
function syncPageUrl() {
  let params = {};
  if (UI.view === 'agenda') params = {modo: AG.modo, ...(AG.modo === 'mes' ? {mes: `${AG.y}-${pad(AG.m + 1)}`} : {data: AG.data}), ...(AG.modo === 'lista' ? {q: CQ.q, estado: CQ.estado, periodo: CQ.periodo, page: CQ.page} : {})};
  if (UI.view === 'dados') params = {secao: window.CIGMA_PAGE.params.secao || 'base-dados', ...(window.CIGMA_PAGE.params.secao === 'modelos' ? {modelo: window.CIGMA_PAGE.params.modelo || 'email'} : {})};
  if (UI.view === 'estatisticas') params = {ano: ST.ano, mes: ST.mes};
  if (UI.view === 'novo') params = {mes: N.mes};
  if (UI.view !== 'reg') history.replaceState(null, '', pageUrl(UI.view, params));
}

function render() {
  renderNav();
  (VIEWS[UI.view] || VIEWS.novo)();
  ajustarCabecalho();
}
/* cabeçalho de cada página fixo por baixo da barra de topo; os painéis fixos ficam logo abaixo */
function ajustarCabecalho() {
  const v = $('#view'); const c = v && v.querySelector(':scope > .head, :scope > .phead, :scope > .fixo, :scope > .nhead');
  const alt = $('.top').offsetHeight + (c && getComputedStyle(c).position === 'sticky' ? c.offsetHeight : 0);
  document.documentElement.style.setProperty('--hh', alt + 'px');
}
window.addEventListener('resize', ajustarCabecalho);
/* primeiro e último nome */
function nomeCurto(n) { const p = String(n || '').trim().split(/\s+/).filter(Boolean); return p.length > 1 ? `${p[0]} ${p[p.length - 1]}` : p[0] || ''; }
function renderUserChip() {
  const u = Session.user;
  $('#userChip').innerHTML = u
    ? `<div class="av">${esc((nomeCurto(u.nome) || u.utilizador || '?').split(/\s+/).map(s => s[0]).slice(0, 2).join('').toUpperCase())}</div><div class="nm">${esc(nomeCurto(u.nome) || u.utilizador)}<small>${esc(u.utilizador)}</small></div>`
    : `<div class="av">${ic('user')}</div><div class="nm">Identificar-se</div>`;
}
/* ---------- Notas/Alertas da equipa ---------- */
const hojeStr = () => localStr().slice(0, 10);
function estadoAlerta(a) { const h = hojeStr(); if (a.fim && a.fim < h) return 'exp'; if (a.inicio && a.inicio > h) return 'fut'; return 'ativo'; }
function ordAlertas(l) { return l.sort((a, b) => (b.importante ? 1 : 0) - (a.importante ? 1 : 0) || String(b.criado || '').localeCompare(String(a.criado || ''))); }
function alertasAtivos() { return ordAlertas(DB.all('alertas').filter(a => estadoAlerta(a) === 'ativo')); }
function alertaHtml(a, acoes = false) {
  const st = estadoAlerta(a);
  const val = [a.inicio && st === 'fut' ? `a partir de ${fmtD(a.inicio)}` : '', a.fim ? (st === 'exp' ? `terminou a ${fmtD(a.fim)}` : `até ${fmtD(a.fim)}`) : ''].filter(Boolean).join(' · ');
  return `<div class="alr ${st === 'ativo' && a.importante ? 'imp' : ''} ${st !== 'ativo' ? st : ''}">
    ${a.importante && st === 'ativo' ? '<div class="tg">Importante</div>' : ''}
    <div class="tx">${esc(a.texto)}</div>
    <div class="mt"><span>${esc(a.autorNome || a.autor || '—')} · ${fmtD(a.criado)}</span>${val ? `<span>· ${esc(val)}</span>` : ''}<span class="sp"></span>
    ${acoes ? `<button class="ibtn" data-aled="${a.id}" title="Editar">${ic('edit')}</button><button class="ibtn" data-aldel="${a.id}" title="Apagar">${ic('trash')}</button>` : ''}</div></div>`;
}
function renderNotasDot() {
  const at = alertasAtivos(); const el = $('#notasDot');
  el.textContent = at.length; el.classList.toggle('hide', !at.length); el.classList.toggle('imp', at.some(a => a.importante));
  if ($('#notasDrawer').classList.contains('on')) renderAlertasDrawer();
}
function renderSyncChip() {
  const element = $('#syncChip'); if (!element) return;
  const pending = DB.saveDirty || DB.saveBusy;
  element.className = 'syncchip ' + (DB.saveError ? 'err' : pending ? 'pend' : 'ok');
  element.title = DB.saveError || (pending ? 'A guardar alterações.' : 'Alterações guardadas na base de dados.');
  element.innerHTML = `<i></i><span>${DB.saveError ? 'Alterações por guardar' : pending ? 'A guardar…' : 'Base de dados'}</span>`;
  element.onclick = DB.saveError ? () => modal({title: 'Alterações por guardar', body: `<p>${esc(DB.saveError)}</p><p>Os dados que escreveu continuam nesta sessão.</p>`, actions: [
    {label: 'Fechar'}, {label: 'Recarregar dados', onClick: async close => { if (await confirmDlg('Descartar as alterações por guardar e recarregar os dados do servidor?', {ok: 'Recarregar', danger: true})) { close(); DB.saveDirty = false; location.reload(); } }},
    {label: 'Tentar guardar novamente', cls: 'pri', onClick: async close => { if (await DB.flush()) close(); }}
  ]}) : null;
}
/* chamado quando chegam alterações de outro posto */
let _deferRender = false;
function onDataChanged() {
  const perdidos = resolverColisoes();
  renderNotasDot();
  if (perdidos.length) horarioPerdido(perdidos);
  if (UI.view === 'novo' && N.hold && !perdidos.length && (!DB.get('agend', N.hold) || N.extra.some(id => !DB.get('agend', id)))) recuperarHold();
  if (UI.view === 'reg' && R.editing) {
    renderNav();
    const cur = DB.get('agend', R.rec.id); if (cur && cur._m !== R.baseM && cur._by !== Session.login && !R.warned) { R.warned = true; toast(`Este registo foi alterado por ${esc(cur._by || 'outro utilizador')} enquanto o edita.`, 'warn', 9000); }
    return;
  }
  if (UI.view === 'reg' && R.rec) { const cur = DB.get('agend', R.rec.id); if (!cur) { toast('Este registo foi eliminado noutro posto.', 'warn'); return go('novo', {novo: true}); } R.rec = cur; }
  if (UI.view === 'novo' && N.hold && !N.alterar) { renderNav(); renderNovoSide(); return; }
  const a = document.activeElement;
  if (a && $('#view').contains(a) && /^(INPUT|TEXTAREA|SELECT)$/.test(a.tagName)) {
    renderNav();
    if (!_deferRender) { _deferRender = true; a.addEventListener('blur', () => { _deferRender = false; setTimeout(() => { if (!$('#view').contains(document.activeElement) || !/^(INPUT|TEXTAREA|SELECT)$/.test(document.activeElement.tagName)) render(); }, 150); }, {once: true}); }
    return;
  }
  if (!$('.ov')) render(); else renderNav();
}
function horarioPerdido(lista) {
  const meu = lista.find(r => r.codigo === 'A agendar' && UI.view === 'novo' && N.hold);
  if (meu) { soltarHolds(); N.alterar = false; N.dia = meu.data; }
  modal({title: `${ic('alert')}&nbsp; Horário ocupado noutro posto`, body: `<p style="margin-top:0">${lista.map(r => `O horário <b>${esc(r.horario)}</b> de <b>${fmtY(r.data)}</b>`).join('<br>')} foi escolhido ao mesmo tempo noutro posto de trabalho e ficou para quem o escolheu primeiro.</p>
    <p style="margin-bottom:0">${meu ? 'Os dados que já escreveu no formulário foram mantidos. Escolha outro horário.' : 'A reserva foi anulada.'}</p>`, actions: [{label: 'Escolher outro horário', cls: 'pri'}]});
  if (UI.view === 'novo') render();
}

/* =====================================================================
   IDENTIFICAÇÃO DO UTILIZADOR  (substitui Environ("USERNAME") + tblUtilizadores)
   ===================================================================== */
/* =====================================================================
   COMPONENTES PARTILHADOS
   ===================================================================== */
const VIEWS = {};
function linhaAgenda(s, h, {obj = true} = {}) {
  const o = ocupante(s, h); const e = o ? estadoDe(o) : diaAberto(s) ? 'Livre' : '';
  const dup = duplicados(s, h);
  if (!o) return `<tr class="vazio"><td class="h">${h}</td><td colspan="${obj ? 4 : 3}">${e === 'Livre' ? 'Livre' : '—'}</td><td></td></tr>`;
  const exp = (o.codigo === 'Reserva' || o.codigo === 'A agendar') ? ` <span class="hint" style="display:inline" data-exp="${expiraEm(o)}"></span>` : '';
  return `<tr class="cl" data-reg="${o.id}"><td class="h">${h}</td><td class="num"><b>${esc(o.codigo === 'A agendar' || o.codigo === 'Reserva' ? '' : o.codigo)}</b></td><td class="wrap" title="${esc(o.nome)}">${esc(o.nome || (o.codigo === 'A agendar' ? 'Em agendamento por ' + utilizadorNome(o.utilizador) : o.codigo === 'Reserva' ? 'Reservado por ' + utilizadorNome(o.utilizador) : ''))}</td>
    <td class="wrap" title="${esc([o.morada, o.freguesia].filter(Boolean).join(' - '))}">${esc([o.morada, o.freguesia].filter(Boolean).join(' - '))}</td>${obj ? `<td class="wrap mut" title="${esc(o.objetos)}">${esc(o.objetos)}</td>` : ''}<td>${badge(e)}${exp}${dup ? ' <span class="tag off" title="Existe mais do que um registo neste horário">duplicado</span>' : ''}</td></tr>`;
}
function tabelaDia(s, obj = true) {
  return `<div class="tw"><table class="t agt"><thead><tr><th>Horário</th><th>Código</th><th>Nome</th><th>Morada</th>${obj ? '<th>Objetos</th>' : ''}<th>Estado</th></tr></thead><tbody>${HORARIOS.map(h => linhaAgenda(s, h, {obj})).join('')}</tbody></table></div>`;
}
function bindRegs(root = document) { $$('[data-reg]', root).forEach(el => el.onclick = e => { if (e.target.closest('button')) return; go('reg', {id: el.dataset.reg}); }); }
function faltam(ms) {
  const s = Math.max(0, Math.round((ms - Date.now()) / 1000));
  if (s <= 0) return 'expirada';
  const m = Math.floor(s / 60);
  return m >= 1 ? `expira em ${m} min` : `expira em ${s} s`;
}
function tickExp() { $$('[data-exp]').forEach(el => { const ms = +el.dataset.exp; el.textContent = faltam(ms); el.title = 'Até às ' + new Date(ms).toLocaleTimeString('pt-PT'); }); }
function proximosDias(n, de = addDias(hoje(), 1)) { const l = []; let d = de; for (let i = 0; i < 400 && l.length < n; i++) { if (diaAberto(d)) l.push(d); d = addDias(d, 1); } return l; }

/* =====================================================================
   RESERVAS ATIVAS (mostradas por baixo do calendário do novo pedido)
   ===================================================================== */
function cartaoReservas() {
  const reservas = DB.d.agend.filter(r => r.codigo === 'Reserva' && ativo(r) && (!r.grupo || grupoDe(r)[0] === r)).sort((a, b) => sortPT(a.data + a.horario, b.data + b.horario));
  return `<div class="card"><div class="ch">${ic('clock')}Reservas ativas<span class="tag" style="margin-left:4px">${reservas.length}</span></div>
    ${reservas.length ? `<div class="tw"><table class="t"><thead><tr><th>Dia / horário</th><th>Utilizador</th><th>Validade</th><th></th></tr></thead><tbody>${reservas.map(r => {
      const meu = norm(r.utilizador) === norm(Session.login);
      return `<tr><td class="num"><b>${fmtY(r.data)}</b> <span class="muted">${esc(horarioTxt(r))}${r.bdp ? ' · Banco de Portugal' : ''}</span></td><td>${esc(utilizadorNome(r.utilizador))}</td><td><span class="hint" style="margin:0" data-exp="${expiraEm(r)}"></span></td>
        <td style="text-align:right;white-space:nowrap">${meu ? `<button class="btn sm pri" data-rcont="${r.id}">Continuar</button> <button class="ibtn" data-rdel="${r.id}" title="Eliminar reserva">${ic('trash')}</button>` : ''}</td></tr>`; }).join('')}</tbody></table></div>`
      : '<div class="cb muted" style="font-size:12.5px;padding:10px 16px">Sem reservas ativas. Uma reserva guarda um horário durante 1 hora, sem dados do munícipe.</div>'}</div>`;
}
function bindReservas(root) {
  $$('[data-rdel]', root).forEach(b => b.onclick = async () => { if (await confirmDlg('Tem a certeza que pretende eliminar esta reserva?', {ok: 'Eliminar', danger: true, title: 'Confirmar eliminação'})) { grupoDe(DB.get('agend', b.dataset.rdel)).forEach(x => DB.remove('agend', x.id)); if (!await DB.persist()) return; render(); } });
  $$('[data-rcont]', root).forEach(b => b.onclick = () => continuarReserva(b.dataset.rcont));
  tickExp();
}

/* =====================================================================
   NOVO PEDIDO · escolha do dia e horário + formulário
   ===================================================================== */
const NF = ['nif', 'codigo', 'nome', 'telefone', 'email', 'morada', 'freguesia', 'objetos', 'obs'];
const N = {mes: '', dia: null, horario: null, hold: null, extra: [], bdp: false, alterar: false, f: {}, tol: false, tolDia: true, done: null, refresh: null};
function abrirNovo(p) {
  if (p.novo || (!N.mes && !p.hold)) {
    Object.assign(N, {hold: null, extra: [], bdp: false, alterar: false, f: {}, entityAddressFill: null, tol: false, tolDia: true, done: null, horario: null, excecao: ''});
    N.dia = p.dia || null;
    const m = p.dia || addDias(hoje(), 1); N.mes = m.slice(0, 7);
    if (N.mes < (DB.d.config.agendaDesde || '').slice(0, 7)) N.mes = DB.d.config.agendaDesde.slice(0, 7);
  }
  if (p.hold) { const r = DB.get('agend', p.hold); if (r) { N.hold = r.id; N.dia = r.data; N.horario = r.horario; N.mes = r.data.slice(0, 7); N.extra = p.extra || []; N.bdp = !!p.bdp; } }
  clearInterval(N.refresh);
  N.refresh = setInterval(renovarHold, 60e3);
}
async function renovarHold() {
  if (UI.view !== 'novo' || !N.hold) return;
  const r = DB.get('agend', N.hold);
  if (!r || r.codigo !== 'A agendar' || expirado(r)) return recuperarHold();
  if (N.extra.some(id => { const x = DB.get('agend', id); return !x || x.codigo !== 'A agendar' || expirado(x); })) return recuperarHold();
  if ((r.ate || 0) - Date.now() > (HOLD_MIN - 1.5) * 60e3) return;
  [r, ...N.extra.map(id => DB.get('agend', id))].forEach(x => { x.ate = Date.now() + HOLD_MIN * 60e3; DB.stamp(x); }); DB.save(); await DB.persist();
}
const idsMeus = () => [N.hold, ...N.extra].filter(Boolean);
function soltarHolds() { idsMeus().forEach(id => { const x = DB.get('agend', id); if (x && x.codigo === 'A agendar') DB.remove('agend', id); }); N.hold = null; N.extra = []; }
/* bloqueia de uma vez os horários do bloco (Banco de Portugal: 08:00–12:00) */
function aplicarBloco(dia, horarios) {
  const meus = idsMeus().map(id => DB.get('agend', id)).filter(x => x && x.codigo === 'A agendar');
  const novos = horarios.map(h => meus.find(x => x.data === dia && x.horario === h) || DB.insert('agend', {data: dia, horario: h, codigo: 'A agendar', excecao: N.excecao || '', utilizador: Session.login, sid: SID, _t0: Date.now(), ate: Date.now() + HOLD_MIN * 60e3}));
  meus.filter(x => !novos.includes(x)).forEach(x => DB.remove('agend', x.id));
  N.hold = novos[0].id; N.extra = novos.slice(1).map(x => x.id); N.dia = dia; N.horario = horarios[0];
}
/* o bloqueio caducou (ex.: computador suspenso): volta a bloquear o horário se continuar livre */
async function recuperarHold() {
  const dia = N.dia, h = N.horario; const old = N.hold ? DB.get('agend', N.hold) : null;
  if (old && old.codigo !== 'A agendar') { N.hold = null; N.extra = []; return; }
  if (N.bdp) {
    const excl = idsMeus().filter(id => { const x = DB.get('agend', id); return x && !expirado(x); });
    if (dia && blocoLivre(dia, BDP.horarios, excl)) { idsMeus().forEach(id => { const x = DB.get('agend', id); if (x && expirado(x)) DB.remove('agend', id); }); N.extra = N.extra.filter(id => DB.get('agend', id)); if (!DB.get('agend', N.hold)) N.hold = null; aplicarBloco(dia, BDP.horarios); if (!await DB.persist()) DB.rollbackAgenda(); return; }
    soltarHolds(); horarioPerdido([{data: dia, horario: intervalo(BDP.horarios), codigo: 'A agendar', sid: SID}]); return;
  }
  if (old) DB.remove('agend', old.id);
  if (!dia || !h) { N.hold = null; return; }
  if (ocupante(dia, h)) { N.hold = null; horarioPerdido([{data: dia, horario: h, codigo: 'A agendar', sid: SID}]); return; }
  const r = DB.insert('agend', {data: dia, horario: h, codigo: 'A agendar', excecao: N.excecao || '', utilizador: Session.login, sid: SID, _t0: Date.now(), ate: Date.now() + HOLD_MIN * 60e3});
  N.hold = r.id; if (!await DB.persist()) DB.rollbackAgenda();
}
function holdAtual() { const r = N.hold ? DB.get('agend', N.hold) : null; return r && r.codigo === 'A agendar' ? r : null; }
async function sairNovo(reiniciar) {
  const r = holdAtual(); if (!r) return true;
  const temDados = NF.some(k => String(N.f[k] || '').trim());
  if (!await confirmDlg(`${temDados ? 'O pedido ainda não foi agendado. ' : ''}O horário <b>${esc(N.extra.length ? intervalo(BDP.horarios) : r.horario)}</b> de <b>${fmtY(r.data)}</b> está bloqueado para si e será libertado.${temDados ? ' Os dados escritos no formulário serão perdidos.' : ''}`, {ok: 'Libertar horário e sair', danger: true, title: reiniciar ? 'Começar um novo pedido' : 'Sair do pedido'})) return false;
  soltarHolds(); clearInterval(N.refresh);
  return DB.persist();
}
function libertarHoldsDestePosto() {
  const operations = DB.d.agend.filter(record => record.codigo === 'A agendar' && record.sid === SID && record._version).map(record => ({type: 'delete', id: String(record.id), version: record._version}));
  if (!operations.length) return;
  fetch('/api/agenda/transactions', {method: 'POST', credentials: 'same-origin', keepalive: true, headers: {'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': window.CIGMA_CSRF}, body: JSON.stringify({request_id: crypto.randomUUID(), session: SID, operations})}).catch(() => {});
}
function calendarioMes(mes, sel, {excluir, bloco, excl = [], exceto = ''} = {}) {
  const [y, m] = mes.split('-').map(Number); const first = new Date(y, m - 1, 1); const dim = new Date(y, m, 0).getDate();
  const lead = first.getDay(); const h = hoje();
  let cells = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'].map(d => `<div class="dh">${d}</div>`).join('');
  for (let i = 0; i < lead; i++) cells += '<div class="blank"></div>';
  for (let d = 1; d <= dim; d++) {
    const s = `${mes}-${pad(d)}`; const fer = feriadoDe(s); const aberto = diaAberto(s) && s > h && s !== exceto;
    const n = !aberto ? 0 : bloco ? (blocoLivre(s, bloco.horarios, excl) ? bloco.horarios.length : 0) : HORARIOS.filter(x => { const o = ocupante(s, x); return !o || (excluir && o.id === excluir); }).length;
    const cls = [s === sel ? 'sel' : '', s === h ? 'td' : '', aberto && n === 1 && !bloco ? 'low' : '', aberto && n === 0 ? 'full' : ''].join(' ');
    const lbl = !aberto ? (fer ? 'feriado' : '') : bloco ? (n ? intervalo(bloco.horarios).replace(/:00/g, 'h').replace(/ /g, '') : 'ocupado') : n ? `${n} livre${n === 1 ? '' : 's'}` : 'completo';
    cells += `<button type="button" class="${cls}" data-d="${s}" ${aberto && n ? '' : 'disabled'} title="${esc(fer ? fer.desc || 'Feriado' : lbl)}">${d}<small>${lbl}</small>${toleranciaDia(s) ? '<span class="fx">TOL</span>' : ''}</button>`;
  }
  return `<div class="mcal">${cells}</div>`;
}
function navMes(mes, delta) { const [y, m] = mes.split('-').map(Number); const d = new Date(y, m - 1 + delta, 1); return `${d.getFullYear()}-${pad(d.getMonth() + 1)}`; }
function slotsHtml(s, {excluir, bloco, excl = []} = {}) {
  if (!s) return '<div class="muted" style="padding:6px 0">Escolha primeiro um dia no calendário.</div>';
  if (bloco) { const ok = blocoLivre(s, bloco.horarios, excl);
    return `<div class="slots"><button type="button" class="slot" data-h="${bloco.horarios[0]}" ${ok ? '' : 'disabled'} style="grid-column:1/-1"><b>${intervalo(bloco.horarios)}</b><span>${ok ? `${bloco.nome} · ${bloco.horarios.length} horários livres` : 'Intervalo não está todo livre neste dia'}</span></button></div>`; }
  const livres = HORARIOS.filter(h => { const o = ocupante(s, h); return !o || (excluir && o.id === excluir); });
  return `${livres.length === 1 ? `<div class="al warn" style="margin-bottom:12px">${ic('alert')}<div><b>Último horário disponível neste dia.</b></div></div>` : ''}
    <div class="slots">${HORARIOS.map(h => { const o = ocupante(s, h); const mine = excluir && o && o.id === excluir; const livre = !o || mine;
      return `<button type="button" class="slot ${mine ? 'mine' : ''}" data-h="${h}" ${livre && !mine ? '' : 'disabled'}><b>${h}</b><span>${mine ? 'horário actual' : livre ? 'Livre' : estadoDe(o)}</span></button>`; }).join('')}</div>`;
}
/* Calendário de horários: dias úteis do mês (seg–sex) com os 6 horários de cada dia directamente clicáveis */
function calendarioHorarios(mes, {mine = [], bloco = null, excl = [], exceto = '', atual = null} = {}) {
  const [y, m] = mes.split('-').map(Number); const dim = new Date(y, m, 0).getDate(); const h = hoje();
  let cells = ['Seg', 'Ter', 'Qua', 'Qui', 'Sex'].map(d => `<div class="dh">${d}</div>`).join('');
  let primeiro = true;
  for (let d = 1; d <= dim; d++) {
    const s = `${mes}-${pad(d)}`; const wd = dOf(s).getDay();
    if (wd === 0 || wd === 6) continue;
    if (primeiro) { for (let i = 1; i < wd; i++) cells += '<div></div>'; primeiro = false; }
    const fer = feriadoDe(s); const aberto = diaAberto(s) && s > h && s !== exceto;
    const tol = toleranciaDia(s);
    let corpo = '', etiqueta = '';
    if (!aberto) etiqueta = fer ? esc(fer.desc || 'feriado') : s === exceto ? 'dia actual' : '';
    else if (bloco) {
      const ok = blocoLivre(s, bloco.horarios, excl); const meu = bloco.horarios.every(x => { const o = ocupante(s, x); return o && mine.includes(o.id); });
      const exc = ok && !meu && ocupadosDia(s, excl.concat(mine)) + bloco.horarios.length > limiteDia();
      corpo = `<div class="hs"><button type="button" class="blk ${meu ? 'mine' : ''} ${exc ? 'exc' : ''}" data-d="${s}" data-h="${bloco.horarios[0]}" ${ok && !meu ? '' : 'disabled'} title="${esc(intervalo(bloco.horarios))} · ${ok ? 'livre' : 'ocupado'}">${intervalo(bloco.horarios).replace(/:00/g, 'h').replace(/ /g, '')}</button></div>`;
      etiqueta = meu ? 'escolhido' : ok ? (exc ? 'só exceção' : 'livre') : 'ocupado';
    } else {
      let livres = 0; const lim = limiteDia(); const oc = ocupadosDia(s, excl.concat(mine)); const ocTot = ocupadosDia(s, excl);
      corpo = `<div class="hs">${HORARIOS.map(x => {
        const o = ocupante(s, x); const meu = o && mine.includes(o.id); const livre = !o || excl.includes(o.id);
        const cur = !meu && atual && atual.data === s && atual.horarios.includes(x); if (livre && !meu && !cur) livres++;
        const exc = livre && !meu && !cur && ocTot >= lim;
        return `<button type="button" class="${meu ? 'mine' : ''} ${cur ? 'cur' : ''} ${exc ? 'exc' : ''}" data-d="${s}" data-h="${x}" ${livre && !meu && !cur ? '' : 'disabled'} title="${x} · ${meu ? 'escolhido' : cur ? 'horário actual' : exc ? `só para situações excecionais (já há ${lim} agendamentos)` : livre ? 'livre' : esc(estadoDe(o))}">${x.slice(0, 2)}h</button>`; }).join('')}</div>`;
      const normais = Math.max(0, Math.min(livres, lim - oc));
      etiqueta = normais ? `${normais} livre${normais === 1 ? '' : 's'}` : livres ? 'só exceção' : 'completo';
    }
    cells += `<div class="dc ${aberto ? '' : 'off'} ${s === h ? 'td' : ''}"><div class="dn">${d}<small class="${aberto && /completo|ocupado/.test(etiqueta) ? 'full' : /exceção/.test(etiqueta) ? 'excl' : ''}">${etiqueta}${tol ? ' · TOL' : ''}</small></div>${corpo}</div>`;
  }
  return `<div class="hcal">${cells}</div>`;
}
VIEWS.novo = function () {
  if (N.done) return novoConcluido();
  const hold = holdAtual();
  if (N.hold && !hold && !N.alterar) N.hold = null;
  const passo = hold && !N.alterar ? 2 : 1;
  const st = (n, t) => `<span class="${passo === n ? 'on' : passo > n ? 'done' : ''}"><b>${passo > n ? '✓' : n}</b>${t}</span>`;
  $('#view').innerHTML = `
    <div class="nhead"><h1 class="h">Novo pedido</h1><div class="steps" style="margin:8px 0 0">${st(1, 'Dia e horário')}<span class="ln"></span>${st(2, 'Dados do pedido')}</div></div>
    <div class="pgrid">
      <div class="pcol fix" id="nMain"></div>
      <aside class="pside livre" id="nSide"></aside>
      <aside class="pprecos" id="nPrecos"></aside>
    </div>`;
  if (passo === 1) renderEscolha(); else renderFormulario();
  renderNovoSide(); ajustarFixo();
};
/* título fixo por baixo da barra de topo; o calendário/formulário fica fixo logo abaixo do título */
function ajustarFixo() {
  const nh = $('.nhead'), nm = $('#nMain'); if (!nh || !nm) return;
  const top = $('.top').offsetHeight + nh.offsetHeight + 4;
  nm.style.top = top + 'px'; nm.style.maxHeight = `calc(100vh - ${top + 12}px)`;
  const np = $('#nPrecos'); if (np) np.style.top = top + 'px';
  /* ecrãs largos: a página não faz scroll; cada coluna tem scroll próprio (barra oculta) */
  const g = nm.parentElement;
  if (innerWidth > 1100) { const y = g.getBoundingClientRect().top + scrollY; g.style.height = Math.max(320, innerHeight - y - 14) + 'px'; }
  else g.style.height = '';
}
window.addEventListener('resize', () => { if (UI.view === 'novo') ajustarFixo(); });
async function renderEscolha() {
  syncPageUrl();
  const month = N.mes; await DB.monthRange(month); if (UI.view !== 'novo' || month !== N.mes || !$('#nMain')) return;
  const hold = holdAtual();
  $('#nMain').innerHTML = `
    ${N.alterar && hold ? `<div class="selbar">${ic('repeat')}<div>A alterar o horário <b>${esc(N.extra.length ? intervalo(BDP.horarios) : hold.horario)}</b> de <b>${fmtY(hold.data)}</b>. Escolha o novo dia e horário.</div><span class="sp"></span><button class="btn sm" id="nAltCancel">Manter o horário actual</button></div>` : ''}
    ${N.bdp ? `<div class="al info" style="margin-bottom:16px">${ic('info')}<div><b>Banco de Portugal · 08:00 às 12:00</b>Este pedido ocupa os quatro horários da manhã. Só estão disponíveis os dias com todo esse intervalo livre.<div class="mt8"><button class="btn sm" id="nBdpSair">Não é Banco de Portugal</button></div></div></div>` : ''}
    <div class="card"><div class="ch">${ic('cal')}Escolha o dia e o horário<span class="sp"></span>
      <button class="ibtn" id="mPrev" title="Mês anterior">${ic('left')}</button><b style="min-width:130px;text-align:center">${cap(MESES[+N.mes.slice(5) - 1])} ${N.mes.slice(0, 4)}</b><button class="ibtn" id="mNext" title="Mês seguinte">${ic('right')}</button><button class="btn sm ghost" id="mHoje">Hoje</button></div>
      <div class="cb">${calendarioHorarios(N.mes, {mine: idsMeus(), bloco: N.bdp ? BLOCO_BDP : null, excl: N.bdp ? idsMeus() : [], atual: N.alterar && hold ? {data: hold.data, horarios: idsMeus().map(id => (DB.get('agend', id) || {}).horario)} : null})}
        <div class="legend"><span><i style="background:#eef8f1;border:1px solid #9fd3b2"></i>livre · clique para escolher</span><span><i style="background:#fdf0dc;border:1px dashed #d9a441"></i>exceção (${limiteDia() + 1}.º horário)</span><span><i style="background:#eceff2"></i>ocupado</span><span><i style="background:var(--teal)"></i>escolhido</span><span><i style="background:#f8f9fb;border:1px solid #dfe4ea"></i>passado, feriado ou fora do período da agenda</span></div></div></div>
    ${N.alterar ? '' : cartaoReservas()}`;
  $('#mPrev').onclick = () => { N.mes = navMes(N.mes, -1); renderEscolha(); };
  $('#mNext').onclick = () => { N.mes = navMes(N.mes, 1); renderEscolha(); };
  $('#mHoje').onclick = () => { N.mes = hoje().slice(0, 7); renderEscolha(); };
  if ($('#nAltCancel')) $('#nAltCancel').onclick = () => { if (N.bdp && !N.extra.length) { desativarBdp(); toast('Mantido o horário actual: o pedido deixou de ser tratado como Banco de Portugal.', 'info'); } N.alterar = false; VIEWS.novo(); };
  if ($('#nBdpSair')) $('#nBdpSair').onclick = () => desativarBdp(true);
  $$('#nMain .hcal [data-h]').forEach(b => b.onclick = () => escolherHorario(b.dataset.d, b.dataset.h));
  bindReservas($('#nMain'));
}
/* confirma quando o dia já tem o limite de agendamentos (horário reservado a situações excecionais) */
async function motivoExcecao(dia, n, excl) {
  if (!precisaExcecao(dia, n, excl)) return '';
  const ok = await confirmDlg(`<b>${fmtY(dia)}</b> já tem ${ocupadosDia(dia, excl)} agendamento(s). A regra é agendar apenas ${limiteDia()} por dia; este horário fica reservado a situações excecionais.<br><br>Pretende usá-lo?`, {ok: 'Usar horário de exceção', title: 'Horário de exceção'});
  return ok ? 'sim' : null;
}
/* ao iniciar um novo pedido (primeira escolha de horário): lembrar as condições do serviço */
function avisoCondicoes() {
  modal({title: `${ic('alert')}&nbsp; Antes de continuar`, body: `<div class="al warn" style="margin:0">${ic('alert')}<div><b style="font-size:15px">Informe o munícipe de todas as condições do serviço!</b>Consulte as condições e regras indicadas à direita do formulário.</div></div>`,
    actions: [{label: 'Tomei conhecimento', cls: 'pri'}]});
}
async function escolherHorario(dia, h) {
  await DB.printDate(dia); const inicio = !holdAtual();
  const aviso = avisoFolha(dia);
  if (aviso && !await confirmDlg(aviso + '<br><br>Quer mesmo continuar?', {ok: 'Continuar', title: 'Aviso'})) return;
  const exc = await motivoExcecao(dia, N.bdp ? BDP.horarios.length : 1, idsMeus()); if (exc === null) return;
  if (N.bdp) {
    if (!blocoLivre(dia, BDP.horarios, idsMeus())) { toast('O intervalo das 08:00 às 12:00 já não está todo livre neste dia.', 'warn'); return renderEscolha(); }
    N.excecao = exc; aplicarBloco(dia, BDP.horarios); if (!await DB.persist()) { DB.rollbackAgenda(); return; } N.alterar = false; N.excecao = exc; VIEWS.novo(); if (inicio) avisoCondicoes(); return;
  }
  const ant = holdAtual();
  const o = ocupante(dia, h);
  if (o && (!ant || o.id !== ant.id)) { toast('Esse horário já não está livre.', 'warn'); return renderEscolha(); }
  soltarHolds(); N.excecao = exc;
  const r = DB.insert('agend', {data: dia, horario: h, codigo: 'A agendar', excecao: N.excecao || '', utilizador: Session.login, sid: SID, _t0: Date.now(), ate: Date.now() + HOLD_MIN * 60e3});
  N.hold = r.id; N.dia = dia; N.horario = h; N.alterar = false; N.excecao = exc;
  if (!await DB.persist()) { DB.rollbackAgenda(); return renderEscolha(); }
  VIEWS.novo();
  if (inicio) avisoCondicoes();
}
function campo(k, label, html, {req = false, cls = ''} = {}) { return `<div class="f ${cls}"><label for="f_${k}">${label}${req ? ' <span class="req">*</span>' : ''}</label>${html}</div>`; }
function renderFormulario() {
  const hold = holdAtual(); const f = N.f;
  $('#nMain').innerHTML = `
    <div class="selbar">${ic('cal')}<div><div class="big">${cap(diaSemana(hold.data))}, ${fmtY(hold.data)} · ${esc(N.extra.length ? intervalo(BDP.horarios) : hold.horario)}</div>${N.excecao ? `<div style="margin:2px 0"><span class="tag" style="background:var(--warn-soft);color:var(--warn)">Horário de exceção</span></div>` : ''}<div class="hint" style="margin:0">${N.bdp ? 'Banco de Portugal: os 4 horários da manhã estão bloqueados para si enquanto preenche o pedido.' : 'Horário bloqueado para si enquanto preenche o pedido.'}</div></div><span class="sp"></span>
      ${N.tol ? '' : `<button class="btn sm" id="nReservar" title="Guarda este horário durante 1 hora, sem dados do munícipe">${ic('clock')}Reservar horário</button>`}<button class="btn sm" id="nAlterar">${ic('repeat')}Alterar dia/horário</button></div>
    <div class="card"><div class="ch">${ic('user')}Dados do pedido<span class="sp"></span><span class="hint" style="margin:0;font-weight:400"><span style="color:var(--err)">*</span> obrigatório</span></div><div class="cb">
      ${N.tol ? `<div class="al info" style="margin-bottom:14px">${ic('info')}<div><b>Tolerância de ponto</b>Regista o código TOLERÂNCIA neste horário: o dia deixa de ser proposto para a folha de serviço. Não são guardados dados de munícipe.
        <label class="chk mt8"><input type="checkbox" id="nTolDia" ${N.tolDia ? 'checked' : ''}>Bloquear também os restantes horários livres deste dia (${HORARIOS.filter(h => !ocupante(hold.data, h)).length} livres)</label>
        <div class="mt8"><button class="btn sm" id="nTolSair">Voltar ao pedido normal</button></div></div></div>` : ''}
      <fieldset id="nFs" ${N.tol ? 'disabled' : ''}><div class="fg">
        ${campo('nif', 'NIF', `<div class="ig"><input class="in" id="f_nif" value="${esc(f.nif)}" inputmode="numeric" maxlength="9" autocomplete="off"><button class="btn sm" type="button" id="nProcurar" title="Procurar na base de Entidades">${ic('search')}</button></div>
          <div class="hint" id="nifHint"></div>${N.tol ? '' : `<div class="shortcuts"><button type="button" data-sc="bdp">Banco de Portugal</button><button type="button" data-sc="tol">Tolerância</button></div>`}`, {req: true})}
        ${campo('codigo', 'Código Funchal Alerta', `<input class="in" id="f_codigo" value="${esc(N.tol ? 'TOLERÂNCIA' : f.codigo)}" placeholder="FNC-0000000-${String(new Date().getFullYear()).slice(2)}" autocomplete="off"><div class="hint" id="codHint">Pode escrever só o número: é formatado como FNC-número-ano.</div>`, {req: true})}
        ${campo('nome', 'Nome', `<input class="in" id="f_nome" value="${esc(f.nome)}">`, {req: true, cls: 'full'})}
        ${campo('telefone', 'Telefone', `<input class="in" id="f_telefone" value="${esc(f.telefone)}" inputmode="tel">`, {req: true})}
        ${campo('email', 'Email', `<input class="in" id="f_email" value="${esc(f.email)}" type="email">`)}
        ${campo('morada', 'Morada', `<input class="in" id="f_morada" value="${esc(f.morada)}">`, {req: true})}
        ${campo('freguesia', 'Freguesia', `<select class="in" id="f_freguesia"><option value=""></option>${FREGUESIAS.map(x => `<option ${f.freguesia === x ? 'selected' : ''}>${esc(x)}</option>`).join('')}</select>`, {req: true})}
        ${campo('objetos', 'Objetos para recolha', `<textarea class="in" id="f_objetos" rows="3">${esc(f.objetos)}</textarea>`, {req: true, cls: 'full'})}
        ${campo('obs', 'Observações', `<textarea class="in" id="f_obs" rows="2">${esc(f.obs)}</textarea>`, {cls: 'full'})}
      </div></fieldset>
      ${!N.tol && !N.bdp ? `<label class="chk mt16"><input type="checkbox" id="f_conditions_informed" ${f.conditions_informed ? 'checked' : ''} required><span>O munícipe foi devidamente informado de todas as condições do serviço e da sua responsabilidade pelo cumprimento das mesmas. <span style="color:var(--err)">*</span></span></label>` : ''}
      <div class="row mt16"><button class="btn dan" id="nCancelar">${ic('x')}Cancelar</button><span style="flex:1"></span>
        <button class="btn pri" id="nAgendar">${ic('check')}${N.tol ? 'Registar tolerância' : 'Agendar'}</button></div>
    </div></div>`;
  $('#nAlterar').onclick = () => { coletar(); N.alterar = true; N.dia = hold.data; N.mes = hold.data.slice(0, 7); VIEWS.novo(); };
  $('#nCancelar').onclick = cancelarNovo;
  $('#nAgendar').onclick = agendar;
  if ($('#nReservar')) $('#nReservar').onclick = reservarHorario;
  if ($('#nTolSair')) $('#nTolSair').onclick = () => { N.tol = false; N.f.codigo = ''; renderFormulario(); };
  if ($('#nTolDia')) $('#nTolDia').onchange = e => N.tolDia = e.target.checked;
  $$('[data-sc]').forEach(b => b.onclick = () => atalho(b.dataset.sc));
  $('#nProcurar').onclick = () => { const n = digits($('#f_nif').value); if (n.length === 9) consultarEntidade(n); else toast('Indique um NIF com 9 dígitos.', 'warn'); };
  $$('#nFs .in').forEach(el => el.addEventListener('input', () => { el.classList.remove('bad'); coletar(); }));
  $('#f_nif').addEventListener('input', debounce(() => { nifMudou(); }, 350));
  $('#f_telefone').addEventListener('input', e => { const el = e.target; const atEnd = el.selectionStart === el.value.length; const v = fmtTel(el.value); if (v !== el.value) { el.value = v; if (atEnd) el.setSelectionRange(v.length, v.length); } coletar(); });
  $('#f_codigo').addEventListener('input', e => { const v = e.target.value.toUpperCase(); if (!/^(F|FN|FNC)/.test(v)) { const c = v.replace(/[^0-9-]/g, ''); if (c !== e.target.value) e.target.value = c; } else if (v !== e.target.value) e.target.value = v; coletar(); });
  $('#f_codigo').addEventListener('blur', e => { const v = e.target.value.trim(); if (!v) return; const c = formatarCodigo(v); if (c) { e.target.value = c; coletar(); codigoHint(); } else { $('#codHint').className = 'hint err'; $('#codHint').textContent = 'Código inválido. Use o formato FNC-número-ano ou apenas o número.'; } });
  nifHintUpd(); codigoHint();
}
function coletar() { if (!$('#f_nif')) return; NF.forEach(k => { const el = $('#f_' + k); if (el) N.f[k] = el.value; }); const informed = $('#f_conditions_informed'); if (informed) N.f.conditions_informed = informed.checked; }
async function nifHintUpd() {
  const h = $('#nifHint'); if (!h) return; const n = digits(N.f.nif);
  if (!n) { h.className = 'hint'; h.textContent = ''; return; }
  if (n.length === 9 && !nifValido(n)) { h.className = 'hint err'; h.textContent = 'Atenção: o dígito de controlo deste NIF não é válido.'; }
  if (n.length !== 9) return;
  const result = await DB.query({nif: n, per_page: 5, list: 1}); if (digits(N.f.nif) !== n || !h.isConnected) return;
  N.previous = result.data.filter(record => record.id !== N.hold); N.previousNif = n;
  h.className = n.length === 9 && !nifValido(n) ? 'hint err' : 'hint'; h.textContent = (n.length === 9 && !nifValido(n) ? 'Atenção: o dígito de controlo deste NIF não é válido. ' : '') + (result.meta.total ? `${result.meta.total} pedido(s) anterior(es) com este NIF (ver ao lado).` : ''); renderNovoSide();
}
async function codigoHint() {
  const h = $('#codHint'); if (!h) return; const c = formatarCodigo(N.f.codigo);
  const result = c && c !== 'TOLERÂNCIA' && !/^FNC-0+-/.test(c) ? await DB.query({code: c, per_page: 200, list: 1}) : {data: []};
  if (!h.isConnected || c !== formatarCodigo(N.f.codigo)) return;
  const dup = result.data.filter(r => r.id !== N.hold && ativo(r));
  if (dup.length) { h.className = 'hint err'; h.innerHTML = `Já existe um agendamento activo com o código ${esc(c)}: ${dup.map(r => `${fmtY(r.data)} ${esc(r.horario)}`).join(', ')}.`; }
  else { h.className = 'hint'; h.textContent = 'Pode escrever só o número: é formatado como FNC-número-ano.'; }
}
/* o Banco de Portugal ocupa sempre das 08:00 às 12:00 */
async function ativarBdp() {
  N.bdp = true; const hold = holdAtual();
  if (hold && blocoLivre(hold.data, BDP.horarios, idsMeus())) {
    const exc = await motivoExcecao(hold.data, BDP.horarios.length, idsMeus());
    if (exc === null) { N.bdp = false; toast('O Banco de Portugal não foi aplicado: escolha outro dia com «Alterar dia/horário».', 'warn', 8000); return; }
    N.excecao = exc || N.excecao;
    aplicarBloco(hold.data, BDP.horarios); if (!await DB.persist()) { DB.rollbackAgenda(); return; } toast('Banco de Portugal: ficam ocupados os horários das 08:00 às 12:00.');
    if (!$('#nMain') || N.alterar) return VIEWS.novo(); renderFormulario(); renderNovoSide(); return;
  }
  modal({title: `${ic('info')}&nbsp; Banco de Portugal`, body: `<p style="margin:0">O Banco de Portugal ocupa o intervalo das <b>08:00 às 12:00</b>${hold ? `, que não está todo livre em <b>${fmtY(hold.data)}</b>` : ''}. Escolha um dia com esse intervalo livre. Os dados do formulário foram mantidos.</p>`, actions: [{label: 'Escolher dia', cls: 'pri'}]});
  N.alterar = !!hold; if (hold) { N.dia = null; N.mes = hold.data.slice(0, 7); }
  VIEWS.novo();
}
function desativarBdp(redesenhar) {
  if (!N.bdp) return; N.bdp = false;
  N.extra.forEach(id => { if (DB.get('agend', id)) DB.remove('agend', id); }); N.extra = [];
  const h = holdAtual(); if (h) N.horario = h.horario;
  if (redesenhar) VIEWS.novo();
}
function nifMudou() {
  coletar(); nifHintUpd(); renderNovoSide();
  const n = digits(N.f.nif);
  if (n === BDP.nif && !N.bdp) return ativarBdp();
  if (n !== BDP.nif && N.bdp) { desativarBdp(); toast('Deixou de ser um pedido do Banco de Portugal: os horários das 09:00 às 12:00 foram libertados.', 'info'); VIEWS.novo(); }
  if (n.length === 9 && DB.d.config.apiAuto) consultarEntidade(n, true);
}
function atalho(k) {
  coletar();
  if (k === 'bdp') {
    Object.assign(N.f, {nif: '500792771', morada: 'Avenida Arriaga', freguesia: 'Sé', objetos: 'Diversos', obs: '', codigo: '0', telefone: '291 202 470', email: ''});
    if (!N.f.nome) N.f.nome = 'Banco de Portugal';
    ativarBdp(); consultarEntidade('500792771', true);
  } else if (k === 'tol') { N.tol = true; N.tolDia = true; renderFormulario(); }
}
/* Pedido à API de Entidades da CMF (equivalente a ConsultarEntidade no VBA) */
async function pedidoEntidade(nif) {
  let r;
  try {
    r = await fetch('/api/entities/search', {
      method: 'POST', credentials: 'same-origin',
      headers: {'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': window.CIGMA_CSRF},
      body: JSON.stringify({nif})
    });
  } catch (e) { return {ok: false, msg: 'Não foi possível contactar o servidor da aplicação.'}; }
  let j; try { j = await r.json(); } catch (e) { return {ok: false, msg: 'O servidor devolveu uma resposta inválida.'}; }
  if (r.status === 401) return {ok: false, msg: 'A sessão terminou. Inicie sessão novamente.'};
  if (!r.ok) return {ok: false, msg: j.message || `O serviço de Entidades respondeu com erro ${r.status}.`};
  const e = j && j.data && j.data[0];
  if (!e) return {ok: true, msg: 'Ligação a funcionar. Nenhuma entidade encontrada para este NIF.'};
  return {ok: true, ent: e, msg: `Ligação a funcionar: ${e.name || 'entidade encontrada'}.`};
}
function moradaEntidade(entity) {
  const addresses = (Array.isArray(entity.addresses) ? entity.addresses : []).filter(address => !address.deleted_at);
  const preferred = entity.preferred_address;
  if (!preferred || typeof preferred !== 'object' || preferred.deleted_at) return {morada: '', freguesia: ''};
  const related = preferred.id != null ? addresses.find(address => String(address.id) === String(preferred.id)) : null;
  const address = {...preferred, ...related};
  const clean = value => String(value || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim().replace(/\s+/g, ' ').toLowerCase();
  const municipality = clean(address.conc?.conc || address.conc?.name);
  const parish = address.freg;
  const labels = typeof parish === 'string' ? [parish] : [parish?.freg, parish?.name, parish?.description, parish?.descricao];
  const freguesia = (!municipality || municipality === 'funchal')
    ? FREGUESIAS.find(name => labels.some(label => { const value = clean(label), expected = clean(name); return value === expected || value === `funchal (${expected})` || value === `${expected} (funchal)`; })) || '' : '';
  return {morada: typeof address.address === 'string' ? address.address.trim() : '', freguesia};
}
async function consultarEntidade(nif, auto = false) {
  const initialAddress = Object.fromEntries(['morada', 'freguesia'].map(field => [field, $('#f_' + field)?.value || '']));
  const r = await pedidoEntidade(nif);
  if (!r.ok) return toast('Base de Entidades: ' + esc(r.msg), 'err', 9000);
  if (!r.ent) { if (!auto) toast('Nenhuma entidade foi encontrada.', 'info'); return; }
  if (!$('#f_nif') || digits($('#f_nif').value) !== nif) return;
  const e = r.ent;
  if (e.name) $('#f_nome').value = e.name;
  if (e.preferred_email && e.preferred_email.email) $('#f_email').value = e.preferred_email.email;
  if (e.preferred_contact && e.preferred_contact.contact_number) $('#f_telefone').value = fmtTel(String(e.preferred_contact.contact_number).replace(/\s/g, ''));
  const address = moradaEntidade(e);
  const previous = N.entityAddressFill || {};
  const filled = {nif};
  for (const field of ['morada', 'freguesia']) {
    const input = $('#f_' + field);
    if (!input || input.value !== initialAddress[field]) continue;
    const wasAutomatic = previous[field] !== undefined && input.value === previous[field];
    if (input.value.trim() && !wasAutomatic) continue;
    if (address[field] || wasAutomatic) { input.value = address[field]; filled[field] = address[field]; }
  }
  N.entityAddressFill = filled;
  coletar();
  toast('Dados preenchidos a partir da base de Entidades. Confirme a morada de recolha.');
}
function validarCampos(f) {
  const obrig = {nif: 'NIF', nome: 'Nome', telefone: 'Telefone', morada: 'Morada', freguesia: 'Freguesia', objetos: 'Objetos para recolha', codigo: 'Código Funchal Alerta'};
  const falta = Object.keys(obrig).filter(k => !String(f[k] || '').trim());
  falta.forEach(k => { const el = $('#f_' + k); if (el) el.classList.add('bad'); });
  return falta.map(k => obrig[k]);
}
async function confirmarHold() {
  if (!await DB.persist()) return null;
  const r = holdAtual();
  if (!r) return null;
  const todos = [r, ...N.extra.map(id => DB.get('agend', id))];
  if (todos.some(x => !x || x.codigo !== 'A agendar' || ocupante(x.data, x.horario)?.id !== x.id)) { const perd = {...r, horario: N.bdp ? intervalo(BDP.horarios) : r.horario}; soltarHolds(); horarioPerdido([perd]); return null; }
  return r;
}
async function agendar() {
  coletar(); const f = N.f;
  if (N.tol) return registarTolerancia();
  if (!N.bdp && !f.conditions_informed) { $('#f_conditions_informed')?.focus(); return toast('Confirme que o munícipe foi informado de todas as condições do serviço.', 'warn'); }
  const falta = validarCampos(f);
  if (falta.length) return toast('Preencha os campos assinalados a vermelho. Estes são de preenchimento obrigatório.', 'warn');
  const cod = formatarCodigo(f.codigo);
  if (!cod) { $('#f_codigo').classList.add('bad'); return toast('O código Funchal Alerta não é válido.', 'warn'); }
  const nif = digits(f.nif);
  if (nif.length !== 9 && !await confirmDlg(`O NIF indicado (${esc(f.nif)}) não tem 9 dígitos. Gravar mesmo assim?`, {ok: 'Gravar'})) return;
  const duplicates = cod !== 'TOLERÂNCIA' && !/^FNC-0+-/.test(cod) ? await DB.query({code: cod, per_page: 200, list: 1}) : {data: []};
  const dup = duplicates.data.filter(r => r.id !== N.hold && ativo(r));
  if (dup.length && !await confirmDlg(`Já existe um agendamento activo com o código <b>${esc(cod)}</b> (${dup.map(r => `${fmtY(r.data)} ${esc(r.horario)}`).join(', ')}). Agendar mesmo assim?`, {ok: 'Agendar'})) return;
  const r = await confirmarHold(); if (!r) return;
  const dados = {nif: nif || f.nif.trim(), nome: f.nome.trim(), telefone: f.telefone.trim(), email: f.email.trim(), morada: f.morada.trim(), freguesia: f.freguesia, objetos: f.objetos.trim(), obs: f.obs.trim(), codigo: cod, dataRegisto: nowStr(), utilizador: Session.login, sid: null, ate: null};
  const extras = N.extra.map(id => DB.get('agend', id));
  if (!N.bdp) dados.conditions_informed = f.conditions_informed;
  if (extras.length) dados.grupo = r._c;
  if (N.excecao) dados.excecao = N.excecao;
  [r, ...extras].forEach(x => { Object.assign(x, dados); addHist(x, `Agendado em ${tsH()} por ${Session.login}${extras.length ? ` (${N.bdp ? 'Banco de Portugal, ' : ''}${intervalo([r, ...extras].map(y => y.horario))})` : ''}${N.excecao ? ' (horário de exceção)' : ''}`); DB.stamp(x); }); DB.save();
  if (!await DB.persist()) return;
  N.excecao = '';
  N.done = r.id; N.hold = null; N.extra = []; clearInterval(N.refresh);
  toast('Agendamento registado com sucesso!'); VIEWS.novo(); renderNav();
  CigmaNotifications.offer(r.id, 'confirmed');
}
async function registarTolerancia() {
  const r = await confirmarHold(); if (!r) return;
  N.extra.forEach(id => DB.remove('agend', id)); N.extra = []; N.bdp = false;
  const extra = N.tolDia ? HORARIOS.filter(h => h !== r.horario && !ocupante(r.data, h)) : [];
  Object.assign(r, {codigo: 'TOLERÂNCIA', dataRegisto: nowStr(), utilizador: Session.login, sid: null, ate: null}); addHist(r, `Tolerância registada em ${tsH()} por ${Session.login}`); DB.stamp(r);
  extra.forEach(h => { const x = DB.insert('agend', {data: r.data, horario: h, codigo: 'TOLERÂNCIA', dataRegisto: nowStr(), utilizador: Session.login, _t0: Date.now()}); addHist(x, `Tolerância registada em ${tsH()} por ${Session.login}`); });
  DB.save(); if (!await DB.persist()) return; N.done = r.id; N.hold = null; clearInterval(N.refresh);
  toast(`Tolerância registada em ${1 + extra.length} horário(s) de ${fmtY(r.data)}.`); VIEWS.novo(); renderNav();
}
async function reservarHorario() {
  if (!await confirmDlg('Pretende reservar este horário?<br><br>Atenção: qualquer informação escrita no formulário não será guardada.<br><br>Esta ação não configura um agendamento.', {ok: 'Reservar', title: 'Confirmar reserva'})) return;
  const r = await confirmarHold(); if (!r) return;
  const agora = nowStr();
  const extras = N.extra.map(id => DB.get('agend', id));
  [r, ...extras].forEach(x => { Object.assign(x, {codigo: 'Reserva', utilizador: Session.login, dataRegisto: agora, ate: null}, extras.length ? {grupo: r._c, bdp: N.bdp} : {}); DB.stamp(x); }); DB.save();
  if (!await DB.persist()) return;
  N.hold = null; N.extra = []; N.f = {}; clearInterval(N.refresh);
  const exp = new Date(expiraEm(r));
  modal({title: 'Reserva efetuada', body: `<p style="margin-top:0">Horário reservado com sucesso!</p><p>Se não efetuar o agendamento dentro de 1 hora, a sua reserva será automaticamente eliminada às <b>${exp.toLocaleTimeString('pt-PT')}</b>.</p><p class="muted" style="margin-bottom:0">Esta ação não configura um agendamento. Para continuar, use «Continuar» nas Reservas ativas, por baixo do calendário.</p>`, actions: [{label: 'OK', cls: 'pri'}]});
  abrirNovo({novo: true}); UI.view = 'novo'; render();
}
async function cancelarNovo() {
  const r = holdAtual();
  if (r) toast('O agendamento foi cancelado e o horário voltou a ficar disponível.');
  soltarHolds(); if (!await DB.persist()) return; N.f = {}; clearInterval(N.refresh);
  abrirNovo({novo: true}); UI.view = 'novo'; render();
}
async function continuarReserva(id) {
  if (UI.view === 'novo' && !await sairNovo(true)) return;
  await DB.detail(id, true); const r0 = DB.get('agend', id); if (!r0 || r0.codigo !== 'Reserva') return toast('Esta reserva já não existe.', 'warn');
  const g = grupoDe(r0).filter(x => x.codigo === 'Reserva'); const r = g[0]; const bdp = !!r.bdp;
  g.forEach(x => { Object.assign(x, {codigo: 'A agendar', sid: SID, ate: Date.now() + HOLD_MIN * 60e3, grupo: null, bdp: null}); DB.stamp(x); }); DB.save();
  if (!await DB.persist()) return;
  UI.prev = {view: UI.view, params: UI.params}; UI.view = 'novo'; UI.params = {};
  Object.assign(N, {f: bdp ? {nif: BDP.nif, nome: 'Banco de Portugal', morada: 'Avenida Arriaga', freguesia: 'Sé', objetos: 'Diversos', codigo: '0', telefone: '291 202 470'} : {}, tol: false, tolDia: true, done: null, alterar: false});
  abrirNovo({hold: r.id, extra: g.slice(1).map(x => x.id), bdp}); render();
}
function novoConcluido() {
  const r = DB.get('agend', N.done);
  if (!r) { N.done = null; return VIEWS.novo(); }
  const tol = estadoDe(r) === 'Tolerância';
  const resumo = tol ? '' : `Remoção a pedido agendada\nData: ${fmtY(r.data)} (${diaSemana(r.data)})\nHorário: ${horarioTxt(r)}\nCódigo: ${r.codigo}\nNome: ${r.nome}\nMorada: ${r.morada} - ${r.freguesia}\nObjetos: ${r.objetos}`;
  $('#view').innerHTML = `
    <div class="head"><div><h1 class="h">Novo pedido</h1></div></div>
    <div class="card" style="max-width:760px"><div class="cb">
      <div class="al ok" style="margin-bottom:16px">${ic('check')}<div><b>${tol ? 'Tolerância registada' : 'Agendamento registado com sucesso!'}</b>${cap(diaSemana(r.data))}, ${fmtY(r.data)} · ${esc(horarioTxt(r))}${tol ? '' : ` · ${esc(r.codigo)}`}</div></div>
      ${tol ? '' : `<dl class="kv"><dt>Nome</dt><dd>${esc(r.nome)}</dd><dt>NIF</dt><dd>${esc(fmtNif(r.nif))}</dd><dt>Telefone</dt><dd>${esc(r.telefone)}</dd><dt>Morada</dt><dd>${esc(r.morada)} - ${esc(r.freguesia)}</dd><dt>Objetos</dt><dd>${esc(r.objetos)}</dd>${r.obs ? `<dt>Observações</dt><dd>${esc(r.obs)}</dd>` : ''}</dl>`}
      ${avisoFolha(r.data) ? `<div class="al warn mt12">${ic('alert')}<div>${avisoFolha(r.data)}</div></div>` : ''}
      <div class="row mt16">${tol ? '' : `<button class="btn" id="cCopy">${ic('copy')}Copiar resumo</button>`}<button class="btn" id="cAbrir">${ic('file')}Abrir registo</button><span style="flex:1"></span><button class="btn" id="cAgenda">${ic('cal')}Ver na Agenda</button><button class="btn pri" id="cNovo">${ic('plus')}Novo pedido</button></div>
    </div></div>`;
  if ($('#cCopy')) $('#cCopy').onclick = () => copyText(resumo);
  $('#cAbrir').onclick = () => go('reg', {id: r.id});
  if ($('#cAgenda')) $('#cAgenda').onclick = () => go('agenda', {data: r.data});
  $('#cNovo').onclick = () => go('novo', {novo: true});
}
/* painel lateral: pedidos anteriores do NIF, notas, preços, regras */
function renderNovoSide() {
  const box = $('#nSide'); if (!box) return;
  const c = DB.d.config; const n = digits(N.f.nif);
  const ant = N.previousNif === n ? N.previous || [] : [];
  box.innerHTML = `
    ${ant.length ? `<div class="card"><div class="ch">${ic('hist')}Pedidos anteriores deste NIF<span class="tag" style="margin-left:4px">${ant.length}</span>${ant[0].morada ? '<span class="sp"></span><button class="btn sm" id="sUsar">Usar dados</button>' : ''}</div><div class="cb mini" style="padding-top:4px;padding-bottom:4px">
      ${ant.slice(0, 5).map(r => `<a data-reg="${r.id}"><div class="mt">${fmtY(r.data)} · ${esc(r.horario)} ${badge(estadoDe(r))}</div><div class="ms">${esc(r.codigo)} · ${esc(r.objetos)}</div></a>`).join('')}</div></div>` : ''}
    ${c.txtNotas ? `<div class="card ccond"><div class="ch">${ic('note')}Condições do Serviço</div><div class="cb rich">${richHtml(c.txtNotas)}</div></div>` : ''}
    <div class="card cprecos"><div class="ch">${ic('euro')}Preços c/IVA · ${esc(c.precoAno)}</div><div class="cb">${tabelaPrecos()}</div></div>
    ${naoRecolhe('cprecos')}`;
  if ($('#sUsar')) $('#sUsar').onclick = () => { const a = ant[0]; coletar(); ['nome', 'telefone', 'email', 'morada', 'freguesia'].forEach(k => { if (a[k]) N.f[k] = a[k]; }); renderFormulario(); toast(`Dados preenchidos a partir do pedido de ${fmtY(a.data)}.`); };
  $$('[data-reg]', box).forEach(el => el.onclick = () => abrirRegistoModal(el.dataset.reg));
  /* ecrãs largos: os preços ficam numa terceira coluna, sempre visível */
  const np = $('#nPrecos'); if (np) np.innerHTML = `<div class="card"><div class="ch">${ic('euro')}Preços c/IVA · ${esc(c.precoAno)}</div><div class="cb">${tabelaPrecos()}</div></div>${naoRecolhe('')}`;
}
function naoRecolhe(cls) {
  const c = DB.d.config;
  return `<div class="card ${cls}"><div class="ch">${ic('ban')}O que não se recolhe</div><div class="cb rich">${richHtml(c.txtNaoRecolhe)}</div></div>
    ${c.linkOperadores ? `<a class="btn ${cls}" href="${esc(c.linkOperadores)}" target="_blank" rel="noopener">${ic('ext')}Lista de operadores de gestão de resíduos</a>` : ''}`;
}
function tabelaPrecos() {
  const c = DB.d.config; const p = +c.precoPart || 0, e = +c.precoEmp || 0;
  return `<div class="price"><span class="hd">Duração</span><span class="hd" style="text-align:right">Particulares</span><span class="hd" style="text-align:right">Empresas</span>
    ${['15 minutos', '30 minutos', '45 minutos', '1 hora'].map((t, i) => `<span>${t}</span><span class="v">${euro(p * (i + 1))}</span><span class="v">${euro(e * (i + 1))}</span>`).join('')}</div>`;
}
/* ficha resumida num modal (para não perder o pedido em curso) */
async function abrirRegistoModal(id) {
  await DB.detail(id, true);
  const r = DB.get('agend', id); if (!r) return;
  modal({title: `Registo ${r.id} · ${esc(r.codigo)}`, wide: true, body: fichaKV(r), actions: [{label: 'Fechar', cls: 'pri'}]});
}
function fichaKV(r) {
  return `<dl class="kv" style="grid-template-columns:150px 1fr">
    <dt>Estado</dt><dd>${badge(estadoDe(r))}</dd><dt>Data</dt><dd>${fmtY(r.data)} · ${esc(r.horario)}</dd><dt>Código</dt><dd>${esc(r.codigo)}</dd>
    <dt>Nome</dt><dd>${esc(r.nome)}</dd><dt>NIF</dt><dd>${esc(fmtNif(r.nif))}</dd><dt>Telefone</dt><dd>${esc(r.telefone)}</dd><dt>Email</dt><dd>${esc(r.email)}</dd>
    <dt>Morada</dt><dd>${esc(r.morada)}${r.freguesia ? ' - ' + esc(r.freguesia) : ''}</dd><dt>Objetos</dt><dd>${esc(r.objetos)}</dd><dt>Observações</dt><dd>${esc(r.obs)}</dd>
    <dt>Serviço efetuado?</dt><dd>${esc(r.servico)}</dd><dt>Motivo</dt><dd>${esc(r.motivo)}</dd><dt>Data do registo</dt><dd>${fmtDTs(r.dataRegisto)}</dd><dt>Utilizador</dt><dd>${esc(r.utilizador)}</dd></dl>
    ${r.historico ? `<div class="lbl mt12">Histórico</div><div class="hist">${esc(r.historico)}</div>` : ''}`;
}
</script>
<script>
/* =====================================================================
   CONSULTA  (pesquisa por NIF, referência FNC-…-aa, data dd/mm/aaaa ou texto)
   ===================================================================== */
const CQ = {q: '', estado: '', periodo: 'todos', page: 1};
function tipoPesquisa(v) {
  v = String(v || '').trim();
  if (!v) return null;
  if (/^\d{9}$/.test(v.replace(/\s/g, ''))) return 'NIF';
  if (/^FNC/i.test(v) || /^\d{4,}-\d{2}$/.test(v)) return 'FNC';
  if (/^\d{1,2}\/\d{1,2}\/\d{4}$/.test(v)) return 'DATA';
  return 'TEXTO';
}
async function consultaFiltrar() {
  const rows = []; let page = 1, last; const filters = {q: CQ.q, estado: CQ.estado, periodo: CQ.periodo, list: 1, per_page: 200};
  do { const result = await DB.query({...filters, page}); rows.push(...result.data); last = result.meta.last_page; page++; } while (page <= last);
  return {rows};
}

/* vista Lista da Agenda (antiga Consulta) */
function agendaLista() {
  $('#agBody').innerHTML = `
  <div class="card">
    <div class="ch"><span class="tag" id="cqTipo"></span><span id="cqDia"></span><span class="sp"></span>
      <select class="in" id="cqPer" style="width:auto;min-height:32px"><option value="todos">Todas as datas</option><option value="futuros" ${CQ.periodo === 'futuros' ? 'selected' : ''}>De hoje em diante</option><option value="passados" ${CQ.periodo === 'passados' ? 'selected' : ''}>Anteriores a hoje</option></select>
      <button class="btn sm" id="cqCsv">${ic('down')}CSV</button><button class="btn sm" id="cqPdf">${ic('pdf')}PDF</button></div>
    <div class="ch" id="cqChips"></div>
    <div id="cqRes"></div>
  </div>`;
  $('#cqPer').onchange = e => { CQ.periodo = e.target.value; CQ.page = 1; renderCRes(); };
  const exportRows = async () => (await consultaFiltrar()).rows;
  const cols = [['id', 'ID'], ['data', 'DATA'], ['horario', 'HORÁRIO'], ['codigo', 'CÓDIGO'], ['estado', 'ESTADO'], ['nome', 'NOME'], ['nif', 'NIF'], ['telefone', 'TELEFONE'], ['email', 'EMAIL'], ['morada', 'MORADA'], ['freguesia', 'FREGUESIA'], ['objetos', 'OBJETOS PARA RECOLHA'], ['obs', 'OBSERVAÇÕES'], ['dataRegisto', 'DATA DO REGISTO'], ['utilizador', 'UTILIZADOR'], ['servico', 'SERVIÇO EFETUADO?'], ['motivo', 'MOTIVO'], ['historico', 'HISTÓRICO']];
  $('#cqCsv').onclick = async () => download(`remocoes_consulta_${hoje()}.csv`, toCSV(await exportRows(), cols.map(([k, l]) => ({label: l, get: r => k === 'estado' ? estadoDe(r) : k === 'data' ? fmtY(r.data) : k === 'dataRegisto' ? fmtDTs(r.dataRegisto) : r[k]}))), 'text/csv;charset=utf-8');
  $('#cqPdf').onclick = async () => {
    const rows = await exportRows();
    if (!rows.length) return toast('Não existem registos para exportar.', 'warn');
    const filtros = [CQ.q ? `Pesquisa: ${CQ.q}` : 'Todos os registos', CQ.estado ? `Estado: ${CQ.estado}` : '', CQ.periodo !== 'todos' ? (CQ.periodo === 'futuros' ? 'De hoje em diante' : 'Anteriores a hoje') : ''].filter(Boolean).join(' · ');
    const pdf = pdfTabela({titulo: 'Remoções a Pedido · Consulta', subtitulo: `${filtros} · ${rows.length} registo${rows.length === 1 ? '' : 's'} · Gerado em ${fmtDT(nowStr())} por ${Session.login || '—'}`,
      cols: [{l: 'Data', w: 52, g: r => fmtY(r.data)}, {l: 'Horário', w: 56, g: r => r.horario}, {l: 'Código', w: 78, g: r => r.codigo}, {l: 'Nome', w: 150, g: r => r.nome}, {l: 'NIF', w: 52, g: r => r.nif},
        {l: 'Morada', w: 170, g: r => [r.morada, r.freguesia].filter(Boolean).join(' - ')}, {l: 'Objetos', w: 160, g: r => r.objetos}, {l: 'Estado', w: 66, g: r => estadoDe(r)}], rows});
    download(`remocoes_consulta_${hoje()}.pdf`, new Blob([pdf], {type: 'application/pdf'}));
  };
  renderCRes();
}
async function renderCRes() {
  syncPageUrl();
  const request = JSON.stringify([CQ.q, CQ.estado, CQ.periodo, CQ.page]); const PAGE = linhasPorPagina();
  const result = await DB.query({q: CQ.q, estado: CQ.estado, periodo: CQ.periodo, page: CQ.page, per_page: PAGE, list: 1});
  if (!$('#cqRes') || request !== JSON.stringify([CQ.q, CQ.estado, CQ.periodo, CQ.page])) return;
  const rows = result.data, t = tipoPesquisa(CQ.q), contagem = result.meta.states;
  $('#cqTipo').textContent = t ? `Pesquisa por ${t === 'TEXTO' ? 'texto' : t === 'DATA' ? 'data' : t}: ${CQ.q.trim()}` : 'Todos os registos';
  const dp = t === 'DATA' ? (parseFlex(CQ.q.trim()) || '').slice(0, 10) : '';
  $('#cqDia').innerHTML = dp ? `<button class="btn sm" id="cqAbrirDia">${ic('truck')}Abrir este dia na vista Dia</button>` : '';
  if (dp) $('#cqAbrirDia').onclick = () => { AG.data = dp; AG.modo = 'dia'; VIEWS.agenda(); };
  const total = Object.values(contagem).reduce((a, b) => a + b, 0);
  $('#cqChips').innerHTML = `<div class="chips"><button class="chipb ${!CQ.estado ? 'on' : ''}" data-ce="">Todos <b>${total}</b></button>${ESTADOS.filter(e => contagem[e]).map(e => `<button class="chipb ${CQ.estado === e ? 'on' : ''}" data-ce="${esc(e)}">${esc(e)} <b>${contagem[e]}</b></button>`).join('')}</div>`;
  $$('[data-ce]').forEach(b => b.onclick = () => { CQ.estado = CQ.estado === b.dataset.ce ? '' : b.dataset.ce; CQ.page = 1; renderCRes(); });
  const pages = result.meta.last_page; if (CQ.page > pages) { CQ.page = pages; return renderCRes(); }
  const ini = (CQ.page - 1) * PAGE; const pg = rows;
  $('#cqRes').innerHTML = !rows.length ? `<div class="empty"><b>Nenhum resultado encontrado</b>Verifique o NIF, a referência ou a data indicada.</div>` : `
    <div class="tw"><table class="t"><thead><tr><th>Data</th><th>Horário</th><th>Código</th><th>Nome</th><th>NIF</th><th>Morada</th><th>Objetos</th><th>Estado</th></tr></thead><tbody>
    ${pg.map(r => `<tr class="cl" data-reg="${r.id}"><td class="num"><b>${fmtY(r.data)}</b></td><td class="num mut">${esc(r.horario)}</td><td class="num">${esc(r.codigo === 'Reserva' ? '' : r.codigo)}</td><td class="wrap" title="${esc(r.nome)}">${esc(r.nome)}</td><td class="num mut">${esc(r.nif)}</td>
      <td class="wrap" title="${esc(r.morada)}">${esc([r.morada, r.freguesia].filter(Boolean).join(' - '))}</td><td class="wrap mut" title="${esc(r.objetos)}">${esc(r.objetos)}</td><td>${badge(estadoDe(r))}</td></tr>`).join('')}</tbody></table></div>
    <div class="pager"><span>${ini + 1} - ${Math.min(ini + PAGE, result.meta.total)} de ${result.meta.total} resultados</span>
      <span class="row" style="gap:6px"><button class="btn sm" id="pgPrev" ${CQ.page <= 1 ? 'disabled' : ''}>${ic('left')}</button>
      <select class="in" id="pgSel" style="width:auto;min-height:30px;padding:3px 8px">${Array.from({length: pages}, (_, i) => `<option ${i + 1 === CQ.page ? 'selected' : ''}>${i + 1}</option>`).join('')}</select> de ${pages}
      <button class="btn sm" id="pgNext" ${CQ.page >= pages ? 'disabled' : ''}>${ic('right')}</button></span></div>`;
  if ($('#pgPrev')) { $('#pgPrev').onclick = () => { CQ.page--; renderCRes(); }; $('#pgNext').onclick = () => { CQ.page++; renderCRes(); }; $('#pgSel').onchange = e => { CQ.page = +e.target.value; renderCRes(); }; }
  bindRegs($('#cqRes'));
  const tr = $('#cqRes tbody tr'); if (tr) LPP.alt = tr.offsetHeight || LPP.alt;
}
/* linhas por página da Lista: as que cabem no ecrã (mínimo 12) */
const LPP = {alt: 39};
function linhasPorPagina() {
  const el = $('#cqRes'); if (!el) return PAGE;
  const topo = el.getBoundingClientRect().top + scrollY;
  return Math.max(PAGE, Math.floor((innerHeight - topo - 42 - 56 - 20) / LPP.alt));
}
window.addEventListener('resize', debounce(() => { if (UI.view === 'agenda' && AG.modo === 'lista' && $('#cqRes')) renderCRes(); }, 250));

/* =====================================================================
   REGISTO (ficha): editar dados, reagendar, cancelar, validar
   ===================================================================== */
const R = {rec: null, editing: false, dirty: false, baseM: 0, warned: false};
const RF = [['nif', 'NIF'], ['codigo', 'Código Funchal Alerta'], ['nome', 'Nome'], ['telefone', 'Telefone'], ['email', 'Email'], ['morada', 'Morada'], ['freguesia', 'Freguesia'], ['objetos', 'Objetos para recolha'], ['obs', 'Observações']];
VIEWS.reg = function () {
  const r = R.rec = R.rec ? DB.get('agend', R.rec.id) : null;
  if (!r) { $('#view').innerHTML = `<div class="empty"><b>Registo não encontrado</b>Pode ter sido eliminado.</div>`; return; }
  const e = estadoDe(r), h = hoje();
  const podeAlterar = e === 'Agendado' && r.data >= h;
  const lock = DB.lockOf('agend:' + r.id);
  const meuRes = e === 'Reservado' && norm(r.utilizador) === norm(Session.login);
  const prev = UI.prev && UI.prev.view !== 'reg' ? UI.prev : {view: 'consulta'};
  const nomesV = {pedidos: 'Pedidos', consulta: 'Agenda', agenda: 'Agenda', novo: 'Novo pedido'};
  $('#view').innerHTML = `
  <div class="phead"><button class="btn ghost" id="rBack">${ic('left')}${esc(nomesV[prev.view] || 'Voltar')}</button><span class="idn">${esc(r.codigo === 'Reserva' || r.codigo === 'A agendar' ? 'Registo ' + r.id : r.codigo)}</span>${badge(e)}${R.editing ? '<span class="ed">Em edição</span>' : ''}<span class="sp"></span>
    ${!R.editing && podeAlterar ? `<button class="btn" id="rEdit" ${lock ? 'disabled' : ''}>${ic('edit')}Editar dados</button><button class="btn" id="rReag" ${lock ? 'disabled' : ''}>${ic('repeat')}Reagendar</button><button class="btn dan" id="rCanc" ${lock ? 'disabled' : ''}>${ic('x')}Cancelar</button>` : ''}
    ${meuRes ? `<button class="btn pri" id="rCont">Continuar agendamento</button><button class="btn dan" id="rDelRes">${ic('trash')}Eliminar reserva</button>` : ''}
    ${e === 'Tolerância' && r.data >= h ? `<button class="btn dan" id="rDelTol">${ic('trash')}Remover tolerância</button>` : ''}
    ${R.editing ? `<button class="btn" id="rEditCancel">Cancelar edição</button><button class="btn pri" id="rSave">${ic('save')}Gravar alterações</button>` : ''}</div>
  ${lock ? `<div class="al warn" style="margin-bottom:16px">${ic('lock')}<div><b>Em edição por ${esc(lock.nome || lock.por)}</b>Aguarde que termine para alterar este registo.</div></div>` : ''}
  ${duplicados(r.data, r.horario) && ativo(r) ? `<div class="al err" style="margin-bottom:16px">${ic('alert')}<div><b>Horário duplicado</b>Existe outro registo activo em ${fmtY(r.data)} ${esc(r.horario)}. Reagende um deles.</div></div>` : ''}
  <div class="pgrid">
    <div class="pcol">
      <div class="card"><div class="ch">${ic('user')}Dados do pedido</div><div class="cb">
        <fieldset id="rFs" ${R.editing ? '' : 'disabled'}><div class="fg">
          ${RF.map(([k, l]) => {
            const v = r[k] ?? '';
            const full = ['nome', 'objetos', 'obs'].includes(k) ? 'full' : '';
            const ctl = k === 'freguesia' ? `<select class="in" id="r_${k}"><option value=""></option>${FREGUESIAS.concat(v && !FREGUESIAS.includes(v) ? [v] : []).map(x => `<option ${x === v ? 'selected' : ''}>${esc(x)}</option>`).join('')}</select>`
              : k === 'objetos' || k === 'obs' ? `<textarea class="in" id="r_${k}" rows="${k === 'objetos' ? 3 : 2}">${esc(v)}</textarea>` : `<input class="in" id="r_${k}" value="${esc(v)}">`;
            return `<div class="f ${full}"><label for="r_${k}">${l}</label>${ctl}</div>`; }).join('')}
        </div></fieldset></div></div>
    </div>
    <aside class="pside">
      <div class="card"><div class="ch">${ic('cal')}Agendamento</div><div class="cb"><dl class="kv">
        <dt>Data</dt><dd><b>${cap(diaSemana(r.data))}, ${fmtY(r.data)}</b></dd><dt>Horário</dt><dd><b>${esc(horarioTxt(r))}</b>${grupoDe(r).length > 1 ? `<div class="hint" style="margin:0">${r.nif === BDP.nif ? 'Banco de Portugal · ' : ''}${grupoDe(r).filter(x => x.data === r.data).length} horários</div>` : ''}</dd><dt>Estado</dt><dd>${badge(e)}${e === 'Reservado' ? ` <span class="hint" style="display:inline" data-exp="${expiraEm(r)}"></span>` : ''}</dd>
        <dt>Serviço efetuado?</dt><dd>${esc(r.servico) || '<span class="muted">—</span>'}</dd><dt>Motivo</dt><dd>${esc(r.motivo) || '<span class="muted">—</span>'}</dd>
        <dt>Data do registo</dt><dd>${fmtDTs(r.dataRegisto) || '—'}</dd><dt>Utilizador</dt><dd>${esc(utilizadorNome(r.utilizador)) || '—'}</dd><dt>ID</dt><dd class="muted">${r.id}${r._acc ? ' · importado do Access' : ''}</dd></dl>
        ${['Agendado', 'Realizado', 'Não realizado'].includes(e) && r.data <= h ? `<div class="row mt12"><button class="btn sm" id="rVal">${ic('check')}Validar serviço</button></div>` : ''}
      </div></div>
      ${r._request_id ? `<div class="card"><div class="ch">Notificações<span class="sp"></span><button class="btn sm" id="rNotify">SMS</button>${Session.user?.canSendNotifications ? '<button class="btn sm" id="rEmail">Email</button>' : ''}</div><div class="cb" id="requestNotifications">A carregar notificações…</div></div>` : ''}
      <div class="card"><div class="ch">${ic('hist')}Histórico</div><div class="cb"><div class="hist">${esc(r.historico) || 'Sem registos.'}</div></div></div>
    </aside>
  </div>`;
  const on = (id, fn) => { const el = $('#' + id); if (el) el.onclick = fn; };
  on('rBack', async () => { if (R.editing && R.dirty && !await confirmDlg('Existem alterações por gravar. Pretende sair sem gravar?', {ok: 'Sair sem gravar', danger: true})) return; if (DB.saveDirty && !await DB.flush()) return; if (R.editing) await DB.releaseLock('agend:' + r.id); R.editing = false; R.dirty = false; location.assign(window.CIGMA_PAGE.returnUrl); });
  on('rEdit', async () => { await DB.detail(r.id, true); const l = DB.lockOf('agend:' + r.id); if (l) return toast(`Em edição por ${esc(l.nome || l.por)}.`, 'warn'); if (!await DB.setLock('agend:' + r.id)) return; R.editing = true; R.dirty = false; R.baseM = r._m; R.warned = false; VIEWS.reg(); });
  on('rEditCancel', async () => { await DB.releaseLock('agend:' + r.id); R.editing = false; R.dirty = false; VIEWS.reg(); });
  on('rSave', gravarEdicao);
  on('rReag', () => reagendar(r));
  on('rCanc', () => cancelarRegisto(r));
  on('rCont', () => continuarReserva(r.id));
  on('rDelRes', async () => { if (await confirmDlg('Tem a certeza que pretende eliminar esta reserva?', {ok: 'Eliminar', danger: true})) { grupoDe(r).filter(x => x.codigo === 'Reserva').forEach(x => DB.remove('agend', x.id)); go('novo', {novo: true}); } });
  on('rDelTol', async () => { if (await confirmDlg(`Remover a tolerância de ${fmtY(r.data)} ${esc(r.horario)}? O horário volta a ficar livre.`, {ok: 'Remover', danger: true})) { DB.remove('agend', r.id); if (!await DB.persist()) return; toast('Tolerância removida.'); go(prev.view, prev.params || {}); } });
  on('rVal', () => validarRegisto(r, () => VIEWS.reg()));
  on('rNotify', () => CigmaNotifications.offer(r.id, e === 'Cancelado' ? 'cancelled' : e === 'Não realizado' ? 'not_completed' : 'information', true));
  on('rEmail', () => CigmaEmails.offer(r.id, e === 'Cancelado' ? 'cancelled' : 'confirmed'));
  if (r._request_id) CigmaNotifications.history(r.id, $('#requestNotifications'));
  if (R.editing) {
    $$('#rFs .in').forEach(el => el.addEventListener('input', () => { R.dirty = true; el.classList.remove('bad'); }));
    $('#r_telefone').addEventListener('input', e => { const v = fmtTel(e.target.value); if (v !== e.target.value && e.target.selectionStart === e.target.value.length) e.target.value = v; });
    $('#r_codigo').addEventListener('blur', e => { const c = formatarCodigo(e.target.value); if (c) e.target.value = c; });
  }
  tickExp();
};
async function gravarEdicao() {
  const r = DB.get('agend', R.rec.id); const o = {};
  RF.forEach(([k]) => o[k] = $('#r_' + k).value.trim());
  const obrig = {nome: 'Nome', nif: 'NIF', telefone: 'Telefone', morada: 'Morada', freguesia: 'Freguesia', objetos: 'Objetos para recolha', codigo: 'Código Funchal Alerta'};
  const falta = Object.keys(obrig).filter(k => !o[k]);
  if (falta.length) { falta.forEach(k => $('#r_' + k).classList.add('bad')); return toast('Preencha os seguintes campos obrigatórios: ' + falta.map(k => obrig[k]).join(', ') + '.', 'warn'); }
  o.codigo = formatarCodigo(o.codigo); if (!o.codigo) { $('#r_codigo').classList.add('bad'); return toast('O código Funchal Alerta não é válido.', 'warn'); }
  if (/^\d[\d ]+$/.test(o.nif)) o.nif = digits(o.nif);
  const mud = RF.filter(([k]) => String(r[k] ?? '') !== o[k]).map(([, l]) => l);
  if (!mud.length) { DB.releaseLock('agend:' + r.id); R.editing = false; R.dirty = false; return VIEWS.reg(); }
  grupoAtivo(r).forEach(x => { Object.assign(x, o); addHist(x, `Dados editados em ${tsH()} por ${Session.login} (${mud.join(', ')})`); DB.stamp(x); }); DB.save();
  if (!await DB.persist()) return; await DB.releaseLock('agend:' + r.id); R.editing = false; R.dirty = false;
  toast('Alterações gravadas com sucesso.'); VIEWS.reg();
  CigmaNotifications.offer(r.id, 'information');
}
/* Reagendar (mReagendar): bloqueia o novo horário enquanto se confirma.
   Pedidos com vários horários (Banco de Portugal, 08:00–12:00) mudam todos para os mesmos horários noutro dia. */
function reagendar(r) {
  const g = grupoAtivo(r); const bloco = g.length > 1 ? {horarios: g.map(x => x.horario), nome: r.nif === BDP.nif ? 'Banco de Portugal' : 'Pedido'} : null;
  const gIds = g.map(x => x.id); const atual = bloco ? intervalo(bloco.horarios) : r.horario;
  const st = {mes: r.data >= hoje() ? r.data.slice(0, 7) : hoje().slice(0, 7), dia: null, holds: []};
  const m = modal({title: `${ic('repeat')}&nbsp; Reagendar · ${esc(r.codigo)}`, wide: true, dismiss: false, body: '<div id="rgBox"></div>',
    actions: [{label: 'Cancelar', onClick: close => { soltar(); close(); }}, {spacer: true}, {label: 'Gravar reagendamento', cls: 'pri', icon: 'save', onClick: close => gravar(close)}]});
  const box = $('#rgBox', m.ov);
  function soltar() { st.holds.forEach(id => { if (DB.get('agend', id)) DB.remove('agend', id); }); st.holds = []; }
  async function draw() {
    const requestedMonth = st.mes; await DB.monthRange(requestedMonth); if (!m.ov.isConnected || requestedMonth !== st.mes) return;
    const hs = st.holds.map(id => DB.get('agend', id)).filter(Boolean); const hd = hs[0];
    const novo = hd ? (bloco ? intervalo(hs.map(x => x.horario)) : hd.horario) : '';
    const excl = gIds.concat(st.holds);
    box.innerHTML = `
      <div class="al info" style="margin-bottom:14px">${ic('info')}<div>${hd ? `O agendamento será alterado de <strong>${fmtY(r.data)} (${esc(atual)})</strong> para <strong>${fmtY(hd.data)} (${esc(novo)})</strong>.` : `Horário actual: <strong>${fmtY(r.data)} · ${esc(atual)}</strong> (assinalado a tracejado). Clique no novo horário${bloco ? ' — só ficam disponíveis os dias com o intervalo ' + esc(atual) + ' livre' : ''}.`}</div></div>
      <div class="row" style="justify-content:space-between;margin-bottom:8px"><button class="ibtn" data-mv="-1">${ic('left')}</button><b>${cap(MESES[+st.mes.slice(5) - 1])} ${st.mes.slice(0, 4)}</b><button class="ibtn" data-mv="1">${ic('right')}</button></div>
      ${calendarioHorarios(st.mes, {mine: st.holds, bloco, excl, exceto: bloco ? r.data : '', atual: {data: r.data, horarios: g.map(x => x.horario)}})}`;
    $$('[data-mv]', box).forEach(b => b.onclick = () => { st.mes = navMes(st.mes, +b.dataset.mv); draw(); });
    $$('.hcal [data-h]', box).forEach(b => b.onclick = async () => {
      st.dia = b.dataset.d;
      await DB.printDate(st.dia); const aviso = avisoFolha(st.dia);
      if (aviso && !await confirmDlg(aviso + '<br><br>Quer mesmo continuar?', {ok: 'Continuar', title: 'Aviso'})) return;
      const hrs = bloco ? bloco.horarios : [b.dataset.h];
      if (bloco ? !blocoLivre(st.dia, hrs, excl) : ocupante(st.dia, b.dataset.h)) { toast('Esse horário já não está livre.', 'warn'); return draw(); }
      const exc = await motivoExcecao(st.dia, hrs.length, excl); if (exc === null) return; st.excecao = exc;
      soltar();
      st.holds = hrs.map(h => DB.insert('agend', {data: st.dia, horario: h, codigo: 'A agendar', excecao: st.excecao || '', utilizador: Session.login, sid: SID, _t0: Date.now(), ate: Date.now() + HOLD_MIN * 60e3}).id);
      if (!await DB.persist()) { DB.rollbackAgenda(); st.holds = []; return; }
      draw();
    });
  }
  async function gravar(close) {
    if (!st.holds.length) return toast('Escolha o novo dia e horário.', 'warn');
    if (!await DB.persist()) return null;
    const hs = st.holds.map(id => DB.get('agend', id));
    if (hs.some(hd => !hd || ocupante(hd.data, hd.horario)?.id !== hd.id)) { soltar(); toast('Esse horário foi ocupado noutro posto entretanto. Escolha outro.', 'warn', 8000); return draw(); }
    const cur = DB.get('agend', r.id); const avisoAnt = avisoFolha(cur.data);
    const novo = bloco ? intervalo(hs.map(x => x.horario)) : hs[0].horario;
    const membros = grupoAtivo(cur);
    membros.forEach(x => {
      const hd = hs.find(h => h.horario === x.horario) || hs[0];
      addHist(x, `Reagendado de ${fmtY(x.data)} (${bloco ? atual : x.horario}) para ${fmtY(hd.data)} (${novo}) em ${tsH()} por ${Session.login}${st.excecao ? ' (horário de exceção)' : ''}`);
      if (st.excecao) x.excecao = st.excecao;
      x.data = hd.data; x.horario = hd.horario; x._t0 = hd._t0; DB.stamp(x);
    });
    hs.forEach(hd => DB.remove('agend', hd.id));
    st.holds = [];
    DB.save(); if (!await DB.persist()) return; close();
    toast('Reagendamento concluído com sucesso!');
    if (avisoAnt) modal({title: `${ic('alert')}&nbsp; Folha de serviço`, body: `<p style="margin:0">${avisoAnt.replace('Se continuar, terá', 'Terá')}</p>`, actions: [{label: 'OK', cls: 'pri'}]});
    VIEWS.reg();
    CigmaNotifications.offer(r.id, 'rescheduled');
  }
  draw();
}
/* registos activos do mesmo pedido (Banco de Portugal: 4 horários) */
function grupoAtivo(r) { const g = grupoDe(r).filter(x => x.id === r.id || (ativo(x) && x.data === r.data)); return g.length ? g : [r]; }
function cancelarRegisto(r) {
  const m = modal({title: `${ic('x')}&nbsp; Cancelar pedido · ${esc(r.codigo)}`, body: `
    <p style="margin-top:0">${fmtY(r.data)} · ${esc(horarioTxt(r))} · ${esc(r.nome)}</p>
    <div class="lbl">Tipo de cancelamento</div>
    <div style="display:flex;flex-direction:column;gap:6px;margin-bottom:14px">${TIPOS_CANCEL.map((t, i) => `<label class="chk"><input type="radio" name="tc" value="${esc(t)}" ${i === 0 ? '' : ''}>${esc(t)}</label>`).join('')}</div>
    <div class="f"><label>Motivo</label><textarea class="in" id="tcMot" rows="3"></textarea></div>
    ${avisoFolha(r.data) ? `<div class="al warn mt12">${ic('alert')}<div>${avisoFolha(r.data)}</div></div>` : ''}`,
    actions: [{label: 'Fechar'}, {label: 'Gravar cancelamento', cls: 'dan', icon: 'save', onClick: async close => {
      const t = ($('input[name=tc]:checked', m.ov) || {}).value; const mot = $('#tcMot', m.ov).value.trim();
      if (!t) return toast('Selecione uma opção do tipo de cancelamento.', 'warn');
      if (t === 'Outro' && !mot) return toast('Indique o motivo do cancelamento.', 'warn');
      grupoAtivo(DB.get('agend', r.id)).forEach(cur => { cur.motivo = mot; cur.servico = t; addHist(cur, `Registo atualizado em ${tsH()} por ${Session.login}. Motivo: ${t}${mot ? ' - ' + mot : ''}`); DB.stamp(cur); }); DB.save();
      if (!await DB.persist()) return; close(); toast('Pedido cancelado com sucesso. O horário voltou a ficar disponível.'); VIEWS.reg();
      CigmaNotifications.offer(r.id, 'cancelled');
    }}]});
}
function validarRegisto(r, depois) {
  const m = modal({title: `${ic('check')}&nbsp; Serviço efetuado? · ${esc(r.codigo)}`, body: `
    <p style="margin-top:0">${fmtY(r.data)} · ${esc(r.horario)} · ${esc(r.nome)}<br><span class="muted">${esc(r.morada)}${r.freguesia ? ' - ' + esc(r.freguesia) : ''}</span></p>
    <div class="f"><label>Serviço efetuado?</label><select class="in" id="vEst"><option value=""></option><option ${r.servico === 'Sim' ? 'selected' : ''}>Sim</option><option ${r.servico === 'Não' ? 'selected' : ''}>Não</option></select></div>
    <div class="f mt12"><label>Motivo <span class="muted" style="font-weight:400">(obrigatório quando é «Não»)</span></label><textarea class="in" id="vMot" rows="3">${esc(r.servico === 'Sim' || r.servico === 'Não' || !r.servico ? r.motivo : '')}</textarea></div>`,
    actions: [{label: 'Fechar'}, {label: 'Validar', cls: 'pri', icon: 'check', onClick: async close => {
      const est = $('#vEst', m.ov).value, mot = $('#vMot', m.ov).value.trim();
      if (est === 'Não' && !mot) return toast("Tem de indicar um motivo quando o estado é 'Não'.", 'warn');
      if (!await gravarValidacao(r.id, est, mot)) return; close(); depois && depois();
    }}]});
  const sync = () => { const no = $('#vEst', m.ov).value === 'Não'; $('#vMot', m.ov).closest('.f').style.opacity = no || $('#vMot', m.ov).value ? 1 : .6; };
  $('#vEst', m.ov).onchange = sync; sync();
}
async function gravarValidacao(id, est, mot) {
  const r = DB.get('agend', id); if (!r) return;
  const g = grupoDe(r).filter(x => x.data === r.data && !/^cancelad|^outro$/i.test(x.servico || ''));
  (g.length ? g : [r]).forEach(cur => {
    if (String(cur.servico || '') === est && String(cur.motivo || '') === mot) return;
    cur.servico = est; cur.motivo = mot;
    addHist(cur, est ? `Serviço efetuado: ${est}${mot ? ' - ' + mot : ''} (validado em ${tsH()} por ${Session.login})` : `Validação do serviço anulada em ${tsH()} por ${Session.login}`);
    DB.stamp(cur);
  });
  DB.save(); const saved = await DB.persist();
  if (saved && est === 'Não') CigmaNotifications.offer(id, 'not_completed');
  return saved;
}

/* =====================================================================
   AGENDA · vista do dia (consultar, validar o serviço, imprimir a folha, agendar num horário livre)
            e vista do mês (ocupação). Substitui Calendário, Validar serviço e Imprimir agenda.
   ===================================================================== */
const AG = {modo: 'dia', data: '', y: new Date().getFullYear(), m: new Date().getMonth()};
function linhasFolha(s) {
  return HORARIOS.map(h => {
    const o = ocupante(s, h); const e = o ? estadoDe(o) : 'Livre';
    if (!o || e === 'Reservado' || e === 'Em agendamento') return {h, livre: true, pendente: !!o};
    return {h, r: o, e};
  });
}
VIEWS.agenda = function () {
  const p = UI.params || {};
  if (p.modo) AG.modo = p.modo;
  if (p.data) { AG.data = p.data; if (!p.modo) AG.modo = 'dia'; }
  if (p.mes) { const [year, month] = p.mes.split('-').map(Number); AG.y = year; AG.m = month - 1; }
  UI.params = {};
  if (!AG.data) AG.data = hoje();
  const d0 = dOf(AG.data); if (p.data || p.modo === 'dia') { AG.y = d0.getFullYear(); AG.m = d0.getMonth(); }
  syncPageUrl();
  $('#view').innerHTML = `
  <div class="head"><div><h1 class="h">Agenda</h1><div class="sub">${AG.modo === 'dia' ? 'Consulte o dia, valide os serviços efetuados e imprima a folha de serviço.' : AG.modo === 'mes' ? 'Ocupação dos 6 horários diários. Clique num dia para o abrir.' : 'Pesquise por NIF, referência (FNC-XXX-XX), data (dd/mm/aaaa) ou por nome, morada e objetos.'}</div></div>
    <div class="row"><div class="ig" style="width:330px;max-width:100%"><input class="in" id="agQ" type="search" placeholder="Pesquisar: NIF, FNC-…, dd/mm/aaaa ou nome" value="${esc(CQ.q)}" autocomplete="off"></div>
      <div class="chips"><button class="chipb ${AG.modo === 'dia' ? 'on' : ''}" data-am="dia">${ic('truck')}Dia</button><button class="chipb ${AG.modo === 'mes' ? 'on' : ''}" data-am="mes">${ic('cal')}Mês</button><button class="chipb ${AG.modo === 'lista' ? 'on' : ''}" data-am="lista">${ic('search')}Lista</button></div>
      <button class="btn pri" id="agNovo">${ic('plus')}Novo pedido</button></div></div>
  <div id="agBody"></div>`;
  $$('[data-am]').forEach(b => b.onclick = () => go('agenda', {modo: b.dataset.am, data: AG.data, ...(b.dataset.am === 'lista' ? {q: CQ.q, estado: CQ.estado, periodo: CQ.periodo, page: CQ.page} : {})}));
  $('#agNovo').onclick = () => go('novo', {novo: true});
  $('#agQ').oninput = debounce(e => {
    CQ.q = e.target.value; CQ.page = 1;
    if (!CQ.q.trim()) { if (AG.modo === 'lista') { AG.modo = 'dia'; VIEWS.agenda(); } return; }
    if (AG.modo !== 'lista') { AG.modo = 'lista'; const pos = e.target.selectionStart; VIEWS.agenda(); const i = $('#agQ'); i.focus(); i.setSelectionRange(pos, pos); }
    else renderCRes();
  }, 250);
  $('#agQ').onkeydown = e => { if (e.key === 'Escape') { e.target.value = ''; CQ.q = ''; CQ.page = 1; if (AG.modo === 'lista') { AG.modo = 'dia'; VIEWS.agenda(); } } };
  if (AG.modo === 'mes') agendaMes(); else if (AG.modo === 'lista') agendaLista(); else agendaDia();
  ajustarCabecalho();
};
async function agendaDia() {
  syncPageUrl();
  const requestedDate = AG.data; await Promise.all([DB.range(requestedDate, requestedDate, true), DB.printDate(requestedDate)]); if (UI.view !== 'agenda' || AG.modo !== 'dia' || requestedDate !== AG.data || !$('#agBody')) return;
  const s = AG.data, h = hoje(); const L = linhasFolha(s); const pv = {length: DB.metadata.pending_count || 0};
  const diasPv = (DB.metadata.pending || []).map(row => [row.data, row.count]);
  const imps = DB.all('impressoes').filter(i => i.data === s).sort((a, b) => sortPT(b.em, a.em));
  const pend = L.filter(l => l.pendente).length;
  const alteradoDepois = imps[0] ? L.filter(l => l.r && (l.r._m || 0) > (imps[0].emTs || (toDate(imps[0].em) || 0).valueOf() + 999)).length : 0;
  const validavel = s <= h; const fer = feriadoDe(s);
  const servBtns = o => `<button class="btn sm ${o.servico === 'Sim' ? 'pri' : ''}" data-vs="${o.id}" data-v="Sim">${ic('check')}Sim</button> <button class="btn sm ${o.servico === 'Não' ? 'dan' : ''}" data-vs="${o.id}" data-v="Não" style="${o.servico === 'Não' ? 'background:var(--err-soft)' : ''}">${ic('x')}Não</button>${o.servico ? ` <button class="ibtn" data-vs="${o.id}" data-v="" title="Limpar validação">${ic('trash')}</button>` : ''}${o.servico === 'Não' && o.motivo ? `<div class="hint" style="white-space:normal;max-width:220px">${esc(o.motivo)}</div>` : ''}`;
  const linha = (hr) => {
    const o = ocupante(s, hr); const e = o ? estadoDe(o) : '';
    const dup = o && duplicados(s, hr) ? ' <span class="tag off">duplicado</span>' : '';
    if (!o) return `<tr class="vazio"><td class="h">${hr}</td><td colspan="5">${diaAberto(s) ? (ocupadosDia(s) >= limiteDia() ? `Livre · <span style="color:var(--warn)">só para situações excecionais</span>` : 'Livre') : '—'}</td><td>${diaAberto(s) && s > h ? `<button class="btn sm" data-novo="${hr}">${ic('plus')}Agendar aqui</button>` : ''}</td></tr>`;
    if (e === 'Em agendamento' || e === 'Reservado') return `<tr class="vazio"><td class="h">${hr}</td><td colspan="4">${esc(e)} por ${esc(utilizadorNome(o.utilizador))}</td><td>${badge(e)} <span class="hint" style="display:inline" data-exp="${expiraEm(o)}"></span></td><td></td></tr>`;
    if (e === 'Tolerância') return `<tr class="cl" data-reg="${o.id}"><td class="h">${hr}</td><td colspan="4" class="mut">Tolerância de ponto</td><td>${badge(e)}</td><td></td></tr>`;
    return `<tr class="cl" data-reg="${o.id}"><td class="h">${hr}</td><td class="num"><b>${esc(o.codigo)}</b></td>
      <td>${esc(o.nome)}${o.nif ? `<br><span class="muted">NIF ${esc(fmtNif(o.nif))}</span>` : ''}${o.telefone ? `<br><span class="muted">${esc(o.telefone)}</span>` : ''}</td>
      <td>${esc(o.morada)}${o.freguesia ? ' - ' + esc(o.freguesia) : ''}</td><td style="white-space:pre-wrap;max-width:280px">${esc(o.objetos)}${o.obs ? `<div class="hint">${esc(o.obs)}</div>` : ''}</td>
      <td>${badge(e)}${dup}</td><td style="white-space:nowrap">${validavel ? servBtns(o) : ''}</td></tr>`;
  };
  $('#agBody').innerHTML = `
  ${fer ? `<div class="al info" style="margin-bottom:12px">${ic('info')}<div><b>${esc(fer.desc || 'Feriado')}</b>Este dia está marcado como feriado ou sem serviço.</div></div>` : ''}
  ${pend && s >= h ? `<div class="al warn" style="margin-bottom:12px">${ic('alert')}<div><b>${pend} horário(s) ainda em reserva ou em agendamento</b>Não aparecem na folha de serviço enquanto não forem agendados.</div></div>` : ''}
  ${alteradoDepois ? `<div class="al err" style="margin-bottom:12px">${ic('alert')}<div><b>A agenda deste dia foi alterada depois da última impressão da folha</b>${alteradoDepois} registo(s) alterado(s) depois de ${fmtDT(imps[0].em)}. Imprima de novo e substitua a folha entregue.</div></div>` : ''}
  <div class="split" style="grid-template-columns:minmax(0,1fr) 300px">
    <div class="card"><div class="ch"><button class="ibtn" id="agPrev" title="Dia anterior">${ic('left')}</button><input class="in" type="date" id="agData" value="${s}" style="width:auto;min-height:32px"><button class="ibtn" id="agNext" title="Dia seguinte">${ic('right')}</button>
        <button class="btn sm ghost" id="agHoje">Hoje</button><button class="btn sm ghost" id="agProx">Próximo dia útil</button><span class="sp"></span>
        <span style="font-weight:400" class="muted">${cap(diaSemana(s))}</span>
</div>
      <div class="tw"><table class="t agt"><thead><tr><th>Horário</th><th>Código</th><th>Nome / NIF / Contacto</th><th>Morada</th><th>Objetos · observações</th><th>Estado</th><th>${validavel ? 'Serviço efetuado?' : ''}</th></tr></thead><tbody>${HORARIOS.map(linha).join('')}</tbody></table></div>
      ${!validavel ? '<div class="hint" style="padding:10px 16px">A validação do serviço («Serviço efetuado?») fica disponível a partir do próprio dia.</div>' : ''}
    </div>
    <div class="gap16" id="agSide">
      <div class="card" style="border-color:var(--teal-line)"><div class="ch" style="background:var(--teal-soft);border-radius:var(--r) var(--r) 0 0">${ic('print')}Folha de serviço · ${fmtY(s)}</div><div class="cb">
        ${imps.length ? `<a href="#" id="agFolha" class="row" style="gap:8px;flex-wrap:nowrap;text-decoration:none;color:var(--text);margin-bottom:10px" title="Abrir ${esc(imps[0].ficheiro || imps[0].nome || nomeFolha(s))}">${ic('pdf')}<b style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;text-decoration:underline;text-underline-offset:3px">${esc(imps[0].nome || (imps[0].ficheiro || nomeFolha(s)).split('\\').pop())}</b></a>` : ''}
        ${alteradoDepois ? '<div class="hint err" style="margin:0 0 8px">A agenda mudou depois da impressão.</div>' : ''}<button class="btn pri" id="agPrint2" style="width:100%;justify-content:center;padding:10px 13px;font-size:14px">${ic(imps.length ? 'repeat' : 'print')}${imps.length ? 'Atualizar folha e imprimir' : 'Imprimir'}</button></div></div>
      <div class="card"><div class="ch">${ic('alert')}Serviços por validar<span class="tag" style="margin-left:4px;${pv.length ? 'background:var(--warn-soft);color:var(--warn)' : ''}">${pv.length}</span></div>
        ${diasPv.length ? `<div class="list" id="agPv">${diasPv.map(([d, n]) => `<div class="it ${d === s ? 'on' : ''}" data-vd="${d}"><div class="x"><b>${fmtY(d)}</b><small>${cap(diaSemana(d))}</small></div><span class="tag" style="background:var(--warn-soft);color:var(--warn)">${n}</span></div>`).join('')}</div>`
          : '<div class="empty" style="padding:18px">Todos os serviços dos últimos 120 dias estão validados.</div>'}</div>
    </div>
  </div>`;
  const ir = d => { AG.data = d; agendaDia(); };
  $('#agData').onchange = e => { if (e.target.value) ir(e.target.value); };
  $('#agPrev').onclick = () => ir(addDias(s, -1));
  $('#agNext').onclick = () => ir(addDias(s, 1));
  $('#agHoje').onclick = () => ir(hoje());
  $('#agProx').onclick = () => ir(proximoDiaUtil());
  if ($('#agPrint2')) $('#agPrint2').onclick = () => imprimirFolha(s);
  if ($('#agFolha')) $('#agFolha').onclick = e => { e.preventDefault(); abrirFolha(s); };
  ajustarListaPv();
  $$('[data-vd]').forEach(el => el.onclick = () => ir(el.dataset.vd));
  $$('[data-novo]').forEach(b => b.onclick = e => { e.stopPropagation(); go('novo', {novo: true, dia: s, horario: b.dataset.novo}); });
  $$('[data-vs]').forEach(b => b.onclick = async e => {
    e.stopPropagation();
    const r = DB.get('agend', b.dataset.vs); const v = b.dataset.v;
    if (v === 'Não') {
      const mot = await promptDlg('Serviço não efetuado', `Motivo (obrigatório) · ${esc(r.codigo)}`, r.servico === 'Não' ? r.motivo || '' : '');
      if (mot === null) return; if (!mot) return toast("Tem de indicar um motivo quando o estado é 'Não'.", 'warn');
      if (!await gravarValidacao(r.id, 'Não', mot)) return;
    } else if (!await gravarValidacao(r.id, v, '')) return;
    agendaDia(); renderNav();
  });
  bindRegs($('#agBody')); tickExp();
}
const nomeFolha = s => `${s.slice(8, 10)}-${s.slice(5, 7)}-${s.slice(0, 4)}.pdf`;
/* a lista de dias por validar ocupa a altura disponível, sem obrigar a fazer scroll à página */
function ajustarListaPv() {
  const l = $('#agPv'); if (!l) return;
  const disp = window.innerHeight - (l.getBoundingClientRect().top + window.scrollY) - 52;
  l.style.maxHeight = Math.max(160, disp) + 'px';
}
window.addEventListener('resize', () => { if (UI.view === 'agenda') ajustarListaPv(); });
async function agendaMes() {
  syncPageUrl();
  const first = new Date(AG.y, AG.m, 1);
  const start = new Date(first); start.setDate(1 - ((first.getDay() + 6) % 7));
  const requestedMonth = `${AG.y}-${pad(AG.m + 1)}`; await DB.range(ymd(start), addDias(ymd(start), 41)); if (UI.view !== 'agenda' || AG.modo !== 'mes' || requestedMonth !== `${AG.y}-${pad(AG.m + 1)}` || !$('#agBody')) return;
  const h = hoje(); let cells = ''; let ocMes = 0, livMes = 0;
  for (let i = 0; i < 42; i++) {
    const d = new Date(start); d.setDate(start.getDate() + i); const s = ymd(d);
    const fer = feriadoDe(s); const fds = fimDeSemana(s);
    const occ = HORARIOS.map(x => ocupante(s, x));
    const tem = occ.some(Boolean); const aberto = diaAberto(s);
    if (d.getMonth() === AG.m) { ocMes += occ.filter(o => o && !['Em agendamento', 'Reservado', 'Tolerância'].includes(estadoDe(o))).length; if (aberto && s > h) livMes += occ.filter(o => !o).length; }
    const seg = (aberto || tem) ? `<div class="slt">${occ.map(o => { const e = o ? estadoDe(o) : ''; return `<i class="${!o ? '' : e === 'Reservado' || e === 'Em agendamento' ? 'r' : e === 'Tolerância' ? 't' : 'o'}" title="${esc(o ? e : 'Livre')}"></i>`; }).join('')}</div>` : '';
    const cods = occ.filter(o => o && !['Em agendamento', 'Reservado', 'Tolerância'].includes(estadoDe(o)));
    const nl = occ.filter(o => !o).length;
    const pvd = s < h && occ.some(o => o && estadoDe(o) === 'Agendado');
    cells += `<div class="d ${d.getMonth() !== AG.m ? 'o' : ''} ${s === h ? 'td' : ''} clk" data-cd="${s}"><span class="dn">${d.getDate()}</span>
      ${fer ? `<span class="fer">${esc(fer.desc || 'Feriado')}</span>` : ''}${toleranciaDia(s) ? '<span class="fer">Tolerância</span>' : ''}
      ${seg}${cods.slice(0, 3).map(o => `<span class="cod">${esc(o.horario.slice(0, 5))} ${esc(o.nome || o.codigo)}</span>`).join('')}${cods.length > 3 ? `<span class="hint" style="margin:0">+${cods.length - 3}</span>` : ''}
      ${aberto && s > h && !fds ? `<span class="hint" style="display:block;margin:2px 0 0;color:${nl ? 'var(--ok)' : 'var(--err)'}">${nl ? nl + ' livre(s)' : 'completo'}</span>` : ''}
      ${pvd ? '<span class="hint" style="display:block;margin:2px 0 0;color:var(--warn)">por validar</span>' : ''}</div>`;
  }
  $('#agBody').innerHTML = `
  <div class="card"><div class="ch"><button class="ibtn" id="calPrev" aria-label="Mês anterior">${ic('left')}</button><span style="min-width:170px;text-align:center;text-transform:capitalize">${MESES[AG.m]} ${AG.y}</span><button class="ibtn" id="calNext" aria-label="Mês seguinte">${ic('right')}</button>
    <button class="btn sm" id="calHoje">Hoje</button><span class="sp"></span><span class="muted" style="font-weight:400">${ocMes} serviço(s) agendado(s) · ${livMes} horário(s) livre(s)</span></div>
    <div class="cal">${['Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb', 'Dom'].map(d => `<div class="dh">${d}</div>`).join('')}${cells}</div>
    <div class="legend" style="padding:0 16px 14px"><span><i style="background:#2a4f86"></i>agendado / realizado</span><span><i style="background:#e0b84a"></i>reservado ou em agendamento</span><span><i style="background:#7d3a72"></i>tolerância</span><span><i style="background:#d7efe0"></i>livre</span></div></div>`;
  $('#calPrev').onclick = () => { if (--AG.m < 0) { AG.m = 11; AG.y--; } agendaMes(); };
  $('#calNext').onclick = () => { if (++AG.m > 11) { AG.m = 0; AG.y++; } agendaMes(); };
  $('#calHoje').onclick = () => { AG.y = new Date().getFullYear(); AG.m = new Date().getMonth(); agendaMes(); };
  $$('.cal .clk').forEach(el => el.onclick = () => { AG.data = el.dataset.cd; AG.modo = 'dia'; VIEWS.agenda(); });
}
/* pasta onde as folhas são guardadas: pasta escolhida (ex.: Z:\CIGMA-AMBIENTE\Base de Dados\Folhas de Serviço) ou, por omissão, «Folhas de Serviço» dentro da pasta partilhada */
const Folhas = {
  KV: 'pastaFolhas' + PERFIL, dir: null,
  async load() { try { this.dir = await LocalFiles.kvGet(this.KV) || null; } catch (e) { this.dir = null; } return this.dir; },
  async escolher() {
    if (!window.showDirectoryPicker) return toast('Este browser não permite escolher pastas. Utilize o Microsoft Edge ou o Google Chrome.', 'err');
    try { const h = await window.showDirectoryPicker({id: 'cigma-folhas', mode: 'readwrite'}); this.dir = h; await LocalFiles.kvSet(this.KV, h); toast(`As folhas de serviço passam a ser guardadas em “${esc(h.name)}”.`); }
    catch (e) { if (e.name !== 'AbortError') toast('Não foi possível usar a pasta: ' + esc(errTxt(e)), 'err', 9000); }
  },
  async esquecer() { this.dir = null; try { await LocalFiles.kvDel(this.KV); } catch (e) {} },
  async destino() {
    if (this.dir) { try { let p = await this.dir.queryPermission({mode: 'readwrite'}); if (p !== 'granted') p = await this.dir.requestPermission({mode: 'readwrite'}); if (p === 'granted') return {dir: this.dir, nome: this.dir.name}; } catch (e) {} }
    return null;
  }
};
async function renderPastaFolhas() {
  const box = $('#ipPasta'); if (!box) return;
  await Folhas.load(); if (!$('#ipPasta')) return;
  box.innerHTML = `${Folhas.dir ? `<p style="margin-top:0">Guardada na pasta <b>${esc(Folhas.dir.name)}</b>, em <code class="p">ano\\mês\\dd-mm-aaaa.pdf</code> (mês do serviço).</p>`
    : `<p style="margin-top:0">Sem pasta definida: o PDF é transferido para a pasta de Transferências.</p>`}
    <p class="muted">Para manter o arquivo habitual escolha a pasta <code class="p">${esc(DB.d.config.pastaFolhasTxt)}</code> através da unidade de rede mapeada. O PDF abre também num separador para imprimir.</p>
    <div class="row"><button class="btn sm" id="fpEsc">${ic('map')}Escolher pasta…</button>${Folhas.dir ? `<button class="btn sm ghost" id="fpEsq">Usar as Transferências</button>` : ''}</div>`;
  $('#fpEsc').onclick = async () => { await Folhas.escolher(); renderPastaFolhas(); };
  if ($('#fpEsq')) $('#fpEsq').onclick = async () => { await Folhas.esquecer(); renderPastaFolhas(); };
}
async function imprimirFolha(s) {
  await DB.range(s, s, true); const L = linhasFolha(s);
  if (!L.some(l => l.r)) { if (!await confirmDlg('Não existem agendamentos para este dia. Gerar a folha em branco?', {ok: 'Gerar'})) return; }
  const pdf = pdfFolha(s, L);
  const blob = new Blob([pdf], {type: 'application/pdf'});
  const nome = `${s.slice(8, 10)}-${s.slice(5, 7)}-${s.slice(0, 4)}.pdf`;
  let ficheiro = '', onde = 'local';
  const dest = await Folhas.destino();
  if (dest) {
    try {
      const dAno = await dest.dir.getDirectoryHandle(s.slice(0, 4), {create: true});
      const dMes = await dAno.getDirectoryHandle(MESES[+s.slice(5, 7) - 1], {create: true});
      const w = await (await dMes.getFileHandle(nome, {create: true})).createWritable(); await w.write(blob); await w.close();
      ficheiro = `${dest.nome}\\${s.slice(0, 4)}\\${MESES[+s.slice(5, 7) - 1]}\\${nome}`; onde = dest.dir === Folhas.dir ? 'folhas' : 'partilha';
    } catch (e) {
      toast(e.name === 'NoModificationAllowedError' || e.name === 'InvalidModificationError' ? 'O ficheiro PDF está aberto. Por favor, feche o documento antes de continuar.' : 'Não foi possível guardar o PDF na pasta: ' + esc(errTxt(e)), 'err', 10000);
      return;
    }
  } else download(nome, blob);
  const documentId = await Files.add({owner: 'folha:' + s, name: nome, blob});
  DB.insert('impressoes', {data: s, por: Session.login, em: nowStr(), emTs: Date.now(), ficheiro: ficheiro || nome, onde, nome, documento: documentId}); if (!await DB.persist()) return;
  const url = URL.createObjectURL(blob); const w = window.open(url, '_blank'); if (!w && dest) download(nome, blob);
  setTimeout(() => URL.revokeObjectURL(url), 120000);
  toast(ficheiro ? `Folha de serviço guardada em ${esc(ficheiro)}.` : 'Folha de serviço gerada.', 'ok', 7000);
  if (UI.view === 'agenda') VIEWS.agenda();
}
/* abre a folha já impressa: na pasta onde foi guardada ou, em último caso, a cópia guardada neste posto */
async function abrirFolha(s) {
  const imp = folhaImpressa(s); if (!imp) return;
  const nome = imp.nome || nomeFolha(s); let blob = null;
  const tentar = async base => {
    if (!base) return null;
    try { let p = await base.queryPermission({mode: 'read'}); if (p !== 'granted') p = await base.requestPermission({mode: 'read'}); if (p !== 'granted') return null;
      if (imp.onde === 'partilha') base = await base.getDirectoryHandle('Folhas de Serviço');
      const f = await (await (await (await base.getDirectoryHandle(s.slice(0, 4))).getDirectoryHandle(MESES[+s.slice(5, 7) - 1])).getFileHandle(nome)).getFile();
      return f; } catch (e) { return null; }
  };
  await Folhas.load();
  blob = await tentar(Folhas.dir);
  if (!blob) { const documents = await Files.list('folha:' + s); if (documents[0]) blob = (await Files.get(documents[0].id)).blob; }
  if (!blob) return toast(imp.ficheiro ? `Não foi possível abrir a folha a partir deste posto. Está guardada em ${esc(imp.ficheiro)}.` : 'A folha foi transferida noutro posto e não está disponível aqui. Imprima-a de novo, se necessário.', 'warn', 10000);
  const url = URL.createObjectURL(blob.type ? blob : new Blob([blob], {type: 'application/pdf'}));
  if (!window.open(url, '_blank')) download(nome, blob);
  setTimeout(() => URL.revokeObjectURL(url), 120000);
}

/* ---------- gerador de PDF (Helvetica WinAnsi, imagens JPEG) ---------- */
const HELV_W = [278,278,355,556,556,889,667,191,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,278,278,584,584,584,556,1015,667,667,722,722,667,611,778,722,278,500,667,556,833,722,778,667,778,722,667,611,722,667,944,667,667,611,278,278,278,469,556,333,556,556,500,556,556,278,556,556,222,222,500,222,833,556,556,556,556,333,500,278,556,500,722,500,500,500,334,260,334,584];
function pdfLarg(t, size, bold) {
  let w = 0;
  for (const ch of String(t)) { const b = ch.normalize('NFD')[0]; const c = b.charCodeAt(0); w += (c >= 32 && c <= 126 ? HELV_W[c - 32] : 556) * (bold ? 1.06 : 1); }
  return w * size / 1000;
}
function pdfCorta(t, max, size, bold) {
  t = String(t ?? '').replace(/\s+/g, ' ').trim();
  if (pdfLarg(t, size, bold) <= max) return t;
  while (t.length && pdfLarg(t + '…', size, bold) > max) t = t.slice(0, -1);
  return t + '…';
}
function pdfTxt(t) {
  const esp = {'–': 150, '—': 151, '‘': 145, '’': 146, '“': 147, '”': 148, '…': 133, '€': 128, '•': 149, '→': 187};
  let o = '';
  for (const ch of String(t)) {
    let c = esp[ch] ?? ch.charCodeAt(0);
    if (c > 255) { const b = ch.normalize('NFD')[0].charCodeAt(0); c = b < 256 ? b : 63; }
    const x = String.fromCharCode(c);
    o += x === '(' || x === ')' || x === '\\' ? '\\' + x : x;
  }
  return '(' + o + ')';
}
/* quebra de linhas por largura */
function pdfWrap(t, max, size, bold) {
  const out = [];
  for (const par of String(t ?? '').replace(/\r/g, '').replace(/_x000D_/g, '').split('\n')) {
    const words = par.trim().split(/\s+/).filter(Boolean); let line = '';
    if (!words.length) { if (out.length) out.push(''); continue; }
    for (let w of words) {
      while (pdfLarg(w, size, bold) > max) { let k = w.length; while (k > 1 && pdfLarg(w.slice(0, k), size, bold) > max) k--; if (line) { out.push(line); line = ''; } out.push(w.slice(0, k)); w = w.slice(k); }
      const cand = line ? line + ' ' + w : w;
      if (pdfLarg(cand, size, bold) <= max) line = cand; else { if (line) out.push(line); line = w; }
    }
    if (line) out.push(line);
  }
  while (out.length && out[out.length - 1] === '') out.pop();
  return out;
}
const pf = n => (Math.round(n * 100) / 100).toString();
const pdfT = (x, y, t, size, bold, rgb = '0.11 0.15 0.2') => `BT /${bold ? 'F2' : 'F1'} ${size} Tf ${rgb} rg ${pf(x)} ${pf(y)} Td ${pdfTxt(t)} Tj ET\n`;
function pdfMontar(paginas, W, H, img) {
  const objs = [];
  objs[1] = '<< /Type /Catalog /Pages 2 0 R >>';
  objs[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
  objs[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
  let nxt = 5, imRef = '';
  if (img) { const bin = atob(img.b64); objs[5] = `<< /Type /XObject /Subtype /Image /Width ${img.w} /Height ${img.h} /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length ${bin.length} >>\nstream\n${bin}\nendstream`; imRef = ' /XObject << /Im1 5 0 R >>'; nxt = 6; }
  const kids = [];
  paginas.forEach(c => {
    const pi = nxt++, ci = nxt++; kids.push(`${pi} 0 R`);
    objs[pi] = `<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ${W} ${H}] /Resources << /Font << /F1 3 0 R /F2 4 0 R >>${imRef} >> /Contents ${ci} 0 R >>`;
    objs[ci] = `<< /Length ${c.length} >>\nstream\n${c}endstream`;
  });
  objs[2] = `<< /Type /Pages /Kids [${kids.join(' ')}] /Count ${paginas.length} >>`;
  let out = '%PDF-1.4\n%\xE2\xE3\xCF\xD3\n'; const offs = [];
  for (let i = 1; i < objs.length; i++) { offs[i] = out.length; out += `${i} 0 obj\n${objs[i]}\nendobj\n`; }
  const xref = out.length;
  out += `xref\n0 ${objs.length}\n0000000000 65535 f \n` + offs.slice(1).map(o => String(o).padStart(10, '0') + ' 00000 n \n').join('');
  out += `trailer\n<< /Size ${objs.length} /Root 1 0 R >>\nstartxref\n${xref}\n%%EOF`;
  const bytes = new Uint8Array(out.length); for (let i = 0; i < out.length; i++) bytes[i] = out.charCodeAt(i) & 255;
  return bytes;
}
function pdfTabela({titulo, subtitulo, cols, rows}) {
  const W = 842, H = 595, M = 28, fs = 7.6, rh = 14, top = H - M;
  const totalW = cols.reduce((a, c) => a + c.w, 0), k = (W - 2 * M) / totalW;
  cols.forEach(c => c.ww = c.w * k);
  const porPag = Math.floor((top - 62 - M - 24) / rh);
  const nPag = Math.max(1, Math.ceil(rows.length / porPag));
  const paginas = [];
  for (let p = 0; p < nPag; p++) {
    let c = `0.086 0.141 0.239 rg ${M} ${top - 4} ${W - 2 * M} 4 re f\n`;
    c += pdfT(M, top - 24, titulo, 13, true, '0.086 0.141 0.239');
    c += pdfT(M, top - 38, pdfCorta(subtitulo, W - 2 * M, 8, false), 8, false, '0.4 0.45 0.52');
    let y = top - 62;
    c += `0.086 0.141 0.239 rg ${M} ${pf(y - 4)} ${W - 2 * M} ${rh + 2} re f\n`;
    let x = M; cols.forEach(col => { c += pdfT(x + 3, y + 1, pdfCorta(col.l.toUpperCase(), col.ww - 6, 7, true), 7, true, '1 1 1'); x += col.ww; });
    rows.slice(p * porPag, (p + 1) * porPag).forEach((r, i) => {
      y -= rh;
      if (i % 2) c += `0.955 0.965 0.975 rg ${M} ${pf(y - 4)} ${W - 2 * M} ${rh} re f\n`;
      let x2 = M; cols.forEach((col, j) => { c += pdfT(x2 + 3, y, pdfCorta(col.g(r), col.ww - 6, fs, j === 0), fs, j === 0); x2 += col.ww; });
    });
    c += `0.85 0.87 0.9 RG 0.5 w ${M} ${M + 14} m ${W - M} ${M + 14} l S\n`;
    c += pdfT(M, M + 3, 'CIGMA · Câmara Municipal do Funchal', 7, false, '0.4 0.45 0.52');
    const pg = `Página ${p + 1} de ${nPag}`; c += pdfT(W - M - pdfLarg(pg, 7), M + 3, pg, 7, false, '0.4 0.45 0.52');
    paginas.push(c);
  }
  return pdfMontar(paginas, W, H, null);
}
/* Folha de serviço (equivalente à folha «folhaServiço» do Excel), A4 horizontal, uma página */
function pdfFolha(s, L) {
  const W = 842, H = 595, M = 24, top = H - M;
  const cols = [{l: 'CÓDIGO', w: 80}, {l: 'HORÁRIO', w: 60}, {l: 'ENTIDADE', w: 150}, {l: 'MORADA', w: 128}, {l: 'OBJETOS A RECOLHER', w: 150}, {l: 'OBSERVAÇÕES', w: 100}, {l: 'SIM', w: 32}, {l: 'NÃO', w: 32}, {l: 'RESPONSÁVEL', w: 64}];
  const k = (W - 2 * M) / cols.reduce((a, c) => a + c.w, 0); let xx = M; cols.forEach(c => { c.w *= k; c.x = xx; xx += c.w; });
  const navy = '0.086 0.141 0.239', grey = '0.4 0.45 0.52';
  let c = '';
  const lw = 150, lh = lw * LOGO_JPG.h / LOGO_JPG.w;
  c += `q ${pf(lw)} 0 0 ${pf(lh)} ${M} ${pf(top - lh)} cm /Im1 Do Q\n`;
  const tit = 'Agendamento de Remoções a Pedido';
  c += pdfT((W - pdfLarg(tit, 16, true)) / 2, top - 22, tit, 16, true, navy);
  const sub = `Data: ${fmtY(s)} · ${cap(diaSemana(s))}`;
  c += pdfT((W - pdfLarg(sub, 11, true)) / 2, top - 40, sub, 11, true, navy);
  const imp = `Impressão: ${fmtDT(nowStr())} · ${Session.login || ''}`;
  c += pdfT(W - M - pdfLarg(imp, 8), top - 10, imp, 8, false, grey);
  /* cabeçalho da tabela */
  let y = top - lh - 10; const hh = 26;
  c += `${navy} rg ${M} ${pf(y - hh)} ${pf(W - 2 * M)} ${hh} re f\n`;
  cols.forEach(col => {
    if (col.l === 'SIM' || col.l === 'NÃO') c += pdfT(col.x + (col.w - pdfLarg(col.l, 7, true)) / 2, y - hh + 6, col.l, 7, true, '1 1 1');
    else { const fz = Math.min(7.5, (col.w - 8) / pdfLarg(col.l, 1, true)); c += pdfT(col.x + 4, y - hh / 2 - 3, col.l, fz, true, '1 1 1'); }
  });
  const sx = cols[6].x, sw = cols[6].w + cols[7].w; const st = 'SERVIÇO EFETUADO';
  c += pdfT(sx + (sw - pdfLarg(st, 5.6, true)) / 2, y - 8.5, st, 5.6, true, '1 1 1');
  c += `1 1 1 RG 0.5 w ${pf(sx)} ${pf(y - 11.5)} m ${pf(sx + sw)} ${pf(y - 11.5)} l S\n`;
  y -= hh;
  /* linhas: ajusta o tamanho da letra para caber numa página */
  const rodape = 60; const disp = y - M - rodape;
  const conteudo = l => l.r ? [
    [l.r.codigo], [l.h],
    [[l.r.nome, true], ...(l.r.nif ? [['NIF: ' + fmtNif(l.r.nif)]] : []), ...(l.r.telefone ? [['CONTATO: ' + l.r.telefone]] : [])],
    [[l.r.morada + (l.r.freguesia ? ' - ' + l.r.freguesia : '')]], [[l.r.objetos]], [[l.r.obs]]
  ] : [[''], [l.h], [], [], [], []];
  let fs = 8.5, lh2, linhas;
  for (; fs >= 6; fs -= 0.5) {
    lh2 = fs * 1.22;
    linhas = L.map(l => {
      const cc = conteudo(l);
      const cel = cc.map((parts, i) => {
        if (i < 2) return [[String(Array.isArray(parts[0]) ? parts[0][0] : parts[0] || ''), i === 0]];
        const out = []; parts.forEach(([t, b]) => pdfWrap(t, cols[i].w - 8, fs, !!b).forEach(x => out.push([x, !!b]))); return out;
      });
      return {l, cel, n: Math.max(1, ...cel.map(x => x.length))};
    });
    const tot = linhas.reduce((a, r) => a + Math.max(44, r.n * lh2 + 12), 0);
    if (tot <= disp) break;
  }
  const maxLin = Math.max(2, Math.floor((disp / L.length - 12) / lh2));
  linhas.forEach(({l, cel, n}, i) => {
    const nn = Math.min(n, Math.max(maxLin, 2));
    let rh = Math.max(44, nn * lh2 + 12);
    if (y - rh < M + rodape) rh = Math.max(20, y - M - rodape);
    if (i % 2) c += `0.965 0.972 0.98 rg ${M} ${pf(y - rh)} ${pf(W - 2 * M)} ${pf(rh)} re f\n`;
    cel.forEach((ls, j) => {
      const cut = ls.slice(0, Math.floor((rh - 8) / lh2)); if (cut.length < ls.length && cut.length) cut[cut.length - 1] = [pdfCorta(cut[cut.length - 1][0] + ' …', cols[j].w - 8, fs, cut[cut.length - 1][1]), cut[cut.length - 1][1]];
      cut.forEach(([t, b], q) => { c += pdfT(cols[j].x + 4, y - 6 - fs - q * lh2 + 1, t, j === 1 ? fs : fs, j === 0 || b, j === 1 ? navy : '0.11 0.15 0.2'); });
    });
    if (l.r) [6, 7].forEach(j => { const bx = cols[j].x + (cols[j].w - 11) / 2; c += `0.35 0.4 0.47 RG 0.8 w ${pf(bx)} ${pf(y - rh / 2 - 5.5)} 11 11 re S\n`; });
    c += `0.72 0.76 0.81 RG 0.5 w ${M} ${pf(y - rh)} m ${pf(W - M)} ${pf(y - rh)} l S\n`;
    y -= rh;
  });
  /* grelha vertical */
  const yTop = top - lh - 10;
  c += `0.72 0.76 0.81 RG 0.5 w ${M} ${pf(y)} ${pf(W - 2 * M)} ${pf(yTop - y)} re S\n`;
  cols.slice(1).forEach(col => { c += `${pf(col.x)} ${pf(y)} m ${pf(col.x)} ${pf(yTop - (col.l === 'NÃO' ? 11.5 : 0))} l S\n`; });
  /* rodapé */
  const vis = 'Visto (O Responsável da Remoção)'; const vx = W - M - 230;
  c += `0.3 0.33 0.38 RG 0.6 w ${pf(vx)} ${M + 22} m ${W - M} ${M + 22} l S\n`;
  c += pdfT(vx + (230 - pdfLarg(vis, 8)) / 2, M + 10, vis, 8, false, grey);
  c += pdfT(M, M + 10, 'CIGMA · Câmara Municipal do Funchal · Remoções a Pedido', 7, false, grey);
  return pdfMontar([c], W, H, LOGO_JPG);
}

/* =====================================================================
   ESTATÍSTICAS (substitui RemoçãoPedido.Estatisticas.xlsm)
   ===================================================================== */
const ST = {ano: String(new Date().getFullYear()), mes: ''};
ST.periodo = ST.ano;
function bars(list, max) {
  if (!list.length) return '<div class="muted">Sem dados.</div>';
  max = max || Math.max(...list.map(x => x[1]), 1);
  return `<div class="bars">${list.map(([l, v]) => `<div class="bar"><span class="bl" title="${esc(l)}">${esc(l)}</span><span class="bt"><i style="width:${(v / max * 100).toFixed(1)}%"></i></span><span class="bv">${v}</span></div>`).join('')}</div>`;
}
function countBy(rows, fn) { const m = {}; rows.forEach(r => { const k = fn(r) || '(sem valor)'; m[k] = (m[k] || 0) + 1; }); return Object.entries(m).sort((a, b) => b[1] - a[1]); }

VIEWS.estatisticas = async function () {
  const requestedPeriod = `${ST.ano}|${ST.mes}`; const D = await Api.get('/app/statistics', {year: ST.ano, ...(ST.mes ? {month: ST.mes} : {})}); if (UI.view !== 'estatisticas' || requestedPeriod !== `${ST.ano}|${ST.mes}`) return; ST.periodo = D.periodo; ST.ano = D.year; ST.mes = D.month; syncPageUrl(); const emax = Math.max(...D.evol.map(e => e[1]), 1);
  $('#view').innerHTML = `
  <div class="fixo"><div class="head"><div><h1 class="h">Estatísticas</h1><div class="sub">${esc(D.lbl)} · com base na data do serviço.</div></div>
    <div class="row">
      <select class="in" id="stAno" style="width:auto" title="Ano"><option value="all">Todo o período</option>${D.anos.map(a => `<option value="${a}" ${ST.ano === a ? 'selected' : ''}>${a}</option>`).join('')}</select>
      <select class="in" id="stMes" style="width:auto" title="Mês" ${ST.ano === 'all' ? 'disabled' : ''}><option value="">${ST.ano === 'all' ? 'Escolha um ano' : 'Todos os meses'}</option>${ST.ano === 'all' ? '' : MESES.map((m, i) => { const k = pad(i + 1); return `<option value="${k}" ${ST.mes === k ? 'selected' : ''} ${D.mesesAno.includes(k) ? '' : 'disabled'}>${cap(m)}</option>`; }).join('')}</select>
      <button class="btn" id="stExp">${ic('down')}Exportar CSV</button><button class="btn" id="stPdf">${ic('pdf')}Exportar PDF</button></div></div>
  <div class="kpis">${D.kpis.map(([l, v, sub]) => `<div class="kpi"><div class="l">${l}</div><div class="v">${v}</div><div class="s">${esc(sub)}</div></div>`).join('')}</div></div>
  <div class="card" style="margin-bottom:16px"><div class="ch">${ic('chart')}${esc(D.evolTit)}</div><div class="cb"><div class="cols">${D.evol.map(([l, v, on]) => `<div class="c"><b>${v || ''}</b><i style="height:${(v / emax * 140).toFixed(0)}px;${on ? 'background:var(--navy)' : ''}"></i><span style="${on ? 'font-weight:700;color:var(--navy)' : ''}">${l}</span></div>`).join('')}</div></div></div>
  <div class="sgrid">${D.dims.map(([t, l]) => `<div class="card"><div class="ch">${t}</div><div class="cb">${bars(l)}</div></div>`).join('')}</div>`;
  $('#stAno').onchange = e => { ST.ano = e.target.value; ST.mes = ''; VIEWS.estatisticas(); };
  $('#stMes').onchange = e => { ST.mes = e.target.value; VIEWS.estatisticas(); };
  const E = r => estadoDe(r);
  $('#stExp').onclick = () => {
    const lines = (D.csv || D.dims).flatMap(([dim, values]) => values.map(([k, v]) => ({dim, k, v})));
    download(`remocoes_estatisticas_${ST.periodo}.csv`, toCSV(lines, [{label: 'Dimensão', get: row => row.dim}, {label: 'Valor', get: row => row.k}, {label: 'Pedidos', get: row => row.v}]), 'text/csv;charset=utf-8');
  };
  $('#stPdf').onclick = () => download(`remocoes_estatisticas_${ST.periodo}.pdf`, new Blob([pdfEstatisticas(D)], {type: 'application/pdf'}));
};
/* relatório de estatísticas em PDF (A4 vertical) */
function pdfEstatisticas(D) {
  const W = 595, H = 842, M = 36; const navy = '0.086 0.141 0.239', teal = '0.165 0.439 0.565', grey = '0.4 0.45 0.52', line = '0.87 0.89 0.92';
  const paginas = []; let c = '', y = 0;
  const novaPag = () => { if (c) paginas.push(c); c = ''; y = H - M;
    const lw = 96, lh = lw * LOGO_JPG.h / LOGO_JPG.w; c += `q ${pf(lw)} 0 0 ${pf(lh)} ${M} ${pf(y - lh)} cm /Im1 Do Q\n`;
    const t = 'Remoções a Pedido · Estatísticas'; c += pdfT(W - M - pdfLarg(t, 14, true), y - 14, t, 14, true, navy);
    const sb = `${D.lbl} · com base na data do serviço`; c += pdfT(W - M - pdfLarg(sb, 9), y - 28, sb, 9, false, grey);
    y -= lh + 14; c += `${line} RG 0.6 w ${M} ${pf(y)} m ${W - M} ${pf(y)} l S\n`; y -= 18; };
  novaPag();
  /* indicadores */
  const kw = (W - 2 * M - 4 * 8) / 5;
  D.kpis.forEach(([l, v, sub], i) => {
    const x = M + i * (kw + 8);
    c += `0.973 0.976 0.984 rg ${line} RG 0.6 w ${pf(x)} ${pf(y - 62)} ${pf(kw)} 62 re B\n`;
    c += pdfT(x + 8, y - 14, pdfCorta(l, kw - 16, 6.5, true), 6.5, true, grey);
    c += pdfT(x + 8, y - 36, String(v), 18, true, navy);
    pdfWrap(sub, kw - 16, 6.5, false).slice(0, 2).forEach((t, j) => { c += pdfT(x + 8, y - 48 - j * 8, t, 6.5, false, grey); });
  });
  y -= 82;
  /* evolução mensal */
  c += pdfT(M, y, D.evolTit, 10, true, navy); y -= 14;
  const ch = 110, cw = (W - 2 * M) / D.evol.length, emax = Math.max(...D.evol.map(e => e[1]), 1);
  D.evol.forEach(([l, v, on], i) => {
    const x = M + i * cw, bh = v / emax * (ch - 24), bw = Math.min(26, cw - 8), bx = x + (cw - bw) / 2;
    c += `${on ? navy : teal} rg ${pf(bx)} ${pf(y - ch + 14)} ${pf(bw)} ${pf(Math.max(bh, 1))} re f\n`;
    if (v) c += pdfT(x + (cw - pdfLarg(String(v), 7, true)) / 2, y - ch + 18 + bh, String(v), 7, true, navy);
    c += pdfT(x + (cw - pdfLarg(l, 6.5)) / 2, y - ch + 4, l, 6.5, false, grey);
  });
  y -= ch + 16;
  /* dimensões em duas colunas */
  const colW = (W - 2 * M - 18) / 2; const lh = 13;
  const altura = l => 20 + Math.max(1, l.length) * lh + 10;
  for (let i = 0; i < D.dims.length; i += 2) {
    const par = D.dims.slice(i, i + 2); const hh = Math.max(...par.map(([, l]) => altura(l)));
    if (y - hh < M + 20) novaPag();
    par.forEach(([t, l], j) => {
      const x = M + j * (colW + 18); let yy = y;
      c += pdfT(x, yy, t, 10, true, navy); yy -= 16;
      if (!l.length) { c += pdfT(x, yy - 4, 'Sem dados.', 8, false, grey); return; }
      const mx = Math.max(...l.map(e => e[1]), 1); const lblW = colW * 0.42, barW = colW - lblW - 34;
      l.forEach(([k, v]) => {
        c += pdfT(x, yy - 8, pdfCorta(k, lblW - 6, 7.5, false), 7.5, false, '0.11 0.15 0.2');
        c += `0.925 0.937 0.953 rg ${pf(x + lblW)} ${pf(yy - 9)} ${pf(barW)} 7 re f\n${teal} rg ${pf(x + lblW)} ${pf(yy - 9)} ${pf(Math.max(1, v / mx * barW))} 7 re f\n`;
        c += pdfT(x + colW - pdfLarg(String(v), 7.5, true), yy - 8, String(v), 7.5, true, navy);
        yy -= lh;
      });
    });
    y -= hh;
  }
  paginas.push(c);
  return pdfMontar(paginas.map((p, i) => p + pdfT(M, M - 14, `CIGMA · Câmara Municipal do Funchal · Gerado em ${fmtDT(nowStr())} por ${Session.login || '—'}`, 7, false, grey) + pdfT(W - M - pdfLarg(`Página ${i + 1} de ${paginas.length}`, 7), M - 14, `Página ${i + 1} de ${paginas.length}`, 7, false, grey)), W, H, LOGO_JPG);
}

/* =====================================================================
   INFORMAÇÃO DE APOIO · preços, notas, o que não se recolhe, especificidades
   ===================================================================== */
VIEWS.info = function () {
  const c = DB.d.config;
  const bloco = (k, t, i, txt, vazio) => `<div class="card"><div class="ch">${ic(i)}${t}<span class="sp"></span><button class="btn sm" data-ed="${k}" ${Session.user?.isAdministrator ? '' : 'hidden'}>${ic('edit')}Editar</button></div><div class="cb rich">${txt ? richHtml(txt) : `<span class="muted">${vazio}</span>`}</div></div>`;
  $('#view').innerHTML = `
  <div class="head"><div><h1 class="h">Preços e regras</h1><div class="sub">Informação de apoio ao atendimento. As alterações ficam disponíveis para toda a equipa.</div></div>
    <div class="row"><button class="btn" id="infPrint">${ic('print')}Imprimir</button></div></div>
  <div class="sgrid">
    <div class="gap16">
      <div class="card"><div class="ch">${ic('euro')}Tabela de preços (c/IVA) · ${esc(c.precoAno)}<span class="sp"></span><button class="btn sm noprint" id="infPreco" ${Session.user?.isAdministrator ? '' : 'style="display:none"'}>${ic('edit')}Atualizar preços</button></div><div class="cb">${tabelaPrecos()}
        <div class="hint mt12">Os valores de 30 min, 45 min e 1 hora são múltiplos do preço de 15 minutos.</div></div></div>
      ${bloco('txtNotas', 'Condições do Serviço', 'note', c.txtNotas, 'Sem texto. Use «Editar» para escrever as condições do serviço, que aparecem ao lado do formulário de novo pedido.')}
      ${bloco('txtEspecificidades', 'Observações · Especificidades do serviço', 'info', c.txtEspecificidades, '—')}
    </div>
    <div class="gap16">${bloco('txtNaoRecolhe', 'O que não se recolhe', 'ban', c.txtNaoRecolhe, '—')}
      <div class="card"><div class="ch">${ic('truck')}Lista de operadores de gestão de resíduos</div><div class="cb">
        <p style="margin-top:0" class="muted">Lista oficial da Direção Regional do Ambiente, para indicar ao munícipe quando o material não é recolhido pela Câmara (ex.: entulho, óleos, tintas).</p>
        ${c.linkOperadores ? `<a class="btn pri" href="${esc(c.linkOperadores)}" target="_blank" rel="noopener">${ic('ext')}Abrir a lista (PDF)</a>` : '<span class="muted">Defina a ligação em Dados e configuração.</span>'}
      </div></div></div>
  </div>`;
  $('#infPrint').onclick = () => window.print();
  $('#infPreco').onclick = () => {
    const m = modal({title: `${ic('euro')}&nbsp; Atualizar preços`, body: `<div class="fg">
      <div class="f full"><label>Ano do preçário</label><input class="in" id="pAno" value="${esc(c.precoAno)}" inputmode="numeric"></div>
      <div class="f"><label>Preço por 15 min · PARTICULARES (com IVA)</label><input class="in" id="pPart" value="${esc(String(c.precoPart).replace('.', ','))}" inputmode="decimal"></div>
      <div class="f"><label>Preço por 15 min · EMPRESAS / COMÉRCIO (com IVA)</label><input class="in" id="pEmp" value="${esc(String(c.precoEmp).replace('.', ','))}" inputmode="decimal"></div></div>`,
      actions: [{label: 'Cancelar'}, {label: 'Gravar', cls: 'pri', icon: 'save', onClick: async close => {
        const num = v => { const x = parseFloat(String(v).replace(/\s|€/g, '').replace(',', '.')); return isFinite(x) && x > 0 ? x : null; };
        const p = num($('#pPart', m.ov).value), e = num($('#pEmp', m.ov).value), a = digits($('#pAno', m.ov).value);
        if (!p || !e) return toast('Tem de ser um número válido.', 'warn');
        const prices = {precoAno: String(a || c.precoAno), precoPart: p, precoEmp: e};
        await DB.configure(prices);
        Object.assign(DB.d.config, prices); close(); toast('Preços atualizados.'); VIEWS.info();
      }}]});
  };
  $$('[data-ed]').forEach(b => b.onclick = async () => {
    const k = b.dataset.ed; const t = b.closest('.ch').textContent.replace('Editar', '').trim();
    const h = await editarTextoRico(t, c[k]); if (h === null) return;
    if (h.length > 4e6) return toast('O texto tem imagens demasiado grandes. Remova ou reduza algumas imagens.', 'err', 9000);
    DB.d.config[k] = h; DB.d.configMeta = Date.now(); DB.save(); if (!await DB.persist()) return; toast('Texto atualizado para toda a equipa.'); VIEWS.info();
  });
};
</script>
<script>
/* =====================================================================
   EDITOR DE TEXTO FORMATADO (notas, o que não se recolhe, especificidades)
   Guarda HTML limpo: só são aceites etiquetas e estilos de formatação seguros.
   ===================================================================== */
const RT_TAGS = new Set(['B', 'STRONG', 'I', 'EM', 'U', 'S', 'STRIKE', 'BR', 'P', 'DIV', 'SPAN', 'FONT', 'UL', 'OL', 'LI', 'A', 'IMG', 'H2', 'H3', 'H4', 'BLOCKQUOTE', 'HR', 'SUB', 'SUP', 'TABLE', 'TBODY', 'THEAD', 'TR', 'TD', 'TH']);
const RT_CSS = ['color', 'background-color', 'font-size', 'font-weight', 'font-style', 'text-align', 'text-decoration', 'text-decoration-line', 'width', 'margin-left'];
const eHtml = t => /<\/?(b|strong|i|em|u|s|br|p|div|span|font|ul|ol|li|a|img|h\d|blockquote|hr|table)\b/i.test(String(t || ''));
function limparHtml(html) {
  const doc = new DOMParser().parseFromString(`<div>${html || ''}</div>`, 'text/html');
  const raiz = doc.body.firstChild;
  const limpar = el => {
    for (const n of Array.from(el.childNodes)) {
      if (n.nodeType === 3) continue;
      if (n.nodeType !== 1 || /^(SCRIPT|STYLE|IFRAME|OBJECT|EMBED|META|LINK|TITLE|XML)$/.test(n.tagName)) { n.remove(); continue; }
      if (!RT_TAGS.has(n.tagName)) { limpar(n); n.replaceWith(...n.childNodes); continue; }
      for (const a of Array.from(n.attributes)) {
        const nome = a.name.toLowerCase(), v = a.value;
        if (nome === 'style') {
          const ok = v.split(';').map(x => x.trim()).filter(x => { const p = x.split(':')[0].trim().toLowerCase(); return RT_CSS.includes(p) && !/url\(|expression/i.test(x); });
          if (ok.length) n.setAttribute('style', ok.join('; ')); else n.removeAttribute('style');
        } else if (nome === 'href' && n.tagName === 'A') { if (!/^(https?:|mailto:|tel:|file:|\\\\)/i.test(v.trim())) n.removeAttribute('href'); }
        else if (nome === 'src' && n.tagName === 'IMG') { if (!/^(data:image\/(png|jpe?g|gif|webp);base64,|https?:)/i.test(v)) n.remove(); }
        else if (['color', 'size', 'face'].includes(nome) && n.tagName === 'FONT') {}
        else if (['width', 'alt', 'colspan', 'rowspan'].includes(nome)) {}
        else n.removeAttribute(a.name);
      }
      if (n.tagName === 'A') { n.setAttribute('target', '_blank'); n.setAttribute('rel', 'noopener'); }
      limpar(n);
    }
  };
  if (raiz) limpar(raiz);
  return raiz ? raiz.innerHTML.replace(/(<br>\s*)+$/i, '') : '';
}
/* texto antigo (simples) → HTML */
function paraHtml(t) { t = String(t || ''); return eHtml(t) ? t : esc(t).replace(/\r?\n/g, '<br>'); }
function richHtml(t) { return limparHtml(paraHtml(t)); }
const RT_CORES = ['#1c2532', '#667385', '#b3261e', '#e8833a', '#a85f00', '#2d7a4c', '#2a7090', '#16243d', '#5b4b9a', '#7d3a72'];
const RT_REALCE = ['', '#fff3a3', '#d6f5df', '#dbeefa', '#fde2e1', '#eee6fa'];
async function comprimirImagem(file) {
  const url = await blobToDataURL(file);
  const img = await new Promise((res, rej) => { const i = new Image(); i.onload = () => res(i); i.onerror = rej; i.src = url; });
  const max = 1000, k = Math.min(1, max / Math.max(img.width, img.height));
  if (k === 1 && file.size < 180e3) return url;
  const cv = document.createElement('canvas'); cv.width = Math.round(img.width * k); cv.height = Math.round(img.height * k);
  const cx = cv.getContext('2d'); cx.fillStyle = '#fff'; cx.fillRect(0, 0, cv.width, cv.height); cx.drawImage(img, 0, 0, cv.width, cv.height);
  return cv.toDataURL('image/jpeg', 0.82);
}
/* abre o editor; devolve o HTML gravado (ou null se cancelar) */
function editarTextoRico(titulo, valor) {
  return new Promise(res => {
    const b = (cmd, icon, tip, val = '') => `<button type="button" class="rtb" data-cmd="${cmd}" data-val="${esc(val)}" title="${tip}">${icon}</button>`;
    const m = modal({title: `${ic('edit')}&nbsp; ${esc(titulo)}`, wide: true, dismiss: false, body: `
      <div class="rtbar">
        <select class="rtsel" id="rtBloco" title="Estilo do parágrafo"><option value="">Estilo</option><option value="P">Normal</option><option value="H3">Título</option><option value="H4">Subtítulo</option><option value="BLOCKQUOTE">Destaque</option></select>
        <select class="rtsel" id="rtTam" title="Tamanho da letra"><option value="">Tamanho</option><option value="2">Pequeno</option><option value="3">Normal</option><option value="4">Grande</option><option value="5">Muito grande</option></select>
        <span class="rtsep"></span>
        ${b('bold', '<b>N</b>', 'Negrito (Ctrl+B)')}${b('italic', '<i>I</i>', 'Itálico (Ctrl+I)')}${b('underline', '<u>S</u>', 'Sublinhado (Ctrl+U)')}${b('strikeThrough', '<s>R</s>', 'Rasurado')}
        <span class="rtsep"></span>
        <span class="rtpal" title="Cor do texto"><span class="rtlab" style="border-bottom:3px solid #b3261e">A</span>${RT_CORES.map(c => `<button type="button" class="rtc" data-cor="${c}" style="background:${c}" title="${c}"></button>`).join('')}</span>
        <span class="rtpal" title="Realce"><span class="rtlab" style="background:#fff3a3;padding:0 3px">ab</span>${RT_REALCE.map(c => `<button type="button" class="rtc" data-real="${c}" style="background:${c || '#fff'}" title="${c ? 'Realçar' : 'Sem realce'}">${c ? '' : '×'}</button>`).join('')}</span>
        <span class="rtsep"></span>
        ${b('insertUnorderedList', '• ≡', 'Lista com marcas')}${b('insertOrderedList', '1. ≡', 'Lista numerada')}${b('outdent', '⇤', 'Diminuir avanço')}${b('indent', '⇥', 'Aumentar avanço')}
        <span class="rtsep"></span>
        ${b('justifyLeft', '⯇≡', 'Alinhar à esquerda')}${b('justifyCenter', '≡', 'Centrar')}${b('justifyRight', '≡⯈', 'Alinhar à direita')}
        <span class="rtsep"></span>
        <button type="button" class="rtb" id="rtLink" title="Inserir hiperligação">${ic('link')}</button>${b('unlink', '<s style="font-size:11px">link</s>', 'Remover hiperligação')}
        <button type="button" class="rtb" id="rtImg" title="Inserir imagem">${ic('file')}</button>
        ${b('insertHorizontalRule', '―', 'Linha horizontal')}
        <span class="rtsep"></span>
        ${b('removeFormat', 'T<sub>×</sub>', 'Limpar formatação')}${b('undo', '↶', 'Desfazer (Ctrl+Z)')}${b('redo', '↷', 'Refazer (Ctrl+Y)')}
      </div>
      <div class="rtimgbar hide" id="rtImgBar">Imagem seleccionada: <button type="button" class="btn sm" data-iw="25%">Pequena</button><button type="button" class="btn sm" data-iw="50%">Média</button><button type="button" class="btn sm" data-iw="100%">Largura total</button><button type="button" class="btn sm dan" data-iw="x">${ic('trash')}Remover</button></div>
      <div class="rich rtedit" id="rtEd" contenteditable="true" spellcheck="true">${richHtml(valor)}</div>
      <div class="hint mt8">Pode colar texto do Word ou do email (a formatação é mantida) e colar ou arrastar imagens.</div>`,
      actions: [{label: 'Cancelar', onClick: c => { c(); res(null); }}, {label: 'Gravar', cls: 'pri', icon: 'save', onClick: c => { const h = limparHtml($('#rtEd', m.ov).innerHTML); c(); res(h); }}]});
    const ed = $('#rtEd', m.ov); let imgSel = null; let sel = null;
    document.execCommand('styleWithCSS', false, true);
    const guardar = () => { const s = window.getSelection(); if (s.rangeCount && ed.contains(s.anchorNode)) sel = s.getRangeAt(0).cloneRange(); };
    const repor = () => { ed.focus(); if (sel) { const s = window.getSelection(); s.removeAllRanges(); s.addRange(sel); } };
    ed.addEventListener('keyup', guardar); ed.addEventListener('mouseup', guardar); ed.addEventListener('input', guardar);
    const exec = (c, v = null) => { repor(); document.execCommand(c, false, v); guardar(); };
    $$('[data-cmd]', m.ov).forEach(x => x.onmousedown = e => { e.preventDefault(); exec(x.dataset.cmd, x.dataset.val || null); });
    $$('[data-cor]', m.ov).forEach(x => x.onmousedown = e => { e.preventDefault(); exec('foreColor', x.dataset.cor); });
    $$('[data-real]', m.ov).forEach(x => x.onmousedown = e => { e.preventDefault(); exec('hiliteColor', x.dataset.real || 'transparent'); });
    $('#rtBloco', m.ov).onchange = e => { if (e.target.value) exec('formatBlock', e.target.value); e.target.value = ''; };
    $('#rtTam', m.ov).onchange = e => { if (e.target.value) { document.execCommand('styleWithCSS', false, false); exec('fontSize', e.target.value); document.execCommand('styleWithCSS', false, true); } e.target.value = ''; };
    $('#rtLink', m.ov).onmousedown = async e => {
      e.preventDefault(); guardar(); const ant = sel;
      const url = await promptDlg('Inserir hiperligação', 'Endereço (ex.: https://www.funchal.pt ou caminho de rede \\\\cmf\\…)', 'https://');
      if (!url || url === 'https://') return; sel = ant;
      const href = /^(https?:|mailto:|tel:|file:|\\\\)/i.test(url) ? url : /@/.test(url) ? 'mailto:' + url : 'https://' + url;
      repor();
      if (sel && !sel.collapsed) document.execCommand('createLink', false, href);
      else document.execCommand('insertHTML', false, `<a href="${esc(href)}" target="_blank" rel="noopener">${esc(url)}</a>&nbsp;`);
      guardar();
    };
    const inserirImagens = async files => {
      for (const f of files) { if (!/^image\//.test(f.type)) continue; try { const src = await comprimirImagem(f); repor(); document.execCommand('insertHTML', false, `<img src="${src}" style="width:50%" alt="">`); guardar(); } catch (e) { toast('Não foi possível inserir a imagem.', 'err'); } }
    };
    $('#rtImg', m.ov).onmousedown = async e => { e.preventDefault(); guardar(); const fs = await pickFile('image/*', true); if (fs.length) inserirImagens(fs); };
    ed.addEventListener('paste', e => {
      const it = Array.from(e.clipboardData.items || []).filter(i => i.kind === 'file' && /^image\//.test(i.type)).map(i => i.getAsFile());
      const html = e.clipboardData.getData('text/html');
      if (it.length && !html) { e.preventDefault(); inserirImagens(it); return; }
      if (html) { e.preventDefault(); document.execCommand('insertHTML', false, limparHtml(html.replace(/<!--[\s\S]*?-->/g, ''))); guardar(); }
    });
    ed.addEventListener('drop', e => { const fs = Array.from(e.dataTransfer.files || []); if (fs.length) { e.preventDefault(); inserirImagens(fs); } });
    ed.addEventListener('click', e => { imgSel = e.target.tagName === 'IMG' ? e.target : null; $$('img', ed).forEach(i => i.classList.toggle('sel', i === imgSel)); $('#rtImgBar', m.ov).classList.toggle('hide', !imgSel); });
    $$('[data-iw]', m.ov).forEach(x => x.onclick = () => { if (!imgSel) return; if (x.dataset.iw === 'x') imgSel.remove(); else imgSel.style.width = x.dataset.iw; imgSel.classList.remove('sel'); imgSel = null; $('#rtImgBar', m.ov).classList.add('hide'); });
    setTimeout(() => { ed.focus(); }, 50);
  });
}
</script>
<script>
/* =====================================================================
   DADOS E CONFIGURAÇÃO · pasta partilhada · Access · feriados · cópias de segurança
   ===================================================================== */
const AG_COLS = [['id', 'ID'], ['data', 'DATA'], ['horario', 'HORÁRIO'], ['codigo', 'CÓDIGO'], ['nome', 'NOME'], ['nif', 'NIF'], ['telefone', 'TELEFONE'], ['email', 'EMAIL'], ['morada', 'MORADA'], ['freguesia', 'FREGUESIA'],
  ['objetos', 'OBJETOS PARA RECOLHA'], ['obs', 'OBSERVAÇÕES'], ['dataRegisto', 'DATA DO REGISTO'], ['utilizador', 'UTILIZADOR'], ['historico', 'HISTÓRICO'], ['motivo', 'MOTIVO'], ['servico', 'SERVIÇO EFETUADO?']];
const SCHEMAS = {
  agend: {label: 'Agendamentos (tblAgendamentos)', cols: AG_COLS, alias: {'servico efetuado': 'servico', 'servico efectuado': 'servico', 'objetos': 'objetos', 'observacoes': 'obs', 'codigo': 'codigo', 'horario': 'horario'}},
  feriados: {label: 'Feriados (tblFeriados)', cols: [['id', 'ID'], ['data', 'DATAFERIADO'], ['desc', 'DESCRICAO']], alias: {'data': 'data', 'feriado': 'desc', 'designacao': 'desc', 'nome': 'desc', 'descricao': 'desc'}},
  utilizadores: {label: 'Utilizadores (tblUtilizadores)', cols: [['id', 'ID'], ['utilizador', 'UTILIZADOR'], ['nome', 'NOME COMPLETO'], ['email', 'EMAIL']], alias: {'nome': 'nome'}}
};
function mapearCabecalho(table, header) {
  const s = SCHEMAS[table]; const map = {};
  header.forEach((h, i) => {
    const n = norm(h).replace(/[?]/g, '').replace(/[_\s]+/g, ' ').trim();
    let k = null; const c = s.cols.find(([key, lbl]) => norm(lbl).replace(/[?]/g, '') === n || norm(key) === n.replace(/ /g, ''));
    if (c) k = c[0]; if (!k) k = (s.alias || {})[n];
    if (k && map[k] === undefined) map[k] = i;
  });
  return map;
}
function valData(v) { const p = parseFlex(v); return p ? p.slice(0, 10) : ''; }
function linhaParaRegisto(table, row, map) {
  const o = {};
  for (const [k, i] of Object.entries(map)) {
    let v = String(row[i] ?? '').replace(/_x000D_/g, '').replace(/\r\n?/g, '\n').trim();
    if (k === 'id') v = +digits(v) || null;
    else if (k === 'data') v = valData(v);
    else if (k === 'dataRegisto') v = parseFlex(v) || '';
    else if (k === 'nif' && /^[\d\s]+$/.test(v)) v = digits(v);
    o[k] = v;
  }
  return o;
}

function cartaoPasta() { return ''; }
function bindCartaoPasta() {}
const FER = {ano: new Date().getFullYear()};
VIEWS.dados = function () {
  const sections = {'base-dados': 'Base Dados', utilizadores: 'Utilizadores', integracoes: 'Integrações', modelos: 'Modelos'};
  const section = window.CIGMA_PAGE.params.secao || 'base-dados';
  const templateChannel = window.CIGMA_PAGE.params.modelo || 'email';
  const c = DB.d.config; const users = DB.all('utilizadores').slice().sort((a, b) => sortPT(a.nome || a.utilizador, b.nome || b.utilizador));
  const size = new Blob([JSON.stringify(DB.d)]).size;
  const fers = DB.all('feriados').filter(f => f.data.startsWith(String(FER.ano))).sort((a, b) => sortPT(a.data, b.data));
  $('#view').innerHTML = `
  <div class="head"><div><h1 class="h">Dados e configuração</h1><div class="sub">Dados guardados na base de dados (${(size / 1024).toFixed(0)} KB em memória nesta sessão). Faça cópias de segurança regulares.</div></div>
    </div>
  ${cartaoPasta()}
  <div class="card settings-navigation"><div class="cb"><nav class="settings-tabs" aria-label="Secções de configuração">${Object.entries(sections).map(([key, label]) => `<a class="btn ${section === key ? 'pri' : ''}" href="${esc(pageUrl('dados', {secao: key}))}" ${section === key ? 'aria-current="page"' : ''}>${label}</a>`).join('')}</nav></div></div>
  ${section === 'modelos' && Session.user?.canManageEmail ? `<div class="card settings-navigation"><div class="cb"><nav class="settings-tabs" aria-label="Tipos de modelos">${Object.entries({email: 'Email', sms: 'SMS', assinaturas: 'Assinaturas', precos: 'Preços'}).map(([key, label]) => `<a class="btn ${templateChannel === key ? 'pri' : ''}" href="${esc(pageUrl('dados', {secao: 'modelos', modelo: key}))}" ${templateChannel === key ? 'aria-current="page"' : ''}>${label}</a>`).join('')}</nav></div></div>` : ''}
  <section class="settings-grid" aria-label="${sections[section]}">
      <div class="card" data-settings-group="base-dados"><div class="ch">${ic('cal')}Período da agenda</div><div class="cb">
        <p class="muted" style="margin-top:0">Os horários (6 por dia útil, das 08:00 às 14:00; a regra é agendar apenas 5, ficando o 6.º para situações excecionais) ficam disponíveis para marcação entre estas datas, excepto fins-de-semana e feriados. Substitui a criação antecipada das linhas vazias no Access.</p>
        <div class="fg"><div class="f"><label>Agenda aberta desde</label><input class="in" type="date" id="cfDesde" value="${esc(c.agendaDesde)}"></div><div class="f"><label>Agenda aberta até</label><input class="in" type="date" id="cfAte" value="${esc(c.agendaAte)}"></div>
          <div class="f full"><label>Agendamentos por dia (regra)</label><select class="in" id="cfLim">${[3, 4, 5, 6].map(n => `<option value="${n}" ${limiteDia() === n ? 'selected' : ''}>${n} por dia${n < 6 ? ` · os restantes ${6 - n} ficam para situações excecionais` : ' · sem horário de exceção'}</option>`).join('')}</select></div></div>
        <div class="row mt12" style="justify-content:flex-end"><button class="btn pri" id="cfAgSave">${ic('save')}Guardar período</button></div></div></div>
      <div class="card" data-settings-group="base-dados"><div class="ch">${ic('ban')}Feriados e dias sem serviço<span class="sp"></span>
        <button class="ibtn" id="ferPrev">${ic('left')}</button><b>${FER.ano}</b><button class="ibtn" id="ferNext">${ic('right')}</button></div>
        ${fers.length ? `<div class="tw" style="max-height:330px;overflow:auto"><table class="t"><tbody>${fers.map(f => { const n = ocupantesDia(f.data); return `<tr><td class="num"><b>${fmtY(f.data)}</b></td><td class="mut">${cap(diaSemana(f.data)).slice(0, 3)}</td><td>${esc(f.desc)}${n ? ` <span class="tag off" title="Existem marcações neste dia">${n} marcação(ões)</span>` : ''}</td><td style="text-align:right"><button class="ibtn" data-fdel="${f.id}" title="Remover">${ic('trash')}</button></td></tr>`; }).join('')}</tbody></table></div>`
          : `<div class="empty" style="padding:18px">Sem feriados registados para ${FER.ano}.</div>`}
        <div class="cb row" style="border-top:1px solid var(--line-2)"><button class="btn sm" id="ferAdd">${ic('plus')}Adicionar dia</button><button class="btn sm" id="ferGen">${ic('cal')}Acrescentar feriados de ${FER.ano}</button></div>
        <div class="hint" style="padding:0 16px 14px">Nacionais, da Região (1 de julho, 26 de dezembro) e do Funchal (21 de agosto). Para uma tolerância de ponto use o atalho «Tolerância» no novo pedido, ou adicione o dia aqui.</div></div>
      <div class="card" data-settings-group="base-dados"><div class="ch">${ic('up')}Importar de .json</div><div class="cb">
        <p class="muted">Importe os dados da aplicação anterior enquanto a equipa continua a utilizá-la. Acrescenta e atualiza registos, preservando alterações feitas nesta aplicação.</p>
        <p class="hint">O diretório de operadores é importado de utilizadores e completado pelos logins da agenda. As contas em falta são criadas para acesso por LDAP, sem importar palavras-passe ou permissões.</p>
        <button class="btn pri" id="jsonImport">${ic('file')}Escolher ficheiro JSON…</button>
      </div></div>
      <div class="card" data-settings-group="base-dados"><div class="ch">${ic('db')}Importar da base de dados Access</div><div class="cb">
        <p class="muted" style="margin-top:0">Lê directamente o ficheiro <b>CIGMA.RemoçãoPedido.accdb</b> e importa tblAgendamentos, tblFeriados e tblUtilizadores. As linhas de horários livres (sem código) não são importadas. O ficheiro Access não é alterado.</p>
        <div id="accList"></div>
        <button class="btn pri mt12" id="accGo">${ic('file')}Escolher ficheiro Access…</button>
        <details class="mt16"><summary class="muted" style="cursor:pointer;font-size:12.5px">Alternativa: importar uma tabela exportada em CSV</summary>
        <p class="muted">No Access, abra a tabela e use <b>Dados Externos → Exportar → Ficheiro de Texto</b> (com nomes de campos na primeira linha).</p>
        <div class="fg">
          <div class="f"><label>Tabela de destino</label><select class="in" id="impT">${Object.entries(SCHEMAS).map(([k, s]) => `<option value="${k}">${s.label}</option>`).join('')}</select></div>
          <div class="f"><label>Modo</label><select class="in" id="impM"><option value="replace">Substituir os registos existentes</option><option value="upsert">Actualizar / acrescentar</option></select></div>
        </div>
        <button class="btn mt12" id="impGo">${ic('file')}Escolher ficheiro CSV…</button></details>
      </div></div>

      <div class="card" data-settings-group="integracoes"><div class="ch">${ic('gear')}Configuração</div><div class="cb"><div class="fg">
        <div class="f full"><label>API de Entidades · endereço do servidor</label><input class="in" id="cfApiUrl" value="${esc(window.CIGMA_ENTITIES_API_URL || '')}" readonly><div class="hint">A aplicação contacta a API através do Laravel. O token Bearer fica no servidor e não é enviado ao browser.${window.CIGMA_ENTITIES_API_CONFIGURED ? '' : ' A configuração do serviço está incompleta. Contacte a DSI.'}</div></div>
        <label class="chk full"><input type="checkbox" id="cfApiAuto" ${c.apiAuto ? 'checked' : ''}>Consultar automaticamente ao escrever o NIF num novo pedido</label>
        <div class="f full"><label>Testar ligação à API</label><div class="ig"><input class="in" id="cfTestNif" placeholder="NIF para teste (9 dígitos)" inputmode="numeric" maxlength="9"><button class="btn sm" type="button" id="cfTest">${ic('cloud')}Testar</button></div><div class="hint" id="cfTestRes"></div></div>
        <div class="f full"><label>Lista de operadores de gestão de resíduos (ligação)</label><input class="in" id="cfOper" value="${esc(c.linkOperadores)}"></div>
        <div class="f full"><label>Pasta de arquivo das folhas de serviço (referência)</label><input class="in" id="cfFolhas" value="${esc(c.pastaFolhasTxt)}"><div class="hint">A pasta é escolhida em cada posto na página Imprimir agenda.</div></div>
      </div><div class="row mt16" style="justify-content:flex-end"><button class="btn pri" id="cfSave">${ic('save')}Guardar configuração</button></div></div></div>
      <div class="card" data-settings-group="integracoes"><div class="ch">${ic('repeat')}SMS · sincronização de estados</div><div class="cb" id="smsSynchronization">A verificar a sincronização SMS…</div></div>
      ${!Session.user?.canManageEmail ? '<div class="card" data-settings-group="modelos"><div class="cb">A gestão de modelos está disponível para os utilizadores autorizados.</div></div>' : ''}
      ${Session.user?.canManageEmail ? '<div class="card" data-settings-group="modelos" data-template-channel="sms"><div class="ch">Modelos de SMS</div><div class="cb" id="smsTemplates">A carregar modelos SMS…</div></div><div class="card" data-settings-group="modelos" data-template-channel="email"><div class="ch">Modelos de email</div><div class="cb" id="emailTemplates">A carregar modelos de email…</div></div>' : ''}
      ${Session.user?.canManageEmail ? '<div class="card" data-settings-group="modelos" data-template-channel="assinaturas"><div class="ch">Assinaturas de email</div><div class="cb" id="emailSignatures">A carregar assinaturas…</div></div><div class="card" data-settings-group="modelos" data-template-channel="precos"><div class="ch">Tabela de preços · email</div><div class="cb" id="emailPrices">A carregar configuração…</div></div>' : ''}
      <div class="card" data-settings-group="base-dados"><div class="ch">${ic('print')}Folhas de serviço · pasta deste posto</div><div class="cb" id="ipPasta" style="font-size:13px"></div></div>
      <div class="card" data-settings-group="utilizadores"><div class="ch">${ic('users')}Diretório de operadores<span class="sp"></span><button class="btn sm" id="uAdd">${ic('plus')}Adicionar</button></div>
        ${users.length ? `<div class="tw"><table class="t"><thead><tr><th>Utilizador</th><th>Nome completo</th><th>Email</th><th></th></tr></thead><tbody>${users.map(u => `<tr><td><b>${esc(u.utilizador)}</b></td><td>${esc(u.nome)}</td><td class="mut">${esc(u.email)}</td><td style="text-align:right;white-space:nowrap"><button class="ibtn" data-uedit="${u.id}" title="Editar">${ic('edit')}</button><button class="ibtn" data-udel="${u.id}" title="Remover">${ic('trash')}</button></td></tr>`).join('')}</tbody></table></div>` : '<div class="empty" style="padding:20px">Sem utilizadores.</div>'}
        <div class="cb hint">Este diretório identifica os operadores nos registos. O acesso e os perfis são geridos nas contas autenticadas.</div>
      </div>
      <div class="card" data-settings-group="base-dados"><div class="ch">${ic('db')}Cópia de segurança</div><div class="cb">
        <div class="row">
          <button class="btn pri" id="bkExp">${ic('down')}Exportar cópia (.json)</button>
          <button class="btn" id="bkImp">${ic('up')}Restaurar cópia…</button>
          <button class="btn" id="bkCsv">${ic('down')}Agendamentos em CSV</button>
        </div>
        <hr style="border:0;border-top:1px solid var(--line-2);margin:16px 0">
        <div class="row"><button class="btn dan" id="bkWipe">${ic('trash')}Apagar todos os dados</button></div>
      </div></div>
  </section>`;
  $$('[data-settings-group]', $('#view')).forEach(card => { card.hidden = card.dataset.settingsGroup !== section || (!!card.dataset.templateChannel && card.dataset.templateChannel !== templateChannel); });
  bindCartaoPasta();
  if (section === 'integracoes') CigmaSmsSynchronization.load($('#smsSynchronization'));
  if (section === 'modelos' && Session.user?.canManageEmail) {
    if (templateChannel === 'email') CigmaEmails.settings($('#emailTemplates'));
    else if (templateChannel === 'sms') CigmaTemplateManager.settings($('#smsTemplates'), 'sms');
    else CigmaEmailPresentation.settings($(templateChannel === 'assinaturas' ? '#emailSignatures' : '#emailPrices'), templateChannel);
  }
  $('#cfAgSave').onclick = async () => {
    const d = $('#cfDesde').value, a = $('#cfAte').value;
    if (!d || !a || a < d) return toast('Indique um período válido.', 'warn');
    Object.assign(DB.d.config, {agendaDesde: d, agendaAte: a, limiteDia: +$('#cfLim').value}); DB.d.configMeta = Date.now(); DB.save(); if (!await DB.persist()) return; toast('Período e regra da agenda guardados.');
  };
  $('#ferPrev').onclick = () => { FER.ano--; VIEWS.dados(); };
  $('#ferNext').onclick = () => { FER.ano++; VIEWS.dados(); };
  $('#ferAdd').onclick = () => {
    const m = modal({title: 'Adicionar feriado ou dia sem serviço', body: `<div class="fg"><div class="f"><label>Data</label><input class="in" type="date" id="fdD"></div><div class="f"><label>Descrição</label><input class="in" id="fdT" placeholder="ex.: Tolerância de ponto – Carnaval"></div></div>`,
      actions: [{label: 'Cancelar'}, {label: 'Adicionar', cls: 'pri', onClick: async close => {
        const d = $('#fdD', m.ov).value; if (!d) return toast('Indique a data.', 'warn');
        if (feriadoDe(d)) return toast('Esse dia já está registado.', 'warn');
        DB.insert('feriados', {data: d, desc: $('#fdT', m.ov).value.trim() || 'Feriado'}); if (!await DB.persist()) return; close(); FER.ano = +d.slice(0, 4); VIEWS.dados();
        const n = ocupantesDia(d); if (n) toast(`Atenção: existem ${n} marcação(ões) em ${fmtY(d)}. Reagende-as ou cancele-as.`, 'warn', 9000);
      }}]});
  };
  $('#ferGen').onclick = async () => {
    const novos = feriadosDoAno(FER.ano).filter(f => !feriadoDe(f.data));
    if (!novos.length) return toast(`Os feriados de ${FER.ano} já estão todos registados.`);
    novos.forEach(f => DB.insert('feriados', f)); if (!await DB.persist()) return; toast(`${novos.length} feriado(s) acrescentado(s).`); VIEWS.dados();
  };
  $$('[data-fdel]').forEach(b => b.onclick = async () => { if (await confirmDlg('Remover este dia da lista? Os horários desse dia passam a estar disponíveis.', {ok: 'Remover', danger: true})) { DB.remove('feriados', b.dataset.fdel); if (!await DB.persist()) return; VIEWS.dados(); } });
  $('#cfTest').onclick = async () => {
    const out = $('#cfTestRes'); const nif = digits($('#cfTestNif').value);
    if (nif.length !== 9) { out.className = 'hint err'; out.textContent = 'Indique um NIF com 9 dígitos.'; return; }
    out.className = 'hint'; out.textContent = 'A testar…';
    const r = await pedidoEntidade(nif);
    out.className = 'hint ' + (r.ok ? 'ok' : 'err'); out.textContent = r.msg;
  };
  $('#cfSave').onclick = async () => {
    Object.assign(DB.d.config, {apiAuto: $('#cfApiAuto').checked, linkOperadores: $('#cfOper').value.trim(), pastaFolhasTxt: $('#cfFolhas').value.trim()});
    DB.d.configMeta = Date.now(); DB.save(); if (!await DB.persist()) return; toast('Configuração guardada.');
  };
  $('#uAdd').onclick = () => editarUtilizador(null);
  $$('[data-uedit]').forEach(b => b.onclick = () => editarUtilizador(DB.get('utilizadores', b.dataset.uedit)));
  $$('[data-udel]').forEach(b => b.onclick = async () => { if (await confirmDlg('Remover este operador do diretório?', {ok: 'Remover', danger: true})) { DB.remove('utilizadores', b.dataset.udel); if (!await DB.persist()) return; VIEWS.dados(); } });
  $('#impGo').onclick = importarCSV;
  $('#accGo').onclick = async () => { const fs = await pickFile('.accdb,.mdb'); if (fs.length) importarAccess(fs[0], fs[0].name); };
  if (section === 'base-dados') renderPastaFolhas();
  $('#bkExp').onclick = exportarCopia;
  $('#bkImp').onclick = restaurarCopia;
  $('#jsonImport').onclick = importarJSON;
  $('#bkCsv').onclick = async () => { const backup = await Api.get('/app/export'); download(`remocoes_agendamentos_${hoje()}.csv`, toCSV(backup.dados.agend.filter(r => r.codigo !== 'A agendar').sort((a, b) => sortPT(a.data + a.horario, b.data + b.horario)), [...AG_COLS.slice(0, 4), ['estado', 'ESTADO'], ...AG_COLS.slice(4)].map(([k, l]) => ({label: l, get: r => k === 'estado' ? estadoDe(r) : k === 'data' ? fmtY(r.data) : k === 'dataRegisto' ? fmtDTs(r.dataRegisto) : r[k]}))), 'text/csv;charset=utf-8'); };
  $('#bkWipe').onclick = async () => {
    const v = await promptDlg('Apagar todos os dados', 'Os registos serão apagados para toda a equipa. Escreva APAGAR para confirmar:');
    if (v !== 'APAGAR') return;
    if (!await DB.importData({agend: [], feriados: [], utilizadores: [], impressoes: [], alertas: [], config: DB.d.config}, 'replace')) return;
    toast('Todos os registos foram apagados.'); render();
  };
};
function ocupantesDia(s) { return HORARIOS.filter(h => { const o = ocupante(s, h); return o && estadoDe(o) !== 'Tolerância'; }).length; }
function editarUtilizador(u) {
  const novo = !u; u = u || {};
  const m = modal({title: novo ? 'Adicionar utilizador' : 'Editar utilizador', body: `<div class="fg">
    <div class="f"><label>Utilizador (login)</label><input class="in" id="eLogin" value="${esc(u.utilizador)}" ${novo ? '' : 'readonly'}></div>
    <div class="f"><label>Nome completo</label><input class="in" id="eNome" value="${esc(u.nome)}"></div>
    <div class="f full"><label>Email</label><input class="in" id="eEmail" value="${esc(u.email)}"></div></div>`,
    actions: [{label: 'Cancelar'}, {label: 'Gravar', cls: 'pri', onClick: async close => {
      const o = {utilizador: $('#eLogin', m.ov).value.trim(), nome: $('#eNome', m.ov).value.trim(), email: $('#eEmail', m.ov).value.trim()};
      if (!o.utilizador) return toast('Indique o login.', 'warn');
      if (novo) DB.insert('utilizadores', o); else DB.update('utilizadores', u.id, o);
      if (!await DB.persist()) return;
      const s = Session.user; if (s && norm(s.utilizador) === norm(o.utilizador)) Session.set(o);
      close(); VIEWS.dados();
    }}]});
}
/* registos do Access/CSV → agenda: ignora horários livres e bloqueios transitórios */
function prepararAgend(regs) {
  return regs.filter(r => r.data && r.horario && String(r.codigo || '').trim() && r.codigo !== 'A agendar').map(r => {
    r.codigo = String(r.codigo).trim(); if (norm(r.codigo) === 'tolerancia') r.codigo = 'TOLERÂNCIA';
    if (r.horario) r.horario = String(r.horario).replace(/\s*-\s*/, ' - ').trim();
    r._t0 = 0; return r;
  });
}
async function importarCSV() {
  const table = $('#impT').value, mode = $('#impM').value;
  const fs = await pickFile('.csv,.txt,text/csv'); if (!fs.length) return;
  let text = await fs[0].text();
  if (text.includes('�')) { const buf = await fs[0].arrayBuffer(); text = new TextDecoder('windows-1252').decode(buf); }
  const rows = parseCSV(text);
  if (rows.length < 2) return toast('O ficheiro não tem registos.', 'warn');
  const map = mapearCabecalho(table, rows[0]);
  if (!Object.keys(map).length) return toast('Não foi possível reconhecer as colunas. Confirme que exportou com os nomes dos campos na primeira linha.', 'err');
  let regs = rows.slice(1).map(r => linhaParaRegisto(table, r, map));
  if (table === 'agend') regs = prepararAgend(regs);
  if (table === 'feriados') regs = regs.filter(r => r.data).map(r => ({...r, desc: r.desc || 'Feriado'}));
  if (!await confirmDlg(`<b>${regs.length}</b> registo(s) válidos em <b>${esc(fs[0].name)}</b> para ${esc(SCHEMAS[table].label)} (modo: ${mode === 'replace' ? 'substituir' : 'actualizar/acrescentar'}).`, {ok: 'Importar'})) return;
  await aplicarImport(table, regs, mode); toast(`${regs.length} registo(s) importados.`); render();
}
async function aplicarImport(table, records, mode) {
  records.forEach((record, index) => { record.id = String(record.id || crypto.randomUUID()); record._acc = 1; });
  if (!await DB.importData({[table]: records}, mode, table)) throw new Error('A importação não foi concluída.');
  return {novos: records.length - (DB.lastImportResult.result?.imported?.maintained || 0), act: 0, mantidos: DB.lastImportResult.result?.imported?.maintained || 0, renum: 0};
}

/* ---------- leitura directa de ficheiros Access (.accdb / .mdb) ---------- */
const ACCESS_MAP = {tblagendamentos: 'agend', tblferiados: 'feriados', tblutilizadores: 'utilizadores'};
function lerAccess(buf) {
  if (typeof MDBReader !== 'function') throw new Error('leitor de Access indisponível');
  const r = new MDBReader(MDBBuffer.from(new Uint8Array(buf)));
  return r.getTableNames().map(name => {
    const t = r.getTable(name); let cols = t.getColumnNames(), rows = [], err = '';
    try { rows = t.getData(); }
    catch (e) {
      /* colunas calculadas (ex.: ESTADO) ou de tipos não suportados: lê as restantes */
      const ok = cols.filter(c => { try { t.getData({columns: [c]}); return true; } catch (x) { return false; } });
      try { rows = t.getData({columns: ok}); err = cols.length > ok.length ? 'Colunas ignoradas: ' + cols.filter(c => !ok.includes(c)).join(', ') : ''; cols = ok; } catch (x) { err = e.message; }
    }
    return {name, cols, rows, err};
  });
}
function accVal(v) {
  if (v == null) return '';
  if (v instanceof Date) return isNaN(v) ? '' : `${v.getUTCFullYear()}-${pad(v.getUTCMonth() + 1)}-${pad(v.getUTCDate())}T${pad(v.getUTCHours())}:${pad(v.getUTCMinutes())}:${pad(v.getUTCSeconds())}`;
  if (typeof v === 'boolean') return v ? 'Sim' : 'Não';
  if (typeof v === 'number' || typeof v === 'bigint') return String(v);
  if (typeof v === 'string') return v;
  return '';
}
async function importarAccess(blob, nome) {
  let tabs;
  toast(`A ler “${esc(nome)}”…`, 'info', 2000);
  try { tabs = lerAccess(await blob.arrayBuffer()); }
  catch (e) { return toast(`Não foi possível ler “${esc(nome)}”: ${esc(e.message)}`, 'err', 10000); }
  const found = tabs.map(t => ({...t, dest: ACCESS_MAP[norm(t.name).replace(/[^a-z]/g, '')]})).sort((a, b) => (a.dest ? 0 : 1) - (b.dest ? 0 : 1) || sortPT(a.name, b.name));
  if (!found.some(t => t.dest)) return toast('O ficheiro não contém as tabelas esperadas (tblAgendamentos, tblFeriados, tblUtilizadores).', 'warn', 9000);
  const prep = {};
  found.filter(t => t.dest).forEach(t => {
    const map = mapearCabecalho(t.dest, t.cols);
    let regs = t.rows.map(row => linhaParaRegisto(t.dest, t.cols.map(c => accVal(row[c])), map));
    if (t.dest === 'agend') { t.maxData = regs.reduce((m, r) => r.data > m ? r.data : m, ''); t.dias = new Set(regs.map(r => r.data)); regs = prepararAgend(regs); }
    if (t.dest === 'feriados') regs = regs.filter(r => r.data).map(r => ({...r, desc: r.desc || 'Feriado'}));
    prep[t.name] = regs;
  });
  const ag = found.find(t => t.dest === 'agend');
  const daFerramenta = DB.metadata.created_here_count || 0;
  const m = modal({title: `Importar da base Access · ${esc(nome)}`, wide: true, body: `
    <div class="tw"><table class="t"><thead><tr><th></th><th>Tabela no Access</th><th>Destino na ferramenta</th><th>Linhas no Access</th><th>A importar</th><th>Registos actuais</th></tr></thead><tbody>
      ${found.map((t, i) => `<tr><td>${t.dest ? `<input type="checkbox" data-acc="${i}" checked style="accent-color:var(--teal);width:16px;height:16px">` : ''}</td><td><b>${esc(t.name)}</b>${t.err ? `<div class="hint err">${esc(t.err)}</div>` : ''}</td><td>${t.dest ? esc(SCHEMAS[t.dest].label) : '<span class="muted">não utilizada</span>'}</td><td class="num">${t.rows.length}</td><td class="num">${t.dest ? prep[t.name].length : ''}</td><td class="num mut">${t.dest ? (DB.metadata.table_counts?.[t.dest] ?? DB.all(t.dest).length) : ''}</td></tr>`).join('')}
    </tbody></table></div>
    ${ag ? `<div class="hint mt8">Em tblAgendamentos, as linhas sem código (horários livres) não são importadas: na ferramenta os horários livres são calculados automaticamente. A última data com horários no Access é <b>${fmtY(ag.maxData)}</b>.</div>
      <label class="chk mt8"><input type="checkbox" id="accPer" checked>Abrir a agenda até ${fmtY(ag.maxData)} e marcar como «sem serviço» os dias úteis futuros sem horários no Access</label>` : ''}
    <div class="f mt16"><label>Modo de importação</label><select class="in" id="accMode">
      <option value="replace">Substituir os dados actuais pelos do Access (migração inicial)</option>
      <option value="upsert">Actualizar a partir do Access, mantendo o que foi criado ou alterado nesta ferramenta</option></select>
      <div class="hint" id="accHint"></div></div>
    `,
    actions: [{label: 'Cancelar'}, {label: 'Importar', cls: 'pri', icon: 'up', onClick: async close => {
      const mode = $('#accMode', m.ov).value;
      const sel = found.filter((t, i) => t.dest && $(`[data-acc="${i}"]`, m.ov).checked);
      if (!sel.length) return toast('Seleccione pelo menos uma tabela.', 'warn');
      if (mode === 'replace' && daFerramenta && sel.some(t => t.dest === 'agend') && !await confirmDlg(`Existem ${daFerramenta} agendamento(s) criados nesta ferramenta que não vieram do Access. No modo “Substituir” serão eliminados para toda a equipa. Continuar?`, {ok: 'Substituir', danger: true})) return;
      const data = {}, resumo = []; let renum = 0, mantidos = 0;
      for (const t of sel) {
        data[t.dest] = prep[t.name].map(record => ({...record, id: String(record.id || crypto.randomUUID()), _acc: 1}));
        resumo.push(`${esc(t.name)}: ${data[t.dest].length} registo(s)`);
      }
      if (ag && sel.includes(ag) && $('#accPer', m.ov)?.checked && ag.maxData) {
        data.config = {agendaAte: ag.maxData > DB.d.config.agendaAte ? ag.maxData : DB.d.config.agendaAte};
        const holidays = data.feriados || structuredClone(DB.all('feriados'));
        let semDias = 0;
        for (let d = addDias(hoje(), 1); d <= ag.maxData; d = addDias(d, 1)) if (!fimDeSemana(d) && !holidays.some(row => row.data === d) && !ag.dias.has(d)) { holidays.push({id: crypto.randomUUID(), data: d, desc: 'Sem horários no Access'}); semDias++; }
        data.feriados = holidays;
        resumo.push(`Agenda aberta até ${fmtY(data.config.agendaAte)}${semDias ? `; ${semDias} dia(s) útil(eis) sem horários marcados como «sem serviço»` : ''}`);
      }
      if (!await DB.importData(data, mode, Object.keys(data).filter(key => key !== 'config'))) return;
      mantidos = DB.lastImportResult.result?.imported?.maintained || 0;
      const u = Session.user;
      if (u && u.utilizador && !DB.all('utilizadores').some(x => norm(x.utilizador) === norm(u.utilizador))) DB.insert('utilizadores', {utilizador: u.utilizador, nome: u.nome || '', email: u.email || ''});
      else if (u) { const x = DB.all('utilizadores').find(x => norm(x.utilizador) === norm(u.utilizador)); if (x && x.nome) Session.set({utilizador: x.utilizador, nome: x.nome, email: x.email}); }
      DB.save(); if (!await DB.persist()) return; close();
      const dups = []; for (const [k, l] of indice()) if (l.length > 1) dups.push(k);
      modal({title: `${ic('db')}&nbsp; Importação concluída`, body: `<ul style="margin:0;padding-left:18px;line-height:1.8">${resumo.map(x => `<li>${x}</li>`).join('')}</ul>
        ${mantidos ? `<div class="hint mt8">${mantidos} registo(s) alterados nesta ferramenta depois da última importação foram mantidos.</div>` : ''}
        ${renum ? `<div class="al warn mt12">${ic('alert')}<div>${renum} registo(s) criados nesta ferramenta tinham o mesmo número de registos do Access e foram renumerados.</div></div>` : ''}
        ${dups.length ? `<div class="al warn mt12">${ic('alert')}<div>${dups.length} horário(s) têm mais do que um registo activo no Access (ex.: ${dups.slice(0, 3).map(k => { const [d, h] = k.split('|'); return fmtY(d) + ' ' + h; }).join('; ')}). Verifique-os na Consulta.</div></div>` : ''}`,
        actions: [{label: 'OK', cls: 'pri'}]});
      render();
    }}]});
  const hint = () => { $('#accHint', m.ov).textContent = $('#accMode', m.ov).value === 'replace' ? 'Recomendado na primeira vez. Os registos ficam exactamente como no Access.' : 'Para usar enquanto o ficheiro Excel/Access ainda está em uso: traz os registos novos e alterados no Access sem apagar o trabalho feito nesta ferramenta.'; };
  $('#accMode', m.ov).onchange = hint; hint();
}
async function exportarCopia() {
  if (DB.saveDirty && !await DB.flush()) return;
  const document = await Api.get('/app/export');
  download(`CIGMA_Remocoes_copia_${localStr().slice(0, 16).replace(/[T:]/g, '-')}.json`, JSON.stringify(document), 'application/json');
}

async function importarJSON() {
  const files = await pickFile('.json,application/json'); if (!files.length) return;
  let source;
  try { source = JSON.parse(await files[0].text()); } catch (error) { return toast('O ficheiro JSON é inválido.', 'err'); }
  const data = source?.dados || source;
  if (!data || !Array.isArray(data.agend)) return toast('O JSON deve conter a lista agend (diretamente ou no objeto dados).', 'err');
  if (data.utilizadores !== undefined && !Array.isArray(data.utilizadores)) return toast('A lista de utilizadores é inválida.', 'err');
  const operators = new Set([...(data.utilizadores || []).map(u => norm(u.utilizador)), ...data.agend.map(r => norm(r.utilizador || ''))].filter(u => u && u !== 'pedido_publico'));
  if (!await confirmDlg(`Importar ${data.agend.length} registo(s) e ${operators.size} operador(es) de <b>${esc(files[0].name)}</b>?<br><br>Os registos novos serão acrescentados e os importados serão atualizados. As alterações locais serão preservadas. As contas em falta serão criadas sem palavra-passe local e sem permissões de administrador.`, {ok: 'Importar JSON', title: 'Importar de .json'})) return;
  const sections = ['agend', 'utilizadores', 'feriados', 'impressoes', 'alertas'].filter(key => Array.isArray(data[key]));
  if (!await DB.importData(data, 'upsert', sections)) return;
  toast('JSON importado. Diretório de operadores e contas atualizados.'); render();
}

async function restaurarCopia() {
  const fs = await pickFile('.json,application/json'); if (!fs.length) return;
  let j; try { j = JSON.parse(await fs[0].text()); } catch (e) { return toast('Ficheiro inválido.', 'err'); }
  if (!j || !j.dados || !Array.isArray(j.dados.agend)) return toast('O ficheiro não é uma cópia de segurança desta ferramenta.', 'err');
  if (!await confirmDlg(`Restaurar a cópia de ${fmtDT(j.exportado)} (${j.dados.agend.length} agendamentos)? Os dados atuais da equipa serão substituídos.`, {ok: 'Restaurar', danger: true})) return;
  if (!await DB.importData(j.dados, 'replace')) return;
  toast('Cópia restaurada.'); render();
}

/* =====================================================================
   NOTAS/ALERTAS
   ===================================================================== */
function abrirAlertas() { const d = $('#notasDrawer'); renderAlertasDrawer(); d.classList.add('on'); d.setAttribute('aria-hidden', 'false'); }
function fecharAlertas() { const d = $('#notasDrawer'); d.classList.remove('on'); d.setAttribute('aria-hidden', 'true'); }
function renderAlertasDrawer() {
  const all = DB.all('alertas');
  const at = ordAlertas(all.filter(a => estadoAlerta(a) === 'ativo'));
  const fut = all.filter(a => estadoAlerta(a) === 'fut').sort((a, b) => String(a.inicio).localeCompare(String(b.inicio)));
  const exp = all.filter(a => estadoAlerta(a) === 'exp').sort((a, b) => String(b.fim).localeCompare(String(a.fim)));
  $('#alList').innerHTML = `
    <div class="sec">Em vigor · ${at.length}</div>
    ${at.length ? at.map(a => alertaHtml(a, true)).join('') : '<div class="muted" style="font-size:13px">Sem alertas em vigor.</div>'}
    ${fut.length ? `<div class="sec">Agendados · ${fut.length}</div>${fut.map(a => alertaHtml(a, true)).join('')}` : ''}
    ${exp.length ? `<details style="margin-top:14px"><summary class="sec" style="cursor:pointer;display:list-item">Expirados · ${exp.length}</summary>${exp.map(a => alertaHtml(a, true)).join('')}
      <button class="btn sm dan" id="alLimpar">${ic('trash')}Apagar expirados</button></details>` : ''}
    <div class="hint" style="margin-top:16px">Indicações permanentes para o atendimento (o que se recolhe, preços, especificidades) estão em <a href="#" id="alInfo">Preços e regras</a>.</div>`;
  $$('[data-aled]', $('#alList')).forEach(b => b.onclick = () => editarAlerta(DB.get('alertas', b.dataset.aled)));
  $$('[data-aldel]', $('#alList')).forEach(b => b.onclick = async () => { if (await confirmDlg('Apagar este alerta para toda a equipa?', {ok: 'Apagar', danger: true})) { DB.remove('alertas', b.dataset.aldel); if (!await DB.persist()) return; alertasMudaram(); } });
  if ($('#alLimpar')) $('#alLimpar').onclick = async () => { if (await confirmDlg(`Apagar ${exp.length} alerta(s) expirado(s)?`, {ok: 'Apagar', danger: true})) { exp.forEach(a => DB.remove('alertas', a.id)); if (!await DB.persist()) return; alertasMudaram(); } };
  $('#alInfo').onclick = e => { e.preventDefault(); fecharAlertas(); go('info'); };
}
function alertasMudaram() { renderNotasDot(); renderAlertasDrawer(); }
function editarAlerta(a) {
  const novo = !a; a = a || {};
  const m = modal({title: novo ? 'Novo alerta para a equipa' : 'Editar alerta', body: `<div class="fg">
    <div class="f full"><label>Alerta</label><textarea class="in" id="alTx" rows="4" placeholder="ex.: Viatura avariada – não agendar recolhas de eletrodomésticos até sexta-feira…">${esc(a.texto)}</textarea></div>
    <div class="f"><label>Em vigor a partir de <span class="muted" style="font-weight:400">(opcional)</span></label><input class="in" type="date" id="alIni" value="${esc(a.inicio || '')}"></div>
    <div class="f"><label>Em vigor até <span class="muted" style="font-weight:400">(opcional)</span></label><input class="in" type="date" id="alFim" value="${esc(a.fim || '')}"></div>
    <label class="chk full"><input type="checkbox" id="alImp" ${a.importante ? 'checked' : ''}>Importante (destacado a vermelho e mostrado primeiro)</label></div>
    <div class="hint mt12">Sem data de fim, o alerta fica em vigor até ser apagado. Com data de fim, desaparece automaticamente no dia seguinte.</div>`,
    actions: [{label: 'Cancelar'}, {label: novo ? 'Publicar' : 'Gravar', cls: 'pri', icon: 'save', onClick: async close => {
      const o = {texto: $('#alTx', m.ov).value.trim(), inicio: $('#alIni', m.ov).value || '', fim: $('#alFim', m.ov).value || '', importante: $('#alImp', m.ov).checked};
      if (!o.texto) return toast('Escreva o texto do alerta.', 'warn');
      if (o.inicio && o.fim && o.fim < o.inicio) return toast('A data de fim é anterior à data de início.', 'warn');
      if (novo) DB.insert('alertas', Object.assign(o, {autor: Session.login, autorNome: (Session.user || {}).nome || Session.login, criado: nowStr()}));
      else DB.update('alertas', a.id, o);
      if (!await DB.persist()) return; close(); toast(novo ? 'Alerta publicado para a equipa.' : 'Alerta actualizado.'); alertasMudaram();
    }}]});
}
function initNotas() {
  $('#btnNotas').onclick = () => $('#notasDrawer').classList.contains('on') ? fecharAlertas() : abrirAlertas();
  $('#notasClose').onclick = fecharAlertas;
  $('#alNovo').onclick = () => editarAlerta(null);
  document.addEventListener('keydown', e => { if (e.key === 'Escape' && $('#notasDrawer').classList.contains('on') && !$('.ov')) fecharAlertas(); });
}

</script>
<script src="/js/request-notifications.js"></script>
@endverbatim
<script src="{{ asset('js/email-notifications.js') }}?v={{ filemtime(public_path('js/email-notifications.js')) }}"></script>
<script src="{{ asset('js/notification-template-manager.js') }}?v={{ filemtime(public_path('js/notification-template-manager.js')) }}"></script>
<script src="{{ asset('js/email-presentation.js') }}?v={{ filemtime(public_path('js/email-presentation.js')) }}"></script>
@verbatim
<script>
/* =====================================================================
   ARRANQUE
   ===================================================================== */
function avisoPreVisualizacao() {
  const b = document.createElement('div');
  b.className = 'al err'; b.style.cssText = 'position:sticky;top:0;z-index:30;border-radius:0;border-width:0 0 1px;padding:12px 24px';
  b.innerHTML = `${ic('alert')}<div><b>Está a ver uma pré-visualização: nada do que fizer aqui fica guardado.</b>A Teams, o SharePoint e o Outlook mostram este ficheiro numa caixa isolada, sem acesso ao armazenamento nem a pastas. Abra-o directamente no <strong>Google Chrome</strong> ou no <strong>Microsoft Edge</strong> (Explorador de Ficheiros → botão direito no ficheiro → Abrir com → Chrome).</div>`;
  $('.main').prepend(b);
}
function avisoCaminhoRede() {
  const b = document.createElement('div');
  b.className = 'al warn'; b.style.cssText = 'position:sticky;top:0;z-index:30;border-radius:0;border-width:0 0 1px;padding:12px 24px';
  b.innerHTML = `${ic('alert')}<div><b>A ferramenta foi aberta pelo caminho de rede (\\\\${esc(location.hostname)}\\…) e assim não consegue ligar à pasta partilhada.</b>Abra-a pela unidade de rede mapeada (ex.: <strong>Z:\\…</strong>) ou a partir de uma cópia no ambiente de trabalho.</div>`;
  $('.main').prepend(b);
}
function init() {
  $('#logoutForm input[name="_token"]').value = window.CIGMA_CSRF;
  DB.load().then(() => startApp()).catch(e => toast(esc(e.message || e), 'err', 10000));
}
async function startApp() {
  initNotas(); renderNotasDot(); renderUserChip();
  $('#userChip').title = 'Terminar sessão';
  $('#userChip').onclick = () => $('#logoutForm').requestSubmit();
  window.addEventListener('beforeunload', e => {
    if (DB.saveDirty || DB.saveBusy) { e.preventDefault(); e.returnValue = ''; return; }
    if (UI.view === 'reg' && R.editing && R.dirty) { e.preventDefault(); e.returnValue = ''; return; }
    if (UI.view === 'novo' && holdAtual() && NF.some(k => String(N.f[k] || '').trim())) { e.preventDefault(); e.returnValue = ''; }
  });
  window.addEventListener('pagehide', () => { libertarHoldsDestePosto(); if (UI.view === 'reg' && R.editing && R.rec) fetch('/api/agenda/' + encodeURIComponent(R.rec.id) + '/lock', {method: 'POST', credentials: 'same-origin', keepalive: true, headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': window.CIGMA_CSRF, 'Accept': 'application/json'}, body: JSON.stringify({session: SID, release: true})}).catch(() => {}); });
  window.addEventListener('pageshow', event => { if (event.persisted) location.reload(); });
  window.addEventListener('focus', () => DB.check());
  document.addEventListener('visibilitychange', () => { if (!document.hidden) { renovarHold(); DB.check(); } });
  limparExpirados();
  setInterval(tickExp, 1000);
  setInterval(() => DB.check(), 8000);
  setInterval(() => { renovarHold(); if (limparExpirados() && !$('.ov') && UI.view !== 'novo') render(); }, 30000);
  renderSyncChip();
  const params = UI.params;
  if (UI.view === 'reg') { const previousUrl = new URL(window.CIGMA_PAGE.returnUrl, location.origin); const previousView = Object.keys(window.CIGMA_ROUTES).find(view => view !== 'reg' && window.CIGMA_ROUTES[view] === previousUrl.pathname) || 'agenda'; UI.prev = {view: previousView, params: Object.fromEntries(previousUrl.searchParams)}; }
  if (UI.view === 'agenda') { Object.assign(CQ, {q: params.q || '', estado: params.estado || '', periodo: params.periodo || 'todos', page: Number(params.page || 1)}); }
  if (UI.view === 'estatisticas') { ST.ano = params.ano || ST.ano; ST.mes = params.mes || ''; }
  if (UI.view === 'reg') {
    try { await DB.detail(params.id, true); R.rec = DB.get('agend', params.id); await DB.range(R.rec.data, R.rec.data, true); }
    catch (error) { $('#view').innerHTML = `<div class="empty"><h1>Registo indisponível</h1><p>${esc(error.message)}</p><a class="btn" href="${esc(window.CIGMA_PAGE.returnUrl)}">Voltar à agenda</a></div>`; renderNav(); return; }
  }
  if (UI.view === 'novo') { abrirNovo({novo: true, ...params}); if (params.mes && !params.dia) N.mes = params.mes; }
  render();
  if (UI.view === 'novo' && params.dia && params.horario) { await DB.range(params.dia, params.dia, true); await escolherHorario(params.dia, params.horario); }
  if (PREVIEW) { avisoPreVisualizacao(); return; }
  if (location.protocol === 'file:' && location.hostname) avisoCaminhoRede();
}
window.addEventListener('unhandledrejection', event => { event.preventDefault(); toast(esc(event.reason?.message || event.reason || 'Erro ao carregar dados.'), 'err', 10000); });
init();
</script>
</body>
</html>

@endverbatim
