# Updates and releases

Sites get updates from the releases of this repository, through the normal update screens of WordPress: `Update URI` in `ligtsmtp.php` makes WordPress ask `includes/class-ligtsmtp-updater.php`. It reads `releases/latest/download/update.json`, at most every six hours, and offers `ligtsmtp.zip` of that release. **This only works while the repository is public.**

Not offered: pre-releases (a hyphen in the tag), releases that need a newer WordPress or PHP, and anything to a git checkout.

On a multisite, activate the plugin for the network or on the main site: WordPress looks for updates there.

## Making a release

1. Change the version in `ligtsmtp.php` (twice) and `Stable tag` in `readme.txt`, and add `= x.y.z =` to the changelog.
2. Run the checks of `AGENTS.md`, and `.github/scripts/build.sh vX.Y.Z`.
3. Merge into `main`, then `git tag vX.Y.Z && git push origin vX.Y.Z`.

`.github/workflows/release.yml` builds the zip and `update.json` and publishes the release.

## Never change

Every installed copy reads releases this way: the repository name, the asset names `ligtsmtp.zip` and `update.json`, the folder `ligtsmtp` in the zip, and the fields of `update.json` (adding is fine).

## Testing an update

On a local site, `LIGTSMTP_UPDATE_URL` in `wp-config.php` points at another server with the same layout: `releases/latest/download/update.json` and `releases/download/<tag>/ligtsmtp.zip`. Use port 8080: WordPress refuses most others. Test with a copy from the zip, never with the git checkout: an update replaces the whole folder.
