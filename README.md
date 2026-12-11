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
| `php artisan ui sidebar` | Only the frontend assets (`app.css`, `app.js`, `bootstrap.js`, `vite.config.js`). |
| `php artisan ui adminlte` | Legacy AdminLTE 4 preset. Use it only for projects that are not migrating yet. |

After running a preset:

```bash
npm install
npm run build   # or: npm run dev
```

### What the `sidebar` preset generates

| File | Purpose |
|---|---|
| `resources/css/app.css` | Imports `@csgt/sidebar/bootstrap.css`, `@csgt/sidebar/sidebar.css`, DataTables and Toastr styles. |
| `resources/js/app.js` | Creates the Vue 3 app, registers the `csgt/utils` views and `sidebar-search`, and runs `enhanceSidebarMenu`. |
| `resources/js/bootstrap.js` | Loads jQuery, Toastr, Moment, Axios, Font Awesome (SVG), `@csgt/sidebar/plugins` and DataTables (Bootstrap 5). |
| `vite.config.js` | Vite with `laravel-vite-plugin` and `@vitejs/plugin-vue`. |
| `resources/views/layouts/app.blade.php` | Sidebar layout (with `--auth`). |

The preset also updates `package.json`: it adds `@csgt/sidebar` and its dependencies, and removes `admin-lte`, `tailwindcss` and `@tailwindcss/vite`.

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

2. In `resources/js/app.js`, replace the AdminLTE import and import the compatibility stylesheet:

   ```diff
   - import "admin-lte/dist/js/adminlte.min.js";
   + import { AdminLteCompatibility } from "@csgt/sidebar/compat";
   + import "@csgt/sidebar/compat.css";
   ```

   Then mount it. If Vue renders the layout, do this after the Vue app has mounted:

   ```js
   AdminLteCompatibility.mount();
   ```

3. In your Sass entry (`resources/sass/app.scss`), delete the AdminLTE import:

   ```diff
   - @import "~admin-lte/src/scss/adminlte";
   ```

   `compat.css` already includes the sidebar styles. If your layout has no Bootstrap stylesheet, also import `@csgt/sidebar/bootstrap.css`. If your entry already imports Bootstrap JavaScript, the compatibility module shares it.

4. Leave your Blade layout as it is. The `Menu::menu()` markup does not change.

5. Build and check the sidebar toggle, nested menus, the active link opening its ancestors, and the mobile drawer.

If only your role editor still uses `card-tools` / `btn-tool`, import `@csgt/sidebar/compat.css` instead of `sidebar.css`. It styles those controls without initializing the legacy layout.

### Full path: move to the sidebar layout

Use this to get the Bootstrap 5.3 offcanvas sidebar, menu search and a plain Bootstrap layout.

#### 1. Dependencies

```bash
npm install @csgt/sidebar
npm uninstall admin-lte
```

Also make sure you have Bootstrap 5.3 and the Bootstrap 5 builds of DataTables (`datatables.net-bs5`, `datatables.net-responsive-bs5`). Replace any `-bs4` packages. `@csgt/sidebar` works with Vue 2.6+ and Vue 3 (Vue is only used by the optional menu search), so you do not need to upgrade Vue to migrate. The generated preset itself targets Vue 3.

The easiest way to get a consistent set of versions is to run `php artisan ui sidebar` on a clean branch and copy the `package.json` changes.

#### 2. Build tooling

The preset targets Vite. If you are still on Laravel Mix, replace `webpack.mix.js` with the generated `vite.config.js`, change `mix()` to `@vite()` in your layouts, and use `resources/css/app.css` as the stylesheet entry. If you stay on Mix, the imports below still apply; only the entry file names differ.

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

In `resources/js/bootstrap.js`, remove the AdminLTE import and load the Bootstrap Collapse and Offcanvas plugins:

```diff
- import "admin-lte/dist/js/adminlte.min.js";
+ import "@csgt/sidebar/plugins";
```

Omit that import if you already load the full Bootstrap JavaScript.

In `resources/js/app.js`, register the search component and enhance the menu after Vue has mounted. With Vue 2:

```js
import Vue from "vue";
import { enhanceSidebarMenu } from "@csgt/sidebar";
import SidebarSearch from "@csgt/sidebar/vue";

Vue.component("sidebar-search", SidebarSearch);

new Vue({ el: "#app" });
document.querySelectorAll("[data-csgt-sidebar-menu]").forEach(enhanceSidebarMenu);
```

With Vue 3:

```js
import { enhanceSidebarMenu } from "@csgt/sidebar";
import SidebarSearch from "@csgt/sidebar/vue";

app.component("sidebar-search", SidebarSearch);

const root = document.getElementById("app");
app.mount(root);
root.querySelectorAll("[data-csgt-sidebar-menu]").forEach(enhanceSidebarMenu);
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

- **Sidebar does not open on mobile:** the Collapse and Offcanvas plugins are not loaded. Import `@csgt/sidebar/plugins` or the full Bootstrap JavaScript.
- **Menu renders but branches do not expand:** `enhanceSidebarMenu` ran before the menu existed. Run it after `app.mount()`.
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
