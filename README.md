# CSGT UI

Frontend and auth scaffolding for CSGT Laravel projects, forked from `laravel/ui`. It generates the login, registration and password-reset views, the base layout, and the Vite setup around [`@csgt/sidebar`](../sidebar/README.md).

Requires `csgt/utils` (it provides `Menu::menu()` and the catalog/profile Vue views).

## Installation

```bash
composer require csgt/ui
```

## Presets

| Command | Result |
|---|---|
| `php artisan ui sidebar --auth` | **Recommended.** Bootstrap 5.3 sidebar layout, auth views, controllers, routes, Vite config and entry points. |
| `php artisan ui sidebar` | Only the frontend assets (`sass/app.scss`, `sass/_variables.scss`, `app.js`, `bootstrap.js`, `vite.config.js`). |
| `php artisan ui adminlte` | Legacy AdminLTE 4 preset. Use it only for projects that are not migrating yet. |

After running a preset:

```bash
npm install
npm run build   # or: npm run dev
```

### What the `sidebar` preset generates

| File | Purpose |
|---|---|
| `resources/sass/_variables.scss` | Bootstrap variable overrides (body background, font, colors). Edit this file to theme the app. |
| `resources/sass/app.scss` | Compiles Bootstrap with your variables, then inlines the sidebar, DataTables and Toastr CSS after it, in that order. |
| `resources/js/app.js` | Creates the Vue 3 app, installs `@csgt/sidebar` (`<csgt-layout>` and friends) and registers the `csgt/utils` views. |
| `resources/js/bootstrap.js` | Loads jQuery, Toastr, Moment, Axios, Font Awesome (SVG), the full Bootstrap JavaScript and DataTables (Bootstrap 5). |
| `vite.config.js` | Vite with `laravel-vite-plugin` and `@vitejs/plugin-vue`. |
| `app/Http/Controllers/Auth/*`, `RendersAuthComponent` | With `sidebar`: the auth controllers render the Vue auth screens (`<csgt-login>`, `<csgt-register>`, ...) from `@csgt/sidebar` through the shared `component` view, so there are no `auth/*` Blade views. `RendersAuthComponent` adds `csrf`, `errors`, `old` and `status`. Texts are translated in the browser from `lang/<locale>.json` (the layout passes it as `translations`), so all translations live in the Laravel lang files. |
| `resources/views/layouts/app.blade.php` | Thin wrapper around `<csgt-layout>`, fed by `Menu::nodes()` (with `--auth`). |

The preset also updates `package.json`: it adds `@csgt/sidebar` and its dependencies, and removes `admin-lte`, `tailwindcss` and `@tailwindcss/vite`.

The preset requires `@csgt/sidebar` ^5.1.0 (Vue 3 only) and a `csgt/utils` release that provides `Menu::nodes()`. The package ships its files from `src/`, and you import them only through the package's subpath exports: `/plugins`, `/bootstrap.css`, `/sidebar.css`, `/compat`, `/compat.css`, `/vue` and `/layout`. Do not import by file path (for example `@csgt/sidebar/src/index.js`), because the package does not export those paths.

## Upgrading to the Vue layout (`@csgt/sidebar` ^5)

`@csgt/sidebar` 5 replaces the copy-pasted `layouts/app.blade.php` shell with one `<csgt-layout>` Vue component, and the login, register and password screens with Vue components. The menu is rendered by Vue from JSON, so `{!! \Csgt\Utils\Menu::menu() !!}`, `data-csgt-sidebar-menu` and the inline sidebar script are no longer used. Vue 2 is not supported.

Requirements: `@csgt/sidebar` ^5.1.0, `csgt/utils` ^10.1 (provides `Menu::nodes()`), `csgt/menu` ^9.0.2 and `csgt/crud` ^8.0.29 (translations are published to `lang/vendor` instead of `resources/lang/vendor`), and `csgt/cancerbero` ^8.1 for the `MustVerifyEmail` user stub.

