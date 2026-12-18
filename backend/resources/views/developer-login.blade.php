<!doctype html>
<html lang="en">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Developer Console · CLINIQ</title>
<link rel="icon" href="/brand/mca-favicon.png">
<style nonce="{{ $nonce }}">
    /* The clinic app's tokens (frontend/src/index.css), copied because this page loads before any bundle. */
    :root {
        --green: #035419; --green-fill: #e6f2e9; --text: #1a1a1a; --text-2: #616161; --border: #e0e0e0;
        --surface: #f5f5f5; --error: #b71c1c; --error-fill: #fbeaea;
        color-scheme: light; color: var(--text); background: var(--surface);
        font: 14px/1.5 'Inter Variable', 'Segoe UI', system-ui, -apple-system, 'Helvetica Neue', Arial, sans-serif;
    }
    * { box-sizing: border-box; }
    body { min-height: 100dvh; margin: 0; display: grid; place-items: center; padding: 1.5rem 1rem; }
    main { width: min(100%, 26rem); background: #fff; border: 1px solid var(--border); border-radius: 0.75rem; padding: 2rem; box-shadow: 0 1px 3px rgb(0 0 0 / 0.06); }
    .brand { display: flex; align-items: center; gap: 0.75rem; }
    .brand img { width: 3rem; height: 3rem; object-fit: contain; }
    .brand strong { display: block; font: 700 1.35rem/1.1 'Cinzel Variable', Georgia, 'Times New Roman', serif; letter-spacing: 0.04em; color: var(--green); }
    .brand span { font-size: 0.75rem; font-weight: 500; color: var(--text-2); }
    h1 { margin: 1.75rem 0 0.25rem; font-size: 1.5rem; line-height: 1.2; letter-spacing: -0.01em; }
    .lead { margin: 0 0 1.5rem; color: var(--text-2); }
    .field { margin-top: 1rem; }
    label, .label { display: flex; align-items: center; gap: 0.5rem; font-weight: 600; font-size: 0.875rem; }
    .step { display: inline-grid; place-items: center; width: 1.25rem; height: 1.25rem; border-radius: 999px; background: var(--green-fill); color: var(--green); font-size: 0.75rem; font-weight: 700; }
    .hint { margin: 0.25rem 0 0; font-size: 0.75rem; color: var(--text-2); }
    input { display: block; width: 100%; min-height: 2.5rem; margin-top: 0.4rem; font: inherit; color: var(--text); background: #fff; border: 1px solid var(--border); border-radius: 0.375rem; padding: 0.45rem 0.75rem; }
    .sr-only { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
    .drop { display: flex; align-items: center; gap: 0.75rem; margin-top: 0.4rem; padding: 0.85rem 1rem; border: 1.5px dashed #bdbdbd; border-radius: 0.5rem; background: #fafafa; cursor: pointer; transition: border-color 150ms, background 150ms; }
    .drop:hover, .drop.over { border-color: var(--green); background: var(--green-fill); }
    .drop:has(input:focus-visible) { outline: 2px solid var(--green); outline-offset: 2px; }
    .drop svg { flex: none; width: 2.25rem; height: 2.25rem; padding: 0.45rem; border-radius: 0.5rem; background: var(--green-fill); color: var(--green); }
    .drop .title { display: block; font-weight: 600; font-size: 0.875rem; }
    .drop .sub { display: block; font-size: 0.75rem; color: var(--text-2); }
    .drop .change { margin-left: auto; font-size: 0.8rem; font-weight: 600; color: var(--green); }
    .drop.chosen { border-style: solid; border-color: var(--green); background: var(--green-fill); }
    .drop.chosen svg { background: var(--green); color: #fff; }
    @media (prefers-reduced-motion: reduce) { .drop { transition: none; } }
    /* Six boxes drawn over one real input, as the clinic app's CodeInput does: paste and autofill keep working. */
    .code { position: relative; width: fit-content; margin-top: 0.4rem; }
    .boxes { display: flex; gap: 0.5rem; }
    .boxes span { display: grid; place-items: center; width: 3rem; height: 3.5rem; border: 1px solid var(--border); border-radius: 0.375rem; background: #fff; font-size: 1.5rem; font-weight: 600; font-variant-numeric: tabular-nums; box-shadow: 0 1px 2px rgb(0 0 0 / 0.04); }
    .boxes span.active { border-color: var(--green); box-shadow: 0 0 0 1px var(--green); }
    .boxes span.active:empty::after { content: ''; width: 1px; height: 1.6rem; background: var(--text); animation: blink 1s steps(1) infinite; }
    @keyframes blink { 50% { opacity: 0; } }
    @media (prefers-reduced-motion: reduce) { .boxes span.active:empty::after { animation: none; } }
    #code { position: absolute; inset: 0; width: 100%; height: 100%; margin: 0; opacity: 0; cursor: text; font-size: 16px; }
    .code:has(#code:focus-visible) { outline: 2px solid var(--green); outline-offset: 4px; border-radius: 0.5rem; }
    input:hover { border-color: #bdbdbd; }
    button { display: block; width: 100%; min-height: 2.75rem; margin-top: 1.5rem; font: inherit; font-weight: 600; color: #fff; background: var(--green); border: 0; border-radius: 0.375rem; cursor: pointer; }
    button:hover:not(:disabled) { filter: brightness(1.25); }
    button:disabled { opacity: 0.7; cursor: progress; }
    :focus-visible { outline: 2px solid var(--green); outline-offset: 2px; }
    #error:empty { display: none; }
    #notice { margin: -0.5rem 0 1rem; padding: 0.6rem 0.75rem; border: 1px solid rgb(25 118 210 / 0.3); border-radius: 0.375rem; background: #e8f1fa; font-size: 0.875rem; }
    #error { margin: 1rem 0 0; padding: 0.6rem 0.75rem; border: 1px solid rgb(211 47 47 / 0.4); border-radius: 0.375rem; background: var(--error-fill); color: var(--error); font-size: 0.875rem; }
    footer { margin-top: 1.5rem; padding-top: 1rem; border-top: 1px solid var(--border); display: flex; justify-content: space-between; gap: 1rem; flex-wrap: wrap; font-size: 0.75rem; color: var(--text-2); }
    footer a { color: var(--green); font-weight: 600; text-decoration: none; }
    footer a:hover { text-decoration: underline; }
</style>
<main>
    <div class="brand">
        <img src="/brand/mca-logo.webp" alt="">
        <div><strong>CLINIQ</strong><span>Mendez Christian Academy</span></div>
    </div>
    <h1>Developer Console</h1>
    <p class="lead">For the designated developer only. Sign-in needs your USB signing key and your authenticator app.</p>
    <p id="notice" role="status" hidden></p>
    <form id="sign-in" novalidate>
        <div class="field">
            <span class="label" id="key-label"><span class="step" aria-hidden="true">1</span>USB signing key</span>
            <label class="drop" id="drop" for="key">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="7.5" cy="15.5" r="4.5"/><path d="m10.7 12.3 9.3-9.3M17 6l3 3M14 9l2 2"/></svg>
                <span><span class="title" id="drop-title">Choose your key file</span><span class="sub" id="drop-sub">or drag developer-private.pk8 here</span></span>
                <span class="change" id="drop-change" hidden>Change</span>
                <input id="key" class="sr-only" type="file" accept=".pk8" required aria-labelledby="key-label" aria-describedby="key-hint">
            </label>
            <p class="hint" id="key-hint">From your USB drive. The key is read in this browser only and never uploaded.</p>
        </div>
        <div class="field">
            <label for="code"><span class="step" aria-hidden="true">2</span>Authenticator code</label>
            <div class="code">
                <div class="boxes" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span><span></span></div>
                <input id="code" inputmode="numeric" autocomplete="one-time-code" required pattern="[0-9]{6}" maxlength="6" aria-describedby="code-hint">
            </div>
            <p class="hint" id="code-hint">The 6-digit code your authenticator app shows for CLINIQ.</p>
        </div>
        <button type="submit">Sign in</button>
        <p id="error" role="alert"></p>
    </form>
    <footer>
        <span>Every sign-in is recorded.</span>
        <a href="/">Go to the clinic app</a>
    </footer>
</main>
<script nonce="{{ $nonce }}">
    const form = document.querySelector('#sign-in');
    const error = document.querySelector('#error');
    const keyInput = document.querySelector('#key');
    const codeInput = document.querySelector('#code');
    const button = form.querySelector('button');
    const drop = document.querySelector('#drop');
    let keyFile = null;
    function chooseKey(file) {
        keyFile = file || null;
        drop.classList.toggle('chosen', Boolean(keyFile));
        document.querySelector('#drop-title').textContent = keyFile ? keyFile.name : 'Choose your key file';
        document.querySelector('#drop-sub').textContent = keyFile ? 'Key file selected' : 'or drag developer-private.pk8 here';
        document.querySelector('#drop-change').hidden = !keyFile;
    }
    keyInput.addEventListener('change', () => chooseKey(keyInput.files[0]));
    drop.addEventListener('dragover', (event) => { event.preventDefault(); drop.classList.add('over'); });
    drop.addEventListener('dragleave', () => drop.classList.remove('over'));
    drop.addEventListener('drop', (event) => {
        event.preventDefault();
        drop.classList.remove('over');
        chooseKey(event.dataTransfer.files[0]);
    });
    const notices = {
        required: 'Sign in to open the Developer Console.',
        ended: 'You were signed out because your session ended.',
        out: 'You signed out.',
    };
    const reason = new URLSearchParams(location.search).get('signin');
    if (notices[reason]) {
        const notice = document.querySelector('#notice');
        notice.textContent = notices[reason];
        notice.hidden = false;
        history.replaceState(null, '', '/cliniq-dev');
    }
    const boxes = [...document.querySelectorAll('.boxes span')];
    function drawCode() {
        const value = codeInput.value;
        const focused = document.activeElement === codeInput;
        boxes.forEach((box, index) => {
            box.textContent = value[index] ?? '';
            box.classList.toggle('active', focused && index === Math.min(value.length, 5));
        });
    }
    codeInput.addEventListener('input', () => {
        codeInput.value = codeInput.value.replace(/\D/g, '').slice(0, 6);
        drawCode();
        // A full code with the key already chosen signs in at once.
        if (codeInput.value.length === 6 && keyFile && !button.disabled) form.requestSubmit();
    });
    codeInput.addEventListener('focus', drawCode);
    codeInput.addEventListener('blur', drawCode);
    async function post(path, body) {
        const response = await fetch(path, {method: 'POST', credentials: 'same-origin', headers: {'Content-Type': 'application/json', Accept: 'application/json'}, body: JSON.stringify(body)});
        const result = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(result.message || 'Could not sign in.');
        return result;
    }
    function fail(text, field) {
        error.textContent = text;
        field?.focus();
    }
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        error.textContent = '';
        const file = keyFile;
        if (!file || file.size !== 48) return fail('Choose the developer-private.pk8 key from your USB drive.', keyInput);
        if (!/^[0-9]{6}$/.test(codeInput.value)) return fail('Enter the 6-digit code from your authenticator app.', codeInput);
        button.disabled = true;
        button.textContent = 'Signing in…';
        let bytes;
        try {
            bytes = new Uint8Array(await file.arrayBuffer());
            const privateKey = await crypto.subtle.importKey('pkcs8', bytes, 'Ed25519', false, ['sign']);
            const {challenge} = await post('/cliniq-dev/challenge', {});
            const proof = await crypto.subtle.sign('Ed25519', privateKey, new TextEncoder().encode(challenge));
            const signature = btoa(String.fromCharCode(...new Uint8Array(proof)));
            await post('/cliniq-dev/sign-in', {challenge, signature, code: codeInput.value});
            location.replace('/cliniq-dev/ui/');
            return;
        } catch (failure) {
            // Keep the chosen key file: only the code is wrong after most failures.
            fail(failure instanceof Error ? failure.message : 'Could not sign in.', codeInput);
            codeInput.value = '';
            drawCode();
        } finally {
            bytes?.fill(0);
            button.disabled = false;
            button.textContent = 'Sign in';
        }
    });
</script>
</html>
