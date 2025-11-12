define([
    'jquery',
    'underscore',
    'mage/template',
    'priceUtils',
    'priceBox',
    'Magento_ConfigurableProduct/js/configurable', // make sure this is loaded
    'jquery-ui-modules/widget'
], function ($, _, mageTemplate, priceUtils) {
    'use strict';

    $.widget('mage.dropdownConfigurable', $.mage.configurable, { 
        _create: function () {
            this._initializeOptions();
            this._overrideDefaults();
            this._setupChangeEvents();
            this._fillState();
            this._setChildSettings();
            this._configureForValues();

            var attributes = this.options.spConfig.attributes??null;
            if(attributes && $(this.options.productFormSelecter).length){
                Object.values(attributes).forEach(attribute => {
                    $(this.options.productFormSelecter).append(this._RenderFormInput(attribute));
                });
            }

            
            //this._RenderFormInput();

            $(this.element).trigger('configurable.initialized');
            $(this.options.qtyInfo).on('input', this._reloadPrice.bind(this));
            this.options.parentImage = $(this.options.mediaGallerySelector + ' img').attr("src");
        },
        _configure: function (event) {
            event.data._configureElement(this);
            if(event.data && $(event.data.options.productFormSelecter).length){
                var value = $(event.target).val();
                var name = $(event.target).attr("name");
                $(`${event.data.options.productFormSelecter} [name='${name}']`).val(value);
                event.data._updateProductLink(event);
            }
        },

        _updateProductLink: function (event) {
            if(event.data.options.spConfig.isPreselectOnPdpEnabled){
                var links = $(event.data.options.selectorProduct).find("a");
                var value = $(event.target).val();
                var name = event.target.config.code;

                links.each(function () {
                    var href = $(this).attr('href');
                    if (href) {
                        var url = new URL(href, window.location.origin); 
                        if (value) {
                            url.searchParams.set(name, value);
                        } else {
                            url.searchParams.delete(name);
                        }
                        $(this).attr('href', url.toString());
                    }
                });
            }
        },

        _RenderFormInput: function (config) {
            return '<input class="swatch-input super-attribute-select" ' +
                'name="super_attribute[' + config.id + ']" ' +
                'type="text" ' +
                'value="" ' +
                'data-selector="super_attribute[' + config.id + ']" ' +
                'data-validate="{required: true}" ' +
                'aria-required="true" ' +
                'aria-invalid="false">';
        },

        _changeProductImage: function () {
            var simpleId = this.simpleProduct,
                $imgContainer = $(this.options.mediaGallerySelector + ' img');
            if (!simpleId || simpleId == undefined ) {
                $imgContainer.attr('src', this.options.parentImage);
                return;
            }

            var images = this.options.spConfig.images[simpleId] || [];

            if (images.length) {
                $imgContainer.attr('src', images[0].full);
            } else {
                $imgContainer.attr('src', this.options.parentImage);
            }
        }
    });

    return $.mage.dropdownConfigurable;
});
