# GitHub Copilot Instructions

## Project context
- This is a Laravel application using PHP 8.5, Laravel 13, Vue 3, Inertia, and Vite.
- Prefer the existing project conventions and patterns already in the codebase over introducing new abstractions.
- Follow the established Laravel and project coding conventions, especially the rules captured in the repository guidance files.

## Development expectations
- Use Laravel conventions for models, controllers, requests, policies, routes, and validation.
- Prefer named routes and existing helpers over hard-coded URLs.
- Use Inertia for UI flows, and keep Vue components to a single root element.
- Use Pest for tests and keep tests focused on real behavior.
- Run the smallest relevant validation command after changes, such as a filtered Pest test or targeted PHP test coverage.

## Commands
- PHP app work: `php artisan ...`
- Frontend assets: `npm run build`, `npm run dev`, or `composer run dev`
- PHP formatting: `vendor/bin/pint --dirty --format agent`
- Targeted tests: `php artisan test --filter=...` or `vendor/bin/pest --filter=...`

## Code quality
- Write explicit types and clear method names.
- Keep changes minimal and consistent with surrounding code.
- Do not add unnecessary dependencies or new abstraction layers unless the existing structure clearly requires them.
- Favor existing factories and Laravel patterns for test data generation.

## Security and reliability
- Validate user input and authorization boundaries.
- Avoid broad destructive operations or unsafe filesystem changes.
- Respect the existing deployment and release workflow in GitHub Actions.
