import "./bootstrap";
import { Offcanvas } from "bootstrap";
import { createApp } from "vue";
import SidebarSearch from "@csgt/sidebar/vue";

import CatalogsRolesEdit from "../../vendor/csgt/utils/src/resources/views/catalogs/RolesEdit.vue";
import CatalogsRoleModule from "../../vendor/csgt/utils/src/resources/views/catalogs/RoleModule.vue";
import CatalogsUsersEdit from "../../vendor/csgt/utils/src/resources/views/catalogs/UsersEdit.vue";
import Profile from "../../vendor/csgt/utils/src/resources/views/Profile.vue";

const app = createApp();

app.component("catalogs-roles-edit", CatalogsRolesEdit);
app.component("catalogs-rolemodule", CatalogsRoleModule);
app.component("catalogs-users-edit", CatalogsUsersEdit);
app.component("profile", Profile);
app.component("sidebar-search", SidebarSearch);

const root = document.getElementById("app");
if (root) {
    app.mount(root);

    const sidebar = root.querySelector("#app-sidebar");
    const toggle = root.querySelector("#app-sidebar-toggle");

    if (sidebar && toggle) {
        const desktop = window.matchMedia("(min-width: 992px)");
        const drawer = Offcanvas.getOrCreateInstance(sidebar);

        const syncSidebar = () => {
            const collapsed = sidebar.classList.contains("csgt-sidebar-collapsed");
            sidebar.inert = desktop.matches && collapsed;
            const expanded = desktop.matches ? !collapsed : sidebar.hasAttribute("aria-modal");
            toggle.setAttribute("aria-expanded", String(expanded));
        };

        desktop.addEventListener("change", syncSidebar);
        sidebar.addEventListener("shown.bs.offcanvas", syncSidebar);
        sidebar.addEventListener("hidden.bs.offcanvas", () => {
            syncSidebar();
            if (!desktop.matches) {
                toggle.focus();
            }
        });
        toggle.addEventListener("click", () => {
            if (desktop.matches) {
                sidebar.classList.toggle("csgt-sidebar-collapsed");
            } else {
                drawer.toggle(toggle);
            }
            syncSidebar();
        });
        syncSidebar();
    }
}
