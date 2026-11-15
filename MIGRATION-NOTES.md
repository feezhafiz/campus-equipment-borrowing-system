# Migration notes

15 November 2026

A fresh cached Laravel 13 skeleton was used. Composer/Packagist network requests failed, so matching third-party vendor dependencies and their composer.lock were copied from an existing local Laravel 13 installation. No application code or private configuration from that installation was copied. Composer autoload files were rebuilt for this project and composer.json validation passed.

The generated package/service manifests were pre-created from matching dependency metadata because sandbox PHP permission probes reported the cache directory as unwritable despite successful file writes. Vendor sources were not patched. The regular Composer workflow remains documented for installations outside this automation sandbox.

The legacy PHP application and database remain separate. Existing users and borrowing records were copied once into campus_equipment_laravel. Temporary HTTP test records were cleaned up. Fresh installations use migrations and demo seeders; the source archive excludes runtime data, .env, vendor and generated caches.
