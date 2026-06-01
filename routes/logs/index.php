<?php


class Logger {
  private static string $file = __DIR__ . '/logs/app.log';

  public static function log(string $level, string $message): void {
    $dir = dirname(self::$file);
    if (!is_dir($dir)) mkdir($dir, 0775, true);

    $entry = json_encode([
      'time'    => date('Y-m-d H:i:s'),
      'level'   => strtoupper($level),
      'message' => $message,
    ]) . PHP_EOL;

    file_put_contents(self::$file, $entry, FILE_APPEND | LOCK_EX);
  }

  public static function getLogs(int $limit = 200): array {
    if (!file_exists(self::$file)) return [];
    $lines = array_filter(array_map('trim', file(self::$file)));
    $lines = array_reverse(array_values($lines));
    $parsed = [];
    foreach (array_slice($lines, 0, $limit) as $line) {
      $obj = json_decode($line, true);
      if ($obj) $parsed[] = $obj;
    }
    return $parsed;
  }

  public static function clearLogs(): void {
    if (file_exists(self::$file)) file_put_contents(self::$file, '');
  }
}

// ── Seed a few demo entries if log is empty ───────────────────────────────────
if (!file_exists(__DIR__ . '/logs/app.log') || filesize(__DIR__ . '/logs/app.log') === 0) {
  Logger::log('Info',    'Application started successfully.');
  Logger::log('Info',    'Database connection established — candyland_db @ MySQL 8.0');
  Logger::log('Warning', 'Cache miss on key "product_list_v2", rebuilding from DB.');
  Logger::log('Info',    'User ahmed.khan@candyland.pk logged in from 192.168.1.4.');
  Logger::log('Error',   'Failed to send email notification: SMTP timeout after 30s.');
  Logger::log('Info',    'Cron job "daily_reports" completed in 1.84s, 247 rows processed.');
  Logger::log('Warning', 'Disk usage at 81% on /var/www — consider cleanup.');
  Logger::log('Failed',  'Something went wrong during order #1042 payment gateway call.');
  Logger::log('Info',    'API request GET /api/v1/orders responded in 112ms.');
  Logger::log('Debug',   'Query plan: full table scan on distributors (missing index on region).');
}

// ── Handle AJAX actions ───────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  header('Content-Type: application/json');
  $action = $_POST['action'] ?? '';

  if ($action === 'add') {
    $level   = preg_replace('/[^a-zA-Z]/', '', $_POST['level']   ?? 'Info');
    $message = substr(trim($_POST['message'] ?? ''), 0, 500);
    if ($message !== '') Logger::log($level, $message);
    echo json_encode(['ok' => true]);
  } elseif ($action === 'clear') {
    Logger::clearLogs();
    echo json_encode(['ok' => true]);
  } elseif ($action === 'fetch') {
    echo json_encode(['logs' => Logger::getLogs(300)]);
  }
  exit;
}

