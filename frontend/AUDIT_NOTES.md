npm audit note (frontend), recorded at initial setup:
react-router-dom is pinned via ^7.18.2. `npm audit` will show 2 "high" findings
against this version — both are React Router's RSC (React Server Components) mode
CSRF/redirect handling. This project never uses RSC or any server-side rendering
(Vite + fully client-rendered SPA, per 06_API_STANDARDS.md's REST API + SPA
architecture) — that attack surface isn't reachable here. An older version avoids
these two but reintroduces a larger, separate batch of SSR-related CVEs instead.
Re-check `npm audit` when upgrading react-router-dom in the future; if a version
ever clears both ranges, prefer it.

## Dev-dependency note
`npm audit` also flags a `brace-expansion` DoS advisory, nested inside ESLint 9's
own dependency tree (via minimatch → @eslint/config-array). It's a dev-only
tooling dependency — never bundled into the built application — and the only
fix path is a major-version jump to ESLint 10, which was avoided for the same
stability reasoning as the Tailwind v3 decision above. Low real-world risk for
a linting tool that only runs against this repo's own source during development.
