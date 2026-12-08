# GLYMZO Social Hub --- Project Handoff & Development Guide

**Version:** 1.0\
**Status:** Ready for Phase 1\
**Production URL:** `https://social.itsglymzo.com`\
**Hosting:** MilesWeb Shared Hosting\
**Timezone:** Asia/Kolkata

------------------------------------------------------------------------

## 1. Project overview

GLYMZO Social Hub is a private social media management dashboard for
managing three brands and their social media publishing workflows from
one place.

The administrator prepares posters using external design tools (such as
Canva or Photoshop), uploads finished media, writes captions, selects
social destinations, reviews previews, approves the content, and then
publishes immediately or schedules it.

### Main goals

-   Manage three independent brands.
-   Manage their Instagram, Facebook, Threads and Pinterest accounts.
-   Upload ready-made posters and images.
-   Write common captions and customize them per platform.
-   Require administrator approval before every publishing action.
-   Support immediate publishing and scheduled publishing.
-   Keep publishing history, errors and retry information.
-   Avoid paid AI, social scheduling and automation subscriptions.

### Non-goals for the MVP

-   AI poster generation.
-   AI caption generation.
-   Automated trend/news discovery.
-   Paid analytics services.
-   Comment management.
-   Team accounts and roles.
-   Video editing.
-   Bulk campaign automation.

------------------------------------------------------------------------

## 2. Confirmed product decisions

  -----------------------------------------------------------------------
  Item                                Decision
  ----------------------------------- -----------------------------------
  Product                             GLYMZO Social Hub

  Domain                              `social.itsglymzo.com`

  Hosting                             MilesWeb Shared Hosting

  Users                               Single administrator

  Backend                             Laravel / PHP

  Frontend                            Blade + Livewire

  Styling                             Tailwind CSS

  Interactions                        Alpine.js where useful

  Database                            MySQL / MariaDB

  Authentication                      Laravel session authentication

  AI                                  Not required

  Publishing                          Publish immediately + schedule

  Approval                            Mandatory before publishing

  Timezone                            Asia/Kolkata

  Cost target                         ₹0 additional recurring
                                      software/API subscription where
                                      feasible
  -----------------------------------------------------------------------

**Cost clarification:** The application stack can use free/open-source
tools. Official social platform APIs do not normally require a paid
social scheduling subscription, but platform app approval, account
eligibility, permissions, rate limits and policy restrictions still
apply. Do not promise that every platform/account will be approved or
that all API access is unlimited.

------------------------------------------------------------------------

## 3. Brand workspaces

### Brand 1 --- Ai_with_RK

**Content** - AI news and updates - Latest technology developments - AI
tools and tutorials - Practical AI use cases - Future of AI -
Educational technology content

**Visual direction:** Technology-focused, editorial and futuristic. Keep
its identity distinct from GLYMZO.

### Brand 2 --- ItsGlymzo

**Content** - UI/UX design - Website design - Branding and graphic
design - Motivation and creative thinking - Business and startup
insights - GLYMZO services and portfolio

**Visual direction** - Black, white and warm grey - Orange: `#FF5A1F` -
Premium minimal style - Suggested typography: Inter and Instrument Serif

### Brand 3 --- R.Kandhappan Constructions & DBell Interiors

**Content** - Construction progress - Completed projects - Interior
design - Architecture and home planning - Building materials awareness -
Vastu and construction education - Customer testimonials

**Visual direction:** Premium architectural, elegant and professional.
Keep this identity distinct from GLYMZO and Ai_with_RK.

Each brand must have independent: - Logo - Brand description - Colour
palette - Typography guidance - Brand guidelines - Default hashtags -
Connected social accounts - Content history

------------------------------------------------------------------------

## 4. Supported platforms

1.  Instagram
2.  Facebook
3.  Threads
4.  Pinterest

The planned maximum is 12 destinations (3 brands × 4 platforms). Actual
connections depend on the accounts the administrator owns and the
permissions granted by each platform.

Build a separate publishing adapter for each platform. Do not assume the
same API, media requirements or permissions apply to all platforms.

### Official developer resources

-   Instagram API:
    https://developers.facebook.com/docs/instagram-platform/
-   Facebook Graph API: https://developers.facebook.com/docs/graph-api/
-   Threads API: https://developers.facebook.com/docs/threads/
-   Pinterest API: https://developers.pinterest.com/docs/

