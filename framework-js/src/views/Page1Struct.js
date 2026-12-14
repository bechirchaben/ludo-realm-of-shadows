// Tableau modifiable, version « sans état » : la structure ne sert qu'au premier
// affichage, puis la vue change le DOM à la main. À comparer avec Page1Class.js,
// où le framework s'en charge.

export default function Page1Struct() {
  const MAX_TR = 5;
  const MAX_TD = 5;
  const data = JSON.parse(localStorage.getItem("karl")) || {};

  function textIntoInput(event) {
    const td = event.currentTarget;
    if (td.querySelector("input")) return; // déjà en cours de modification
    const textNode = td.childNodes[0];
    const text = textNode.textContent;
    const input = document.createElement("input");
    input.value = text;
    td.removeChild(textNode);
    td.appendChild(input);
    input.focus();
    input.addEventListener("blur", function (event) {
      const input = event.currentTarget;
      const text = input.value;
      const td = input.parentNode;
      const textNode = document.createTextNode(text);
      data[td.dataset.coord] = text;
      localStorage.setItem("karl", JSON.stringify(data));
      td.replaceChild(textNode, input);
    });
  }

  // Au clavier : Entrée ouvre le champ, puis le valide.
  function handleKey(event) {
    if (event.key !== "Enter") return;
    const td = event.currentTarget;
    const input = td.querySelector("input");
    if (input) td.focus();
    else textIntoInput(event);
  }

  return {
    tag: "table",
    children: [
      {
        tag: "tbody",
        children: Array.from({ length: MAX_TR }, (_, i) => ({
          tag: "tr",
          children: Array.from({ length: MAX_TD }, (_, j) => ({
            tag: "td",
            props: {
              tabindex: 0,
              onClick: textIntoInput,
              onKeyDown: handleKey,
              dataCoord: `${i}.${j}`,
            },
            children: [data[`${i}.${j}`] ?? "Default"],
          })),
        })),
      },
    ],
  };
}