$logs = Logger::getLogs(300);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Application Logs</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=JetBrains+Mono:ital,wght@0,400;0,500;0,600;1,400&display=swap" rel="stylesheet" />
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          fontFamily: {
            poppins: ['Poppins', 'sans-serif'],
            mono:    ['JetBrains Mono', 'monospace'],
          },
        }
      }
    }
  </script>
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    html, body { height: 100%; font-family: 'Poppins', sans-serif; background: #18181b; color: #d4d4d8; overflow: hidden; }

    ::-webkit-scrollbar       { width: 5px; height: 5px; }
    ::-webkit-scrollbar-track { background: transparent; }
    ::-webkit-scrollbar-thumb { background: #3f3f46; border-radius: 4px; }
    ::-webkit-scrollbar-thumb:hover { background: #52525b; }

    @keyframes glow-pulse {
      0%, 100% { box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.6); }
      50%       { box-shadow: 0 0 0 4px rgba(34, 197, 94, 0); }
    }
    .live-dot {
      width: 7px; height: 7px; border-radius: 50%;
      background: #22c55e; animation: glow-pulse 2.5s ease infinite;
      flex-shrink: 0;
    }

    @keyframes fadeUp {
      from { opacity: 0; transform: translateY(6px); }
      to   { opacity: 1; transform: translateY(0); }
    }
    .fade-up { animation: fadeUp 0.2s ease forwards; }

    @keyframes spin { to { transform: rotate(360deg); } }
    .spinner {
      width: 13px; height: 13px;
      border: 2px solid rgba(0,0,0,0.25); border-top-color: #000;
      border-radius: 50%; animation: spin 0.55s linear infinite;
      display: inline-block;
    }

    /* ── Level badge colours ── */
    .badge       { display: inline-flex; align-items: center; gap: 5px; padding: 2px 9px; border-radius: 9999px; font-size: 10px; font-weight: 600; letter-spacing: 0.6px; text-transform: uppercase; font-family: 'JetBrains Mono', monospace; flex-shrink: 0; }
    .badge-info    { background: rgba(59,130,246,0.12); color: #60a5fa; border: 1px solid rgba(59,130,246,0.25); }
    .badge-warning { background: rgba(234,179,8,0.12);  color: #facc15; border: 1px solid rgba(234,179,8,0.25); }
    .badge-error   { background: rgba(239,68,68,0.12);  color: #f87171; border: 1px solid rgba(239,68,68,0.25); }
    .badge-failed  { background: rgba(239,68,68,0.12);  color: #f87171; border: 1px solid rgba(239,68,68,0.25); }
    .badge-debug   { background: rgba(139,92,246,0.12); color: #a78bfa; border: 1px solid rgba(139,92,246,0.25); }
    .badge-success { background: rgba(34,197,94,0.12);  color: #4ade80; border: 1px solid rgba(34,197,94,0.25); }
    .badge-default { background: rgba(113,113,122,0.15);color: #a1a1aa; border: 1px solid rgba(113,113,122,0.25); }

    /* ── Log row ── */
    .log-row {
      display: grid;
      grid-template-columns: 148px 72px 1fr;
      gap: 0;
      align-items: start;
      padding: 9px 20px;
      border-bottom: 1px solid #27272a;
      transition: background 0.1s;
    }
    .log-row:hover { background: rgba(34,197,94,0.04); }
    .log-row:nth-child(even) { background: rgba(255,255,255,0.015); }
    .log-row:nth-child(even):hover { background: rgba(34,197,94,0.04); }

    .log-time { font-family: 'JetBrains Mono', monospace; font-size: 11px; color: #52525b; padding-top: 3px; }
    .log-level-col { display: flex; padding-top: 1px; }
    .log-msg { font-family: 'JetBrains Mono', monospace; font-size: 12px; color: #d4d4d8; line-height: 1.55; word-break: break-word; padding-left: 12px; }

    /* level-specific message tints */
    .row-error   .log-msg,
    .row-failed  .log-msg { color: #fca5a5; }
    .row-warning .log-msg { color: #fde68a; }
    .row-debug   .log-msg { color: #c4b5fd; }

    /* ── Add-log panel ── */
    #add-panel {
      background: #1f1f23;
      border-top: 1px solid #27272a;
      padding: 14px 20px;
      display: flex; gap: 10px; align-items: center; flex-shrink: 0;
    }
    #add-panel select, #add-panel input[type=text] {
      background: #18181b; border: 1px solid #3f3f46;
      color: #d4d4d8; border-radius: 6px;
      font-family: 'JetBrains Mono', monospace; font-size: 12px;
      outline: none; transition: border-color 0.15s;
    }
    #add-panel select        { padding: 7px 10px; flex-shrink: 0; }
    #add-panel input[type=text] { flex: 1; padding: 7px 12px; }
    #add-panel select:focus,
    #add-panel input:focus   { border-color: #22c55e; }

    .btn-add {
      background: linear-gradient(90deg, #16a34a 0%, #22c55e 40%, #4ade80 60%, #16a34a 100%);
      background-size: 200% auto;
      color: #000; font-weight: 600; font-size: 12px;
      padding: 7px 18px; border-radius: 6px; border: none; cursor: pointer;
      font-family: 'Poppins', sans-serif;
      transition: background-position 0.4s, transform 0.1s, box-shadow 0.2s;
      flex-shrink: 0;
    }
    .btn-add:hover  { background-position: right center; box-shadow: 0 0 18px rgba(34,197,94,0.35); transform: translateY(-1px); }
    .btn-add:active { transform: translateY(0); }

    /* ── Filter tabs ── */
    .filter-tab {
      padding: 3px 10px; border-radius: 9999px; font-size: 10.5px; font-weight: 500;
      cursor: pointer; border: 1px solid transparent; transition: all 0.15s;
      font-family: 'Poppins', sans-serif; color: #71717a;
    }
    .filter-tab:hover    { border-color: #3f3f46; color: #a1a1aa; }
    .filter-tab.active   { background: rgba(34,197,94,0.12); color: #4ade80; border-color: rgba(34,197,94,0.3); }

    /* ── Resize bar ── */
    #resize-bar {
      height: 6px; background: #27272a; cursor: ns-resize;
      position: relative; transition: background 0.2s; flex-shrink: 0;
    }
    #resize-bar:hover, #resize-bar.active { background: #22c55e22; }
    #resize-bar::after {
      content: ''; position: absolute; left: 50%; top: 50%;
      transform: translate(-50%, -50%);
      width: 40px; height: 3px; background: #3f3f46; border-radius: 2px;
      transition: background 0.2s;
    }
    #resize-bar:hover::after, #resize-bar.active::after { background: #22c55e88; }

    /* ── Stat chips ── */
    .stat-chip {
      display: flex; align-items: center; gap: 5px;
      padding: 2px 10px; border-radius: 9999px; font-size: 10.5px; font-weight: 500;
      font-family: 'Poppins', sans-serif;
    }
    .stat-dot { width: 6px; height: 6px; border-radius: 50%; flex-shrink: 0; }
  </style>
</head>

<body class="flex flex-col h-screen font-poppins bg-zinc-900 text-zinc-300">

  <!-- ══ TOP BAR ══════════════════════════════════════ -->
  <header class="flex items-center justify-between px-5 h-12 bg-zinc-800 border-b border-zinc-700/60 flex-shrink-0">
    <div class="flex items-center gap-2.5">
      <svg class="text-emerald-500" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
        <polyline points="14 2 14 8 20 8"/>
        <line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="16" y2="17"/>
        <polyline points="10 9 9 9 8 9"/>
      </svg>
      <span class="text-sm font-semibold text-zinc-100 tracking-tight">Application Logs</span>
      <span class="h-4 w-px bg-zinc-700 mx-1"></span>
      <span class="text-xs text-zinc-500 font-mono">candyland_db</span>
    </div>
    <div class="flex items-center gap-3">
      <div class="flex items-center gap-1.5">
        <div class="live-dot"></div>
        <span class="text-xs text-emerald-500 font-medium">Live</span>
      </div>
      <div class="h-4 w-px bg-zinc-700"></div>
      <span class="text-xs text-zinc-600">PHP <?= PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION ?></span>
    </div>
  </header>

  <!-- ══ MAIN ════════════════════════════════════════ -->
  <div class="flex flex-col flex-1 overflow-hidden" id="main-wrapper">

    <!-- STATS PANEL -->
    <div class="flex flex-col border-b border-zinc-700/60" id="stats-panel" style="height:120px">

      <div class="flex items-center justify-between px-4 h-10 bg-zinc-800/80 border-b border-zinc-700/40 flex-shrink-0">
        <div class="flex items-center gap-2">
          <div class="live-dot" style="width:6px;height:6px;animation-duration:3s"></div>
          <span class="text-xs font-semibold uppercase tracking-widest text-zinc-500">Overview</span>
        </div>
        <div class="flex items-center gap-2" id="filter-tabs">
          <span class="filter-tab active" data-level="ALL">All</span>
          <span class="filter-tab" data-level="INFO">Info</span>
          <span class="filter-tab" data-level="WARNING">Warning</span>
          <span class="filter-tab" data-level="ERROR">Error</span>
          <span class="filter-tab" data-level="FAILED">Failed</span>
          <span class="filter-tab" data-level="DEBUG">Debug</span>
        </div>
      </div>

      <!-- Stat cards row -->
      <div class="flex flex-1 items-center gap-4 px-5 overflow-x-auto">
        <div class="flex flex-col gap-0.5 min-w-[72px]">
          <span class="text-[10px] text-zinc-600 uppercase tracking-wider font-medium">Total</span>
          <span class="text-xl font-semibold text-zinc-100 font-mono" id="stat-total">0</span>
        </div>
        <div class="h-10 w-px bg-zinc-700/60"></div>
        <div class="stat-chip bg-blue-500/10 border border-blue-500/20">
          <span class="stat-dot bg-blue-400"></span>
          <span class="text-blue-400" id="stat-info">0</span>
          <span class="text-blue-600">Info</span>
        </div>
        <div class="stat-chip bg-yellow-500/10 border border-yellow-500/20">
          <span class="stat-dot bg-yellow-400"></span>
          <span class="text-yellow-400" id="stat-warn">0</span>
          <span class="text-yellow-600">Warn</span>
        </div>
        <div class="stat-chip bg-red-500/10 border border-red-500/20">
          <span class="stat-dot bg-red-400"></span>
          <span class="text-red-400" id="stat-error">0</span>
          <span class="text-red-600">Error</span>
        </div>
        <div class="stat-chip bg-red-500/10 border border-red-500/20">
          <span class="stat-dot bg-rose-400"></span>
          <span class="text-rose-400" id="stat-failed">0</span>
          <span class="text-rose-600">Failed</span>
        </div>
        <div class="stat-chip bg-purple-500/10 border border-purple-500/20">
          <span class="stat-dot bg-purple-400"></span>
          <span class="text-purple-400" id="stat-debug">0</span>
          <span class="text-purple-600">Debug</span>
        </div>
        <div class="flex-1"></div>
        <div class="flex items-center gap-2 flex-shrink-0">
          <span class="text-[10px] text-zinc-600 uppercase tracking-wider">Search</span>
          <input type="text" id="search-input" placeholder="filter messages…"
            class="bg-zinc-800 border border-zinc-700 rounded-md px-3 py-1.5 text-xs font-mono text-zinc-300 placeholder-zinc-600 outline-none focus:border-emerald-500/60 w-48 transition-colors" />
        </div>
      </div>
    </div>

    <!-- RESIZE BAR -->
    <div id="resize-bar"></div>

    <!-- LOG ROWS PANEL -->
    <div class="flex flex-col flex-1 overflow-hidden" id="logs-panel">

      <!-- Logs toolbar -->
      <div class="flex items-center justify-between px-4 h-10 bg-zinc-800/80 border-b border-zinc-700/40 flex-shrink-0">
        <div class="flex items-center gap-2">
          <svg class="text-zinc-500" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
            <line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/>
            <line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/>
          </svg>
          <span class="text-xs font-semibold uppercase tracking-widest text-zinc-500">Log Entries</span>
        </div>
        <div class="flex items-center gap-2">
          <span class="text-[11px] text-zinc-600" id="showing-count"></span>
          <button id="btn-refresh"
            class="flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium text-zinc-400 bg-zinc-700/50 hover:bg-zinc-700 hover:text-zinc-200 border border-zinc-600/50 rounded-md transition-all">
            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round">
              <polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/>
            </svg>
            Refresh
          </button>
          <button id="btn-clear"
            class="flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium text-zinc-400 bg-zinc-700/50 hover:bg-zinc-700 hover:text-red-400 border border-zinc-600/50 rounded-md transition-all">
            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round">
              <polyline points="3 6 5 6 21 6"/>
              <path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4h6v2"/>
            </svg>
            Clear Logs
          </button>
          <button id="btn-scroll-bottom"
            class="flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium text-zinc-400 bg-zinc-700/50 hover:bg-zinc-700 hover:text-zinc-200 border border-zinc-600/50 rounded-md transition-all">
            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round">
              <polyline points="6 9 12 15 18 9"/>
            </svg>
            Latest
          </button>
        </div>
      </div>

      <!-- Column headers -->
      <div class="flex-shrink-0 grid gap-0 bg-zinc-800/60 border-b border-zinc-700/40"
           style="grid-template-columns:148px 72px 1fr; padding: 7px 20px;">
        <span class="text-[10px] font-semibold uppercase tracking-widest text-emerald-500">Timestamp</span>
        <span class="text-[10px] font-semibold uppercase tracking-widest text-emerald-500">Level</span>
        <span class="text-[10px] font-semibold uppercase tracking-widest text-emerald-500 pl-3">Message</span>
      </div>

      <!-- Scrollable log list -->
      <div class="flex-1 overflow-y-auto" id="log-list"></div>

    </div>

    <!-- ADD LOG PANEL -->
    <div id="add-panel">
      <svg class="text-zinc-500 flex-shrink-0" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
        <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/>
      </svg>
      <select id="log-level">
        <option>Info</option>
        <option>Warning</option>
        <option>Error</option>
        <option>Failed</option>
        <option>Debug</option>
        <option>Success</option>
      </select>
      <input type="text" id="log-message" placeholder="Type a log message and press Enter or click Add…" />
      <button class="btn-add" id="btn-add">Add Entry</button>
    </div>

  </div>

  <!-- ══ STATUS BAR ════════════════════════════════════ -->
  <footer class="flex items-center justify-between px-4 h-6 bg-zinc-800 border-t border-zinc-700/60 flex-shrink-0">
    <div class="flex items-center gap-4 text-[10.5px] text-zinc-600">
      <span class="text-emerald-600 font-medium">● PHP Logger</span>
      <span id="log-file-path" class="font-mono">logs/app.log</span>
    </div>
    <div class="flex items-center gap-4 text-[10.5px] text-zinc-600">
      <span id="status-msg"></span>
      <span>UTF-8 · JSONL</span>
    </div>
  </footer>

  <script>
  $(function () {

    /* ──────────────────────────────────────────────────
       INITIAL DATA from PHP
    ────────────────────────────────────────────────── */
    let allLogs = <?= json_encode($logs) ?>;
    let activeFilter = 'ALL';
    let searchQuery  = '';

    /* ──────────────────────────────────────────────────
       BADGE HELPER
    ────────────────────────────────────────────────── */
    function badge(level) {
      const l   = (level || '').toUpperCase();
      const dot = { INFO:'#60a5fa', WARNING:'#facc15', ERROR:'#f87171', FAILED:'#f87171', DEBUG:'#a78bfa', SUCCESS:'#4ade80' }[l] || '#71717a';
      const cls = { INFO:'badge-info', WARNING:'badge-warning', ERROR:'badge-error', FAILED:'badge-failed', DEBUG:'badge-debug', SUCCESS:'badge-success' }[l] || 'badge-default';
      return `<span class="badge ${cls}"><span style="width:5px;height:5px;border-radius:50%;background:${dot};flex-shrink:0;display:inline-block"></span>${esc(level)}</span>`;
    }

    function rowClass(level) {
      const l = (level||'').toUpperCase();
      return { ERROR:'row-error', FAILED:'row-failed', WARNING:'row-warning', DEBUG:'row-debug' }[l] || '';
    }

    /* ──────────────────────────────────────────────────
       RENDER
    ────────────────────────────────────────────────── */
    function render() {
      let filtered = allLogs;

      if (activeFilter !== 'ALL') {
        filtered = filtered.filter(l => (l.level||'').toUpperCase() === activeFilter);
      }
      if (searchQuery) {
        const q = searchQuery.toLowerCase();
        filtered = filtered.filter(l =>
          (l.message||'').toLowerCase().includes(q) ||
          (l.level||'').toLowerCase().includes(q) ||
          (l.time||'').toLowerCase().includes(q)
        );
      }

      if (!filtered.length) {
        $('#log-list').html(`
          <div class="flex flex-col items-center justify-center h-full gap-3 text-zinc-700">
            <svg width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" opacity="0.4">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
              <polyline points="14 2 14 8 20 8"/>
              <line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>
            </svg>
            <p class="text-sm font-medium text-zinc-600">No log entries found</p>
            <p class="text-xs font-mono text-zinc-700">Add an entry below or adjust the filter</p>
          </div>`);
        $('#showing-count').text('');
        return;
      }

      const html = filtered.map((l, i) => `
        <div class="log-row fade-up ${rowClass(l.level)}" style="animation-delay:${Math.min(i*8,120)}ms">
          <span class="log-time">${esc(l.time||'')}</span>
          <div class="log-level-col">${badge(l.level)}</div>
          <span class="log-msg">${esc(l.message||'')}</span>
        </div>`).join('');

      $('#log-list').html(html);
      $('#showing-count').text(`${filtered.length} entr${filtered.length !== 1 ? 'ies' : 'y'}`);
      updateStats();
    }

    /* ──────────────────────────────────────────────────
       STATS
    ────────────────────────────────────────────────── */
    function updateStats() {
      $('#stat-total').text(allLogs.length);
      const count = (lvl) => allLogs.filter(l => (l.level||'').toUpperCase() === lvl).length;
      $('#stat-info').text(count('INFO'));
      $('#stat-warn').text(count('WARNING'));
      $('#stat-error').text(count('ERROR'));
      $('#stat-failed').text(count('FAILED'));
      $('#stat-debug').text(count('DEBUG'));
    }

    /* ──────────────────────────────────────────────────
       FILTER TABS
    ────────────────────────────────────────────────── */
    $('#filter-tabs').on('click', '.filter-tab', function () {
      $('.filter-tab').removeClass('active');
      $(this).addClass('active');
      activeFilter = $(this).data('level');
      render();
    });

    /* ──────────────────────────────────────────────────
       SEARCH
    ────────────────────────────────────────────────── */
    let searchTimer;
    $('#search-input').on('input', function () {
      clearTimeout(searchTimer);
      searchTimer = setTimeout(() => { searchQuery = $(this).val().trim(); render(); }, 180);
    });

    /* ──────────────────────────────────────────────────
       ADD LOG
    ────────────────────────────────────────────────── */
    function doAdd() {
      const level   = $('#log-level').val();
      const message = $('#log-message').val().trim();
      if (!message) { $('#log-message').focus(); return; }

      $.post('', { action: 'add', level, message }, function () {
        // Optimistic insert at front (newest-first)
        allLogs.unshift({ time: new Date().toISOString().replace('T',' ').slice(0,19), level: level.toUpperCase(), message });
        $('#log-message').val('');
        render();
        setStatus(`Entry added · ${level}`, 2000);
      });
    }

    $('#btn-add').on('click', doAdd);
    $('#log-message').on('keydown', function (e) { if (e.key === 'Enter') doAdd(); });

    /* ──────────────────────────────────────────────────
       REFRESH
    ────────────────────────────────────────────────── */
    $('#btn-refresh').on('click', function () {
      $(this).prop('disabled', true).html('<span class="spinner"></span>');
      $.post('', { action: 'fetch' }, function (data) {
        allLogs = data.logs || [];
        render();
        setStatus('Refreshed ✓', 1800);
        $('#btn-refresh').prop('disabled', false).html(`
          <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round">
            <polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/>
          </svg> Refresh`);
      }, 'json');
    });

    /* ──────────────────────────────────────────────────
       CLEAR
    ────────────────────────────────────────────────── */
    $('#btn-clear').on('click', function () {
      if (!confirm('Clear all log entries? This cannot be undone.')) return;
      $.post('', { action: 'clear' }, function () {
        allLogs = [];
        render();
        setStatus('Logs cleared', 2000);
      });
    });

    /* ──────────────────────────────────────────────────
       SCROLL TO BOTTOM (oldest = end of reversed list)
    ────────────────────────────────────────────────── */
    $('#btn-scroll-bottom').on('click', function () {
      const el = document.getElementById('log-list');
      el.scrollTop = el.scrollHeight;
    });

    /* ──────────────────────────────────────────────────
       RESIZE (stats panel vs log panel)
    ────────────────────────────────────────────────── */
    let dragging = false, dragStartY, dragStartH;

    $('#resize-bar').on('mousedown', function (e) {
      dragging = true; dragStartY = e.clientY;
      dragStartH = $('#stats-panel').height();
      $('#resize-bar').addClass('active');
      $('body').css({ 'user-select':'none', cursor:'ns-resize' });
    });

    $(document).on('mousemove', function (e) {
      if (!dragging) return;
      const delta  = e.clientY - dragStartY;
      const totalH = $('#main-wrapper').height();
      const newH   = Math.min(Math.max(dragStartH + delta, 60), totalH - 180);
      $('#stats-panel').css('height', newH + 'px');
    });

    $(document).on('mouseup', function () {
      if (!dragging) return;
      dragging = false;
      $('#resize-bar').removeClass('active');
      $('body').css({ 'user-select':'', cursor:'' });
    });

    /* ──────────────────────────────────────────────────
       STATUS BAR
    ────────────────────────────────────────────────── */
    let statusTimer;
    function setStatus(msg, duration = 3500, isError = false) {
      clearTimeout(statusTimer);
      $('#status-msg').text(msg).css('color', isError ? '#f87171' : '#22c55e');
      if (duration > 0) statusTimer = setTimeout(() => $('#status-msg').text('').css('color', ''), duration);
    }

    /* ──────────────────────────────────────────────────
       HELPERS
    ────────────────────────────────────────────────── */
    function esc(s) {
      return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
    }

    // Init
    render();
  });
  </script>
</body>
</html>