# Development plan and status

| Phase | Scope | Status |
|---|---|---|
| 1 | Setup, admin login, database, brands, dashboard | Done |
| 2 | Brand Manager, social account screens | Done |
| 3 | Media upload, Content Studio | Done |
| 4 | Approval workflow, content versioning | Done |
| 5 | Calendar, immediate publishing, scheduler | Done |
| 6 | Facebook and Instagram | Code done; **not yet verified against the real APIs** |
| 7 | Threads and Pinterest | Code done; **not yet verified against the real APIs** |
| 8 | Security and end-to-end tests, deployment | Automated tests and deployment guide done; live deployment pending |

## Left to do on the live site

- Create the developer apps and complete platform review (DEPLOYMENT.md §6).
- Publish one real test post per platform and fix anything the real API rejects.
- Confirm cron and outbound HTTPS work on the hosting plan.

## Current limits

- One image per post. No carousels or video.
- Calendar rescheduling is done from the post page (click an entry), not by drag and drop.
- No password reset by email; use `php artisan admin:create`.
- A destination that failed is retried only when you press Retry.
- Meta permission grants can lapse; use **Check** and **Reconnect** if publishing starts failing.

## API versions used

Checked December 2026: Meta Graph API v27.0 (`META_GRAPH_VERSION`), Threads v1.0, Pinterest v5.
