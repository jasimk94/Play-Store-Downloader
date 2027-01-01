@extends('admin.layout')

@section('title', $groupLabels[$group] ?? 'Settings')
@section('heading', $groupLabels[$group] ?? 'Settings')

@section('content')
<div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:18px;">
    @foreach($groupLabels as $key => $label)
        <a href="{{ route('admin.settings', $key) }}" class="btn btn-sm {{ $group === $key ? 'btn-primary' : 'btn-outline' }}">{{ $label }}</a>
    @endforeach
</div>

@if($group === 'downloader' && $engineHealth)
    <div class="card" style="margin-bottom:18px;background:#f0fdf4;border-color:#bbf7d0;">
        <h2 style="margin:0 0 8px;font-size:1.05rem;">Live Engine Mode Diagnostics (Play Store–Only Apps)</h2>
        <p style="margin:0 0 12px;font-size:0.86rem;color:#14532d;">
            For <strong>brand-new apps that exist ONLY on Google Play Store</strong> (not on Aptoide/F-Droid), use <strong>Own Direct Play Store System</strong> with <span class="mono">apkeep</span> + your dedicated Google burner AAS token. Split APKs / App Bundles are automatically bundled into a single <span class="mono">.apks</span> download!
            Setup guide: <span class="mono">tools/playstore-bridge/README.md</span>
        </p>
        <div style="display:flex;flex-wrap:wrap;gap:8px;font-size:0.82rem;margin-bottom:14px;">
            <span class="badge">Active Mode: {{ $engineHealth['mode'] }}</span>
            <span class="badge {{ $engineHealth['apkeep_found'] ? '' : 'badge-warn' }}">apkeep CLI: {{ $engineHealth['apkeep_found'] ? 'Installed' : 'Not Installed' }}</span>
            <span class="badge {{ $engineHealth['google_creds_configured'] ? '' : 'badge-warn' }}">Google AAS Creds: {{ $engineHealth['google_creds_configured'] ? 'Configured' : 'Not Set' }}</span>
            <span class="badge {{ $engineHealth['zip_extension_ready'] ? '' : 'badge-warn' }}">Split APK Zip: {{ $engineHealth['zip_extension_ready'] ? 'Ready' : 'Missing ext-zip' }}</span>
            <span class="badge {{ $engineHealth['bridge_online'] ? '' : 'badge-muted' }}">Local Bridge: {{ $engineHealth['bridge_online'] ? 'Online' : 'Offline' }}</span>
        </div>

        <form action="{{ route('admin.engine.test') }}" method="POST" style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
            @csrf
            <input type="text" name="test_package" class="control mono" style="flex:1;min-width:220px;background:#fff;" placeholder="Paste Play Store URL or package name to test active engine..." required>
            <button type="submit" class="btn btn-primary btn-sm">Test Selected Engine ({{ $engineHealth['mode'] }})</button>
        </form>
    </div>

    <!-- Multi-Account Google Play Pool & Bridge Secret Manager -->
    <div class="card" style="margin-bottom:18px;">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
            <div>
                <h2 style="margin:0;font-size:1.05rem;">Google Play Account Pool &amp; Bridge Secret</h2>
                <p style="margin:3px 0 0;font-size:0.82rem;color:var(--text-muted);">
                    Add multiple burner accounts (<code>GOOGLE_EMAIL</code> + <code>GOOGLE_AAS_TOKEN</code>) for automatic round-robin rotation &amp; failover, plus <code>BRIDGE_SECRET</code>.
                </p>
            </div>
            <span class="badge">{{ $engineHealth['enabled_account_count'] ?? 0 }} / {{ $engineHealth['account_count'] ?? 0 }} Active Accounts</span>
        </div>

        <form action="{{ route('admin.engine.accounts.save') }}" method="POST" id="accountPoolForm">
            @csrf
            <div id="accountRows" style="display:grid;gap:10px;margin-bottom:14px;">
                @forelse(($accountPool ?? []) as $idx => $acc)
                    <div class="acc-row" style="display:grid;grid-template-columns:1.1fr 1.6fr auto;gap:8px;align-items:center;padding:10px;border:1px solid var(--line);border-radius:10px;background:var(--surface-2);">
                        <input type="text" name="accounts[email][]" value="{{ $acc['email'] }}" class="control mono" placeholder="GOOGLE_EMAIL (e.g. burner@gmail.com)" required>
                        <input type="text" name="accounts[aas_token][]" value="{{ $acc['aas_token'] }}" class="control mono" placeholder="GOOGLE_AAS_TOKEN (aas_et/...)" required>
                        <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
                            <input type="hidden" name="accounts[label][]" value="{{ $acc['label'] ?? $acc['email'] }}">
                            <label style="display:inline-flex;align-items:center;gap:4px;font-size:0.78rem;cursor:pointer;">
                                <input type="checkbox" class="acc-en-chk" {{ ($acc['enabled'] ?? true) ? 'checked' : '' }} onchange="this.nextElementSibling.value = this.checked ? '1' : '0';">
                                <input type="hidden" name="accounts[enabled][]" value="{{ ($acc['enabled'] ?? true) ? '1' : '0' }}">
                                <span>On</span>
                            </label>
                            <button type="button" class="btn btn-outline btn-sm" onclick="testSingleAcc(this)">Test</button>
                            <button type="button" class="btn btn-danger btn-sm" onclick="this.closest('.acc-row').remove()">×</button>
                        </div>
                        <div class="acc-test-res" style="grid-column:1 / -1;font-size:0.78rem;display:none;"></div>
                    </div>
                @empty
                    <div class="acc-row" style="display:grid;grid-template-columns:1.1fr 1.6fr auto;gap:8px;align-items:center;padding:10px;border:1px solid var(--line);border-radius:10px;background:var(--surface-2);">
                        <input type="text" name="accounts[email][]" class="control mono" placeholder="GOOGLE_EMAIL (e.g. burner@gmail.com)">
                        <input type="text" name="accounts[aas_token][]" class="control mono" placeholder="GOOGLE_AAS_TOKEN (aas_et/...)">
                        <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
                            <input type="hidden" name="accounts[label][]" value="">
                            <label style="display:inline-flex;align-items:center;gap:4px;font-size:0.78rem;cursor:pointer;">
                                <input type="checkbox" class="acc-en-chk" checked onchange="this.nextElementSibling.value = this.checked ? '1' : '0';">
                                <input type="hidden" name="accounts[enabled][]" value="1">
                                <span>On</span>
                            </label>
                            <button type="button" class="btn btn-outline btn-sm" onclick="testSingleAcc(this)">Test</button>
                            <button type="button" class="btn btn-danger btn-sm" onclick="this.closest('.acc-row').remove()">×</button>
                        </div>
                        <div class="acc-test-res" style="grid-column:1 / -1;font-size:0.78rem;display:none;"></div>
                    </div>
                @endforelse
            </div>

            <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px;">
                <button type="button" class="btn btn-outline btn-sm" onclick="addAccRow()">+ Add Another Account</button>
                <input type="text" id="accTestPkg" class="control mono" style="max-width:260px;" value="com.whatsapp" placeholder="Test package (e.g. com.whatsapp)">
            </div>

            <div class="grid-2" style="margin-bottom:12px;">
                <div class="field" style="margin:0;">
                    <label for="pool_bridge_secret">BRIDGE_SECRET (X-Bridge-Token) @if(!empty($bridgeSecret))<span class="badge" style="margin-left:6px;">Saved</span>@endif</label>
                    <input type="text" id="pool_bridge_secret" name="bridge_secret" value="{{ $bridgeSecret ?? '' }}" class="control mono" placeholder="change-me-random-secret">
                </div>
                <div class="field" style="margin:0;">
                    <label for="pool_bridge_url">Local Bridge URL</label>
                    <input type="text" id="pool_bridge_url" name="bridge_url" value="{{ $engineHealth['bridge_url'] ?? 'http://127.0.0.1:8085' }}" class="control mono" placeholder="http://127.0.0.1:8085">
                </div>
            </div>

            <div class="field">
                <label for="bulk_accounts">Bulk Paste Multiple Accounts (optional)</label>
                <textarea id="bulk_accounts" name="bulk_accounts" rows="3" class="control mono" placeholder="Paste multiple lines:&#10;burner1@gmail.com|aas_et/TOKEN1&#10;burner2@gmail.com|aas_et/TOKEN2&#10;or export GOOGLE_EMAIL=... &amp; export GOOGLE_AAS_TOKEN=..."></textarea>
            </div>

            <button type="submit" class="btn btn-primary btn-sm">Save Account Pool &amp; Bridge Secret</button>
        </form>
    </div>

    <script>
        function addAccRow() {
            const wrap = document.getElementById('accountRows');
            const row = document.createElement('div');
            row.className = 'acc-row';
            row.style.cssText = 'display:grid;grid-template-columns:1.1fr 1.6fr auto;gap:8px;align-items:center;padding:10px;border:1px solid var(--line);border-radius:10px;background:var(--surface-2);';
            row.innerHTML = `
                <input type="text" name="accounts[email][]" class="control mono" placeholder="GOOGLE_EMAIL (e.g. burner@gmail.com)" required>
                <input type="text" name="accounts[aas_token][]" class="control mono" placeholder="GOOGLE_AAS_TOKEN (aas_et/...)" required>
                <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
                    <input type="hidden" name="accounts[label][]" value="">
                    <label style="display:inline-flex;align-items:center;gap:4px;font-size:0.78rem;cursor:pointer;">
                        <input type="checkbox" class="acc-en-chk" checked onchange="this.nextElementSibling.value = this.checked ? '1' : '0';">
                        <input type="hidden" name="accounts[enabled][]" value="1">
                        <span>On</span>
                    </label>
                    <button type="button" class="btn btn-outline btn-sm" onclick="testSingleAcc(this)">Test</button>
                    <button type="button" class="btn btn-danger btn-sm" onclick="this.closest('.acc-row').remove()">×</button>
                </div>
                <div class="acc-test-res" style="grid-column:1 / -1;font-size:0.78rem;display:none;"></div>
            `;
            wrap.appendChild(row);
        }

        function testSingleAcc(btn) {
            const row = btn.closest('.acc-row');
            const email = row.querySelector('input[name="accounts[email][]"]').value.trim();
            const token = row.querySelector('input[name="accounts[aas_token][]"]').value.trim();
            const pkg = (document.getElementById('accTestPkg')?.value || 'com.whatsapp').trim();
            const resEl = row.querySelector('.acc-test-res');
            if (!email || !token) {
                resEl.style.display = 'block';
                resEl.style.color = '#dc2626';
                resEl.textContent = 'Enter both GOOGLE_EMAIL and GOOGLE_AAS_TOKEN first.';
                return;
            }
            btn.disabled = true;
            btn.textContent = '...';
            resEl.style.display = 'block';
            resEl.style.color = 'var(--muted)';
            resEl.textContent = 'Testing ' + email + ' on ' + pkg + '...';

            fetch('{{ route("admin.engine.account.test") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ email: email, aas_token: token, test_package: pkg })
            })
            .then(r => r.json())
            .then(data => {
                resEl.style.color = data.ok ? '#059669' : '#dc2626';
                resEl.textContent = (data.ok ? '✓ ' : '✗ ') + data.message;
            })
            .catch(() => {
                resEl.style.color = '#dc2626';
                resEl.textContent = '✗ Request failed.';
            })
            .finally(() => {
                btn.disabled = false;
                btn.textContent = 'Test';
            });
        }
    </script>
    <style>
        @media (max-width: 780px) {
            .acc-row { grid-template-columns: 1fr !important; }
        }
    </style>
