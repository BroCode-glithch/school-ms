Title: Result Engine: caching, DTOs, snapshots & invalidation (Phase 1)

PR Type: Draft
Target: main

Summary:

-   Adds a ResultCacheService (versioned cache keys) and model-level invalidation hooks.
-   Implements DTO (API Resource) normalization for student and class results.
-   Adds unit and feature tests to verify cache behavior, cache invalidation, and normalized DTO shapes.
-   Adds a basic React-based UI preview showing student and class result pages (client-side routing preview).

Checklist (PR commit includes):

-   [x] School-level cache invalidation test
-   [x] Student and class-level cache invalidation tests
-   [x] `ResultCacheService` unit tests (increment/get)
-   [x] DTO normalization + API Resource tests
-   [x] Simple React components and client-side preview pages
-   [ ] Result snapshot table + logic (Phase 2)
-   [ ] DTO pagination / summary DTOs (Phase 2)
-   [ ] Final docs & cleanup

How to apply the patch locally (recommended):

1. Ensure you are up-to-date with `main`:
    - git checkout main
    - git pull origin main
2. Create a new branch and apply the patch:
    - git checkout -b feature/result-engine-caching-phase1
    - git am < patches/result-engine-caching-phase1.patch
3. Run tests and lint:
    - composer install (if needed)
    - npm ci
    - npm run dev (or build)
    - php artisan test
4. Push and open a Draft PR to `main`:
    - git push -u origin feature/result-engine-caching-phase1
    - Open the Draft PR on GitHub, using the PR title and checklist above.

Notes:

-   I couldn't push directly (permission error) so I generated `patches/result-engine-caching-phase1.patch` containing the latest commit.
-   Tests are green locally; see `php artisan test` results.
-   If you'd like, I can generate a PR description in GitHub once you push the branch and add reviewers.

If you want, I can also:

-   Add DTO snapshots or snapshots table before converting to `Ready for review`.
-   Replace hash routing with React Router and wire auth and style (next step).
