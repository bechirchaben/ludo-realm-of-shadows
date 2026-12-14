// Point d'entrée de l'exemple : affiche la page de l'adresse dans #root.

import { BrowserRouter } from "./framework.js";
import routes from "./routes.js";

BrowserRouter(document.getElementById("root"), routes);
