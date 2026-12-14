// Classe de base des composants à état.
//
// Un composant hérite de Component et écrit render(), qui retourne une structure
// (ou null). Il peut aussi écrire, s'il en a besoin :
//   didMount()                       ses éléments viennent d'entrer dans la page
//   didUpdate(oldProps, oldState)    l'affichage vient d'être mis à jour
//   willUnmount()                    ses éléments vont quitter la page
//   static propTypes = { … }         conf du type_checker pour chaque propriété

import { assertType } from "../utils/typeChecker.js";
import { scheduleRender } from "./renderQueue.js";

let createdCount = 0;

export default class Component {
  /** @param {object} props données reçues du parent, à ne jamais modifier */
  constructor(props = {}) {
    assertType(props, "object", new.target.name);
    this.props = props;
    this.state = {};

    const unmounting = new AbortController();
    /**
     * Signal coupé au démontage. Donné à addEventListener, à fetch ou à un store,
     * il fait le nettoyage tout seul.
     */
    this.signal = unmounting.signal;

    // Réservé au moteur (core/engine.js, lifecycle.js et renderQueue.js).
    this._internal = {
      order: ++createdCount,
      unmounting,
      timers: new Set(),
      isMounted: false, // didMount a été appelé : willUnmount devra l'être
      shownProps: null, // propriétés et état du dernier rendu, donnés à didUpdate
      shownState: null,
      refresh: null, // redessine ce composant ; rempli par le moteur
    };
  }

  /**
   * Change l'état puis l'affichage. Le nouvel état est lisible tout de suite dans
   * this.state ; l'affichage suit, une seule fois pour plusieurs appels.
   * @param {object|((state: object, props: object) => object)} change ce qui
   *   change, fusionné avec l'état actuel ; ou une fonction qui le calcule
   */
  setState(change) {
    if (this.signal.aborted) return; // démonté : plus rien à afficher
    const partial = typeof change === "function" ? change(this.state, this.props) : change;
    assertType(partial, "object", `${this.constructor.name}.setState`);
    this.state = { ...this.state, ...partial };
    scheduleRender(this);
  }

  /** Appelle `action` une fois, après `delay` ms. @returns {() => void} annulation */
  after(delay, action) {
    const timer = setTimeout(() => {
      this._internal.timers.delete(timer);
      action();
    }, delay);
    return this._keepTimer(timer);
  }

  /** Appelle `action` toutes les `delay` ms. @returns {() => void} annulation */
  every(delay, action) {
    return this._keepTimer(setInterval(action, delay));
  }

  /** Retient une minuterie, pour que le moteur l'arrête au démontage. */
  _keepTimer(timer) {
    const { timers } = this._internal;
    if (this.signal.aborted) clearTimeout(timer);
    else timers.add(timer);
    return () => {
      timers.delete(timer);
      clearTimeout(timer); // arrête aussi bien un setInterval
    };
  }

  render() {
    throw new Error(`${this.constructor.name} doit écrire une méthode render().`);
  }
}
