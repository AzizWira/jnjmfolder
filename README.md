# JNJM Folder

Laravel 12 application for the Jeno and Jaemin merchandise archive.

## Local start

Requirements are PHP 8.3 or later with SQLite, GD, OpenSSL and Fileinfo, and Composer.

The supplied local checkout is already installed. Run from this directory:

    composer dev

Open http://127.0.0.1:8000. The command supports audio uploads up to 15 MB. No Node build is required.

For a fresh checkout:

    composer install
    Copy-Item .env.example .env
    php artisan key:generate
    New-Item -ItemType File database/database.sqlite
    php artisan migrate --seed
    php artisan storage:link
    composer dev

Configure SMTP and Google credentials in .env. The example file contains no credentials.

## Features

- Public Home, Gallery, search, member/era/category/benefit filters and item details
- Personal My Folder with Have, Want, On the Way and Won't Collect
- Independent Favorite, including Favorite without another collection status
- Reset clears every status and Favorite for the signed-in account
- Google OAuth and single-use email sign-in links valid for 15 minutes
- Owner role assigned only to the verified email in OWNER_EMAIL
- Owner item upload/edit/archive/restore, new eras, statistics and audio settings
- Self-hosted fonts, generated illustrated icons and patterned backgrounds
- Light by default, persistent theme switch, responsive three/eight-column catalog
- PWA manifest, installation offer, standalone mode and offline fallback
- Music starts paused and continues through navigation between archive pages

The 44 source WebP files are optimized into storage/app/public/items and seeded under BOTH SIDES / Photocard / Album using their filenames as titles. Bundled originals in public/assets/catalog remain available as seed sources. Owner can edit the titles and descriptions. Side A and Side B remain item names from the source files. Flip is deferred according to the agreed scope.

## Authentication and email

Owner emails are configured in OWNER_EMAILS in .env. A user becomes owner only after proving access through Google or an email sign-in link. There is no seeded owner password or development login route.

Register the exact local callback in Google Cloud:

    http://127.0.0.1:8000/auth/google/callback

For production, set APP_URL and GOOGLE_REDIRECT_URI to the HTTPS domain and register that exact callback in the same Google OAuth client. If Google's app is in testing mode, add the intended accounts as test users.

Email HTML is in resources/views/emails/login.blade.php. SMTP authentication can be tested without sending an email. Real inbox delivery and completion of Google consent require the account holder.

## Production

Point the document root at public/. Use HTTPS, APP_ENV=production and APP_DEBUG=false. Configure the production URL and secrets directly on the host. Do not publish .env. Run migrations, seed the initial catalog once, link public storage and make storage and bootstrap/cache writable.

Use a persistent database and storage, with backups. For PHP-FPM, public/.user.ini sets 16 MB upload and 20 MB request limits. Set the matching limits in the web server if needed.

PWA installation depends on browser support. The install button opens the native browser prompt where available, with a manual Add to Home Screen guide otherwise. It is distributed through the browser.

An owner can upload MP3, M4A, OGG or WAV files up to 15 MB. No music is bundled. The owner supplies audio they are permitted to use.

## Hostinger deployment

The production site is https://jnjmfolder.my.id. Source is pushed to GitHub first, then cloned or pulled on the host from the codex/initial-release branch. The application lives at domains/jnjmfolder.my.id/app; public_html links to app/public. Production secrets live only in the host .env, with a separate application key and HTTPS Google callback at /auth/google/callback.

Hostinger disables proc_open. Install dependencies without Composer scripts, then run Laravel discovery and deployment commands directly:

    composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader --no-scripts
    php artisan package:discover --no-ansi
    php artisan migrate --force --no-ansi
    php artisan optimize --no-ansi

Run db:seed only for initial catalog setup. Preserve the production database, .env and storage/app/public on later deployments. Keep .env and bootstrap/cache/config.php readable only by the hosting account. The webmanifest is served with application/manifest+json through public/.htaccess.

## Verification

    composer test

Feature tests use an in-memory database and fake external mail/Google responses, with real route and controller execution. They cover collection isolation, reset, standalone and combined Favorite, owner access, item archiving, one-use email links, rate limits, Google role mapping and music uploads.

The frontend is served directly from public/assets/app.css and public/assets/app.js. The service worker caches static assets only. It does not cache account pages, authentication tokens, collection responses or uploaded audio.

## Visual assets

The header and album cover use the supplied SVG logo. Typography uses self-hosted Delius for headings and DM Sans for body text, with their OFL licenses alongside the font files.

Generated with the built-in image generation tool, then copied into this project:

- public/assets/illustrations/stationery-icons.png
- public/assets/illustrations/memory-pattern.png

The icon prompt requested a transparent 4 by 4 sprite sheet of 16 gouache stationery illustrations, warm graphite outlines, dusty rose and cornflower blue. Subjects are home, photo album, folder, settings, search, heart, owned card, wishlist, delivery, skip, music, play, pause, download, sun and moon. No emoji, lettering or 3D effects.

The pattern prompt requested a seamless, sparse stationery endpaper on #F5F5F3, with pale rose bows, photo frames, blue stars, heart outlines and tiny dotted constellations. Low contrast pencil linework, large empty areas, no text or gradients.

Sprites are displayed through CSS background positions. The provided logo is preserved. Initial item titles and descriptions are derived from the supplied filenames and can be edited by the owner.

The pattern was updated to public/assets/illustrations/memory-pattern-v2.png using the built-in image generator. The edit prompt preserves the original seamless arrangement of bows, photocard frames, hearts, stars and dotted constellations, removes the paper background to genuine transparency, doubles the stroke weight and uses dusty rose #BF7F98 plus powder blue #84A6C1. CSS applies separate opacity for light and dark modes.