@endif

@if($group === 'security')
    <div class="card" style="margin-bottom:18px;background:#fff7ed;border-color:#fed7aa;">
        <h2 style="margin:0 0 6px;font-size:1.05rem;color:#9a3412;">Cloudflare Turnstile Protection (Final Download Button)</h2>
        <p style="margin:0;font-size:0.86rem;color:#7c2d12;">
            Create a free widget in your <strong>Cloudflare Dashboard → Turnstile</strong>, choose your domain, and paste both the <strong>Site Key</strong> and <strong>Secret Key</strong> below.
            When enabled, visitors must complete Turnstile on the processing page right before the Final Download button triggers.
        </p>
    </div>
@endif

@if($group === 'sitemap')
    <div class="card" style="margin-bottom:18px;display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;">
        <div>
            <h2 style="margin:0;font-size:1.05rem;">Live SEO Endpoints</h2>
            <p style="margin:3px 0 0;font-size:0.85rem;color:var(--text-muted);">
                Sitemap: <a href="{{ route('sitemap') }}" target="_blank" style="color:var(--primary);font-weight:600;">{{ route('sitemap') }}</a> ·
                Robots: <a href="{{ route('robots') }}" target="_blank" style="color:var(--primary);font-weight:600;">{{ route('robots') }}</a>
            </p>
        </div>
        <form action="{{ route('admin.sitemap.refresh') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-primary btn-sm">Verify &amp; Refresh Sitemap</button>
        </form>
    </div>
