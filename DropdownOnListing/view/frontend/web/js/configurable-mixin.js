define([
    'jquery'
], function ($) {
    'use strict';

    return function (Configurable) {
        $.widget('mage.configurable', Configurable, {
            _create: function () {
                this._super();
                if(this.options.spConfig.isPreselectOnPdpEnabled){
                    this.preSelectParams(this);
                }
                
            },
            preSelectParams: function (self){
                var currentUrl = new URL(window.location.href);
                currentUrl.searchParams.forEach(function(value, key) {
                    $.each(self.options.spConfig.attributes,function() {
                        if(this.code == key){
                            $(self.options.settings).each(function() {
                                $(this).val(value).trigger("change");
                            });
                        }
                    });
                });
            },
            _configure: function (event) {
                event.data._configureElement(this);
                if(event.data.options.spConfig.isPreselectOnPdpEnabled){
                    event.data._updateProductLink(event);
                }
            },
            _updateProductLink: function (event) {
                var value = $(event.target).val();
                var name = event.target.config.code;

                var currentUrl = new URL(window.location.href);
                if (value) {
                    currentUrl.searchParams.set(name, value);
                } else {
                    currentUrl.searchParams.delete(name);
                }
                window.history.replaceState({}, '', currentUrl.toString());
            }
        });
        return $.mage.configurable;
    };
});
