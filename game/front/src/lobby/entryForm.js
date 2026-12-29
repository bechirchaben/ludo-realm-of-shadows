// Formulaire d'entrée : contrôle la saisie, montre les erreurs sous les champs,
// bloque le double envoi et rétablit tout en cas d'échec.

import { Component } from "../../../../framework-js/src/framework.js";
import { ApiError, entryErrorMessages } from "../api/apiErrors.js";
import { ENTRY_FIELDS, EntryField } from "./entryField.js";

export class EntryForm extends Component {
  static propTypes = {
    id: "string",
    title: "string",
    submitText: "string",
    initialValues: "object", // champs du formulaire, dans l'ordre : { nom: valeur de départ }
    focusedField: { type: ["string", "null"], optional: true }, // champ qui reçoit le focus à l'arrivée
    submit: "function", // (valeurs, signal) : envoi au serveur ; ApiError ou ServerUnreachableError en cas d'échec
    onSuccess: "function", // reçoit la réponse du serveur
  };

  state = {
    values: this.props.initialValues,
    errors: {}, // message par champ : { name: "Écrivez un pseudo." }
    formError: null, // message général, si aucun champ n'est en cause
    checks: 0, // nombre de contrôles faits : voir didUpdate
    sending: null, // null tant que rien n'a été envoyé, puis true ou false
  };

  didMount() {
    const { focusedField } = this.props;
    if (focusedField) this.form.elements[focusedField].focus();
  }

  /**
   * Après un contrôle (pas à chaque lettre tapée), le focus va au premier champ en
   * cause. Les messages sont déjà dans la page : le lecteur d'écran les lit.
   */
  didUpdate(oldProps, oldState) {
    const { checks, errors, values } = this.state;
    if (checks === oldState.checks) return;
    const wrong = Object.keys(values).find((name) => errors[name]);
    if (wrong) this.form.elements[wrong].focus();
  }

  /** @param {{fields: object, form: string|null}} messages */
  showErrors({ fields, form }) {
    this.setState(({ checks }) => ({ errors: fields, formError: form, checks: checks + 1 }));
  }

  /** Retient la saisie. Corriger un champ efface son message. */
  handleInput = ({ target }) => {
    this.setState(({ values, errors }) => ({
      values: { ...values, [target.name]: target.value },
      errors: { ...errors, [target.name]: null },
    }));
  };

  handleSubmit = (event) => {
    event.preventDefault(); // sinon le navigateur recharge la page
    if (this.state.sending) return;
    const values = {};
    const fields = {};
    for (const [name, typed] of Object.entries(this.state.values)) {
      const { clean, findError } = ENTRY_FIELDS[name];
      values[name] = clean(typed);
      const message = findError(values[name]);
      if (message) fields[name] = message;
    }
    this.showErrors({ fields, form: null });
    if (Object.keys(fields).length === 0) this.send(values);
  };

  async send(values) {
    this.setState({ sending: true });
    let entry;
    try {
      // this.signal : la demande est annulée si l'écran disparaît.
      entry = await this.props.submit(values, this.signal);
    } catch (error) {
      if (this.signal.aborted) return;
      // Un refus du serveur (pseudo pris…) est normal : seul le reste est noté.
      if (!(error instanceof ApiError)) console.error(error);
      this.setState({ sending: false });
      this.showErrors(entryErrorMessages(error));
      return;
    }
    // Hors du try : une erreur de l'écran suivant n'est pas un échec d'envoi.
    if (!this.signal.aborted) this.props.onSuccess(entry);
  }

  render() {
    const { id, title, submitText } = this.props;
    const { values, errors, formError, sending } = this.state;
    const ref = (element) => {
      this.form = element;
    };
    return {
      tag: "form",
      props: {
        id,
        class: "entry-form",
        novalidate: true, // les messages du jeu remplacent les bulles du navigateur
        "aria-labelledby": `${id}-title`,
        "aria-busy": sending,
        onSubmit: this.handleSubmit,
        onInput: this.handleInput,
        ref,
      },
      children: [
        { tag: "h2", props: { id: `${id}-title`, class: "entry-form__title" }, children: [title] },
        Object.keys(values).map((name) => (
          { tag: EntryField, key: name, props: { formId: id, name, value: values[name], error: errors[name] } }
        )),
        { tag: "p", props: { class: "entry-form__error", role: "alert" }, children: [formError] },
        {
          // aria-disabled plutôt que disabled : le bouton garde le focus clavier.
          tag: "button",
          props: { type: "submit", class: "button button--primary entry-form__submit", "aria-disabled": sending },
          children: [submitText],
        },
      ],
    };
  }
}
