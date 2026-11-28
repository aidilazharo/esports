# Register first, pay later

Initial annual Stripe payment is available only when the student's school has at least 30 registered student rows. Pending and non-active registered students count, independent of registration year. The count is checked against current MySQL both for display and before creating checkout; not from a JSON snapshot. Existing paid/coupon membership renewals are exempt (prior payment or membership expiry record); valid coupons still redeem immediately. No payment is collected at registration. Pending activation and verification workflows remain unchanged. Equipment entitlement is separate and still uses eligible active students in the same registration year.

The student registration form, payment status screen, parent linked-child membership link, and HTML/text school invitation are updated. The invitation promotes educational and school benefits, contains no promise of immediate equipment delivery, clarifies the Pahang-only approval, and preserves existing recipient and suppression rules. No email has been sent or payment initiated by this change.

Test 0, 29, 30, 31 registered students; renewals; coupon redemption; direct POST to the payment route; existing verified guardian return path; parent scope. Production database, email delivery and Stripe sandbox verification are still required.

The school invitation was subsequently revised to promote educational participation rather than the deferred-payment slogan. Both email formats include programme information, standard membership fee details, and website/WhatsApp links; the HTML version retains the existing QR codes. The 30-registration checkout policy is unchanged.
