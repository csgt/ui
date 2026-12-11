import "./bootstrap";
import { createApp } from "vue";
import { enhanceSidebarMenu } from "@csgt/sidebar";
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
    root.querySelectorAll("[data-csgt-sidebar-menu]").forEach(enhanceSidebarMenu);
}
