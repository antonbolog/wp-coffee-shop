( function (blocks, element, blockEditor, i18n, components, apiFetch ) {
    const el = element.createElement;
    const { InspectorControls } = blockEditor;
    const { CheckboxControl, PanelBody, Spinner, ToggleControl } = components;
    const { __ } = i18n;

    const { useEffect, useState } = element;

    blocks.registerBlockType( 'coffee-shop/featured-coffee', {
        edit: function ( { attributes, setAttributes } ) {
            const [ products, setProducts ] = useState( null );
            const heading = el( blockEditor.RichText, {
                ...blockEditor.useBlockProps(),
                tagName: 'h2',
                value: attributes.heading,
                onChange: ( heading ) => setAttributes( { heading } ),
                allowedFormats: [],
            } );
            const [ error, setError ] = useState( false );

            useEffect( () => {
                apiFetch( { path: '/wc/store/v1/products?per_page=100' } )
                .then( setProducts )
                .catch( () => setError( true ) );
            }, [] );
            const { productIds } = attributes;
            let productControls = el( Spinner );

            if ( error ) {
                productControls = el( 'p', null, __( 'Could not load products.', 'featured-coffee' ) );
            } else if ( products !== null ) {
                productControls = products.map( ( product ) =>
                    el( CheckboxControl, {
                        key: product.id,
                        label: product.name,
                        checked: productIds.includes( product.id ),
                        onChange: ( checked ) => {
                            const nextIds = checked
                                ? [ ...productIds, product.id ]
                                : productIds.filter( ( id ) => id !== product.id );

                            setAttributes( { productIds: nextIds } );
                        },
                    } )
                );
            }
            return el(
                element.Fragment,
                null,
                el(
                    InspectorControls,
                    null,
                    el(
                        PanelBody,
                        { title: __( 'Products', 'featured-coffee' ) },
                        el( ToggleControl, {
                            label: __( 'Show price', 'featured-coffee' ),
                            checked: attributes.showPrice,
                            onChange: ( showPrice ) => setAttributes( { showPrice } ),
                        } ),
                        productControls
                    )

                ),
                heading
            );
        },
        save: function () {
            return null;
        },
} );
} )( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.i18n, window.wp.components, window.wp.apiFetch );
