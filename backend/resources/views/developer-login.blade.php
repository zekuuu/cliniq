<!doctype html>
<html lang="en">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Developer Console · CLINIQ</title>
<style nonce="{{ $nonce }}">
    :root { color-scheme: light; font-family: system-ui, sans-serif; color: #24302b; background: #f4f7f4; }
    body { min-height: 100vh; margin: 0; display: grid; place-items: center; }
    main { box-sizing: border-box; width: min(100% - 2rem, 28rem); border: 1px solid #cbd6cd; background: white; border-radius: 1rem; padding: 2rem; }
    h1 { font-size: 1.6rem; margin: 0.35rem 0 0.6rem; }
    p { line-height: 1.5; }
    label, input, button { display: block; }
    label { margin-top: 1rem; font-weight: 600; }
    input, button { box-sizing: border-box; width: 100%; min-height: 2.75rem; font: inherit; margin-top: 0.35rem; }
    input { padding: 0.5rem; border: 1px solid #809289; border-radius: 0.45rem; }
    button { background: #244e3a; border: 0; border-radius: 0.45rem; color: white; margin-top: 1.25rem; font-weight: 600; }
    button:disabled { opacity: 0.65; }
    :focus-visible { outline: 3px solid #2c7552; outline-offset: 2px; }
    [role=alert] { color: #922622; }
</style>
<main>
    <span>CLINIQ</span>
    <h1>Developer Console</h1>
    <p>Choose the signing key on your USB drive and enter the current code from your authenticator.</p>
    <form id="sign-in">
        <label for="key">USB signing key</label>
        <input id="key" type="file" accept=".pk8" required>
        <label for="code">Authenticator code</label>
        <input id="code" inputmode="numeric" autocomplete="one-time-code" required pattern="[0-9]{6}" maxlength="6">
        <button>Sign in</button>
        <p id="error" role="alert"></p>
    </form>
</main>
<script nonce="{{ $nonce }}">
    const form = document.querySelector('#sign-in');
    const error = document.querySelector('#error');
    const keyInput = document.querySelector('#key');
    const codeInput = document.querySelector('#code');
    const button = form.querySelector('button');
    async function post(path, body) {
        const response = await fetch(path, {method: 'POST', credentials: 'same-origin', headers: {'Content-Type': 'application/json', Accept: 'application/json'}, body: JSON.stringify(body)});
        const result = await response.json();
        if (!response.ok) throw new Error(result.message || 'Could not sign in.');
        return result;
    }
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        error.textContent = '';
        button.disabled = true;
        button.textContent = 'Signing in…';
        let bytes;
        try {
            const file = keyInput.files[0];
            if (!file || file.size !== 48) throw new Error('Choose the developer-private.pk8 key from your USB drive.');
            bytes = new Uint8Array(await file.arrayBuffer());
            const privateKey = await crypto.subtle.importKey('pkcs8', bytes, 'Ed25519', false, ['sign']);
            const {challenge} = await post('/cliniq-dev/challenge', {});
            const proof = await crypto.subtle.sign('Ed25519', privateKey, new TextEncoder().encode(challenge));
            const signature = btoa(String.fromCharCode(...new Uint8Array(proof)));
            await post('/cliniq-dev/sign-in', {challenge, signature, code: codeInput.value});
            location.replace('/cliniq-dev/ui/');
        } catch (failure) {
            error.textContent = failure instanceof Error ? failure.message : 'Could not sign in.';
        } finally {
            bytes?.fill(0);
            keyInput.value = '';
            codeInput.value = '';
            button.disabled = false;
            button.textContent = 'Sign in';
        }
    });
</script>
</html>
