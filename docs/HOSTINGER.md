# Putting MegEstates live on Hostinger

1. In hPanel choose **Websites → Create site → PHP/HTML website** and pick the domain.
2. Under **Advanced → PHP configuration**, choose PHP 8.1 or newer.
3. Open **File Manager → public_html**, delete Hostinger's placeholder `default.php` or `index.php`.
4. Upload `megestates-hostinger.zip`, right-click it, **Extract** into `public_html`, then delete the zip.
   `index.php` and `.htaccess` must sit directly inside `public_html`.
5. Visit `https://yourdomain/admin`. The first visit asks you to create the administrator account.
6. In **Admin → Settings**, add the phone, WhatsApp, lead e-mails and (when ready) the Meta Pixel,
   GA4 and Google Ads IDs.
7. Turn on SSL in hPanel, then uncomment the https lines at the top of `.htaccess`.
8. In Google Search Console, submit `https://yourdomain/sitemap.xml`.

## Ad landing pages

Every property has its own page: `https://yourdomain/properties/<page-address>`.
Copy it from **Admin → Properties**. Add `?agent=<ad link name>` to show a team member and send
them the leads, and your usual `utm_source`, `utm_medium` and `utm_campaign` tags.
Leads land in **Admin → Leads** with the ad source, and are e-mailed to the addresses in Settings.

Track the conversion on the thank-you page (`/thank-you`). With the Pixel and Google Ads IDs set,
the site fires `Lead` (Meta) and the Google Ads conversion there automatically.

## Backups

All content lives in `data/site.sqlite` and the `uploads` folder. Download both from File Manager
regularly, or turn on Hostinger's automatic backups.

## Updating the site later

Upload a new zip and extract it over the old files. `data/` (the database) and your uploaded
photos are not in the zip, so they are kept.

## Forgotten admin password

Another administrator can set a new one under **Team**. If nobody can sign in, run
`php tools/create_admin.php "Name" email 'new-password'` over SSH (the tools folder is not in the zip;
upload it temporarily, then delete it).