Verify current API versions, permissions, account eligibility and
app-review requirements before implementing each integration.

------------------------------------------------------------------------

## 5. Core modules

### 5.1 Dashboard

Display real database values for: - Total posts - Draft posts - Pending
approvals - Scheduled posts - Published posts - Failed posts -
Connected/disconnected accounts - Recent publishing activity - Upcoming
scheduled posts

Filters: - All brands - Individual brand - Date range - Publishing
status

Do not show fake activity or fabricated publishing success.

### 5.2 Brand Manager

Administrator can: - View and edit the three brands - Upload brand
logos - Edit descriptions - Set primary and secondary colours - Set
typography guidance - Edit default hashtags - Add brand guidelines -
Activate or deactivate a brand

### 5.3 Social Account Manager

Display: - Brand - Platform - Account name - Platform account ID -
Connection status - Token expiry where available - Last checked time

Actions: - Connect using official OAuth - Reconnect - Disconnect - Check
connection

Never expose access tokens in browser HTML or JavaScript.

### 5.4 Content Studio

Workflow: 1. Select brand. 2. Upload poster/image. 3. Enter post title.
4. Enter common caption. 5. Add hashtags and optional destination URL.
6. Select one or more connected social accounts. 7. Customize caption
for each destination. 8. Preview each destination. 9. Save as draft or
submit for approval.

Initial image formats: JPG, JPEG, PNG and WebP. Validate MIME type, file
size, dimensions and platform-specific requirements.

### 5.5 Approval Manager

Approval is mandatory.

Suggested states: - Draft - Pending Approval - Approved - Rejected -
Scheduled - Publishing - Published - Failed - Cancelled

Approval records must store the exact `content_version` approved.

**Critical rule:** Editing an approved post increments its content
version and invalidates its previous approval. A new approval is
required.

### 5.6 Calendar

Views: - Month - Week - Day - List

Show brand, title, destination platform, scheduled time and status.

Rescheduling must not bypass approval.

### 5.7 Publishing History

Show: - Post title - Brand - Platform/account - Scheduled time - Actual
publishing time - Status - API response summary - Error details -
Retry/reconciliation action

Do not blindly retry an API request that may have succeeded before a
timeout. Check platform status where supported, or flag for manual
reconciliation.

------------------------------------------------------------------------

## 6. Recommended architecture

``` text
Browser
  |
  v
Laravel Application
  |-- Authentication
  |-- Dashboard
  |-- Brand Manager
  |-- Social Account Manager
  |-- Content Studio
  |-- Approval Service
  |-- Calendar
  |-- Publishing Manager
  |
  +---- MySQL / MariaDB
  |
  +---- Local media storage
  |
  +---- Laravel Scheduler (cPanel Cron)
             |
             +---- Instagram API adapter
             +---- Facebook API adapter
             +---- Threads API adapter
             +---- Pinterest API adapter
```

Use a Laravel modular monolith. This is simpler to deploy and maintain
on shared hosting than separate services.

### Suggested technologies

  Requirement                Technology
  -------------------------- -----------------------------------
  Backend                    Laravel
  Frontend                   Blade
  Reactive UI                Livewire
  CSS                        Tailwind CSS
  Lightweight interactions   Alpine.js
  Database                   MySQL / MariaDB
  Authentication             Laravel session auth
  Image validation           Laravel validation + PHP GD
  Scheduling                 Laravel Scheduler + cPanel Cron
  Version control            Git
  Editor                     Visual Studio Code
  Local development          PHP, Composer, Node/npm as needed

Use a Laravel release compatible with the PHP version available on
MilesWeb. Check the hosting plan before choosing the framework version.

No always-running queue worker should be required for the first
shared-hosting deployment. Use database-backed scheduling/polling and
cPanel Cron. Design publishing code so it can later move to a VPS queue
worker without rewriting the business logic.

------------------------------------------------------------------------

## 7. Database design

Recommended core tables:

  -----------------------------------------------------------------------
  Table                               Purpose
  ----------------------------------- -----------------------------------
  `users`                             Administrator login

  `brands`                            Three brand records

  `brand_guidelines`                  Colours, fonts and brand rules

  `social_accounts`                   Connected platform accounts and
                                      encrypted credentials

  `media_assets`                      Uploaded media metadata and storage
                                      paths

  `posts`                             Main content record and common
                                      caption

  `post_targets`                      One row per platform/account
                                      destination

  `post_approvals`                    Approval/rejection history by
                                      content version

  `publishing_logs`                   API attempts, outcomes and errors

  `audit_logs`                        Important administrator actions
  -----------------------------------------------------------------------

