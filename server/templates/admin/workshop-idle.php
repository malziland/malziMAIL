<div class="card statusbox is-idle">
        <p class="statusbox__title"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true"><path d="M10 5v14"></path><path d="M14 5v14"></path></svg> Kein Workshop aktiv <span class="statusbox__note">· starte einen, um einen Workshop-Link zu erhalten</span></p></div>
<div class="card">
      <div class="ws-head">
        <div>
          <h2 class="h2">Workshop starten</h2>
          <p class="muted p-tight">Erzeugt einen frischen Workshop-Link (gilt bis du stoppst).</p>
        </div>
        <form id="startForm" method="POST" action="/admin">
          <input type="hidden" name="action" value="activate">
          <button type="submit" class="btn btn--primary"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linejoin="round" aria-hidden="true"><path d="m7 5 12 7-12 7V5z"></path></svg> Workshop starten</button>
        </form>
      </div>
      <?= $include('admin/google-counter') ?>
    </div>
