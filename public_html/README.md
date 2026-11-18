# Laughter Yogi PHP platform

This is a mobile-first PHP frontend redesign with reusable public layouts and student portal templates.

## Before launch

1. Import `database/schema.sql` into MySQL and migrate existing data.
2. Move database credentials and payment keys to environment variables; never commit them.
3. Implement CSRF tokens, prepared statements, password reset tokens, email verification and role middleware.
4. Verify Razorpay/Stripe/PayPal webhooks server-side before creating an enrollment. Do not unlock a course from browser query parameters.
5. Serve protected video through signed URLs or a specialist video provider; client-side UI alone cannot prevent downloads.

## Roles

- Student: enrolled courses, progress, downloads, payments and profile.
- Coach: assigned courses, lessons, batches, questions and resources.
- Admin: all users, courses, payments, announcements, coupons and reports.
