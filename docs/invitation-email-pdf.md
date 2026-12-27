# School invitation PDF attachment

The school invitation attaches a PDF rendered from the personalised email content, omitting the email-only unsubscribe footer. The JPN Pahang PDF is no longer attached. The invitation's graphics are embedded as base64 PNG or JPEG data.

The server must have PHP 8.1 or newer with DOM, mbstring and GD enabled. After updating the repository and before running the invitation cron, install the locked PHP dependencies from the repository directory:

```bash
composer install --no-dev --no-interaction --prefer-dist
php tests/invitation_pdf_test.php
```

Run the command with the same PHP configuration as the cron job. If the PDF library or GD is unavailable, invitation sending stops with an error; it does not send an email with a missing or outdated attachment. The browser preview does not require the PDF library.

Automatic invitations select schools in any state, including Pahang, only when there are no rows in `students` for the school. All student statuses and registration years count. JPN, suppression, unsubscribe, download, valid-email and resend rules still apply. Real manual invitations also require zero students; test emails may use a specified school with students. A registration is checked again before building a real invitation.

Automatic invitations can run at any time, including weekends. Cron controls the frequency; every run sends at most one invitation. At a five-minute interval the theoretical maximum is 288 per day, subject to eligible recipients, service capacity and successful delivery attempts.

Some email clients block base64 images in HTML messages. The attached PDF contains the invitation's images and can still be viewed independently.
