# Spices store

Laravel 13 and PHP 8.5 store. The customer site is being redesigned step by step.

**Read `docs/storefront-redesign/HANDOFF.md` before doing storefront work, and update it after each step.**

- Run PHP through Herd: `herd php artisan ...`, `herd composer ...`. Plain `php` is the wrong version.
- Preview: http://spices-ecom.test
- The local database is MySQL in Docker: `docker compose up -d`. Never run `docker compose down -v`, which deletes the data.
- Never copy files from the paid Nest template. Write original code and match the reference by measuring it.
- Commit finished work without asking. Ask before pushing or merging.
- New storefront styles go in `public/assets/css/storefront.css`, using `sf-` class names.
