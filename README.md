# Folder Albums

A small Nextcloud app that creates Nextcloud Photos albums from existing folders.

## MVP features

- Scan a chosen root folder.
- Discover folders containing images or videos.
- Select one, several, or all discovered folders.
- Create one Photos album per selected folder using the folder name.
- Optionally include media from subfolders.
- Update an existing album or skip it.
- Original files are not moved or modified.

## How it works

The app uses Nextcloud's Node API server-side to inspect the signed-in user's filesystem. Album operations use the same DAV model used by the current Nextcloud Photos app:

- `MKCOL /remote.php/dav/photos/{uid}/albums/{album}` creates an album.
- `COPY` from `/remote.php/dav/files/{uid}/...` to the album adds an existing file.

The app deliberately does not write directly to Photos database tables.

## Install for testing

Copy the `folderalbums` directory into your Nextcloud `custom_apps` directory, then enable it:

```bash
sudo -u www-data php occ app:enable folderalbums
```

For a managed hosting environment where shell access is unavailable, package/signing and app-store installation should be used instead.

## Compatibility target

Initial target: Nextcloud 31 through 35. It should be validated against the exact server and Photos versions before publishing.

## Important MVP limitation

This first version assumes folder names are acceptable unique album names. If two selected folders have the same final folder name, they target the same album. A later version should provide collision handling such as full-path naming or an editable album name preview.

## License

AGPL-3.0-or-later
