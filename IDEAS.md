# Detailed Implementation Plan for QR Attendance Server Improvements

This document outlines the pending technical plan for improving the QR attendance server. Stack assumptions: Laravel 12, PostgreSQL/PostGIS, PestPHP, Docker.

## Phase 1: Critical Fixes ✅ COMPLETED

**Completed:** tenant isolation, geofencing validation, differentiated rate limiting with logging.

## Next Candidates

- Add unit tests for action classes under `app/Services/Attendances/` and `app/Services/Locations/`.
- Keep running `./vendor/bin/phpstan analyse --memory-limit=512M` in CI.

## General Notes

- Run `php artisan migrate` after migrations.
- Run `php artisan test` after each feature batch.
- Update README and Scramble docs when endpoints/contracts change.