@endif

<form action="{{ route('admin.settings.update', $group) }}" method="POST" class="card" style="display:flex;flex-direction:column;gap:18px;">
    @csrf

    @foreach($items as $item)
        <div class="field" style="padding-bottom:14px;border-bottom:1px solid var(--surface-muted);">
            @if($item->type === 'boolean')
                <label class="switch-row">
                    <input type="checkbox" name="settings[{{ $item->key }}]" value="1" {{ $item->value === '1' ? 'checked' : '' }}>
                    <span>{{ $item->label }}</span>
                </label>
            @elseif($item->type === 'select')
                <label for="s_{{ $item->key }}">{{ $item->label }}</label>
                <select id="s_{{ $item->key }}" name="settings[{{ $item->key }}]" class="control">
                    @if($item->key === 'download_engine_mode')
                        <option value="own_playstore" {{ $item->value === 'own_playstore' ? 'selected' : '' }}>Own Direct Play Store System (apkeep / Local Bridge — No 3rd-Party API)</option>
                        <option value="external_api" {{ $item->value === 'external_api' ? 'selected' : '' }}>External / Custom API Mode (Your API URL &amp; Token)</option>
                        <option value="builtin_mirrors" {{ $item->value === 'builtin_mirrors' ? 'selected' : '' }}>Built-in Direct CDN Mirrors (Aptoide + F-Droid — Zero Setup)</option>
                        <option value="hybrid_auto" {{ $item->value === 'hybrid_auto' ? 'selected' : '' }}>Hybrid Smart Chain (Own Engine → API → Direct CDN)</option>
                    @elseif($item->key === 'own_engine_driver')
                        <option value="apkeep_cli" {{ $item->value === 'apkeep_cli' ? 'selected' : '' }}>apkeep CLI (Direct on Server)</option>
                        <option value="local_bridge" {{ $item->value === 'local_bridge' ? 'selected' : '' }}>Local Python HTTP Bridge (:8085)</option>
                    @elseif($item->key === 'own_engine_split_mode')
                        <option value="auto_bundle" {{ $item->value === 'auto_bundle' ? 'selected' : '' }}>Auto-Bundle Split APKs into .apks (Recommended for New Apps)</option>
                        <option value="single_only" {{ $item->value === 'single_only' ? 'selected' : '' }}>Single APK Only</option>
                    @elseif($item->key === 'proxy_download_mode')
                        <option value="redirect" {{ $item->value === 'redirect' ? 'selected' : '' }}>Direct CDN Redirect (Fastest, Saves Bandwidth)</option>
                        <option value="stream" {{ $item->value === 'stream' ? 'selected' : '' }}>Stream / Proxy Through Server</option>
                    @elseif($item->key === 'processing_ad_reveal_mode')
                        <option value="after_countdown" {{ $item->value === 'after_countdown' ? 'selected' : '' }}>Reveal Ad After 10s Countdown Finishes</option>
                        <option value="always_visible" {{ $item->value === 'always_visible' ? 'selected' : '' }}>Always Visible</option>
                    @elseif($item->key === 'turnstile_theme')
                        <option value="light" {{ $item->value === 'light' ? 'selected' : '' }}>Light</option>
                        <option value="dark" {{ $item->value === 'dark' ? 'selected' : '' }}>Dark</option>
                        <option value="auto" {{ $item->value === 'auto' ? 'selected' : '' }}>Auto (Match Device)</option>
                    @endif
                </select>
            @elseif($item->type === 'textarea' || $item->type === 'code')
                <label for="s_{{ $item->key }}">{{ $item->label }}</label>
                <textarea id="s_{{ $item->key }}" name="settings[{{ $item->key }}]" rows="{{ $item->type === 'code' ? 5 : 3 }}" class="control {{ $item->type === 'code' ? 'mono' : '' }}">{{ $item->value }}</textarea>
            @elseif($item->type === 'password')
                <label for="s_{{ $item->key }}">{{ $item->label }} @if($item->value)<span class="badge" style="margin-left:6px;">Saved</span>@endif</label>
                <input type="password" id="s_{{ $item->key }}" name="settings[{{ $item->key }}]" class="control mono" placeholder="{{ $item->value ? 'Leave blank to keep existing saved secret' : 'Enter value...' }}" autocomplete="new-password">
            @elseif($item->type === 'number')
                <label for="s_{{ $item->key }}">{{ $item->label }}</label>
                <input type="number" id="s_{{ $item->key }}" name="settings[{{ $item->key }}]" value="{{ $item->value }}" class="control" style="max-width:220px;">
            @else
                <label for="s_{{ $item->key }}">{{ $item->label }}</label>
                <input type="text" id="s_{{ $item->key }}" name="settings[{{ $item->key }}]" value="{{ $item->value }}" class="control">
            @endif

            @if($item->description)
                <div style="margin-top:5px;font-size:0.78rem;color:var(--text-muted);">{{ $item->description }}</div>
            @endif
        </div>
    @endforeach

    <div>
        <button type="submit" class="btn btn-primary">Save {{ $groupLabels[$group] ?? 'Settings' }}</button>
    </div>
</form>
@endsection
