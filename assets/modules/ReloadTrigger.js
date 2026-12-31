/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */


import {abstractModule, DomEventManager, Hook, Config, Request, Response, Debug, utils } from "@austral/design";
import {v4 as uuidv4} from "uuid";

/**
 * CSS selector of the interactive elements whose click must not be handled by a parent reload trigger element.
 * Add the `data-reload-trigger-ignore` attribute on any other element to exclude it.
 *
 * @type {string}
 */
const INTERACTIVE_ELEMENTS_SELECTOR = 'a[href], button, input, select, textarea, label, summary, [contenteditable], [role="button"], [role="switch"], [role="checkbox"], [role="link"], [role="menuitem"], [data-reload-trigger-ignore]';

/**
 * Texts of a request that fails, without the template of the notifications in the page (which gives them translated:
 * data-notifications-network-error and data-notifications-server-error).
 *
 * @type {Object<string, string>}
 */
const FAILURE_TEXTS = {
  network: "The server cannot be reached. Check your connection, then try again.",
  server:  "An error occurred on the server. Try again later."
};

/**
 * This class provides functionality to handle reload triggers within a web page.
 * Reload triggers allow specified elements to initiate asynchronous page or content reloads
 * based on specific user interactions, such as clicks or form submissions.
 *
 * It includes management methods to initialize, clean, and process elements marked
 * with reload-trigger attributes, and executes the appropriate actions when interactions occur.
 *
 * Extends `abstractModule`.
 */
export default class ReloadTrigger extends abstractModule {

  /**
   * True when the page is loaded in AJAX: the body has the attribute "data-reload-trigger-enabled", with or without value.
   *
   * @return {boolean}
   */
  static isEnabled() {
    return document.body.hasAttribute("data-reload-trigger-enabled");
  }

  /**
   * Anchor of a URL ("#title"), empty without anchor.
   *
   * @param {string|null} url
   * @return {string}
   */
  static hash(url) {
    const position = url ? url.indexOf("#") : -1;
    return position === -1 ? "" : url.slice(position);
  }

  /**
   * Options of the page: the JSON of "data-reload-trigger-enabled" on the body, over the default values. An empty
   * attribute, "{}" or a JSON that cannot be read gives the default values.
   *
   * @return {Object} refresh (the elements replaced, by key), refreshElementsClass and the other keys of the JSON.
   */
  static pageOptions() {
    let options = null;
    try {
      options = JSON.parse(document.body.dataset.reloadTriggerEnabled || "{}");
    } catch(error) {
      Debug.log("ReloadTrigger - data-reload-trigger-enabled is not a valid JSON", error);
    }
    return Object.assign({
      refreshElementsClass: [
        "#header-area"
      ]
    }, options, {
      refresh:              Object.assign({
        "default":    ["body"]
      }, options?.refresh)
    });
  }

  /**
   * Tells the user that a request failed, with the notification of the design system.
   *
   * @param {string} failure - "network" (no answer) or "server" (answer 5xx), see Request.
   * @return {void}
   */
  static notifyFailure(failure) {
    const dataset = document.querySelector("[data-notifications]")?.dataset ?? {};
    const texts = {
      network: dataset.notificationsNetworkError || FAILURE_TEXTS.network,
      server:  dataset.notificationsServerError || FAILURE_TEXTS.server
    };
    utils.notification.notify({text: texts[failure], status: "error"});
  }

  /**
   * Initializes the reload trigger functionality if the "data-reload-trigger-enabled" attribute
   * is present on the document's body. Configures reload trigger options and sets up event
   * listeners for managing reload triggers.
   *
   * @return {void} Does not return anything.
   */
  async load() {
    let initialise = ReloadTrigger.isEnabled();
    this.reloadTriggerOptions = ReloadTrigger.pageOptions();
    this.reloadTriggerElements = {};

    if(Config.getParameter("storybook", false) === true)
    {
      document.querySelectorAll(".sbdocs-preview a").forEach((reloadTriggerElement) => {
        DomEventManager.addListener('click', (event) => {
          event.preventDefault();
          event.stopPropagation();
          alert("Click Link disabled");
        }, reloadTriggerElement);
      });
    }

    if(initialise)
    {
      Debug.log("ReloadTrigger - Load");
      if(this.isLoading)
      {
        DomEventManager.addListener("reload-trigger::load", this.loadReloadTriggers.bind(this));
        DomEventManager.addListener("reload-trigger::add", (event) => {
          if(event.detail.element)
          {
            this.initReloadTriggerElement(event.detail.element, event.detail.clickEvent ?? true, event.detail.options ?? {});
          }
        });
      }
      this.isLoading = true;
    }
  }

