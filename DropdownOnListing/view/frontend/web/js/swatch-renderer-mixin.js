define([
    'jquery'
], function ($) {
    'use strict';

    return function (SwatchRenderer) {
        $.widget('mage.SwatchRenderer', SwatchRenderer, {
            _init: function () {
                if(this.options.jsonConfig.isDropdownEnabled){
                    this.options.onlySwatches = false;
                }
                this._super();
            },

            _create: function () {
                this._super();
            },

            _OnClick: function ($this, $widget) {
                this._super($this, $widget);
                if(this.options.jsonConfig.isPreselectOnPdpEnabled){
                    console.log($this);
                    var attributeDiv  =  $($this).parents("."+$widget.options.classes.attributeClass);
                    var attributeCode =  attributeDiv.data("attribute-code");
                    // var value         =  attributeDiv.data("option-selected") ;
                    var value         =  $($this).hasClass("selected")?$($this).data("option-id"):null;
                    $widget._updateProductLink($widget,$this,attributeCode,value);
                }
            },

            _OnChange: function ($this, $widget) {
                this._super($this, $widget);
                if(this.options.jsonConfig.isPreselectOnPdpEnabled){
                    var attributeDiv  =  $($this).parents("."+$widget.options.classes.attributeClass);
                    var attributeCode =  attributeDiv.data("attribute-code");
                    var value         =  ($($this).val() == 0) ? null : $($this).val();
                    $widget._updateProductLink($widget,$this,attributeCode,value);
                }
            },

            _updateProductLink: function ($widget,ele,name,val) {
                if($widget.options.jsonConfig.isPreselectOnPdpEnabled && !$(ele).parents(".product-info-main").length ){
                    var links = $(ele).parents($widget.options.selectorProductTile).find("a").not(".action");
                    links.each(function () {
                        var href = $(this).attr('href');
                        if (href) {
                            var url = new URL(href, window.location.origin); 
                            if (val) {
                                url.searchParams.set(name, val);
                            } else {
                                url.searchParams.delete(name);
                            }
                            $(this).attr('href', url.toString());
                        }
                    });
                }
                if($widget.options.jsonConfig.isPreselectOnPdpEnabled && $(ele).parents(".product-info-main").length ){
                    var currentUrl = new URL(window.location.href);
                    if (val) {
                        currentUrl.searchParams.set(name, val);
                    } else {
                        currentUrl.searchParams.delete(name);
                    }
                    window.history.replaceState({}, '', currentUrl.toString());
                }
            }
        });
        return $.mage.SwatchRenderer;
    };
});