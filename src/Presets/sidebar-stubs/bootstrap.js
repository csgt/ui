import moment from "moment";
import axios from "axios";
import { library, dom } from "@fortawesome/fontawesome-svg-core";
import { fas } from "@fortawesome/free-solid-svg-icons";
import { far } from "@fortawesome/free-regular-svg-icons";
import "bootstrap";

window.moment = moment;
window.axios = axios;

axios.defaults.headers.common["X-Requested-With"] = "XMLHttpRequest";
axios.defaults.withCredentials = true;

library.add(fas, far);
dom.watch();

const flashToast = document.querySelector("[data-flash-toast]");
if (flashToast) {
    Toast.getOrCreateInstance(flashToast).show();
}
