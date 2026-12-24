# CourseScheduler

This historical PHP application builds and shares course schedules. The security
work updates its browser dependencies in source. It does not restore the legacy
backend or deploy the application.

## Browser security and compatibility

Use Node 26.15.1 and npm 11.21.3 on a disposable runner. The browser libraries
are jQuery 3.8.0, Bootstrap 5.3.9 and Fabric 7.4.0, all MIT licensed. The older
Fabric 5.5.2 branch was considered, but current advisories affect it. The patched
7.4.0 browser distribution is verified against its public npm tarball integrity.
Its browser-only inventory is recorded in a standard CycloneDX bill of materials.
Node-only optional Canvas/JSDOM packages are not installed or used by this app.

The old page layout stylesheet stays in place. Bootstrap's own supported Sass
partials supply the updated dialog, dropdown and popover styles. Control data
attributes use the current Bootstrap API. Fabric custom rectangles use standard
ES classes. Explicit left/top origins preserve the old schedule coordinates.
The two former copies of the rectangle implementation now share one source.

Sources checked before these choices:
- [Bootstrap migration](https://getbootstrap.com/docs/5.3/migration/) and
  [supported Sass partials](https://getbootstrap.com/docs/5.3/customize/sass/).
- [Fabric 6 migration](https://fabricjs.com/docs/upgrading/upgrading-to-fabric-60/)
  and [Fabric 7 migration](https://fabricjs.com/docs/upgrading/upgrading-to-fabric-70/).

The tracked lock and generated component stylesheet must be checked after
updates. Run `npm ci --ignore-scripts --no-audit --no-fund`,
`npm run check:vendor`, and `npm run build:controls`; the stylesheet must not drift.
All execution for this sweep occurs on disposable hosted runners. No real
account, credential, schedule, PHP database or live API is used in validation.

## Operational limits

The historical apps.janeullah.com backend hostname is unavailable. Source-only
checks do not establish server readiness, current PHP compatibility, provider
authorization, authenticated workflows or deployment. Legacy PHP code and copied
server libraries still require separate review. Existing source data and history
are preserved. No deployment, DNS change, credential or service operation is
included in this change.

Bootstrap 5.3.9 uses color functions removed in Sass 2. The hosted compile
exposed this incompatibility. Use the current Sass 1.109.0 branch, which has no
matching current advisory in the exact-version GitHub check. Do not patch the
vendor compiler, suppress the build failure or force the incompatible major.
Revisit this pin when Bootstrap supports the newer Sass API.

Client analytics calls and the remote analytics include were removed. One old
download path sent the rendered schedule image to client analytics. The source
fix stops that path; no real schedule was used to test or reproduce it. Existing
server-side integrations remain a separate review surface.

The flow under test is: actual canvas consumer initializes a synthetic course
-> rectangle retains its coordinates and data -> pointer drag and PNG output
work. Both coursepicker.js and share.js run unchanged in hosted sandboxed
Firefox at desktop and mobile viewports. The separate control story exercises
production dialog markup and tour content: collapse -> login dialog -> tab ->
Escape -> popover -> tour next/close. All external requests and WebSockets are
blocked. Screenshots contain synthetic fixtures only. Browser plugin not
available; hosted Playwright preserves the owner-host execution boundary.
This does not test PHP, real course search, account access, storage or deployment.

The rendered checks also found that the Tour button only initialized a tour
whose default is not to start. The caller now uses the plugin's existing
restart API after initialization. Repeated starts reuse the existing tips.
The shared-schedule canvas remains read-only; only the editor permits dragging.

Screenshot review found overlapping weekday headings on the hosted platform.
The canvas now uses an available generic sans-serif font and smaller weekday
headings. A rendered-width check prevents headings from crossing a column.
Dialog, popover and tour screenshots also support control-state review.

The retained Bootstrap 3 layout sets opacity/display on the base fade and
collapse classes. Bootstrap 5's component partials do not reset those values
for its show state. A small state stylesheet now makes open controls visible.
Tests wait for completed collapse transitions and actual dialog/popover opacity,
rather than treating an invisible-but-present element as a rendered success.

Visual review also found that legacy tab links lacked the current nav-link
identity. The links and panels now use Bootstrap's tab roles, selection state
and labels. The check requires exactly one active pane and an invisible old
pane. Dialog close buttons have an accessible name and remain at the right of
the header. Tour screenshots wait until the previous popover is gone and the
tour has finished fading in.
