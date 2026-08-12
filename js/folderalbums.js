(() => {
  const root = document.getElementById('folderalbums-app')
  if (!root) return

  const uid = root.dataset.uid
  const base = OC.generateUrl('/apps/folderalbums')
  const state = { folders: [] }

  const $ = (id) => document.getElementById(id)
  const log = (message) => {
    $('fa-log').textContent += `${message}\n`
    $('fa-log').scrollTop = $('fa-log').scrollHeight
  }

  const encodePath = (path) => path.split('/').filter(Boolean).map(encodeURIComponent).join('/')
  const albumUrl = (name) => `${OC.webroot}/remote.php/dav/photos/${encodeURIComponent(uid)}/albums/${encodeURIComponent(name)}`
  const fileUrl = (path) => `${OC.webroot}/remote.php/dav/files/${encodeURIComponent(uid)}/${encodePath(path)}`

  async function api(path) {
    const response = await fetch(`${base}${path}`, { credentials: 'same-origin' })
    if (!response.ok) throw new Error(`${response.status} ${response.statusText}`)
    return response.json()
  }

  function renderFolders() {
    const container = $('fa-folders')
    container.innerHTML = ''
    for (const [index, folder] of state.folders.entries()) {
      const row = document.createElement('label')
      row.className = 'fa-folder'
      row.innerHTML = `
        <input class="fa-folder-check" type="checkbox" data-index="${index}" checked>
        <div class="fa-folder-path"><strong>${escapeHtml(folder.name)}</strong><br><span>${escapeHtml(folder.path)}</span></div>
        <div class="fa-folder-meta">${folder.totalMediaCount} media</div>`
      container.appendChild(row)
    }

    const total = state.folders.reduce((sum, f) => sum + f.totalMediaCount, 0)
    $('fa-count').textContent = `${state.folders.length} folder${state.folders.length === 1 ? '' : 's'}`
    $('fa-photo-count').textContent = ` · ${total} media files found`
    $('fa-results').hidden = false
  }

  function escapeHtml(value) {
    const el = document.createElement('div')
    el.textContent = value
    return el.innerHTML
  }

  async function scan() {
    $('fa-scan').disabled = true
    $('fa-scan').textContent = 'Scanning…'
    try {
      const path = $('fa-root').value.trim() || '/'
      const recursive = $('fa-recursive').checked ? '1' : '0'
      const result = await api(`/api/folders?path=${encodeURIComponent(path)}&recursive=${recursive}`)
      state.folders = result.folders || []
      renderFolders()
    } catch (error) {
      OC.Notification.showTemporary(`Folder scan failed: ${error.message}`)
    } finally {
      $('fa-scan').disabled = false
      $('fa-scan').textContent = 'Scan folders'
    }
  }

  function selectedFolders() {
    return [...document.querySelectorAll('.fa-folder-check:checked')]
      .map((el) => state.folders[Number(el.dataset.index)])
      .filter(Boolean)
  }

  async function albumExists(name) {
    const response = await fetch(albumUrl(name), {
      method: 'PROPFIND',
      headers: { Depth: '0' },
      credentials: 'same-origin',
    })
    return response.status === 207 || response.status === 200
  }

  async function ensureAlbum(name, existingMode) {
    if (await albumExists(name)) {
      if (existingMode === 'skip') return 'skip'
      return 'existing'
    }

    const response = await fetch(albumUrl(name), {
      method: 'MKCOL',
      credentials: 'same-origin',
    })
    if (!response.ok && response.status !== 405) {
      throw new Error(`Could not create album ${name}: HTTP ${response.status}`)
    }
    return 'created'
  }

  async function addFileToAlbum(path, albumName) {
    const filename = path.split('/').filter(Boolean).pop()
    const destination = `${albumUrl(albumName)}/${encodeURIComponent(filename)}`
    const response = await fetch(fileUrl(path), {
      method: 'COPY',
      headers: {
        Destination: `${location.origin}${destination}`,
        Overwrite: 'F',
      },
      credentials: 'same-origin',
    })

    if (response.ok || response.status === 412) return
    throw new Error(`COPY failed for ${path}: HTTP ${response.status}`)
  }

  async function createAlbums() {
    const folders = selectedFolders()
    if (folders.length === 0) {
      OC.Notification.showTemporary('Select at least one folder')
      return
    }

    const includeSubfolders = $('fa-include-subfolders').checked
    const existingMode = $('fa-existing').value
    $('fa-progress').hidden = false
    $('fa-log').textContent = ''
    $('fa-create').disabled = true

    let completed = 0
    const total = folders.length

    try {
      for (const folder of folders) {
        $('fa-progress-title').textContent = `Creating ${folder.name}…`
        log(`Album: ${folder.name}`)
        const status = await ensureAlbum(folder.name, existingMode)
        if (status === 'skip') {
          log('  skipped because album already exists')
        } else {
          log(status === 'created' ? '  album created' : '  album already exists; updating')
          const mediaResult = await api(`/api/media?path=${encodeURIComponent(folder.path)}&includeSubfolders=${includeSubfolders ? '1' : '0'}`)
          const media = mediaResult.media || []
          for (const path of media) {
            try {
              await addFileToAlbum(path, folder.name)
              log(`  + ${path}`)
            } catch (error) {
              log(`  ! ${error.message}`)
            }
          }
        }
        completed++
        $('fa-progress-bar').value = Math.round((completed / total) * 100)
      }

      $('fa-progress-title').textContent = `Done. ${completed} album${completed === 1 ? '' : 's'} processed.`
      OC.Notification.showTemporary('Folder Albums finished')
    } catch (error) {
      $('fa-progress-title').textContent = 'Stopped because of an error'
      log(`ERROR: ${error.message}`)
      OC.Notification.showTemporary(`Folder Albums failed: ${error.message}`)
    } finally {
      $('fa-create').disabled = false
    }
  }

  $('fa-scan').addEventListener('click', scan)
  $('fa-create').addEventListener('click', createAlbums)
  $('fa-select-all').addEventListener('click', () => document.querySelectorAll('.fa-folder-check').forEach((el) => { el.checked = true }))
  $('fa-select-none').addEventListener('click', () => document.querySelectorAll('.fa-folder-check').forEach((el) => { el.checked = false }))
})()
