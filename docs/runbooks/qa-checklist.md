# Deskora QA Checklist (Wave 5)

## Functional Gate
1. Login with admin account.
2. Create user from admin endpoint/UI flow.
3. Create ticket as user.
4. Transition ticket `new -> triaged` as admin.
5. Approve level 1 as approver and level 2 as approver.
6. Resolve ticket as assigned technician.
7. Close ticket as requester.
8. Open SLA dashboard and breach list pages.
9. Create asset, assign to user/ticket, unassign, update status.
10. Request export and verify job appears in history.

## Access Control Gate
1. `user` cannot access `/approvals/pending`.
2. `user` cannot access `/sla/dashboard`.
3. `user` cannot access `/assets`.
4. `user` cannot access `/reports/exports/request`.
5. `technician` can access approvals/SLA/assets/report pages.

## Automated Commands
1. `php artisan test`
2. `php artisan test tests/Feature/Frontend/PageAccessSmokeTest.php`
3. `php artisan test tests/Feature/Regression/RoleJourneyRegressionTest.php`
4. `npm run build`
5. `php artisan queue:work --once`
6. `php artisan test --coverage --min=80`

## Expected Outcome
- All commands exit 0.
- No authorization regression.
- No build/type errors.
- Coverage stays >= 80%.

## Frontend UI Gate
1. Verify `light`, `dark`, and `system` mode on login, dashboard, tickets, approvals, SLA, assets, and reporting.
2. Verify sidebar state for `admin`, `technician`, and `user`.
3. Verify empty states and primary CTA visibility on all list pages.
4. Verify keyboard access for drawer, user menu, and theme toggle.