  /**
   * Loads and initializes reload trigger elements by selecting all elements with the `data-reload-trigger` attribute.
   * Ensures each element has a unique identifier and initializes it if necessary.
   * Cleans up previously registered reload trigger elements before processing.
   * Without the "data-reload-trigger-enabled" attribute on the body, nothing is initialized: the links and the forms are
   * those of the browser.
   *
   * @return {void} Does not return a value.
   */
  async loadReloadTriggers() {
    if(!ReloadTrigger.isEnabled())
    {
      return;
    }
    this.cleanReloadTriggerElements();
    document.querySelectorAll("*[data-reload-trigger]").forEach((reloadTriggerElement) => {
      if(!reloadTriggerElement.hasAttribute("data-reload-trigger-uuid"))
      {
        this.initReloadTriggerElement(reloadTriggerElement);
      }
    });
    Debug.log(this.reloadTriggerElements ? this.reloadTriggerElements : "No reload trigger elements found !");
  }

  /**
   * Cleans up and removes reload trigger elements that are no longer present in the DOM.
   *
   * This method iterates through all registered reload trigger elements, checks if they still exist in the DOM,
   * and deletes the corresponding entries if they are not found in the document body.
   *
   * @return {void} This method does not return a value.
   */
  cleanReloadTriggerElements()
  {
    if(this.reloadTriggerElements) {
      for(const[key, reloadTriggerElement] of Object.entries(this.reloadTriggerElements)) {
        if(document.body.querySelector('*[data-reload-trigger-uuid="'+key+'"]') === null) {
          this.deleteReloadTriggerElementByKey(key);
        }
      }
    }
  }

  /**
   * Checks whether a reload trigger element exists for the specified key.
   *
   * @param {string} key - The key to check for a corresponding reload trigger element.
   * @return {boolean} Returns true if a reload trigger element exists for the given key, otherwise false.
   */
  hasReloadTriggerElementByKey(key) {
    return key !== undefined && key in this.reloadTriggerElements;
  }

  /**
   * Deletes a reload trigger element from the collection by the specified key.
   *
   * @param {string} key - The key of the reload trigger element to be deleted.
   * @return {Object} The current instance for chaining.
   */
  deleteReloadTriggerElementByKey(key) {
    if(this.hasReloadTriggerElementByKey(key))
    {
      let reloadTriggerElement = this.reloadTriggerElements[key];
      Debug.log("Reload Trigger - Destroy : "+reloadTriggerElement.uuid+"");
      DomEventManager.removeAllListeners(reloadTriggerElement.element);
      delete this.reloadTriggerElements[key];
    }
    return this;
  }

