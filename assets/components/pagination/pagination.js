import {abstractComponent, DomEventManager} from "@austral/design";

export default class Pagination extends abstractComponent {

  static initComponent() {
    super.initComponent("pagination");
  }

  create() {

    let pathUrl = this.element.getAttribute("data-pagination");
    // URL of each page (page 1 first) given by the template, e.g. for the view of a list: used instead of "page="
    const urls = JSON.parse(this.element.getAttribute("data-pagination-urls") || "null");
    let options = this.element.getAttribute("data-pagination-options");
    DomEventManager.dispatch("reload-trigger::add", {
      element: this.element,
      clickEvent: false,
      options: options
    });

    DomEventManager.addListener("choice", (event) => {
      let numPage = event.detail.choice.value;
      let pathUrlFinal;
      if (Array.isArray(urls)) {
        pathUrlFinal = urls[numPage - 1];
        if (!pathUrlFinal) {
          return;
        }
      }
      else {
        const sep = pathUrl.includes('?') ? '&' : '?';
        pathUrlFinal = pathUrl + sep + 'page=' + numPage;
      }
      // The page does not use the ReloadTrigger module: the URL is loaded by the browser
      if (!this.element.hasAttribute("data-reload-trigger-uuid")) {
        window.location.assign(pathUrlFinal);
        return;
      }
      DomEventManager.dispatch('reloadTrigger::send', {pathUrl: pathUrlFinal}, this.element);
    }, this.element);


  }


}
DomEventManager.addListener("component::initialize", () => {
  Pagination.initComponent();
});