On screens up to 600px, the four main links become a floating bottom bar. It includes safe-area spacing, an active menu highlight, and clearance for the music player and installation offer.

The current background is public/assets/illustrations/memory-pattern-v3.png, newly generated with the built-in image tool. Its prompt requests a sparse seamless transparent stationery tile with pastel pink ribbon bows and hearts, baby-blue flowers and stars, tiny confetti dots and generous empty space. The colors remain pink and blue, with no gray or graphite outlines. The CSS uses the asset's original colors without a desaturation filter, with independent light/dark opacity.

Headings now use upright Delius handwriting with a smaller hero scale. The header includes a permanent installation button, using the same install handler as the popup and the More page. Mobile shows a compact download icon with an accessible label. Background opacity has been reduced while preserving its original pink and blue colors.

## Image storage and detail navigation

The owner accounts are wira123widodo@gmail.com and samocatjj2313@gmail.com. The seed creates missing accounts with random passwords and preserves existing accounts. Sign in through Google or the email link to verify the address and access the owner studio.

Uploaded JPG, PNG and WebP images are stored as WebP at quality 92, preserving aspect ratio and alpha, with a maximum long edge of 2400 px. Upload limits are 8 MB and 16 megapixels. JPEG orientation is respected. Existing WebP images within the 2400px limit are always preserved byte for byte. The internal ItemImages::jpeg method prepares quality-92 JPEG bytes from the optimized image without writing another storage file. There is no public download route or download button. This conversion is reserved for a future owner request.

Replacing an image cleans the previous storage file after commit if no other item references it. Archiving retains the image for restoration. Archived items have a Hapus permanen action with confirmation, which deletes the item and cleans its image after commit. Rollbacks retain the old file. Model events cover direct Eloquent updates and force-deletes too. Original bundled catalog files are retained for reproducible seeding.

Run php artisan images:prune to remove orphan item files older than one hour. The grace period protects in-progress uploads. The command preserves images referenced by active or archived records and does not touch music or illustration assets.

Photocard detail navigation wraps through all items matching the current filters, including items on other pagination pages. Arrow keys also navigate while the popup is open. Dialogs use short open/close animations and respect reduced-motion preferences. The header install action is icon-only, with an accessible label and tooltip.
Quality note: WebP quality 92 is lossy for converted JPG/PNG, and images larger than a 2400px long edge are downscaled. The optimized copy is not pixel-identical to the original. Bundled seed sources are retained, while uploaded originals are not separately stored.

The bundled archive images were restored from their original source files into -hq.webp storage paths. Existing item records and collection marks are preserved. For source WebP images within the size limit, stored files are byte-identical to the source.

## Upload storage limit

The public upload disk has a shared cap of 1,000,000,000 bytes (1 GB). Images, audio and archived-item files all count. Image and audio writes share a database-backed lock, so quota checking and writing are serialized across requests. A write that would exceed the cap is rejected before creating a file.

The owner sees usage in the dashboard. The rejection message is:

storage web anda habis, silahkan hapus gambar yang tidak dipakai atau hubungi wa 081215750925

Replacing a picture can require temporary room for both files until the database update commits and the old file is cleaned. Permanent deletion frees space. Source code, vendor packages, logs and bundled seed assets are separate from the upload quota.

## Owner workspace

The owner studio has separate routes for Dashboard, image management, music, members, and eras. The responsive sidebar becomes a compact navigation grid on mobile. Dashboard charts show actual signups per calendar month for the last six months, active items per member, and upload storage usage. Monthly registration data is also available as an accessible text list. There are no analytics cookies or external chart services.

The image manager separates active and archived items, supports title search, and prompts with the selected item's title before archiving or permanently deleting it. Cancel closes the dialog without submitting. The member list is owner-only, searchable and paginated; it displays registration and email verification information without exposing credentials. Saving an image returns to the image manager.

## Multi-item upload drafts

New drafts autosave to IndexedDB on the owner's browser, including the original File/Blob objects. Text changes inside the detail popup, image selections, row additions and row deletions save without a button. Browser-local data is scoped by the signed-in owner ID. The editor restores the last active draft, and the draft page lists records from this device. Drafts do not sync between devices; clearing site data, private browsing or browser eviction can remove them. Failed/quota-blocked writes show an error rather than claiming success. Concurrent tabs use optimistic IndexedDB revisions to prevent silent overwrites.

The add-item route remains a compact table with clickable small previews, per-row detail popups and a floating Publish action, limited to 50 rows. Images and draft metadata are not sent to hosting until Publish. Uploading then uses sequential requests to respect the host request limit, the existing WebP pipeline, and the shared 1 GB upload cap. A failed publish keeps the local files and attempts to remove temporary server uploads. Interrupted uploads are replaced safely on retry; abandoned upload stages older than a day are also cleaned when the same owner next starts a publish. Server publication validates all rows and creates Items in one transaction. Receipts prevent duplicated retries; content revision checks protect new local changes after an ambiguous earlier success.

Existing server drafts remain available in a separate legacy section. A confirmed transfer downloads every image, commits the browser-local copy, then deletes the legacy server draft and unused hosting files. Failed copying leaves the server draft intact. Legacy single-row deletion sends POST with _method=DELETE, since PHP does not parse a native multipart DELETE body; this preserves the required version field.

Deploy with php artisan migrate --force before rebuilding caches. Existing catalogue items, collection marks and legacy drafts are preserved.
