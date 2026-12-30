(function (wp) {
    const { registerBlockType } = wp.blocks;
    const { InspectorControls, useBlockProps } = wp.blockEditor;
    const { PanelBody, SelectControl, Placeholder, Button, Notice } = wp.components;
    const { __ } = wp.i18n;
    const el = wp.element.createElement;
    const data = window.bloomDesktopAnnouncementBarBlockData || {};

    // Sample banner for the inserter preview. Inline styles, so it looks the
    // same whatever styles the editor has loaded.
    function examplePreview() {
        const svg = function (children, size) {
            return el(
                'svg',
                {
                    width: size, height: size, viewBox: '0 0 24 24', 'aria-hidden': 'true',
                    fill: 'none', stroke: 'currentColor', strokeWidth: 2, strokeLinecap: 'round', strokeLinejoin: 'round',
                    style: { flexShrink: 0, display: 'block' },
                },
                children
            );
        };

        return el(
            'div',
            { style: { padding: '48px 32px', background: '#ffffff', fontFamily: '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif' } },
            el(
                'div',
                {
                    style: {
                        position: 'relative', display: 'flex', alignItems: 'center', justifyContent: 'center', gap: '16px',
                        padding: '18px 64px', borderRadius: '10px', color: '#ffffff', fontSize: '20px', lineHeight: 1.5,
                        background: 'linear-gradient(90deg, #1d4ed8, #6d28d9)', boxShadow: '0 8px 28px rgba(15, 23, 42, 0.2)',
                    },
                },
                svg([
                    el('path', { key: 'a', d: 'M3 11l15-5v12L3 13z' }),
                    el('path', { key: 'b', d: 'M11.6 16.8a3 3 0 1 1-5.8-1.6' }),
                ], 26),
                el('span', null, el('strong', null, __('Free shipping this week', 'bloom-desktop-announcement-bar')), ' ', __('on every order.', 'bloom-desktop-announcement-bar')),
                el(
                    'span',
                    { style: { padding: '6px 16px', borderRadius: '6px', background: '#ffffff', color: '#1d4ed8', fontWeight: 600, fontSize: '17px', whiteSpace: 'nowrap' } },
                    __('Shop now', 'bloom-desktop-announcement-bar')
                ),
                el(
                    'span',
                    { style: { position: 'absolute', right: '20px', top: '50%', marginTop: '-11px' } },
                    svg([
                        el('path', { key: 'a', d: 'M18 6 6 18' }),
                        el('path', { key: 'b', d: 'M6 6l12 12' }),
                    ], 22)
                )
            )
        );
    }

    registerBlockType('bloom-desktop/banner', {
        apiVersion: 2,
        title: data.title,
        description: data.description,
        icon: data.icon,
        category: data.category,
        // "bloom" so it is found next to the other Bloom Desktop blocks.
        keywords: ['bloom', 'bloom desktop', 'banner', 'announcement', 'notice', 'bar'],
        attributes: {
            bannerId: {
                type: 'number',
                default: 0,
            },
            // Only set by `example`, for the preview in the block inserter.
            isExample: {
                type: 'boolean',
                default: false,
            },
        },
        example: {
            attributes: { isExample: true },
        },
        edit: function (props) {
            const { attributes, setAttributes } = props;
            const bannerId = attributes.bannerId;
            const blockProps = useBlockProps();

            if (attributes.isExample) {
                return el('div', blockProps, examplePreview());
            }
            const banners = data.banners || [];

            const options = [{ label: __('Choose a banner…', 'bloom-desktop-announcement-bar'), value: 0 }].concat(
                banners.map(function (banner) {
                    return { label: banner.title + ' (#' + banner.id + ')', value: banner.id };
                })
            );

            // A banner that was deleted since the block was added.
            const banner = banners.find(function (item) { return item.id === bannerId; });
            const isMissing = bannerId && !banner;

            function picker(key) {
                return el(SelectControl, {
                    key: key,
                    label: __('Banner', 'bloom-desktop-announcement-bar'),
                    value: bannerId,
                    options: options,
                    onChange: function (value) {
                        setAttributes({ bannerId: parseInt(value, 10) || 0 });
                    },
                    __nextHasNoMarginBottom: true,
                });
            }

            function editButton(style) {
                return el(
                    Button,
                    {
                        variant: 'secondary',
                        href: data.editUrl + bannerId,
                        // New tab: keeps unsaved edits of the page.
                        target: '_blank',
                        rel: 'noopener noreferrer',
                        style: style,
                    },
                    __('Edit this banner', 'bloom-desktop-announcement-bar')
                );
            }

            // A banner that shows on its own keeps doing so on the other pages.
            const elsewhere = banner && !banner.manual
                ? el(
                    Notice,
                    { status: 'info', isDismissible: false, key: 'elsewhere' },
                    __('On this page the banner shows only here. It is also set to show on its own:', 'bloom-desktop-announcement-bar'),
                    ' ',
                    el('strong', null, banner.where),
                    '. ',
                    __('To show it nowhere else, edit it and choose "Only where I add it".', 'bloom-desktop-announcement-bar')
                )
                : null;

            const inspector = el(
                InspectorControls,
                { key: 'inspector' },
                el(
                    PanelBody,
                    { title: __('Banner', 'bloom-desktop-announcement-bar'), initialOpen: true },
                    picker('picker'),
                    bannerId && banner ? editButton({ width: '100%', justifyContent: 'center', marginTop: '16px' }) : null,
                    el(
                        'p',
                        { style: { marginTop: '12px', fontSize: '12px', color: '#757575' } },
                        __('Text, buttons, design and schedule are set on the banner itself.', 'bloom-desktop-announcement-bar')
                    )
                )
            );

            if (!bannerId || isMissing) {
                return el(
                    'div',
                    blockProps,
                    inspector,
                    el(
                        Placeholder,
                        {
                            key: 'placeholder',
                            icon: data.icon,
                            label: data.title,
                            instructions: isMissing
                                ? __('This banner no longer exists. Choose another one.', 'bloom-desktop-announcement-bar')
                                : (banners.length
                                    ? __('Choose the banner to show here.', 'bloom-desktop-announcement-bar')
                                    : __('You have no banners yet.', 'bloom-desktop-announcement-bar')),
                        },
                        banners.length ? el('div', { style: { minWidth: '260px' } }, picker('placeholder-picker')) : null,
                        el(
                            Button,
                            {
                                variant: banners.length ? 'link' : 'primary',
                                href: data.addBannerUrl,
                                target: '_blank',
                                rel: 'noopener noreferrer',
                                style: banners.length ? { marginLeft: '12px', alignSelf: 'flex-end' } : {},
                            },
                            __('Create a banner', 'bloom-desktop-announcement-bar')
                        )
                    )
                );
            }

            // No preview of the banner itself: a card says which one is shown
            // here. The banner is drawn on the site, with its schedule and close button.
            return el(
                'div',
                blockProps,
                inspector,
                el(
                    Placeholder,
                    {
                        key: 'selected',
                        icon: data.icon,
                        label: banner.title,
                        instructions: __('This banner is shown here on the site, while its schedule allows.', 'bloom-desktop-announcement-bar'),
                    },
                    elsewhere ? el('div', { style: { width: '100%', marginBottom: '12px' } }, elsewhere) : null,
                    el('div', { style: { minWidth: '260px' } }, picker('selected-picker')),
                    editButton({ marginLeft: '12px', alignSelf: 'flex-end' })
                )
            );
        },
        save: function () {
            // Server-side rendering, so return null
            return null;
        },
    });
})(window.wp);
