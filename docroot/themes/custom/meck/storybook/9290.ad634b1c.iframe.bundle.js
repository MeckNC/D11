(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[9290],{

/***/ "./components/molecules/text-with-readmore/text-with-readmore.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var multi_clamp__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./node_modules/multi-clamp/index.js");
/* harmony import */ var multi_clamp__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(multi_clamp__WEBPACK_IMPORTED_MODULE_0__);
Drupal.behaviors.meckTextWithReadmore={attach:function(){if(window.matchMedia("(max-width: 1024px)").matches){let a=document.querySelectorAll(".text-with-readmore__header.meckco-show-more-wrapper");a?.forEach(a=>{let b=a.querySelector(".text-with-readmore__header-subtext"),c=a.getAttribute("data-drupal-collapse-show"),d=(Math.random()+1).toString(36).substring(7);b.id=d;let e=new (multi_clamp__WEBPACK_IMPORTED_MODULE_0___default())(b,{clamp:c,disableCssClamp:!0});window.meckco==null?window.meckco={readMores:{}}:window.meckco.readMores==null&&(window.meckco.readMores={}),window.meckco.readMores[d]=e})}}};

/***/ }),

/***/ "./node_modules/multi-clamp/MultiClamp.js":
/***/ (function(module, exports) {

"use strict";
var __WEBPACK_AMD_DEFINE_FACTORY__, __WEBPACK_AMD_DEFINE_ARRAY__, __WEBPACK_AMD_DEFINE_RESULT__;
(function(root, factory) {
  if (true) {
    !(__WEBPACK_AMD_DEFINE_ARRAY__ = [], __WEBPACK_AMD_DEFINE_FACTORY__ = (factory),
		__WEBPACK_AMD_DEFINE_RESULT__ = (typeof __WEBPACK_AMD_DEFINE_FACTORY__ === 'function' ?
		(__WEBPACK_AMD_DEFINE_FACTORY__.apply(exports, __WEBPACK_AMD_DEFINE_ARRAY__)) : __WEBPACK_AMD_DEFINE_FACTORY__),
		__WEBPACK_AMD_DEFINE_RESULT__ !== undefined && (module.exports = __WEBPACK_AMD_DEFINE_RESULT__));
  } else // removed by dead control flow
{}
}(this, function() {
  function int(str) {
    return parseInt(str, 10);
  }
  function num(str) {
    return (str + '').replace(/[^\d.]/g, '') - 0;
  }
  function accFix (num) {
    return Math.round(num * 100) / 100;
  }
  function setText(elm, text) {
    return 'textContent' in elm ? elm.textContent = text : elm.innerText = text;
  }
  function getText(elm) {
    return 'textContent' in elm ? elm.textContent : elm.innerText;
  }
  function getStyle(elm, style) {
    if (window.getComputedStyle) return window.getComputedStyle(elm, null).getPropertyValue(style);
    return elm.currentStyle.getAttribute(style.replace(/-(\w)/g, function(v, v1) {
      return v1.toUpperCase();
    }));
  }
  function getHeight(elm) {
    var height = getStyle(elm, 'height');
    if (height.indexOf('px') > -1) return num(height);
    return accFix(num(elm.clientHeight) - num(getStyle(elm, 'padding-top')) - num(getStyle(elm, 'padding-bottom')));
  }
  function getElement(html) {
    if (/^<[\w\W]+>$/.test(html)) {
      var tempNode = document.createElement('div');
      tempNode.innerHTML = html;
      return tempNode.firstElementChild || tempNode.firstChild;
    } else {
      return html;
    }
  }

  var MultiClamp = function(element, option) {
    if (!element) return;
    this.element = element.length ? element[0] : element;
    this.originalOption = option || {};
    this.originalElement = this.element.cloneNode(true);

    this.preInit(this.originalOption);
    this.init();
  };
  MultiClamp.prototype = {
    constructor: MultiClamp,
    reload: function(option) {
      if (option) {
        if (option.useOriginalText) {
          this.element.innerHTML = this.originalElement.innerHTML;
        }
        if (this.element.style.display === '-webkit-box') {
          var cssStyleList = ['display', 'overflow', 'WebkitLineClamp', 'WebkitBoxOrient'];
          for (var i = 0; i < cssStyleList.length; i++) {
            this.element.style[cssStyleList[i]] = this.originalElement.style[cssStyleList[i]];
          }
        }
        var reloadOption = {};
        for (var key in this.originalOption) reloadOption[key] = this.originalOption[key];
        for (var k in option) reloadOption[k] = option[k];
        this.preInit(reloadOption);
      }
      this.init();
    },
    preInit: function(option) {
      this.option = {
        ellipsis: 'ellipsis' in option ? option.ellipsis : '...',
        clamp: 'clamp' in option ? option.clamp : 3,
        reverse: 'reverse' in option ? !!option.reverse : false,
        splitByWords: 'splitByWords' in option ? !!option.splitByWords : false,
        disableCssClamp: 'disableCssClamp' in option ? !!option.disableCssClamp : false,
        onClampStart: 'onClampStart' in option && typeof option.onClampStart === 'function'
          ? option.onClampStart : function() {},
        onClampEnd: 'onClampEnd' in option && typeof option.onClampEnd === 'function'
          ? option.onClampEnd : function() {}
      };
      if ('lineTextLen' in option) this.option.lineTextLen = option.lineTextLen;
      
      if (this.option.clamp === 'auto') {
        this.autoClamp = true;
      } else {
        this.option.clamp = int(this.option.clamp);
        if (isNaN(this.option.clamp) || this.option.clamp < 1) {
          throw new Error('Invaild clamp number!');
        }
        this.autoClamp = false;
      }
  
      this.useCssClamp = !this.option.disableCssClamp
        && !this.autoClamp
        && !this.option.reverse
        && !this.option.splitByWords
        && this.option.ellipsis === '...'
        && typeof document.body.style.webkitLineClamp !== 'undefined';
    },
    init: function() {
      if (this.useCssClamp) {
        var cssClampStyle = {
          display: '-webkit-box',
          overflow: 'hidden',
          WebkitLineClamp: this.option.clamp,
          WebkitBoxOrient: 'vertical'
        };
        for (var i in cssClampStyle) {
          this.element.style[i] = cssClampStyle[i];
        }
      } else {
        this.contentText = getText(this.element);
        this.ellipsis = getElement(this.option.ellipsis);
        this.clamp();
      }
    },
    getSingleLineHeight: function() {  
      var lineHeight = getStyle(this.element, 'line-height');
      var self = this;

      if (lineHeight.indexOf('px') > -1) {
        return num(lineHeight);
      } else if (!isNaN(lineHeight)) {
        var fontSize = getStyle(this.element, 'font-size');
        if (fontSize.indexOf('px') > -1) return accFix(num(fontSize) * lineHeight);
        if (fontSize.indexOf('pt') > -1) return accFix(num(fontSize) * 4 / 3 * lineHeight);
        return createSingleLineAndGetHeight();
      } else {
        return createSingleLineAndGetHeight();
      }

      function createSingleLineAndGetHeight() {
        var contentHTML = self.element.innerHTML;
        self.element.innerHTML = '.';
        var height = getHeight(self.element);
        self.element.innerHTML = contentHTML;
        return height;
      }
    },
    clamp: function() {
      var self = this;
      var singleLineHeight, currentHeight, maxHeight, heightStyle;

      singleLineHeight = this.getSingleLineHeight();

      if (this.contentText === '' || !singleLineHeight) {
        doNotNeedToClamp();
        return;
      }

      if (this.autoClamp) {
        maxHeight = getHeight(this.element);
        this.option.clamp = int(maxHeight / singleLineHeight);
        heightStyle = this.element.style.height;
        this.element.style.height = 'auto';
      } else {
        maxHeight = accFix(singleLineHeight * this.option.clamp);
      }

      currentHeight = getHeight(this.element);

      if (!currentHeight || !maxHeight || currentHeight <= maxHeight) {
        if (this.autoClamp) this.element.style.height = heightStyle;
        doNotNeedToClamp();
        return;
      }

      var onClampStartReturnValue = this.option.onClampStart.call(this, {
        needClamp: true
      });

      if (onClampStartReturnValue === undefined || !!onClampStartReturnValue) {
        var trunk = this.option.splitByWords ? this.contentText.match(/\w+|\W+?/g) : this.contentText;
        var defaultIncrease = int(this.option.lineTextLen || Math.min(20, this.contentText.length / this.option.clamp)) * this.option.clamp;

        this.trunkSlice(trunk, maxHeight, defaultIncrease, defaultIncrease, false);

        if (this.autoClamp) this.element.style.height = heightStyle;

        this.option.onClampEnd.call(this, {
          didClamp: true
        });
      } else {
        if (this.autoClamp) this.element.style.height = heightStyle;
        doNotNeedToClamp(true);
      }

      function doNotNeedToClamp(isForcePrevent) {
        if (!isForcePrevent) self.option.onClampStart.call(self, {
          needClamp: false
        });
        self.option.onClampEnd.call(self, {
          didClamp: false
        });
      }
    },
    trunkSlice: function(trunk, maxHeight, increase, len, isDecrease) {
      var self = this;
      var slicedTrunk = this.option.reverse ? trunk.slice(trunk.length - len) : trunk.slice(0, len);

      fill(this.option.splitByWords ? slicedTrunk.join('') : slicedTrunk);
  
      var i;
      if (getHeight(this.element) > maxHeight) {
        i = isDecrease ? increase : int(increase / 2) || 1;
        this.trunkSlice(trunk, maxHeight, i, len - i, true);
      } else {
        if (increase === 1 && isDecrease) {
          if (this.option.splitByWords && /\s/.test(slicedTrunk[this.option.reverse ? 0 : slicedTrunk.length - 1])) {
            fill((this.option.reverse ? slicedTrunk.slice(1) : slicedTrunk.slice(0, slicedTrunk.length - 1)).join(''), true);
          } else {
            fill(this.option.splitByWords ? slicedTrunk.join('') : slicedTrunk, true);
          }
          return;
        }
        i = isDecrease ? int(increase / 2) || 1 : increase;
        this.trunkSlice(trunk, maxHeight, i, len + i, false);
      }

      function fill(text, isLast) {
        if (typeof self.ellipsis === 'object') {
          setText(self.element, text);
          if (self.option.reverse) {
            self.element.insertBefore(isLast ? self.ellipsis : self.ellipsis.cloneNode(true), self.element.firstChild);
          } else {
            self.element.appendChild(isLast ? self.ellipsis : self.ellipsis.cloneNode(true));
          } 
        } else {
          if (self.option.reverse) {
            setText(self.element, self.ellipsis + text);
          } else {
            setText(self.element, text + self.ellipsis);
          } 
        }
      }
    },
  };

  return MultiClamp;
}));


/***/ }),

/***/ "./node_modules/multi-clamp/index.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var MultiClamp = __webpack_require__("./node_modules/multi-clamp/MultiClamp.js");

module.exports = MultiClamp;


/***/ })

}]);
//# sourceMappingURL=9290.ad634b1c.iframe.bundle.js.map