### Relationships

-   A brand has many social accounts.
-   A brand has many posts.
-   A post belongs to one brand.
-   A post has many media assets.
-   A post has many post targets.
-   A post target belongs to one social account.
-   A post has many approval records.
-   A post target has many publishing logs.

### Important schema fields

**brands** - `id` - `name` - `slug` - `logo_path` - `primary_color` -
`secondary_color` - `description` - `default_hashtags` - `is_active`

**social_accounts** - `id` - `brand_id` - `platform` - `account_name` -
`platform_account_id` - `access_token` (encrypted) - `refresh_token`
(encrypted where supported) - `token_expires_at` - `granted_scopes` -
`connection_status` - `last_checked_at`

**posts** - `id` - `brand_id` - `user_id` - `title` - `common_caption` -
`status` - `content_version` - `submitted_at`

**post_targets** - `id` - `post_id` - `social_account_id` -
`media_asset_id` - `platform_caption` - `status` - `scheduled_at` -
`published_at` - `platform_post_id` - `idempotency_key` - `last_error`

**post_approvals** - `id` - `post_id` - `user_id` - `content_version` -
`decision` - `comments` - `decided_at`

**publishing_logs** - `id` - `post_target_id` - `attempt_number` -
`status` - `response_code` - `request_summary` - `response_summary`

Use foreign keys, indexes, transactions and uniqueness constraints.
Prevent duplicate targets for the same post and account.

For multi-image posts/carousels, add a `post_target_media` pivot table
rather than trying to store multiple media paths in one column.

------------------------------------------------------------------------

## 8. Publishing and approval safety

All publishing must go through one central publishing service.

Before every API request: 1. Load post and target. 2. Verify post and
target are eligible. 3. Check approval exists for the current content
version. 4. Verify approval decision is `approved`. 5. Confirm the
target has not already published. 6. Verify social account connection
and permissions. 7. Validate platform-specific media and content. 8.
Make the API request. 9. Record the actual response. 10. Update status
only after a genuine successful API response.

Immediate publishing and scheduled publishing must use the same checks.

Use database transactions/locks or an equivalent concurrency-safe
mechanism to prevent two scheduler runs from publishing the same target.

If a request times out after it may have succeeded, do not blindly
resend it. Reconcile the result first.

------------------------------------------------------------------------

## 9. Scheduling and timezone

-   Display times in `Asia/Kolkata`.
-   Store timestamps consistently in UTC.
-   Configure Laravel timezone appropriately and convert explicitly at
    input/output boundaries.
-   Run Laravel Scheduler through cPanel Cron every minute.
-   The scheduler checks for approved targets that are due.
-   Shared hosting may introduce small delays; do not promise
    second-level timing precision.

------------------------------------------------------------------------

## 10. Media handling

-   Validate MIME type and actual file contents, not only filename
    extensions.
-   Generate random storage filenames.
-   Keep original uploads private where practical.
-   Generate secure HTTPS media URLs when platforms need to fetch media.
-   Do not expose the entire private storage directory.
-   Check maximum upload size and PHP limits.
-   Check whether the platform can fetch the media URL before attempting
    publication.
-   Use PHP GD or ImageMagick only if available on the hosting plan.

------------------------------------------------------------------------

## 11. Security requirements

-   HTTPS only.
-   Secure password hashing.
-   Login rate limiting.
-   CSRF protection.
-   Server-side authorization.
-   Encrypted OAuth tokens.
-   OAuth state validation.
-   Secrets in environment variables.
-   No secrets in frontend code or Git.
-   Strict upload validation.
-   Audit important administrator actions.
-   Validate approval immediately before publishing.
-   Avoid logging full access tokens or sensitive headers.
-   Keep dependencies updated.

------------------------------------------------------------------------

## 12. Suggested project folder structure

``` text
app/
  Models/
  Services/
    BrandService.php
    MediaService.php
    PostService.php
    ApprovalService.php
    Publishing/
      PublishingManager.php
      PublishingResult.php
      Platforms/
        InstagramPublisher.php
        FacebookPublisher.php
        ThreadsPublisher.php
        PinterestPublisher.php
  Jobs/
    PublishPostTarget.php
  Http/
    Controllers/
    Requests/
    Middleware/

resources/
  views/
    layouts/
    dashboard/
    brands/
    accounts/
    content/
    approvals/
    calendar/
    history/

routes/
  web.php
  console.php

database/
  migrations/
  seeders/

config/
  social.php

storage/
  app/
    private/
    public/
```

