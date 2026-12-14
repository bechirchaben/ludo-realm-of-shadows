// Tableau modifiable, version « composant avec état » : on ne touche jamais au
// DOM. Un clic ou Entrée sur une cellule la change en champ ; Entrée ou la perte
// du focus valide, Échap annule. Les valeurs sont gardées dans localStorage.

import { BrowserLink } from "../components/BrowserRouter.js";
import Component from "../core/Component.js";

const MAX_TR = 5;
const MAX_TD = 5;
const STORAGE_KEY = "karl";
const DEFAULT_TEXT = "Default";

// Largeurs fixes : sans elles, le tableau change de taille quand un champ se
// ferme, et un clic sur une autre cellule tombe à côté.
const TABLE_STYLE = "table-layout: fixed; width: 40rem";
const CELL_STYLE = "width: 100%; box-sizing: border-box";

export default class Page1Class extends Component {
  // edited : cellule en cours de modification (« 2.3 »), ou null.
  state = { edited: null, inputValue: "", data: {} };

  constructor(props) {
    super(props);
    this.state.data = JSON.parse(localStorage.getItem(STORAGE_KEY)) ?? {};
  }

  didUpdate(oldProps, oldState) {
    if (oldState.data !== this.state.data) {
      localStorage.setItem(STORAGE_KEY, JSON.stringify(this.state.data));
    }
  }

  textIntoInput(coord) {
    this.cellToFocus = null;
    this.setState({ edited: coord, inputValue: this.state.data[coord] ?? DEFAULT_TEXT });
  }

  // Fonctions fléchées : passées à onBlur ou onInput, elles gardent leur `this`.
  inputIntoText = () => {
    const { edited, inputValue, data } = this.state;
    this.setState({ edited: null, data: { ...data, [edited]: inputValue } });
  };

  handleKey = (event) => {
    if (event.key !== "Enter" && event.key !== "Escape") return;
    // Le bouton qui va remplacer le champ reprend le focus : sans preventDefault,
    // il recevrait aussi cette touche Entrée et rouvrirait le champ.
    event.preventDefault();
    this.cellToFocus = this.state.edited;
    if (event.key === "Enter") this.inputIntoText();
    else this.setState({ edited: null });
  };

  renderInput(label) {
    return {
      tag: "input",
      props: {
        style: CELL_STYLE,
        "aria-label": label,
        value: this.state.inputValue,
        ref: (input) => input?.select(),
        onInput: (event) => this.setState({ inputValue: event.target.value }),
        onKeyDown: this.handleKey,
        onBlur: this.inputIntoText,
      },
    };
  }

  renderCell(i, j) {
    const coord = `${i}.${j}`;
    const label = `Ligne ${i + 1}, colonne ${j + 1}`;
    const text = this.state.data[coord] ?? DEFAULT_TEXT;
    return {
      tag: "td",
      children: [
        this.state.edited === coord
          ? this.renderInput(label)
          : {
            tag: "button",
            props: {
              type: "button",
              style: CELL_STYLE,
              "aria-label": `${label} : ${text}`,
              onClick: () => this.textIntoInput(coord),
              ref: (button) => this.cellToFocus === coord && button?.focus(),
            },
            children: [text],
          },
      ],
    };
  }

  render() {
    return {
      tag: "main",
      children: [
        { tag: "h1", children: ["Tableau avec état"] },
        {
          tag: "table",
          props: { style: TABLE_STYLE },
          children: [{
            tag: "tbody",
            children: Array.from({ length: MAX_TR }, (_, i) => ({
              tag: "tr",
              children: Array.from({ length: MAX_TD }, (_, j) => this.renderCell(i, j)),
            })),
          }],
        },
        { tag: BrowserLink, props: { path: "/" }, children: ["Accueil"] },
      ],
    };
  }
}
