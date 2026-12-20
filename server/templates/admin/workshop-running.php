<div class="card statusbox is-ok">
        <p class="statusbox__title"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"></path></svg> Workshop läuft</p></div>
<div class="card">
      <div class="ws-head">
        <h2 class="h2">Workshop</h2>
        <button type="button" data-action="open-modal" data-target="stopModal" class="btn btn--stop"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linejoin="round" aria-hidden="true"><rect x="6" y="6" width="12" height="12" rx="1"></rect></svg> Workshop stoppen</button>
      </div>
      <div>
        <label class="field-label" for="participant-link">Workshop-Link</label>
        <div class="link-row">
          <input id="participant-link" readonly value="<?= $e($link) ?>" class="input link-input">
          <button type="button" data-action="copy" class="btn">Kopieren</button>
          <button type="button" data-action="open-modal" data-target="qrModal" class="btn btn--primary">QR-Code</button>
        </div>
      </div>
      <?= $include('admin/google-counter') ?>
    </div>
<dialog id="stopModal" class="modal-overlay" aria-labelledby="stop-title">
      <div class="modal-card modal-card--sm">
        <div class="modal-warnhead">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"></path><path d="M12 9v4"></path><path d="M12 17h.01"></path></svg>
          <h2 id="stop-title" class="modal-title--warn">Workshop stoppen?</h2>
        </div>
        <p class="modal-text" role="status">Der Workshop wird beendet: <strong>alle Google-Konten werden gelöscht</strong>, alle Teilnehmer-Sitzungen zurückgesetzt (Postfächer geleert) und der <strong>Workshop-Link wird ungültig</strong>. Lässt sich nicht rückgängig machen.</p>
        <div id="stopActions" class="modal-actions--end">
          <button type="button" data-action="close-modal" data-target="stopModal" class="btn">Abbrechen</button>
          <button type="button" data-action="stop" class="btn btn--danger">Ja, Workshop stoppen</button>
        </div>
        <div id="stopSpinner" class="stop-spinner" role="status">
          <span class="spin" aria-hidden="true"></span> Workshop wird gestoppt … das Fenster schließt sich automatisch.
        </div>
      </div>
    </dialog>
<dialog id="qrModal" class="modal-overlay" aria-label="QR-Code zum Workshop-Link">
      <div class="modal-card modal-card--qr">
        <img src="<?= $e(\Malzimail\Admin\QrCode::dataUri($link)) ?>" alt="QR-Code zum Workshop-Link" class="qr-img">
        <p class="muted qr-cap"><?= $e($link) ?></p>
        <button type="button" data-action="close-modal" data-target="qrModal" class="btn">Schließen</button>
      </div>
    </dialog>
