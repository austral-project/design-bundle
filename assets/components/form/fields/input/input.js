/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
import { abstractField, DomEventManager, Config, Debug } from "@austral/design";

/**
 * Input of a form.
 *
 * A numeric input (type "number", inputmode "numeric" or "decimal", or data-number-step) is driven by the buttons
 * [data-number-subtract] / [data-number-add] of its row (the counter): they remove / add data-number-step (1 by
 * default, decimals allowed), without going under data-number-min or over data-number-max (no bound without them; for
 * an input "number", its attributes min / max / step when the data attributes are missing). A button is disabled at
 * its bound. An empty value becomes the minimum, or 0. The decimal separator of the value ("," or ".") is kept. Each
 * click dispatches field::change, then the native event change (bubbles), on the input.
 */
export default class Input extends abstractField {

  static initComponent(componentName = null, callback = null) {
    Debug.log("-- Component Initialise : input");

    const excludedTypes = ["date", "checkbox", "radio"];
    const selector = 'input' + excludedTypes.map(type => `:not([type="${type}"])`).join("");

    [].forEach.call(document.querySelectorAll(selector), (el) => {
      if(!el.getAttribute("data-component-input-uuid"))
      {
        let object = new this(el, "input");
      }
    });
  }

  create(element) {
    super.create(element);
    const inputMode = this.element.getAttribute("inputmode");
    this.inputNumeric = this.element.type === "number" || inputMode === "numeric" || inputMode === "decimal" || this.element.hasAttribute("data-number-step");
    this.initialValue = this.element.value;


    if(this.element.hasAttribute("data-auto-select"))
    {
      DomEventManager.addListener("click", ()=>{
        this.element.select();
      }, this.element);
      DomEventManager.addListener("click", (e)=>{
        e.preventDefault();
      }, this.element);

    }
    this.buttonAdd = null;
    this.buttonSubtract = null;
    if(this.inputNumeric)
    {
      this.buttonAdd = this.fieldRow ? this.fieldRow.querySelector("*[data-number-add]") : null;
      this.buttonSubtract = this.fieldRow ? this.fieldRow.querySelector("*[data-number-subtract]") : null;

      if(this.buttonAdd) {
        DomEventManager.addListener("click", ()=>{
          this.stepValue(1, this.buttonAdd);
        }, this.buttonAdd);
      }

      if(this.buttonSubtract) {
        DomEventManager.addListener("click", ()=>{
          this.stepValue(-1, this.buttonSubtract);
        }, this.buttonSubtract);
      }

      this.incrementAndDecrementeValue();
    }

    if(this.element.dataset.recaptcha !== undefined)
    {
      DomEventManager.addListener("recaptcha:execute", (event)=> {
        this.recaptcha();
      }, this.element);
    }

  }

  async recaptcha() {
    Debug.log("Input : Recaptcha")
    const action = this.element.dataset.typeAction || "form";
    const siteKey = this.element.dataset.recaptcha;
    await new Promise(resolve => grecaptcha.ready(resolve));

    const token = await grecaptcha.execute(siteKey, { action });
    Debug.log("Recaptcha execute");
    this.element.value = token;
    return token; // important
  }


  initialValueChange() {
    let currentValue = null;
    let parent = null;
    if(this.element.closest(".field-item"))
    {
      parent = this.element.closest(".field-item");
    }
    else
    {
      parent = this.element.closest(".field-container");
    }
    currentValue = this.element.value;
    return this.initialValue !== currentValue;
  }

  /**
   * A click on a button of the counter: the value plus or minus the step (direction 1 or -1), within the bounds; an empty
   * value becomes the minimum, or 0. Then field::change and the native event change on the input.
   */
  stepValue(direction, button)
  {
    if(button.hasAttribute("disabled") || this.element.disabled || this.element.readOnly)
    {
      return;
    }
    const min = this.numberMin();
    const max = this.numberMax();
    const step = this.numberStep();
    const current = this.parseNumber(this.element.value);
    let value = current === null ? (min !== null ? min : 0) : current + direction * step;
    value = this.boundNumber(value, min, max);
    this.element.value = this.formatNumber(value, this.numberPrecision(step, min, current));
    DomEventManager.dispatch("field::change", {
      element: this.element,
      buttonClick: button,
    }, this.element);
    this.element.dispatchEvent(new Event("change", {bubbles: true}));
  }

  /**
   * The state of the buttons of the counter: disabled at their bound, or when the input is disabled or read only. With
   * reinitValue, a value out of the bounds is brought back to its bound, and an input data-collection-remove at its
   * minimum (or empty) removes its entry of the collection.
   */
  incrementAndDecrementeValue(reinitValue = false)
  {
    const min = this.numberMin();
    const max = this.numberMax();
    let current = this.parseNumber(this.element.value);

    if(reinitValue && current !== null)
    {
      const bounded = this.boundNumber(current, min, max);
      if(bounded !== current)
      {
        this.element.value = this.formatNumber(bounded, this.numberPrecision(this.numberStep(), min, current));
        current = bounded;
      }
    }

    const locked = this.element.disabled || this.element.readOnly;
    if(this.buttonSubtract)
    {
      this.toggleButton(this.buttonSubtract, locked || (min !== null && (current === null || current <= min)));
    }
    if(this.buttonAdd)
    {
      this.toggleButton(this.buttonAdd, locked || (max !== null && current !== null && current >= max));
    }

    if(reinitValue && this.element.hasAttribute("data-collection-remove") && min !== null && (current === null || current <= min))
    {
      DomEventManager.dispatch("collection::remove-by-input", {
        element: this.element.closest("*[data-collection-element]")
      }, this.element.closest("*[data-collection]"));
    }
  }

