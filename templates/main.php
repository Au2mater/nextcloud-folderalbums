<?php
/** @var array $_ */
script('folderalbums', 'folderalbums');
style('folderalbums', 'folderalbums');
?>
<div id="folderalbums-app" data-uid="<?php p($_['uid']); ?>">
  <main class="fa-shell">
    <header class="fa-header">
      <div>
        <h2>Folder Albums</h2>
        <p>Create Photos albums from existing folders without moving your files.</p>
      </div>
    </header>

    <section class="fa-card">
      <label for="fa-root">Start folder</label>
      <div class="fa-row">
        <input id="fa-root" type="text" value="/Photos" placeholder="/Photos">
        <button id="fa-scan" class="primary">Scan folders</button>
      </div>
      <label class="fa-check"><input id="fa-recursive" type="checkbox" checked> Find folders recursively</label>
    </section>

    <section id="fa-results" class="fa-card" hidden>
      <div class="fa-toolbar">
        <div>
          <strong id="fa-count">0 folders</strong>
          <span id="fa-photo-count"></span>
        </div>
        <div class="fa-actions">
          <button id="fa-select-all">Select all</button>
          <button id="fa-select-none">Select none</button>
        </div>
      </div>
      <div id="fa-folders" class="fa-folder-list"></div>

      <div class="fa-options">
        <label class="fa-check"><input id="fa-include-subfolders" type="checkbox" checked> Include photos in subfolders in each album</label>
        <label for="fa-existing">If an album already exists</label>
        <select id="fa-existing">
          <option value="update" selected>Update it with missing photos</option>
          <option value="skip">Skip it</option>
        </select>
      </div>

      <button id="fa-create" class="primary fa-create">Create selected albums</button>
    </section>

    <section id="fa-progress" class="fa-card" hidden>
      <strong id="fa-progress-title">Working…</strong>
      <progress id="fa-progress-bar" value="0" max="100"></progress>
      <pre id="fa-log"></pre>
    </section>
  </main>
</div>
