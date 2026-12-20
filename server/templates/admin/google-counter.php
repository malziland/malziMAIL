<div class="gcounter"
         title="Richtwert: zählt die von diesem Dienst angelegten Konten. Das Google-Admin-Konto und evtl. Reste zählen bei Google zusätzlich.">
      <span class="muted">Google-Konten aktiv</span>
      <span><strong id="g-active"><?= $e($stats['active']) ?></strong><span class="muted"> von <?= $e($stats['limit']) ?> · noch </span><strong id="g-free"><?= $e($stats['free']) ?></strong><span class="muted"> frei</span></span>
    </div>