1. Update the packages: `composer update csgt/*` and set `@csgt/sidebar` to `^5.1.0` in `package.json`, then `npm install`. Delete `node_modules/.vite` once so the dev server re-optimizes.
2. Commit your work, then run `php artisan ui:auth sidebar --force`. This overwrites `layouts/app.blade.php`, `component.blade.php`, the `Auth/*` controllers, `lang/es.json` and `lang/en.json`, so re-apply your own edits afterwards (for example the `#footer` template and the logo). Then delete `resources/views/auth/` (including `partials/labels.blade.php`): the auth screens are now rendered by the controllers through `component`.
3. Run the sidebar preset again (`php artisan ui sidebar`) or copy its files by hand: `resources/sass/app.scss` and `_variables.scss` replace `resources/css/app.css` (Bootstrap variables are customized in `_variables.scss`), `resources/js/app.js` now uses `app.use(CsgtSidebar)`, and `vite.config.js` points at `resources/sass/app.scss`. Install `sass` and point `@vite` at the `.scss` file.
4. Routes: use `Auth::routes(['verify' => true])` to enable email verification, and make `App\Models\User` implement `MustVerifyEmail`.
5. If `resources/lang` exists only because of the old vendor translations, move `resources/lang/vendor/*` into `lang/vendor/`, move any `resources/lang/*.json` into `lang/` and delete `resources/lang`. Otherwise Laravel keeps reading translations from `resources/lang` and ignores `lang/*.json`.
6. Apps with custom menu HTML can keep it: put it in the `#menu` slot of `<csgt-layout>`.

