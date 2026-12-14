// Ce que le faux DOM ne sait pas faire : focus, curseur, défilement, SVG, champs.

import { Component, render } from "../../src/framework.js";
import { equal, fails, isTrue, rendered, test, wait } from "../testTools.js";
import { onStage } from "./stage.js";

test("focus et curseur gardés pendant la saisie", () =>
  onStage(async (root) => {
    class Form extends Component {
      state = { name: "abcd" };
      render() {
        const onInput = (event) => this.setState({ name: event.target.value });
        return {
          tag: "form",
          children: [
            this.state.name.length > 4 && { tag: "p", children: ["Trop long"] },
            { tag: "input", props: { value: this.state.name, onInput } },
          ],
        };
      }
    }
    render(root, { tag: Form });
    const input = root.querySelector("input");
    input.focus();
    input.setRangeText("X", 1, 1, "end"); // tape un X après le a
    input.dispatchEvent(new Event("input", { bubbles: true }));
    await rendered();
    equal(root.querySelector("p")?.textContent, "Trop long");
    isTrue(document.activeElement === input, "focus");
    equal([input.value, input.selectionStart, input.selectionEnd], ["aXbcd", 2, 2]);
  }));

test("focus gardé quand la liste est rangée autrement, sans événement blur", () =>
  onStage((root) => {
    const view = (keys) => ({ tag: "div", children: keys.map((key) => ({ tag: "input", key, props: { id: `f-${key}` } })) });
    let blurs = 0;
    for (const focused of "abcd") {
      for (const order of ["dcba", "cdab", "bcda", "dabc", "abcd", "xdya", "bd"]) {
        render(root, view([..."abcd"]));
        const input = root.querySelector(`#f-${focused}`);
        input.focus();
        input.onblur = () => blurs++;
        render(root, view([...order]));
        equal([...root.firstChild.children].map(({ id }) => id.slice(2)).join(""), order);
        if (order.includes(focused)) isTrue(document.activeElement === input, `${focused} dans ${order}`);
        input.onblur = null;
      }
    }
    // Seuls les champs vraiment retirés perdent le focus (b et c dans « xdya », a et c dans « bd »).
    isTrue(blurs <= 4, `blur : ${blurs}`);
  }));

test("défilement gardé, éléments ajoutés à la fin", () =>
  onStage((root) => {
    const view = (count) => ({
      tag: "div",
      props: { style: "height: 100px; overflow: auto" },
      children: Array.from({ length: count }, (_, i) => ({ tag: "p", key: i, children: [`Ligne ${i}`] })),
    });
    render(root, view(50));
    root.firstChild.scrollTop = 300;
    render(root, view(60));
    equal(root.firstChild.scrollTop, 300);
  }));

test("didMount et ref : l'élément est dans la page et peut recevoir le focus", () =>
  onStage((root) => {
    class Field extends Component {
      didMount() {
        this.input.focus();
      }
      render() {
        return { tag: "input", props: { ref: (input) => (this.input = input) } };
      }
    }
    render(root, { tag: "p", children: [{ tag: Field }] });
    isTrue(document.activeElement === root.querySelector("input"), "focus");
  }));

test("SVG : bon espace de noms, aussi pour un composant redessiné", () =>
  onStage(async (root) => {
    let shape;
    class Shape extends Component {
      state = { tag: "circle" };
      render() {
        shape = this;
        return { tag: this.state.tag, props: { r: 5, width: 20, height: 10 } };
      }
    }
    const note = { tag: "foreignObject", children: [{ tag: "p", children: ["Texte"] }] };
    render(root, { tag: "svg", props: { viewBox: "0 0 24 24" }, children: [{ tag: "g", children: [{ tag: Shape }] }, note] });
    isTrue(root.querySelector("circle") instanceof SVGCircleElement, "circle");
    isTrue(root.querySelector("p") instanceof HTMLParagraphElement, "HTML sous foreignObject");
    equal(root.firstChild.viewBox.baseVal.width, 24);
    shape.setState({ tag: "rect" });
    await rendered();
    isTrue(root.querySelector("rect") instanceof SVGRectElement, "rect");
    equal(root.querySelector("rect").getBBox().width, 20);
  }));

test("champs : liste de choix et curseur à bornes prennent la bonne valeur", () =>
  onStage((root) => {
    const view = (options, value) => ({
      tag: "form",
      children: [
        { tag: "select", props: { value }, children: options.map((text) => ({ tag: "option", props: { value: text }, children: [text] })) },
        { tag: "input", props: { value: 150, type: "range", max: 200 } },
      ],
    });
    render(root, view(["a", "b"], "b"));
    const [select, range] = root.firstChild.children;
    equal([select.value, range.value], ["b", "150"]);
    render(root, view(["a", "b", "c"], "c"));
    equal(select.value, "c");
  }));

test("une fenêtre <dialog> ouverte le reste quand son contenu change", () =>
  onStage((root) => {
    const view = (text) => ({ tag: "dialog", children: [{ tag: "p", children: [text] }, { tag: "button", children: ["Fermer"] }] });
    render(root, view("un"));
    root.firstChild.showModal();
    render(root, view("deux"));
    isTrue(root.firstChild.matches(":modal"), "ouverte");
    equal(root.querySelector("p").textContent, "deux");
    isTrue(document.activeElement === root.querySelector("button"), "focus");
    root.firstChild.close();
  }));

test("élément qui a le focus emmené ailleurs par l'application : repris sans erreur", () =>
  onStage((root) => {
    const view = (keys) => ({ tag: "div", children: keys.map((key) => ({ tag: "input", key, props: { id: `f-${key}` } })) });
    render(root, view(["a", "b"]));
    const moved = root.querySelector("#f-b");
    root.append(moved);
    moved.focus();
    render(root, view(["b", "a"]));
    equal([...root.firstChild.children].map(({ id }) => id), ["f-b", "f-a"]);
  }));

test("XSS : scripts cachés dans un SVG refusés", () =>
  onStage(async (root) => {
    window.hostile = false;
    const script = { tag: "x:script", children: ["window.hostile = true"] };
    await fails(() => render(root, { tag: "svg", children: [script] }), "script");
    const set = { tag: "set", props: { attributeName: "href", to: "javascript:window.hostile = true" } };
    await fails(() => render(root, { tag: "svg", children: [{ tag: "a", children: [set] }] }), "javascript:");
    await wait(50);
    equal([root.childNodes.length, window.hostile], [0, false]);
    delete window.hostile;
  }));

test("XSS : le texte hostile n'est pas exécuté par le navigateur", () =>
  onStage(async (root) => {
    window.hostile = false;
    const attack = "<img src='data:,' onerror='window.hostile = true'>";
    render(root, { tag: "p", props: { title: attack }, children: [attack] });
    await wait(50);
    equal([root.querySelector("img"), window.hostile], [null, false]);
    delete window.hostile;
  }));