Each platform publisher should implement a shared contract, such as:

``` php
interface SocialPublisher
{
    public function validateConnection(SocialAccount $account): bool;

    public function validateTarget(PostTarget $target): array;

    public function publish(PostTarget $target): PublishingResult;
}
```

Keep API-specific code out of controllers.

------------------------------------------------------------------------

## 13. Development roadmap

  Phase   Scope
  ------- ---------------------------------------------------------------
  1       Laravel setup, admin login, database, three brands, dashboard
  2       Brand Manager and social account screens
  3       Media upload and Content Studio
  4       Approval workflow and content versioning
  5       Calendar, immediate publishing flow and scheduler
  6       Facebook and Instagram integrations
  7       Threads and Pinterest integrations
  8       Security tests, end-to-end tests and deployment

Build and test one phase at a time. Do not start platform publishing
until the approval workflow is secure and tested.

------------------------------------------------------------------------

## 14. Phase 1 implementation brief

Start Phase 1 only.

### Phase 1 tasks

1.  Inspect local PHP, Composer, Node/npm and project directory.
2.  Create a Laravel project compatible with MilesWeb PHP.
3.  Configure local MySQL database.
4.  Implement secure single-admin login.
5.  Disable public registration.
6.  Create migrations for all planned core tables.
7.  Seed the three initial brands.
8.  Build responsive dashboard layout.
9.  Show real database counts and honest empty states.
10. Build Brand Manager CRUD.
11. Allow secure brand logo uploads.
12. Build social account management screens, but do not fake OAuth
    connections.
13. Add automated tests.
14. Write `README.md`, `DEVELOPMENT_PLAN.md`, `DATABASE_SCHEMA.md` and
    `DEPLOYMENT.md`.

### Phase 1 acceptance criteria

-   App runs locally.
-   Admin can log in and log out.
-   Public registration is unavailable.
-   Three brands exist in the database.
-   Dashboard shows real database values.
-   Brand CRUD works.
-   Brand logo upload works securely.
-   Social account screens work.
-   No account is falsely marked connected.
-   Responsive layout works.
-   Migrations and tests pass.

Do not proceed to Phase 2 until Phase 1 is complete.

------------------------------------------------------------------------

## 15. Claude Code starting prompt

Paste the following into Claude Code from the project directory:

> You are a senior Laravel full-stack engineer and software architect.
> Build GLYMZO Social Hub according to this project specification. First
> inspect the current environment, project directory, PHP version,
> Composer and installed dependencies. Do not assume the project is
> empty. Check compatibility with the MilesWeb shared-hosting target.
> Start with Phase 1 only: Laravel setup, single-admin authentication,
> database migrations, three brand seeders, responsive dashboard, Brand
> Manager and social account management screens. Use Blade, Livewire and
> Tailwind CSS. Do not implement publishing APIs yet. Do not create fake
> connected accounts or fake publishing activity. Use clean
> architecture, Form Requests, policies, Eloquent relationships,
> database transactions and automated tests. Maintain the project
> documentation. Run tests and report completed work, issues and next
> steps before proceeding to Phase 2.

------------------------------------------------------------------------

## 16. MilesWeb pre-deployment checklist

Before deploying, verify in cPanel or with MilesWeb support:

-   PHP version supported by the selected Laravel release.
-   Required PHP extensions.
-   MySQL/MariaDB database availability.
-   Cron Jobs access.
-   Outbound HTTPS requests allowed.
-   Storage and upload limits.
-   Subdomain document-root configuration.
-   HTTPS/SSL availability.
-   Ability to keep application code and private storage outside the
    public web root, or an equivalent secure deployment arrangement.

Do not assume all shared-hosting plans support every Laravel feature.
Confirm outbound API access and cron execution before depending on them.

------------------------------------------------------------------------

## 17. First milestone

The first milestone is a working local application with:

-   Admin login
-   Premium dashboard
-   Three brand workspaces
-   Brand management
-   Database setup
-   Social account management screens

After this milestone, build the upload, content and approval workflow.
Integrate one official platform API at a time only after the core
workflow is tested.
