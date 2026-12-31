/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
import {abstractField, DomEventManager, LibLoader} from "@austral/design";

/**
 * Country of last resort, when neither the field, nor the page give one.
 */
const DEFAULT_COUNTRY = "fr";

/**
 * Countries of the languages whose code is not a country code (language of the page without region).
 */
const LANGUAGE_COUNTRIES = {
  en: "gb", cs: "cz", da: "dk", el: "gr", he: "il", ja: "jp", ko: "kr", sv: "se", uk: "ua", zh: "cn",
};

/**
 * Phone field: intl-tel-input on the input [data-phone="<key>"]. The international number (E.164) goes into the
 * hidden input [data-phone-full="<key>"], the country (iso2) into [data-phone-country="<key>"] (PhoneField of
 * form-bundle). The initial country is the saved country, else data-phone-default-country, else the language of the
 * page, else "fr": no geolocation by IP, no call to a third party.
 */
export default class Phone extends abstractField {

  static initComponent() {
    super.initComponent("phone", () => {});
  }

  /**
   * The first valid country (iso2, lowercase) among the candidates, known by intl-tel-input when its list is available.
   *
   * @param {Array<string|null|undefined>} candidates
   * @param {Set<string>|null} known
   * @returns {string}
   */
  static initialCountry(candidates, known) {
    for (const candidate of candidates) {
      const iso2 = (candidate || "").trim().toLowerCase();
      if (/^[a-z]{2}$/.test(iso2) && (!known || known.has(iso2))) {
        return iso2;
      }
    }
    return DEFAULT_COUNTRY;
  }

  /**
   * The country of a language tag: its region ("fr-BE" → "be"), else the country of the language ("en" → "gb",
   * "de" → "de").
   *
   * @param {string} lang
   * @returns {string|null}
   */
  static countryOfLanguage(lang) {
    const parts = (lang || "").trim().toLowerCase().split(/[-_]/);
    const region = parts.slice(1).find((part) => /^[a-z]{2}$/.test(part));
    if (region) {
      return region;
    }
    return parts[0] ? (LANGUAGE_COUNTRIES[parts[0]] || parts[0]) : null;
  }

  async create(element) {
    super.create(element);
    this.intlTelInput = await LibLoader.intlTelInput();

    const fieldPhoneKeyname = element.getAttribute("data-phone");
    const find = (attribute) => this.fieldRow.querySelector(`*[${attribute}='${fieldPhoneKeyname}']`)
      || this.formContainer?.querySelector(`*[${attribute}='${fieldPhoneKeyname}']`)
      || null;
    const phoneFull = find("data-phone-full");
    const phoneCountry = find("data-phone-country");

    const factory = this.intlTelInput["intlTelInput"];
    const countries = typeof factory.getCountryData === "function" ? factory.getCountryData() : null;
    const known = Array.isArray(countries) ? new Set(countries.map((country) => country.iso2)) : null;

    const iti = factory(element, {
      initialCountry: Phone.initialCountry([
        phoneCountry?.value,
        element.getAttribute("data-phone-default-country"),
        Phone.countryOfLanguage(document.documentElement.lang),
      ], known),
      i18n: document.documentElement.lang === "fr" ? this.intlTelInput["i18n"].fr : this.intlTelInput["i18n"].en,
      strictMode: true,
      separateDialCode: true,
      validationNumberTypes: ["FIXED_LINE", "MOBILE", "FIXED_LINE_OR_MOBILE"],
      loadUtils: () => Promise.resolve({ default: this.intlTelInput["utils"] }),
    });

    await iti.promise;

    const countryContainer = this.fieldRow.querySelector(".iti__country-container");
    let before = this.fieldRow.querySelector(".field-container > .field-before");
    if (!before) {
      before = document.createElement("div");
      before.className = "field-before background";
      this.fieldRow.querySelector(".field-container").prepend(before);
    }
    before.appendChild(countryContainer);
    // The list of the countries is a dialog (it has a search): named, intl-tel-input only names its list
    const i18n = document.documentElement.lang === "fr" ? this.intlTelInput["i18n"].fr : this.intlTelInput["i18n"].en;
    countryContainer.querySelector(".iti__dropdown-content[role='dialog']")?.setAttribute("aria-label", i18n.countryListAriaLabel);

    const update = () => {
      phoneFull && (phoneFull.value = iti.getNumber());
      phoneCountry && (phoneCountry.value = iti.getSelectedCountryData().iso2 || "");
    };

    // On load, the saved values are replaced only by a valid number: an empty or invalid number never erases them
    if (element.value.trim() !== "" && iti.getNumber() !== "" && iti.isValidNumber() !== false) {
      update();
    }

    DomEventManager.addListener(
      ["keyDown:enter", "keyup", "field::change", "change"],
      update,
      this.element
    );
    element.addEventListener("countrychange", update);
  }
}

DomEventManager.addListener("component::initialize", () => {
  Phone.initComponent();
});
