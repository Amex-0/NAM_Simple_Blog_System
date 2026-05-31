# PHP Blog System

Upgraded blog app with roles, drafts, uploads, comments, likes, bookmarks, slugs, search, and analytics.

## Run

1. Import `database/migrations/001_blog_system_upgrade.sql` into `blog_system`.
2. Make sure the app is served from `/Website/SS`.
3. Open `index.php` in the browser.

## Main routes

- `index.php` - public feed
- `post.php` - single post with comments and engagement
- `search.php` - search posts
- `profile.php` - user profile
- `admin/dashboard.php` - admin hub
- `admin/analytics.php` - analytics dashboard
- `api/posts.php` - JSON posts API

## Notes

- Public posts use `slug` when available and fall back to `id`.
- Post views are tracked for analytics.
- Comment, like, and bookmark actions require login.