  /**
   * Initializes the reload trigger element by attaching necessary attributes, parsing options,
   * and setting up event listeners for the element. This method helps configure elements to
   * trigger reload actions with specific options and behavior.
   *
   * @param {HTMLElement} reloadTriggerElement - The DOM element that will act as a reload trigger.
   *                                             This can be a link, form, or other interactive element.
   * @param {boolean} clickEvent - Whether to attach a click event listener to the reload trigger element.
   *                                Defaults to true.
   * @return {void} This method does not return any value, it sets up the necessary configurations
   *                and stores them in the internal `reloadTriggerElements` property.
   */
  initReloadTriggerElement(reloadTriggerElement, clickEvent = true, options = {})
  {
    let uuid = uuidv4();
    reloadTriggerElement.setAttribute("data-reload-trigger-uuid", uuid);
    try {
      if(reloadTriggerElement.hasAttribute("data-reload-trigger-options"))
      {
        options = JSON.parse( reloadTriggerElement.getAttribute("data-reload-trigger-options"));
      }
    }catch(e){

    }

    let reloadTriggerElementOptions = Object.assign({
      action:                     "reload",
      pathUrl:                    "",
      isForm:                     reloadTriggerElement.tagName.toLowerCase() === "form",
      method:                     reloadTriggerElement.tagName.toLowerCase() === "form" ? (reloadTriggerElement.hasAttribute("method") ? reloadTriggerElement.getAttribute("method") : "POST") : "GET",
      requestParameters:          [],
      refreshKey:                 "default",
      refreshElements:            null,
      refreshElementsClass:       [],
      dispatch:                   null,
      replaceState:               true,
      pushHistory:                true,
      refreshDom:                 true,
      transition:                 "default",
      autoScroll:                 true,
      scrollToElement:            "",
      scrollTopOffset:            0
    }, options);

    if(reloadTriggerElementOptions.refreshElements !== null)
    {
      let refreshElements = null
      try {
        refreshElements = JSON.parse(reloadTriggerElementOptions.refreshElements);
      } catch (e) {
        refreshElements = reloadTriggerElementOptions.refreshElements;
      }
      reloadTriggerElementOptions.refreshElements = refreshElements;
    }
    else
    {
      let refreshKey = reloadTriggerElementOptions.refreshKey;
      if(!refreshKey && !(refreshKey in this.reloadTriggerOptions['refresh']))
      {
        refreshKey = "default";
      }
      reloadTriggerElementOptions.refreshElements = this.reloadTriggerOptions["refresh"][refreshKey];
    }
    if(reloadTriggerElementOptions.refreshElementsClass.length === 0)
    {
      reloadTriggerElementOptions.refreshElementsClass = this.reloadTriggerOptions["refreshElementsClass"];
    }
    if(!reloadTriggerElementOptions.pathUrl)
    {
      if(reloadTriggerElement.tagName.toLowerCase() === "form")
      {
        reloadTriggerElementOptions.pathUrl = reloadTriggerElement.getAttribute("action");
        // The URL is the action of the form: submit() reads it again (it can change after the initialization)
        reloadTriggerElementOptions.pathUrlFromAction = true;
      }
      else
      {
        reloadTriggerElementOptions.pathUrl = reloadTriggerElement.getAttribute("href");
      }
    }

    let request = new Request(
      reloadTriggerElementOptions.pathUrl,
      reloadTriggerElementOptions.method,
      reloadTriggerElementOptions.requestParameters
    );
    if(reloadTriggerElementOptions.isForm)
    {
      request.setForm(reloadTriggerElement);
    }

    let response = null;
    if(reloadTriggerElementOptions.refreshKey === "login")
    {
      response = new Response(reloadTriggerElementOptions.replaceState,
        reloadTriggerElementOptions.pushHistory,
        reloadTriggerElementOptions.refreshDom,
        this.reloadTriggerOptions["refresh"]["all"],
        reloadTriggerElementOptions.refreshElementsClass
      );
    }
    else
    {
      response = new Response(reloadTriggerElementOptions.replaceState,
        reloadTriggerElementOptions.pushHistory,
        reloadTriggerElementOptions.refreshDom,
        reloadTriggerElementOptions.refreshElements,
        reloadTriggerElementOptions.refreshElementsClass
      );
    }

    this.reloadTriggerElements[uuid] = {
      "element":    reloadTriggerElement,
      "uuid":       uuid,
      "options":    reloadTriggerElementOptions,
      "request":    request,
      "response":   response,
    };


    DomEventManager.addListener('refresh-url', this.refreshUrl.bind(this, uuid), reloadTriggerElement);

    if(reloadTriggerElementOptions.isForm)
    {
      if(clickEvent)
      {
        DomEventManager.addListener('submit', this.submit.bind(this, uuid), reloadTriggerElement);
      }
      DomEventManager.addListener('reloadTrigger::send', (event) => {
        this.submit(uuid, event)
      }, reloadTriggerElement);
    }
    else
    {
      if(clickEvent)
      {
        DomEventManager.addListener('click', this.click.bind(this, uuid), reloadTriggerElement);
      }
      DomEventManager.addListener('reloadTrigger::send', (event) => {
        this.click(uuid, event)
      }, reloadTriggerElement);
    }
  }

  async refreshUrl(objectUuid, event) {
    const reloadTriggerElement = this.reloadTriggerElements[objectUuid];
    if (reloadTriggerElement) {
      reloadTriggerElement.request.url = reloadTriggerElement.element.href;
      this.reloadTriggerElements[objectUuid] = reloadTriggerElement;
    }
  }

