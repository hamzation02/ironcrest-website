# Deploy IRONCREST website from GitHub to Hostinger

Use a PRIVATE repository. Do all steps on a laptop if you can.

## A. Put the files on GitHub
1. Create an account at github.com. Click New repository. Name: `ironcrest-website`. Choose **Private**. Create it.
2. Unzip `ironcrest-website.zip`. Open the folder `ironcrest-website`.
3. Easiest way: on the repository page choose "uploading an existing file", then drag the CONTENTS of the folder (all files and folders, including `.htaccess` and `.gitignore`) into the page. Wait for the upload, then click Commit changes.
   Command-line way (inside the folder):
   `git init && git add . && git commit -m "IRONCREST website" && git branch -M main && git remote add origin https://github.com/YOUR-USERNAME/ironcrest-website.git && git push -u origin main`
4. Check on GitHub that `.htaccess`, `forms/submit.php` and the `assets` folder are listed.

## B. Connect Hostinger (hPanel)
Before you start: SSL is active for the domain, and the mailbox info@ironcrestprojectsltd.com exists.
1. hPanel > Websites > Dashboard for ironcrestprojectsltd.com > Advanced > Git.
2. Click Connect with GitHub, authorise the Hostinger app, and give it access to the `ironcrest-website` repository.
3. Choose the repository and branch `main`. Leave the deploy directory as `public_html`.
4. The target folder must be empty the first time. In File Manager, delete placeholder files in `public_html` (for example `default.php`) first.
5. Click Deploy. Auto-deployment is on, so every later push to `main` updates the site.

## C. Test
Open https://ironcrestprojectsltd.com, click every menu item, send a test quote form with a PDF and photo, and confirm the email arrives. Visit /forms/config.php and /private/ and confirm both are refused.

## D. Updating later
Edit files on GitHub (pencil icon) or push from a laptop. Hostinger redeploys within a minute or two. Use Redeploy in hPanel if needed.

## Notes
- Enquiry records and uploads are saved in a folder named `ironcrest-private` next to `public_html` (or in `private/` if the host does not allow that). They are not in GitHub and are not touched by deployments. Back this folder up regularly.
- `forms/config.php` holds email addresses. Keep the repository private.
