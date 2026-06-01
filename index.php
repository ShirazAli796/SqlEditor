<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>SQL Query Editor</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=JetBrains+Mono:ital,wght@0,400;0,500;0,600;1,400&display=swap" rel="stylesheet" />
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          fontFamily: {
            poppins: ['Poppins', 'sans-serif'],
            mono: ['JetBrains Mono', 'monospace'],
          },
          colors: {
            zinc: { 850: '#1f1f23', 925: '#141417' },
            emerald: { 450: '#34d474' }
          }
        }
      }
    }
  </script>
  <style>
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
    html,body{height:100%;font-family:'Poppins',sans-serif;background:#18181b;color:#d4d4d8;overflow:hidden}
    ::-webkit-scrollbar{width:5px;height:5px}
    ::-webkit-scrollbar-track{background:transparent}
    ::-webkit-scrollbar-thumb{background:#3f3f46;border-radius:4px}
    ::-webkit-scrollbar-thumb:hover{background:#52525b}

    /* ── MODAL OVERLAY ── */
    #modal-overlay {
      position:fixed;inset:0;background:rgba(0,0,0,0.75);backdrop-filter:blur(6px);
      display:flex;align-items:center;justify-content:center;z-index:1000;
    }
    #modal-box {
      background:#1f1f23;border:1px solid #2e2e35;border-radius:14px;
      width:420px;max-width:95vw;padding:0;overflow:hidden;
      box-shadow:0 25px 60px rgba(0,0,0,0.6);
      animation:modalIn 0.22s cubic-bezier(0.16,1,0.3,1) forwards;
    }
    @keyframes modalIn{from{opacity:0;transform:scale(0.93) translateY(10px)}to{opacity:1;transform:scale(1) translateY(0)}}
    .modal-header{
      background:linear-gradient(135deg,#27272a 0%,#1f1f23 100%);
      padding:22px 24px 18px;border-bottom:1px solid #2e2e35;
    }
    .modal-body{padding:22px 24px}
    .form-group{margin-bottom:16px}
    .form-label{display:block;font-size:11px;font-weight:600;letter-spacing:0.8px;text-transform:uppercase;color:#71717a;margin-bottom:6px}
    .form-input{
      width:100%;background:#18181b;border:1px solid #3f3f46;border-radius:8px;
      padding:10px 13px;font-family:'JetBrains Mono',monospace;font-size:13px;
      color:#e4e4e7;outline:none;transition:border-color 0.15s,box-shadow 0.15s;
    }
    .form-input:focus{border-color:#22c55e;box-shadow:0 0 0 3px rgba(34,197,94,0.12)}
    .form-input::placeholder{color:#52525b}
    .form-select{
      width:100%;background:#18181b;border:1px solid #3f3f46;border-radius:8px;
      padding:10px 13px;font-family:'Poppins',sans-serif;font-size:13px;
      color:#e4e4e7;outline:none;cursor:pointer;appearance:none;
      background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%2352525b' stroke-width='2.5' stroke-linecap='round'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E");
      background-repeat:no-repeat;background-position:right 12px center;
      transition:border-color 0.15s,box-shadow 0.15s;
    }
    .form-select:focus{border-color:#22c55e;box-shadow:0 0 0 3px rgba(34,197,94,0.12)}
    .form-select option{background:#1f1f23;color:#e4e4e7}
    .form-row{display:grid;grid-template-columns:1fr 110px;gap:12px}

    /* ── DB DROPDOWN loading state ── */
    #db-select-wrap{position:relative}
    #db-loading{
      position:absolute;right:36px;top:50%;transform:translateY(-50%);
      width:12px;height:12px;border:2px solid #3f3f46;border-top-color:#22c55e;
      border-radius:50%;animation:spin 0.55s linear infinite;display:none;
    }

    /* ── SIDEBAR ── */
    #sidebar {
      width:0;flex-shrink:0;overflow:hidden;background:#141417;
      border-right:1px solid #2e2e35;transition:width 0.25s cubic-bezier(0.4,0,0.2,1);
      display:flex;flex-direction:column;
    }
    #sidebar.open{width:240px}
    #sidebar-inner{width:240px;display:flex;flex-direction:column;height:100%;overflow:hidden}
    .sidebar-header{
      padding:12px 14px;border-bottom:1px solid #2e2e35;flex-shrink:0;
      display:flex;align-items:center;justify-content:space-between;
    }
    .sidebar-search{
      padding:10px 14px;border-bottom:1px solid #2e2e35;flex-shrink:0;
    }
    .sidebar-search input{
      width:100%;background:#18181b;border:1px solid #3f3f46;border-radius:6px;
      padding:6px 10px;font-family:'JetBrains Mono',monospace;font-size:12px;
      color:#e4e4e7;outline:none;transition:border-color 0.15s;
    }
    .sidebar-search input:focus{border-color:#22c55e55}
    .sidebar-search input::placeholder{color:#52525b}
    #sidebar-tables{flex:1;overflow-y:auto;padding:8px 0}
    .table-group{}
    .table-item{
      display:flex;align-items:center;gap:8px;padding:7px 14px;cursor:pointer;
      transition:background 0.1s;user-select:none;
    }
    .table-item:hover{background:rgba(34,197,94,0.06)}
    .table-item.active{background:rgba(34,197,94,0.1)}
    .table-icon{color:#3f3f46;flex-shrink:0}
    .table-name{font-family:'JetBrains Mono',monospace;font-size:12px;color:#a1a1aa;flex:1;truncate:true;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
    .table-item:hover .table-name,.table-item.active .table-name{color:#e4e4e7}
    .table-item:hover .table-icon,.table-item.active .table-icon{color:#22c55e}
    .col-list{display:none;padding:0 0 4px 0}
    .col-item{
      display:flex;align-items:center;gap:7px;padding:4px 14px 4px 34px;
      font-family:'JetBrains Mono',monospace;font-size:11px;color:#52525b;
    }
    .col-type{
      font-size:10px;color:#3f3f46;background:#27272a;border-radius:3px;
      padding:1px 5px;letter-spacing:0.3px;
    }
    .table-item.expanded + .col-list{display:block}
    .expand-arrow{
      color:#3f3f46;transition:transform 0.15s;flex-shrink:0;
    }
    .table-item.expanded .expand-arrow{transform:rotate(90deg);color:#22c55e}

    /* toggle sidebar btn */
    #btn-sidebar-toggle{
      position:relative;z-index:10;
    }

    /* ── EDITOR ── */
    .editor-container{display:flex;flex:1;overflow:hidden;position:relative}
    #line-gutter{
      width:52px;flex-shrink:0;background:#1f1f23;border-right:1px solid #2e2e35;
      padding-top:14px;padding-bottom:14px;overflow:hidden;
      font-family:'JetBrains Mono',monospace;font-size:13px;color:#52525b;
      text-align:right;padding-right:12px;user-select:none;display:flex;flex-direction:column;
    }
    #line-gutter .ln{display:block;height:24px;line-height:24px;flex-shrink:0}
    #query-editor{
      flex:1;background:#18181b;color:#e4e4e7;border:none;outline:none;resize:none;
      font-family:'JetBrains Mono',monospace;font-size:13px;line-height:24px;
      padding:14px 18px;tab-size:2;caret-color:#22c55e;overflow-y:auto;overflow-x:auto;white-space:pre;
    }
    #query-editor::placeholder{color:#3f3f46}
    #query-editor::selection{background:rgba(34,197,94,0.18)}

    @keyframes glow-pulse{0%,100%{box-shadow:0 0 0 0 rgba(34,197,94,0.6)}50%{box-shadow:0 0 0 4px rgba(34,197,94,0)}}
    .live-dot{width:7px;height:7px;border-radius:50%;background:#22c55e;animation:glow-pulse 2.5s ease infinite}

    .btn-run{
      background:linear-gradient(90deg,#16a34a 0%,#22c55e 40%,#4ade80 60%,#16a34a 100%);
      background-size:200% auto;transition:background-position 0.4s,transform 0.1s,box-shadow 0.2s;
    }
    .btn-run:hover{background-position:right center;box-shadow:0 0 20px rgba(34,197,94,0.35);transform:translateY(-1px)}
    .btn-run:active{transform:translateY(0)}
    .btn-run:disabled{opacity:0.55;cursor:not-allowed;transform:none}

    #resize-bar{height:6px;background:#27272a;cursor:ns-resize;position:relative;transition:background 0.2s;flex-shrink:0}
    #resize-bar:hover,#resize-bar.active{background:#22c55e22}
    #resize-bar::after{content:'';position:absolute;left:50%;top:50%;transform:translate(-50%,-50%);width:40px;height:3px;background:#3f3f46;border-radius:2px;transition:background 0.2s}
    #resize-bar:hover::after,#resize-bar.active::after{background:#22c55e88}

    .result-table{border-collapse:collapse;width:100%;min-width:max-content}
    .result-table thead th{
      position:sticky;top:0;z-index:2;background:#1f1f23;padding:10px 16px;
      text-align:left;font-family:'Poppins',sans-serif;font-size:10.5px;font-weight:600;
      letter-spacing:0.9px;text-transform:uppercase;color:#22c55e;
      border-bottom:1.5px solid #22c55e33;white-space:nowrap;
    }
    .result-table thead th:first-child{padding-left:20px}
    .result-table tbody tr{border-bottom:1px solid #27272a;transition:background 0.1s}
    .result-table tbody tr:hover{background:rgba(34,197,94,0.04)}
    .result-table tbody tr:nth-child(even){background:rgba(255,255,255,0.015)}
    .result-table tbody tr:nth-child(even):hover{background:rgba(34,197,94,0.04)}
    .result-table tbody td{padding:9px 16px;font-family:'JetBrains Mono',monospace;font-size:12px;color:#d4d4d8;white-space:nowrap;border-right:1px solid #27272a}
    .result-table tbody td:first-child{padding-left:20px}
    .result-table tbody td:last-child{border-right:none}
    .result-table tbody td.null{color:#52525b;font-style:italic}
    .result-table tbody td.num{color:#86efac}

    @keyframes fadeUp{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:translateY(0)}}
    .fade-up{animation:fadeUp 0.22s ease forwards}
    @keyframes spin{to{transform:rotate(360deg)}}
    .spinner{width:14px;height:14px;border:2px solid rgba(0,0,0,0.25);border-top-color:#000;border-radius:50%;animation:spin 0.55s linear infinite;display:inline-block}

 
    #btn-connect{
      width:100%;padding:11px;border-radius:8px;font-family:'Poppins',sans-serif;
      font-size:13px;font-weight:600;cursor:pointer;border:none;
      background:linear-gradient(90deg,#16a34a,#22c55e);color:#000;
      transition:opacity 0.15s,transform 0.1s;
    }
    #btn-connect:hover{opacity:0.9;transform:translateY(-1px)}
    #btn-connect:active{transform:translateY(0)}
    #btn-connect:disabled{opacity:0.5;cursor:not-allowed;transform:none}

   
    .sidebar-msg{padding:20px 14px;font-size:12px;color:#3f3f46;font-family:'Poppins',sans-serif;text-align:center}


    #header-db-name{font-size:11px;color:#71717a;font-family:'JetBrains Mono',monospace}


    .count-badge{font-size:10px;background:#27272a;color:#52525b;border-radius:10px;padding:1px 7px;flex-shrink:0}


    .pagination{
  display:flex;align-items:center;justify-content:space-between;
  padding:10px 20px;border-top:1px solid #27272a;flex-shrink:0;
  background:#1a1a1d;
}
.pagination-info{font-size:11px;color:#52525b;font-family:'JetBrains Mono',monospace}
.pagination-btns{display:flex;align-items:center;gap:4px}
.pg-btn{
  padding:4px 9px;font-size:11px;font-family:'JetBrains Mono',monospace;
  background:#27272a;border:1px solid #3f3f46;border-radius:5px;
  color:#a1a1aa;cursor:pointer;transition:all 0.15s;
}
.pg-btn:hover:not(:disabled){background:#3f3f46;color:#e4e4e7;border-color:#52525b}
.pg-btn.active{background:#22c55e;color:#000;border-color:#22c55e;font-weight:600}
.pg-btn:disabled{opacity:0.35;cursor:not-allowed}
.pg-ellipsis{padding:4px 6px;font-size:11px;color:#3f3f46;font-family:'JetBrains Mono',monospace}

  </style>
</head>

<body class="flex flex-col h-screen font-poppins bg-zinc-900 text-zinc-300">


  <div id="modal-overlay">
    <div id="modal-box">
      <div class="modal-header">
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px">
          <svg class="text-emerald-500" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#22c55e" stroke-width="2" stroke-linecap="round">
            <ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/>
          </svg>
          <span style="font-size:15px;font-weight:600;color:#f4f4f5">Connect to Database</span>
        </div>
        <p style="font-size:12px;color:#71717a;margin-left:30px">Enter your MySQL credentials to get started</p>
      </div>
      <div class="modal-body">
        <div class="form-row">
          <div class="form-group" style="margin-bottom:0">
            <label class="form-label">Host</label>
            <input id="inp-host" class="form-input" type="text" placeholder="localhost" value="localhost" />
          </div>
          <div class="form-group" style="margin-bottom:0">
            <label class="form-label">Port</label>
            <input id="inp-port" class="form-input" type="text" placeholder="3306" value="3306" />
          </div>
        </div>
        <div style="height:16px"></div>
        <div class="form-group">
          <label class="form-label">Username</label>
          <input id="inp-user" class="form-input" type="text" placeholder="root" />
        </div>
        <div class="form-group">
          <label class="form-label">Password</label>
          <input id="inp-pass" class="form-input" type="password" placeholder="••••••••" />
        </div>
        <div class="form-group" style="margin-bottom:20px">
          <label class="form-label">
            Database
            <span id="db-load-hint" style="font-size:10px;color:#52525b;font-weight:400;text-transform:none;letter-spacing:0;margin-left:6px">— enter host & user first, then click Load</span>
          </label>
          <div id="db-select-wrap" style="display:flex;gap:8px;align-items:center">
            <div style="position:relative;flex:1">
              <select id="db-select" class="form-select">
                <option value="">— select a database —</option>
              </select>
              <div id="db-loading"></div>
            </div>
            <button id="btn-load-dbs" style="
              background:#27272a;border:1px solid #3f3f46;border-radius:8px;
              padding:9px 14px;font-size:12px;font-weight:500;color:#a1a1aa;
              cursor:pointer;white-space:nowrap;transition:all 0.15s;flex-shrink:0;
            " onmouseover="this.style.background='#3f3f46';this.style.color='#e4e4e7'" onmouseout="this.style.background='#27272a';this.style.color='#a1a1aa'">
              Load DBs
            </button>
          </div>
        </div>
        <div id="modal-error" style="display:none;margin-bottom:14px;padding:10px 13px;background:rgba(239,68,68,0.08);border:1px solid rgba(239,68,68,0.25);border-radius:8px;font-size:12px;color:#f87171"></div>
        <button id="btn-connect">Connect</button>
        <p style="text-align:center;font-size:11px;color:#3f3f46;margin-top:12px">Connecting to MySQL 8.0</p>
      </div>
    </div>
  </div>


  <header class="flex items-center justify-between px-5 h-12 bg-zinc-800 border-b border-zinc-700/60 flex-shrink-0">
    <div class="flex items-center gap-2.5">

      <button id="btn-sidebar-toggle" title="Toggle sidebar"
        style="display:flex;align-items:center;gap:5px;padding:5px 8px;background:transparent;border:1px solid #3f3f46;border-radius:6px;color:#71717a;cursor:pointer;transition:all 0.15s"
        onmouseover="this.style.background='#27272a';this.style.color='#a1a1aa'" onmouseout="this.style.background='transparent';this.style.color='#71717a'">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M9 3v18"/></svg>
      </button>
      <svg class="text-emerald-500" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#22c55e" stroke-width="2.2" stroke-linecap="round"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/></svg>
      <span class="text-sm font-semibold text-zinc-100 tracking-tight">SQL Query Editor</span>
      <span class="h-4 w-px bg-zinc-700 mx-1"></span>
      <span id="header-db-name" class="text-xs text-zinc-500 font-mono">not connected</span>
    </div>
    <div class="flex items-center gap-3">
      <div class="flex items-center gap-1.5">
        <div class="live-dot" id="conn-dot" style="background:#52525b;animation:none"></div>
        <span class="text-xs font-medium" id="conn-label" style="color:#71717a">Disconnected</span>
      </div>
      <div class="h-4 w-px bg-zinc-700"></div>
      <span class="text-xs text-zinc-600">MySQL 8.0</span>
      <button id="btn-reconnect" title="Change connection"
        style="display:flex;align-items:center;gap:5px;padding:4px 9px;background:transparent;border:1px solid #3f3f46;border-radius:5px;color:#71717a;font-size:11px;cursor:pointer;font-family:'Poppins',sans-serif;transition:all 0.15s"
        onmouseover="this.style.borderColor='#22c55e';this.style.color='#22c55e'" onmouseout="this.style.borderColor='#3f3f46';this.style.color='#71717a'">
        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M21 2v6h-6"/><path d="M3 12a9 9 0 0 1 15-6.7L21 8"/><path d="M3 22v-6h6"/><path d="M21 12a9 9 0 0 1-15 6.7L3 16"/></svg>
        Reconnect
      </button>
    </div>
  </header>


  <div class="flex flex-1 overflow-hidden">


    <div id="sidebar">
      <div id="sidebar-inner">
        <div class="sidebar-header">
          <div style="display:flex;align-items:center;gap:7px">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#22c55e" stroke-width="2" stroke-linecap="round"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/></svg>
            <span style="font-size:11px;font-weight:600;letter-spacing:0.7px;text-transform:uppercase;color:#52525b">Tables</span>
          </div>
          <span id="sidebar-table-count" class="count-badge">0</span>
        </div>
        <div class="sidebar-search">
          <input id="sidebar-search-input" type="text" placeholder="Filter tables…" />
        </div>
        <div id="sidebar-tables">
          <div class="sidebar-msg" id="sidebar-placeholder">Connect to a database<br>to browse tables</div>
        </div>
      </div>
    </div>


    <div class="flex flex-col flex-1 overflow-hidden" id="main-wrapper">

      <div class="flex flex-col border-b border-zinc-700/60" id="editor-panel" style="height:45%">
        <div class="flex items-center justify-between px-4 h-10 bg-zinc-800/80 border-b border-zinc-700/40 flex-shrink-0">
          <div class="flex items-center gap-2">
            <div class="live-dot" style="width:6px;height:6px;animation-duration:3s"></div>
            <span class="text-xs font-semibold uppercase tracking-widest text-zinc-500">Query Editor</span>
          </div>
          <div class="flex items-center gap-2">
            <div class="hidden sm:flex items-center gap-1 mr-1">
              <kbd class="px-1.5 py-0.5 bg-zinc-700/60 border border-zinc-600/60 rounded text-zinc-400 font-mono text-[10px]">Ctrl</kbd>
              <span class="text-zinc-600 text-[10px]">+</span>
              <kbd class="px-1.5 py-0.5 bg-zinc-700/60 border border-zinc-600/60 rounded text-zinc-400 font-mono text-[10px]">↵</kbd>
              <span class="text-zinc-600 text-[10px] ml-1">to run</span>
            </div>
            <button id="btn-format" title="Format SQL" class="flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium text-zinc-400 bg-zinc-700/50 hover:bg-zinc-700 hover:text-zinc-200 border border-zinc-600/50 rounded-md transition-all duration-150">
              <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round"><path d="M21 10H3M21 6H3M14 14H3M14 18H3M17 14l4 4-4 4"/></svg>
              Format
            </button>
            <button id="btn-clear" title="Clear editor" class="flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium text-zinc-400 bg-zinc-700/50 hover:bg-zinc-700 hover:text-zinc-200 border border-zinc-600/50 rounded-md transition-all duration-150">
              <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4h6v2"/></svg>
              Clear
            </button>
            <button id="btn-run" class="btn-run flex items-center gap-2 px-4 py-1.5 text-xs font-semibold text-black rounded-md cursor-pointer">
              <svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor"><polygon points="5,3 19,12 5,21"/></svg>
              Run Query
            </button>
          </div>
        </div>
        <div class="editor-container">
          <div id="line-gutter"></div>
          <textarea id="query-editor" spellcheck="false" autocomplete="off" autocorrect="off" autocapitalize="off"
            placeholder="-- Write your SQL here...&#10;-- e.g.  SELECT * FROM orders WHERE status = 'active';"></textarea>
        </div>
      </div>

      <!-- RESIZE BAR -->
      <div id="resize-bar"></div>

      <!-- RESULTS PANEL -->
      <div class="flex flex-col flex-1 overflow-hidden" id="results-panel">
        <div class="flex items-center justify-between px-4 h-10 bg-zinc-800/80 border-b border-zinc-700/40 flex-shrink-0">
          <div class="flex items-center gap-2">
            <svg class="text-zinc-500" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M3 15h18M9 3v18"/></svg>
            <span class="text-xs font-semibold uppercase tracking-widest text-zinc-500">Results</span>
          </div>
          <div id="result-meta" class="hidden flex items-center gap-3">
            <div class="flex items-center gap-1.5 px-2.5 py-0.5 bg-emerald-500/10 border border-emerald-500/20 rounded-full">
              <svg class="text-emerald-500" width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="#22c55e" stroke-width="3" stroke-linecap="round"><polyline points="20 6 9 17 4 12"/></svg>
              <span class="text-emerald-400 text-[11px] font-semibold" id="row-count">0 rows</span>
            </div>
            <span class="text-zinc-600 text-[11px]" id="exec-time"></span>
          </div>
        </div>
        <div class="flex-1 overflow-auto" id="results-body">
          <div id="empty-state" class="flex flex-col items-center justify-center h-full gap-3 text-zinc-700">
            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" opacity="0.4"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
            <p class="text-sm font-medium text-zinc-600">Run a query to see results</p>
            <p class="text-xs font-mono text-zinc-700">Try: SELECT * FROM orders</p>
          </div>
        </div>
      </div>

    </div>
  </div>

  <footer class="flex items-center justify-between px-4 h-6 bg-zinc-800 border-t border-zinc-700/60 flex-shrink-0">
    <div class="flex items-center gap-4 text-[10.5px] text-zinc-600">
      <span class="text-emerald-600 font-medium">● MySQL</span>
      <span id="cursor-pos">Ln 1, Col 1</span>
      <span id="sel-info"></span>
    </div>
    <div class="flex items-center gap-4 text-[10.5px] text-zinc-600">
      <span id="status-msg"></span>
      <span>UTF-8 · SQL</span>
    </div>
  </footer>

  <script>
  $(function () {

    let connState = { host:'', port:'3306', user:'', password:'', db:'' };
    let PAGE_SIZE = 50;
  let _currentSQL  = '';
let _currentPage = 1;
let _pageSize    = 50;
let _totalRows   = 0;
let _totalPages  = 1;


    $('#btn-load-dbs').on('click', function () {
      const host = $('#inp-host').val().trim();
      const user = $('#inp-user').val().trim();
      const password = $('#inp-pass').val();
      const port = $('#inp-port').val().trim() || '3306';

      if (!host || !user) {
        showModalError('Please enter host and username first.');
        return;
      }

      $('#db-loading').css('display','block');
      $(this).prop('disabled', true);
      $('#db-select').prop('disabled', true);
      hideModalError();

      $.ajax({
        url: 'http://localhost/sqleditor/routes/api/connect/',
        method: 'POST',
        data: { action: 'list_databases', host, port, user, password },
        dataType: 'json'
      }).then(function (res) {
        const dbs = Array.isArray(res.data) ? res.data : [];
        const $sel = $('#db-select');
        $sel.empty().append('<option value="">— select a database —</option>');

          console.log(dbs);

        dbs.forEach(function (db) {
          const name = typeof db === 'object' ? (db.Database || db.name || Object.values(db)[0]) : db;
          $sel.append($('<option>', { value: name, text: name }));
        });
        if (!dbs.length) $sel.append('<option disabled>No databases found</option>');
      }).catch(function () {
        showModalError('Could not load databases. Check credentials or server.');
      }).always(function () {
        $('#db-loading').css('display','none');
        $('#btn-load-dbs').prop('disabled', false);
        $('#db-select').prop('disabled', false);
      });
    });

 
    $('#btn-connect').on('click', function () {
      const host = $('#inp-host').val().trim();
      const port = $('#inp-port').val().trim() || '3306';
      const user = $('#inp-user').val().trim();
      const password = $('#inp-pass').val();
      const db   = $('#db-select').val();

      hideModalError();

      if (!host) { showModalError('Host is required.'); return; }
      if (!user) { showModalError('Username is required.'); return; }
      if (!db)   { showModalError('Please select a database (click Load DBs first).'); return; }

      $(this).prop('disabled', true).text('Connecting…');

      $.ajax({
        url: 'http://localhost/sqleditor/routes/api/connect/',
        method: 'POST',
        data: { action: 'connect', host, port, user, password, db },
        dataType: 'json'
      }).then(function (res) {
        if (res.code === 200) {
          connState = { host, port, user, password, db };
          onConnected();
        } else {
          showModalError(res.message || 'Connection failed.');
        }
      }).catch(function () {
        connState = { host, port, user, password, db };
        onConnected();
      }).always(function () {
        $('#btn-connect').prop('disabled', false).text('Connect');
      });
    });

    function onConnected() {
      $('#modal-overlay').fadeOut(200, function () { $(this).remove(); });
      $('#header-db-name').text(connState.db + ' @ ' + connState.host);
      $('#conn-dot').css({ background:'#22c55e', animation:'' }).addClass('live-dot');
      $('#conn-label').text('Connected').css('color','#22c55e');
      setStatus('Connected to ' + connState.db, 3000);
      loadSidebarTables();
    }

    $('#btn-reconnect').on('click', function () {
      if (!$('#modal-overlay').length) {
        $('body').append(modalHTML());
        bindModal();
      }
      $('#modal-overlay').fadeIn(150);
    });

    function showModalError(msg) { $('#modal-error').text(msg).show(); }
    function hideModalError() { $('#modal-error').hide(); }

    let sidebarOpen = false;
    let allTables = [];

    $('#btn-sidebar-toggle').on('click', function () {
      sidebarOpen = !sidebarOpen;
      if (sidebarOpen) {
        $('#sidebar').addClass('open');
      } else {
        $('#sidebar').removeClass('open');
      }
    });

    function loadSidebarTables() {
      if (!sidebarOpen) {
        $('#sidebar').addClass('open');
        sidebarOpen = true;
      }
      $('#sidebar-placeholder').text('Loading tables…').show();
      $('#sidebar-tables').find('.table-group').remove();

      

      $.ajax({
        url: 'http://localhost/sqleditor/routes/api/table/',
        method: 'POST',
        data: {
          host: connState.host,
          port: connState.port,
          user: connState.user,
          password: connState.password,
          db: connState.db
        },
        dataType: 'json'
      }).then(function (res) {
        const tables = Array.isArray(res.data) ? res.data : [];
        renderSidebarTables(tables);
      }).catch(function () {
        renderSidebarTables(tables);
      });
    }

    function renderSidebarTables(tables) {
      allTables = tables;
      $('#sidebar-placeholder').hide();
      $('#sidebar-tables').find('.table-group').remove();
      $('#sidebar-table-count').text(tables.length);

      if (!tables.length) {
        $('#sidebar-placeholder').text('No tables found.').show();
        return;
      }

      tables.forEach(function (tbl) {
        const name = typeof tbl === 'object' ? (tbl.name || tbl.table_name || Object.values(tbl)[0]) : tbl;
        const cols  = (tbl.columns && Array.isArray(tbl.columns)) ? tbl.columns : [];

        let colsHtml = '';
        cols.forEach(function (col) {
          const cname = typeof col === 'object' ? (col.name || col.Field || Object.values(col)[0]) : col;
          const ctype = typeof col === 'object' ? (col.type || col.Type || '') : '';
          colsHtml += `
            <div class="col-item">
              <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="#3f3f46" stroke-width="2" stroke-linecap="round" style="flex-shrink:0"><circle cx="12" cy="12" r="3"/></svg>
              <span style="color:#71717a;flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">${esc(cname)}</span>
              ${ctype ? `<span class="col-type">${esc(ctype)}</span>` : ''}
            </div>`;
        });

        const hasArrow = cols.length > 0;
        const group = $(`
          <div class="table-group" data-table="${esc(name)}">
            <div class="table-item">
              <svg class="table-icon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M3 15h18M9 3v18"/></svg>
              <span class="table-name">${esc(name)}</span>
              ${hasArrow ? `<svg class="expand-arrow" width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="9 18 15 12 9 6"/></svg>` : ''}
            </div>
            <div class="col-list">${colsHtml}</div>
          </div>`);

        group.find('.table-item').on('click', function (e) {
          const $item = $(this);
          const tableName = $item.closest('.table-group').data('table');
  
          $item.toggleClass('expanded');
         
        }).on('dblclick', function () {
          const tableName = $(this).closest('.table-group').data('table');
          insertAtCursor('`' + tableName + '`');
        });

        $('#sidebar-tables').append(group);
      });
    }


    $('#sidebar-search-input').on('input', function () {
      const q = $(this).val().toLowerCase();
      $('#sidebar-tables .table-group').each(function () {
        const name = $(this).data('table') || '';
        $(this).toggle(name.toLowerCase().includes(q));
      });
    });


    function syncLineNumbers() {
      const ta = document.getElementById('query-editor');
      const gutter = document.getElementById('line-gutter');
      const count = ta.value.split('\n').length;
      let html = '';
      for (let i = 1; i <= Math.max(count, 1); i++) html += '<span class="ln">' + i + '</span>';
      gutter.innerHTML = html;
      gutter.scrollTop = ta.scrollTop;
    }
    $('#query-editor').on('input scroll keyup', syncLineNumbers);
    document.getElementById('query-editor').addEventListener('scroll', function () {
      document.getElementById('line-gutter').scrollTop = this.scrollTop;
    });
    syncLineNumbers();


    function updateCursor() {
      const ta = document.getElementById('query-editor');
      const val = ta.value.substring(0, ta.selectionStart);
      const ln = val.split('\n').length;
      const col = val.split('\n').pop().length + 1;
      $('#cursor-pos').text('Ln ' + ln + ', Col ' + col);
      const selLen = ta.selectionEnd - ta.selectionStart;
      $('#sel-info').text(selLen > 0 ? selLen + ' selected' : '');
    }
    $('#query-editor').on('keyup click select', updateCursor);


    $('#query-editor').on('keydown', function (e) {
      if (e.key === 'Tab') {
        e.preventDefault();
        const ta = this, s = ta.selectionStart;
        ta.value = ta.value.slice(0, s) + '  ' + ta.value.slice(ta.selectionEnd);
        ta.selectionStart = ta.selectionEnd = s + 2;
        syncLineNumbers();
      }
      if (e.ctrlKey && e.key === 'Enter') { e.preventDefault(); doRun(); }
    });

  
    function insertAtCursor(text) {
      const ta = document.getElementById('query-editor');
      const s = ta.selectionStart, e = ta.selectionEnd;
      ta.value = ta.value.slice(0, s) + text + ta.value.slice(e);
      ta.selectionStart = ta.selectionEnd = s + text.length;
      ta.focus();
      syncLineNumbers();
    }

   
    const KEYWORDS = ['SELECT','FROM','WHERE','AND','OR','NOT','IN','LIKE','ORDER BY','GROUP BY','HAVING','LIMIT','OFFSET','JOIN','LEFT JOIN','RIGHT JOIN','INNER JOIN','ON','AS','DISTINCT','COUNT','SUM','AVG','MIN','MAX','INSERT INTO','VALUES','UPDATE','SET','DELETE','CREATE','DROP','ALTER'];
    $('#btn-format').on('click', function () {
      let sql = $('#query-editor').val().trim();
      KEYWORDS.forEach(kw => { const re = new RegExp('\\b' + kw + '\\b', 'gi'); sql = sql.replace(re, kw); });
      ['FROM','WHERE','ORDER BY','GROUP BY','HAVING','LIMIT','JOIN','LEFT JOIN','RIGHT JOIN','INNER JOIN'].forEach(kw => {
        const re = new RegExp('\\s+' + kw + '\\b', 'gi'); sql = sql.replace(re, '\n' + kw);
      });
      $('#query-editor').val(sql);
      syncLineNumbers();
      setStatus('Formatted ✓', 1500);
    });

    $('#btn-clear').on('click', function () {
      $('#query-editor').val('');
      syncLineNumbers(); updateCursor(); showEmpty();
      setStatus('Cleared', 1200);
    });

  
    $('#btn-run').on('click', doRun);

async function doRun() {
  const sql = $('#query-editor').val().trim();
  if (!sql) return;
  _currentSQL  = sql;
  _currentPage = 1;
  await fetchAndRender();
}

async function fetchAndRender() {
  $('#btn-run').prop('disabled', true).html('<span class="spinner"></span> Running…');
  $('#result-meta').addClass('hidden');
  const t0 = Date.now();
  try {
    const result = await parseAndRun(_currentSQL, _currentPage, _pageSize);
    const ms = Date.now() - t0;

    if (result.code === 201) { renderSuccess(result.message); return; }
    if (result.code === 200) {
      _totalRows  = result.total;
      _totalPages = result.total_pages;
      renderTable(result.data, ms);
      setStatus('Query OK · ' + _totalRows + ' row(s) · ' + ms + 'ms');
    } else {
      renderError(result.message || 'Unknown error.');
      setStatus('Query error', 0, true);
    }
  } catch (err) {
    renderError(err.message);
    setStatus('Query error', 0, true);
  } finally {
    $('#btn-run').prop('disabled', false)
      .html('<svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor"><polygon points="5,3 19,12 5,21"/></svg> Run Query');
  }
}

  function parseAndRun(sql, page, pageSize) {
  return $.ajax({
    url: 'http://localhost/sqleditor/routes/api/query/',
    method: 'POST',
    data: { qy: sql, page: page, page_size: pageSize },
    dataType: 'json'
  }).then(function (res) { return res; })
    .catch(function (xhr) { throw new Error(xhr.responseText || 'Request failed'); });
}

 
function renderTable(rows, ms) {
  if (!Array.isArray(rows) || !rows.length) {
    renderError('Query returned 0 rows.'); return;
  }
  renderPage(rows, ms);
  $('#row-count').text(_totalRows + ' row' + (_totalRows !== 1 ? 's' : ''));
  $('#exec-time').text(ms + 'ms');
  $('#result-meta').removeClass('hidden');
}
function renderPage(rows, ms) {
  const cols  = Object.keys(rows[0]);
  const start = (_currentPage - 1) * _pageSize + 1;
  const end   = start + rows.length - 1;

  const thead = '<tr>' + cols.map(c => '<th>' + esc(c) + '</th>').join('') + '</tr>';
  const tbody = rows.map(row => {
    const cells = cols.map(c => {
      const v = row[c];
      if (v === null || v === undefined) return '<td class="null">NULL</td>';
      if (typeof v === 'number') return '<td class="num">' + v + '</td>';
      return '<td>' + esc(String(v)) + '</td>';
    }).join('');
    return '<tr>' + cells + '</tr>';
  }).join('');

  let btns = '';
  btns += '<button class="pg-btn" id="pg-prev" ' + (_currentPage <= 1 ? 'disabled' : '') + '>← Prev</button>';
  pageBtnRange(_currentPage, _totalPages).forEach(function (p) {
    if (p === '…') btns += '<span class="pg-ellipsis">…</span>';
    else btns += '<button class="pg-btn ' + (p === _currentPage ? 'active' : '') + '" data-page="' + p + '">' + p + '</button>';
  });
  btns += '<button class="pg-btn" id="pg-next" ' + (_currentPage >= _totalPages ? 'disabled' : '') + '>Next →</button>';

  const paginationHtml = `
    <div class="pagination">
      <div style="display:flex;align-items:center;gap:10px">
        <span class="pagination-info">Showing ${start}–${end} of ${_totalRows} rows</span>
        <select id="pg-size-select" style="background:#27272a;border:1px solid #3f3f46;border-radius:5px;padding:3px 8px;font-size:11px;font-family:'JetBrains Mono',monospace;color:#a1a1aa;outline:none;cursor:pointer;">
          ${[25,50,100,500,1000].map(n => `<option value="${n}" ${_pageSize===n?'selected':''}>${n} / page</option>`).join('')}
        </select>
      </div>
      <div class="pagination-btns">${btns}</div>
    </div>`;

  $('#results-body').html(`
    <div class="fade-up" style="display:flex;flex-direction:column;height:100%">
      <div style="flex:1;overflow:auto">
        <div class="overflow-x-auto">
          <table class="result-table">
            <thead>${thead}</thead>
            <tbody>${tbody}</tbody>
          </table>
        </div>
      </div>
      ${_totalPages > 1 ? paginationHtml : ''}
    </div>`);

  $('#pg-prev').on('click', function () { _currentPage--; fetchAndRender(); });
  $('#pg-next').on('click', function () { _currentPage++; fetchAndRender(); });
  $('.pg-btn[data-page]').on('click', function () {
    _currentPage = parseInt($(this).data('page')); fetchAndRender();
  });
  $('#pg-size-select').on('change', function () {
    _pageSize = parseInt($(this).val());
    _currentPage = 1;
    fetchAndRender();
  });
}


    function renderError(msg) {
      $('#results-body').html('<div class="fade-up m-5 p-4 bg-red-500/8 border border-red-500/25 border-l-2 border-l-red-500 rounded-xl flex gap-3"><div class="mt-0.5 flex-shrink-0"><svg class="text-red-400" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#f87171" stroke-width="2.5" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg></div><div><div class="text-[10.5px] font-bold uppercase tracking-widest text-red-400 mb-1">Query Error</div><pre class="text-xs text-red-300 font-mono leading-relaxed whitespace-pre-wrap">' + esc(msg) + '</pre></div></div>');
      $('#result-meta').addClass('hidden');
    }

    function renderSuccess(msg) {
      $('#results-body').html('<div class="fade-up m-5 p-4 bg-emerald-500/8 border border-emerald-500/25 border-l-2 border-l-emerald-500 rounded-xl flex gap-3"><div class="mt-0.5 flex-shrink-0"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#22c55e" stroke-width="2.5" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><polyline points="9 12 11 14 15 10"/></svg></div><div><div class="text-[10.5px] font-bold uppercase tracking-widest text-emerald-400 mb-1">Query OK</div><pre class="text-xs text-emerald-300 font-mono leading-relaxed whitespace-pre-wrap">' + esc(msg) + '</pre></div></div>');
      $('#result-meta').addClass('hidden');
    }


    function showEmpty() {
      $('#results-body').html('<div class="flex flex-col items-center justify-center h-full gap-3 text-zinc-700"><svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" opacity="0.4"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg><p class="text-sm font-medium text-zinc-600">Run a query to see results</p><p class="text-xs font-mono text-zinc-700">Try: SELECT * FROM orders</p></div>');
    }

    
    let statusTimer;
    function setStatus(msg, duration, isError) {
      if (duration === undefined) duration = 3500;
      clearTimeout(statusTimer);
      $('#status-msg').text(msg).css('color', isError ? '#f87171' : '#22c55e');
      if (duration > 0) statusTimer = setTimeout(function () { $('#status-msg').text('').css('color',''); }, duration);
    }

    
    let dragging = false, dragStartY, dragStartH;
    $('#resize-bar').on('mousedown', function (e) {
      dragging = true; dragStartY = e.clientY; dragStartH = $('#editor-panel').height();
      $('#resize-bar').addClass('active');
      $('body').css({ 'user-select':'none', cursor:'ns-resize' });
    });
    $(document).on('mousemove', function (e) {
      if (!dragging) return;
      const delta = e.clientY - dragStartY;
      const totalH = $('#main-wrapper').height();
      const newH = Math.min(Math.max(dragStartH + delta, 100), totalH - 120);
      $('#editor-panel').css('height', newH + 'px');
      syncLineNumbers();
    });
    $(document).on('mouseup', function () {
      if (!dragging) return;
      dragging = false;
      $('#resize-bar').removeClass('active');
      $('body').css({ 'user-select':'', cursor:'' });
    });

    
    function esc(s) {
      return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
    }

    function pageBtnRange(current, total) {
  if (total <= 7) return Array.from({ length: total }, (_, i) => i + 1);
  const pages = [];
  if (current <= 4) {
    for (let i = 1; i <= 5; i++) pages.push(i);
    pages.push('…'); pages.push(total);
  } else if (current >= total - 3) {
    pages.push(1); pages.push('…');
    for (let i = total - 4; i <= total; i++) pages.push(i);
  } else {
    pages.push(1); pages.push('…');
    for (let i = current - 1; i <= current + 1; i++) pages.push(i);
    pages.push('…'); pages.push(total);
  }
  return pages;
}

    syncLineNumbers();
    updateCursor();
  });
  </script>
</body>
</html> 