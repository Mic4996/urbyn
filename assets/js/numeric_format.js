export default class NumericFormat {

    constructor(element, options = {}) {

      /************
       * Defaults *
       ************/
      const defaults = {
        prefix: 'R$ ',
        suffix: '',
        centsSeparator: ',',
        thousandsSeparator: '.',
        limit: false,
        centsLimit: 2,
        clearPrefix: false,
        clearSuffix: false,
        allowNegative: false,
        insertPlusSign: false,
        clearOnEmpty: false,
        leadingZero: true,
      };

      this.el = element;
      this.options = Object.assign({}, defaults, options);

      this.value = '';
      this.metaKey = false;
      this.ctrlDown = false;
      this.isNumber = /[0-9]/;

      this.init();
    }

    init() {
      this.el.addEventListener('keydown', this.keyCheck.bind(this));
      this.el.addEventListener('keyup', this.priceIt.bind(this));
      this.el.addEventListener('focusout', this.priceIt.bind(this));

      if (this.options.clearPrefix) {
        this.el.addEventListener('focusin', () => this.addPrefix());
        this.el.addEventListener('focusout', () => this.clearPrefix());
      }

      if (this.options.clearSuffix) {
        this.el.addEventListener('focusin', () => this.addSuffix());
        this.el.addEventListener('focusout', () => this.clearSuffix());
      }

      // Se já tem valor, formata na inicialização
      if (this.get().length > 0) {
        this.priceIt();
        this.clearPrefix();
        this.clearSuffix();
      }

      // Detectar ctrl/meta
      window.addEventListener('keydown', (e) => {
        this.ctrlDown = e.ctrlKey;
        this.metaKey = e.metaKey;
      });
      window.addEventListener('keyup', (e) => {
        this.ctrlDown = e.ctrlKey;
        this.metaKey = e.metaKey;
      });
    }

    set(val) {
      if (this.el.tagName.toLowerCase() === 'input') {
        this.el.value = val;
      } else {
        this.el.textContent = val;
      }
      this.el.dispatchEvent(new CustomEvent('numberformatchange'));
    }

    get() {
      if (this.el.tagName.toLowerCase() === 'input') {
        this.value = this.el.value;
      } else {
        this.value = this.el.textContent;
      }
      return this.value;
    }

    toNumbers(str) {
      let formatted = '';
      for (let i = 0; i < str.length; i++) {
        let char = str.charAt(i);
        if (formatted.length === 0 && char === '0') char = false;
        if (char && this.isNumber.test(char)) {
          if (this.options.limit) {
            if (formatted.length < this.options.limit) formatted += char;
          } else {
            formatted += char;
          }
        }
      }
      return formatted;
    }

    fillWithZeroes(str) {
      while (str.length < (this.options.centsLimit + 1)) {
        str = '0' + str;
      }
      return str;
    }

    priceFormat(str, ignore) {
      if (!ignore && (str === '' || str === this.priceFormat('0', true)) && this.options.clearOnEmpty) {
        return '';
      }

      let formatted = this.fillWithZeroes(this.toNumbers(str));
      let thousandsFormatted = '';
      let thousandsCount = 0;

      if (this.options.centsLimit === 0) {
        this.options.centsSeparator = '';
      }

      let centsVal = formatted.substr(formatted.length - this.options.centsLimit, this.options.centsLimit);
      let integerVal = formatted.substr(0, formatted.length - this.options.centsLimit);

      if (this.options.leadingZero) {
        formatted = integerVal + this.options.centsSeparator + centsVal;
      } else {
        formatted = integerVal !== "0"
          ? integerVal + this.options.centsSeparator + centsVal
          : this.options.centsSeparator + centsVal;
      }

      if (this.options.thousandsSeparator) {
        for (let j = integerVal.length; j > 0; j--) {
          let char = integerVal.substr(j - 1, 1);
          thousandsCount++;
          if (thousandsCount % 3 === 0) char = this.options.thousandsSeparator + char;
          thousandsFormatted = char + thousandsFormatted;
        }
        if (thousandsFormatted.startsWith(this.options.thousandsSeparator)) {
          thousandsFormatted = thousandsFormatted.slice(1);
        }
        formatted = (this.options.centsLimit === 0) ? thousandsFormatted : thousandsFormatted + this.options.centsSeparator + centsVal;
      }

      if (this.options.allowNegative && (integerVal !== "0" || centsVal !== "0")) {
        if (str.includes('-') && str.indexOf('+') < str.indexOf('-')) {
          formatted = '-' + formatted;
        } else {
          formatted = this.options.insertPlusSign ? '+' + formatted : formatted;
        }
      }

      if (this.options.prefix) formatted = this.options.prefix + formatted;
      if (this.options.suffix) formatted = formatted + this.options.suffix;

      return formatted;
    }

    keyCheck(e) {
      const code = e.keyCode || e.which;
      const typed = String.fromCharCode(code);
      const str = this.value;
      const newValue = this.priceFormat(str + typed);

      let functional = false;

      if ((code >= 48 && code <= 57) || (code >= 96 && code <= 105)) functional = true;
      if ([8,9,13,46,37,39].includes(code)) functional = true;
      if (this.options.allowNegative && [189,109,173].includes(code)) functional = true;
      if (this.options.insertPlusSign && [187,107,61].includes(code)) functional = true;
      if ((code >= 16 && code <= 20) || code === 27 || (code >= 33 && code <= 40)) functional = true;

      if (this.ctrlDown || this.metaKey) {
        if ([65,67,86,88,82,84,76,87,81,78].includes(code)) functional = true;
      }

      if (!functional) {
        e.preventDefault();
        e.stopPropagation();
        if (str !== newValue) this.set(newValue);
      }
    }

    priceIt() {
      let str = this.get();
      let price = this.priceFormat(str);
      if (str !== price) this.set(price);
      let format = this.priceFormat('0', true);
      if (price === format && str !== '0' && this.options.clearOnEmpty) {
        this.set('');
      }
    }

    addPrefix() {
      this.set(this.options.prefix + this.get());
    }

    addSuffix() {
      this.set(this.get() + this.options.suffix);
    }

    clearPrefix() {
      if (this.options.prefix && this.options.clearPrefix) {
        let val = this.get().replace(this.options.prefix, '');
        this.set(val);
      }
    }

    clearSuffix() {
      if (this.options.suffix && this.options.clearSuffix) {
        let val = this.get().replace(this.options.suffix, '');
        this.set(val);
      }
    }

    unmask() {
      let field = this.get();
      let result = '';
      for (let f = 0; f < field.length; f++) {
        if (!isNaN(field[f]) || field[f] === "-") result += field[f];
      }
      return result;
    }

    priceToFloat() {
      let field = this.get();
      return parseFloat(field.replace(/[^0-9\-\.]/g, ''));
    }
  }

