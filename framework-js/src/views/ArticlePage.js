// Paramètre d'adresse, chargement depuis le serveur, états d'attente et d'échec.

import { BrowserLink } from "../components/BrowserRouter.js";
import Component from "../core/Component.js";
import HttpClient from "../http/HttpClient.js";
import { FAILURE, LOADING, loadData } from "../http/loadData.js";
import { assertType } from "../utils/typeChecker.js";

const http = new HttpClient({ baseUrl: "/framework-js/src/views", timeout: 5000 });

// Ce que le serveur doit envoyer : vérifié avant d'être affiché.
const ARTICLES = {
  type: "array",
  properties: [{ type: "object", properties: { id: "number", title: "string", text: "string" } }],
};

export default class ArticlePage extends Component {
  static propTypes = { params: { type: "object", properties: { id: "string" } } };

  state = { articles: { status: LOADING, data: null, error: null } };

  didMount() {
    this.load();
  }

  load = () => loadData(this, "articles", async (signal) => {
    const articles = await http.get("/articles.json", { signal });
    assertType(articles, ARTICLES, "articles.json");
    return articles;
  });

  renderArticle() {
    const { status, data } = this.state.articles;
    if (status === LOADING) return { tag: "p", children: ["Chargement…"] };
    if (status === FAILURE) {
      return {
        tag: "div",
        children: [
          { tag: "p", props: { role: "alert" }, children: ["L'article n'a pas pu être chargé."] },
          { tag: "button", props: { type: "button", onClick: this.load }, children: ["Réessayer"] },
        ],
      };
    }
    const article = data.find(({ id }) => String(id) === this.props.params.id);
    return { tag: "p", children: [article ? `${article.title} : ${article.text}` : "Cet article n'existe pas."] };
  }

  render() {
    const id = Number(this.props.params.id);
    return {
      tag: "main",
      children: [
        { tag: "h1", children: [`Article ${this.props.params.id}`] },
        this.renderArticle(),
        id > 1 && { tag: "p", children: [{ tag: BrowserLink, props: { path: `/articles/${id - 1}` }, children: ["Article précédent"] }] },
        { tag: "p", children: [{ tag: BrowserLink, props: { path: `/articles/${id + 1}` }, children: ["Article suivant"] }] },
        { tag: "p", children: [{ tag: BrowserLink, props: { path: "/" }, children: ["Accueil"] }] },
      ],
    };
  }
}