See the `@csgt/sidebar` [CHANGELOG](https://github.com/csgt/sidebar/blob/main/CHANGELOG.md) for the full list of breaking changes (props, slots, `SidebarSearch` `menu-id` renamed to `controls`).

The sections below describe the previous route (`@csgt/sidebar` 4, server-rendered menu). Use them only for projects that stay on v4.

## Migrating from AdminLTE 4.10 to `@csgt/sidebar`

This applies to projects on `admin-lte` 4.x (Laravel Mix or Vite) with a layout built on `app-wrapper`, `app-sidebar` and `data-lte-toggle`. Commit your work first.

There are two paths. The quick path removes the `admin-lte` dependency and keeps your Blade layout. The full path moves to the Bootstrap offcanvas sidebar layout. You can do the quick path first and the full path later.

### Quick path: keep your layout, drop AdminLTE

The compatibility module supports the `app-wrapper` shell, the `data-lte-toggle="sidebar"` toggle, the nested `data-lte-toggle="treeview"` menu and the role-editor `card-tools` / `btn-tool` controls. The sidebar can be hidden on desktop and opens as a drawer on mobile.

1. Install the package and remove AdminLTE:

   ```bash
   npm install @csgt/sidebar
   npm uninstall admin-lte
   ```

2. In `resources/js/app.js`, replace the AdminLTE import with the compatibility module:

   ```diff
   - import "admin-lte/dist/js/adminlte.min.js";
   + import { AdminLteCompatibility } from "@csgt/sidebar/compat";
   ```

   Then mount it. If Vue renders the layout (for example `app.mount("#app")` wraps your `.app-wrapper`), call it **after** the Vue app has mounted. Vue re-renders the container and would discard the enhanced menu and the toggle's click handler if the compatibility module ran first:

   ```js
   app.mount("#app");

   AdminLteCompatibility.mount();
   ```

   If Vue does not render the layout, call it once at the end of the entry file.

3. In your Sass entry (`resources/sass/app.scss`), replace the AdminLTE import with the compatibility stylesheet:

   ```diff
   - @import "~admin-lte/src/scss/adminlte";
   + @import "@csgt/sidebar/compat.css";
   ```

   Import the stylesheet here and not from `app.js`. With `npm run dev`, Vite injects CSS through JavaScript, and a stylesheet imported from `app.js` only arrives after the whole module graph has loaded. Until then the page renders without the desktop layout, which looks like the mobile version, and then jumps. The Sass entry loads first, so the layout is styled from the start. Production builds are not affected.

   `compat.css` already includes the sidebar styles. If your layout has no Bootstrap stylesheet, also import `@csgt/sidebar/bootstrap.css`. If your entry already imports Bootstrap JavaScript, the compatibility module shares it.

4. Remove the AdminLTE script from every Blade layout and from `vite.config.js`. The package is uninstalled, so the file no longer exists:

   ```diff
   - @vite(['resources/sass/app.scss', 'resources/js/app.js', 'node_modules/admin-lte/dist/js/adminlte.min.js?commonjs-entry'])
   + @vite(['resources/sass/app.scss', 'resources/js/app.js'])
   ```

   ```diff
   // vite.config.js, laravel({ input: [...] })
   - "node_modules/admin-lte/dist/js/adminlte.min.js",
   ```

   Find every leftover with `grep -rn "adminlte" resources vite.config.js`.

5. Optionally, upgrade to `csgt/menu` ^9.0.1 to render the final sidebar markup on the server and avoid the first-paint jump (see "Server-rendered sidebar markup" in the full path); note that ^9.0 no longer renders AdminLTE markup, so do this only once you have finished the migration, and add `data-csgt-sidebar-menu` to the `<ul>` (the accordion parent). Keep the rest of your Blade layout, with one rule: `Menu::menu()` must render directly inside the `<ul data-lte-toggle="treeview">`. The adapter only enhances the `<ul>`'s direct children, so remove any wrapper element around it (for example `<div class="menu-class">`). Wrappers also break CSS that targets `p`: the adapter turns menu labels from `<p>` into `<span>`, so update such selectors to `.nav-link > span`.

6. Delete any inline script that opens the active branch by hand, for example one that finds `.nav-link.active` and adds `active` or `menu-open` to its `has-treeview` ancestors:

   ```diff
   - var a = document.querySelector(".nav-link.active");
   - while (a) {
   -     if (a.className == "nav-item has-treeview") {
   -         a.getElementsByTagName("a")[0].classList.add("active");
   -         a.classList.add("menu-open");
   -     }
   -     a = a.parentNode;
   - }
   ```

   The adapter now opens every branch that contains `a.active` or `a[aria-current="page"]`, and it removes the `has-treeview` and `menu-open` classes, so this script no longer matches anything. Keep marking the current link with `.active` in your menu markup.

7. If your Sass hides dropdown carets (for example `.dropdown-toggle::after { display: none !important; }`), the branch arrows disappear too, because the adapter draws them with that pseudo-element. Scope the rule so the sidebar is excluded, or re-enable it there:

   ```scss
   .csgt-sidebar .dropdown-toggle::after {
       display: inline-block !important;
   }
   ```

8. Build and check the sidebar toggle, nested menus, the active link opening its ancestors, and the mobile drawer.

If only your role editor still uses `card-tools` / `btn-tool`, import `@csgt/sidebar/compat.css` instead of `sidebar.css`. It styles those controls without initializing the legacy layout.

### Full path: move to the sidebar layout

Use this to get the Bootstrap 5.3 offcanvas sidebar, menu search and a plain Bootstrap layout.

#### 1. Dependencies

```bash
npm install @csgt/sidebar
npm uninstall admin-lte
```

Also make sure you have Bootstrap 5.3 and the Bootstrap 5 builds of DataTables (`datatables.net-bs5`, `datatables.net-responsive-bs5`). Replace any `-bs4` packages. `@csgt/sidebar` 4 works with Vue 2.6+ and Vue 3 (Vue is only used by the optional menu search). `@csgt/sidebar` 5 requires Vue 3.

The easiest way to get a consistent set of versions is to run `php artisan ui sidebar` on a clean branch and copy the `package.json` changes.

#### 2. Build tooling

The preset targets Vite. If you are still on Laravel Mix, replace `webpack.mix.js` with the generated `vite.config.js`, change `mix()` to `@vite()` in your layouts, and use `resources/sass/app.scss` as the stylesheet entry. If you stay on Mix, the imports below still apply; only the entry file names differ.

#### 3. Stylesheet

Replace the Bootstrap and AdminLTE imports with:

```css
@import "@csgt/sidebar/bootstrap.css";
@import "@csgt/sidebar/sidebar.css";
@import "datatables.net-bs5/css/dataTables.bootstrap5.css";
@import "datatables.net-responsive-bs5/css/responsive.bootstrap5.css";
@import "toastr/build/toastr.min.css";
```

If you customize Bootstrap with Sass variables, keep your Sass build and import `bootstrap/scss/bootstrap` there instead of `@csgt/sidebar/bootstrap.css`. Still import `@csgt/sidebar/sidebar.css`. Delete any `admin-lte` import and any CSS that targets `.app-sidebar`, `.sidebar-wrapper` or `.sidebar-brand`.

#### 4. JavaScript

In `resources/js/bootstrap.js`, remove the AdminLTE import and load the full Bootstrap JavaScript (Collapse and Offcanvas included):

```diff
- import "admin-lte/dist/js/adminlte.min.js";
+ import "bootstrap";
```

Do not also import `@csgt/sidebar/plugins`: it loads a second copy of Collapse and Offcanvas next to the full bundle, and every click on a menu header toggles twice, so open branches never close. Importing anything from `"bootstrap"` (for example `import { Modal } from "bootstrap"`) already loads the full bundle.

In `resources/js/app.js`, register the search component. With Vue 2:

```js
import Vue from "vue";
import SidebarSearch from "@csgt/sidebar/vue";

Vue.component("sidebar-search", SidebarSearch);

new Vue({ el: "#app" });
```

With Vue 3:

```js
import SidebarSearch from "@csgt/sidebar/vue";

app.component("sidebar-search", SidebarSearch);

app.mount("#app");
```

#### 5. Blade layout

Replace the AdminLTE shell with the offcanvas sidebar. Use [`app.stub`](src/Auth/sidebar-stubs/layouts/app.stub) as the reference, or run `php artisan ui:auth sidebar` on a clean branch.

| AdminLTE 4 | `@csgt/sidebar` |
|---|---|
| `body.layout-fixed.sidebar-expand-lg` | `body.bg-body-tertiary` |
| `div.app-wrapper` | `div.d-lg-flex.min-vh-100#app` |
| `aside.app-sidebar` | `aside.csgt-sidebar.offcanvas-lg.offcanvas-start.sticky-lg-top.d-lg-flex.flex-lg-column.flex-shrink-0` |
| `div.sidebar-brand`, `div.sidebar-wrapper` | `div.offcanvas-header`, `div.offcanvas-body` |
| `ul.sidebar-menu[data-lte-toggle="treeview"]` | `ul.nav.nav-pills.flex-column[data-csgt-sidebar-menu]` |
| `a[data-lte-toggle="sidebar"]` | `button[data-bs-toggle="offcanvas"][data-bs-target="#app-sidebar"]` |
| `nav.app-header.navbar` | `header.navbar.sticky-top.bg-body.border-bottom` |
| `main.app-main`, `.app-content-header`, `.app-content` | `main` with plain `container-fluid` blocks |
| `.card-tools`, `.btn-tool` | Bootstrap buttons, or import `compat.css` |

Keep `{!! \Csgt\Utils\Menu::menu() !!}` as the menu content. The adapter reads `a.nav-link` entries with nested `ul.nav-treeview` lists, and opens the ancestors of the `.active` link.

##### Server-rendered sidebar markup (`csgt/menu` ^9.0.1)

Up to `csgt/menu` ^8.0 the menu is rendered with the legacy AdminLTE markup (`<p>` labels, a `nav-arrow` icon, `has-treeview` and inline `margin-left`). A script had to rewrite it in the browser, so the page first paints the old markup and the menu visibly jumps when the script replaces the arrows with its own carets.

`csgt/menu` ^9.0.1 renders the final markup on the server: branch buttons with the Bootstrap Collapse attributes, carets, open ancestors of the active link and `aria-current`. Nothing is rewritten in the browser. It supports both the `ids` (`id`, `parent_id`) and `names` (`route`, `parent_route`, `has_children`) tree structures and detects which one you use:

```bash
composer require csgt/menu:^9.0.1
```

No code changes are needed when you render the menu with `{!! \Csgt\Utils\Menu::menu() !!}`. If you build the menu yourself, call `(new \Csgt\Menu\Menu)->getMenu($collection)` and remove any `str_replace` that renamed the arrow classes.

With this markup:

- Keep `data-csgt-sidebar-menu` on the `<ul>`: it is the accordion parent, so only one branch per level stays open. Bootstrap JavaScript (Collapse) must be loaded.
- `@csgt/sidebar` has no menu script (the server sends the final markup), so there is no `enhanceSidebarMenu` to call or import. It requires `csgt/menu` ^9.0.1.
- `SidebarSearch` and `sidebar.css` keep working.
- Projects that still use AdminLTE stay on `csgt/menu` ^8.0.

Remove `data-lte-*` attributes and replace AdminLTE-only classes (`app-*`, `sidebar-*`, `brand-link`) with Bootstrap utilities. Set `data-bs-theme="dark"` on the `<aside>` for a dark sidebar. Override the width with `--csgt-sidebar-width` (default `16rem`).

#### 6. Icons

The sidebar uses the icons your app provides. The preset loads Font Awesome as SVG:

```js
import { library, dom } from "@fortawesome/fontawesome-svg-core";
import { fas } from "@fortawesome/free-solid-svg-icons";
import { far } from "@fortawesome/free-regular-svg-icons";

library.add(fas, far);
dom.watch();
```

Menu icons stay as `fas fa-…` classes. This replaces the `@fortawesome/fontawesome-free` font imports.

#### 7. Menu search (optional)

```blade
<sidebar-search class="d-block" menu-id="app-sidebar-menu"
    label="Buscar en el menú" empty-message="No hay elementos que coincidan." />
```

Place it above the `<nav>` and give the `<ul>` the matching `id`.

#### 8. Verify

```bash
npm run build
grep -rnE "data-lte-|admin-lte|app-sidebar|sidebar-wrapper" resources package.json
```

The `grep` should return nothing. Then check on desktop and on a narrow window: the drawer opens and closes, branches open one at a time, the current page opens its ancestors, search works, and DataTables, modals and toasts still render.

### Troubleshooting

- **Sidebar does not open on mobile:** Bootstrap JavaScript is not loaded. Add `import "bootstrap";`.
- **Open menu branches do not close:** Bootstrap is loaded twice (`@csgt/sidebar/plugins` plus the full bundle). Remove the `plugins` import.
- **Menu renders but branches do not expand:** Bootstrap JavaScript is not loaded, or the `<ul>` is missing `data-csgt-sidebar-menu` (with `csgt/menu` ^9.0.1).
- **Menu arrows flash, then change, when the page loads:** the server renders the AdminLTE markup and the adapter rewrites it. Upgrade to `csgt/menu` ^9.0.1, which renders the final sidebar markup on the server (see "Server-rendered sidebar markup").
- **Styles look unthemed:** `bootstrap.css` / `sidebar.css` are not imported, or a leftover AdminLTE stylesheet overrides them.
- **`~` imports fail in Vite:** drop the `~` prefix, or keep the alias from the generated `vite.config.js`.

## Adding presets

Presets are macroable. Register one from a service provider:

```php
use Laravel\Ui\UiCommand;

UiCommand::macro('custom', function (UiCommand $command) {
    // Scaffold your frontend...
});
```

```bash
php artisan ui custom
```

## License

MIT. See [LICENSE.md](LICENSE.md).
