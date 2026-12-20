// Reads the Google key file into the text field of the form.
const INVALID = '✗ Keine gültige Service-Account-JSON-Datei (client_email/private_key fehlen).';

function isServiceAccountKey(text) {
  try {
    const key = JSON.parse(text);
    return Boolean(key.client_email && key.private_key);
  } catch {
    return false;
  }
}

async function load(file, zone, field) {
  if (!file) return;
  const text = await file.text();
  const isValid = isServiceAccountKey(text);
  if (isValid) field.value = text;
  document.getElementById('sa-drop-text').textContent = isValid ? `✓ Datei geladen: ${file.name}` : INVALID;
  zone.classList.toggle('drop-zone--ok', isValid);
  zone.classList.toggle('drop-zone--bad', !isValid);
}

export function setUpKeyUpload() {
  const zone = document.getElementById('sa-drop');
  const field = document.getElementById('sa-key');
  const picker = document.getElementById('sa-file');
  if (!zone || !field || !picker) return;
  picker.addEventListener('change', () => load(picker.files[0], zone, field));
  // Without this the browser would open a dropped file instead of reading it.
  document.addEventListener('dragover', (event) => {
    event.preventDefault();
    zone.classList.toggle('drop-zone--hover', zone.contains(event.target) || event.target === field);
  });
  document.addEventListener('drop', (event) => {
    event.preventDefault();
    zone.classList.remove('drop-zone--hover');
    load(event.dataTransfer.files[0], zone, field);
  });
}
