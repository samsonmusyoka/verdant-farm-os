<?php
/** Display preferences persisted in localStorage (never a server round-trip). */
?>
<div class="display-prefs" data-display-prefs>
    <label class="pref-switch" title="Play decorative background video">
        <input type="checkbox" data-pref-animated checked>
        <span class="pref-track"><span class="pref-thumb"></span></span>
        <span class="pref-label">Animated background</span>
    </label>
    <label class="pref-switch" title="Poster-only background to save data">
        <input type="checkbox" data-pref-lowdata>
        <span class="pref-track"><span class="pref-thumb"></span></span>
        <span class="pref-label">Low data mode</span>
    </label>
</div>