  /**
   * Checks whether the event target is an interactive element (switch, button, link, field...)
   * placed inside the reload trigger element, and not the reload trigger element itself.
   *
   * @param {Object} reloadTriggerElement - The registered reload trigger element (with its `element` property).
   * @param {Event} event - The event object representing the triggered click event.
   * @return {boolean} Returns true if the event target is an interactive element inside the reload trigger element, otherwise false.
   */
  isInteractiveTarget(reloadTriggerElement, event) {
    if(!(event.target instanceof Element))
    {
      return false;
    }
    const interactiveElement = event.target.closest(INTERACTIVE_ELEMENTS_SELECTOR);
    return interactiveElement !== null
      && interactiveElement !== reloadTriggerElement.element
      && reloadTriggerElement.element.contains(interactiveElement);
  }

  /**
   * Handles click events on specific elements, performs actions based on the provided event properties,
   * and executes additional transitions or scroll logic when applicable.
   *
   * @param {string} objectUuid - The unique identifier of the object associated with the clicked element.
   * @param {Event} event - The event object representing the triggered click event.
   * @return {Promise<void>} A promise that resolves when all actions, including potential page transitions and events, are completed.
   */
  async click(objectUuid, event) {
    const reloadTriggerElement = this.reloadTriggerElements[objectUuid];
    if (reloadTriggerElement) {

      // Leave the click to the interactive element (switch, button, link, field) placed inside
      // the reload trigger element (e.g. a list row). Use data-reload-trigger-ignore to exclude another element.
      if (this.isInteractiveTarget(reloadTriggerElement, event)) {
        return;
      }

      if(event.detail?.pathUrl)
      {
        reloadTriggerElement.options.pathUrl = event.detail.pathUrl;
        reloadTriggerElement.request.url = event.detail.pathUrl;
      }

      // Before any await: the listener is asynchronous, and for an event dispatched by a script (element.click()) the
      // default action of the browser happens as soon as the dispatch ends, before the rest of this method
      event.preventDefault();
      event.stopPropagation();

      const result = await Hook.run('reloadTrigger.click.before', {
        event: event,
        module: this,
        reloadTriggerElement: reloadTriggerElement
      });
      if (result === false) {
        return;
      }

      // As the browser does: a new tab (Ctrl, Cmd) or a new window (Shift), the page does not change
      if (event.ctrlKey || event.metaKey || event.shiftKey) {
        window.open(reloadTriggerElement.request.url, "_blank");
        return;
      }

      const hash = ReloadTrigger.hash(reloadTriggerElement.request.url);
      reloadTriggerElement.response.hash = hash;
      this.saveScroll(reloadTriggerElement);
      reloadTriggerElement.element.classList.add("load");
      let loadingOverlay = reloadTriggerElement.element.closest("*[data-loading-overlay]");
      if(loadingOverlay)
      {
        loadingOverlay.classList.add("loading-overlay-view");
      }

      DomEventManager.dispatch("page::load");
      await Config.getModule("PageTransition")?.transitionStart(reloadTriggerElement.options.transition);
      await reloadTriggerElement.request.execute(reloadTriggerElement.response);
      if(reloadTriggerElement.request.failure)
      {
        this.requestFailed(reloadTriggerElement.request.failure, reloadTriggerElement.element, true);
        await Hook.run('reloadTrigger.click.after', {
          event: event,
          module: this,
          reloadTriggerElement: reloadTriggerElement
        });
        return;
      }
      if(Config.getModule("PageTransition"))
      {
        await Config.getModule("PageTransition")?.transitionScroll(
          reloadTriggerElement.options.autoScroll ? window : null,
          reloadTriggerElement.options.scrollToElement,
          reloadTriggerElement.options.scrollTopOffset
        ).then(async () => {
          DomEventManager.dispatch("page::init");
          DomEventManager.dispatch("page::unload", {transition: true});
          if (hash && !reloadTriggerElement.options.scrollToElement) {
            Config.getModule("PageTransition").scrollToAnchor(hash);
          }
          if (reloadTriggerElement.options.dispatch) {
            DomEventManager.dispatch(reloadTriggerElement.options.dispatch, {});
          }
          await Hook.run('reloadTrigger.click.finish', {
            event: event,
            module: this,
            reloadTriggerElement: reloadTriggerElement
          });
        });
      }
      else
      {
        DomEventManager.dispatch("page::init");
        DomEventManager.dispatch("page::unload", {transition: true});
        if (reloadTriggerElement.options.dispatch) {
          DomEventManager.dispatch(reloadTriggerElement.options.dispatch, {});
        }
        await Hook.run('reloadTrigger.click.finish', {
          event: event,
          module: this,
          reloadTriggerElement: reloadTriggerElement
        });
      }

      await Hook.run('reloadTrigger.click.after', {
        event: event,
        module: this,
        reloadTriggerElement: reloadTriggerElement
      });
    }
  }

