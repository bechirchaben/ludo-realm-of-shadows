// Événements : propagation réelle pendant un rendu, champ retiré.

import { render } from "../../src/framework.js";
import { equal, test } from "../testTools.js";
import { onStage } from "./stage.js";

test("un gestionnaire posé pendant un clic ne reçoit pas ce clic", () =>
  onStage((root) => {
    const log = [];
    function show(isOpen) {
      const onOpen = () => {
        log.push("ouvrir");
        const start = performance.now();
        while (performance.now() - start < 2); // le rendu est plus récent que le clic
        show(true);
      };
      const onClose = () => {
        log.push("fermer");
        show(false);
      };
      render(root, {
        tag: "div",
        props: { onClick: isOpen && onClose },
        children: [{ tag: "button", props: { onClick: isOpen ? null : onOpen }, children: ["Menu"] }],
      });
    }
    show(false);
    const button = root.querySelector("button");
    button.click();
    equal(log, ["ouvrir"]);
    button.click();
    equal(log, ["ouvrir", "fermer"]);
  }));

test("un champ retiré pendant qu'il a le focus n'appelle pas onBlur", () =>
  onStage((root) => {
    let blurs = 0;
    render(root, { tag: "p", children: [{ tag: "input", props: { onBlur: () => blurs++ } }] });
    root.querySelector("input").focus();
    render(root, { tag: "p" });
    equal(blurs, 0);
  }));
