import $ from "jquery";
import toastr from "toastr";
import moment from "moment";
import axios from "axios";
import { library, dom } from "@fortawesome/fontawesome-svg-core";
import { fas } from "@fortawesome/free-solid-svg-icons";
import { far } from "@fortawesome/free-regular-svg-icons";
import "@csgt/sidebar/plugins";
import "datatables.net-bs5";
import "datatables.net-responsive-bs5";

window.$ = window.jQuery = $;
window.toastr = toastr;
window.moment = moment;
window.axios = axios;

axios.defaults.headers.common["X-Requested-With"] = "XMLHttpRequest";
axios.defaults.withCredentials = true;

library.add(fas, far);
dom.watch();
