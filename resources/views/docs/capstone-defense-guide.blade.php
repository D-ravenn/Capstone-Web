<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Riamel Poultry — Capstone Defense Guide</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11pt; color: #1a1a1a; line-height: 1.45; }
        h1 { color: #1b5e20; font-size: 20pt; margin-bottom: 4px; }
        h2 { color: #2e7d32; font-size: 14pt; margin-top: 22px; border-bottom: 1px solid #c8e6c9; padding-bottom: 4px; }
        h3 { color: #33691e; font-size: 12pt; margin-top: 14px; }
        .subtitle { color: #555; font-size: 10pt; margin-bottom: 18px; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0 16px; font-size: 10pt; }
        th, td { border: 1px solid #ccc; padding: 6px 8px; text-align: left; vertical-align: top; }
        th { background: #e8f5e9; }
        code, .mono { font-family: DejaVu Sans Mono, monospace; font-size: 9.5pt; background: #f5f5f5; padding: 1px 4px; }
        ul { margin: 6px 0 10px 18px; }
        li { margin-bottom: 4px; }
        .box { background: #f1f8e9; border: 1px solid #c5e1a5; padding: 10px 12px; margin: 10px 0; }
        .warn { background: #fff8e1; border-color: #ffe082; }
        .page-break { page-break-before: always; }
        .check { font-weight: bold; color: #1b5e20; }
    </style>
</head>
<body>

<h1>Riamel Poultry Farm Management System</h1>
<p class="subtitle">Capstone Defense Guide — Mobile + Backend Integration<br>
Generated: {{ $generatedAt }} · Projects: riamel-poultry (Laravel) + riamel-mobile (Flutter)</p>

<h2>1. Project overview</h2>
<p>This capstone digitizes poultry farm operations for <strong>Riamel Poultry Farm</strong>. The system is primarily an <strong>operational management platform</strong>; AI mortality analysis is advisory only (historical trends, not disease diagnosis).</p>
<table>
    <tr><th>Component</th><th>Path</th><th>Users</th></tr>
    <tr><td>Laravel API + Web</td><td><code>C:\laragon\www\riamel-poultry</code></td><td>Manager, Secretary</td></tr>
    <tr><td>Flutter Mobile</td><td><code>C:\laragon\www\riamel-mobile</code></td><td>Flockman (primary), Manager, Secretary</td></tr>
</table>

<h3>Demo accounts (seeded)</h3>
<table>
    <tr><th>Role</th><th>Email</th><th>Password</th></tr>
    <tr><td>Manager</td><td>manager@riamelfarm.com</td><td>password</td></tr>
    <tr><td>Secretary</td><td>secretary@riamelfarm.com</td><td>password</td></tr>
    <tr><td>Flockman</td><td>flockman@riamelfarm.com</td><td>password</td></tr>
</table>

<h2>2. Development roadmap completed (Parts 1–8)</h2>
<table>
    <tr><th>Part</th><th>Focus</th><th>Outcome</th></tr>
    <tr><td>1</td><td>API compatibility &amp; auth</td><td>Batch schema aligned, 401/inactive user handling</td></tr>
    <tr><td>2</td><td>Offline architecture</td><td>Drift DB, sync queue, connectivity, offline banner</td></tr>
    <tr><td>3</td><td>Offline field recording</td><td>Queue feed/medicine/mortality/observations; sync on reconnect</td></tr>
    <tr><td>4</td><td>Mortality photos</td><td>Compression, permissions, WebP/JPEG, retry-ready</td></tr>
    <tr><td>5</td><td>Dashboard &amp; advisory</td><td>Today's summary, mortality insights, UI aligned with API</td></tr>
    <tr><td>6</td><td>FCM prep</td><td>Push routing, placeholder Firebase (disabled by default)</td></tr>
    <tr><td>7</td><td>UX polish</td><td>Pagination, skeletons, settings screen, API_BASE_URL config</td></tr>
    <tr><td>8</td><td>Tests &amp; README</td><td>51 mobile tests, project README, smoke test script</td></tr>
</table>

<div class="page-break"></div>

<h2>3. How to preview the app on your laptop</h2>
<div class="box">
<strong>You do NOT need a release APK to preview the UI.</strong> Use one of these options during development and defense prep.
</div>

<h3>Option A — Android Emulator (recommended for capstone)</h3>
<ol>
    <li>Install Android Studio → Device Manager → create a virtual device (Pixel, API 34+).</li>
    <li>Start Laragon MySQL; in <code>riamel-poultry</code>: <code>php artisan serve --host=0.0.0.0 --port=8000</code></li>
    <li>In <code>riamel-mobile</code>: <code>flutter run</code> (default API = <code>http://10.0.2.2:8000/api</code> for emulator).</li>
    <li>Hot reload (<code>r</code>) updates UI instantly — best for demo rehearsal.</li>
</ol>

<h3>Option B — Physical Android phone (same Wi‑Fi)</h3>
<ol>
    <li>Enable USB debugging; connect phone OR use wireless debugging.</li>
    <li>Find PC LAN IP (e.g. <code>192.168.1.100</code>).</li>
    <li>Run: <code>flutter run --dart-define=API_BASE_URL=http://192.168.1.100:8000/api</code></li>
    <li>Ensure Windows firewall allows port 8000.</li>
</ol>

<h3>Option C — Release APK (for panel device without laptop)</h3>
<p>Use when the panel expects an installable APK on their own phone (no USB/Flutter). See Section 4.</p>

<h3>Option D — Flutter Web (not recommended)</h3>
<p class="warn">This project is <strong>Android-first</strong> and uses native camera, secure storage, and SQLite. Web preview is unsupported and will not represent the real product.</p>

<h2>4. Release APK build checklist</h2>
<p>Complete before building the defense APK:</p>
<table>
    <tr><th>#</th><th>Task</th><th>Command / notes</th></tr>
    <tr><td>1</td><td>Backend running &amp; seeded</td><td><code>php artisan migrate --seed</code></td></tr>
    <tr><td>2</td><td>Set production API URL</td><td><code>--dart-define=API_BASE_URL=https://your-domain.com/api</code></td></tr>
    <tr><td>3</td><td>Run mobile tests</td><td><code>cd riamel-mobile &amp;&amp; flutter test</code></td></tr>
    <tr><td>4</td><td>Run backend tests</td><td><code>cd riamel-poultry &amp;&amp; php artisan test</code></td></tr>
    <tr><td>5</td><td>Smoke test API</td><td><code>php scripts/mobile_api_smoke_test.php</code></td></tr>
    <tr><td>6</td><td>Update app version</td><td><code>pubspec.yaml</code> version line</td></tr>
    <tr><td>7</td><td>Review permissions</td><td>Camera, storage, notifications in AndroidManifest</td></tr>
    <tr><td>8</td><td>Signing config</td><td>Create release keystore; configure <code>android/app/build.gradle.kts</code></td></tr>
    <tr><td>9</td><td>Build APK</td><td><code>flutter build apk --release --dart-define=API_BASE_URL=...</code></td></tr>
    <tr><td>10</td><td>Install &amp; verify</td><td><code>adb install build/app/outputs/flutter-apk/app-release.apk</code></td></tr>
    <tr><td>11</td><td>Offline demo test</td><td>Airplane mode → record → reconnect → sync</td></tr>
    <tr><td>12</td><td>Copy APK to USB</td><td>Backup + panel spare device</td></tr>
</table>

<h3>Build commands</h3>
<pre class="mono">cd C:\laragon\www\riamel-mobile
flutter pub get
dart run build_runner build
flutter build apk --release --dart-define=API_BASE_URL=http://YOUR_PC_IP:8000/api</pre>
<p>APK output: <code>build/app/outputs/flutter-apk/app-release.apk</code></p>

<div class="page-break"></div>

<h2>5. Panel demo script (10–12 minutes)</h2>

<h3>Before the room (15 min prior)</h3>
<ul>
    <li>Laragon MySQL running; <code>php artisan serve --host=0.0.0.0 --port=8000</code></li>
    <li>Phone/emulator on same network; app logged in as <strong>flockman@riamelfarm.com</strong></li>
    <li>Optional: second device/browser for manager web dashboard</li>
    <li>Disable battery saver; brightness up; notifications unmuted</li>
</ul>

<h3>Minute-by-minute flow</h3>
<table>
    <tr><th>Time</th><th>Speaker line</th><th>Action on device</th></tr>
    <tr><td>0:00–1:00</td><td>"Riamel replaces paper logbooks with traceable digital records."</td><td>Show login → Flockman Dashboard</td></tr>
    <tr><td>1:00–2:30</td><td>"Managers see farm-wide summary; flockmen see assigned batches."</td><td>Today's summary card, active batches, module grid</td></tr>
    <tr><td>2:30–4:00</td><td>"Field staff record feed consumption against inventory items."</td><td>Feed Records → Record Feeding → save</td></tr>
    <tr><td>4:00–5:30</td><td>"Mortality is logged with optional photos for traceability."</td><td>Mortality → add record (1 photo if time allows)</td></tr>
    <tr><td>5:30–7:00</td><td>"Offline mode queues work when connectivity is poor."</td><td>Enable airplane mode → record observation → show queued message</td></tr>
    <tr><td>7:00–8:30</td><td>"On reconnect, sync uploads automatically."</td><td>Disable airplane mode → sync indicator → pending clears</td></tr>
    <tr><td>8:30–9:30</td><td>"Notifications route staff to the right module."</td><td>Notifications list → tap item (or explain FCM prep)</td></tr>
    <tr><td>9:30–10:30</td><td>"Mortality advisory supports decisions — not diagnosis."</td><td>Switch to manager OR show advisory card; read disclaimer</td></tr>
    <tr><td>10:30–12:00</td><td>Q&amp;A backup slides: architecture, tests, security</td><td>Settings screen: profile, API URL, sync status</td></tr>
</table>

<h3>If something fails live</h3>
<ul>
    <li><strong>Login error:</strong> confirm <code>php artisan serve</code> and correct API URL.</li>
    <li><strong>Empty batches:</strong> run <code>php artisan db:seed</code>.</li>
    <li><strong>Offline demo fails:</strong> show Sync Status sheet with pending count screenshot backup.</li>
    <li><strong>APK won't install:</strong> use emulator with <code>flutter run</code> instead.</li>
</ul>

<h2>6. Backend / mobile integration smoke test</h2>
<p>Run before every defense rehearsal:</p>
<pre class="mono">cd C:\laragon\www\riamel-poultry
php artisan serve --host=0.0.0.0 --port=8000
php scripts/mobile_api_smoke_test.php</pre>
<p>Expected: all checks PASS (login, dashboard, batches, records, notifications, sync).</p>

<h3>Manual cross-check</h3>
<table>
    <tr><th>Mobile action</th><th>Backend verification</th></tr>
    <tr><td>Record feed on phone</td><td>Web → Feed Records or API <code>GET /feed-records</code></td></tr>
    <tr><td>Queue offline observation</td><td>After sync: <code>GET /farm-observations</code></td></tr>
    <tr><td>Mortality with photo</td><td><code>GET /mortality-records</code> + images present</td></tr>
    <tr><td>Dashboard counts</td><td>Match <code>GET /dashboard</code> JSON</td></tr>
</table>

<h2>7. Test counts (reference)</h2>
<table>
    <tr><th>Suite</th><th>Command</th><th>Expected</th></tr>
    <tr><td>Laravel API</td><td><code>php artisan test</code></td><td>All tests pass</td></tr>
    <tr><td>Flutter mobile</td><td><code>flutter test</code></td><td>51 tests pass</td></tr>
    <tr><td>API smoke</td><td><code>php scripts/mobile_api_smoke_test.php</code></td><td>0 failures</td></tr>
</table>

<p style="margin-top:24px;font-size:9pt;color:#666;">Riamel Poultry Farm Management System — Capstone Defense Guide. Keep this PDF with your thesis artifacts.</p>
</body>
</html>