  /**
   * Keeps the position of the page in its entry of the history, before another page takes its place: the module PageBack
   * comes back to it.
   *
   * @param {Object} reloadTriggerElement - The registered reload trigger element (with its `options`).
   * @return {void}
   */
  saveScroll(reloadTriggerElement) {
    if(reloadTriggerElement.options.pushHistory)
    {
      history.replaceState({...history.state, path: window.location.href, scroll: window.scrollY}, "");
    }
  }

  /**
   * Submits a form or interface interaction defined by an object UUID, manages page reloads,
   * transitions, and error handling for specific elements.
   *
   * @param {string} objectUuid - The unique identifier for the target element associated with the submission.
   * @param {Event} event - The event object triggered by the submission.
   * @return {Promise<void>} A promise that resolves when the submission process, including page interactions and transitions, is fully completed.
   */
  async submit(objectUuid, event) {
    const reloadTriggerElement = this.reloadTriggerElements[objectUuid];
    if (reloadTriggerElement) {

      // Before any await: the listener is asynchronous, and for a submit by a script (form.requestSubmit(), e.g. the
      // component sortable or confirm) the browser sends the form as soon as the dispatch ends, before the rest of
      // this method: the form was sent without AJAX
      event.preventDefault();
      event.stopPropagation();

      const result = await Hook.run('reloadTrigger.submit.before', {
        event: event,
        module: this,
        reloadTriggerElement: reloadTriggerElement
      });
      if (result === false) {
        return;
      }

      DomEventManager.dispatch("page::load");
      let buttonClick = event.detail !== undefined && event.detail.buttonClick !== undefined ? event.detail.buttonClick : null;
      if(buttonClick === null && event.submitter)
      {
        buttonClick = event.submitter;
      }
      this.buttonClickToggle(buttonClick);

      let formSuccess = false;
      let responseDom;
      let scrollElement = null;
      let firstErrorInput = null;
      let scrollOffset = 0;
      // The current action of the form, when its URL is its action: it can change after the initialization (e.g. the
      // form of the confirmation modal). A URL given by data-reload-trigger-options is kept.
      if(reloadTriggerElement.options.pathUrlFromAction && reloadTriggerElement.element.getAttribute("action"))
      {
        reloadTriggerElement.options.pathUrl = reloadTriggerElement.element.getAttribute("action");
        reloadTriggerElement.request.url = reloadTriggerElement.options.pathUrl;
      }
      await reloadTriggerElement.request.execute(async (fetchResponse) => {
        // An error of the server (5xx) is not an answer to the form: the page and the values typed stay
        if(reloadTriggerElement.request.failure)
        {
          return;
        }
        reloadTriggerElement.response.url = fetchResponse.url;
        await fetchResponse.text().catch((error) => {
          // The answer is cut before its end
          reloadTriggerElement.request.failure = "network";
          throw error;
        }).then(async (text) => {
          let parser = new DOMParser();
          responseDom = parser.parseFromString(text, "text/html");
          if(responseDom.querySelectorAll(".field-row.error").length === 0 && !this.formError(responseDom, reloadTriggerElement.element))
          {
            formSuccess = true;
          }
          if(buttonClick)
          {
            buttonClick = responseDom.querySelector("#"+buttonClick.getAttribute("id")) ?? buttonClick;
            this.buttonClickToggle(buttonClick);
          }
        });
      }).then(async resolved => {
        if(!responseDom) {
          // No page received: network down, error of the server, or answer stopped by a hook (no text then)
          this.requestFailed(reloadTriggerElement.request.failure, buttonClick);
        }
        else if(formSuccess) {
          await Config.getModule("PageTransition")?.transitionStart(reloadTriggerElement.options.transition);
          setTimeout(async () => {
            this.saveScroll(reloadTriggerElement);
            await reloadTriggerElement.response.executeResponse(responseDom);
            await Config.getModule("PageTransition")?.transitionScroll(
              reloadTriggerElement.options.autoScroll ? window : null,
              reloadTriggerElement.options.scrollToElement,
              reloadTriggerElement.options.scrollTopOffset,
              "instant"
            ).then(async () => {
              DomEventManager.dispatch("page::init");
              DomEventManager.dispatch("page::unload", {transition: true});
              if (reloadTriggerElement.options.dispatch) {
                DomEventManager.dispatch(reloadTriggerElement.options.dispatch, {});
              }
              if(buttonClick)
              {
                buttonClick = document.querySelector("#"+buttonClick.getAttribute("id"));
                this.buttonClickToggle(buttonClick, true);
              }
            });
          }, 500);
        }
        else {
          await reloadTriggerElement.response.executeResponse(responseDom, "error");
          await Config.getModule("Page")?.init(false);
          await Config.getModule("ScrollAnimate")?.execute();
          await Config.getModule("Page")?.pageUnload(false);
          if (reloadTriggerElement.options.dispatch) {
            DomEventManager.dispatch(reloadTriggerElement.options.dispatch, {});
          }
          scrollOffset = 200;
          scrollElement = document.querySelectorAll(".field-row.error")[0] ?? this.formError(document, reloadTriggerElement.element);
          firstErrorInput = scrollElement?.querySelector("input, select") ?? scrollElement;
          firstErrorInput?.focus({preventScroll: true});
          await Config.getModule("PageTransition")?.transitionScroll(
            window,
            firstErrorInput,
            scrollOffset,
            "smooth"
          );
          if (buttonClick) {
            buttonClick = document.querySelector("#" + buttonClick.getAttribute("id"));
            this.buttonClickToggle(buttonClick, true);
          }
        }
        await Hook.run('reloadTrigger.button.finish', {
          event: event,
          module: this,
          reloadTriggerElement: reloadTriggerElement,
          buttonClick: buttonClick,
          formStatus: formSuccess ? "success" : "error"
        });


      });
      await Hook.run('reloadTrigger.submit.after', {
        event: event,
        module: this,
        buttonClick: buttonClick,
        reloadTriggerElement: reloadTriggerElement
      });

    }
  }

