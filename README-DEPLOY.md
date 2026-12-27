# IRONCREST website: deployment guide

Static website (HTML, CSS, JavaScript) plus one PHP form handler. Needs Apache hosting with PHP 7.4 or newer and the `mbstring` and `fileinfo` extensions (standard on cPanel hosts).

## 1. Before uploading
1. Set your domain: `python3 tools/set-domain.py https://www.yourdomain.com` (replaces the placeholder in page tags, sitemap and robots.txt). Or edit those files by hand.
2. Open `forms/config.php` and confirm `to_email` (enquiries are delivered there). If emails go to spam, create a mailbox such as `info@yourdomain` and put it in `from_email`.

## 2. Upload
1. Upload everything in this folder to the hosting `public_html` folder (the site must sit at the domain root).
2. Install the free SSL certificate in the hosting panel. The `.htaccess` file then forces HTTPS.
3. When HTTPS works on every page, remove the `#` before the Strict-Transport-Security line in `.htaccess`.
4. Make sure `private/` is writable by PHP (permissions 750 or 755). Enquiries and uploads are saved there. It is blocked from the web.

## 3. Test after upload (10 minutes)
- Open every page from the menu and footer; check the logo, images and mobile menu on a phone.
- Send a test quote form with a PDF and a photo. Check: the reference appears, the email arrives, a file appears in `private/enquiries/`, and `private/uploads/<reference>/` holds the attachments.
- Visit `/private/` and `/forms/config.php` in a browser: both must be refused.
- Send the form six times quickly: the sixth should be refused (rate limit).
- Submit `sitemap.xml` in Google Search Console.

The PHP handler was written and reviewed but could not be executed where this package was built, so step 3 is required before launch.

## 4. Information to confirm before announcing the site
- Full business address (shown only as "Abuja, Nigeria" until confirmed), CAC number, business hours, map, WhatsApp button.
- That the mailbox info@ironcrestprojectsltd.com exists (create it in the hosting panel). Also that the TikTok handle @zakariabdullahi.s is the company account.
- COREN registration details before promoting engineering services; scope bullets on each service page.
- Licence and source of all photographs, or replace them with company photographs. Photographs are labelled illustrative.
- Privacy notice and terms: legal review. Registration or other duties under the Nigeria Data Protection Act should be checked.

## 5. Backups and later phases
- Back up the whole site weekly, including `private/`. Enquiry records are JSON files and can be imported into the Phase 2 management system.
- Delete old enquiries and uploads when no longer needed.
- Not included in this package: admin dashboard, customer portal, map, WhatsApp integration, analytics. Add them in later phases.

## 6. Editing
Text lives in the HTML files. Colours and spacing are at the top of `assets/css/site.css`. Replace pictures in `assets/img/` with files of the same name (keep a 540 px `-sm` version).