  toggleButton(button, disabled)
  {
    if(disabled)
    {
      button.setAttribute("disabled", "");
    }
    else
    {
      button.removeAttribute("disabled");
    }
  }

  /**
   * A number of the input: data-number-<name>, else, for an input "number", its attribute <name>; null when missing or
   * not a number ("any").
   */
  numberAttribute(name)
  {
    let value = this.element.getAttribute("data-number-" + name);
    if((value === null || value === "") && this.element.type === "number")
    {
      value = this.element.getAttribute(name);
    }
    return this.parseNumber(value);
  }

  numberMin()
  {
    return this.numberAttribute("min");
  }

  numberMax()
  {
    return this.numberAttribute("max");
  }

  numberStep()
  {
    const step = this.numberAttribute("step");
    return step !== null && step > 0 ? step : 1;
  }

  /**
   * A value typed or an attribute as a number: spaces (grouping) removed, "," read as the decimal separator; null when
   * empty or not a number.
   */
  parseNumber(value)
  {
    if(value === null || value === undefined)
    {
      return null;
    }
    const normalized = String(value).replace(/[\s\u00a0\u202f]/g, "").replace(",", ".");
    if(normalized === "" || !/^[-+]?(\d+\.?\d*|\.\d+)(e[-+]?\d+)?$/i.test(normalized))
    {
      return null;
    }
    const number = parseFloat(normalized);
    return Number.isFinite(number) ? number : null;
  }

  boundNumber(value, min, max)
  {
    if(min !== null && value < min)
    {
      return min;
    }
    if(max !== null && value > max)
    {
      return max;
    }
    return value;
  }

  /**
   * Number of decimals of a number (0.25: 2, 1e-7: 7).
   */
  decimals(number)
  {
    if(number === null || !Number.isFinite(number) || Number.isInteger(number))
    {
      return 0;
    }
    const [mantissa, exponent] = String(number).toLowerCase().split("e");
    const decimals = (mantissa.split(".")[1] || "").length;
    return Math.max(0, decimals - (exponent ? parseInt(exponent, 10) : 0));
  }

  /**
   * Decimals kept after a step: those of the step, of the minimum and of the value (0.1 + 0.2 is 0.3, not
   * 0.30000000000000004).
   */
  numberPrecision(step, min, value)
  {
    return Math.min(20, Math.max(this.decimals(step), this.decimals(min), this.decimals(value)));
  }

  /**
   * The number written in the input: rounded to the precision, without trailing zeros, with the decimal separator of the
   * current value ("," when it has one, else data-number-decimal-separator, else ".").
   */
  formatNumber(number, precision)
  {
    let value = number.toFixed(precision);
    if(value.indexOf(".") !== -1)
    {
      value = value.replace(/\.?0+$/, "");
    }
    if(value === "-0")
    {
      value = "0";
    }
    const separator = this.element.value.indexOf(",") !== -1 ? "," : (this.element.getAttribute("data-number-decimal-separator") || ".");
    return separator === "." ? value : value.replace(".", separator);
  }

  addEventListener() {
    super.addEventListener();


    let nextField = this.element.getAttribute("data-maxlength-next-field");
    let nextFieldElement = document.querySelector(nextField);
    let maxlength = this.element.maxLength;
    if(maxlength !== undefined && maxlength > 0 && nextFieldElement)
    {
      DomEventManager.addListener("input", (event) => {
        if (event.target.value.length >= maxlength) {
          nextFieldElement.focus();
        }
      }, this.element);
    }

    let backField = document.querySelector("*[data-maxlength-next-field='#"+this.element.id+"']");
    if(backField)
    {
      DomEventManager.addListener("keydown", (event) => {
        if (event.key === 'Backspace' && !event.target.value) {
          backField.focus();
        }
      }, this.element);
    }


    DomEventManager.addListener(["keyDown:enter", "keyup", "field::change"], (event) => {

      if(this.inputNumeric)
      {
        // While typing (keyup), the value is not brought back to its bounds: only the buttons follow it
        this.incrementAndDecrementeValue(event.type !== "keyup");
      }
      this.dispatchFormChange(event.type);
    }, this.element);

    if(this.inputNumeric)
    {
      // A value typed out of the bounds is brought back to its bound when the input loses the focus
      DomEventManager.addListener("blur", (event) => {
        const value = this.element.value;
        this.incrementAndDecrementeValue(true);
        if(value !== this.element.value)
        {
          this.dispatchFormChange(event.type);
        }
      }, this.element);
    }
  }

  dispatchFormChange(type)
  {
    DomEventManager.dispatch("component::form.change", {
      field: this,
      type: type,
      key: this.element.getAttribute("id"),
      value: this.element.value,
      change: this.initialValueChange()
    }, this.formContainer);
  }


}
DomEventManager.addListener("component::initialize", () => {
  Input.initComponent();
});