  /**
   * The error of a form itself, not of one of its fields (antispam, CSRF...): [data-form-error] of the form theme. The
   * form sent is found by its name: the error of another form of the page is not its own.
   *
   * @param {Document} dom - The page received, or the current page.
   * @param {HTMLFormElement} form - The form sent.
   * @return {HTMLElement|undefined}
   */
  formError(dom, form)
  {
    return Array.from(dom.querySelectorAll("form [data-form-error]")).find((element) => element.closest("form").getAttribute("name") === form.getAttribute("name"));
  }

  /**
   * Ends a request that failed: the page stays as it is, without its loading state, and the user is told why.
   *
   * @param {string|null} failure - "network" or "server" (see Request), null: nothing is told.
   * @param {HTMLElement|null} element - The element in its loading state: the link, or the button of the form.
   * @param {boolean} transition - Whether the transition of the page was started: it is ended.
   * @return {void}
   */
  requestFailed(failure, element, transition = false)
  {
    this.buttonClickToggle(element, true);
    DomEventManager.dispatch("page::unload", {transition: transition});
    if(failure)
    {
      ReloadTrigger.notifyFailure(failure);
    }
  }

  buttonClickToggle(buttonClick, unload = false)
  {
    if(buttonClick)
    {
      if(unload) {
        buttonClick.classList.remove("load");
      }
      else {
        buttonClick.classList.add("load");
      }

      let loadingOverlay = buttonClick.closest("*[data-loading-overlay]");
      if(loadingOverlay)
      {
        if(unload) {
          loadingOverlay.classList.remove("loading-overlay-view");
        }
        else {
          loadingOverlay.classList.add("loading-overlay-view");
        }
      }
    }
  }

}


