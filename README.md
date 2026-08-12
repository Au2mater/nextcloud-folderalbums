# Folder Albums

Folder Albums is a small Nextcloud app that creates Nextcloud Photos albums from folders you already use to organize photos and videos.

## Features

- Scan a chosen root folder for media folders.
- Select one, several, or all discovered folders.
- Create one Photos album per selected folder using the folder name.
- Optionally include media from nested subfolders.
- Update an existing album or skip it.
- Keep original files in place. The app does not move or delete source files.

## How it works

Folder discovery uses Nextcloud's server-side Files API (`IRootFolder` and file/folder nodes). Album operations use the Photos DAV endpoints used by Nextcloud Photos itself:

- `MKCOL /remote.php/dav/photos/{uid}/albums/{album}` creates an album.
- `COPY` from `/remote.php/dav/files/{uid}/...` to the album adds an existing file.

The app does not write directly to Photos database tables.

## Compatibility

Initial compatibility target: Nextcloud 31 through 34.

The Photos app must be installed and enabled because Folder Albums creates albums in Nextcloud Photos.

## Development install

For a self-hosted development instance, place this repository in a writable Nextcloud app directory under the folder name `folderalbums`, then enable it:

```bash
sudo -u www-data php occ app:enable folderalbums
```

Managed Nextcloud providers may only allow installation through the Nextcloud App Store.

## Known MVP limitation

Album names currently use the final folder name. Two selected folders with the same final name therefore target the same album. Collision handling and editable album names are planned for a later release.

## License

AGPL-3.0-or-later
