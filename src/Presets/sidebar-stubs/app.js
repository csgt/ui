import "./bootstrap";
import { createApp } from "vue";
import CsgtSidebar from "@csgt/sidebar/vue";
import CrudIndex from "../../vendor/csgt/crud/src/resources/js/CrudIndex.vue";
import CatalogsRolesEdit from "../../vendor/csgt/utils/src/resources/views/catalogs/RolesEdit.vue";
import CatalogsRoleModule from "../../vendor/csgt/utils/src/resources/views/catalogs/RoleModule.vue";
import CatalogsUsersEdit from "../../vendor/csgt/utils/src/resources/views/catalogs/UsersEdit.vue";
import Profile from "../../vendor/csgt/utils/src/resources/views/Profile.vue";

const app = createApp();

app.use(CsgtSidebar);
app.component("crud-index", CrudIndex);
app.component("catalogs-roles-edit", CatalogsRolesEdit);
app.component("catalogs-rolemodule", CatalogsRoleModule);
app.component("catalogs-users-edit", CatalogsUsersEdit);
app.component("profile", Profile);

const root = document.getElementById("app");
if (root) {
    app.mount(root);
}
