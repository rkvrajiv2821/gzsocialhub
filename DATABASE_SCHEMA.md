# Database schema

Defined in `database/migrations/`. All timestamps are stored in UTC.

| Table | Key columns | Notes |
|---|---|---|
| `users` | email, password | The single administrator |
| `brands` | name, slug, logo_path, primary_color, secondary_color, description, default_hashtags, is_active | |
| `brand_guidelines` | brand_id (unique), typography, guidelines | |
| `social_accounts` | brand_id, platform, account_name, platform_account_id, access_token, refresh_token, token_expires_at, granted_scopes, connection_status, meta, last_checked_at | Tokens encrypted. `meta` holds the Pinterest board. Unique (brand, platform, platform id) |
| `posts` | brand_id, user_id, title, common_caption, hashtags, destination_url, status, content_version, submitted_at | |
| `media_assets` | brand_id, post_id, path, jpeg_path, mime_type, size, width, height | Private disk. `jpeg_path` is what platforms receive |
| `post_targets` | post_id, social_account_id, media_asset_id, platform_caption, status, scheduled_at, claimed_at, published_at, platform_post_id, platform_container_id, idempotency_key, attempts, last_error | Unique (post, account) |
| `post_target_media` | post_target_id, media_asset_id, position | Reserved for carousels; not used yet |
| `post_approvals` | post_id, user_id, content_version, decision, comments, decided_at | One row per decision |
| `publishing_logs` | post_target_id, attempt_number, status, response_code, request_summary, response_summary | Never contains tokens |
| `audit_logs` | user_id, action, subject, details, ip_address | |

## Statuses

- **Post:** draft, pending_approval, approved, rejected, scheduled, publishing, published, failed, cancelled
- **Destination:** pending, scheduled, publishing, published, failed, needs_reconciliation, cancelled

`idempotency_key` identifies a destination inside this application. The platforms used here are not sent it; duplicate protection comes from row locks, status checks and manual reconciliation.
