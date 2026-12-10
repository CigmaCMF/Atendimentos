<!DOCTYPE html>
<html lang="pt-PT">
<head>
<script>window.CIGMA_PAGE = @json($appPage); window.CIGMA_ROUTES = @json($appRoutes); window.CIGMA_USER = @json($appUser); window.CIGMA_MAINT = @json($appMaintenance ?? null); window.CIGMA_CSRF = @json(csrf_token()); window.CIGMA_ENTITIES_API_URL = @json(config('services.entities.url')); window.CIGMA_ENTITIES_API_CONFIGURED = @json(app(\App\Services\EntitiesApiClient::class)->configured());</script>
@php([$pdfLogoWidth, $pdfLogoHeight] = getimagesize(public_path('assets/media/logos/funchal_ambiente.jpg')))
<script>window.CIGMA_PDF_LOGO = @json(['w' => $pdfLogoWidth, 'h' => $pdfLogoHeight, 'b64' => base64_encode(file_get_contents(public_path('assets/media/logos/funchal_ambiente.jpg')))]);</script>
@php($pdfRpFile = public_path('assets/media/logos/cmf_remocoes_a_pedido_folha.jpg'))
@php($pdfRpSize = is_file($pdfRpFile) ? @getimagesize($pdfRpFile) : false)
<script>window.CIGMA_PDF_LOGO_RP = @json($pdfRpSize ? ['w' => $pdfRpSize[0], 'h' => $pdfRpSize[1], 'b64' => base64_encode(file_get_contents($pdfRpFile))] : null);</script>
@verbatim
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Remoções a Pedido</title>
<script>try{if(localStorage.getItem('remocoes.tema')==='escuro')document.documentElement.dataset.tema='escuro'}catch(e){}</script>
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
.tag.on{background:#e3f4e8;color:#1d6b38}

/* fields */
.fg{display:grid;gap:14px 16px;grid-template-columns:repeat(2,minmax(0,1fr))}
.fg .full{grid-column:1/-1}
.canl{display:flex;flex-direction:column;gap:6px}.canr{display:flex;align-items:center;gap:6px}.canr .in{flex:1}.cann{width:22px;text-align:right;color:var(--muted);font-size:12px}
.fg3{display:grid;gap:14px 16px;grid-template-columns:repeat(3,minmax(0,1fr));align-items:start}
@media (max-width:760px){.fg3{grid-template-columns:1fr}}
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
.objp{display:grid;gap:10px;border:1px solid var(--line);border-radius:10px;padding:12px;background:var(--surface)}.objp.bad{border-color:var(--err);box-shadow:0 0 0 3px rgba(185,28,28,.12)}
.objp{gap:14px;padding:14px}.objt{font-size:11px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:var(--muted);display:flex;align-items:center;gap:8px;margin-bottom:8px}.objn0{background:var(--navy);color:#fff;border-radius:999px;font-size:11px;padding:1px 8px;letter-spacing:0}
.objsel{border:1px solid var(--line-2);border-radius:9px;background:var(--surface-2);max-height:260px;overflow:auto}.objvazio{padding:14px;color:var(--faint);font-size:13px;text-align:center}
.objr{display:grid;grid-template-columns:1fr auto auto;align-items:center;gap:10px;padding:6px 8px 6px 14px;border-top:1px solid var(--line-2)}.objr:first-child{border-top:0}.objr.novo{animation:objfl 1.4s ease}@keyframes objfl{from{background:var(--ok-soft)}to{background:transparent}}
.objnm{font-weight:600;font-size:13.5px}.objr .ibtn{width:28px;height:28px}.objr .qty button{width:28px;height:28px}.objr .qty input{width:40px;height:28px;font-size:14px}
.objadd{display:grid;gap:8px}.objadd .objt{margin-bottom:0}.objh{margin:-2px 0 0}
.objprev{border:1px solid var(--teal-line);background:var(--teal-soft);border-radius:10px;padding:12px 14px;display:grid;gap:10px}.objpl{display:grid;gap:6px}
.objpr{display:grid;grid-template-columns:auto 1fr auto auto;gap:10px;align-items:center;background:var(--surface);border:1px solid var(--line);border-radius:9px;padding:5px 6px 5px 8px}
.objpr .objpn{border-color:transparent;font-weight:600;padding:4px 8px;min-height:0}.objpr .objpn:hover,.objpr .objpn:focus{border-color:var(--line)}.objpr .qty button{width:28px;height:28px}.objpr .qty input{width:40px;height:28px}
.objtg{border-radius:999px;padding:2px 9px}.objtg.ex{background:var(--ok-soft);color:var(--ok)}.objtg.nv{background:#fbe7f3;color:var(--accent)}.objtg.nr{background:var(--warn-soft);color:var(--warn)}.objtg.er{background:var(--err-soft);color:var(--err)}
.objpe,.objpp{grid-column:1/-1;font-size:12.5px;display:flex;align-items:center;gap:6px;flex-wrap:wrap;padding:0 4px 3px}.objpe{color:var(--err);flex-wrap:nowrap;align-items:flex-start}.objpe span{flex:1}.objpe svg{margin-top:2px}.objpe svg,.objerr svg{width:14px;height:14px;flex:none}.objpp{color:var(--muted)}
.objpp button{border:1px solid var(--teal-line);background:var(--teal-soft);border-radius:999px;padding:2px 10px;font:inherit;font-size:12.5px;cursor:pointer;color:var(--text)}.objpp button:hover{border-color:var(--teal)}
.objerr{flex-basis:100%;display:flex;gap:8px;align-items:flex-start;background:var(--err-soft);color:var(--err);border-radius:8px;padding:8px 12px;font-size:12.5px}.objsep{align-self:center;font-size:12px;color:var(--muted);margin-left:4px}
.resr.rev{border-color:#e8b4d6;background:#fdf3f9}.resr .rtag{font-size:10.5px;font-weight:700;color:var(--accent);background:#fbe7f3;border-radius:999px;padding:1px 7px;white-space:nowrap}
.qty{display:inline-flex;align-items:center;border:1px solid var(--line);border-radius:999px;overflow:hidden;background:var(--surface)}.qty button{border:0;background:transparent;width:24px;height:24px;cursor:pointer;font-size:17px;line-height:1;color:var(--text)}.qty button:hover{background:var(--bg)}
.qty input{width:34px;height:24px;text-align:center;border:0;border-left:1px solid var(--line);border-right:1px solid var(--line);font:inherit;font-weight:700;background:transparent;color:var(--text)}
.objbusca{display:flex;gap:8px;align-items:stretch}.objbi{position:relative;flex:1}.objbi svg{position:absolute;left:12px;top:50%;transform:translateY(-50%);width:15px;height:15px;color:var(--muted)}.objbi .in{padding-left:36px;min-height:40px;font-size:14px}.objbusca .btn{flex:none}
.objc{display:flex;flex-wrap:wrap;gap:6px;max-height:190px;overflow:auto;padding:2px}.objc.objlista{max-height:236px;border:1px solid var(--line-2);border-radius:9px;padding:10px;align-content:flex-start}
.objsem{font-size:13px;color:var(--muted);display:flex;flex-wrap:wrap;gap:6px;align-items:center}.objfim{display:flex;align-items:center;justify-content:flex-end;gap:10px;font-size:12.5px;color:var(--muted)}
.objnovo{display:grid;grid-template-columns:1fr auto;gap:14px;align-items:end}.objnovo .qty button{width:34px;height:38px}.objnovo .qty input{width:52px;height:38px}
.objc button{border:1px solid var(--line);background:var(--surface);border-radius:999px;padding:5px 11px;font:inherit;font-size:12.5px;cursor:pointer;color:var(--text)}.objc button:hover{border-color:var(--navy)}
.objc button.sel{background:var(--teal-soft);border-color:var(--teal-line);color:var(--text)}.objc button.sel b{color:var(--teal)}.objc button.ver{border:0;background:none;color:var(--navy);text-decoration:underline;padding:4px 2px;font-weight:600}.objc:empty{display:none}.objc button.novo{border-style:dashed;border-color:var(--accent);color:var(--accent);font-weight:600;display:inline-flex;align-items:center;gap:5px}.objc button.novo svg{width:13px;height:13px}
.resl{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:6px;max-height:340px;overflow:auto;margin-top:10px;padding:2px}.resr{display:flex;align-items:center;gap:4px;border:1px solid var(--line);border-radius:8px;padding:3px 4px 3px 12px;background:var(--surface)}.resn{flex:1;min-width:0;font-size:13px}.resr .ibtn{width:28px;height:28px}
.msug{margin-top:8px;display:grid;gap:6px}.msug-t{font-size:12px;color:var(--muted)}
.msug-i{display:flex;align-items:center;gap:10px;width:100%;text-align:left;font:inherit;font-size:13px;color:var(--text);background:var(--surface);border:1px solid var(--line);border-radius:8px;padding:7px 10px;cursor:pointer}
.msug-i:hover{border-color:var(--navy)}.msug-c{flex:none;display:grid;place-items:center;width:20px;height:20px;border-radius:5px;border:1.5px solid var(--line);color:transparent}.msug-c svg{width:13px;height:13px}
.msug-i.on{border-color:var(--ok);background:var(--ok-soft)}.msug-i.on .msug-c{background:var(--ok);border-color:var(--ok);color:#fff}
.msug-i.fora{cursor:not-allowed;background:var(--err-soft,#fdecec);border-color:#f0c4c4}.msug-i.fora .msug-c{border-color:var(--err);color:var(--err)}.msug-i.fora .msug-o{color:var(--err)}
#fregHint svg{width:13px;height:13px;vertical-align:-2px}
.msug-m{flex:1;min-width:0}.msug-f{color:var(--muted)}.msug-o{flex:none;font-size:11.5px;color:var(--muted)}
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
.maintbar{margin:12px clamp(28px, 3.5vw, 96px) 0}.maintbar .al{align-items:flex-start}.maintbar .al>div{flex:1}.maintbar code{background:#fff;border:1px solid #f2d3a3;border-radius:6px;padding:3px 8px;font-size:12.5px;display:inline-block;margin:6px 6px 0 0;user-select:all}.maintbar ul{margin:4px 0 0 18px;padding:0}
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
/* estatísticas: estado dos pedidos e freguesias */
:root{--s-ag:#2b6cb0;--s-can:#c8702a}
.stgrid{display:grid;grid-template-columns:minmax(300px,1fr) minmax(0,2.2fr);gap:16px;margin-bottom:16px}
.sw{display:inline-block;width:10px;height:10px;border-radius:2px;margin-right:6px;vertical-align:-1px}
.sw.s-ag{background:var(--s-ag)}.sw.s-can{background:var(--s-can)}
.leg{display:flex;gap:16px;font-size:12px;color:var(--muted);font-weight:400;letter-spacing:0}
.leg b{color:var(--text);font-weight:700;font-variant-numeric:tabular-nums}
.sthero{display:flex;align-items:baseline;justify-content:space-between;gap:12px;padding-bottom:12px}
.sthero .l{font-size:12px;font-weight:700;letter-spacing:.03em;color:var(--muted)}
.sthero .v{font-size:34px;font-weight:700;color:var(--navy);font-variant-numeric:tabular-nums;line-height:1}
.st100{display:flex;gap:2px;height:14px;margin:4px 0 8px}
.st100 i{display:block;height:100%;min-width:3px}
.st100 i:first-child{border-radius:4px 0 0 4px}.st100 i:last-child{border-radius:0 4px 4px 0}.st100 i:only-child{border-radius:4px}
.s-ag{background:var(--s-ag)}.s-can{background:var(--s-can)}
.stl{width:100%;border-collapse:collapse;font-size:13px;margin-top:10px}
.stl td{padding:7px 0;border-bottom:1px solid var(--line-2)}
.stl td.n{text-align:right;font-variant-numeric:tabular-nums;font-weight:700;color:var(--navy);width:48px}
.stl td.p{text-align:right;font-variant-numeric:tabular-nums;color:var(--muted);width:48px}
.stl tr.m td{font-weight:700;border-top:1px solid var(--line);border-bottom:1px solid var(--line)}
.stl tr.sub td{color:var(--muted);font-size:12.5px;padding:5px 0}.stl tr.sub td:first-child{padding-left:18px}
.stl tr.sub td.n{color:var(--text);font-weight:600}
.ftab{width:100%;border-collapse:collapse;font-size:13px}
.ftab th{font-size:11px;font-weight:700;letter-spacing:.03em;color:var(--muted);text-align:right;padding:0 10px 8px;border-bottom:1px solid var(--line);white-space:nowrap}
.ftab th:first-child,.ftab td:first-child{text-align:left;padding-left:0}
.ftab th.bh{text-align:left;width:38%}
.ftab td{padding:6px 10px;border-bottom:1px solid var(--line-2);text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap}
.ftab td.tot{font-weight:700;color:var(--navy)}
.ftab td.pc{color:var(--muted)}
.ftab tbody tr:hover td{background:var(--surface-2)}
.ftab tfoot td{font-weight:700;color:var(--navy);border-top:1px solid var(--line);border-bottom:0;background:var(--amber-soft)}
.ftab .zero{color:var(--faint)}
.fbar{display:flex;gap:2px;height:12px;align-items:stretch}
.fbar i{display:block;min-width:2px}
.fbar i:first-child{border-radius:4px 0 0 4px}.fbar i:last-child{border-radius:0 4px 4px 0}.fbar i:only-child{border-radius:4px}
@media (max-width:1100px){.stgrid{grid-template-columns:1fr}}
.bars{display:flex;flex-direction:column;gap:9px}
.bar{display:grid;grid-template-columns:170px 1fr 48px;gap:10px;align-items:center;font-size:12.5px}
.bar .bl{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.bar .bt{height:12px;background:var(--line-2);border-radius:4px;overflow:hidden}
.bar .bt i{display:block;height:100%;background:var(--s-ag);border-radius:4px}
.bar .bv{text-align:right;font-variant-numeric:tabular-nums;font-weight:700;color:var(--navy)}
.cols{display:flex;align-items:flex-end;gap:6px;height:180px;padding-top:16px}
.cols .c{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:flex-end;height:100%;gap:4px;min-width:0}
.cols .c i{display:block;width:100%;max-width:38px;background:var(--s-ag);border-radius:4px 4px 0 0;min-height:2px}
.cols .c i.on{background:#1d4f86}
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
/* Preços e regras em cartões */
.view:has(.infg){max-width:2200px;padding-bottom:18px}
.view:has([data-sb]){max-width:2200px}
.infg{display:grid;grid-template-columns:minmax(0,1.25fr) minmax(380px,1fr);gap:24px;align-items:stretch}
.infcol{display:flex;flex-direction:column;gap:16px;min-height:0}
.infcol>.card:last-child{flex:1 1 auto}
.ach.inh{display:flex;align-items:center;gap:8px}.ach.inh .sp{flex:1}.ach.inh .chips{display:flex;gap:6px;flex-wrap:wrap}
.infcond,.inftabs{display:flex;flex-direction:column;min-height:0}
.infcond{flex:1 1 auto}.inftabs{flex:1 1 0!important;min-height:200px}
.infcol>.card.apoio:not(.inftabs):not(.infcond):last-child{flex:none}
.infres{padding-bottom:12px!important;border-bottom:1px solid var(--line-2)}
.inftxt{flex:1 1 auto;min-height:0;overflow:auto;padding:14px 20px 18px;font-size:13.5px;scrollbar-width:thin}
.inftxt.infoff{display:none}.infprt{display:none}
@media (max-width:1100px){.infg{grid-template-columns:1fr}.inftxt{overflow:visible}}
@media (min-width:1101px) and (max-height:820px){.infcond .cnd div>span{display:none}.infcond .cnd b{margin:0}.infcond .cnd{align-items:center}.infcol{gap:12px}}
@media print{.infg{display:block;height:auto!important}.infcol{display:block}.infcol>.card{margin-bottom:12px}.inftxt{overflow:visible}.inftxt.infoff{display:block}.infprt{display:block;font-weight:700;margin:6px 0}.inftabs .chips{display:none}}
/* Agenda · vista Dia em cartões (largura toda, duas colunas) */
.view:has(.agd){max-width:2200px;padding-bottom:18px}
.agd{display:grid;grid-template-columns:minmax(0,2fr) minmax(340px,1fr);gap:24px;align-items:stretch}
/* pesquisa da Agenda: por cima do card da agenda, alinhada à direita com ele */
.agtop{display:grid;grid-template-columns:minmax(0,2fr) minmax(340px,1fr);gap:24px;margin:0 0 12px}
/* em ecrãs largos a pesquisa fica no cabeçalho, na linha da frase por baixo do título, e termina onde termina o card da agenda */
.agtop{height:0;margin:0}
@media (min-width:1101px){.head .agsrch{position:absolute;left:var(--agsx,auto);right:var(--agsr,auto);top:var(--agsy,auto);width:var(--agsw,560px)}}
@media (max-width:1100px){.head .agsrch{width:100%;justify-self:auto}}.agtop.full{grid-template-columns:1fr}
.agsrch{position:relative;width:min(100%,560px)}
/* Agenda: título e subtítulo; por baixo a pesquisa com «Novo pedido» à direita; por baixo os separadores Dia / Mês / Lista */
.head.aghead{display:flex;flex-direction:column;align-items:stretch;gap:14px}
.aghead .agbar{display:flex;align-items:center;gap:12px}
.head.aghead .agsrch{position:relative!important;left:auto!important;right:auto!important;top:auto!important;width:auto!important;flex:1 1 auto;min-width:0}
.aghead .agsrch .in{min-height:42px;border-radius:999px;padding-left:42px}.aghead .agsrch svg{left:16px}
.aghead .agbar .btn{min-height:42px;border-radius:999px;padding:0 20px;flex:none}
.aghead .agtabs{padding-top:14px;border-top:1px solid var(--line);gap:8px}.agtop.full .agcell{display:none}.agsrch svg{position:absolute;left:12px;top:50%;transform:translateY(-50%);width:16px;height:16px;color:var(--muted);pointer-events:none}.agsrch .in{padding-left:38px;background:var(--surface)}
.agcol{display:flex;flex-direction:column;gap:16px;min-height:0;overflow-y:auto;scrollbar-width:none;padding:2px 3px 2px;margin:0 -3px}
.agcol::-webkit-scrollbar{display:none}
.agcol>.card:last-child{flex:1 1 auto}
.agdia{display:flex;flex-direction:column;min-height:0}.agdia>.tw{flex:1 1 auto;min-height:0;overflow:auto}.agdia .agt{height:100%}.agdia .agt thead tr{height:1px}
.agdn{font-weight:600;color:var(--navy);font-size:13px}.agdn .muted{font-weight:400}
.agt td{vertical-align:middle}
.agt tr.vazio td{background:repeating-linear-gradient(-45deg,transparent 0 8px,rgba(0,0,0,.015) 8px 16px)}
.agfolha{display:flex;gap:10px;align-items:center;text-decoration:none;color:var(--text);padding:10px 12px;border:1px solid var(--line-2);border-radius:8px;background:var(--surface-2)}
.agfolha .i{width:22px;height:22px;color:#c0392b;flex:none}.agfolha span{display:flex;flex-direction:column;min-width:0}.agfolha b{font-size:13px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;text-decoration:underline;text-underline-offset:3px}.agfolha small{font-size:11.5px;color:var(--muted)}
.agres{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px}
.agres>div{border-radius:8px;padding:9px 6px;text-align:center;background:var(--surface-2)}.agres b{display:block;font-size:20px;line-height:1.1;font-variant-numeric:tabular-nums}.agres span{font-size:11px;color:var(--muted)}
.agres .ag b{color:#1f4f86}.agres .ok b{color:var(--ok)}.agres .err b{color:var(--err)}.agres .warn b{color:var(--warn)}.agres .liv b{color:var(--ok)}
.agbar{display:grid;grid-template-columns:repeat(6,1fr);gap:3px}.agbar i{height:8px;border-radius:3px;background:#e4ebe6}
.agbar i.ag{background:#2a6cb0}.agbar i.ok{background:#2e9a5b}.agbar i.err{background:#d0533f}.agbar i.r{background:#e0b84a}.agbar i.t{background:#7d3a72}
.agmh{display:flex;align-items:center;gap:4px}.agmh .sp{flex:1}.agmh .ibtn{width:28px;height:28px}
.mcal{display:grid;grid-template-columns:repeat(7,1fr);gap:3px;text-align:center}
.mcal>span{font-size:10.5px;font-weight:700;color:var(--muted);padding-bottom:2px}
.mcal .agmc{position:relative;border:0;background:none;box-shadow:none;min-height:0;height:auto;width:auto;border-radius:7px;padding:6px 0 9px;font:inherit;font-size:12.5px;color:var(--text);cursor:pointer;font-variant-numeric:tabular-nums}
.mcal .agmc:hover{background:var(--surface-2)}.mcal .agmc.fo,.mcal .agmc.we{color:var(--faint)}
.mcal .agmc.td{box-shadow:inset 0 0 0 1.5px var(--teal)}.mcal .agmc.sel{background:var(--teal);color:#fff;font-weight:700}
.mcal .agmc i{position:absolute;left:50%;bottom:3px;width:5px;height:5px;margin-left:-2.5px;border-radius:50%;background:#2a6cb0}.mcal .agmc i.full{background:#d0533f}.mcal .agmc.sel i{background:#fff}
.agpv{display:flex;flex-direction:column;min-height:0}
/* Agenda · Mês: o calendário ocupa a altura da janela; fins de semana mais estreitos */
.view:has(.agl){max-width:2200px;padding-bottom:18px}
.agmes{display:flex;flex-direction:column;min-height:0;overflow:hidden}
.agmes .cal{flex:1 1 auto;min-height:0;grid-template-columns:repeat(5,minmax(0,1fr)) minmax(0,.5fr) minmax(0,.5fr);grid-template-rows:auto repeat(6,minmax(0,1fr));border-left:0}
.agmes .cal .d{min-height:0;overflow:hidden}
.agmes .cal .dh:nth-child(7n),.agmes .cal .d:nth-child(7n){border-right:0}
.agbar1{height:8px;border-radius:4px;background:#e4ebe6;overflow:hidden}.agbar1 i{display:block;height:100%;background:#2a6cb0;border-radius:4px}
.aglg{gap:6px!important;font-size:12.5px}.aglg span{display:flex;align-items:center;gap:8px}.aglg i{width:10px;height:10px;border-radius:50%;flex:none}
/* Agenda · Lista: um cartão com a largura e a altura toda; a tabela faz scroll dentro do cartão */
.agl{display:flex;flex-direction:column;min-height:0}
.aglc{flex:1 1 auto;display:flex;flex-direction:column;min-height:0;overflow:hidden}
.aglc #cqRes{flex:1 1 auto;min-height:0;display:flex;flex-direction:column}
.aglc #cqRes>.tw{flex:1 1 auto;min-height:0;overflow:auto}
.aglc #cqRes thead th{position:sticky;top:0;z-index:1}
@media (max-width:1100px){.agl{height:auto!important}}.agpv .list{flex:1 1 auto;min-height:0;overflow:auto}
@media (min-width:1101px) and (max-width:1500px){.agtop:not(.full){grid-template-columns:minmax(0,1fr) 320px;gap:18px}.agd{grid-template-columns:minmax(0,1fr) 320px;gap:18px}.agres span{font-size:10px}.agt td,.agt th{padding-left:8px;padding-right:8px}}
@media (min-width:1101px) and (max-height:820px){.mcal .agmc{padding:2px 0 6px;font-size:12px}.mcal>span{padding:0}.agres b{font-size:15px}.agres>div{padding:4px 2px}.agcol{gap:12px}.agcol .apoio .acb{padding:6px 16px 10px}.agcol .apoio .ach{padding-top:10px}}
@media (max-width:1100px){.agd,.agtop{grid-template-columns:1fr}.agcol{overflow:visible}}
@media (min-width:1101px) and (max-height:900px){.agres b{font-size:17px}.agres>div{padding:6px 4px}.mcal .agmc{padding:4px 0 7px}.apoio .acb{gap:8px}}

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
.hcal .dn .dr{display:flex;align-items:center;gap:2px;min-width:0}
.hcal .tolb{border:0;background:none;padding:1px 2px;margin:-2px -3px -2px 0;color:#98a1ad;cursor:pointer;opacity:0;border-radius:4px;line-height:0;transition:opacity .12s}
.hcal .tolb .i{width:12px;height:12px}
.hcal .dc:hover .tolb,.hcal .tolb:focus-visible{opacity:1}
.hcal .tolb:hover{color:#7d3a72;background:#f5e9f3}
@media (hover:none){.hcal .tolb{opacity:.55}}
.legend i{border:0}
.pcol.fix{position:sticky;top:88px;max-height:calc(100vh - 100px);overflow:auto;scrollbar-width:thin;padding-bottom:2px}
.pside.livre{position:static}
/* Novo pedido: página fixa, colunas com scroll próprio e barra oculta */
@media (min-width:1101px){
  .view:has(#nMain){padding-bottom:0;max-width:none!important;padding-left:clamp(28px,3.5vw,96px);padding-right:clamp(28px,3.5vw,96px)}
  html:has(#nMain){overflow:hidden}
  .pgrid:has(>#nMain){align-items:stretch}
  .pgrid>#nMain,.pgrid>#nSide,.pgrid>#nPrecos{position:static!important;max-height:none!important;align-self:stretch!important;min-height:0;overflow-y:auto;overscroll-behavior:contain;scrollbar-width:none;padding:2px 3px 16px;margin:0 -3px}
  .pgrid>#nMain::-webkit-scrollbar,.pgrid>#nSide::-webkit-scrollbar,.pgrid>#nPrecos::-webkit-scrollbar{display:none}
  /* condições do serviço: o card ocupa a altura disponível e só o texto faz scroll (título sempre visível) */
  #nSide .ccond{flex:1 1 auto;min-height:220px;display:flex;flex-direction:column}
  #nSide .ccond>.cb{flex:1 1 auto;min-height:0;overflow-y:auto;scrollbar-width:none;overscroll-behavior:contain}
  #nSide .ccond>.cb::-webkit-scrollbar{display:none}
}
/* Novo pedido · passo 1 (dia e horário): calendário + coluna de apoio em cartões; os horários ocupados continuam visíveis (riscados e bloqueados) para manter a ordem 08h-13h */
.pgrid.pcards>#nPrecos{display:none!important}
.pgrid.p1 .hcal .hs button:disabled:not(.mine):not(.cur){text-decoration:line-through;text-decoration-thickness:1.5px;opacity:.85}
.pgrid.p1 .hcal .dc{min-height:72px;padding:7px}
.pgrid.p1 .hcal{grid-template-rows:auto;grid-auto-rows:1fr}
/* reservas e campanha lado a lado, por baixo do calendário */
.nrow{display:grid;grid-template-columns:minmax(0,1fr);gap:16px;min-height:0}
.nrow.c2{grid-template-columns:minmax(280px,1fr) minmax(0,1.7fr)}
.nrow.c2:has(>.camp.vazio){grid-template-columns:minmax(0,1.7fr) minmax(260px,1fr)}
.nrow>.card{min-height:0}
.pgrid.p1 .hcal .hs{gap:5px}.pgrid.p1 .hcal .hs button{padding:5px 0}

.apoio .ach{padding:16px 20px 4px;font-size:15px;font-weight:700;color:var(--navy)}
.apoio .acb{padding:10px 20px 18px;display:flex;flex-direction:column;gap:10px}
.cnd{display:flex;gap:12px;align-items:center;padding:9px 14px;border-radius:10px;font-size:12.5px;line-height:1.45;font-weight:500}
.cnd b{display:block;font-size:13px;margin-bottom:2px}
.cnd .cic{flex:none;width:24px;height:24px;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff}.cnd .cic .i{width:14px;height:14px}
.cnd.warn{background:#fdf5e7;color:#5c4100}.cnd.warn .cic{background:#e8a33a}.cnd.warn b{color:#5c3b00}
.cnd.info{background:#edf5f8;color:#2e4f5e}.cnd.info .cic{background:var(--teal)}.cnd.info b{color:#173f52}
.cnd.neu{background:var(--surface-2);color:var(--muted)}.cnd.neu .cic{background:#8592a3}.cnd.neu b{color:var(--navy)}
.alink{display:inline-flex;align-items:center;gap:4px;align-self:flex-start;border:0;background:none;padding:0;font:inherit;font-size:12.5px;font-weight:600;color:var(--teal);cursor:pointer;text-decoration:none}.alink .i{width:13px;height:13px}.alink:hover{text-decoration:underline}
.prq{width:100%;border-collapse:collapse;font-size:13px;font-variant-numeric:tabular-nums}
.prq th{font-size:10.5px;text-transform:uppercase;letter-spacing:.06em;color:var(--muted);font-weight:700;text-align:right;padding:0 0 6px}.prq th:first-child,.prq td:first-child{text-align:left}
.prq td{padding:5px 0;text-align:right;font-weight:600;color:var(--navy)}.prq td:first-child{font-weight:400;color:var(--ink,#25303c)}
.prq tbody tr+tr td{border-top:1px solid var(--line-2)}
.rl{gap:0!important;padding-top:4px!important}
.rli{display:flex;align-items:center;gap:10px;border:0;background:none;padding:8px 0;font:inherit;font-size:13.5px;color:var(--teal);cursor:pointer;text-align:left;text-decoration:none}.rli:hover{color:var(--navy)}
.otn{margin-top:5px;font-size:12px;color:var(--muted);white-space:nowrap}.otn b{color:var(--navy)}
.rli .pl{font-weight:700;width:12px;text-align:center}.rli .i{width:13px;height:13px}
.apoiotxt{font-size:13.5px;max-height:70vh;overflow:auto}
/* Novo pedido · cartões «Reservas ativas» e «Campanha de recolha» (independentes, por baixo do calendário) */
.ncard{padding:14px 18px 16px;display:flex;flex-direction:column;min-height:0}
.npt .sp{flex:1}
.npt{display:flex;align-items:center;gap:6px;font-weight:700;font-size:14px;color:var(--navy);margin-bottom:8px;min-height:28px;flex:none}
.npv{color:var(--muted);font-size:13px}
.npl{display:flex;flex-direction:column;gap:6px;min-height:0;overflow:auto;scrollbar-width:thin}
.nprp{font-size:12.5px;color:var(--text);font-weight:600;margin-top:1px}.nprp a{color:var(--muted);font-weight:400;text-decoration:none}.nprp a:hover{color:var(--teal);text-decoration:underline}
.npr{display:flex;flex-wrap:wrap;align-items:center;gap:6px 8px;justify-content:space-between;background:var(--surface-2);border-radius:8px;padding:7px 10px;font-size:12.5px}.npb{display:flex;gap:4px;align-items:center;margin-left:auto}.npr>div:first-child{flex:1 1 200px}.npr .muted,.nprp a{white-space:nowrap}
.camptabs{display:flex;gap:4px;overflow-x:auto;scrollbar-width:none;min-width:0;margin-left:8px}.camptabs .chipb{font-size:11px;padding:2px 8px;white-space:nowrap;max-width:160px;overflow:hidden;text-overflow:ellipsis}
.ncard.camp .campb{flex:1 1 auto;min-height:0;display:grid;grid-template-columns:auto minmax(0,1fr);gap:16px}
.campimg{border:1px solid var(--line);border-radius:6px;padding:0;background:#fff;cursor:zoom-in;overflow:hidden;display:flex;align-items:center;justify-content:center;line-height:0;align-self:start}
.campimg img{display:block;height:var(--camp-img,150px);width:auto;max-width:calc(var(--camp-img,150px) * .8);object-fit:contain}
.camppdf{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:6px;width:90px;height:120px;font-size:12px;color:var(--muted);line-height:1.2}.camppdf .i{width:24px;height:24px}
.campinfo{display:flex;flex-direction:column;min-height:0}
.campnome{font-weight:700;color:var(--navy);font-size:13.5px;line-height:1.3}
.camplist{display:flex;flex-direction:column;gap:5px;flex:1 1 auto;min-height:0;max-height:var(--camp-list,none);overflow:auto;scrollbar-width:thin;padding-right:2px}
.camplist .cd{display:grid;grid-template-columns:76px minmax(0,1fr);gap:8px;padding:6px 9px;border-radius:7px;border:1px solid var(--line-2)}
.camplist .cd.next{background:#fdf6e8;border-color:#e8c27a}
.camplist .cdt{font-weight:700;font-size:12px;color:var(--navy);white-space:nowrap}
.camplist .cf{display:flex;justify-content:space-between;gap:8px;font-size:12px;line-height:1.5}.camplist .cf a{color:var(--muted);white-space:nowrap;font-variant-numeric:tabular-nums;text-decoration:none}.camplist .cf a:hover{color:var(--teal);text-decoration:underline}
/* os cartões ocupam a altura da página: o último de cada coluna estica até ao fundo */
@media (min-width:1101px){
  .pgrid.pcards>#nMain>.card:last-child,.pgrid.pcards>#nSide>.card:last-child{flex:1 1 auto}
  .pgrid.p1>#nMain>.nrow{flex:1 1 auto;min-height:150px}
  .pgrid.p1>#nMain>.card:first-of-type{flex:none}
  /* coluna da direita: os três cartões repartem a altura toda (sem espaço vazio por baixo) */
  .pgrid.p1.pcards>#nSide>.card{flex:1 1 auto;display:flex;flex-direction:column;min-height:0}
  .pgrid.p1.pcards>#nSide>.card>.acb{flex:1 1 auto}
}
/* ecrãs altos: calendário um pouco maior (dias e horários mais altos) */
@media (min-width:1101px) and (min-height:1200px){
  .pgrid.p1 .hcal .dc{min-height:92px;padding:8px;gap:7px}
  .pgrid.p1 .hcal .hs{gap:6px}.pgrid.p1 .hcal .hs button{padding:8px 0;font-size:12px}
  /* coluna da direita com letra e espaçamentos maiores, para preencher a altura sem grandes vazios */
  .pgrid.pcards .apoio .ach{padding:20px 24px 6px;font-size:16.5px}.pgrid.pcards .apoio .acb{padding:12px 24px 20px;gap:12px}
  .pgrid.pcards .cnd{padding:13px 16px;font-size:14px;gap:14px}.pgrid.pcards .cnd .cic{width:28px;height:28px}.pgrid.pcards .cnd .cic .i{width:15px;height:15px}
  .pgrid.pcards .prq{font-size:14.5px}.pgrid.pcards .prq th{font-size:11.5px;padding-bottom:8px}.pgrid.pcards .prq td{padding:9px 0}
  .pgrid.pcards .rli{padding:11px 0;font-size:15px}.pgrid.pcards .alink{font-size:13.5px}
}
.camplb{display:flex;justify-content:center;background:var(--surface-2);border-radius:8px}.camplb img{max-width:100%;max-height:72vh;object-fit:contain}.camplb iframe{width:100%;height:72vh;border:0}
.campedt td{padding:4px 6px}.campedt .in{min-width:0}
@media (min-width:1101px){
  .pgrid.pcards{grid-template-columns:minmax(0,2fr) minmax(360px,1fr)!important;gap:24px}
  .pgrid.pcards>#nSide{display:flex;flex-direction:column;gap:16px}
}
/* ecrãs mais baixos: o mesmo layout, mais compacto, para caber sem scroll */
@media (min-width:1101px) and (max-height:1040px){
  .pgrid.p1 .hcal .dc{min-height:0;padding:6px;gap:4px}.pgrid.p1 .hcal .hs{gap:4px}.pgrid.p1 .hcal .hs button{padding:3px 0}
  .pgrid.p1 .card>.ch{padding-top:10px;padding-bottom:10px}
  .ncard{padding:10px 16px 12px}.npt{margin-bottom:6px}.pgrid.p1 #nCamp{--camp-img:118px}
  .apoio .ach{padding:12px 18px 2px;font-size:14.5px}.apoio .acb{padding:8px 18px 14px;gap:8px}.cnd{padding:9px 12px}
  .prq td{padding:3px 0}.rli{padding:5px 0}.pgrid.pcards>#nSide{gap:12px}
}
@media (min-width:1101px) and (max-height:820px){
  .cnd{padding:5px 10px;font-size:11.5px;line-height:1.35;gap:8px;border-radius:8px}.cnd .cic{width:18px;height:18px}.cnd .cic .i{width:11px;height:11px}.prq td{padding:2px 0}.apoio .ach{font-size:13.5px}.acb.rl{display:grid!important;grid-template-columns:1fr 1fr;column-gap:12px}.rli{font-size:12px;gap:6px;align-items:flex-start;padding:2px 0!important}.pgrid.pcards .apoio .ach{padding:8px 16px 0}.pgrid.pcards .apoio .acb{gap:4px;padding:6px 16px 8px}.pgrid.pcards .alink{font-size:12px}
  .pgrid.p1>#nMain{gap:10px}.pgrid.p1 .hcal .dc{padding:5px}.pgrid.p1 #nCamp{--camp-img:78px}.campinfo .hint{display:none}
  .pgrid.p1 .legend{display:none}
  .pgrid.p1 .hcal .hs{grid-template-columns:repeat(6,minmax(0,1fr));gap:2px}.pgrid.p1 .hcal .hs button{font-size:10px;padding:3px 0}
  .pgrid.p1 .card>.ch{padding-top:8px;padding-bottom:8px}.ncard{padding:8px 14px 10px}.npt{margin-bottom:4px;min-height:24px}
  .pgrid.p1 .hcal{gap:5px}.apoio .acb{padding:6px 16px 10px;gap:6px}.apoio .ach{padding-top:10px}.rli{padding:3px 0}.pgrid.pcards>#nSide{gap:10px}
}
/* Novo pedido em ecrãs largos: terceira coluna com os preços, fixa */
.pprecos{display:none}
@media (min-width:1400px){
  .view:has(#nPrecos){max-width:2200px}
  .pgrid:has(>#nPrecos){grid-template-columns:minmax(520px,1.3fr) minmax(360px,1fr) minmax(330px,400px)}
  .pprecos{display:flex;flex-direction:column;gap:14px;position:sticky;top:88px;align-self:start;max-height:calc(100vh - 150px);overflow-y:auto;scrollbar-width:none;overscroll-behavior:contain}
  .pprecos::-webkit-scrollbar{display:none}
  #nSide .cprecos{display:none}
}
.nhead{position:sticky;top:56px;z-index:15;background:var(--bg);margin:-22px -28px 0;padding:12px 28px 10px}
/* card com o dia e o horário escolhidos: fica fixo por baixo do título enquanto se preenche o pedido */
#nMain>.selbar{position:sticky;top:0;z-index:14;box-shadow:0 -12px 0 var(--bg),0 4px 10px -6px rgba(15,30,60,.18)}
@media (max-width:860px){#nMain>.selbar{position:static;box-shadow:none}}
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
.top .btn#btnNotas{position:relative;width:38px;height:38px;padding:0;justify-content:center;border-radius:50%}.top .btn#btnNotas .i{width:20px;height:20px;margin:0}.top .btn#btnNotas .cnt{position:absolute;top:-3px;right:-5px;padding:0 5px;line-height:16px;font-size:10.5px}
@media (max-width:1100px){.tbrand{display:none}}
/* ---------- Tema ATEND.connect (a aplicação abre dentro da plataforma) ---------- */
:root{--navy:#142952;--navy-2:#1d3a6b;--navy-3:#2a4f86;--teal:#142952;--teal-2:#1f3d72;--teal-soft:#e9eef6;--teal-line:#c5d1e4;
  --bg:#edf0f4;--surface-2:#f6f7f9;--line:#dde3eb;--line-2:#eceff3;--text:#141d2e;--muted:#6c7993;--faint:#8b95a8;
  --accent:#b3197f;--accent-soft:#f8e8f2;--badge:#f20d0d}
h1.h{color:var(--accent)}
.card>.ch{color:var(--text)}
.top{background:repeating-linear-gradient(120deg,rgba(255,255,255,.035) 0 1.5px,transparent 1.5px 13px),linear-gradient(100deg,#15233f 0%,#173c6f 55%,#255e9c 100%);border-bottom:2px solid var(--accent);box-shadow:0 2px 8px rgba(20,41,82,.18)}
.tbrand{background:transparent}
.tbrand::after{display:none}
.tbrand::before{opacity:.12}
.tabs button{color:#d6deea}
.tabs button:hover{color:#fff;background:rgba(255,255,255,.08)}
.tabs button.on{color:#fff;background:rgba(255,255,255,.12);border-bottom-color:var(--accent)}
.tabs button.on svg.i{color:#fff}
.top .btn.ghost:hover,.top .ibtn:hover{background:rgba(255,255,255,.1)}
.top .userchip .av{background:#fff;color:var(--navy)}
.top .userchip .nm small{color:#b9c8dc}
.tcfg.on{background:rgba(255,255,255,.16);color:#fff}
.cnt,.tabs button .n{background:var(--badge)}
.btn.pri{background:var(--navy);border-color:var(--navy)}
.btn.pri:hover{background:var(--teal-2);border-color:var(--teal-2)}
.btn:hover{border-color:var(--teal-line)}
a{color:#1d497f}
/* marca no cabeçalho (como a plataforma) */
.top .tbrand{gap:12px;padding:0 26px 0 30px;background:linear-gradient(rgba(255,255,255,.16),rgba(255,255,255,.16)) right center/1px 30px no-repeat;font-size:19px;font-weight:700;letter-spacing:0}
.tbrand::before{display:none}
.tbrand::after{display:block;content:"";position:absolute;left:0;top:0;bottom:0;width:46px;right:auto;background:linear-gradient(118deg,rgba(209,42,147,.85) 0%,rgba(179,25,127,.45) 22%,rgba(179,25,127,.12) 40%,transparent 52%);opacity:1}
.tlogo{width:36px;height:36px;flex:none;fill:none;stroke-linecap:round;stroke-linejoin:round}
.tlogo .lt{stroke:#fff;stroke-width:2.3}
.tlogo .la{stroke:#d12a93;stroke-width:2.6}
.tnome{white-space:nowrap}
/* menu do utilizador */
.top .userchip{position:relative}
.top .userchip .chev{width:14px;height:14px;color:#b9c8dc;margin-left:2px}
.umenu{position:fixed;z-index:95;min-width:250px;background:var(--surface);border:1px solid var(--line);border-radius:10px;box-shadow:0 14px 40px rgba(10,20,40,.22);padding:6px;color:var(--text);animation:fi .12s}
.umenu .uh{display:flex;align-items:center;gap:10px;padding:10px 10px 12px;border-bottom:1px solid var(--line-2);margin-bottom:6px}
.umenu .uh .av{width:36px;height:36px;border-radius:50%;background:var(--navy);color:#fff;display:grid;place-items:center;font-weight:700;font-size:13px;flex:none}
.umenu .uh b{display:block;font-size:13.5px}.umenu .uh small{color:var(--muted);font-size:12px}
.umenu .ul{font-size:10.5px;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);padding:6px 10px 4px;font-weight:700}
.umenu .seg{display:grid;grid-template-columns:1fr 1fr;gap:4px;background:var(--surface-2);border:1px solid var(--line-2);border-radius:8px;padding:3px;margin:0 6px 8px}
.umenu .seg button{display:flex;align-items:center;justify-content:center;gap:6px;border:0;background:none;border-radius:6px;padding:6px 8px;font-size:12.5px;cursor:pointer;color:var(--muted)}
.umenu .seg button.on{background:var(--surface);color:var(--text);font-weight:700;box-shadow:0 1px 3px rgba(0,0,0,.12)}
.umenu .seg svg.i{width:15px;height:15px}
.umenu .ui{display:flex;align-items:center;gap:10px;width:100%;border:0;background:none;padding:9px 10px;border-radius:6px;cursor:pointer;font-size:13px;text-align:left;color:var(--text)}
.umenu .ui:hover{background:var(--grey-soft)}
.umenu .ui.dan{color:var(--err)}.umenu .ui.dan:hover{background:var(--err-soft)}
.umenu hr{border:0;border-top:1px solid var(--line-2);margin:6px 0}
/* tema escuro */
html[data-tema="escuro"]{color-scheme:dark;
  --navy:#cfdcef;--navy-2:#24385a;--navy-3:#2d4570;--teal:#4d82cc;--teal-2:#6094da;--teal-soft:#1c2f4d;--teal-line:#36507a;
  --bg:#0e1626;--surface:#162236;--surface-2:#1b2a41;--line:#2a3b56;--line-2:#22324b;--text:#e3e9f2;--muted:#9aa9c0;--faint:#74849d;
  --ok:#5cc489;--ok-soft:#173527;--warn:#f0a947;--warn-soft:#3a2a12;--amber:#e3c65a;--amber-soft:#363016;--err:#f08077;--err-soft:#3d1c1c;
  --violet:#ab9de8;--violet-soft:#2a2645;--grey-soft:#24324a;--accent:#ec6dbd;--accent-soft:#3a1d32;
  --shadow:0 1px 2px rgba(0,0,0,.3),0 2px 10px rgba(0,0,0,.25)}
html[data-tema="escuro"] .btn.pri,html[data-tema="escuro"] .btn.navy,html[data-tema="escuro"] .chipb.on,html[data-tema="escuro"] .toast{background:#2f5fa3;border-color:#2f5fa3;color:#fff}
html[data-tema="escuro"] .btn.pri:hover,html[data-tema="escuro"] .btn.navy:hover{background:#3a6fba}
html[data-tema="escuro"] .umenu .uh .av{background:#2f5fa3}
html[data-tema="escuro"] .rtb:hover,html[data-tema="escuro"] .rtsel,html[data-tema="escuro"] .rtedit,html[data-tema="escuro"] .hcal .hs button.cur{background:var(--surface)}
html[data-tema="escuro"] a{color:#8db8ef}
html[data-tema="escuro"] .ov{background:rgba(0,0,0,.6)}
html[data-tema="escuro"]{--ink:#d5deea}
html[data-tema="escuro"] .top .userchip .av{color:#142952}
html[data-tema="escuro"] .tag.aud,html[data-tema="escuro"] .cal .ev,html[data-tema="escuro"] .b-ag{background:#1f3352;color:#a9c8f0}
html[data-tema="escuro"] .tag.reu,html[data-tema="escuro"] .cal .ev.reu,html[data-tema="escuro"] .b-tol{background:#3a2238;color:#e6b0da}
html[data-tema="escuro"] .tag.on,html[data-tema="escuro"] .b-livre{background:#173527;color:#86d6a6}
html[data-tema="escuro"] table.t tr.cl:hover td,html[data-tema="escuro"] .list .it:hover,html[data-tema="escuro"] .cal .d.clk:hover{background:#1f2e47}
html[data-tema="escuro"] .alr{background:#2d2414;border-color:#5a4520}
html[data-tema="escuro"] .agbar i,html[data-tema="escuro"] .agbar1{background:#2a3b56}
html[data-tema="escuro"] .cal .slt i{background:#24503a}html[data-tema="escuro"] .cal .slt i.x{background:#2a3b56}html[data-tema="escuro"] .cal .slt i.o{background:#5b8fd6}
html[data-tema="escuro"] .hcal .hs button{background:#173527;border-color:#2f6b49;color:#8ee0b0}
html[data-tema="escuro"] .hcal .hs button:disabled{background:#1b2638;border-color:#22324b;color:#55657e}
html[data-tema="escuro"] .hcal .hs button.exc{background:#3a2a12;border-color:#8a6a2a;color:#f0c27a}
html[data-tema="escuro"] .hcal .tolb:hover{background:#3a2238;color:#e6b0da}
html[data-tema="escuro"] .cnd.warn{background:#3a2a12;color:#f1d7a6}html[data-tema="escuro"] .cnd.warn b{color:#ffe2ad}
html[data-tema="escuro"] .cnd.info{background:#1c2f4d;color:#c4d6ee}html[data-tema="escuro"] .cnd.info b{color:#dde8f7}
html[data-tema="escuro"] .cnd.neu .cic{background:#5d6b80}
html[data-tema="escuro"] .camplist .cd.next{background:#3a2a12;border-color:#8a6a2a}
html[data-tema="escuro"] .agres .ag b{color:#7fb0ef}
a.btn{text-decoration:none}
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
/* todas as páginas (ecrã de computador): a mesma margem lateral do Novo pedido — proporcional ao ecrã, entre 28 e 96 px */
@media (min-width:1101px){
  .view{--px:clamp(28px,3.5vw,96px);max-width:none!important;padding-left:var(--px)!important;padding-right:var(--px)!important}
  .nhead,.view>.head,.view>.phead,.view>.fixo{margin-left:calc(-1 * var(--px));margin-right:calc(-1 * var(--px));padding-left:var(--px);padding-right:var(--px)}
}
</style>
</head>
<body>
<form id="logoutForm" method="post" action="/logout" hidden><input type="hidden" name="_token" value=""></form>
<div class="app">
  <div class="main">
    <header class="top">
      <div class="tbrand" id="tBrand" title=""><svg class="tlogo" viewBox="0 0 40 40" aria-hidden="true"><path class="lt" d="M5 10h17v13H5zM22 15h6l5 5v3H22"/><circle class="lt" cx="10.5" cy="25.5" r="2.6"/><circle class="lt" cx="27.5" cy="25.5" r="2.6"/><path class="la" d="M6 32c8 5 20 5 28 0"/></svg><span class="tnome">Remoções a Pedido</span></div>
      <nav class="tabs" id="nav"></nav>
      <div class="sp"></div>
      <button class="syncchip" id="syncChip"></button>
      <button class="btn ghost" id="btnNotas" title="Notificações / Alertas" aria-label="Notificações / Alertas"><svg class="i"><use href="#i-bell"/></svg><span class="cnt hide" id="notasDot"></span></button>
      <button class="ibtn tcfg" id="btnCfg" title="Dados e configuração"><svg class="i"><use href="#i-gear"/></svg></button>
      <div class="userchip" id="userChip" title="Mudar de utilizador"></div>
    </header>
    <div class="maintbar" id="maintBar" hidden></div>
    <main class="view" id="view"></main>
  </div>
</div>

<div class="drawer" id="notasDrawer" aria-hidden="true">
  <div class="mh"><svg class="i"><use href="#i-bell"/></svg>&nbsp; Notificações / Alertas<span class="sp"></span><button class="ibtn" id="notasClose" aria-label="Fechar"><svg class="i"><use href="#i-x"/></svg></button></div>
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
  <symbol id="i-bell" viewBox="0 0 24 24"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></symbol>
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
  <symbol id="i-sun" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></symbol>
  <symbol id="i-moon" viewBox="0 0 24 24"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></symbol>
  <symbol id="i-logout" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></symbol>
  <symbol id="i-chevd" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></symbol>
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
/* logótipo Funchal Ambiente partilhado pelas exportações PDF */
const LOGO_JPG = window.CIGMA_PDF_LOGO;
const LOGO_RP = window.CIGMA_PDF_LOGO_RP || null; /* logótipo «CMF Remoções a Pedido» (negativo) para a faixa da folha de serviço */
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
/* validade de uma reserva («Reservar horário»): até às 22h00 do dia em que é feita */
const RESERVA_ATE = 22;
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
  /* envio de SMS (em todas as situações): desativado até os administradores o ativarem em Dados e configuração › Integrações */
  smsAtivo: false,
  residuosRever: [],
  canais: ['Telefone', 'Presencial', 'Email', 'Funchal Alerta'],
  residuos: ['Sofá', 'Sofá-cama', 'Cadeirão / poltrona', 'Cadeira', 'Mesa', 'Mesa de cabeceira', 'Colchão de casal', 'Colchão de solteiro', 'Estrado / base de cama', 'Cama (estrutura)', 'Berço', 'Roupeiro', 'Cómoda', 'Armário', 'Estante', 'Móvel de TV', 'Secretária', 'Frigorífico', 'Arca congeladora', 'Máquina de lavar roupa', 'Máquina de lavar loiça', 'Máquina de secar roupa', 'Fogão', 'Forno', 'Micro-ondas', 'Esquentador', 'Termoacumulador', 'Televisor', 'Computador / monitor', 'Ar condicionado', 'Bicicleta', 'Carrinho de bebé', 'Tapete', 'Porta', 'Madeiras / paletes (máx. 1,1 m³)'],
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
/* número do pedido (identificador, ano/sequência) e código Funchal Alerta (opcional).
   «codigo» continua a indicar o tipo de marcação (A agendar, Reserva, TOLERÂNCIA); num pedido é o código FA ou, sem ele, o número. */
function numeroPedido(r) { return r && r.numero ? String(r.numero) : ''; }
function codigoFA(r) {
  if (!r) return '';
  if (r.codigoFA !== undefined && r.codigoFA !== null) return String(r.codigoFA);
  const c = String(r.codigo || '').trim();
  return !c || ['A agendar', 'Reserva', 'Pedido', '0'].includes(c) || norm(c) === 'tolerancia' || /^\d{4}\/\d{4,}$/.test(c) ? '' : c;
}
function refPedido(r) { return numeroPedido(r) || codigoFA(r); }
/* o que se mostra na coluna do número: vazio nas reservas, TOLERÂNCIA nas tolerâncias */
function refVisivel(r) {
  const c = String(r?.codigo || '');
  if (c === 'A agendar' || c === 'Reserva') return '';
  return estadoDe(r) === 'Tolerância' ? c : refPedido(r) || c;
}
function faHint(r) { const fa = codigoFA(r); return fa && numeroPedido(r) ? `<div class="hint" style="margin:0" title="Código Funchal Alerta">${esc(fa)}</div>` : ''; }
const t0 = r => r._t0 || 0;
function expiraEm(r) {
  const cod = r.codigo;
  if (cod === 'A agendar') return r.ate || (r._t0 || r._m || 0) + HOLD_MIN * 60e3;
  if (cod === 'Reserva') { if (r.ate) return r.ate; const d = toDate(r.dataRegisto) || new Date(r._m || 0); const f = new Date(d); f.setHours(RESERVA_ATE, 0, 0, 0); return f.getTime(); }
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

/* aviso aos administradores: alterações à base de dados por aplicar no servidor (php artisan migrate) */
const MIGRACOES_NOMES = {add_reception_channel: 'Canal de receção do pedido', add_work_order_number: 'N.º da Ordem de Trabalho (Agenda)', add_request_number: 'Nº do pedido'};
function migracaoNome(m) { const k = Object.keys(MIGRACOES_NOMES).find(x => m.includes(x)); return k ? MIGRACOES_NOMES[k] : m.replace(/^\d{4}_\d{2}_\d{2}_\d{6}_/, '').replace(/_/g, ' '); }
function renderMaint() {
  const box = $('#maintBar'); if (!box) return;
  const pend = (Session.user && Session.user.isAdministrator && window.CIGMA_MAINT && window.CIGMA_MAINT.migracoesPendentes) || [];
  let fechado = ''; try { fechado = sessionStorage.getItem('remocoes.maint') || ''; } catch (e) { /* sem armazenamento */ }
  /* só na página das configurações */
  if (!pend.length || UI.view !== 'dados' || fechado === pend.join('|')) { box.hidden = true; box.innerHTML = ''; return; }
  const cmd = 'docker exec int_remocao_pedido php artisan migrate --force', cmd2 = 'docker exec int_remocao_pedido php artisan optimize:clear';
  box.hidden = false;
  box.innerHTML = `<div class="al warn" role="alert">${ic('alert')}<div><b>Há ${pend.length} alteraç${pend.length > 1 ? 'ões' : 'ão'} à base de dados por aplicar no servidor.</b> Enquanto não ${pend.length > 1 ? 'forem aplicadas' : 'for aplicada'}, estes dados não são gravados:
    <ul>${pend.map(m => `<li>${esc(migracaoNome(m))}</li>`).join('')}</ul>
    <div style="margin-top:6px">Peça à DSI para correr no servidor:</div><code>${cmd}</code><code>${cmd2}</code>
    <div class="hint" style="margin:6px 0 0">Este aviso só aparece aos administradores, nas configurações, e desaparece depois de as alterações serem aplicadas.</div></div>
    <button class="btn sm" data-mcopy title="Copiar os comandos">${ic('copy')}Copiar comandos</button><button class="ibtn" data-mx title="Esconder até ao fim da sessão" aria-label="Esconder">${ic('x')}</button></div>`;
  $('[data-mcopy]', box).onclick = async () => { try { await navigator.clipboard.writeText(cmd + '\n' + cmd2); toast('Comandos copiados.'); } catch (e) { toast('Não foi possível copiar. Selecione o texto dos comandos.', 'warn'); } };
  $('[data-mx]', box).onclick = () => { try { sessionStorage.setItem('remocoes.maint', pend.join('|')); } catch (e) { /* sem armazenamento */ } renderMaint(); };
}
function renderNav() {
  renderMaint();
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
  if (window.CIGMA_STATIC) return window.CigmaStandalone.pageUrl(view, params);
  const path = view === 'reg' ? window.CIGMA_ROUTES.reg.replace('__KEY__', encodeURIComponent(params.id)) : window.CIGMA_ROUTES[view];
  if (!path) throw new Error('Página desconhecida.');
  const url = new URL(path, location.href);
  const allowed = view === 'novo' ? ['dia', 'horario', 'mes'] : view === 'agenda' ? ['modo', 'data', 'mes', 'q', 'estado', 'periodo', 'page'] : view === 'estatisticas' ? ['ano', 'mes', 'base'] : view === 'pedidos' ? ['q', 'estado', 'notificacao', 'canal', 'desde', 'ate', 'page'] : view === 'dados' ? ['secao', 'modelo'] : [];
  /* campanhas: sem parâmetros */
  for (const key of allowed) if (params[key] !== undefined && params[key] !== null && params[key] !== '') url.searchParams.set(key, params[key]);
  if (view === 'reg') url.searchParams.set('voltar', UI.view === 'reg' ? window.CIGMA_PAGE.returnUrl : location.pathname + location.search);
  return url.pathname + url.search;
}
function syncPageUrl() {
  let params = {};
  if (UI.view === 'agenda') params = {modo: AG.modo, ...(AG.modo === 'mes' ? {mes: `${AG.y}-${pad(AG.m + 1)}`} : {data: AG.data}), ...(AG.modo === 'lista' ? {q: CQ.q, estado: CQ.estado, periodo: CQ.periodo, page: CQ.page} : {})};
  if (UI.view === 'dados') params = {secao: window.CIGMA_PAGE.params.secao || 'base-dados', ...(window.CIGMA_PAGE.params.secao === 'modelos' ? {modelo: window.CIGMA_PAGE.params.modelo || 'email'} : {})};
  if (UI.view === 'estatisticas') params = {ano: ST.ano, mes: ST.mes, base: ST.base === 'registo' ? 'registo' : ''};
  if (UI.view === 'novo') params = {mes: N.mes};
  if (UI.view !== 'reg') history.replaceState(null, '', pageUrl(UI.view, params));
}

function render() {
  renderNav();
  (VIEWS[UI.view] || VIEWS.novo)();
  ajustarCabecalho();
}
/* cabeçalho de cada página fixo por baixo da barra de topo; os painéis fixos ficam logo abaixo */
/* centra a pesquisa da Agenda na linha da frase por baixo do título */
function alinharPesquisaAgenda() {
  if ($('.head.aghead')) return; /* cabeçalho da Agenda em linhas: título, pesquisa + Novo pedido, separadores */
  const head = $('.head'), cell = $('.agtop .agcell'), sub = $('.head .sub'), box = $('.head .agsrch'); if (!head || !cell || !sub || !box) return;
  const h = head.getBoundingClientRect(), c = cell.getBoundingClientRect(), s = sub.getBoundingClientRect();
  /* Dia e Mês: termina onde termina o card da agenda; Lista (largura total): termina antes dos botões */
  const botoes = $('.head > .row'), limite = $('.agtop.full') && botoes ? botoes.getBoundingClientRect().left - 16 : c.right;
  box.style.setProperty('--agsr', Math.round(h.right - limite) + 'px');
  /* até 560px, sem tocar na frase por baixo do título */
  box.style.setProperty('--agsw', Math.max(260, Math.min(560, Math.round(limite - s.right - 32))) + 'px');
  if (!alinharPesquisaAgenda.ro && window.ResizeObserver) { alinharPesquisaAgenda.ro = new ResizeObserver(() => requestAnimationFrame(alinharPesquisaAgenda)); }
  if (alinharPesquisaAgenda.ro && alinharPesquisaAgenda.obs !== cell) { alinharPesquisaAgenda.ro.disconnect(); alinharPesquisaAgenda.ro.observe(cell); alinharPesquisaAgenda.ro.observe(head); alinharPesquisaAgenda.obs = cell; }
  box.style.setProperty('--agsy', Math.round(s.top + s.height / 2 - h.top - box.offsetHeight / 2) + 'px');
}
window.addEventListener('resize', () => { if (UI.view === 'agenda') alinharPesquisaAgenda(); });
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
    ? `<div class="av">${esc((nomeCurto(u.nome) || u.utilizador || '?').split(/\s+/).map(s => s[0]).slice(0, 2).join('').toUpperCase())}</div><div class="nm">${esc(nomeCurto(u.nome) || u.utilizador)}<small>${esc(u.utilizador)}</small></div><svg class="i chev"><use href="#i-chevd"/></svg>`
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
  return `<tr class="cl" data-reg="${o.id}"><td class="h">${h}</td><td class="num"><b>${esc(refVisivel(o))}</b>${faHint(o)}</td><td class="wrap" title="${esc(o.nome)}">${esc(o.nome || (o.codigo === 'A agendar' ? 'Em agendamento por ' + utilizadorNome(o.utilizador) : o.codigo === 'Reserva' ? (o.reservaNome ? 'Reservado: ' + o.reservaNome + (o.reservaContacto ? ' · ' + o.reservaContacto : '') : 'Reservado por ' + utilizadorNome(o.utilizador)) : ''))}</td>
    <td class="wrap" title="${esc([o.morada, o.freguesia].filter(Boolean).join(' - '))}">${esc([o.morada, o.freguesia].filter(Boolean).join(' - '))}</td>${obj ? `<td class="wrap mut" title="${esc(o.objetos)}">${esc(o.objetos)}</td>` : ''}<td>${badge(e)}${exp}${dup ? ' <span class="tag off" title="Existe mais do que um registo neste horário">duplicado</span>' : ''}</td></tr>`;
}
function tabelaDia(s, obj = true) {
  return `<div class="tw"><table class="t agt"><thead><tr><th>Horário</th><th>N.º pedido</th><th>Nome</th><th>Morada</th>${obj ? '<th>Objetos</th>' : ''}<th>Estado</th></tr></thead><tbody>${HORARIOS.map(h => linhaAgenda(s, h, {obj})).join('')}</tbody></table></div>`;
}
function bindRegs(root = document) { $$('[data-reg]', root).forEach(el => el.onclick = e => { if (e.target.closest('button')) return; go('reg', {id: el.dataset.reg}); }); }
function faltam(ms) {
  const s = Math.max(0, Math.round((ms - Date.now()) / 1000));
  if (s <= 0) return 'expirada';
  const m = Math.floor(s / 60);
  if (m >= 60) { const d = new Date(ms); return `válida até às ${String(d.getHours()).padStart(2, '0')}:${String(d.getMinutes()).padStart(2, '0')}`; }
  return m >= 1 ? `expira em ${m} min` : `expira em ${s} s`;
}
function tickExp() { $$('[data-exp]').forEach(el => { const ms = +el.dataset.exp; el.textContent = faltam(ms); el.title = 'Até às ' + new Date(ms).toLocaleTimeString('pt-PT'); }); }
function proximosDias(n, de = addDias(hoje(), 1)) { const l = []; let d = de; for (let i = 0; i < 400 && l.length < n; i++) { if (diaAberto(d)) l.push(d); d = addDias(d, 1); } return l; }

/* =====================================================================
   RESERVAS ATIVAS (mostradas por baixo do calendário do novo pedido)
   ===================================================================== */
/* ===== CAMPANHAS (recolhas esporádicas, ex.: monstros pelas Juntas de Freguesia) =====
   Guardadas no servidor (/api/app/campaigns) e entregues no arranque (DB.metadata.campanhas). */
const campanhas = () => (DB.metadata && DB.metadata.campanhas) || [];
const campanhasAtivas = () => campanhas().filter(c => c.inicio <= hoje() && c.fim >= hoje());
const CAMP = {sel: '', urls: new Map()};
function campDia(s) { const d = dOf(s); return `${cap(diaSemana(s)).slice(0, 3)}. ${d.getDate()} ${MESES_C[d.getMonth()]}`; }
function campGrupos(c) { const g = new Map(); (c.entradas || []).forEach(e => { if (!g.has(e.data)) g.set(e.data, []); g.get(e.data).push(e); }); return [...g.entries()].sort((a, b) => sortPT(a[0], b[0])); }
async function campImagem(c) {
  const key = c.id + ':' + c._version;
  if (!CAMP.urls.has(key)) CAMP.urls.set(key, (async () => { const r = await Api.raw('/app/campaigns/' + encodeURIComponent(c.id) + '/image'); if (!r.ok) throw new Error('Não foi possível abrir o cartaz.'); return URL.createObjectURL(await r.blob()); })());
  try { return await CAMP.urls.get(key); } catch (error) { CAMP.urls.delete(key); throw error; }
}
const campPdf = c => /pdf/i.test(c.imagemTipo || '');
function cartaoCampanhas() {
  const ativas = campanhasAtivas();
  /* sem campanha em curso: o cartão fica visível, compacto, com a opção de criar uma nova */
  if (!ativas.length) return `<div class="card ncard camp vazio" id="nCamp">
    <div class="npt">Campanha de recolha<span class="sp"></span><a class="ibtn" href="${esc(pageUrl('campanhas'))}" title="Gerir campanhas">${ic('gear')}</a></div>
    <div class="npv">Sem campanha em curso.</div>
    <button type="button" class="btn sm pri" data-campnova style="align-self:flex-start;margin-top:10px">${ic('plus')}Nova campanha</button></div>`;
  const c = ativas.find(x => x.id === CAMP.sel) || ativas[0]; CAMP.sel = c.id;
  const grupos = campGrupos(c).filter(([d]) => d >= hoje()), prox = (grupos[0] || [])[0];
  const tel = t => `<a href="tel:${esc(String(t).replace(/[^\d+]/g, ''))}">${esc(t)}</a>`;
  return `<div class="card ncard camp" id="nCamp">
    <div class="npt">Campanha de recolha${ativas.length > 1 ? `<span class="camptabs">${ativas.map(x => `<button type="button" class="chipb ${x.id === c.id ? 'on' : ''}" data-camp="${x.id}">${esc(x.nome)}</button>`).join('')}</span>` : ''}
      <span class="sp"></span><button type="button" class="btn sm" data-campver="${c.id}">Ver cartaz</button><a class="ibtn" href="${esc(pageUrl('campanhas'))}" title="Gerir campanhas">${ic('gear')}</a></div>
    <div class="campb">
      <button type="button" class="campimg" data-campver="${c.id}" title="Ver cartaz em grande">${campPdf(c) ? `<span class="camppdf">${ic('pdf')}PDF</span>` : `<img alt="Cartaz: ${esc(c.nome)}" data-campsrc="${c.id}">`}</button>
      <div class="campinfo"><div class="campnome">${esc(c.nome)}</div><div class="hint" style="margin:0 0 6px">Até ${fmtY(c.fim)}${prox ? ` · próxima: <b>${campDia(prox)}</b>` : ' · sem mais datas'}</div>
        <div class="camplist">${grupos.map(([d, es]) => `<div class="cd ${d === prox ? 'next' : ''}"><div class="cdt">${campDia(d)}</div><div class="cfs">${es.map(e => `<div class="cf"><span>${esc(e.freguesia)}</span>${e.contacto ? tel(e.contacto) : ''}</div>`).join('')}</div></div>`).join('')}</div></div>
    </div></div>`;
}
function reservasPainel() {
  const reservas = DB.d.agend.filter(r => r.codigo === 'Reserva' && ativo(r) && (!r.grupo || grupoDe(r)[0] === r)).sort((a, b) => sortPT(a.data + a.horario, b.data + b.horario));
  return `<div class="card ncard res"><div class="npt">Reservas ativas${reservas.length ? `<span class="tag" style="margin-left:6px">${reservas.length}</span>` : ''}</div>
    ${reservas.length ? `<div class="npl">${reservas.map(r => `<div class="npr"><div style="min-width:0"><b>${fmtY(r.data)}</b> <span class="muted">${esc(horarioTxt(r))}${r.bdp ? ' · BdP' : ''}</span>
        ${r.reservaNome ? `<div class="nprp">${esc(r.reservaNome)}${r.reservaContacto ? ` · <a href="tel:${esc(String(r.reservaContacto).replace(/[^\d+]/g, ''))}">${esc(r.reservaContacto)}</a>` : ''}</div>` : ''}
        <div class="hint" style="margin:0">Reservado por ${esc(utilizadorNome(r.utilizador))} · <span data-exp="${expiraEm(r)}"></span></div></div>
        <span class="npb"><button class="btn sm pri" data-rcont="${r.id}">Continuar</button><button class="ibtn" data-rdel="${r.id}" title="Eliminar reserva">${ic('trash')}</button></span></div>`).join('')}</div>`
      : '<div class="npv">Sem reservas ativas</div>'}</div>`;
}
function bindCampanhas(root) {
  $$('[data-campnova]', root).forEach(b => b.onclick = () => editarCampanha(null));
  $$('[data-camp]', root).forEach(b => b.onclick = () => { CAMP.sel = b.dataset.camp; const el = $('#nCamp', root); if (el) { el.outerHTML = cartaoCampanhas(); bindCampanhas(root); } });
  $$('[data-campver]', root).forEach(b => b.onclick = () => verCartaz(b.dataset.campver));
  /* a lista abre na próxima data (depois de o cartão ter o tamanho final) */
  const proxima = () => $$('.camplist', root).forEach(l => { const n = $('.cd.next', l); if (n && l.clientHeight) l.scrollTop += n.getBoundingClientRect().top - l.getBoundingClientRect().top; });
  requestAnimationFrame(() => requestAnimationFrame(proxima)); setTimeout(proxima, 250);
  $$('img[data-campsrc]', root).forEach(async img => { const c = campanhas().find(x => x.id === img.dataset.campsrc); if (!c) return; try { img.src = await campImagem(c); } catch { img.replaceWith(Object.assign(document.createElement('span'), {className: 'camppdf', textContent: 'Cartaz indisponível'})); } });
}
async function verCartaz(id) {
  const c = campanhas().find(x => x.id === id); if (!c) return;
  let url; try { url = await campImagem(c); } catch (error) { toast(esc(error.message), 'err'); return; }
  modal({title: `${ic('truck')}&nbsp; ${esc(c.nome)}`, wide: true,
    body: `<div class="camplb">${campPdf(c) ? `<iframe src="${url}" title="${esc(c.nome)}"></iframe>` : `<img src="${url}" alt="Cartaz: ${esc(c.nome)}">`}</div>`,
    actions: [{label: 'Abrir noutra janela', icon: 'ext', onClick: () => { window.open(url, '_blank', 'noopener'); }}, {spacer: true}, {label: 'Fechar', cls: 'pri'}]});
}
/* aviso no formulário: a freguesia do munícipe tem recolha gratuita numa campanha ativa */
function campanhaFreguesiaHint() {
  const box = $('#campFreg'); if (!box) return;
  const f = norm($('#f_freguesia')?.value || '');
  const hits = !f || N.tol || N.bdp ? [] : campanhasAtivas().map(c => ({c, es: (c.entradas || []).filter(e => e.data >= hoje() && norm(e.freguesia) === f)})).filter(x => x.es.length);
  box.hidden = !hits.length;
  box.innerHTML = hits.map(({c, es}) => `<div class="al info" style="margin:0">${ic('info')}<div><b>${esc(es[0].freguesia)} tem recolha gratuita na ${esc(c.nome)}: ${es.map(e => campDia(e.data)).join(', ')}.</b><span>Para agendar, o munícipe deve contactar a Junta de Freguesia${es[0].contacto ? `: <span style="font-weight:700;white-space:nowrap">${esc(es[0].contacto)}</span>` : ''}. <a href="#" data-campver="${c.id}">Ver cartaz</a></span></div></div>`).join('');
  $$('[data-campver]', box).forEach(a => a.onclick = e => { e.preventDefault(); verCartaz(a.dataset.campver); });
}
/* gestão (Dados e configuração › Campanhas) */
function cartaoGestaoCampanhas() {
  const lista = campanhas().slice().sort((a, b) => sortPT(b.inicio, a.inicio));
  const estado = c => c.fim < hoje() ? '<span class="tag" style="opacity:.6">Terminada</span>' : c.inicio > hoje() ? '<span class="tag">Agendada</span>' : '<span class="tag on">Ativa</span>';
  return `<div class="card"><div class="ch">${ic('truck')}Campanhas<span class="sp"></span><button class="btn sm pri" id="campNova">${ic('plus')}Nova campanha</button></div>
    ${lista.length ? `<div class="tw"><table class="t"><thead><tr><th>Campanha</th><th>Visível</th><th>Datas</th><th>Estado</th><th></th></tr></thead><tbody>${lista.map(c => `<tr><td><b>${esc(c.nome)}</b></td><td class="num">${fmtY(c.inicio)} – ${fmtY(c.fim)}</td><td class="mut">${campGrupos(c).length} dia(s) · ${(c.entradas || []).length} freguesia(s)</td><td>${estado(c)}</td>
      <td style="text-align:right;white-space:nowrap"><button class="ibtn" data-campver="${c.id}" title="Ver cartaz">${ic('ext')}</button><button class="ibtn" data-campedit="${c.id}" title="Editar">${ic('edit')}</button><button class="ibtn" data-campdel="${c.id}" title="Eliminar">${ic('trash')}</button></td></tr>`).join('')}</tbody></table></div>`
      : '<div class="empty" style="padding:18px">Sem campanhas. As campanhas aparecem no Novo pedido, por baixo das reservas, durante o período indicado.</div>'}
    <div class="hint" style="padding:0 16px 14px">Durante o período visível, o cartaz e as datas aparecem no Novo pedido; ao escolher a freguesia do munícipe, o formulário avisa se há recolha gratuita e indica o contacto da Junta.</div></div>`;
}
function bindGestaoCampanhas(root) {
  if (!$('#campNova', root)) return;
  $('#campNova', root).onclick = () => editarCampanha(null);
  $$('[data-campedit]', root).forEach(b => b.onclick = () => editarCampanha(campanhas().find(c => c.id === b.dataset.campedit)));
  $$('[data-campver]', root).forEach(b => b.onclick = () => verCartaz(b.dataset.campver));
  $$('[data-campdel]', root).forEach(b => b.onclick = async () => {
    const c = campanhas().find(x => x.id === b.dataset.campdel); if (!c) return;
    if (!await confirmDlg(`Eliminar a campanha <b>${esc(c.nome)}</b> e o respetivo cartaz?`, {ok: 'Eliminar', danger: true, title: 'Eliminar campanha'})) return;
    try { DB.metadata.campanhas = (await Api.request('/app/campaigns/' + encodeURIComponent(c.id), {method: 'DELETE'})).data; toast('Campanha eliminada.'); render(); } catch (error) { toast(esc(error.message), 'err', 8000); }
  });
}
function editarCampanha(c) {
  const fimMes = () => { const d = dOf(hoje()); return ymd(new Date(d.getFullYear(), d.getMonth() + 1, 0)); };
  const contactos = {}; campanhas().forEach(x => (x.entradas || []).forEach(e => { if (e.contacto) contactos[norm(e.freguesia)] = e.contacto; }));
  const linha = (e = {}) => `<tr><td><input class="in" type="date" data-cd value="${esc(e.data || '')}"></td>
    <td><select class="in" data-cf><option value=""></option>${FREGUESIAS.concat(e.freguesia && !FREGUESIAS.includes(e.freguesia) ? [e.freguesia] : []).map(x => `<option ${x === e.freguesia ? 'selected' : ''}>${esc(x)}</option>`).join('')}</select></td>
    <td><input class="in" data-cc value="${esc(e.contacto || '')}" placeholder="291 000 000" inputmode="tel"></td><td><button type="button" class="ibtn" data-crm title="Remover linha">${ic('trash')}</button></td></tr>`;
  const m = modal({title: c ? 'Editar campanha' : 'Nova campanha', wide: true, body: `
    <div class="fg"><div class="f full"><label>Nome</label><input class="in" id="cpNome" value="${esc(c?.nome || '')}" placeholder="ex.: Campanha de Recolha de Monstros"></div>
      <div class="f"><label>Visível no Novo pedido desde</label><input class="in" type="date" id="cpIni" value="${esc(c?.inicio || hoje())}"></div>
      <div class="f"><label>até</label><input class="in" type="date" id="cpFim" value="${esc(c?.fim || fimMes())}"></div>
      <div class="f full"><label>Cartaz (imagem ou PDF, até 10 MB)</label><input class="in" type="file" id="cpImg" accept="image/jpeg,image/png,image/webp,application/pdf">
        <div class="hint" id="cpImgHint">${c ? `Atual: ${esc(c.imagemNome || 'cartaz')}. Escolha outro ficheiro só se quiser substituí-lo.` : 'Obrigatório.'}</div></div></div>
    <div class="ch" style="padding:14px 0 6px;border:0">Datas, freguesias e contactos das Juntas</div>
    <div class="tw"><table class="t campedt"><thead><tr><th>Data</th><th>Freguesia</th><th>Contacto da Junta</th><th></th></tr></thead><tbody id="cpRows">${((c?.entradas || []).length ? c.entradas : [{}]).map(linha).join('')}</tbody></table></div>
    <button type="button" class="btn sm mt8" id="cpAdd">${ic('plus')}Adicionar linha</button>
    <div class="hint mt8">Uma linha por freguesia. Copie as datas e os contactos do cartaz; o contacto é sugerido a partir de campanhas anteriores.</div>`,
    actions: [{label: 'Cancelar'}, {label: c ? 'Guardar' : 'Publicar campanha', cls: 'pri', icon: 'save', onClick: async close => {
      const rows = $$('#cpRows tr', m.ov).map(tr => ({data: $('[data-cd]', tr).value, freguesia: $('[data-cf]', tr).value, contacto: $('[data-cc]', tr).value.trim()})).filter(e => e.data || e.freguesia || e.contacto);
      const nome = $('#cpNome', m.ov).value.trim(), ini = $('#cpIni', m.ov).value, fim = $('#cpFim', m.ov).value, file = $('#cpImg', m.ov).files[0];
      if (!nome || !ini || !fim) { toast('Indique o nome e o período da campanha.', 'warn'); return; }
      if (!c && !file) { toast('Carregue o cartaz da campanha.', 'warn'); return; }
      if (rows.some(e => !e.data || !e.freguesia)) { toast('Em cada linha indique a data e a freguesia.', 'warn'); return; }
      const body = new FormData(); body.append('nome', nome); body.append('inicio', ini); body.append('fim', fim); body.append('entradas', JSON.stringify(rows));
      if (file) body.append('imagem', file, file.name); if (c) body.append('versao', c._version);
      DB.metadata.campanhas = (await Api.post('/app/campaigns' + (c ? '/' + encodeURIComponent(c.id) : ''), body)).data;
      close(); toast(c ? 'Campanha atualizada.' : 'Campanha publicada.'); render();
    }}]});
  const bindRows = () => {
    $$('[data-crm]', m.ov).forEach(b => b.onclick = () => { b.closest('tr').remove(); if (!$('#cpRows tr', m.ov)) $('#cpRows', m.ov).insertAdjacentHTML('beforeend', linha()); bindRows(); });
    $$('[data-cf]', m.ov).forEach(s => s.onchange = () => { const cc = $('[data-cc]', s.closest('tr')); if (!cc.value && contactos[norm(s.value)]) cc.value = contactos[norm(s.value)]; });
  };
  $('#cpAdd', m.ov).onclick = () => { const last = $$('#cpRows tr', m.ov).pop(); $('#cpRows', m.ov).insertAdjacentHTML('beforeend', linha({data: last ? $('[data-cd]', last).value : ''})); bindRows(); };
  $('#cpImg', m.ov).onchange = e => { const f = e.target.files[0]; if (f && f.size > 10 * 1024 * 1024) { toast('O cartaz não pode ter mais de 10 MB.', 'warn'); e.target.value = ''; } };
  bindRows();
}
function cartaoReservas() {
  const reservas = DB.d.agend.filter(r => r.codigo === 'Reserva' && ativo(r) && (!r.grupo || grupoDe(r)[0] === r)).sort((a, b) => sortPT(a.data + a.horario, b.data + b.horario));
  return `<div class="card"><div class="ch" ${reservas.length ? '' : 'style="border-bottom:0" title="Uma reserva guarda um horário até às 22h00 do dia em que é feita."'}>${ic('clock')}Reservas ativas<span class="tag" style="margin-left:4px">${reservas.length}</span>${reservas.length ? '' : '<span class="muted" style="font-weight:400;font-size:12px;margin-left:6px">Sem reservas ativas</span>'}</div>
    ${reservas.length ? `<div class="tw"><table class="t"><thead><tr><th>Dia / horário</th><th>Utilizador</th><th>Validade</th><th></th></tr></thead><tbody>${reservas.map(r => {
      const meu = norm(r.utilizador) === norm(Session.login);
      return `<tr><td class="num"><b>${fmtY(r.data)}</b> <span class="muted">${esc(horarioTxt(r))}${r.bdp ? ' · Banco de Portugal' : ''}</span></td><td>${r.reservaNome ? `<b style="font-weight:600">${esc(r.reservaNome)}</b>${r.reservaContacto ? ' · ' + esc(r.reservaContacto) : ''}<br><span class="muted">por ${esc(utilizadorNome(r.utilizador))}</span>` : esc(utilizadorNome(r.utilizador))}</td><td><span class="hint" style="margin:0" data-exp="${expiraEm(r)}"></span></td>
        <td style="text-align:right;white-space:nowrap"><button class="btn sm pri" data-rcont="${r.id}">Continuar</button> <button class="ibtn" data-rdel="${r.id}" title="Eliminar reserva">${ic('trash')}</button></td></tr>`; }).join('')}</tbody></table></div>`
      : ''}</div>`;
}
function bindReservas(root) {
  $$('[data-rdel]', root).forEach(b => b.onclick = async () => { if (await confirmDlg('Tem a certeza que pretende eliminar esta reserva?', {ok: 'Eliminar', danger: true, title: 'Confirmar eliminação'})) { grupoDe(DB.get('agend', b.dataset.rdel)).forEach(x => DB.remove('agend', x.id)); if (!await DB.persist()) return; render(); } });
  $$('[data-rcont]', root).forEach(b => b.onclick = () => continuarReserva(b.dataset.rcont));
  tickExp();
}

/* =====================================================================
   NOVO PEDIDO · escolha do dia e horário + formulário
   ===================================================================== */
const NF = ['nif', 'canal', 'codigo', 'nome', 'telefone', 'email', 'morada', 'freguesia', 'objetos', 'obs'];
const N = {mes: '', dia: null, horario: null, hold: null, extra: [], bdp: false, alterar: false, f: {}, tol: false, tolDia: true, done: null, refresh: null, acc: 'cond'};
function abrirNovo(p) {
  if (p.novo || (!N.mes && !p.hold)) {
    Object.assign(N, {hold: null, extra: [], bdp: false, alterar: false, f: {}, moradaEnt: null, tol: false, tolDia: true, done: null, horario: null, excecao: ''});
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
  return Api.request('/agenda/transactions', {method: 'POST', keepalive: true, body: {request_id: crypto.randomUUID(), session: SID, operations}}).catch(() => {});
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
function calendarioHorarios(mes, {mine = [], bloco = null, excl = [], exceto = '', atual = null, tolerancia = false} = {}) {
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
    /* atalho discreto (aparece ao passar o rato) para fechar o dia com tolerância de ponto */
    const tolBtn = tolerancia && aberto && !tol ? `<button type="button" class="tolb" data-tol="${s}" title="Fechar o dia · aplicar tolerância de ponto" aria-label="Aplicar tolerância de ponto a ${fmtY(s)}">${ic('lock')}</button>` : '';
    cells += `<div class="dc ${aberto ? '' : 'off'} ${s === h ? 'td' : ''}"><div class="dn">${d}<span class="dr"><small class="${aberto && /completo|ocupado/.test(etiqueta) ? 'full' : /exceção/.test(etiqueta) ? 'excl' : ''}">${tol && etiqueta === 'completo' ? 'tolerância' : etiqueta + (tol ? ' · TOL' : '')}</small>${tolBtn}</span></div>${corpo}</div>`;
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
    <div class="pgrid pcards ${passo === 1 ? 'p1' : ''}">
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
      <div class="cb">${calendarioHorarios(N.mes, {tolerancia: !N.alterar && !N.bdp && !hold, mine: idsMeus(), bloco: N.bdp ? BLOCO_BDP : null, excl: N.bdp ? idsMeus() : [], atual: N.alterar && hold ? {data: hold.data, horarios: idsMeus().map(id => (DB.get('agend', id) || {}).horario)} : null})}
        <div class="legend"><span><i style="background:#eef8f1;border:1px solid #9fd3b2"></i>livre · clique para escolher</span><span><i style="background:#fdf0dc;border:1px dashed #d9a441"></i>exceção (${limiteDia() + 1}.º horário)</span><span class="lg-oc"><i style="background:#eceff2"></i><s>ocupado</s></span><span><i style="background:var(--teal)"></i>escolhido</span><span><i style="background:#f8f9fb;border:1px solid #dfe4ea"></i>passado, feriado ou fora do período da agenda</span></div></div></div>
    ${N.alterar ? '' : (() => { const camp = cartaoCampanhas(); return `<div class="nrow ${camp ? 'c2' : ''}">${reservasPainel()}${camp}</div>`; })()}`;
  $('#mPrev').onclick = () => { N.mes = navMes(N.mes, -1); renderEscolha(); };
  $('#mNext').onclick = () => { N.mes = navMes(N.mes, 1); renderEscolha(); };
  $('#mHoje').onclick = () => { N.mes = hoje().slice(0, 7); renderEscolha(); };
  if ($('#nAltCancel')) $('#nAltCancel').onclick = () => { if (N.bdp && !N.extra.length) { desativarBdp(); toast('Mantido o horário actual: o pedido deixou de ser tratado como Banco de Portugal.', 'info'); } N.alterar = false; VIEWS.novo(); };
  if ($('#nBdpSair')) $('#nBdpSair').onclick = () => desativarBdp(true);
  bindCampanhas($('#nMain'));
  $$('#nMain .hcal [data-h]').forEach(b => b.onclick = () => escolherHorario(b.dataset.d, b.dataset.h));
  $$('#nMain .hcal [data-tol]').forEach(b => b.onclick = () => toleranciaNoCalendario(b.dataset.tol));
  bindReservas($('#nMain'));
}
/* fechar um dia inteiro com tolerância de ponto a partir do calendário, sem passar pelo formulário.
   Só é possível com o dia vazio: havendo registos, o operador tem de os reagendar primeiro (contactando o munícipe). */
async function toleranciaNoCalendario(dia) {
  await DB.monthRange(dia.slice(0, 7)); if (UI.view !== 'novo') return;
  if (toleranciaDia(dia)) { toast(`${fmtY(dia)} já tem tolerância de ponto.`, 'info'); return renderEscolha(); }
  const registos = HORARIOS.map(h => ocupante(dia, h)).filter(o => o && estadoDe(o) !== 'Tolerância');
  if (registos.length) {
    const linha = o => { const e = estadoDe(o), temp = e === 'Em agendamento' || e === 'Reservado';
      return `<tr ${temp ? '' : `class="cl" data-reg="${o.id}"`}><td class="h">${esc(o.horario)}</td><td>${badge(e)}</td><td class="num"><b>${esc(refVisivel(o))}</b></td>
        <td class="wrap">${temp ? `${e === 'Reservado' ? 'Reservado' : 'Em agendamento'} por ${esc(utilizadorNome(o.utilizador))}` : esc(o.nome || '')}</td><td>${temp ? '' : esc(o.telefone || '')}</td></tr>`; };
    modal({title: `${ic('alert')}&nbsp; Não é possível aplicar tolerância`, wide: true,
      body: `<div class="al warn" style="margin-bottom:14px">${ic('alert')}<div><b>${cap(diaSemana(dia))}, ${fmtY(dia)} tem ${registos.length} registo(s).</b>Reagende primeiro estes pedidos para outro dia, contactando o munícipe. Só depois de o dia ficar sem registos é possível aplicar a tolerância.</div></div>
        <div class="tw"><table class="t"><thead><tr><th>Horário</th><th>Estado</th><th>N.º</th><th>Requerente</th><th>Contacto</th></tr></thead><tbody>${registos.map(linha).join('')}</tbody></table></div>
        <div class="hint mt8">Clique num pedido para o abrir e alterar o dia.</div>`,
      actions: [{label: 'Fechar', cls: 'pri'}],
      onOpen: (ov, close) => $$('[data-reg]', ov).forEach(el => el.onclick = () => { close(); go('reg', {id: el.dataset.reg}); })});
    return;
  }
  const aviso = avisoFolha(dia);
  if (!await confirmDlg(`Pretende mesmo <b>fechar ${diaSemana(dia)}, ${fmtY(dia)}</b>, aplicando tolerância de ponto?<br><br>Os ${HORARIOS.length} horários ficam bloqueados e o dia deixa de estar disponível para agendamentos e para a folha de serviço.${aviso ? '<br><br>' + aviso : ''}`, {ok: 'Aplicar tolerância', danger: true, title: 'Fechar o dia'})) return;
  const livres = HORARIOS.filter(h => !ocupante(dia, h));
  if (livres.length !== HORARIOS.length) { toast('Entretanto foi registado um pedido neste dia. Verifique novamente.', 'warn'); return renderEscolha(); }
  livres.forEach(h => { const x = DB.insert('agend', {data: dia, horario: h, codigo: 'TOLERÂNCIA', dataRegisto: nowStr(), utilizador: Session.login, _t0: Date.now()}); addHist(x, `Tolerância registada em ${tsH()} por ${Session.login} (dia inteiro, a partir do calendário)`); });
  DB.save(); if (!await DB.persist()) { DB.rollbackAgenda(); return renderEscolha(); }
  toast(`Tolerância de ponto aplicada a ${fmtY(dia)}: dia fechado.`); renderEscolha(); renderNav();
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
      ${N.tol ? '' : `<button class="btn sm" id="nReservar" title="Guarda este horário até às 22h00 de hoje, com o nome e o contacto da pessoa">${ic('clock')}Reservar horário</button>`}<button class="btn sm" id="nAlterar">${ic('repeat')}Alterar dia/horário</button></div>
    <div class="card"><div class="ch">${ic('user')}Dados do pedido<span class="sp"></span><span class="hint" style="margin:0;font-weight:400"><span style="color:var(--err)">*</span> obrigatório</span></div><div class="cb">
      ${N.tol ? `<div class="al info" style="margin-bottom:14px">${ic('info')}<div><b>Tolerância de ponto</b>Regista o código TOLERÂNCIA neste horário: o dia deixa de ser proposto para a folha de serviço. Não são guardados dados de munícipe.
        <label class="chk mt8"><input type="checkbox" id="nTolDia" ${N.tolDia ? 'checked' : ''}>Bloquear também os restantes horários livres deste dia (${HORARIOS.filter(h => !ocupante(hold.data, h)).length} livres)</label>
        <div class="mt8"><button class="btn sm" id="nTolSair">Voltar ao pedido normal</button></div></div></div>` : ''}
      <fieldset id="nFs" ${N.tol ? 'disabled' : ''}><div class="fg">
        <div class="full fg3">${N.tol ? '' : campo('numero', 'N.º do pedido', `<input class="in" id="f_numero" value="Atribuído ao registar" readonly tabindex="-1" style="color:var(--muted);font-weight:600">`)}
        ${N.tol ? '' : campo('canal', 'Canal', selCanal('f_canal', f.canal), {req: true})}
        ${campo('codigo', 'Código Funchal Alerta', `<input class="in" id="f_codigo" value="${esc(N.tol ? 'TOLERÂNCIA' : f.codigo)}" placeholder="FNC-0000000-${String(new Date().getFullYear()).slice(2)}" autocomplete="off"><div class="hint" id="codHint">Opcional. Pode escrever só o número: é formatado como FNC-número-ano.</div>`, {req: !!N.tol})}
        </div>
        ${campo('nif', 'NIF', `<input class="in" id="f_nif" value="${esc(f.nif)}" inputmode="numeric" maxlength="9" autocomplete="off">
          <div class="hint" id="nifHint"></div>${N.tol ? '' : `<div class="shortcuts"><button type="button" data-sc="bdp">Banco de Portugal</button></div>`}`, {req: true})}
        ${campo('nome', 'Nome', `<input class="in" id="f_nome" value="${esc(f.nome)}">`, {req: true})}
        ${campo('telefone', 'Telefone', `<input class="in" id="f_telefone" value="${esc(f.telefone)}" inputmode="tel">`, {req: true})}
        ${campo('email', 'Email', `<input class="in" id="f_email" value="${esc(f.email)}" type="email"><div class="hint">Necessário para enviar a confirmação por email.</div>`)}
        ${campo('morada', 'Morada', `<input class="in" id="f_morada" value="${esc(f.morada)}" autocomplete="off"><div class="msug" id="moradaSug" hidden></div>`, {req: true})}
        ${campo('freguesia', 'Freguesia', `<select class="in" id="f_freguesia"><option value=""></option>${FREGUESIAS.map(x => `<option ${f.freguesia === x ? 'selected' : ''}>${esc(x)}</option>`).join('')}</select><div class="hint" id="fregHint">Só são agendadas recolhas no concelho do Funchal.</div>`, {req: true})}
        <div class="f full" id="campFreg" hidden></div>
        ${campo('objetos', 'Objetos para recolha', objPickHtml(f), {req: true, cls: 'full'})}
        ${campo('obs', 'Outros detalhes do pedido (opcional)', `<textarea class="in" id="f_obs" rows="3" placeholder="Ex.: acesso ao local, pessoa de contacto no local, outras indicações…">${esc(f.obs || '')}</textarea>`, {cls: 'full'})}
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
  if ($('#f_canal')) { $('#f_canal').onchange = () => { $('#f_canal').classList.remove('bad'); coletar(); mostrarCodigoFA(); }; }
  $$('#nFs .in').forEach(el => el.addEventListener('input', () => { el.classList.remove('bad'); coletar(); }));
  $('#f_nif').addEventListener('input', debounce(() => { nifMudou(); }, 350));
  $('#f_telefone').addEventListener('input', e => { const el = e.target; const atEnd = el.selectionStart === el.value.length; const v = fmtTel(el.value); if (v !== el.value) { el.value = v; if (atEnd) el.setSelectionRange(v.length, v.length); } coletar(); });
  $('#f_codigo').addEventListener('input', e => { const v = e.target.value.toUpperCase(); if (!/^(F|FN|FNC)/.test(v)) { const c = v.replace(/[^0-9-]/g, ''); if (c !== e.target.value) e.target.value = c; } else if (v !== e.target.value) e.target.value = v; coletar(); });
  $('#f_codigo').addEventListener('blur', e => { const v = e.target.value.trim(); if (!v) return; const c = formatarCodigo(v); if (c) { e.target.value = c; coletar(); codigoHint(); } else { $('#codHint').className = 'hint err'; $('#codHint').textContent = 'Código inválido. Use o formato FNC-número-ano ou apenas o número.'; } });
  $('#f_morada').addEventListener('input', () => { if (!$('#f_morada').value.trim() && $('#f_freguesia').value) { $('#f_freguesia').value = ''; N.fregAuto = null; coletar(); campanhaFreguesiaHint(); const h = $('#fregHint'); if (h) { h.className = 'hint'; h.textContent = 'Só são agendadas recolhas no concelho do Funchal.'; } } moradasSugeridas(); });
  $('#f_morada').addEventListener('input', debounce(() => freguesiaPelaMorada(), 500));
  $('#f_freguesia').addEventListener('change', () => { N.fregAuto = null; moradasSugeridas(); freguesiaPelaMorada(); });
  nifHintUpd(); codigoHint(); campanhaFreguesiaHint(); mostrarCodigoFA(); moradasSugeridas(); freguesiaPelaMorada(); objLigar();
}
/* canal de receção: lista definida em Dados e configuração; o código Funchal Alerta só aparece com esse canal */
const CANAL_FA = 'Funchal Alerta';
function canais() { const l = DB.d.config.canais; return Array.isArray(l) && l.length ? l : DEFAULT_CONFIG.canais; }
function selCanal(id, v = '') { const l = canais().concat(v && !canais().includes(v) ? [v] : []); return `<select class="in" id="${id}"><option value=""></option>${l.map(x => `<option ${x === v ? 'selected' : ''}>${esc(x)}</option>`).join('')}</select>`; }
function mostrarCodigoFA() {
  const el = $('#f_codigo'); if (!el) return; const box = el.closest('.f');
  const ver = !!N.tol || N.f.canal === CANAL_FA; box.hidden = !ver;
}
function coletar() { if (!$('#f_nif')) return; queueMicrotask(campanhaFreguesiaHint); NF.forEach(k => { const el = $('#f_' + k); if (el) N.f[k] = el.value; }); const informed = $('#f_conditions_informed'); if (informed) N.f.conditions_informed = informed.checked; }
async function nifHintUpd() {
  const h = $('#nifHint'); if (!h) return; const n = digits(N.f.nif);
  if (!n) { h.className = 'hint'; h.textContent = ''; return; }
  if (n.length === 9 && !nifValido(n)) { h.className = 'hint err'; h.textContent = 'Atenção: o dígito de controlo deste NIF não é válido.'; }
  if (n.length !== 9) return;
  const result = await DB.query({nif: n, per_page: 20, list: 1}); if (digits(N.f.nif) !== n || !h.isConnected) return;
  N.previous = result.data.filter(record => record.id !== N.hold); N.previousNif = n;
  h.className = n.length === 9 && !nifValido(n) ? 'hint err' : 'hint'; h.textContent = (n.length === 9 && !nifValido(n) ? 'Atenção: o dígito de controlo deste NIF não é válido. ' : '') + (result.meta.total ? `${result.meta.total} pedido(s) anterior(es) com este NIF (ver ao lado).` : ''); renderNovoSide(); moradasSugeridas();
}
async function codigoHint() {
  const h = $('#codHint'); if (!h) return; const c = formatarCodigo(N.f.codigo);
  const result = c && c !== 'TOLERÂNCIA' && !/^FNC-0+-/.test(c) ? await DB.query({code: c, per_page: 200, list: 1}) : {data: []};
  if (!h.isConnected || c !== formatarCodigo(N.f.codigo)) return;
  const dup = result.data.filter(r => r.id !== N.hold && ativo(r));
  if (dup.length) { h.className = 'hint err'; h.innerHTML = `Já existe um agendamento activo com o código ${esc(c)}: ${dup.map(r => `${fmtY(r.data)} ${esc(r.horario)}`).join(', ')}.`; }
  else { h.className = 'hint'; h.textContent = 'Opcional. Pode escrever só o número: é formatado como FNC-número-ano.'; }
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
    Object.assign(N.f, {nif: '500792771', morada: 'Avenida Arriaga', freguesia: 'Sé', objetos: 'Diversos', obs: '', codigo: '', telefone: '291 202 470', email: ''});
    if (!N.f.nome) N.f.nome = 'Banco de Portugal';
    ativarBdp(); consultarEntidade('500792771', true);
  } else if (k === 'tol') { N.tol = true; N.tolDia = true; renderFormulario(); }
}
/* Pedido à API de Entidades da CMF (equivalente a ConsultarEntidade no VBA) */
async function pedidoEntidade(nif) {
  let r;
  try {
    r = await Api.raw('/entities/search', {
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
/* Endereço da base de Entidades: aceita nomes ou códigos (DICOFRE 3103 = Funchal; 310301…310310 = freguesias, por ordem alfabética) */
function enderecoEntidade(address) {
  const clean = value => String(value ?? '').normalize('NFD').replace(/[̀-ͯ]/g, '').trim().replace(/\s+/g, ' ').toLowerCase();
  const rotulos = v => v == null ? [] : typeof v !== 'object' ? [v] : [v.conc, v.freg, v.distr, v.code, v.codigo, v.name, v.nome, v.description, v.descricao, v.designation, v.designacao].filter(x => x != null && typeof x !== 'object');
  const concs = [...rotulos(address.conc), ...rotulos(address.concelho), ...rotulos(address.municipality)].map(clean).filter(Boolean);
  const fregs = [...rotulos(address.freg), ...rotulos(address.freguesia), ...rotulos(address.parish)].map(clean).filter(Boolean);
  const distr = rotulos(address.distr).map(clean).find(x => /^\d+$/.test(x)) || '';
  const cp = Object.values(address).map(v => String(v ?? '').match(/^\s*(9\d{3})\s*-\s*\d{3}\s*$/)).find(Boolean)?.[1] || codigoPostal(address.address);
  let freguesia = '';
  for (const label of fregs) {
    const cod = label.match(/^(?:3103)?(\d{2})$/);
    if (cod && /^\d+$/.test(label) && (label.length === 6 || !distr || distr === '31')) { freguesia = FREGUESIAS[+cod[1] - 1] || ''; }
    else freguesia = FREGUESIAS.find(name => { const e = clean(name); return label === e || label === `funchal (${e})` || label === `${e} (funchal)` || label === `funchal - ${e}` || label === `${e} - funchal`; }) || '';
    if (freguesia) break;
  }
  const funchalConc = concs.some(c => c.includes('funchal') || c === '3103' || (c === '03' && (!distr || distr === '31')));
  const outroConc = !funchalConc && concs.length > 0;
  let fora = cp ? !cp.startsWith('90') : outroConc;
  if (fora) freguesia = '';
  if (!fora && outroConc && !freguesia) fora = true;
  return {morada: typeof address.address === 'string' ? address.address.trim() : '', freguesia, ...(fora ? {fora: true} : {})};
}
function moradaEntidade(entity) {
  const addresses = (Array.isArray(entity.addresses) ? entity.addresses : []).filter(address => !address.deleted_at);
  const preferred = entity.preferred_address;
  if (!preferred || typeof preferred !== 'object' || preferred.deleted_at) return {morada: '', freguesia: ''};
  const related = preferred.id != null ? addresses.find(address => String(address.id) === String(preferred.id)) : null;
  return enderecoEntidade({...preferred, ...related});
}
/* todas as moradas ativas da entidade (a preferida primeiro) */
function moradasEntidade(entity) {
  const preferred = entity.preferred_address && !entity.preferred_address.deleted_at ? entity.preferred_address : null;
  const addresses = (Array.isArray(entity.addresses) ? entity.addresses : []).filter(address => address && !address.deleted_at);
  const lista = [];
  if (preferred) lista.push(moradaEntidade(entity));
  addresses.filter(a => !preferred || String(a.id) !== String(preferred.id)).forEach(a => lista.push(enderecoEntidade(a)));
  return lista.filter(a => a.morada);
}
async function consultarEntidade(nif, auto = false) {
  const r = await pedidoEntidade(nif);
  if (!r.ok) return toast('Base de Entidades: ' + esc(r.msg), 'err', 9000);
  if (!r.ent) { if (!auto) toast('Nenhuma entidade foi encontrada.', 'info'); return; }
  if (!$('#f_nif') || digits($('#f_nif').value) !== nif) return;
  const e = r.ent;
  if (e.name) $('#f_nome').value = e.name;
  if (e.preferred_email && e.preferred_email.email) $('#f_email').value = e.preferred_email.email;
  if (e.preferred_contact && e.preferred_contact.contact_number) $('#f_telefone').value = fmtTel(String(e.preferred_contact.contact_number).replace(/\s/g, ''));
  const moradas = moradasEntidade(e);
  N.moradaEnt = moradas.length ? {nif, lista: moradas} : null;
  try { console.info('[Entidades] moradas recebidas', [e.preferred_address, ...(e.addresses || [])].filter(Boolean).map(x => ({address: x.address, conc: x.conc, freg: x.freg, distr: x.distr})), '→ interpretadas', moradas); } catch (err) {}
  coletar(); moradasSugeridas();
  toast(N.moradaEnt ? 'Dados preenchidos a partir da base de Entidades. Confirme com o munícipe a morada de recolha (sugestões abaixo do campo Morada).' : 'Dados preenchidos a partir da base de Entidades.');
}
/* Morada: não é preenchida automaticamente. Sugere a morada da base de Entidades e as moradas de pedidos anteriores do mesmo NIF; o colaborador confirma com um clique ou escreve outra. */
function origemMorada(origens) {
  const ent = origens.includes('Base de Entidades'), ped = origens.filter(o => o !== 'Base de Entidades');
  return [ent ? 'Base de Entidades' : '', ped.length === 1 ? ped[0] : ped.length ? `${ped.length} pedidos anteriores` : ''].filter(Boolean).join(' · ');
}
function moradasSugeridas() {
  const box = $('#moradaSug'); if (!box) return;
  const n = digits(N.f.nif);
  if (N.bdp || N.tol || n.length !== 9) { box.hidden = true; box.innerHTML = ''; return; }
  const norm = v => String(v || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/[.,;º°ª]/g, ' ').replace(/\s+/g, ' ').trim();
  const lista = []; const vistos = new Map();
  const juntar = (morada, freguesia, origem) => {
    morada = String(morada || '').trim(); if (!morada) return;
    const k = chaveMorada(morada);
    if (vistos.has(k)) { const s = vistos.get(k); if (!s.freguesia && freguesia) s.freguesia = freguesia; if (!s.origens.includes(origem)) s.origens.push(origem); return; }
    const s = {morada, freguesia: freguesia || '', origens: [origem]}; vistos.set(k, s); lista.push(s);
  };
  if (N.moradaEnt && N.moradaEnt.nif === n) N.moradaEnt.lista.forEach(a => { juntar(a.morada, a.freguesia, 'Base de Entidades'); const s = vistos.get(chaveMorada(a.morada)); if (s) s.fora = !!a.fora; });
  if (N.previousNif === n) (N.previous || []).filter(r => r.morada && r.codigo !== 'TOLERÂNCIA').forEach(r => juntar(r.morada, r.freguesia, `Pedido de ${fmtY(r.data)}`));
  if (!lista.length) { box.hidden = true; box.innerHTML = ''; return; }
  const atual = norm($('#f_morada')?.value), fregAtual = $('#f_freguesia')?.value || '';
  box.hidden = false;
  box.innerHTML = `<div class="msug-t">Moradas conhecidas para este NIF: confirme com o munícipe. Se for outra, escreva-a no campo acima.</div>${lista.slice(0, 6).map((s, i) => {
    const sel = atual && atual === norm(s.morada) && (!s.freguesia || s.freguesia === fregAtual);
    if (s.fora || (s.fora !== false && foraDoFunchal(s.morada))) return `<div class="msug-i fora" title="Morada fora do concelho do Funchal: não pode ser agendada"><span class="msug-c">${ic('x')}</span><span class="msug-m">${esc(s.morada)}</span><span class="msug-o">Fora do Funchal · ${esc(origemMorada(s.origens))}</span></div>`;
    return `<button type="button" class="msug-i${sel ? ' on' : ''}" data-msug="${i}" aria-pressed="${sel}" title="${sel ? 'Morada confirmada' : 'Confirmar esta morada'}"><span class="msug-c">${ic('check')}</span><span class="msug-m">${esc(s.morada)}${s.freguesia ? ` <span class="msug-f">· ${esc(s.freguesia)}</span>` : ''}</span><span class="msug-o">${esc(origemMorada(s.origens))}</span></button>`;
  }).join('')}`;
  $$('[data-msug]', box).forEach(b => b.onclick = () => {
    const s = lista[+b.dataset.msug];
    $('#f_morada').value = s.morada; $('#f_morada').classList.remove('bad');
    if (s.freguesia && FREGUESIAS.includes(s.freguesia)) { $('#f_freguesia').value = s.freguesia; $('#f_freguesia').classList.remove('bad'); }
    N.fregAuto = null; coletar(); moradasSugeridas(); campanhaFreguesiaHint(); freguesiaPelaMorada();
  });
}
/* Freguesia pela morada: o código postal identifica o concelho (90xx = Funchal); a rua é procurada nos pedidos já registados (incluindo os importados do Access) */
const CONCELHOS_FORA = ['camara de lobos', 'estreito de camara de lobos', 'santa cruz', 'canico', 'camacha', 'machico', 'santana', 'sao vicente', 'porto moniz', 'ribeira brava', 'ponta do sol', 'calheta', 'porto santo', 'curral das freiras', 'gaula', 'santo antonio da serra', 'jardim da serra', 'quinta grande', 'campanario'];
function codigoPostal(morada) { const m = String(morada || '').match(/\b(9\d{3})\s*[-–]\s*\d{3}\b/); return m ? m[1] : ''; }
function foraDoFunchal(morada) {
  const cp = codigoPostal(morada);
  if (cp) return !cp.startsWith('90');
  const partes = String(morada || '').split(/[,;–]|\s-\s/).map(p => normRua(p, true)).filter(Boolean);
  if (partes.length < 2 || partes.includes('funchal')) return false;
  return CONCELHOS_FORA.includes(partes[partes.length - 1]);
}
function normRua(morada, completa) {
  let t = String(morada || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
  if (!completa) t = t.replace(/\b9\d{3}\s*[-–]\s*\d{3}\b.*$/, '');
  t = t.replace(/[.,;:()\/º°ª"'«»-]/g, ' ').replace(/\s+/g, ' ').trim();
  if (completa) return t;
  const abrev = {r: 'rua', av: 'avenida', trav: 'travessa', tv: 'travessa', trv: 'travessa', tr: 'travessa', bl: 'bloco', blc: 'bloco', edf: 'edificio', edif: 'edificio', cam: 'caminho', cm: 'caminho', est: 'estrada', estr: 'estrada', cc: 'calcada', calc: 'calcada', lg: 'largo', pc: 'praca', pr: 'praca', bc: 'beco', vr: 'vereda', ver: 'vereda', ent: 'entrada', urb: 'urbanizacao', bª: 'bairro', br: 'bairro', bo: 'bairro', sto: 'santo', sta: 'santa', s: 'sao', dr: 'doutor', eng: 'engenheiro', cons: 'conselheiro', cmdt: 'comandante', d: 'dom'};
  const p = t.split(' ').map(w => abrev[w] || w);
  const fim = p.findIndex((w, i) => i > 0 && (/^\d/.test(w) || ['n', 'no', 'nr', 'numero', 'lote', 'lt', 'bloco', 'blc', 'apartamento', 'apt', 'andar', 'porta', 'piso', 'casa', 'fraccao', 'fracao', 'edificio', 'edf', 'funchal'].includes(w)));
  return (fim > 0 ? p.slice(0, fim) : p).filter(w => !['de', 'da', 'do', 'das', 'dos', 'e'].includes(w)).join(' ').trim();
}
/* ===== Objetos para recolha: lista de resíduos com quantidades (partilhada pela equipa) ===== */
const normObj = v => String(v || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().replace(/\s+/g, ' ').trim();
function residuosRever() { const l = DB.d.config.residuosRever; return Array.isArray(l) ? l.map(r => String(r || '').trim()).filter(Boolean) : []; }
function residuosLista() { const l = DB.d.config.residuos; return (Array.isArray(l) ? l : DEFAULT_CONFIG.residuos).map(r => String(r || '').trim()).filter(Boolean).sort((a, b) => a.localeCompare(b, 'pt')); }
/* texto gravado numa só linha, separado por vírgulas: «2 × Sofá, 1 × Colchão de casal, detalhes»; pedidos antigos ficam nos detalhes */
function objParse(txt) {
  const itens = [], linhas = [];
  /* as mudanças de linha do texto original (pedidos do Access) mantêm-se nos detalhes */
  String(txt || '').replace(/\r/g, '').split('\n').forEach(linha => {
    const resto = [];
    linha.split(/,(?![^(]*\))/).forEach(l => { const m = l.match(/^\s*(\d{1,3})\s*[×xX]\s+(.+?)\s*$/); if (m && +m[1] > 0) itens.push({nome: m[2], qtd: +m[1]}); else if (l.trim()) resto.push(l.trim()); });
    if (resto.length) linhas.push(resto.join(', '));
  });
  return {itens, det: linhas.join('\n')};
}
/* separa o que é para recolher (resíduos/descrição) dos outros detalhes (texto livre e observações do Access) */
function objPartes(r) {
  const {itens, det} = objParse(r && r.objetos), obs = String((r && r.obs) || '').trim();
  return itens.length ? {main: itens.map(i => `${i.qtd} × ${i.nome}`).join('\n'), det: [det, obs].filter(Boolean).join('\n')} : {main: det, det: obs};
}
function objTexto(itens, det) { return [...itens.filter(i => i.qtd > 0).map(i => `${i.qtd} × ${i.nome}`), String(det || '').replace(/\s*\n+\s*/g, ', ').trim()].filter(Boolean).join(', '); }
/* objetos para os documentos impressos: um resíduo por linha e depois os outros detalhes (incluindo as observações vindas do Access) */
function objLinhas(r) { const {itens, det} = objParse(r && r.objetos); return [...itens.map(i => `${i.qtd} × ${i.nome}`), det, r && r.obs ? String(r.obs).trim() : ''].filter(Boolean).join('\n'); }
function naoRecolhido(nome) {
  const n = normObj(nome); if (n.length < 3) return '';
  const linhas = String(DB.d.config.txtNaoRecolhe || TXT_NAO_RECOLHE).split('\n').map(l => l.match(/^\s*-\s*(.+)$/)).filter(Boolean).map(m => m[1].replace(/\(.*?\)/g, '').trim());
  return linhas.find(l => { const k = normObj(l); return k.length > 2 && (n.includes(k) || k.includes(n)); }) || '';
}
/* chave de comparação: sem acentos, minúsculas e cada palavra no singular («cadeiras» = «Cadeira») */
const objSing = w => w.length < 4 ? w : w.replace(/(oes|aes)$/, 'ao').replace(/ns$/, 'm').replace(/([rzl])es$/, '$1').replace(/s$/, '');
const objChave = s => normObj(s).replace(/[^a-z0-9 /]/g, ' ').replace(/\s+/g, ' ').trim().split(' ').map(objSing).join(' ');
const OBJ_NUM = {um: 1, uma: 1, dois: 2, duas: 2, tres: 3, quatro: 4, cinco: 5, seis: 6, sete: 7, oito: 8, nove: 9, dez: 10};
/* separa por vírgulas, pontos e vírgulas e mudanças de linha, exceto dentro de parênteses («Madeiras (máx. 1,1 m³)») */
function objPartir(txt) { const out = []; let cur = '', d = 0; for (const c of String(txt || '')) { if (c === '(') d++; else if (c === ')') d = Math.max(0, d - 1); if (!d && /[,;\n]/.test(c)) { out.push(cur); cur = ''; } else cur += c; } out.push(cur); return out; }
const OBJ_E = /\s+e\s+(?=(?:\d+\s*|um\s|uma\s|dois\s|duas\s|tr[eê]s\s)?[a-zà-ÿ])(?![^(]*\))/i;
/* nome no singular, para a lista de resíduos («Cadeiras de praia» → «Cadeira de praia», «Televisões» → «Televisão»);
   as palavras depois de «de/da/do…» ficam como estão e as invariáveis (lápis, óculos, micro-ondas…) não mudam */
const OBJ_INV = new Set(['lapis', 'pires', 'virus', 'tenis', 'oculos', 'cais', 'atlas', 'onibus', 'mais', 'tras', 'gas', 'mes', 'pais', 'ferias', 'calcas', 'calças']);
function objSingPal(w) {
  const n = normObj(w); if (n.length < 4 || OBJ_INV.has(n) || w.includes('-') || !/s$/i.test(w) || /[áéíóú]s$/i.test(w)) return w;
  const rules = [[/ões$/i, 'ão'], [/ães$/i, 'ão'], [/ãos$/i, 'ão'], [/ns$/i, 'm'], [/[éÉ]is$/, 'el'], [/eis$/i, 'el'], [/ais$/i, 'al'], [/óis$/i, 'ol'], [/uis$/i, 'ul'], [/([rRzZ])es$/, '$1'], [/([aeiouAEIOU])s$/, '$1']];
  for (const [re, by] of rules) if (re.test(w)) { const r = w.replace(re, by); return w === w.toUpperCase() ? r.toUpperCase() : r; }
  return w;
}
function objSingular(nome) {
  let prep = false;
  return String(nome || '').split(/(\s+|\/|\(|\))/).map(t => {
    if (/^(\s+|\/|\(|\))$/.test(t) || !t) { if (t === '(') prep = true; return t; }
    const low = normObj(t); if (['de', 'da', 'do', 'das', 'dos', 'com', 'sem', 'para', 'em', 'a', 'e', 'ou'].includes(low)) { prep = low !== 'e' && low !== 'ou'; return t; }
    if (prep || /\d/.test(t)) return t; return objSingPal(t);
  }).join('');
}
const OBJ_NAO = new Set(['pedido', 'pedidos', 'recolha', 'recolhas', 'recolher', 'lixo', 'lixos', 'residuo', 'residuos', 'municipe', 'municipes', 'para', 'que', 'quer', 'querem', 'precisa', 'precisam', 'solicita', 'solicitam', 'favor', 'varios', 'varias', 'diversos', 'diversas', 'etc', 'outros', 'outras', 'coisas', 'tem', 'pretende', 'porque', 'pois', 'morada', 'telefone', 'contacto']);
/* devolve o motivo quando o texto não parece o nome de um objeto ('' quando parece) */
function objInvalido(nome) {
  const bare = String(nome || '').replace(/\([^)]*\)/g, '').trim();
  const words = bare.split(/[\s/-]+/).filter(w => w && !['de', 'da', 'do', 'das', 'dos', 'e', 'com', 'sem', 'em'].includes(normObj(w)));
  const nao = words.find(w => OBJ_NAO.has(normObj(w)));
  if (nao) return `«${nao}» não faz parte do nome de um objeto. Escreva só o objeto (ex.: Sofá, Colchão); as informações sobre o pedido vão para «Outros detalhes do pedido».`;
  if (bare.length > 40 || words.length > 4) return 'O nome do objeto deve ser curto (até 4 palavras e 40 caracteres). Informações sobre o pedido vão para «Outros detalhes do pedido».';
  if (/[.?!:]/.test(bare) || /\d/.test(bare)) return 'O nome do objeto não pode ter números nem pontuação de frase. A quantidade escreve-se à frente (ex.: 3 cadeiras).';
  return '';
}
/* regra 2: objetos parecidos já na lista (grafia próxima ou palavra principal igual) */
function objDist(a, b) { if (Math.abs(a.length - b.length) > 2) return 9; const d = Array.from({length: b.length + 1}, (_, j) => j); for (let i = 1; i <= a.length; i++) { let prev = d[0]; d[0] = i; for (let j = 1; j <= b.length; j++) { const t = d[j]; d[j] = Math.min(d[j] + 1, d[j - 1] + 1, prev + (a[i - 1] === b[j - 1] ? 0 : 1)); prev = t; } } return d[b.length]; }
function objParecidos(nome, max = 4) {
  const k = objChave(nome).replace(/-/g, ' '); if (k.length < 3) return [];
  const kw = k.split(' ').filter(w => w.length >= 4);
  return residuosLista().map(x => { const c = objChave(x).replace(/-/g, ' '), cw = c.split(' ');
    const sc = c === k ? 9 : objDist(c, k) <= (k.length > 6 ? 2 : 1) ? 3 : cw[0] && kw[0] && objDist(cw[0], kw[0]) <= 1 ? 2 : kw.some(w => cw.includes(w)) ? 1 : 0; return [x, sc]; })
    .filter(([, sc]) => sc > 0 && sc < 9).sort((a, b) => b[1] - a[1] || a[0].localeCompare(b[0], 'pt')).slice(0, max).map(e => e[0]);
}
function objResiduo(nome) { const k = objChave(nome); return residuosLista().find(x => objChave(x) === k) || ''; }
/* separa o texto escrito em objetos: vírgulas, pontos e vírgulas, mudanças de linha e « e »; o número à frente é a quantidade */
function objSeparar(txt) {
  return objPartir(txt).flatMap(p => p.split(OBJ_E)).map(p => p.replace(/^[\s.\-–—•*:]+|[\s.\-–—•*:]+$/g, '')).filter(Boolean).map(p => {
    let qtd = 1; const m = p.match(/^(\d{1,3})\s*(?:[x×]\s*)?(.+)$/i);
    if (m) { qtd = Math.max(1, +m[1]); p = m[2]; }
    else { const w = p.split(/\s+/), n = OBJ_NUM[normObj(w[0])]; if (n && w.length > 1) { qtd = n; p = w.slice(1).join(' '); } }
    p = p.replace(/^(?:de|da|do|das|dos)\s+/i, '').replace(/\s+/g, ' ').trim().slice(0, 60); if (!p) return null;
    const existe = objResiduo(p), sg = objSingular(p), nome = existe || sg[0].toUpperCase() + sg.slice(1);
    return {nome, qtd: Math.min(999, qtd), existe: !!existe, nr: existe ? '' : naoRecolhido(nome), erro: existe ? '' : objInvalido(p), parecidos: existe ? [] : objParecidos(nome, 3)};
  }).filter(Boolean).reduce((acc, o) => { const j = acc.find(x => objChave(x.nome) === objChave(o.nome)); if (j) j.qtd = Math.min(999, j.qtd + o.qtd); else acc.push(o); return acc; }, []);
}
/* os mais pedidos: contagem dos resíduos nos pedidos carregados; completa com a ordem da lista */
function objMaisPedidos(max = 12) {
  const lista = residuosLista(), conta = new Map();
  (DB.d.agend || []).forEach(r => objParse(r.objetos).itens.forEach(i => { const n = objResiduo(i.nome); if (n) conta.set(n, (conta.get(n) || 0) + i.qtd); }));
  const top = [...conta.entries()].sort((a, b) => b[1] - a[1]).map(e => e[0]).slice(0, max);
  const base = (Array.isArray(DB.d.config.residuos) ? DB.d.config.residuos : DEFAULT_CONFIG.residuos).map(x => String(x || '').trim()).filter(x => x && lista.includes(x));
  for (const x of base) { if (top.length >= max) break; if (!top.includes(x)) top.push(x); }
  return top;
}
function objPickHtml(f) {
  /* pedidos antigos: o texto livre que vinha junto dos objetos passa para os outros detalhes do pedido */
  const {itens, det} = objParse(f.objetos);
  if (det) { f.obs = [String(f.obs || '').trim(), det].filter(Boolean).join('\n'); f.objetos = objTexto(itens); }
  return `<textarea id="f_objetos" hidden>${esc(f.objetos || '')}</textarea><div class="objp" id="objPick">
    <div><div class="objt">Objetos do pedido <span class="objn0" id="objTot">0</span></div><div class="objsel" id="objSel"></div></div>
    <div class="objadd"><div class="objt">Lista de objetos <span class="hint" style="margin:0;text-transform:none;letter-spacing:0;font-weight:400">— clique no objeto para o acrescentar (um clique por unidade)</span></div>
      <div class="objbi">${ic('search')}<input class="in" id="objBusca" placeholder="Procurar na lista (ex.: sofá, colchão)…" autocomplete="off"></div>
      <div class="objc objlista" id="objCat"></div>
      <div class="objfim" id="objFim"></div>
    </div>
  </div>`;
}
function objMudar(itens) {
  const ta = $('#f_objetos'); if (!ta) return;
  ta.value = objTexto(itens); $('#objPick')?.classList.remove('bad'); coletar(); objRender();
}
function objJuntar(nome, qtd = 1) {
  const {itens} = objParse($('#f_objetos').value);
  const i = itens.find(x => objChave(x.nome) === objChave(nome));
  if (i) i.qtd = Math.min(999, i.qtd + qtd); else itens.push({nome, qtd: Math.min(999, qtd)});
  N.objUlt = objChave(nome); objMudar(itens);
}
/* objeto que não está na lista: janela própria, um objeto de cada vez, com as regras e os parecidos */
function objNovoDlg(sugestao = '') {
  const ini = objPartir(sugestao)[0] || '', pre = ini.replace(/^\d{1,3}\s*(?:[x×]\s*)?/i, '').trim(), q0 = (ini.match(/^(\d{1,3})/) || [])[1];
  const m = modal({title: 'Adicionar novo objeto', body: `<p class="muted" style="margin-top:0">Escreva <b>só o nome de um objeto</b> (ex.: Desumidificador). Informações sobre o pedido vão para «Outros detalhes do pedido».${Session.user?.isAdministrator ? '' : ' O objeto novo fica também na lista, por rever pelos administradores.'}</p>
      <div class="objnovo"><div class="f"><label for="onNome">Nome do objeto</label><input class="in" id="onNome" maxlength="60" value="${esc(pre)}" autocomplete="off"></div>
      <div class="f"><label for="onQtd">Quantidade</label><span class="qty"><button type="button" data-nq="-1" aria-label="Menos">−</button><input id="onQtd" inputmode="numeric" value="${Math.max(1, Math.min(999, +q0 || 1))}"><button type="button" data-nq="1" aria-label="Mais">+</button></span></div></div>
      <div id="onInfo" class="mt12"></div>`,
    actions: [{label: 'Cancelar'}, {label: 'Adicionar ao pedido', cls: 'pri', icon: 'plus', onClick: async close => {
      const v = estado(); if (!v.nome) { $('#onNome', m.ov).focus(); return toast('Escreva o nome do objeto.', 'warn'); }
      if (v.erro) return toast(v.erro, 'warn', 8000);
      if (!v.existe && v.nr && !await confirmDlg(`«${esc(v.nome)}» parece corresponder a <b>${esc(v.nr)}</b>, que consta da lista de resíduos que <b>não são recolhidos</b> pela Câmara.<br><br>Adicionar mesmo assim?`, {ok: 'Adicionar', title: 'Resíduo não recolhido'})) return;
      close(); objJuntar(v.nome, v.qtd);
      if (v.existe) return toast(`«${v.nome}» já estava na lista e foi acrescentado ao pedido.`);
      try { const n = await DB.addResiduo(v.nome) || v.nome; toast(`«${n}» foi acrescentado ao pedido e à lista de objetos${Session.user?.isAdministrator ? '' : ' (fica por rever pelos administradores)'}.`); }
      catch (e) { toast(`«${v.nome}» ficou no pedido, mas não foi possível acrescentá-lo à lista: ${e.message || e}`, 'warn', 8000); }
      objRender();
    }}]});
  const btnOk = $$('.mf .btn', m.ov).pop();
  function estado() {
    const raw = $('#onNome', m.ov).value.replace(/\s+/g, ' ').trim(), qtd = Math.max(1, Math.min(999, parseInt($('#onQtd', m.ov).value, 10) || 1));
    if (!raw) return {nome: '', qtd};
    const ex = objResiduo(raw), sg = objSingular(raw), nome = ex || sg[0].toUpperCase() + sg.slice(1);
    const erro = ex ? '' : (objPartir(raw).length > 1 ? 'Escreva um objeto de cada vez. Depois de adicionar este, pode acrescentar outro.' : objInvalido(raw));
    return {nome, qtd, existe: !!ex, erro, nr: ex ? '' : naoRecolhido(nome), parecidos: ex ? [] : objParecidos(nome)};
  }
  const desenhar = () => {
    const v = estado(), info = $('#onInfo', m.ov);
    info.innerHTML = !v.nome ? '' : v.existe ? `<div class="al ok">${ic('check')}<div>«${esc(v.nome)}» já existe na lista — é esse que será acrescentado.</div></div>`
      : v.erro ? `<div class="objerr">${ic('alert')}<div>${esc(v.erro)}</div></div>`
      : `${v.parecidos.length ? `<div class="objpp" style="padding:0 0 8px">Já existe na lista? ${v.parecidos.map(x => `<button type="button" data-onpar="${esc(x)}">${esc(x)}</button>`).join('')}</div>` : ''}<div class="hint" style="margin:0">Será criado o objeto <b>${esc(v.nome)}</b>${v.nr ? ` — <span style="color:var(--warn)">parece corresponder a «${esc(v.nr)}», que não é recolhido</span>` : ''}.</div>`;
    $$('[data-onpar]', info).forEach(b => b.onclick = () => { $('#onNome', m.ov).value = b.dataset.onpar; desenhar(); });
    if (btnOk) btnOk.disabled = !v.nome || !!v.erro;
  };
  $('#onNome', m.ov).addEventListener('input', desenhar);
  $('#onNome', m.ov).addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); if (btnOk && !btnOk.disabled) btnOk.click(); } });
  $$('[data-nq]', m.ov).forEach(b => b.onclick = () => { const i = $('#onQtd', m.ov); i.value = Math.max(1, Math.min(999, (parseInt(i.value, 10) || 1) + +b.dataset.nq)); });
  desenhar();
}
function objRender() {
  const sel = $('#objSel'), cat = $('#objCat'); if (!sel || !cat) return;
  const {itens} = objParse($('#f_objetos').value);
  $('#objTot').textContent = itens.reduce((a, i) => a + i.qtd, 0);
  sel.innerHTML = itens.length ? itens.map((i, k) => `<div class="objr${N.objUlt && objChave(i.nome) === N.objUlt ? ' novo' : ''}"><span class="objnm">${esc(i.nome)}</span>
      <span class="qty"><button type="button" data-oq="-1" data-ok="${k}" title="Menos" aria-label="Menos">−</button><input inputmode="numeric" data-oi="${k}" value="${i.qtd}" aria-label="Quantidade de ${esc(i.nome)}"><button type="button" data-oq="1" data-ok="${k}" title="Mais" aria-label="Mais">+</button></span>
      <button type="button" class="ibtn" data-od="${k}" title="Retirar do pedido">${ic('x')}</button></div>`).join('')
    : '<div class="objvazio">Ainda sem objetos. Escolha na lista abaixo.</div>';
  N.objUlt = null;
  const q = $('#objBusca')?.value || '', nq = normObj(q), kq = objChave(q);
  const lista = [...residuosLista()].sort((a, b) => a.localeCompare(b, 'pt')), qtdDe = nome => itens.find(i => objChave(i.nome) === objChave(nome))?.qtd || 0;
  const chip = x => { const n = qtdDe(x); return `<button type="button" class="${n ? 'sel' : ''}" data-oa="${esc(x)}">${n ? `<b>${n}×</b> ` : ''}${esc(x)}</button>`; };
  const achados = nq ? lista.filter(x => normObj(x).includes(nq) || objChave(x).includes(kq)) : lista;
  const par = nq && !achados.length ? objParecidos(q) : [];
  cat.innerHTML = achados.length ? achados.map(chip).join('')
    : `<div class="objsem">Nenhum objeto da lista corresponde a «${esc(q.trim())}».${par.length ? ` Parecidos: ${par.map(chip).join('')}` : ''}</div>`;
  $('#objFim').innerHTML = `<span>${nq ? `${achados.length} de ${lista.length} objetos.` : `${lista.length} objetos na lista.`} Não encontra o objeto?</span><button type="button" class="btn sm" data-onovo>${ic('plus')}Adicionar novo objeto</button>`;
  const ler = () => objParse($('#f_objetos').value).itens;
  $$('[data-oq]', sel).forEach(b => b.onclick = () => { const it = ler(), i = it[+b.dataset.ok]; i.qtd = Math.max(0, Math.min(999, i.qtd + +b.dataset.oq)); objMudar(it.filter(x => x.qtd > 0)); });
  $$('[data-oi]', sel).forEach(inp => inp.onchange = () => { const it = ler(), v = parseInt(inp.value, 10); it[+inp.dataset.oi].qtd = isNaN(v) ? 1 : Math.max(0, Math.min(999, v)); objMudar(it.filter(x => x.qtd > 0)); });
  $$('[data-od]', sel).forEach(b => b.onclick = () => { const it = ler(); it.splice(+b.dataset.od, 1); objMudar(it); });
  $$('[data-oa]', cat).forEach(b => b.onclick = () => objJuntar(b.dataset.oa));
  $('[data-onovo]', $('#objFim')).onclick = () => objNovoDlg(achados.length ? '' : q.trim());
}
function objLigar() {
  if (!$('#objPick')) return;
  $('#objBusca').addEventListener('input', objRender);
  /* Enter só escolhe quando a pesquisa deixa um único objeto; não cria objetos */
  $('#objBusca').addEventListener('keydown', e => {
    if (e.key !== 'Enter') return; e.preventDefault();
    const b = $$('#objCat [data-oa]'); if (b.length === 1) { objJuntar(b[0].dataset.oa); $('#objBusca').value = ''; objRender(); $('#objBusca').focus(); }
    else if (!b.length) objNovoDlg($('#objBusca').value.trim());
  });
  $('#f_obs')?.addEventListener('input', coletar);
  objRender();
}
/* limpeza da lista de resíduos (configurações): separa frases em objetos, tira quantidades e junta repetidos */
function residuosLimpeza() {
  const atual = residuosLista(), nova = [], mudou = [];
  const junta = nome => { nome = objSingular(nome); const k = objChave(nome); if (!k) return null; const j = nova.find(x => objChave(x) === k); if (j) return j; nova.push(nome); return nome; };
  /* primeiro os nomes que já estão limpos, para ficarem com a grafia que têm */
  const limpo = x => objSeparar(x).length === 1 && objSeparar(x)[0].qtd === 1 && !/^\s*\d/.test(x) && objPartir(x).length === 1;
  atual.filter(limpo).forEach(x => { const j = nova.find(y => objChave(y) === objChave(objSingular(x))), r = junta(x); if (r !== x) mudou.push({de: x, para: [r], junto: !!j}); });
  atual.filter(x => !limpo(x)).forEach(x => {
    const partes = objPartir(x).flatMap(p => p.split(/\s+e\s+(?![^(]*\))/i)).map(p => p.trim()).filter(Boolean).map(p => {
      p = p.replace(/^(\d{1,3})\s*(?:[x×]\s*)?/i, '').replace(/^(?:um|uma|dois|duas|tr[eê]s|quatro|cinco|seis|sete|oito|nove|dez)\s+/i, '').replace(/^(?:de|da|do|das|dos)\s+/i, '').replace(/^[\s.\-–—•*:]+|[\s.\-–—•*:]+$/g, '').replace(/\s+/g, ' ').trim().slice(0, 60);
      return p ? p[0].toUpperCase() + p.slice(1) : '';
    }).filter(Boolean);
    mudou.push({de: x, para: [...new Set(partes.map(junta).filter(Boolean))]});
  });
  return {nova: nova.sort((a, b) => a.localeCompare(b, 'pt')), mudou, antes: atual.length};
}
/* chave para juntar moradas iguais escritas de forma diferente (TRV/Travessa, vírgulas, «de/da/do») */
function chaveMorada(morada) {
  const sem = normRua(String(morada || '').replace(/\b9\d{3}\s*[-–]\s*\d{3}\b/g, ' '), true).split(' ');
  return sem.map(w => (normRua(w + ' 1', false)) || w).filter(w => w && !['de', 'da', 'do', 'das', 'dos', 'e', 'funchal'].includes(w)).join(' ');
}
async function freguesiaPelaMorada() {
  const hint = $('#fregHint'); if (!hint || N.bdp || N.tol) return;
  const base = 'Só são agendadas recolhas no concelho do Funchal.';
  const morada = $('#f_morada')?.value || '', sel = $('#f_freguesia');
  const pronto = (cls, html) => { hint.className = 'hint' + (cls ? ' ' + cls : ''); hint.innerHTML = html; };
  if (foraDoFunchal(morada)) { $('#f_morada').classList.add('bad'); return pronto('err', `${ic('x')} Esta morada fica fora do concelho do Funchal${codigoPostal(morada) ? ` (código postal ${esc(codigoPostal(morada))})` : ''}: o pedido não pode ser agendado.`); }
  const rua = normRua(morada, false);
  if (rua.split(' ').length < 2 || rua.length < 6) return pronto('', base);
  const ent = N.moradaEnt && N.moradaEnt.nif === digits(N.f.nif) ? N.moradaEnt.lista.find(a => normRua(a.morada, false) === rua) : null;
  if (ent && ent.fora) { $('#f_morada').classList.add('bad'); return pronto('err', `${ic('x')} Segundo a base de Entidades, esta morada fica fora do concelho do Funchal: o pedido não pode ser agendado.`); }
  if (ent && ent.freguesia) {
    if (!sel.value || sel.value === N.fregAuto) { sel.value = ent.freguesia; sel.classList.remove('bad'); N.fregAuto = ent.freguesia; coletar(); campanhaFreguesiaHint(); moradasSugeridas(); }
    return pronto(sel.value === ent.freguesia ? 'ok' : 'err', sel.value === ent.freguesia ? `${ic('check')} Freguesia identificada pela base de Entidades: ${esc(ent.freguesia)}.` : `Atenção: na base de Entidades esta morada é da freguesia ${esc(ent.freguesia)}. Confirme a freguesia.`);
  }
  const pedido = N.fregPedido = (N.fregPedido || 0) + 1;
  let dados = [];
  try { dados = (await DB.query({q: rua.split(' ').slice(1).sort((x, y) => y.length - x.length)[0] || rua, per_page: 200, list: 1})).data || []; } catch (e) { return pronto('', base); }
  if (pedido !== N.fregPedido || !hint.isConnected || normRua($('#f_morada').value, false) !== rua) return;
  const cont = {};
  dados.filter(r => r.morada && FREGUESIAS.includes(r.freguesia) && normRua(r.morada, false) === rua).forEach(r => { cont[r.freguesia] = (cont[r.freguesia] || 0) + 1; });
  const lista = Object.entries(cont).sort((a, b) => b[1] - a[1]); const total = lista.reduce((s, x) => s + x[1], 0);
  if (!lista.length) return pronto('', `${base} Rua sem pedidos anteriores: selecione a freguesia.`);
  const [fr, n] = lista[0];
  if (n / total >= 0.8) {
    if (!sel.value || sel.value === N.fregAuto) { sel.value = fr; sel.classList.remove('bad'); N.fregAuto = fr; coletar(); campanhaFreguesiaHint(); moradasSugeridas(); }
    return pronto(sel.value === fr ? 'ok' : 'err', sel.value === fr ? `${ic('check')} Freguesia identificada pela morada: ${esc(fr)} (${total} pedido${total > 1 ? 's' : ''} anterior${total > 1 ? 'es' : ''} nesta rua).` : `Atenção: os pedidos anteriores nesta rua são da freguesia ${esc(fr)}. Confirme a freguesia.`);
  }
  pronto('', `Esta rua abrange mais de uma freguesia: ${lista.map(([f, c]) => `${esc(f)} (${c})`).join(', ')}. Confirme a freguesia com o munícipe.`);
}
function validarCampos(f) {
  const obrig = {nif: 'NIF', canal: 'Canal', nome: 'Nome', telefone: 'Telefone', morada: 'Morada', freguesia: 'Freguesia', objetos: 'Objetos para recolha'};
  if (N.bdp) delete obrig.canal;
  const falta = Object.keys(obrig).filter(k => !String(f[k] || '').trim());
  falta.forEach(k => { const el = $('#f_' + k); if (el) el.classList.add('bad'); });
  if (falta.includes('objetos')) $('#objPick')?.classList.add('bad');
  if (!N.bdp && f.freguesia && !FREGUESIAS.includes(f.freguesia)) { $('#f_freguesia')?.classList.add('bad'); falta.push('Freguesia'); }
  return falta.map(k => obrig[k] || k);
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
  const entFora = N.moradaEnt && N.moradaEnt.nif === digits(f.nif) && N.moradaEnt.lista.some(a => a.fora && normRua(a.morada, false) === normRua(f.morada, false));
  if (!N.bdp && (foraDoFunchal(f.morada) || entFora)) { $('#f_morada')?.classList.add('bad'); $('#f_morada')?.focus(); return toast('A morada indicada fica fora do concelho do Funchal. Este serviço só é prestado no Funchal: o pedido não pode ser agendado.', 'err', 9000); }
  const falta = validarCampos(f);
  if (falta.length) return toast('Preencha os campos assinalados a vermelho. Estes são de preenchimento obrigatório.', 'warn');
  if (f.canal !== CANAL_FA) f.codigo = '';
  const temCodigo = !!String(f.codigo || '').trim(), cod = temCodigo ? formatarCodigo(f.codigo) : '';
  if (temCodigo && !cod) { $('#f_codigo').classList.add('bad'); return toast('O código Funchal Alerta não é válido.', 'warn'); }
  const nif = digits(f.nif);
  if (nif.length !== 9 && !await confirmDlg(`O NIF indicado (${esc(f.nif)}) não tem 9 dígitos. Gravar mesmo assim?`, {ok: 'Gravar'})) return;
  const duplicates = cod && cod !== 'TOLERÂNCIA' && !/^FNC-0+-/.test(cod) ? await DB.query({code: cod, per_page: 200, list: 1}) : {data: []};
  const dup = duplicates.data.filter(r => r.id !== N.hold && ativo(r));
  if (dup.length && !await confirmDlg(`Já existe um agendamento activo com o código <b>${esc(cod)}</b> (${dup.map(r => `${fmtY(r.data)} ${esc(r.horario)}`).join(', ')}). Agendar mesmo assim?`, {ok: 'Agendar'})) return;
  if (!String(f.email || '').trim() && !await semEmailDlg(f.telefone)) return;
  const r = await confirmarHold(); if (!r) return;
  const dados = {nif: nif || f.nif.trim(), canal: f.canal || '', nome: f.nome.trim(), telefone: f.telefone.trim(), email: f.email.trim(), morada: f.morada.trim(), freguesia: f.freguesia, objetos: f.objetos.trim(), obs: String(f.obs || '').trim(), codigo: cod || 'Pedido', codigoFA: cod, dataRegisto: nowStr(), utilizador: Session.login, sid: null, ate: null};
  const extras = N.extra.map(id => DB.get('agend', id));
  if (!N.bdp) dados.conditions_informed = f.conditions_informed;
  if (extras.length) dados.grupo = r._c;
  if (N.excecao) dados.excecao = N.excecao;
  [r, ...extras].forEach(x => { Object.assign(x, dados); addHist(x, `Agendado em ${tsH()} por ${Session.login}${extras.length ? ` (${N.bdp ? 'Banco de Portugal, ' : ''}${intervalo([r, ...extras].map(y => y.horario))})` : ''}${N.excecao ? ' (horário de exceção)' : ''}`); DB.stamp(x); }); DB.save();
  if (!await DB.persist()) return;
  N.excecao = '';
  N.done = r.id; N.hold = null; N.extra = []; clearInterval(N.refresh);
  toast('Agendamento registado com sucesso!'); VIEWS.novo(); renderNav();
  notificarMunicipe(r.id, 'confirmed');
}
/* depois de agendar, reagendar ou cancelar: com email abre logo «Enviar email» com o modelo correspondente
   (confirmação, reagendamento ou cancelamento) para rever, editar e confirmar; sem email, só o SMS, se estiver ativo */
function notificarMunicipe(id, event) {
  const r = DB.get('agend', id) || {};
  if (String(r.email || '').trim()) return Session.user?.canSendNotifications ? CigmaEmails.offer(id, event) : CigmaNotifications.offer(id, event);
  if (DB.d.config.smsAtivo) return CigmaNotifications.offer(id, event, true);
}
/* email em falta: avisa que a confirmação não segue por email e deve seguir por SMS */
function semEmailDlg(telefone) {
  return new Promise(res => {
    const m = modal({title: `${ic('alert')}&nbsp; Pedido sem email`, body: `
      <div class="al warn" style="margin:0">${ic('alert')}<div><b>O campo Email não foi preenchido.</b>Sem email não é possível enviar a confirmação do agendamento por email.</div></div>
      <p class="mt12" style="margin-bottom:0">Pergunte ao munícipe se tem email. Se não tiver, pode concluir o registo${DB.d.config.smsAtivo ? `: a <b>confirmação deve seguir por SMS</b> para o telefone <b>${esc(telefone || '—')}</b>` : ' sem email'}.</p>`,
      actions: [{label: 'Indicar o email', onClick: c => { c(); res(false); const el = $('#f_email'); if (el) { el.classList.add('bad'); el.focus(); } }},
        {label: 'Concluir sem email', cls: 'pri', onClick: c => { c(); res(true); }}]});
    $('[data-x]', m.ov).addEventListener('click', () => res(false));
  });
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
  /* a reserva fica válida até às 22h00 de hoje; exige o nome e o contacto da pessoa */
  const limite = new Date(); limite.setHours(22, 0, 0, 0);
  if (Date.now() >= limite.getTime()) return toast('As reservas só podem ser feitas até às 22h00. Agende o pedido ou escolha outro dia.', 'warn', 8000);
  coletar();
  const m = modal({title: `${ic('clock')}&nbsp; Reservar horário`, body: `
    <div class="al warn" style="margin-bottom:14px">${ic('alert')}<div><b>Informe o munícipe</b>A reserva mantém-se apenas até às <span style="font-weight:700">22h00 de hoje</span> (${fmtY(hoje())}). Se não for confirmada até lá, é anulada automaticamente e, num próximo contacto, poderá ser necessário escolher outro dia ou horário.</div></div>
    <div class="fg"><div class="f full"><label>Nome da pessoa *</label><input class="in" id="rvNome" value="${esc(N.f.nome || '')}" maxlength="160" autocomplete="off"></div>
      <div class="f full"><label>Contacto *</label><input class="in" id="rvTel" value="${esc(N.f.telefone || '')}" maxlength="60" inputmode="tel" placeholder="Telefone ou email"></div></div>
    <div class="hint mt8">A reserva não configura um agendamento. Os restantes dados do formulário não são guardados. Qualquer utilizador pode dar continuidade ou eliminar a reserva em «Reservas ativas».</div>`,
    actions: [{label: 'Cancelar'}, {label: 'Reservar até às 22h00', cls: 'pri', icon: 'clock', onClick: async close => {
      const nome = $('#rvNome', m.ov).value.trim(), contacto = $('#rvTel', m.ov).value.trim();
      if (!nome || !contacto) { toast('Indique o nome e o contacto da pessoa.', 'warn'); return; }
      close();
      const r = await confirmarHold(); if (!r) return;
      const agora = nowStr();
      const extras = N.extra.map(id => DB.get('agend', id));
      [r, ...extras].forEach(x => { Object.assign(x, {codigo: 'Reserva', utilizador: Session.login, dataRegisto: agora, ate: null, reservaNome: nome, reservaContacto: contacto}, extras.length ? {grupo: r._c, bdp: N.bdp} : {}); DB.stamp(x); }); DB.save();
      if (!await DB.persist()) return;
      N.hold = null; N.extra = []; N.f = {}; clearInterval(N.refresh);
      modal({title: 'Reserva efetuada', body: `<div class="al ok" style="margin-bottom:12px">${ic('check')}<div><b>${fmtY(r.data)} · ${esc(horarioTxt(r))}</b>Reservado para ${esc(nome)} (${esc(contacto)}).</div></div>
        <p style="margin:0 0 8px">A reserva é válida até às <b>22h00 de hoje</b>. Se não for confirmada até lá, é anulada automaticamente.</p>
        <p class="muted" style="margin:0">Para concluir o agendamento, qualquer utilizador pode usar «Continuar» em «Reservas ativas», por baixo do calendário.</p>`, actions: [{label: 'OK', cls: 'pri'}]});
      abrirNovo({novo: true}); UI.view = 'novo'; render();
    }}]});
  setTimeout(() => $('#rvNome', m.ov)?.focus(), 50);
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
  const g = grupoDe(r0).filter(x => x.codigo === 'Reserva'); const r = g[0]; const bdp = !!r.bdp; const quem = {nome: r.reservaNome || '', telefone: r.reservaContacto || ''};
  g.forEach(x => { Object.assign(x, {codigo: 'A agendar', sid: SID, ate: Date.now() + HOLD_MIN * 60e3, grupo: null, bdp: null}); DB.stamp(x); }); DB.save();
  if (!await DB.persist()) return;
  UI.prev = {view: UI.view, params: UI.params}; UI.view = 'novo'; UI.params = {};
  Object.assign(N, {f: bdp ? {nif: BDP.nif, nome: 'Banco de Portugal', morada: 'Avenida Arriaga', freguesia: 'Sé', objetos: 'Diversos', codigo: '', telefone: '291 202 470'} : quem, tol: false, tolDia: true, done: null, alterar: false});
  abrirNovo({hold: r.id, extra: g.slice(1).map(x => x.id), bdp}); render();
}
function novoConcluido() {
  const r = DB.get('agend', N.done);
  if (!r) { N.done = null; return VIEWS.novo(); }
  const tol = estadoDe(r) === 'Tolerância';
  const resumo = tol ? '' : `Remoção a pedido agendada\nData: ${fmtY(r.data)} (${diaSemana(r.data)})\nHorário: ${horarioTxt(r)}\nPedido n.º: ${numeroPedido(r)}${codigoFA(r) ? `\nCódigo Funchal Alerta: ${codigoFA(r)}` : ''}\nNome: ${r.nome}\nMorada: ${r.morada} - ${r.freguesia}\nObjetos: ${r.objetos}`;
  $('#view').innerHTML = `
    <div class="head"><div><h1 class="h">Novo pedido</h1></div></div>
    <div class="card" style="max-width:760px"><div class="cb">
      <div class="al ok" style="margin-bottom:16px">${ic('check')}<div><b>${tol ? 'Tolerância registada' : 'Agendamento registado com sucesso!'}</b>${cap(diaSemana(r.data))}, ${fmtY(r.data)} · ${esc(horarioTxt(r))}${tol ? '' : ` · Pedido n.º <b>${esc(numeroPedido(r))}</b>`}</div></div>
      ${tol ? '' : `<dl class="kv">${r.canal ? `<dt>Canal</dt><dd>${esc(r.canal)}</dd>` : ''}${codigoFA(r) ? `<dt>Código Funchal Alerta</dt><dd>${esc(codigoFA(r))}</dd>` : ''}<dt>Nome</dt><dd>${esc(r.nome)}</dd><dt>NIF</dt><dd>${esc(fmtNif(r.nif))}</dd><dt>Telefone</dt><dd>${esc(r.telefone)}</dd><dt>Email</dt><dd>${r.email ? esc(r.email) : '<span class="muted">Sem email</span>'}</dd><dt>Morada</dt><dd>${esc(r.morada)} - ${esc(r.freguesia)}</dd><dt>Objetos</dt><dd>${esc(r.objetos)}</dd>${r.obs ? `<dt>Outros detalhes do pedido</dt><dd>${esc(r.obs)}</dd>` : ''}</dl>`}
      ${!tol && !r.email && DB.d.config.smsAtivo ? `<div class="al warn mt12">${ic('alert')}<div><b>Munícipe sem email</b>A confirmação do agendamento deve seguir por SMS para o telefone <strong>${esc(r.telefone)}</strong>.<div class="mt8"><button class="btn sm pri" id="cSms">Enviar SMS de confirmação</button></div></div></div>` : ''}
      ${avisoFolha(r.data) ? `<div class="al warn mt12">${ic('alert')}<div>${avisoFolha(r.data)}</div></div>` : ''}
      <div class="row mt16">${tol ? '' : `<button class="btn" id="cCopy">${ic('copy')}Copiar resumo</button>`}<button class="btn" id="cAbrir">${ic('file')}Abrir registo</button><span style="flex:1"></span><button class="btn" id="cAgenda">${ic('cal')}Ver na Agenda</button><button class="btn pri" id="cNovo">${ic('plus')}Novo pedido</button></div>
    </div></div>`;
  if ($('#cCopy')) $('#cCopy').onclick = () => copyText(resumo);
  if ($('#cSms')) $('#cSms').onclick = () => CigmaNotifications.offer(r.id, 'confirmed', true);
  $('#cAbrir').onclick = () => go('reg', {id: r.id});
  if ($('#cAgenda')) $('#cAgenda').onclick = () => go('agenda', {data: r.data});
  $('#cNovo').onclick = () => go('novo', {novo: true});
}
/* painel lateral: pedidos anteriores do NIF, notas, preços, regras */
function renderNovoSide() {
  const box = $('#nSide'); if (!box) return;
  if ($('.pgrid.p1')) return renderApoio(box);
  const c = DB.d.config; const n = digits(N.f.nif);
  const ant = N.previousNif === n ? N.previous || [] : [];
  /* passo 2: os mesmos cartões de apoio do passo 1, na mesma coluna */
  const apoio = cartoesApoio();
  box.innerHTML = `
    ${ant.length ? `<div class="card"><div class="ch">${ic('hist')}Pedidos anteriores deste NIF<span class="tag" style="margin-left:4px">${ant.length}</span>${ant[0].nome ? '<span class="sp"></span><button class="btn sm" id="sUsar">Usar dados</button>' : ''}</div><div class="cb mini" style="padding-top:4px;padding-bottom:4px">
      ${ant.slice(0, 5).map(r => `<a data-reg="${r.id}"><div class="mt">${fmtY(r.data)} · ${esc(r.horario)} ${badge(estadoDe(r))}</div><div class="ms">${esc(refVisivel(r))} · ${esc(r.objetos)}</div></a>`).join('')}</div></div>` : ''}
    ${apoio.cond}${apoio.precos}${apoio.regras}`;
  if ($('#sUsar')) $('#sUsar').onclick = () => { const a = ant[0]; coletar(); ['nome', 'telefone', 'email'].forEach(k => { if (a[k]) N.f[k] = a[k]; }); renderFormulario(); toast(`Dados preenchidos a partir do pedido de ${fmtY(a.data)}. Confirme a morada de recolha (sugestões abaixo do campo Morada).`); };
  $$('[data-reg]', box).forEach(el => el.onclick = () => abrirRegistoModal(el.dataset.reg));
  /* ecrãs largos: os preços ficam numa terceira coluna, sempre visível */
  bindApoio(box);
}
/* passo 1: coluna de apoio em cartões (condições principais, preços, regras) — os textos completos abrem numa janela */
const CONDICOES_RESUMO = [
  {t: 'warn', i: 'alert', x: 'É obrigatória a presença de uma pessoa no local, no dia e hora agendados, para efetuar o pagamento e apoiar a recolha de resíduos pesados ou volumosos.'},
  {t: 'info', i: 'euro', x: 'Pagamento por Multibanco, no local.'},
  {t: 'info', i: 'map', x: 'Resíduos colocados o mais perto possível do local onde a viatura vai parar.'},
  {t: 'neu', i: 'note', x: 'Identifique e quantifique os resíduos: tipos e quantidades exatas («vários sacos» não chega).'},
  {t: 'neu', i: 'check', x: 'Só são recolhidos os resíduos registados no pedido.'},
];
function textoApoio(k) {
  const c = DB.d.config;
  return {cond: ['Condições do serviço', c.txtNotas], nao: ['O que não é recolhido', c.txtNaoRecolhe], esp: ['Quantidades e especificidades', c.txtEspecificidades]}[k];
}
function abrirTextoApoio(k) {
  const [t, txt] = textoApoio(k);
  modal({title: esc(t), wide: true, body: `<div class="rich apoiotxt">${String(txt || '').trim() ? richHtml(txt) : '<span class="muted">Sem texto definido em Preços e regras.</span>'}</div>`, actions: [{label: 'Fechar', cls: 'pri'}]});
}
/* cartões de apoio (passos 1 e 2): condições principais, preços, regras */
function cartoesApoio(cls = '') {
  const c = DB.d.config; const p = +c.precoPart || 0, e = +c.precoEmp || 0;
  const regras = [['cond', 'Condições do serviço (completas)'], ['nao', 'O que não é recolhido'], ['esp', 'Quantidades e especificidades']].filter(([k]) => k === 'cond' || String(textoApoio(k)[1] || '').trim());
  return {
    cond: `<div class="card apoio"><div class="ach">Antes de agendar</div>
      <div class="acb">${CONDICOES_RESUMO.map(x => `<div class="cnd ${x.t}"><span class="cic">${ic(x.i)}</span><div>${x.x}</div></div>`).join('')}
        <button type="button" class="alink" data-apoio="cond">Ver condições completas ${ic('right')}</button></div></div>`,
    precos: `<div class="card apoio ${cls}" data-cardprecos="${esc(cls)}"><div class="ach">Tabela de preços · ${esc(c.precoAno)}</div>
      <div class="acb"><table class="prq"><thead><tr><th>Duração</th><th>Particulares</th><th>Empresas</th></tr></thead><tbody>
        ${['15 minutos', '30 minutos', '45 minutos', '1 hora'].map((t, i) => `<tr><td>${t}</td><td>${euro(p * (i + 1))}</td><td>${euro(e * (i + 1))}</td></tr>`).join('')}</tbody></table>
        <div class="hint" style="margin:0">Preços com IVA.</div></div></div>`,
    regras: `<div class="card apoio ${cls}"><div class="ach">Regras e ajuda</div>
      <div class="acb rl">${regras.map(([k, t]) => `<button type="button" class="rli" data-apoio="${k}"><span class="pl">+</span>${t}</button>`).join('')}
        ${c.linkOperadores ? `<a class="rli" data-oper href="${esc(c.linkOperadores)}" target="_blank" rel="noopener"><span class="pl">+</span>Operadores de gestão de resíduos ${ic('ext')}</a>` : ''}</div></div>`,
  };
}
const bindApoio = root => {
  $$('[data-apoio]', root).forEach(b => b.onclick = () => abrirTextoApoio(b.dataset.apoio));
  $$('[data-oper]', root).forEach(a => a.onclick = ev => { ev.preventDefault(); abrirOperadores(a.getAttribute('href')); });
};
/* janela de edição de preços (Preços e regras) */
function editarPrecos(depois) {
  const c = DB.d.config;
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
      Object.assign(DB.d.config, prices); close(); toast('Preços atualizados.'); if (depois) depois();
    }}]});
}
/* lista de operadores (Preços e regras e Novo pedido): informação + aviso antes de abrir — só para grandes quantidades ou resíduos que a Câmara não recolhe */
async function abrirOperadores(link) {
  if (!link) return;
  const ok = await confirmDlg(`<p style="margin:0 0 12px;color:var(--muted)">Lista de operadores externos a disponibilizar aos munícipes que necessitem de encaminhar grandes quantidades de resíduos, nomeadamente em situações de despejo de habitações, ou resíduos cuja recolha não é assegurada pelos serviços municipais.</p>
    <div class="al warn" style="margin:0 0 12px">${ic('alert')}<div><b style="margin:0">Atenção: estas empresas não fazem serviço de recolha.</b></div></div>
    <p style="margin:0 0 8px">Esta lista <b>não deve ser disponibilizada</b> em situações de <b>poucos resíduos</b> nem para resíduos que <b>podem ser recolhidos pelo serviço de Remoção a Pedido</b>.</p>
    <p style="margin:0">O munícipe só pode recorrer a estes operadores para <b>grandes quantidades de resíduos</b> (por exemplo, despejo de habitações) ou para <b>resíduos que a Câmara não pode recolher</b>.</p>`,
    {ok: 'Compreendi, abrir a lista', title: 'Operadores de gestão de resíduos'});
  if (ok) window.open(link, '_blank', 'noopener');
}
function renderApoio(box) {
  const k = cartoesApoio();
  box.innerHTML = k.cond + k.precos + k.regras;
  bindApoio(box);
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
  modal({title: numeroPedido(r) ? `Pedido n.º ${esc(numeroPedido(r))}` : `Registo ${r.id} · ${esc(refVisivel(r))}`, wide: true, body: fichaKV(r), actions: [{label: 'Fechar', cls: 'pri'}]});
}
function fichaKV(r) {
  return `<dl class="kv" style="grid-template-columns:150px 1fr">
    <dt>Estado</dt><dd>${badge(estadoDe(r))}</dd><dt>Data</dt><dd>${fmtY(r.data)} · ${esc(r.horario)}</dd><dt>N.º do pedido</dt><dd>${esc(numeroPedido(r)) || '—'}</dd>${r.canal ? `<dt>Canal</dt><dd>${esc(r.canal)}</dd>` : ''}${codigoFA(r) ? `<dt>Código Funchal Alerta</dt><dd>${esc(codigoFA(r))}</dd>` : ''}
    <dt>Nome</dt><dd>${esc(r.nome)}</dd><dt>NIF</dt><dd>${esc(fmtNif(r.nif))}</dd><dt>Telefone</dt><dd>${esc(r.telefone)}</dd><dt>Email</dt><dd>${esc(r.email)}</dd>
    <dt>Morada</dt><dd>${esc(r.morada)}${r.freguesia ? ' - ' + esc(r.freguesia) : ''}</dd><dt>Objetos</dt><dd>${esc(r.objetos)}</dd>${r.obs ? `<dt>Outros detalhes do pedido</dt><dd>${esc(r.obs)}</dd>` : ''}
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
  <div class="agl"><div class="card aglc">
    <div class="ch"><span class="tag" id="cqTipo"></span><span id="cqDia"></span><span class="sp"></span>
      <select class="in" id="cqPer" style="width:auto;min-height:32px"><option value="todos">Todas as datas</option><option value="futuros" ${CQ.periodo === 'futuros' ? 'selected' : ''}>De hoje em diante</option><option value="passados" ${CQ.periodo === 'passados' ? 'selected' : ''}>Anteriores a hoje</option></select>
      <button class="btn sm" id="cqCsv">${ic('down')}CSV</button><button class="btn sm" id="cqPdf">${ic('pdf')}PDF</button></div>
    <div class="ch" id="cqChips"></div>
    <div id="cqRes"></div>
  </div></div>`;
  ajustarAgenda();
  $('#cqPer').onchange = e => { CQ.periodo = e.target.value; CQ.page = 1; renderCRes(); };
  const exportRows = async () => (await consultaFiltrar()).rows;
  const cols = [['id', 'ID'], ['data', 'DATA'], ['horario', 'HORÁRIO'], ['numero', 'N.º PEDIDO'], ['canal', 'CANAL'], ['codigoFA', 'CÓDIGO FUNCHAL ALERTA'], ['estado', 'ESTADO'], ['nome', 'NOME'], ['nif', 'NIF'], ['telefone', 'TELEFONE'], ['email', 'EMAIL'], ['morada', 'MORADA'], ['freguesia', 'FREGUESIA'], ['objetos', 'OBJETOS PARA RECOLHA'], ['obs', 'OUTROS DETALHES'], ['dataRegisto', 'DATA DO REGISTO'], ['utilizador', 'UTILIZADOR'], ['servico', 'SERVIÇO EFETUADO?'], ['ordemTrabalho', 'N.º ORDEM DE TRABALHO'], ['motivo', 'MOTIVO'], ['historico', 'HISTÓRICO']];
  $('#cqCsv').onclick = async () => download(`remocoes_consulta_${hoje()}.csv`, toCSV(await exportRows(), cols.map(([k, l]) => ({label: l, get: r => k === 'estado' ? estadoDe(r) : k === 'data' ? fmtY(r.data) : k === 'dataRegisto' ? fmtDTs(r.dataRegisto) : k === 'numero' ? numeroPedido(r) : k === 'codigoFA' ? codigoFA(r) : r[k]}))), 'text/csv;charset=utf-8');
  $('#cqPdf').onclick = async () => {
    const rows = await exportRows();
    if (!rows.length) return toast('Não existem registos para exportar.', 'warn');
    const filtros = [CQ.q ? `Pesquisa: ${CQ.q}` : 'Todos os registos', CQ.estado ? `Estado: ${CQ.estado}` : '', CQ.periodo !== 'todos' ? (CQ.periodo === 'futuros' ? 'De hoje em diante' : 'Anteriores a hoje') : ''].filter(Boolean).join(' · ');
    const pdf = pdfTabela({titulo: 'Remoções a Pedido · Consulta', subtitulo: `${filtros} · ${rows.length} registo${rows.length === 1 ? '' : 's'} · Gerado em ${fmtDT(nowStr())} por ${Session.login || '—'}`,
      cols: [{l: 'Data', w: 52, g: r => fmtY(r.data)}, {l: 'Horário', w: 56, g: r => r.horario}, {l: 'N.º pedido', w: 78, g: r => [refVisivel(r), numeroPedido(r) ? codigoFA(r) : ''].filter(Boolean).join(' · ')}, {l: 'Nome', w: 150, g: r => r.nome}, {l: 'NIF', w: 52, g: r => r.nif},
        {l: 'Morada', w: 170, g: r => [r.morada, r.freguesia].filter(Boolean).join(' - ')}, {l: 'Objetos', w: 160, g: r => [r.objetos, r.obs].map(v => String(v || '').trim()).filter(Boolean).join(', ')}, {l: 'Estado', w: 66, g: r => estadoDe(r)}], rows});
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
    <div class="tw"><table class="t"><thead><tr><th>Data</th><th>Horário</th><th>N.º pedido</th><th>Nome</th><th>NIF</th><th>Morada</th><th>Objetos</th><th>Estado</th></tr></thead><tbody>
    ${pg.map(r => `<tr class="cl" data-reg="${r.id}"><td class="num"><b>${fmtY(r.data)}</b></td><td class="num mut">${esc(r.horario)}</td><td class="num">${esc(refVisivel(r))}${faHint(r)}</td><td class="wrap" title="${esc(r.nome)}">${esc(r.nome)}</td><td class="num mut">${esc(r.nif)}</td>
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
const RF = [['nif', 'NIF'], ['canal', 'Canal'], ['codigo', 'Código Funchal Alerta'], ['nome', 'Nome'], ['telefone', 'Telefone'], ['email', 'Email'], ['morada', 'Morada'], ['freguesia', 'Freguesia'], ['objetos', 'Objetos para recolha'], ['obs', 'Outros detalhes do pedido']];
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
  <div class="phead"><button class="btn ghost" id="rBack">${ic('left')}${esc(nomesV[prev.view] || 'Voltar')}</button><span class="idn">${esc(r.codigo === 'Reserva' || r.codigo === 'A agendar' ? 'Registo ' + r.id : numeroPedido(r) ? 'Pedido n.º ' + numeroPedido(r) : refVisivel(r))}</span>${badge(e)}${R.editing ? '<span class="ed">Em edição</span>' : ''}<span class="sp"></span>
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
            const v = k === 'codigo' ? codigoFA(r) : r[k] ?? '';
            const full = ['nome', 'objetos', 'obs'].includes(k) ? 'full' : '';
            const ctl = k === 'canal' ? selCanal('r_canal', v) : k === 'freguesia' ? `<select class="in" id="r_${k}"><option value=""></option>${FREGUESIAS.concat(v && !FREGUESIAS.includes(v) ? [v] : []).map(x => `<option ${x === v ? 'selected' : ''}>${esc(x)}</option>`).join('')}</select>`
              : k === 'objetos' || k === 'obs' ? `<textarea class="in" id="r_${k}" rows="${k === 'objetos' ? 3 : 2}">${esc(v)}</textarea>` : `<input class="in" id="r_${k}" value="${esc(v)}">`;
            const oculto = (k === 'codigo' && !codigoFA(r) && !(R.editing && r.canal === CANAL_FA)) || (k === 'obs' && !String(r.obs || '').trim()) ? 'hidden' : '';
            return `<div class="f ${full}" ${oculto}><label for="r_${k}">${l}</label>${ctl}</div>`; }).join('')}
        </div></fieldset></div></div>
    </div>
    <aside class="pside">
      <div class="card"><div class="ch">${ic('cal')}Agendamento</div><div class="cb"><dl class="kv">
        <dt>Data</dt><dd><b>${cap(diaSemana(r.data))}, ${fmtY(r.data)}</b></dd><dt>Horário</dt><dd><b>${esc(horarioTxt(r))}</b>${grupoDe(r).length > 1 ? `<div class="hint" style="margin:0">${r.nif === BDP.nif ? 'Banco de Portugal · ' : ''}${grupoDe(r).filter(x => x.data === r.data).length} horários</div>` : ''}</dd><dt>Estado</dt><dd>${badge(e)}${e === 'Reservado' ? ` <span class="hint" style="display:inline" data-exp="${expiraEm(r)}"></span>` : ''}</dd>
        <dt>Serviço efetuado?</dt><dd>${esc(r.servico) || '<span class="muted">—</span>'}</dd>${r.ordemTrabalho ? `<dt>N.º da Ordem de Trabalho</dt><dd><b>${esc(r.ordemTrabalho)}</b></dd>` : ''}<dt>Motivo</dt><dd>${esc(r.motivo) || '<span class="muted">—</span>'}</dd>
        <dt>Data do registo</dt><dd>${fmtDTs(r.dataRegisto) || '—'}</dd><dt>Utilizador</dt><dd>${esc(utilizadorNome(r.utilizador)) || '—'}</dd><dt>ID</dt><dd class="muted">${r.id}${r._acc ? ' · importado do Access' : ''}</dd></dl>
        ${['Agendado', 'Realizado', 'Não realizado'].includes(e) && r.data <= h ? `<div class="row mt12"><button class="btn sm" id="rVal">${ic('check')}Validar serviço</button></div>` : ''}
      </div></div>
      ${r._request_id ? `<div class="card"><div class="ch">Notificações<span class="sp"></span>${DB.d.config.smsAtivo ? '<button class="btn sm" id="rNotify">SMS</button>' : ''}${Session.user?.canSendNotifications ? '<button class="btn sm" id="rEmail">Email</button>' : ''}</div><div class="cb" id="requestNotifications">A carregar notificações…</div></div>` : ''}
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
    $('#r_canal').addEventListener('change', e => { $('#r_codigo').closest('.f').hidden = !(e.target.value === CANAL_FA || codigoFA(r)); });
  }
  tickExp();
};
async function gravarEdicao() {
  const r = DB.get('agend', R.rec.id); const o = {};
  RF.forEach(([k]) => o[k] = $('#r_' + k).value.trim());
  const obrig = {nome: 'Nome', nif: 'NIF', telefone: 'Telefone', morada: 'Morada', freguesia: 'Freguesia', objetos: 'Objetos para recolha'};
  const falta = Object.keys(obrig).filter(k => !o[k]);
  if (falta.length) { falta.forEach(k => $('#r_' + k).classList.add('bad')); return toast('Preencha os seguintes campos obrigatórios: ' + falta.map(k => obrig[k]).join(', ') + '.', 'warn'); }
  if (o.canal !== CANAL_FA && !codigoFA(r)) o.codigo = '';
  const fa = o.codigo ? formatarCodigo(o.codigo) : ''; delete o.codigo;
  if ($('#r_codigo').value.trim() && !fa) { $('#r_codigo').classList.add('bad'); return toast('O código Funchal Alerta não é válido.', 'warn'); }
  if (/^\d[\d ]+$/.test(o.nif)) o.nif = digits(o.nif);
  const mud = RF.filter(([k]) => k === 'codigo' ? codigoFA(r) !== fa : String(r[k] ?? '') !== o[k]).map(([, l]) => l);
  if (!mud.length) { DB.releaseLock('agend:' + r.id); R.editing = false; R.dirty = false; return VIEWS.reg(); }
  grupoAtivo(r).forEach(x => { Object.assign(x, o, {codigoFA: fa, codigo: fa || numeroPedido(x) || 'Pedido'}); addHist(x, `Dados editados em ${tsH()} por ${Session.login} (${mud.join(', ')})`); DB.stamp(x); }); DB.save();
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
  const m = modal({title: `${ic('repeat')}&nbsp; Reagendar · ${esc(refVisivel(r))}`, wide: true, dismiss: false, body: '<div id="rgBox"></div>',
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
    notificarMunicipe(r.id, 'rescheduled');
  }
  draw();
}
/* registos activos do mesmo pedido (Banco de Portugal: 4 horários) */
function grupoAtivo(r) { const g = grupoDe(r).filter(x => x.id === r.id || (ativo(x) && x.data === r.data)); return g.length ? g : [r]; }
function cancelarRegisto(r) {
  const m = modal({title: `${ic('x')}&nbsp; Cancelar pedido · ${esc(refVisivel(r))}`, body: `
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
      notificarMunicipe(r.id, 'cancelled');
    }}]});
}
function validarRegisto(r, depois) {
  const m = modal({title: `${ic('check')}&nbsp; Serviço efetuado? · ${esc(refVisivel(r))}`, body: `
    <p style="margin-top:0">${fmtY(r.data)} · ${esc(r.horario)} · ${esc(r.nome)}<br><span class="muted">${esc(r.morada)}${r.freguesia ? ' - ' + esc(r.freguesia) : ''}</span></p>
    <div class="f"><label>Serviço efetuado?</label><select class="in" id="vEst"><option value=""></option><option ${r.servico === 'Sim' ? 'selected' : ''}>Sim</option><option ${r.servico === 'Não' ? 'selected' : ''}>Não</option></select></div>
    <div class="f mt12" id="vOtF"><label>N.º da Ordem de Trabalho <span class="muted" style="font-weight:400">(obrigatório quando é «Sim»)</span></label><input class="in" id="vOt" maxlength="40" value="${esc(r.ordemTrabalho || '')}"></div>
    <div class="f mt12"><label>Motivo <span class="muted" style="font-weight:400">(obrigatório quando é «Não»)</span></label><textarea class="in" id="vMot" rows="3">${esc(r.servico === 'Sim' || r.servico === 'Não' || !r.servico ? r.motivo : '')}</textarea></div>`,
    actions: [{label: 'Fechar'}, {label: 'Validar', cls: 'pri', icon: 'check', onClick: async close => {
      const est = $('#vEst', m.ov).value, mot = $('#vMot', m.ov).value.trim(), ot = $('#vOt', m.ov).value.trim();
      if (est === 'Não' && !mot) return toast("Tem de indicar um motivo quando o estado é 'Não'.", 'warn');
      if (est === 'Sim' && !ot) return toast('Indique o N.º da Ordem de Trabalho.', 'warn');
      if (!await gravarValidacao(r.id, est, mot, ot)) return; close(); depois && depois();
    }}]});
  const sync = () => { const no = $('#vEst', m.ov).value === 'Não'; $('#vMot', m.ov).closest('.f').style.opacity = no || $('#vMot', m.ov).value ? 1 : .6; $('#vOtF', m.ov).style.display = $('#vEst', m.ov).value === 'Sim' ? '' : 'none'; };
  $('#vEst', m.ov).onchange = sync; sync();
}
/* N.º da Ordem de Trabalho: pedido ao validar «Sim» */
async function pedirOrdemTrabalho(r) {
  const ot = await promptDlg('Serviço efetuado', `N.º da Ordem de Trabalho · ${esc(refVisivel(r))}`, r.ordemTrabalho || '');
  if (ot === null) return null;
  const v = String(ot).trim();
  if (!v) { toast('Indique o N.º da Ordem de Trabalho.', 'warn'); return null; }
  if (v.length > 40) { toast('O N.º da Ordem de Trabalho tem no máximo 40 caracteres.', 'warn'); return null; }
  return v;
}
async function gravarValidacao(id, est, mot, ot) {
  const r = DB.get('agend', id); if (!r) return;
  const g = grupoDe(r).filter(x => x.data === r.data && !/^cancelad|^outro$/i.test(x.servico || ''));
  const novaOt = est === 'Sim' ? String(ot ?? r.ordemTrabalho ?? '') : est === '' ? '' : null;
  (g.length ? g : [r]).forEach(cur => {
    if (String(cur.servico || '') === est && String(cur.motivo || '') === mot && (novaOt === null || String(cur.ordemTrabalho || '') === novaOt)) return;
    cur.servico = est; cur.motivo = mot; if (novaOt !== null) cur.ordemTrabalho = novaOt;
    addHist(cur, est ? `Serviço efetuado: ${est}${mot ? ' - ' + mot : ''}${est === 'Sim' && novaOt ? ' · N.º da Ordem de Trabalho: ' + novaOt : ''} (validado em ${tsH()} por ${Session.login})` : `Validação do serviço anulada em ${tsH()} por ${Session.login}`);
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
  <div class="head aghead">
    <div><h1 class="h">Agenda</h1><div class="sub">Gestão de serviços e agendamentos</div></div>
    <div class="agbar"><div class="agsrch">${ic('search')}<input class="in" id="agQ" type="search" placeholder="Pesquisar: n.º pedido, NIF, FNC-…, dd/mm/aaaa, nome, morada ou objetos" value="${esc(CQ.q)}" autocomplete="off"></div>
      <button class="btn pri" id="agNovo">${ic('plus')}Novo pedido</button></div>
    <div class="chips agtabs" role="tablist"><button class="chipb ${AG.modo === 'dia' ? 'on' : ''}" data-am="dia" role="tab">${ic('truck')}Dia</button><button class="chipb ${AG.modo === 'mes' ? 'on' : ''}" data-am="mes" role="tab">${ic('cal')}Mês</button><button class="chipb ${AG.modo === 'lista' ? 'on' : ''}" data-am="lista" role="tab">${ic('search')}Lista</button></div></div>
  <div class="agtop ${AG.modo === 'lista' ? 'full' : ''}"><div class="agcell"></div></div>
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
  ajustarCabecalho(); alinharPesquisaAgenda();
};
async function agendaDia() {
  syncPageUrl();
  const requestedDate = AG.data; const mIni = requestedDate.slice(0, 8) + '01', mFim = ymd(new Date(+requestedDate.slice(0, 4), +requestedDate.slice(5, 7), 0));
  await Promise.all([DB.range(requestedDate, requestedDate, true), DB.printDate(requestedDate), DB.range(mIni, mFim)]); if (UI.view !== 'agenda' || AG.modo !== 'dia' || requestedDate !== AG.data || !$('#agBody')) return;
  const s = AG.data, h = hoje(); const L = linhasFolha(s); const pv = {length: DB.metadata.pending_count || 0};
  const diasPv = (DB.metadata.pending || []).map(row => [row.data, row.count]);
  const imps = DB.all('impressoes').filter(i => i.data === s).sort((a, b) => sortPT(b.em, a.em));
  const pend = L.filter(l => l.pendente).length;
  const alteradoDepois = imps[0] ? L.filter(l => l.r && (l.r._m || 0) > (imps[0].emTs || (toDate(imps[0].em) || 0).valueOf() + 999)).length : 0;
  const validavel = s <= h; const fer = feriadoDe(s);
  const servBtns = o => `<button class="btn sm ${o.servico === 'Sim' ? 'pri' : ''}" data-vs="${o.id}" data-v="Sim">${ic('check')}Sim</button> <button class="btn sm ${o.servico === 'Não' ? 'dan' : ''}" data-vs="${o.id}" data-v="Não" style="${o.servico === 'Não' ? 'background:var(--err-soft)' : ''}">${ic('x')}Não</button>${o.servico ? ` <button class="ibtn" data-vs="${o.id}" data-v="" title="Limpar validação">${ic('trash')}</button>` : ''}${o.servico === 'Não' && o.motivo ? `<div class="hint" style="white-space:normal;max-width:220px">${esc(o.motivo)}</div>` : ''}${o.servico === 'Sim' && o.ordemTrabalho ? `<div class="otn" title="N.º da Ordem de Trabalho">N.º OT: <b>${esc(o.ordemTrabalho)}</b></div>` : ''}`;
  const linha = (hr) => {
    const o = ocupante(s, hr); const e = o ? estadoDe(o) : '';
    const dup = o && duplicados(s, hr) ? ' <span class="tag off">duplicado</span>' : '';
    if (!o) return `<tr class="vazio"><td class="h">${hr}</td><td colspan="5">${diaAberto(s) ? (ocupadosDia(s) >= limiteDia() ? `Livre · <span style="color:var(--warn)">só para situações excecionais</span>` : 'Livre') : '—'}</td><td>${diaAberto(s) && s > h ? `<button class="btn sm" data-novo="${hr}">${ic('plus')}Agendar aqui</button>` : ''}</td></tr>`;
    if (e === 'Em agendamento' || e === 'Reservado') return `<tr class="vazio"><td class="h">${hr}</td><td colspan="4">${esc(e)} por ${esc(utilizadorNome(o.utilizador))}</td><td>${badge(e)} <span class="hint" style="display:inline" data-exp="${expiraEm(o)}"></span></td><td></td></tr>`;
    if (e === 'Tolerância') return `<tr class="cl" data-reg="${o.id}"><td class="h">${hr}</td><td colspan="4" class="mut">Tolerância de ponto</td><td>${badge(e)}</td><td></td></tr>`;
    return `<tr class="cl" data-reg="${o.id}"><td class="h">${hr}</td><td class="num"><b>${esc(refVisivel(o))}</b>${faHint(o)}</td>
      <td><b style="font-weight:600">${esc(o.nome)}</b>${o.nif || o.telefone ? `<br><span class="muted">${[o.nif ? 'NIF ' + esc(fmtNif(o.nif)) : '', esc(o.telefone || '')].filter(Boolean).join(' · ')}</span>` : ''}</td>
      <td>${esc(o.morada)}${o.freguesia ? ' - ' + esc(o.freguesia) : ''}</td><td style="white-space:pre-wrap;max-width:280px">${(p => `${esc(p.main)}${p.det ? `<div class="hint" style="margin-top:6px">${esc(p.det)}</div>` : ''}`)(objPartes(o))}</td>
      <td>${badge(e)}${dup}</td><td style="white-space:nowrap">${validavel ? servBtns(o) : ''}</td></tr>`;
  };
  /* resumo do dia */
  const ativos = L.filter(l => l.r && l.e !== 'Tolerância');
  const nRe = ativos.filter(l => l.r.servico === 'Sim').length, nNr = ativos.filter(l => l.r.servico === 'Não').length;
  const nPv = validavel ? ativos.filter(l => !l.r.servico).length : 0, nLiv = L.filter(l => l.livre && !l.pendente).length, nTol = L.filter(l => l.e === 'Tolerância').length;
  const ocup = Math.round(ativos.length / HORARIOS.length * 100);
  const resumo = [[ativos.length, 'Agendados', 'ag'], [nRe, 'Realizados', 'ok'], [nNr, 'Não realizados', 'err'], [validavel ? nPv : nLiv, validavel ? 'Por validar' : 'Livres', validavel ? 'warn' : 'liv']];
  $('#agBody').innerHTML = `
  ${fer ? `<div class="al info" style="margin-bottom:12px">${ic('info')}<div><b>${esc(fer.desc || 'Feriado')}</b>Este dia está marcado como feriado ou sem serviço.</div></div>` : ''}
  ${pend && s >= h ? `<div class="al warn" style="margin-bottom:12px">${ic('alert')}<div><b>${pend} horário(s) ainda em reserva ou em agendamento</b>Não aparecem na folha de serviço enquanto não forem agendados.</div></div>` : ''}
  ${alteradoDepois ? `<div class="al err" style="margin-bottom:12px">${ic('alert')}<div><b>A agenda deste dia foi alterada depois da última impressão da folha</b>${alteradoDepois} registo(s) alterado(s) depois de ${fmtDT(imps[0].em)}. Imprima de novo e substitua a folha entregue.</div></div>` : ''}
  <div class="agd">
    <div class="agcol">
    <div class="card agdia"><div class="ch"><button class="ibtn" id="agPrev" title="Dia anterior">${ic('left')}</button><input class="in" type="date" id="agData" value="${s}" style="width:auto;min-height:32px"><button class="ibtn" id="agNext" title="Dia seguinte">${ic('right')}</button>
        <button class="btn sm ghost" id="agHoje">Hoje</button>
        <span class="agdn" style="margin-left:6px">${cap(diaSemana(s))}<span class="muted"> · ${ativos.length} agendado(s) · ${nLiv} livre(s)${validavel && nPv ? ` · <span style="color:var(--warn)">${nPv} por validar</span>` : ''}</span></span>
</div>
      <div class="tw"><table class="t agt"><thead><tr><th>Horário</th><th>N.º pedido</th><th>Requerente</th><th>Morada</th><th>Objetos para recolha</th><th>Estado</th><th>${validavel ? 'Serviço efetuado?' : ''}</th></tr></thead><tbody>${HORARIOS.map(linha).join('')}</tbody></table></div>
      ${!validavel ? '<div class="hint" style="padding:10px 16px">A validação do serviço («Serviço efetuado?») fica disponível a partir do próprio dia.</div>' : ''}
    </div></div>
    <div class="agcol" id="agSide">
      <div class="card apoio"><div class="ach inh"><span>Folha de serviço · ${fmtY(s)}</span><span class="sp"></span><button class="btn pri sm" id="agPrint2">${ic(imps.length ? 'repeat' : 'print')}${imps.length ? 'Atualizar folha e imprimir' : 'Imprimir'}</button></div><div class="acb">
        ${imps.length ? `<a href="#" id="agFolha" class="agfolha" title="Abrir ${esc(imps[0].ficheiro || imps[0].nome || nomeFolha(s))}">${ic('pdf')}<span><b>${esc(imps[0].nome || (imps[0].ficheiro || nomeFolha(s)).split(/[\\/]/).pop())}</b><small>Impressa em ${fmtDT(imps[0].em)}${imps[0].utilizador ? ' por ' + esc(utilizadorNome(imps[0].utilizador)) : ''}</small></span></a>` : '<div class="hint" style="margin:0">Ainda não foi impressa.</div>'}
        ${alteradoDepois ? '<div class="hint err" style="margin:0">A agenda mudou depois da impressão.</div>' : ''}
        <label class="chk" style="font-size:12.5px"><input type="checkbox" id="agFichas">Incluir as fichas individuais de cada pedido</label></div></div>
      <div class="card apoio"><div class="ach">Resumo do dia</div><div class="acb">
        <div class="agres">${resumo.map(([n, t, c]) => `<div class="${c}"><b>${n}</b><span>${t}</span></div>`).join('')}</div>
        <div class="agbar" title="${ativos.length} de ${HORARIOS.length} horários ocupados">${L.map(l => `<i class="${l.e === 'Tolerância' ? 't' : l.r ? (l.r.servico === 'Sim' ? 'ok' : l.r.servico === 'Não' ? 'err' : 'ag') : l.pendente ? 'r' : ''}"></i>`).join('')}</div>
        <div class="hint" style="margin:0">Ocupação ${ocup}% · ${ativos.length} de ${HORARIOS.length} horários${nTol ? ' · tolerância de ponto' : ''}</div></div></div>
      <div class="card apoio" id="agMini">${miniCalAgenda(s)}</div>
      <div class="card apoio agpv"><div class="ach">Serviços por validar <span class="tag" style="margin-left:4px;${pv.length ? 'background:var(--warn-soft);color:var(--warn)' : ''}">${pv.length}</span></div>
        ${diasPv.length ? `<div class="list" id="agPv">${diasPv.map(([d, n]) => `<div class="it ${d === s ? 'on' : ''}" data-vd="${d}"><div class="x"><b>${fmtY(d)}</b><small>${cap(diaSemana(d))}</small></div><span class="tag" style="background:var(--warn-soft);color:var(--warn)">${n}</span></div>`).join('')}</div>`
          : '<div class="acb"><div class="hint" style="margin:0">Todos os serviços dos últimos 120 dias estão validados.</div></div>'}</div>
    </div>
  </div>`;
  ajustarAgenda();
  bindMiniCal(s);
  const ir = d => { AG.data = d; agendaDia(); };
  $('#agData').onchange = e => { if (e.target.value) ir(e.target.value); };
  $('#agPrev').onclick = () => ir(addDias(s, -1));
  $('#agNext').onclick = () => ir(addDias(s, 1));
  $('#agHoje').onclick = () => ir(hoje());
  if ($('#agPrint2')) $('#agPrint2').onclick = () => imprimirFolha(s, !!$('#agFichas')?.checked);
  if ($('#agFolha')) $('#agFolha').onclick = e => { e.preventDefault(); abrirFolha(s); };
  $$('[data-vd]').forEach(el => el.onclick = () => ir(el.dataset.vd));
  $$('[data-novo]').forEach(b => b.onclick = e => { e.stopPropagation(); go('novo', {novo: true, dia: s, horario: b.dataset.novo}); });
  $$('[data-vs]').forEach(b => b.onclick = async e => {
    e.stopPropagation();
    const r = DB.get('agend', b.dataset.vs); const v = b.dataset.v;
    if (v === 'Sim') {
      const ot = await pedirOrdemTrabalho(r); if (ot === null) return;
      if (!await gravarValidacao(r.id, 'Sim', '', ot)) return;
    } else if (v === 'Não') {
      const mot = await promptDlg('Serviço não efetuado', `Motivo (obrigatório) · ${esc(refVisivel(r))}`, r.servico === 'Não' ? r.motivo || '' : '');
      if (mot === null) return; if (!mot) return toast("Tem de indicar um motivo quando o estado é 'Não'.", 'warn');
      if (!await gravarValidacao(r.id, 'Não', mot)) return;
    } else if (!await gravarValidacao(r.id, v, '')) return;
    agendaDia(); renderNav();
  });
  bindRegs($('#agBody')); tickExp();
}
/* Agenda · calendário pequeno do mês (salta para outro dia; marca os dias com pedidos) */
function miniCalAgenda(s) {
  const ym = AG.mini && AG.mini.slice(0, 7) !== s.slice(0, 7) && AG.miniFixo ? AG.mini : s.slice(0, 7);
  const [y, m] = ym.split('-').map(Number); const first = new Date(y, m - 1, 1);
  const start = new Date(first); start.setDate(1 - ((first.getDay() + 6) % 7)); const h = hoje();
  let cells = '';
  for (let i = 0; i < 42; i++) {
    const d = new Date(start); d.setDate(start.getDate() + i); const x = ymd(d);
    if (i >= 35 && d.getMonth() !== m - 1) break;
    const n = HORARIOS.filter(hr => { const o = ocupante(x, hr); return o && !['Em agendamento', 'Reservado', 'Tolerância'].includes(estadoDe(o)); }).length;
    cells += `<button type="button" class="agmc ${d.getMonth() !== m - 1 ? 'fo' : ''} ${x === s ? 'sel' : ''} ${x === h ? 'td' : ''} ${fimDeSemana(x) ? 'we' : ''}" data-mc="${x}" title="${fmtY(x)}${n ? ' · ' + n + ' pedido(s)' : ''}">${d.getDate()}${n ? `<i class="${n >= 5 ? 'full' : ''}"></i>` : ''}</button>`;
  }
  return `<div class="ach agmh"><span>${cap(MESES[m - 1])} ${y}</span><span class="sp"></span><button class="ibtn" data-mm="-1" title="Mês anterior">${ic('left')}</button><button class="ibtn" data-mm="1" title="Mês seguinte">${ic('right')}</button></div>
    <div class="acb"><div class="mcal">${['S', 'T', 'Q', 'Q', 'S', 'S', 'D'].map(x => `<span>${x}</span>`).join('')}${cells}</div></div>`;
}
function bindMiniCal(s) {
  const box = $('#agMini'); if (!box) return;
  $$('[data-mc]', box).forEach(b => b.onclick = () => { AG.miniFixo = false; AG.data = b.dataset.mc; agendaDia(); });
  $$('[data-mm]', box).forEach(b => b.onclick = async () => {
    const base = (AG.miniFixo && AG.mini ? AG.mini : s.slice(0, 7)).split('-').map(Number);
    const d = new Date(base[0], base[1] - 1 + Number(b.dataset.mm), 1); AG.mini = ymd(d).slice(0, 7); AG.miniFixo = true;
    await DB.range(ymd(d), ymd(new Date(d.getFullYear(), d.getMonth() + 1, 0)));
    if (UI.view !== 'agenda' || !$('#agMini')) return; box.innerHTML = miniCalAgenda(s); bindMiniCal(s);
  });
}
/* Agenda · as duas colunas ocupam a altura da janela (sem scroll na página) */
function ajustarAgenda() {
  const g = $('.agd') || $('.agl'); if (!g) return;
  if (window.innerWidth <= 1100) { g.style.height = ''; return; }
  g.style.height = Math.max(420, window.innerHeight - (g.getBoundingClientRect().top + window.scrollY) - 18) + 'px';
}
window.addEventListener('resize', () => { if (UI.view === 'agenda') ajustarAgenda(); });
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
  const h = hoje(); let cells = ''; let ocMes = 0, livMes = 0, reMes = 0, nrMes = 0, capMes = 0;
  for (let i = 0; i < 42; i++) {
    const d = new Date(start); d.setDate(start.getDate() + i); const s = ymd(d);
    const fer = feriadoDe(s); const fds = fimDeSemana(s);
    const occ = HORARIOS.map(x => ocupante(s, x));
    const tem = occ.some(Boolean); const aberto = diaAberto(s);
    if (d.getMonth() === AG.m) { ocMes += occ.filter(o => o && !['Em agendamento', 'Reservado', 'Tolerância'].includes(estadoDe(o))).length; if (aberto && s > h) livMes += occ.filter(o => !o).length;
      reMes += occ.filter(o => o && estadoDe(o) === 'Realizado').length; nrMes += occ.filter(o => o && estadoDe(o) === 'Não realizado').length; if (aberto && !toleranciaDia(s)) capMes += HORARIOS.length; }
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
  const pvM = (DB.metadata.pending || []).map(row => [row.data, row.count]);
  const capM = capMes || 1, ocupM = Math.round(ocMes / capM * 100);
  $('#agBody').innerHTML = `
  <div class="agd">
    <div class="agcol">
      <div class="card agmes"><div class="ch"><button class="ibtn" id="calPrev" aria-label="Mês anterior">${ic('left')}</button><span style="min-width:170px;text-align:center;text-transform:capitalize">${MESES[AG.m]} ${AG.y}</span><button class="ibtn" id="calNext" aria-label="Mês seguinte">${ic('right')}</button>
        <button class="btn sm ghost" id="calHoje">Hoje</button><span class="sp"></span><span class="muted" style="font-weight:400">${ocMes} serviço(s) agendado(s) · ${livMes} horário(s) livre(s)</span></div>
        <div class="cal">${['Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb', 'Dom'].map(d => `<div class="dh">${d}</div>`).join('')}${cells}</div></div>
    </div>
    <div class="agcol">
      <div class="card apoio"><div class="ach" style="text-transform:none">Resumo · ${cap(MESES[AG.m])} ${AG.y}</div><div class="acb">
        <div class="agres">${[[ocMes, 'Agendados', 'ag'], [reMes, 'Realizados', 'ok'], [nrMes, 'Não realizados', 'err'], [livMes, 'Livres', 'liv']].map(([n, t, c]) => `<div class="${c}"><b>${n}</b><span>${t}</span></div>`).join('')}</div>
        <div class="agbar1"><i style="width:${Math.min(100, ocupM)}%"></i></div>
        <div class="hint" style="margin:0">Ocupação ${ocupM}% · ${ocMes} de ${capMes} horários nos dias com serviço</div></div></div>
      <div class="card apoio"><div class="ach">Legenda</div><div class="acb aglg">
        <span><i style="background:#2a4f86"></i>Agendado / realizado</span><span><i style="background:#e0b84a"></i>Reservado ou em agendamento</span><span><i style="background:#7d3a72"></i>Tolerância</span><span><i style="background:#d7efe0"></i>Livre</span>
        <div class="hint" style="margin:4px 0 0">Clique num dia para o abrir na vista Dia.</div></div></div>
      <div class="card apoio agpv"><div class="ach">Serviços por validar <span class="tag" style="margin-left:4px;${pvM.length ? 'background:var(--warn-soft);color:var(--warn)' : ''}">${DB.metadata.pending_count || 0}</span></div>
        ${pvM.length ? `<div class="list">${pvM.map(([d, n]) => `<div class="it" data-vd="${d}"><div class="x"><b>${fmtY(d)}</b><small>${cap(diaSemana(d))}</small></div><span class="tag" style="background:var(--warn-soft);color:var(--warn)">${n}</span></div>`).join('')}</div>`
          : '<div class="acb"><div class="hint" style="margin:0">Todos os serviços dos últimos 120 dias estão validados.</div></div>'}</div>
    </div>
  </div>`;
  ajustarAgenda();
  $$('#agBody [data-vd]').forEach(el => el.onclick = () => { AG.data = el.dataset.vd; AG.modo = 'dia'; VIEWS.agenda(); });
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
/* por defeito imprime só a folha geral; as fichas individuais só se a opção estiver assinalada no cartão */
async function imprimirFolha(s, fichas = false) {
  await DB.range(s, s, true); const L = linhasFolha(s);
  if (!L.some(l => l.r)) { if (!await confirmDlg('Não existem agendamentos para este dia. Gerar a folha em branco?', {ok: 'Gerar'})) return; }
  const pdf = pdfFolha(s, L, fichas);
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
/* larguras Helvetica-Bold (AFM), para alinhar texto a negrito com precisão */
const HELVB_W = [278,333,474,556,556,889,722,238,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,333,333,584,584,584,611,975,722,722,722,722,667,611,778,722,278,556,722,611,833,722,778,667,778,722,667,611,722,667,944,667,667,611,333,278,333,584,556,333,556,611,556,611,556,333,611,611,278,278,556,278,889,611,611,611,611,389,556,333,611,556,778,556,556,500,389,280,389,584];
function pdfLarg(t, size, bold) {
  let w = 0;
  for (const ch of String(t)) { const b = ch.normalize('NFD')[0]; const c = b.charCodeAt(0); w += c >= 32 && c <= 126 ? (bold ? HELVB_W : HELV_W)[c - 32] : ch === '·' ? 278 : ch === '…' ? 1000 : ch === '–' ? 556 : ch === 'º' || ch === 'ª' ? (bold ? 365 : 370) : 556; }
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
  /* imagens JPEG: /Im1, /Im2… pela ordem indicada */
  const imgs = img ? (Array.isArray(img) ? img : [img]) : [];
  if (imgs.length) {
    imRef = ' /XObject << ' + imgs.map((im, i) => {
      const bin = atob(im.b64), o = nxt++;
      let sm = '';
      if (im.mask) { const mb = atob(im.mask.b64), mo = nxt++; objs[mo] = `<< /Type /XObject /Subtype /Image /Width ${im.mask.w} /Height ${im.mask.h} /ColorSpace /DeviceGray /BitsPerComponent 8 /Filter /DCTDecode /Length ${mb.length} >>\nstream\n${mb}\nendstream`; sm = ` /SMask ${mo} 0 R`; }
      objs[o] = `<< /Type /XObject /Subtype /Image /Width ${im.w} /Height ${im.h} /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode${sm} /Length ${bin.length} >>\nstream\n${bin}\nendstream`;
      return `/Im${i + 1} ${o} 0 R`;
    }).join(' ') + ' >>';
  }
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
    const logoW = 92, logoH = logoW * LOGO_JPG.h / LOGO_JPG.w, titleX = M + logoW + 12, titleW = W - M - titleX;
    c += `q ${pf(logoW)} 0 0 ${pf(logoH)} ${M} ${pf(top - logoH - 8)} cm /Im1 Do Q\n`;
    c += pdfT(titleX, top - 24, pdfCorta(titulo, titleW, 13, true), 13, true, '0.086 0.141 0.239');
    c += pdfT(titleX, top - 38, pdfCorta(subtitulo, titleW, 8, false), 8, false, '0.4 0.45 0.52');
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
  return pdfMontar(paginas, W, H, LOGO_JPG);
}
/* Folha de serviço (equivalente à folha «folhaServiço» do Excel), A4 horizontal */
function pdfFolha(s, L, fichas = false) {
  const W = 842, H = 595, M = 24;
  const cols = [{l: 'N.º PEDIDO', w: 80}, {l: 'HORÁRIO', w: 60}, {l: 'REQUERENTE / CONTACTO', w: 150}, {l: 'MORADA', w: 124}, {l: 'OBJETOS PARA RECOLHA', w: 246}, {l: 'SERVIÇO EFETUADO', w: 76}, {l: 'N.º ORDEM DE TRABALHO', w: 72}];
  const k = (W - 2 * M) / cols.reduce((a, c) => a + c.w, 0); let xx = M; cols.forEach(c => { c.w *= k; c.x = xx; xx += c.w; });
  const navy = '0.086 0.141 0.239', grey = '0.4 0.45 0.52';
  /* faixa Funchal Ambiente no cabeçalho, com título e data em branco alinhados à direita */
  const fh = 56;
  const faixa = (tit, sub, comLogo) => {
    const lh = 42, lw = lh * LOGO_JPG.w / LOGO_JPG.h;
    const base = `0.573 0.149 0.494 rg 0 ${H - fh} ${W} ${fh} re f\n` + `q ${pf(lw)} 0 0 ${pf(lh)} ${M} ${pf(H - fh + (fh - lh) / 2)} cm /Im1 Do Q\n`;
    if (comLogo && LOGO_RP) {
      /* logótipo «CMF Remoções a Pedido» no lugar do título, com a data por baixo, alinhados à direita */
      /* a data ocupa exatamente a largura do logótipo: começa e acaba alinhada com ele */
      const rh = 25, rw = rh * LOGO_RP.w / LOGO_RP.h, x0 = W - M - rw;
      const fz = Math.min(11, 10 * rw / pdfLarg(sub, 10, true));
      return base + `q ${pf(rw)} 0 0 ${pf(rh)} ${pf(x0)} ${pf(H - 8 - rh)} cm /Im2 Do Q\n` + pdfT(x0, H - fh + 9, sub, fz, true, '1 1 1');
    }
    return base + pdfT(W - M - pdfLarg(tit, 17, true), H - fh / 2 + 3, tit, 17, true, '1 1 1') + pdfT(W - M - pdfLarg(sub, 11, true), H - fh / 2 - 13, sub, 11, true, '1 1 1');
  };
  const notasEAssinaturas = ny => {
    let t = pdfT(M, ny, 'Motivo de não realização / Outras notas:', 9, false, navy);
    [1, 2].forEach(i => { const ly = ny - 6 - i * 19; t += `0.45 0.5 0.58 RG 0.6 w ${M} ${pf(ly)} m ${pf(W - M)} ${pf(ly)} l S\n`; });
    /* assinaturas: técnico à esquerda, responsável à direita, na mesma linha */
    const ass = (x, txt) => `0.3 0.33 0.38 RG 0.6 w ${pf(x)} ${M + 22} m ${pf(x + 230)} ${M + 22} l S\n` + pdfT(x + (230 - pdfLarg(txt, 8)) / 2, M + 10, txt, 8, false, grey);
    t += ass(M, 'Assistente Técnico') + ass(W - M - 230, 'Responsável da Remoção');
    const rod = 'Câmara Municipal do Funchal · Departamento de Ambiente · Divisão de Remoção de Resíduos';
    return t + pdfT((W - pdfLarg(rod, 7)) / 2, M - 12, rod, 7, false, grey);
  };
  let c = faixa('Remoção de Resíduos a Pedido', `${fmtY(s)} · ${cap(diaSemana(s))}`, true);
  /* cabeçalho da tabela */
  const yTop = H - fh - 14;
  let y = yTop; const hh = 26;
  c += `${navy} rg ${M} ${pf(y - hh)} ${pf(W - 2 * M)} ${hh} re f\n`;
  cols.forEach(col => {
    const duas = {'SERVIÇO EFETUADO': ['SERVIÇO', 'EFETUADO'], 'N.º ORDEM DE TRABALHO': ['N.º ORDEM DE', 'TRABALHO']}[col.l];
    if (duas) { duas.forEach((t, i) => { const f = Math.min(7.5, (col.w - 6) / pdfLarg(t, 1, true)); c += pdfT(col.x + (col.w - pdfLarg(t, f, true)) / 2, y - 10.5 - i * 9, t, f, true, '1 1 1'); }); return; }
    const fz = Math.min(7.5, (col.w - 8) / pdfLarg(col.l, 1, true)); c += pdfT(col.x + 4, y - hh / 2 - 3, col.l, fz, true, '1 1 1');
  });
  y -= hh;
  /* linhas: ajusta o tamanho da letra para caber numa página */
  const notasH = 62, rodape = 60 + notasH; const disp = y - M - rodape;
  const conteudo = l => l.r ? [
    [[refVisivel(l.r), true], ...(numeroPedido(l.r) && codigoFA(l.r) ? [[codigoFA(l.r)]] : [])], [l.h],
    [[l.r.nome, false], ...(l.r.nif ? [['NIF: ' + fmtNif(l.r.nif)]] : []), ...(l.r.telefone ? [['CONTACTO: ' + l.r.telefone]] : [])],
    [[l.r.morada + (l.r.freguesia ? ' - ' + l.r.freguesia : '')]], (p => [[p.main], ...(p.det ? [['', false, 'gap'], [p.det, false, 'det']] : [])])(objPartes(l.r))
  ] : [[''], [l.h], [], [], []];
  const wrapRows = size => L.map(l => {
    const cel = conteudo(l).map((parts, i) => {
      if (i === 1 || !l.r) return [[String(Array.isArray(parts[0]) ? parts[0][0] : parts[0] || ''), false]];
      const out = []; parts.forEach(([text, bold, tipo]) => tipo === 'gap' ? out.push(['', false, 'gap']) : pdfWrap(text, cols[i].w - 8, size, !!bold).forEach(line => out.push([line, !!bold, tipo]))); return out;
    });
    return {l, cel, n: Math.max(1, ...cel.map(cell => cell.length))};
  });
  let fs = 8.5, lh2, linhas;
  for (; fs >= 6; fs -= 0.5) {
    lh2 = fs * 1.22; linhas = wrapRows(fs);
    if (linhas.reduce((total, row) => total + Math.max(44, row.n * lh2 + 12), 0) <= disp || fs === 6) break;
  }
  const header = c, pages = [], bottom = M + rodape;
  const finishPage = () => {
    /* grelha vertical */
    c += `0.72 0.76 0.81 RG 0.5 w ${M} ${pf(y)} ${pf(W - 2 * M)} ${pf(yTop - y)} re S\n`;
    cols.slice(1).forEach(col => { c += `${pf(col.x)} ${pf(y)} m ${pf(col.x)} ${pf(yTop)} l S\n`; });
    /* notas manuscritas abaixo da tabela, assinaturas e rodapé */
    c += notasEAssinaturas(y - 18);
    pages.push(c); c = header; y = yTop - hh;
  };
  linhas.forEach(({l, cel, n}, i) => {
    let offset = 0;
    do {
      if (y - bottom < 44) finishPage();
      const capacity = Math.max(1, Math.floor((y - bottom - 12) / lh2));
      const count = Math.min(n - offset, capacity), rh = Math.max(44, count * lh2 + 12);
      if (i % 2) c += `0.965 0.972 0.98 rg ${M} ${pf(y - rh)} ${pf(W - 2 * M)} ${pf(rh)} re f\n`;
      cel.forEach((lines, j) => {
        const visible = j < 2 ? lines : lines.slice(offset, offset + count);
        visible.forEach(([text, bold, tipo], q) => { if (text) c += pdfT(cols[j].x + 4, y - 6 - fs - q * lh2 + 1, text, tipo === 'det' ? fs - 0.5 : fs, !!bold, tipo === 'det' ? grey : j === 1 || (j === 0 && q === 0) ? navy : j === 0 ? grey : '0.11 0.15 0.2'); });
      });
      if (offset > 0) c += pdfT(cols[0].x + 4, y - 6 - fs - lh2, '(continuação)', 6, false, grey);
      if (l.r) {
        const col = cols.find(x => x.l === 'SERVIÇO EFETUADO'), gap = 8, box = 9, font = 8, ws = pdfLarg('Sim', font), wn = pdfLarg('Não', font);
        let bx = col.x + (col.w - (box + 3 + ws + gap + box + 3 + wn)) / 2;
        const by = y - rh / 2 - box / 2;
        [['Sim', ws], ['Não', wn]].forEach(([text, width]) => {
          c += `0.35 0.4 0.47 RG 0.8 w ${pf(bx)} ${pf(by)} ${box} ${box} re S\n`;
          c += pdfT(bx + box + 3, by + 1.5, text, font, false); bx += box + 3 + width + gap;
        });
        /* n.º da ordem de trabalho, se o serviço já foi validado; senão fica em branco para preencher à mão */
        const ot = String(l.r.ordemTrabalho || '').trim();
        if (ot && offset === 0) { const oc = cols.find(x => x.l === 'N.º ORDEM DE TRABALHO'), f = Math.min(9, (oc.w - 8) / pdfLarg(ot, 1, true)); c += pdfT(oc.x + (oc.w - pdfLarg(ot, f, true)) / 2, y - rh / 2 - f / 2 + 1, ot, f, true, navy); }
      }
      c += `0.72 0.76 0.81 RG 0.5 w ${M} ${pf(y - rh)} m ${pf(W - M)} ${pf(y - rh)} l S\n`;
      y -= rh; offset += count;
      if (offset < n) finishPage();
    } while (offset < n);
  });
  finishPage();
  if (pages.length > 1) pages.forEach((page, i) => { pages[i] = page + pdfT(W - M - 40, M - 12, `Página ${i + 1}/${pages.length}`, 6, false, grey); });
  /* folha de agendamento: uma página por pedido do dia, a seguir à folha de serviço
     (pedidos com vários horários, como o Banco de Portugal, têm uma única folha) */
  const pedidos = [];
  (fichas ? L : []).filter(l => l.r && l.e !== 'Tolerância').forEach(l => {
    const chave = l.r._request_id || l.r.numero || l.r.codigo || l.r.id;
    const existente = pedidos.find(x => x.chave === chave);
    if (existente) existente.horarios.push(l.h); else pedidos.push({chave, r: l.r, horarios: [l.h]});
  });
  pedidos.forEach(({r, horarios}) => {
    const ink = '0.11 0.15 0.2', line = '0.82 0.85 0.89';
    let t = faixa('Folha de Agendamento', `${fmtY(s)} · ${cap(diaSemana(s))}`, true);
    let y = H - fh - 30;
    t += pdfT(M, y, 'N.º DO PEDIDO', 7.5, true, grey);
    t += pdfT(M, y - 20, refVisivel(r), 18, true, navy);
    /* horário e código Funchal Alerta ao lado do n.º do pedido; tipo de folha à direita (o título deu lugar ao logótipo na faixa) */
    let xh = M + Math.max(pdfLarg(refVisivel(r), 18, true), pdfLarg('N.º DO PEDIDO', 7.5, true)) + 28;
    t += pdfT(xh, y, 'HORÁRIO', 7.5, true, grey) + pdfT(xh, y - 20, intervalo(horarios), 12, true, navy);
    if (numeroPedido(r) && codigoFA(r)) { const xfa = xh + Math.max(pdfLarg(intervalo(horarios), 12, true), pdfLarg('HORÁRIO', 7.5, true)) + 28; t += pdfT(xfa, y, 'CÓDIGO FUNCHAL ALERTA', 7.5, true, grey) + pdfT(xfa, y - 20, codigoFA(r), 12, false, ink); }
    t += pdfT(W - M - pdfLarg('FOLHA DE AGENDAMENTO', 9, true), y, 'FOLHA DE AGENDAMENTO', 9, true, navy);
    const registo = [r.dataRegisto ? 'Registado em ' + fmtDTs(r.dataRegisto).slice(0, 16) : '', r.utilizador ? 'por ' + (utilizadorNome(r.utilizador) || r.utilizador) : ''].filter(Boolean).join(' ');
    if (registo) t += pdfT(W - M - pdfLarg(registo, 8), y - 20, registo, 8, false, grey);
    /* duas colunas: requerente e local à esquerda, resíduos e observações à direita */
    const topo = y - 36, base = M + 178, gap = 16, cw = (W - 2 * M - gap) / 2;
    const caixa = (x, w) => `${line} RG 0.7 w ${pf(x)} ${pf(base)} ${pf(w)} ${pf(topo - base)} re S\n`;
    t += caixa(M, cw) + caixa(M + cw + gap, cw);
    /* escreve um campo com quebra de linha; corta com reticências se não couber até ao limite */
    const campo = (x, yy, w, rotulo, valor, size = 10.5, bold = false, limite = base + 10) => {
      let out = pdfT(x, yy, rotulo, 7.5, true, grey); yy -= 6 + size;
      const linhas = pdfWrap(String(valor || '—'), w, size, bold);
      const max = Math.max(1, Math.floor((yy - limite) / (size * 1.3)) + 1);
      linhas.slice(0, max).forEach((txt, i) => { const ultima = i === max - 1 && linhas.length > max; out += pdfT(x, yy - i * size * 1.3, ultima ? pdfCorta(txt + ' …', w, size, bold) : txt, size, bold, ink); });
      return {out, y: yy - Math.min(linhas.length, max) * size * 1.3 - 10};
    };
    let xl = M + 14, wl = cw - 28, yl = topo - 18, f;
    f = campo(xl, yl, wl, 'REQUERENTE', r.nome, 12, true); t += f.out; yl = f.y;
    const meio = wl / 2;
    t += campo(xl, yl, meio - 8, 'NIF', r.nif ? fmtNif(r.nif) : '').out;
    f = campo(xl + meio, yl, meio, 'CONTACTO', r.telefone); t += f.out; yl = f.y;
    if (r.email) { f = campo(xl, yl, wl, 'EMAIL', r.email, 10); t += f.out; yl = f.y; }
    f = campo(xl, yl, wl, 'MORADA', r.morada); t += f.out; yl = f.y;
    f = campo(xl, yl, wl, 'FREGUESIA', r.freguesia); t += f.out; yl = f.y;
    if (r.canal) t += campo(xl, yl, wl, 'CANAL DE RECEÇÃO', r.canal, 10).out;
    const xr = M + cw + gap + 14, wr = cw - 28, meioR = topo - 18 - (topo - base) * 0.55;
    const op = objPartes(r), fo = campo(xr, topo - 18, wr, 'OBJETOS PARA RECOLHA', op.main, 11, false, op.det ? base + 60 : base + 10); t += fo.out;
    /* outros detalhes a cinzento, separados dos objetos por um traço fino */
    if (op.det) {
      let yd = fo.y; t += `${line} RG 0.5 w ${pf(xr)} ${pf(yd + 4)} m ${pf(xr + wr)} ${pf(yd + 4)} l S\n`;
      t += pdfT(xr, yd - 12, 'OUTROS DETALHES', 7.5, true, grey); yd -= 12 + 16;
      const ld = pdfWrap(op.det, wr, 10, false), maxd = Math.max(1, Math.floor((yd - base - 10) / 13) + 1);
      ld.slice(0, maxd).forEach((txt, i) => { t += pdfT(xr, yd - i * 13, i === maxd - 1 && ld.length > maxd ? pdfCorta(txt + ' …', wr, 10) : txt, 10, false, grey); });
    }
    /* serviço efetuado (assinalar à mão), notas e assinaturas como na folha de serviço */
    let bx = M; const by = base - 24, box = 10;
    t += pdfT(bx, by + 1.5, 'SERVIÇO EFETUADO', 9, true, navy); bx += pdfLarg('SERVIÇO EFETUADO', 9, true) + 14;
    ['Sim', 'Não'].forEach(txt => { t += `0.35 0.4 0.47 RG 0.8 w ${pf(bx)} ${pf(by)} ${box} ${box} re S\n` + pdfT(bx + box + 4, by + 1.5, txt, 9, false); bx += box + 4 + pdfLarg(txt, 9) + 18; });
    t += notasEAssinaturas(by - 22);
    pages.push(t);
  });
  return pdfMontar(pages, W, H, LOGO_RP ? [LOGO_JPG, LOGO_RP] : LOGO_JPG);
}

/* =====================================================================
   INFORMAÇÃO DE APOIO · preços, notas, o que não se recolhe, especificidades
   ===================================================================== */
/* página Campanhas: aberta a todos os utilizadores (botão de configuração no cartão do Novo pedido) */
VIEWS.campanhas = function () {
  $('#view').innerHTML = `<div class="phead"><button class="btn ghost" id="campVoltar">${ic('left')}Novo pedido</button></div>
  <div class="head"><div><h1 class="h">Campanhas</h1><div class="sub">Recolhas esporádicas (ex.: monstros pelas Juntas de Freguesia). As alterações ficam disponíveis para toda a equipa.</div></div></div>
  <div style="max-width:1000px">${cartaoGestaoCampanhas()}</div>`;
  $('#campVoltar').onclick = () => go('novo');
  bindGestaoCampanhas($('#view'));
};
/* Preços e regras · as colunas ocupam a altura da janela (sem scroll na página) */
const INF = {tab: 'txtNaoRecolhe'};
function ajustarInfo() {
  const g = $('.infg'); if (!g) return;
  if (window.innerWidth <= 1100) { g.style.height = ''; return; }
  g.style.height = Math.max(420, window.innerHeight - (g.getBoundingClientRect().top + window.scrollY) - 18) + 'px';
}
window.addEventListener('resize', () => { if (UI.view === 'info') ajustarInfo(); });
VIEWS.info = function () {
  const c = DB.d.config; const admin = !!Session.user?.isAdministrator;
  const p = +c.precoPart || 0, e = +c.precoEmp || 0;
  const editar = k => admin ? `<button class="btn sm noprint" data-ed="${k}">${ic('edit')}Editar</button>` : '';
  const rico = (txt, vazio) => String(txt || '').trim() ? richHtml(txt) : `<span class="muted">${vazio}</span>`;
  const abas = [['txtNaoRecolhe', 'O que não se recolhe'], ['txtEspecificidades', 'Especificidades do serviço']];
  if (!abas.some(([k]) => k === INF.tab)) INF.tab = abas[0][0];
  $('#view').innerHTML = `
  <div class="head"><div><h1 class="h">Preços e regras</h1><div class="sub">Informação de apoio ao atendimento. As alterações ficam disponíveis para toda a equipa.</div></div>
    <div class="row"><button class="btn" id="infPrint">${ic('print')}Imprimir</button></div></div>
  <div class="infg">
    <div class="infcol">
      <div class="card apoio infcond"><div class="ach inh"><span>Condições do serviço</span><span class="sp"></span>${editar('txtNotas')}</div>
        <div class="acb infres">${CONDICOES_RESUMO.map(x => `<div class="cnd ${x.t}"><span class="cic">${ic(x.i)}</span><div>${x.x}</div></div>`).join('')}</div>
        <div class="inftxt rich">${rico(c.txtNotas, 'Sem texto. Use «Editar» para escrever as condições do serviço.')}</div></div>
    </div>
    <div class="infcol">
      <div class="card apoio"><div class="ach inh"><span>Tabela de preços · ${esc(c.precoAno)}</span><span class="sp"></span>${admin ? `<button class="btn sm noprint" id="infPreco">${ic('edit')}Atualizar preços</button>` : ''}</div>
        <div class="acb"><table class="prq"><thead><tr><th>Duração</th><th>Particulares</th><th>Empresas / comércio</th></tr></thead><tbody>
          ${['15 minutos', '30 minutos', '45 minutos', '1 hora'].map((t, i) => `<tr><td>${t}</td><td>${euro(p * (i + 1))}</td><td>${euro(e * (i + 1))}</td></tr>`).join('')}</tbody></table>
          <div class="hint" style="margin:0">Preços com IVA. Os valores de 30 min, 45 min e 1 hora são múltiplos do preço de 15 minutos.</div></div></div>
      <div class="card apoio inftabs"><div class="ach inh"><span class="chips">${abas.map(([k, t]) => `<button class="chipb ${k === INF.tab ? 'on' : ''}" data-inf="${k}">${t}</button>`).join('')}</span><span class="sp"></span>${editar(INF.tab)}</div>
        ${abas.map(([k, t]) => `<div class="inftxt rich ${k === INF.tab ? '' : 'infoff'}" data-inftxt="${k}"><div class="infprt">${t}</div>${rico(c[k], '—')}</div>`).join('')}</div>
      <div class="card apoio"><div class="ach">Operadores de gestão de resíduos</div><div class="acb">
        <div class="hint" style="margin:0">Lista de operadores externos a disponibilizar aos munícipes que necessitem de encaminhar grandes quantidades de resíduos, nomeadamente em situações de despejo de habitações, ou resíduos cuja recolha não é assegurada pelos serviços municipais.</div>
        ${c.linkOperadores ? `<a class="btn pri noprint" style="align-self:flex-start" id="infOper" href="${esc(c.linkOperadores)}" target="_blank" rel="noopener">${ic('ext')}Abrir a lista (PDF)</a>` : '<span class="muted">Defina a ligação em Dados e configuração.</span>'}</div></div>
    </div>
  </div>`;
  $$('[data-inf]').forEach(b => b.onclick = () => { INF.tab = b.dataset.inf; VIEWS.info(); });
  ajustarInfo();
  $('#infPrint').onclick = () => window.print();
  if ($('#infOper')) $('#infOper').onclick = ev => { ev.preventDefault(); abrirOperadores(c.linkOperadores); };
  if ($('#infPreco')) $('#infPreco').onclick = () => editarPrecos(() => VIEWS.info());
  $$('[data-ed]').forEach(b => b.onclick = async () => {
    const k = b.dataset.ed; const t = {txtNotas: 'Condições do serviço', txtNaoRecolhe: 'O que não se recolhe', txtEspecificidades: 'Especificidades do serviço'}[k] || 'Texto';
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
      <div class="card" data-settings-group="base-dados"><div class="ch">${ic('inbox')}Canais de receção do pedido</div><div class="cb">
        <p class="muted" style="margin-top:0">Opções do campo <b>Canal</b> no novo pedido, pela ordem em que devem aparecer (use as setas para reordenar). O código Funchal Alerta só é pedido quando é escolhido o canal «${CANAL_FA}».</p>
        <div class="canl" id="cfCanais"></div>
        <div class="row mt12"><button class="btn sm" id="cfCanAdd">${ic('plus')}Adicionar canal</button><span class="sp" style="flex:1"></span><button class="btn pri" id="cfCanSave">${ic('save')}Guardar canais</button></div></div></div>
      <div class="card" data-settings-group="base-dados"><div class="ch">${ic('truck')}Lista de resíduos</div><div class="cb">
        <p class="muted" style="margin-top:0">Resíduos apresentados no campo <b>Objetos para recolha</b> do novo pedido. Qualquer colaborador pode acrescentar um resíduo no próprio formulário; aqui pode editar o nome (lápis) ou eliminar resíduos da lista (caixote do lixo). Os pedidos já registados não são alterados.</p>
        <input class="in" id="cfResFiltro" placeholder="Filtrar a lista…" autocomplete="off"><div id="cfResRev"></div>
        <div class="resl" id="cfRes"></div>
        <div class="row mt12"><input class="in" id="cfResNovo" maxlength="60" placeholder="Novo resíduo (um de cada vez, sem quantidade)" style="flex:1"><button class="btn sm" id="cfResAdd">${ic('plus')}Adicionar</button><button class="btn sm" id="cfResLimpar" title="Separar frases, tirar quantidades e juntar repetidos">${ic('check')}Rever e limpar a lista</button></div></div></div>
      <div class="card" data-settings-group="base-dados"><div class="ch">${ic('ban')}Feriados e dias sem serviço<span class="sp"></span>
        <button class="ibtn" id="ferPrev">${ic('left')}</button><b>${FER.ano}</b><button class="ibtn" id="ferNext">${ic('right')}</button></div>
        ${fers.length ? `<div class="tw" style="max-height:330px;overflow:auto"><table class="t"><tbody>${fers.map(f => { const n = ocupantesDia(f.data); return `<tr><td class="num"><b>${fmtY(f.data)}</b></td><td class="mut">${cap(diaSemana(f.data)).slice(0, 3)}</td><td>${esc(f.desc)}${n ? ` <span class="tag off" title="Existem marcações neste dia">${n} marcação(ões)</span>` : ''}</td><td style="text-align:right"><button class="ibtn" data-fdel="${f.id}" title="Remover">${ic('trash')}</button></td></tr>`; }).join('')}</tbody></table></div>`
          : `<div class="empty" style="padding:18px">Sem feriados registados para ${FER.ano}.</div>`}
        <div class="cb row" style="border-top:1px solid var(--line-2)"><button class="btn sm" id="ferAdd">${ic('plus')}Adicionar dia</button><button class="btn sm" id="ferGen">${ic('cal')}Acrescentar feriados de ${FER.ano}</button></div>
        <div class="hint" style="padding:0 16px 14px">Nacionais, da Região (1 de julho, 26 de dezembro) e do Funchal (21 de agosto). Para uma tolerância de ponto use o cadeado do dia no calendário do Novo pedido, ou adicione o dia aqui.</div></div>
      <div class="card" data-settings-group="base-dados"><div class="ch">${ic('up')}Importar de .json</div><div class="cb">
        <p class="muted">Importe os dados da aplicação anterior enquanto a equipa continua a utilizá-la. Acrescenta e atualiza registos, preservando alterações feitas nesta aplicação.</p>
        <p class="hint">O diretório de operadores é importado de utilizadores e completado pelos logins da agenda. As contas em falta são criadas para acesso por LDAP, sem importar palavras-passe ou permissões.</p>
        <button class="btn pri" id="jsonImport">${ic('file')}Escolher ficheiro JSON…</button>
      </div></div>
      <div class="card" data-settings-group="base-dados"><div class="ch">${ic('db')}Importar da base de dados Access</div><div class="cb">
        <p class="muted" style="margin-top:0">Lê directamente o ficheiro <b>CIGMA.RemoçãoPedido.accdb</b> e importa apenas a tabela <b>tblAgendamentos</b>. Os feriados e os utilizadores são sempre os que estão no servidor e não são alterados. As linhas de horários livres (sem código) não são importadas. O ficheiro Access não é alterado.</p>
        <div id="accList"></div>
        <button class="btn pri mt12" id="accGo">${ic('file')}Escolher ficheiro Access…</button>
        <details class="mt16"><summary class="muted" style="cursor:pointer;font-size:12.5px">Alternativa: importar uma tabela exportada em CSV</summary>
        <p class="muted">No Access, abra a tabela e use <b>Dados Externos → Exportar → Ficheiro de Texto</b> (com nomes de campos na primeira linha).</p>
        <div class="fg">
          <div class="f"><label>Tabela de destino</label><select class="in" id="impT">${Object.entries(SCHEMAS).filter(([k]) => k === 'agend').map(([k, s]) => `<option value="${k}">${s.label}</option>`).join('')}</select></div>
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
      <div class="card" data-settings-group="integracoes"><div class="ch">${ic('bell')}SMS · envio aos munícipes</div><div class="cb">
        <label class="chk"><input type="checkbox" id="cfSmsAg" ${c.smsAtivo ? 'checked' : ''}><span><b>Ativar o envio de SMS</b></span></label>
        <div class="hint" id="cfSmsAgInfo" style="margin:8px 0 0">${c.smsAtivo ? 'Ativo: é possível enviar SMS em todas as situações — confirmação de agendamentos sem email e botão «SMS» nas notificações de cada pedido.' : 'Desativado: não é possível enviar SMS em nenhuma situação (confirmação de agendamentos sem email, botão «SMS» nas notificações de cada pedido). Ative quando for para começar a usar.'}</div></div></div>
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
  let canEd = canais().slice();
  const canLer = () => { canEd = $$('#cfCanais input').map(i => i.value); };
  const canDesenhar = () => {
    $('#cfCanais').innerHTML = canEd.map((x, i) => `<div class="canr"><span class="cann">${i + 1}</span><input class="in" value="${esc(x)}" maxlength="60" placeholder="Nome do canal">
      <button class="btn sm ghost" data-cmv="-1" data-ci="${i}" title="Subir" ${i ? '' : 'disabled'}><svg class="i" style="transform:rotate(180deg)"><use href="#i-chevd"/></svg></button><button class="btn sm ghost" data-cmv="1" data-ci="${i}" title="Descer" ${i < canEd.length - 1 ? '' : 'disabled'}><svg class="i"><use href="#i-chevd"/></svg></button><button class="btn sm ghost" data-cdel="${i}" title="Retirar">${ic('trash')}</button></div>`).join('') || '<p class="muted">Sem canais. Use «Adicionar canal».</p>';
    $$('#cfCanais [data-cmv]').forEach(b => b.onclick = () => { canLer(); const i = +b.dataset.ci, j = i + +b.dataset.cmv; [canEd[i], canEd[j]] = [canEd[j], canEd[i]]; canDesenhar(); });
    $$('#cfCanais [data-cdel]').forEach(b => b.onclick = () => { canLer(); canEd.splice(+b.dataset.cdel, 1); canDesenhar(); });
  };
  canDesenhar();
  $('#cfCanAdd').onclick = () => { canLer(); canEd.push(''); canDesenhar(); const l = $$('#cfCanais input'); l[l.length - 1].focus(); };
  $('#cfCanSave').onclick = async () => {
    canLer();
    const lista = [...new Set(canEd.map(x => x.trim().replace(/\s+/g, ' ')).filter(Boolean))];
    if (!lista.length) return toast('Indique pelo menos um canal.', 'warn');
    if (lista.some(x => x.length > 60)) return toast('Cada canal pode ter no máximo 60 caracteres.', 'warn');
    if (!lista.includes(CANAL_FA) && !await confirmDlg(`A lista não inclui o canal «${CANAL_FA}». Sem ele, o campo do código Funchal Alerta deixa de aparecer nos novos pedidos. Guardar mesmo assim?`, {ok: 'Guardar'})) return;
    DB.d.config.canais = lista; DB.d.configMeta = Date.now(); DB.save(); if (!await DB.persist()) return; toast('Canais guardados.'); VIEWS.dados();
  };
  const resDesenhar = () => {
    const lista = residuosLista(), rever = residuosRever();
    /* gravar a lista tira dos «por rever» os que deixaram de existir ou foram revistos */
    const gravar = async (nova, revistos = []) => { const ant = DB.d.config.residuos, antR = DB.d.config.residuosRever; DB.d.config.residuos = nova; DB.d.config.residuosRever = rever.filter(x => nova.includes(x) && !revistos.includes(x)); if (await DB.persist()) return true; DB.d.config.residuos = ant; DB.d.config.residuosRever = antR; return false; };
    const fq = normObj($('#cfResFiltro')?.value);
    const vis = lista.map((n, i) => [n, i]).filter(([n]) => !fq || normObj(n).includes(fq)).sort((a, b) => rever.includes(b[0]) - rever.includes(a[0]));
    $('#cfResRev').innerHTML = rever.length ? `<div class="al warn" style="margin:10px 0 0">${ic('alert')}<div style="flex:1"><b>${rever.length} resíduo${rever.length > 1 ? 's' : ''} novo${rever.length > 1 ? 's' : ''} por rever</b>Acrescentado${rever.length > 1 ? 's' : ''} pelos colaboradores no Novo pedido. Confirme (✓), corrija o nome (lápis) ou elimine (caixote do lixo).</div><button class="btn sm" id="cfResAceitarTodos">${ic('check')}Aceitar todos</button></div>` : '';
    $('#cfRes').innerHTML = vis.length ? vis.map(([n, i]) => `<div class="resr${rever.includes(n) ? ' rev' : ''}"><span class="resn">${esc(n)}</span>${rever.includes(n) ? `<span class="rtag">novo · por rever</span><button type="button" class="ibtn" data-rok="${i}" title="Aceitar (fica na lista)">${ic('check')}</button>` : ''}<button type="button" class="ibtn" data-rid="${i}" title="Editar o nome">${ic('edit')}</button><button type="button" class="ibtn" data-rdel="${i}" title="Eliminar da lista">${ic('trash')}</button></div>`).join('') : `<div class="hint" style="margin:0">${lista.length ? 'Nenhum resíduo corresponde ao filtro.' : 'Lista vazia.'}</div>`;
    $$('#cfRes [data-rok]').forEach(b => b.onclick = async () => { const nome = lista[+b.dataset.rok]; if (!await gravar(lista, [nome])) return; toast(`«${nome}» foi aceite.`); resDesenhar(); });
    const at = $('#cfResAceitarTodos'); if (at) at.onclick = async () => { if (!await gravar(lista, rever)) return; toast('Todos os resíduos novos foram aceites.'); resDesenhar(); };
    $$('#cfRes [data-rdel]').forEach(b => b.onclick = async () => {
      const nome = lista[+b.dataset.rdel];
      if (!await confirmDlg(`Eliminar «${esc(nome)}» da lista de resíduos?<br><br>Os pedidos já registados com este resíduo não são alterados.`, {ok: 'Eliminar', danger: true, title: 'Eliminar resíduo'})) return;
      if (!await gravar(lista.filter(x => x !== nome))) return; toast(`«${nome}» foi eliminado da lista.`); resDesenhar();
    });
    $$('#cfRes [data-rid]').forEach(b => b.onclick = () => {
      const r = {nome: lista[+b.dataset.rid]};
      const m = modal({title: 'Editar resíduo', body: `<div class="f"><label>Nome</label><input class="in" id="rsNome" maxlength="120" value="${esc(r.nome)}"></div><div class="hint mt12">Os pedidos já registados mantêm o texto que foi gravado.</div>`,
        actions: [{label: 'Eliminar da lista', icon: 'trash', onClick: async close => { if (!await confirmDlg(`Eliminar «${esc(r.nome)}» da lista de resíduos?`, {ok: 'Eliminar', danger: true})) return; if (!await gravar(lista.filter(x => x !== r.nome))) return; close(); toast('Resíduo eliminado da lista.'); resDesenhar(); }}, {spacer: true},
          {label: 'Cancelar'}, {label: 'Guardar', cls: 'pri', icon: 'save', onClick: async close => {
            const nome = $('#rsNome', m.ov).value.replace(/\s+/g, ' ').trim(); if (!nome) return toast('Indique o nome do resíduo.', 'warn');
            if (lista.some(x => x !== r.nome && normObj(x) === normObj(nome))) return toast('Este resíduo já existe na lista.', 'warn');
            if (!await gravar(lista.map(x => x === r.nome ? nome : x), [r.nome])) return; close(); toast('Resíduo atualizado.'); resDesenhar(); }}]});
    });
  };
  resDesenhar();
  $('#cfResFiltro').addEventListener('input', resDesenhar);
  $('#cfResLimpar').onclick = () => {
    const {nova, mudou, antes} = residuosLimpeza();
    if (!mudou.length) return toast('A lista de resíduos já está limpa: um objeto por linha, sem quantidades nem repetidos.');
    const m = modal({title: 'Rever e limpar a lista de resíduos', wide: true, body: `<p class="muted" style="margin-top:0">Os nomes com vários objetos ou com quantidades são separados, os nomes passam ao singular e os repetidos são juntados. A lista passa de <b>${antes}</b> para <b>${nova.length}</b> resíduos. Os pedidos já registados não são alterados.</p>
      <div class="tw" style="max-height:420px;overflow:auto"><table class="t"><thead><tr><th>Na lista atual</th><th>Passa a</th></tr></thead><tbody>${mudou.map(x => `<tr><td>${esc(x.de)}</td><td>${x.para.length ? x.para.map(n => `<span class="tag" style="margin:1px 4px 1px 0;display:inline-block">${esc(n)}</span>`).join('') : '<span class="muted">(retirado)</span>'}${x.junto ? ' <span class="hint" style="margin:0">(repetido)</span>' : ''}</td></tr>`).join('')}</tbody></table></div>`,
      actions: [{label: 'Cancelar'}, {label: 'Aplicar a limpeza', cls: 'pri', icon: 'check', onClick: async close => {
        const ant = DB.d.config.residuos, antR = DB.d.config.residuosRever; DB.d.config.residuos = nova; DB.d.config.residuosRever = residuosRever().filter(x => nova.includes(x)); if (!await DB.persist()) { DB.d.config.residuos = ant; DB.d.config.residuosRever = antR; return; }
        close(); toast(`Lista de resíduos limpa: ${nova.length} resíduos.`); resDesenhar(); }}]});
  };
  $('#cfResAdd').onclick = async () => {
    let nome = $('#cfResNovo').value.replace(/\s+/g, ' ').trim(); if (!nome) return toast('Escreva o nome do resíduo.', 'warn');
    if (objPartir(nome).length > 1 || /^\d/.test(nome)) return toast('Escreva um resíduo de cada vez e sem quantidade (ex.: «Cadeira»).', 'warn');
    nome = objSingular(nome);
    const inval = objInvalido(nome); if (inval) return toast(inval, 'warn', 8000);
    const lista = residuosLista();
    if (lista.some(x => objChave(x) === objChave(nome))) return toast('Este resíduo já existe na lista.', 'warn');
    DB.d.config.residuos = [...lista, nome[0].toUpperCase() + nome.slice(1)]; if (!await DB.persist()) { DB.d.config.residuos = lista; return; } $('#cfResNovo').value = ''; toast('Resíduo adicionado à lista.'); resDesenhar();
  };
  $('#cfResNovo').onkeydown = e => { if (e.key === 'Enter') { e.preventDefault(); $('#cfResAdd').click(); } };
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
  if ($('#cfSmsAg')) $('#cfSmsAg').onchange = async e => {
    const on = e.target.checked, antes = !!DB.d.config.smsAtivo;
    DB.d.config.smsAtivo = on; DB.d.configMeta = Date.now(); DB.save();
    if (!await DB.persist()) { DB.d.config.smsAtivo = antes; e.target.checked = antes; return; }
    $('#cfSmsAgInfo').textContent = on ? 'Ativo: é possível enviar SMS em todas as situações — confirmação de agendamentos sem email e botão «SMS» nas notificações de cada pedido.' : 'Desativado: não é possível enviar SMS em nenhuma situação (confirmação de agendamentos sem email, botão «SMS» nas notificações de cada pedido). Ative quando for para começar a usar.';
    toast(on ? 'Envio de SMS ativado.' : 'Envio de SMS desativado.');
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
  $('#bkCsv').onclick = async () => { const backup = await Api.get('/app/export'); download(`remocoes_agendamentos_${hoje()}.csv`, toCSV(backup.dados.agend.filter(r => r.codigo !== 'A agendar').sort((a, b) => sortPT(a.data + a.horario, b.data + b.horario)), [...AG_COLS.slice(0, 4), ['estado', 'ESTADO'], ...AG_COLS.slice(4)].map(([k, l]) => ({label: l, get: r => k === 'estado' ? estadoDe(r) : k === 'data' ? fmtY(r.data) : k === 'dataRegisto' ? fmtDTs(r.dataRegisto) : k === 'numero' ? numeroPedido(r) : k === 'codigoFA' ? codigoFA(r) : r[k]}))), 'text/csv;charset=utf-8'); };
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
/* só os agendamentos vêm do Access; feriados e utilizadores são os do servidor */
const ACCESS_MAP = {tblagendamentos: 'agend'};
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
  const found = tabs.map(t => ({...t, dest: ACCESS_MAP[norm(t.name).replace(/[^a-z]/g, '')]})).filter(t => t.dest).sort((a, b) => (a.dest ? 0 : 1) - (b.dest ? 0 : 1) || sortPT(a.name, b.name));
  if (!found.some(t => t.dest)) return toast('O ficheiro não contém a tabela tblAgendamentos.', 'warn', 9000);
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
@stack('page-scripts')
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
async function init() {
  if (window.CIGMA_STATIC) await window.CigmaStandalone.ready();
  $('#logoutForm input[name="_token"]').value = window.CIGMA_CSRF;
  DB.load().then(() => startApp()).catch(e => toast(esc(e.message || e), 'err', 10000));
}
/* ---------- menu do utilizador: tema e terminar sessão ---------- */
function temaAtual() { return document.documentElement.dataset.tema === 'escuro' ? 'escuro' : 'claro'; }
function mudarTema(t) {
  if (t === 'escuro') document.documentElement.dataset.tema = 'escuro'; else delete document.documentElement.dataset.tema;
  try { localStorage.setItem('remocoes.tema', t); } catch { /* armazenamento indisponível */ }
}
function fecharMenuUtilizador() { const m = $('#uMenu'); if (m) m.remove(); document.removeEventListener('mousedown', fecharMenuFora, true); document.removeEventListener('keydown', fecharMenuEsc); }
function fecharMenuFora(e) { if (!e.target.closest('#uMenu,#userChip')) fecharMenuUtilizador(); }
function fecharMenuEsc(e) { if (e.key === 'Escape') fecharMenuUtilizador(); }
function menuUtilizador() {
  if ($('#uMenu')) return fecharMenuUtilizador();
  const u = Session.user || {}; const nome = nomeCurto(u.nome) || u.utilizador || '';
  const ini = esc((nome || '?').split(/\s+/).map(s => s[0]).slice(0, 2).join('').toUpperCase());
  const m = document.createElement('div'); m.className = 'umenu'; m.id = 'uMenu'; m.setAttribute('role', 'menu');
  const desenhar = () => {
    const t = temaAtual();
    m.innerHTML = `<div class="uh"><div class="av">${ini}</div><div><b>${esc(u.nome || nome)}</b><small>${esc(u.utilizador || '')}${u.isAdministrator ? ' · administrador' : ''}</small></div></div>
      <div class="ul">Tema</div>
      <div class="seg"><button data-tema="claro" class="${t === 'claro' ? 'on' : ''}">${ic('sun')}Claro</button><button data-tema="escuro" class="${t === 'escuro' ? 'on' : ''}">${ic('moon')}Escuro</button></div>
      <hr><button class="ui dan" id="uSair" role="menuitem">${ic('logout')}Terminar sessão</button>`;
    m.querySelectorAll('[data-tema]').forEach(b => b.onclick = () => { mudarTema(b.dataset.tema); desenhar(); });
    m.querySelector('#uSair').onclick = () => { fecharMenuUtilizador(); terminarSessao(); };
  };
  desenhar(); document.body.append(m);
  const r = $('#userChip').getBoundingClientRect();
  m.style.top = (r.bottom + 8) + 'px'; m.style.right = Math.max(8, innerWidth - r.right) + 'px';
  document.addEventListener('mousedown', fecharMenuFora, true); document.addEventListener('keydown', fecharMenuEsc);
}
async function terminarSessao() {
  if (!window.CIGMA_STATIC) return $('#logoutForm').requestSubmit();
  if (UI.view === 'novo' && !await sairNovo(false)) return;
  if (R.editing && R.dirty && !await confirmDlg('Existem alterações por gravar. Terminar sessão sem as guardar?', {ok: 'Terminar sessão', danger: true})) return;
  if (DB.saveDirty && !await DB.flush()) return;
  await libertarHoldsDestePosto();
  if (R.editing && R.rec) await DB.releaseLock('agend:' + R.rec.id);
  R.editing = false; R.dirty = false;
  await window.CigmaStandalone.logout();
}
async function startApp() {
  initNotas(); renderNotasDot(); renderUserChip();
  $('#userChip').title = 'Conta, tema e terminar sessão';
  $('#userChip').onclick = e => { e.stopPropagation(); menuUtilizador(); };
  window.addEventListener('beforeunload', e => {
    if (DB.saveDirty || DB.saveBusy) { e.preventDefault(); e.returnValue = ''; return; }
    if (UI.view === 'reg' && R.editing && R.dirty) { e.preventDefault(); e.returnValue = ''; return; }
    if (UI.view === 'novo' && holdAtual() && NF.some(k => String(N.f[k] || '').trim())) { e.preventDefault(); e.returnValue = ''; }
  });
  window.addEventListener('pagehide', () => { libertarHoldsDestePosto(); if (UI.view === 'reg' && R.editing && R.rec) Api.request('/agenda/' + encodeURIComponent(R.rec.id) + '/lock', {method: 'POST', keepalive: true, body: {session: SID, release: true}}).catch(() => {}); });
  window.addEventListener('pageshow', event => { if (event.persisted) location.reload(); });
  window.addEventListener('focus', () => DB.check());
  document.addEventListener('visibilitychange', () => { if (!document.hidden) { renovarHold(); DB.check(); } });
  limparExpirados();
  setInterval(tickExp, 1000);
  setInterval(() => DB.check(), 8000);
  setInterval(() => { renovarHold(); if (limparExpirados() && !$('.ov') && UI.view !== 'novo') render(); }, 30000);
  renderSyncChip();
  const params = UI.params;
  if (UI.view === 'reg') { const previousUrl = new URL(window.CIGMA_PAGE.returnUrl, location.href); const previousView = window.CIGMA_STATIC ? window.CigmaStandalone.page(previousUrl.href).view : Object.keys(window.CIGMA_ROUTES).find(view => view !== 'reg' && window.CIGMA_ROUTES[view] === previousUrl.pathname) || 'agenda'; UI.prev = {view: previousView, params: Object.fromEntries(previousUrl.searchParams)}; }
  if (UI.view === 'agenda') { Object.assign(CQ, {q: params.q || '', estado: params.estado || '', periodo: params.periodo || 'todos', page: Number(params.page || 1)}); }
  if (UI.view === 'estatisticas') { ST.ano = params.ano || ST.ano; ST.mes = params.mes || ''; ST.base = params.base === 'registo' ? 'registo' : 'servico'; }
  if (UI.view === 'reg') {
    try { await DB.detail(params.id, true); R.rec = DB.get('agend', params.id); await DB.range(R.rec.data, R.rec.data, true); }
    catch (error) { $('#view').innerHTML = `<div class="empty"><h1>Registo indisponível</h1><p>${esc(error.message)}</p><a class="btn" href="${esc(window.CIGMA_PAGE.returnUrl)}">Voltar à agenda</a></div>`; renderNav(); return; }
  }
  if (UI.view === 'novo') { abrirNovo({novo: true, ...params}); if (params.mes && !params.dia) N.mes = params.mes; }
  render();
  if (UI.view === 'novo' && params.dia && params.horario) { await DB.range(params.dia, params.dia, true); await escolherHorario(params.dia, params.horario); }
  if (PREVIEW) { avisoPreVisualizacao(); return; }
  if (!window.CIGMA_STATIC && location.protocol === 'file:' && location.hostname) avisoCaminhoRede();
}
window.addEventListener('unhandledrejection', event => { event.preventDefault(); toast(esc(event.reason?.message || event.reason || 'Erro ao carregar dados.'), 'err', 10000); });
init();
</script>
</body>
</html>

@endverbatim
